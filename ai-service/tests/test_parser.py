from app.extractors.resume_extractor import extract_skills, parse_resume_text


SAMPLE_RESUME = """
Priya Sharma
priya.sharma@example.com | +1 555-234-5678
https://linkedin.com/in/priyasharma

Summary
Backend engineer experienced with Python, FastAPI, Postgres, and Docker.

Skills
Python, FastAPI, ReactJS, Postgres, Redis, Docker, Git

Experience
Senior Software Engineer - Acme Corp 2021 - Present
Software Engineer - Beta Labs 2019 - 2021

Education
Bachelor of Science in Computer Science, 2019
"""


def test_parse_resume_extracts_structured_fields_and_normalizes_skills() -> None:
    parsed = parse_resume_text(SAMPLE_RESUME)
    assert parsed.personal.full_name == "Priya Sharma"
    assert parsed.personal.email == "priya.sharma@example.com"
    assert "PostgreSQL" in parsed.skills
    assert "React" in parsed.skills
    assert "Python" in parsed.skills
    assert parsed.total_experience_years is not None and parsed.total_experience_years >= 4.0
    assert parsed.highest_education is not None


def test_parse_resume_reports_limitations_when_missing_info() -> None:
    parsed = parse_resume_text("Just a short note with no contact or dates.")
    assert parsed.personal.email is None
    assert parsed.total_experience_years is None
    assert len(parsed.limitations) >= 3


def test_extract_skills_normalizes_synonyms() -> None:
    skills = extract_skills("Worked with k8s, reactjs, sklearn, and psql databases.")
    assert set(["Kubernetes", "React", "Scikit-learn", "PostgreSQL"]).issubset(set(skills))
