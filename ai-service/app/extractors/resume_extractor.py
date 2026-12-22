import re
from datetime import datetime

from app.extractors.skills_catalog import (
    ALL_CANONICAL_SKILLS,
    SKILL_SYNONYMS,
    categorize_skills,
    normalize_skill,
)
from app.schemas.resume import (
    EducationEntry,
    ExperienceEntry,
    ParsedResumeResponse,
    PersonalInfo,
)

EMAIL_RE = re.compile(r"\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b")
PHONE_RE = re.compile(r"(?:\+?\d{1,3}[\s.-]?)?(?:\(?\d{3}\)?[\s.-]?)\d{3}[\s.-]?\d{4}")
URL_RE = re.compile(r"https?://[^\s,;|)]+|(?:linkedin|github)\.com/[^\s,;|)]+", re.IGNORECASE)
DATE_RANGE_RE = re.compile(
    r"((?:jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*\s+\d{4}|\b(?:19|20)\d{2}\b)"
    r"\s*(?:-|–|—|to)\s*"
    r"(present|current|now|(?:jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*\s+\d{4}|\b(?:19|20)\d{2}\b)",
    re.IGNORECASE,
)
DEGREE_RE = re.compile(
    r"\b(ph\.?d\.?|doctorate|master(?:'s)?|m\.?s\.?|m\.?sc\.?|m\.?tech|mba|bachelor(?:'s)?|b\.?s\.?|b\.?sc\.?|b\.?tech|b\.?e\.?|associate)\b",
    re.IGNORECASE,
)
YEAR_RE = re.compile(r"\b(19|20)\d{2}\b")

SECTION_HEADERS = {
    "summary": ("summary", "profile", "objective", "about me", "professional summary"),
    "skills": ("skills", "technical skills", "core competencies", "technologies"),
    "experience": ("experience", "work experience", "employment", "work history", "career history"),
    "education": ("education", "academic background", "academics", "qualifications"),
    "projects": ("projects", "key projects", "personal projects"),
    "certifications": ("certifications", "certificates", "licenses"),
}

DEGREE_RANK = {
    "phd": 5, "ph.d": 5, "doctorate": 5,
    "master": 4, "ms": 4, "m.s": 4, "msc": 4, "m.sc": 4, "mtech": 4, "m.tech": 4, "mba": 4,
    "bachelor": 3, "bs": 3, "b.s": 3, "bsc": 3, "b.sc": 3, "btech": 3, "b.tech": 3, "be": 3, "b.e": 3,
    "associate": 2,
}


def detect_sections(text: str) -> dict[str, str]:
    """Split resume text into logical sections based on common headings."""
    sections: dict[str, list[str]] = {"header": []}
    current = "header"

    for raw_line in text.splitlines():
        line = raw_line.strip()
        if not line:
            continue
        cleaned_heading = re.sub(r"[:\s]+$", "", line.lower())
        matched_section = None
        if len(cleaned_heading) <= 36:
            for section_name, keywords in SECTION_HEADERS.items():
                if cleaned_heading in keywords:
                    matched_section = section_name
                    break
        if matched_section:
            current = matched_section
            sections.setdefault(current, [])
        else:
            sections.setdefault(current, []).append(line)

    return {k: "\n".join(v) for k, v in sections.items()}


def extract_skills(text: str) -> list[str]:
    """Extract normalized skills using exact word-boundary & synonym matching."""
    lower = text.lower()
    found: list[str] = []

    def add_unique(skill: str) -> None:
        canonical = normalize_skill(skill)
        if canonical not in found:
            found.append(canonical)

    for skill in ALL_CANONICAL_SKILLS:
        pattern = r"(?<![A-Za-z0-9])" + re.escape(skill.lower()) + r"(?![A-Za-z0-9])"
        if re.search(pattern, lower):
            add_unique(skill)

    for alias, canonical in SKILL_SYNONYMS.items():
        pattern = r"(?<![A-Za-z0-9])" + re.escape(alias) + r"(?![A-Za-z0-9])"
        if re.search(pattern, lower):
            add_unique(canonical)

    return found


def _parse_year(token: str) -> int | None:
    match = YEAR_RE.search(token)
    return int(match.group(0)) if match else None


