from app.graph.capability_inference import discover_hidden_capabilities
from app.graph.recommender import analyze_skill_gaps, recommend_job_roles
from app.schemas.skillgraph import ProjectInput, SkillGapRequest


def test_hidden_capability_discovery_labels_inferred_with_evidence() -> None:
    projects = [
        ProjectInput(
            title="E-Commerce Application",
            description="Developed an e-commerce application using React, Node.js, MongoDB and REST APIs.",
            technologies=["React", "Node.js", "MongoDB", "REST API"],
        )
    ]
    caps = discover_hidden_capabilities(projects, explicit_skills=["JavaScript"])
    names = {c.capability for c in caps}
    assert "Frontend Development" in names
    assert "Backend Development" in names
    assert "Database Engineering" in names
    assert "Full-Stack Application Development" in names
    for cap in caps:
        assert cap.verification_status == "inferred"
        assert cap.supporting_project == "E-Commerce Application"
        assert 0.5 <= cap.confidence <= 1.0


def test_job_role_recommendation_returns_explainable_scores() -> None:
    projects = [
        ProjectInput(
            title="AI Resume Screener",
            description="Built FastAPI service with Python, spaCy, and Sentence Transformers.",
            technologies=["Python", "FastAPI", "spaCy", "Sentence Transformers"],
        )
    ]
    caps = discover_hidden_capabilities(projects, ["Python", "FastAPI"])
    recs = recommend_job_roles(
        explicit_skills=["Python", "FastAPI", "PostgreSQL", "Docker"],
        projects=projects,
        capabilities=caps,
        experience_years=4.0,
    )
    assert len(recs) >= 1
    top = recs[0]
    assert top.compatibility_score > 0
    assert top.explanation
    assert isinstance(top.matching_skills, list)


def test_skill_gap_analysis_identifies_missing_and_matching_skills() -> None:
    req = SkillGapRequest(
        job_id=10,
        job_title="Backend Java Engineer",
        required_skills=["Java", "Spring Boot", "MySQL", "Docker", "REST API"],
        preferred_skills=["Redis"],
    )
    result = analyze_skill_gaps(
        req=req,
        candidate_id=1,
        candidate_skills=["Java", "MySQL", "REST API", "Git"],
        capabilities=[],
    )
    assert set(result.matching_skills) == {"Java", "MySQL", "REST API"}
    assert set(result.missing_skills) == {"Spring Boot", "Docker"}
    assert len(result.learning_recommendations) == 2
