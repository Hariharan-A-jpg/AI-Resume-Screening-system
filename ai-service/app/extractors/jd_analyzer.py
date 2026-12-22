import re

from app.extractors.resume_extractor import extract_skills
from app.extractors.skills_catalog import SKILL_CATEGORIES
from app.schemas.matching import AnalyzeJdResponse

EXP_RANGE_RE = re.compile(r"(\d+(?:\.\d+)?)\s*(?:-|–|to)\s*(\d+(?:\.\d+)?)\s*\+?\s*years?", re.IGNORECASE)
EXP_MIN_RE = re.compile(r"(\d+(?:\.\d+)?)\s*\+?\s*years?(?:\s+of)?\s+(?:experience|exp)", re.IGNORECASE)
EDU_RE = re.compile(
    r"\b(?:ph\.?d\.?|master(?:'s)?|m\.?s\.?|m\.?tech|mba|bachelor(?:'s)?|b\.?s\.?|b\.?tech|b\.?e\.?|degree in [A-Za-z &]+)\b",
    re.IGNORECASE,
)
CERT_RE = re.compile(
    r"\b(?:AWS Certified|Azure|GCP|CKA|PMP|CISSP|Scrum Master|CSM|Oracle Certified|TensorFlow Developer)[^.,;\n]*",
    re.IGNORECASE,
)
PREFERRED_HINT_RE = re.compile(r"\b(preferred|nice to have|bonus|plus|desirable|advantage)\b", re.IGNORECASE)
STOP_WORDS = {
    "the", "and", "for", "with", "that", "this", "from", "will", "have", "your",
    "are", "you", "our", "team", "work", "using", "able", "must", "strong",
    "years", "experience", "role", "position", "skills", "required", "preferred",
}


def analyze_job_description(title: str, description: str) -> AnalyzeJdResponse:
    """Extract structured hiring requirements from a raw job description."""
    required_tech: list[str] = []
    preferred_tech: list[str] = []
    soft_skills_found: list[str] = []
    responsibilities: list[str] = []

    soft_set = {s.lower() for s in SKILL_CATEGORIES["soft_skills"]}

    for line in description.splitlines():
        clean = line.strip(" -•*\t")
        if not clean:
            continue
        is_preferred_line = bool(PREFERRED_HINT_RE.search(clean))
        line_skills = extract_skills(clean)

        for skill in line_skills:
            if skill.lower() in soft_set:
                if skill not in soft_skills_found:
                    soft_skills_found.append(skill)
            elif is_preferred_line:
                if skill not in preferred_tech and skill not in required_tech:
                    preferred_tech.append(skill)
            else:
                if skill not in required_tech:
                    required_tech.append(skill)
                if skill in preferred_tech:
                    preferred_tech.remove(skill)

        if (
            line.lstrip().startswith(("-", "•", "*"))
            or re.match(r"^(design|build|develop|lead|manage|maintain|collaborate|implement|architect|optimize)\b", clean, re.IGNORECASE)
        ) and len(clean) >= 20:
            responsibilities.append(clean[:240])

    # Fallback: scan full text for any missed skills
    for skill in extract_skills(description):
        if skill.lower() in soft_set:
            if skill not in soft_skills_found:
                soft_skills_found.append(skill)
        elif skill not in required_tech and skill not in preferred_tech:
            required_tech.append(skill)

    # Experience extraction
    min_exp: float | None = None
    max_exp: float | None = None
    range_match = EXP_RANGE_RE.search(description)
    if range_match:
        min_exp = float(range_match.group(1))
        max_exp = float(range_match.group(2))
    else:
        min_match = EXP_MIN_RE.search(description)
        if min_match:
            min_exp = float(min_match.group(1))

    # Education & certifications
    educational_requirements = list(dict.fromkeys(m.group(0).strip() for m in EDU_RE.finditer(description)))
    certifications = list(dict.fromkeys(m.group(0).strip() for m in CERT_RE.finditer(description)))

    # Domain keywords (simple frequency extraction excluding stopwords)
    words = re.findall(r"\b[a-zA-Z]{4,}\b", (title + " " + description).lower())
    freq: dict[str, int] = {}
    for w in words:
        if w not in STOP_WORDS:
            freq[w] = freq.get(w, 0) + 1
    domain_keywords = [w for w, _ in sorted(freq.items(), key=lambda kv: kv[1], reverse=True)[:12]]

    return AnalyzeJdResponse(
        title=title,
        required_technical_skills=required_tech,
        preferred_technical_skills=preferred_tech,
        soft_skills=soft_skills_found,
        educational_requirements=educational_requirements,
        min_experience_years=min_exp,
        max_experience_years=max_exp,
        certifications=certifications,
        responsibilities=responsibilities[:12],
        domain_keywords=domain_keywords,
    )
