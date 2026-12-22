from pydantic import BaseModel, Field


class ProjectInput(BaseModel):
    title: str
    description: str | None = None
    technologies: list[str] = Field(default_factory=list)
    url: str | None = None


class GenerateGraphRequest(BaseModel):
    candidate_id: int
    full_name: str | None = None
    summary: str | None = None
    total_experience_years: float | None = None
    highest_education: str | None = None
    explicit_skills: list[str] = Field(default_factory=list)
    projects: list[ProjectInput] = Field(default_factory=list)
    certifications: list[str] = Field(default_factory=list)
    experience_technologies: list[str] = Field(default_factory=list)
    resume_id: int | None = None


class SkillGraphNode(BaseModel):
    id: str
    label: str
    category: str
    properties: dict = Field(default_factory=dict)


class SkillGraphEdge(BaseModel):
    id: str
    source: str
    target: str
    relationship: str
    verification_status: str = "verified"
    confidence: float = 1.0
    evidence_source: str = ""
    extraction_method: str = "explicit"
    explanation: str | None = None


class HiddenCapability(BaseModel):
    capability: str
    supporting_project: str
    technologies_involved: list[str] = Field(default_factory=list)
    explanation: str
    confidence: float
    verification_status: str = "inferred"


class RoleRecommendation(BaseModel):
    role: str
    industry: str
    compatibility_score: float
    matching_skills: list[str] = Field(default_factory=list)
    missing_skills: list[str] = Field(default_factory=list)
    supporting_projects: list[str] = Field(default_factory=list)
    related_capabilities: list[str] = Field(default_factory=list)
    explanation: str


class SkillGapRequest(BaseModel):
    job_id: int
    job_title: str
    required_skills: list[str] = Field(default_factory=list)
    preferred_skills: list[str] = Field(default_factory=list)


class SkillGapResponse(BaseModel):
    job_id: int
    job_title: str
    candidate_id: int
    matching_skills: list[str] = Field(default_factory=list)
    missing_skills: list[str] = Field(default_factory=list)
    preferred_gaps: list[str] = Field(default_factory=list)
    related_capabilities: list[str] = Field(default_factory=list)
    learning_recommendations: list[dict] = Field(default_factory=list)
    coverage_percent: float


class VerifyEdgeRequest(BaseModel):
    candidate_id: int
    target_normalized_name: str
    relationship: str
    decision: str = Field(..., pattern="^(verified|rejected)$")


class CandidateGraphResponse(BaseModel):
    candidate_id: int
    view_mode: str = "complete"
    nodes: list[SkillGraphNode] = Field(default_factory=list)
    edges: list[SkillGraphEdge] = Field(default_factory=list)
    summary: dict = Field(default_factory=dict)
    hidden_capabilities: list[HiddenCapability] = Field(default_factory=list)
    recommendations: list[RoleRecommendation] = Field(default_factory=list)
