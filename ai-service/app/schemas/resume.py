from pydantic import BaseModel, Field


class PersonalInfo(BaseModel):
    full_name: str | None = None
    email: str | None = None
    phone: str | None = None
    location: str | None = None
    professional_links: list[str] = Field(default_factory=list)
    portfolio_url: str | None = None


class EducationEntry(BaseModel):
    degree: str | None = None
    specialization: str | None = None
    institution: str | None = None
    graduation_year: int | None = None
    details: str | None = None


class ExperienceEntry(BaseModel):
    company: str | None = None
    job_title: str | None = None
    start_date: str | None = None
    end_date: str | None = None
    duration_months: int | None = None
    is_current: bool = False
    responsibilities: str | None = None
    technologies: list[str] = Field(default_factory=list)


class ParsedResumeResponse(BaseModel):
    personal: PersonalInfo = Field(default_factory=PersonalInfo)
    summary: str | None = None
    skills: list[str] = Field(default_factory=list)
    skill_categories: dict[str, list[str]] = Field(default_factory=dict)
    education: list[EducationEntry] = Field(default_factory=list)
    experience: list[ExperienceEntry] = Field(default_factory=list)
    projects: list[str] = Field(default_factory=list)
    certifications: list[str] = Field(default_factory=list)
    total_experience_years: float | None = None
    highest_education: str | None = None
    raw_text: str = ""
    limitations: list[str] = Field(default_factory=list)
