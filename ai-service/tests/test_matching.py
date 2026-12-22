import pytest
from pydantic import ValidationError

from app.extractors.jd_analyzer import analyze_job_description
from app.matching.hybrid_matcher import match_skills_hybrid
from app.schemas.matching import (
    MatchCandidatePayload,
    MatchJobPayload,
    MatchRequest,
    ScoringWeights,
)
from app.scoring.weighted_scorer import score_candidate_for_job


def test_scoring_weights_must_total_100() -> None:
    with pytest.raises(ValidationError):
        ScoringWeights(skill_weight=50, experience_weight=25, education_weight=15, semantic_weight=20)


def test_hybrid_matcher_understands_relational_database_concept() -> None:
    result = match_skills_hybrid(
        required_skills=["Relational Database", "Python"],
        preferred_skills=["Docker"],
        candidate_skills=["MySQL", "PostgreSQL", "Python"],
        candidate_text="Built APIs with Python, MySQL and PostgreSQL.",
    )
    assert result["missing_required_skills"] == []
    assert result["skill_score"] >= 85.0


def test_jd_analyzer_extracts_requirements() -> None:
    jd = """
    We need a Backend Engineer with 3-5 years of experience.
    - Build REST APIs using Python, FastAPI, and PostgreSQL.
    Preferred: Docker and Redis experience is a plus.
    Bachelor's degree in Computer Science. Strong communication skills.
    """
    analysis = analyze_job_description("Backend Engineer", jd)
    assert "Python" in analysis.required_technical_skills
    assert "FastAPI" in analysis.required_technical_skills
    assert "Communication" in analysis.soft_skills
    assert analysis.min_experience_years == 3.0
    assert analysis.max_experience_years == 5.0


def test_weighted_scorer_returns_explainable_breakdown() -> None:
    req = MatchRequest(
        job=MatchJobPayload(
            title="Python Backend Engineer",
            description="Develop FastAPI services with relational database and Docker.",
            required_skills=["Python", "FastAPI", "Relational Database"],
            preferred_skills=["Redis"],
            min_experience_years=3,
            required_education="Bachelor",
        ),
        candidate=MatchCandidatePayload(
            skills=["Python", "FastAPI", "PostgreSQL", "Redis"],
            summary="Backend engineer specializing in Python FastAPI and PostgreSQL.",
            total_experience_years=4.5,
            highest_education="Bachelor of Science",
        ),
    )
    res = score_candidate_for_job(req)
    assert 0.0 <= res.overall_score <= 100.0
    assert len(res.breakdowns) == 4
    assert res.missing_required_skills == []
