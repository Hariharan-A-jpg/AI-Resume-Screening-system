"""Explainable weighted candidate scoring engine (fairness-first, human-reviewed)."""

from app.core.config import settings
from app.embeddings.embedder import embedding_engine
from app.extractors.resume_extractor import DEGREE_RANK
from app.matching.hybrid_matcher import match_skills_hybrid
from app.schemas.matching import CategoryScore, MatchRequest, MatchResponse


def _degree_rank(text: str | None) -> int:
    if not text:
        return 0
    lower = text.lower().replace(".", "")
    best = 0
    for token, rank in DEGREE_RANK.items():
        if token in lower:
            best = max(best, rank)
    return best


def _score_experience(
    min_years: float,
    max_years: float | None,
    candidate_years: float | None,
    limitations: list[str],
) -> tuple[float, str]:
    if min_years <= 0:
        return 100.0, "No minimum experience requirement specified."
    if candidate_years is None:
        limitations.append("Candidate experience duration is unavailable; neutral baseline applied.")
        return 50.0, "Experience duration unavailable in resume (neutral 50/100 applied)."
    if candidate_years >= min_years:
        if max_years is not None and candidate_years > max_years + 3:
            return 90.0, f"{candidate_years} yrs meets and exceeds target range ({min_years}–{max_years} yrs)."
        return 100.0, f"{candidate_years} yrs meets the minimum {min_years} yrs requirement."

    ratio = max(0.0, candidate_years / min_years)
    score = round(min(99.0, ratio * 90.0), 2)
    return score, f"{candidate_years} yrs is below the required {min_years} yrs."


def _score_education(
    required_education: str | None,
    candidate_education: str | None,
    limitations: list[str],
) -> tuple[float, str]:
    if not required_education or not required_education.strip():
        return 100.0, "No specific degree requirement stated."
    if not candidate_education or not candidate_education.strip():
        limitations.append("Candidate education level is unavailable; neutral baseline applied.")
        return 50.0, "Education information unavailable in resume (neutral 50/100 applied)."

    req_rank = _degree_rank(required_education)
    cand_rank = _degree_rank(candidate_education)
    if req_rank == 0:
        return 80.0, f"Candidate lists '{candidate_education}' against '{required_education}'."
    if cand_rank >= req_rank:
        return 100.0, f"'{candidate_education}' meets or exceeds '{required_education}'."
    if cand_rank == req_rank - 1:
        return 70.0, f"'{candidate_education}' is one level below '{required_education}'."
    return 40.0, f"'{candidate_education}' is below the stated '{required_education}' requirement."


def score_candidate_for_job(request: MatchRequest) -> MatchResponse:
    """Calculate explainable weighted score without using protected attributes."""
    job = request.job
    candidate = request.candidate
    weights = request.weights
    limitations: list[str] = []

    candidate_text = " ".join(
        filter(None, [candidate.summary, candidate.experience_text, ", ".join(candidate.skills)])
    )
    job_text = " ".join(
        filter(None, [job.title, job.description, ", ".join(job.required_skills), ", ".join(job.preferred_skills)])
    )

    skill_result = match_skills_hybrid(
        required_skills=job.required_skills,
        preferred_skills=job.preferred_skills,
        candidate_skills=candidate.skills,
        candidate_text=candidate_text,
    )
    skill_score = skill_result["skill_score"]

    exp_score, exp_explanation = _score_experience(
        job.min_experience_years,
        job.max_experience_years,
        candidate.total_experience_years,
        limitations,
    )
    edu_score, edu_explanation = _score_education(
        job.required_education,
        candidate.highest_education,
        limitations,
    )

    sem_sim, active_engine = embedding_engine.compute_similarity(job_text, candidate_text)
    sem_score = round(sem_sim * 100.0, 2)
    if active_engine == "tfidf-fallback":
        limitations.append("Semantic score used TF-IDF fallback (transformer model not loaded).")

    breakdowns = [
        CategoryScore(
            category="skills",
            raw_score=skill_score,
            weight=weights.skill_weight,
            weighted_score=round(skill_score * (weights.skill_weight / 100.0), 2),
            explanation=(
                f"Matched {skill_result['matched_required_count']}/{skill_result['total_required_count']} "
                "required skills using exact, synonym, and concept matching."
            ),
            details={"matched": skill_result["matched_skills"], "missing": skill_result["missing_required_skills"]},
        ),
        CategoryScore(
            category="experience",
            raw_score=exp_score,
            weight=weights.experience_weight,
            weighted_score=round(exp_score * (weights.experience_weight / 100.0), 2),
            explanation=exp_explanation,
        ),
        CategoryScore(
            category="education",
            raw_score=edu_score,
            weight=weights.education_weight,
            weighted_score=round(edu_score * (weights.education_weight / 100.0), 2),
            explanation=edu_explanation,
        ),
        CategoryScore(
            category="semantic",
            raw_score=sem_score,
            weight=weights.semantic_weight,
            weighted_score=round(sem_score * (weights.semantic_weight / 100.0), 2),
            explanation=f"Contextual similarity computed via {active_engine} ({sem_sim:.2f}).",
        ),
    ]

    overall = round(sum(b.weighted_score for b in breakdowns), 2)

    strengths: list[str] = []
    if skill_result["matched_skills"]:
        strengths.append("Matched skills: " + ", ".join(skill_result["matched_skills"][:6]))
    if exp_score >= 90:
        strengths.append("Meets or exceeds stated experience requirement.")
    if edu_score >= 90:
        strengths.append("Education aligns with job requirements.")
    if sem_score >= 65:
        strengths.append("Strong contextual alignment with job description.")

    skill_gaps = [f"Missing required skill: {s}" for s in skill_result["missing_required_skills"]]
    summary = (
        f"Overall relevance score {overall}/100 (Skills {skill_score}/100, "
        f"Experience {exp_score}/100, Education {edu_score}/100, Semantic {sem_score}/100). "
        "AI score is advisory only and requires human recruiter review."
    )

    return MatchResponse(
        overall_score=overall,
        model_version=settings.model_version,
        embedding_model=active_engine,
        matched_skills=skill_result["matched_skills"],
        missing_required_skills=skill_result["missing_required_skills"],
        additional_relevant_skills=skill_result["additional_relevant_skills"],
        semantic_similarity=round(sem_sim, 4),
        strengths=strengths,
        skill_gaps=skill_gaps,
        limitations=limitations,
        explanation_summary=summary,
        breakdowns=breakdowns,
    )
