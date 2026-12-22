from pydantic import BaseModel, Field, model_validator


class AnalyzeJdRequest(BaseModel):
    title: str = Field(..., min_length=2, max_length=200)
    description: str = Field(..., min_length=20)


class AnalyzeJdResponse(BaseModel):
    title: str
    required_technical_skills: list[str] = Field(default_factory=list)
    preferred_technical_skills: list[str] = Field(default_factory=list)
    soft_skills: list[str] = Field(default_factory=list)
    educational_requirements: list[str] = Field(default_factory=list)
    min_experience_years: float | None = None
    max_experience_years: float | None = None
    certifications: list[str] = Field(default_factory=list)
    responsibilities: list[str] = Field(default_factory=list)
    domain_keywords: list[str] = Field(default_factory=list)


class ScoringWeights(BaseModel):
    skill_weight: float = 40.0
    experience_weight: float = 25.0
    education_weight: float = 15.0
    semantic_weight: float = 20.0

    @model_validator(mode="after")
    def validate_total_is_100(self) -> "ScoringWeights":
        total = round(
            self.skill_weight
            + self.experience_weight
            + self.education_weight
            + self.semantic_weight,
            2,
        )
        if abs(total - 100.0) > 0.01:
            raise ValueError(f"Scoring weights must total 100%, got {total}%.")
        return self


class MatchJobPayload(BaseModel):
    title: str
    description: str
    required_skills: list[str] = Field(default_factory=list)
    preferred_skills: list[str] = Field(default_factory=list)
    min_experience_years: float = 0.0
    max_experience_years: float | None = None
    required_education: str | None = None


class MatchCandidatePayload(BaseModel):
    """Intentionally excludes protected characteristics (name, gender, age, photo, nationality, etc.)."""

    skills: list[str] = Field(default_factory=list)
    summary: str | None = None
    experience_text: str | None = None
    total_experience_years: float | None = None
    highest_education: str | None = None
    certifications: list[str] = Field(default_factory=list)


class MatchRequest(BaseModel):
    job: MatchJobPayload
    candidate: MatchCandidatePayload
    weights: ScoringWeights = Field(default_factory=ScoringWeights)


class CategoryScore(BaseModel):
    category: str
    raw_score: float
    weight: float
    weighted_score: float
    explanation: str
    details: dict = Field(default_factory=dict)


class MatchResponse(BaseModel):
    overall_score: float
    model_version: str
    embedding_model: str
    matched_skills: list[str] = Field(default_factory=list)
    missing_required_skills: list[str] = Field(default_factory=list)
    additional_relevant_skills: list[str] = Field(default_factory=list)
    semantic_similarity: float
    strengths: list[str] = Field(default_factory=list)
    skill_gaps: list[str] = Field(default_factory=list)
    limitations: list[str] = Field(default_factory=list)
    explanation_summary: str
    breakdowns: list[CategoryScore] = Field(default_factory=list)