def extract_experience(exp_text: str) -> tuple[list[ExperienceEntry], float | None]:
    """Extract experience entries and calculate approximate total years."""
    entries: list[ExperienceEntry] = []
    total_months = 0
    now_year = datetime.now().year
    lines = [ln.strip() for ln in exp_text.splitlines() if ln.strip()]

    for idx, line in enumerate(lines):
        match = DATE_RANGE_RE.search(line)
        if not match:
            continue
        start_raw, end_raw = match.group(1), match.group(2)
        start_year = _parse_year(start_raw)
        is_current = end_raw.lower() in {"present", "current", "now"}
        end_year = now_year if is_current else _parse_year(end_raw)

        duration_months = None
        if start_year and end_year and end_year >= start_year:
            duration_months = max((end_year - start_year) * 12, 6)
            total_months += duration_months

        title_hint = line[: match.start()].strip(" -–|,") or (lines[idx - 1] if idx > 0 else None)
        entries.append(
            ExperienceEntry(
                job_title=title_hint[:150] if title_hint else None,
                start_date=start_raw,
                end_date="Present" if is_current else end_raw,
                duration_months=duration_months,
                is_current=is_current,
                responsibilities=line,
                technologies=extract_skills(line),
            )
        )

    total_years = round(total_months / 12.0, 1) if total_months > 0 else None
    return entries, total_years


def extract_education(edu_text: str) -> tuple[list[EducationEntry], str | None]:
    """Extract degree lines and identify highest stated education level."""
    entries: list[EducationEntry] = []
    highest_label: str | None = None
    best_rank = 0

    for line in edu_text.splitlines():
        clean = line.strip()
        if not clean:
            continue
        match = DEGREE_RE.search(clean)
        if not match:
            continue
        deg = match.group(0)
        year_match = YEAR_RE.search(clean)
        entries.append(
            EducationEntry(
                degree=deg,
                institution=clean[:180],
                graduation_year=int(year_match.group(0)) if year_match else None,
                details=clean,
            )
        )
        rank = DEGREE_RANK.get(deg.lower().replace(".", ""), 1)
        if rank > best_rank:
            best_rank = rank
            highest_label = deg

    return entries, highest_label


def parse_resume_text(raw_text: str, initial_limitations: list[str] | None = None) -> ParsedResumeResponse:
    """Build structured resume JSON without inventing missing information."""
    limitations = list(initial_limitations or [])
    sections = detect_sections(raw_text)

    email_match = EMAIL_RE.search(raw_text)
    phone_match = PHONE_RE.search(raw_text)
    urls = list(dict.fromkeys(URL_RE.findall(raw_text)))

    header_lines = [ln.strip() for ln in sections.get("header", "").splitlines() if ln.strip()]
    full_name = None
    for candidate_line in header_lines[:3]:
        if not EMAIL_RE.search(candidate_line) and not PHONE_RE.search(candidate_line) and len(candidate_line.split()) <= 5:
            full_name = candidate_line
            break

    portfolio_url = next(
        (u for u in urls if "linkedin.com" not in u.lower() and "github.com" not in u.lower()),
        None,
    )

    skills = extract_skills(sections.get("skills", "") + "\n" + raw_text)
    exp_text = sections.get("experience", "") or raw_text
    experience, total_years = extract_experience(exp_text)
    edu_text = sections.get("education", "") or raw_text
    education, highest_edu = extract_education(edu_text)

    projects = [ln.strip(" -•*") for ln in sections.get("projects", "").splitlines() if ln.strip()][:10]
    certifications = [ln.strip(" -•*") for ln in sections.get("certifications", "").splitlines() if ln.strip()][:10]

    if not full_name:
        limitations.append("Candidate name unavailable in document header.")
    if not email_match:
        limitations.append("Email address unavailable.")
    if not skills:
        limitations.append("No recognized skills found in resume text.")
    if total_years is None:
        limitations.append("Work experience duration could not be calculated reliably.")
    if not highest_edu:
        limitations.append("Education level unavailable.")

    return ParsedResumeResponse(
        personal=PersonalInfo(
            full_name=full_name,
            email=email_match.group(0) if email_match else None,
            phone=phone_match.group(0) if phone_match else None,
            professional_links=urls,
            portfolio_url=portfolio_url,
        ),
        summary=sections.get("summary") or None,
        skills=skills,
        skill_categories=categorize_skills(skills),
        education=education,
        experience=experience,
        projects=projects,
        certifications=certifications,
        total_experience_years=total_years,
        highest_education=highest_edu,
        raw_text=raw_text,
        limitations=limitations,
    )
