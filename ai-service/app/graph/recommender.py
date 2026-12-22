"""Job Role Recommendation and Skill Gap Analysis engines (bias-free, explainable)."""

from app.extractors.skills_catalog import CONCEPT_GROUPS, normalize_skill
from app.graph.taxonomy import LEARNING_HINTS, TARGET_JOB_ROLES
from app.schemas.skillgraph import (
    HiddenCapability,
    ProjectInput,
    RoleRecommendation,
    SkillGapRequest,
    SkillGapResponse,
)


def _expand_skill_set(skills: list[str]) -> set[str]:
    return {normalize_skill(s).lower() for s in skills if s.strip()}


def recommend_job_roles(
    explicit_skills: list[str],
    projects: list[ProjectInput],
    capabilities: list[HiddenCapability],
    experience_years: float | None = None,
) -> list[RoleRecommendation]:
    """Rank target job roles based on explicit skills, project tech, and capabilities."""
    project_skills = [t for p in projects for t in p.technologies]
    candidate_set = _expand_skill_set([*explicit_skills, *project_skills])
    cap_names = [c.capability for c in capabilities]

    recommendations: list[RoleRecommendation] = []

    for role_def in TARGET_JOB_ROLES:
        req = role_def["required"]
        pref = role_def["preferred"]

        matched: list[str] = []
        missing: list[str] = []
        for s in req:
            if normalize_skill(s).lower() in candidate_set:
                matched.append(s)
            else:
                missing.append(s)

        pref_hits = [s for s in pref if normalize_skill(s).lower() in candidate_set]

        if not matched and not pref_hits:
            continue

        req_ratio = len(matched) / max(len(req), 1)
        pref_ratio = len(pref_hits) / max(len(pref), 1)
        exp_bonus = 6.0 if (experience_years or 0) >= 3.0 else 2.0

        score = round(min(98.0, (req_ratio * 76.0) + (pref_ratio * 18.0) + exp_bonus), 1)

        supporting_projects = [
            p.title
            for p in projects
            if any(normalize_skill(t) in matched or normalize_skill(t) in pref_hits for t in p.technologies)
        ]

        explanation = (
            f"Matched {len(matched)}/{len(req)} core skills"
            + (f" and {len(pref_hits)} preferred skills" if pref_hits else "")
            + (f" backed by {len(supporting_projects)} project(s)." if supporting_projects else ".")
        )

        recommendations.append(
            RoleRecommendation(
                role=role_def["role"],
                industry=role_def["industry"],
                compatibility_score=score,
                matching_skills=matched + pref_hits,
                missing_skills=missing,
                supporting_projects=supporting_projects,
                related_capabilities=cap_names[:4],
                explanation=explanation,
            )
        )

    recommendations.sort(key=lambda r: r.compatibility_score, reverse=True)
    return recommendations[:6]


def analyze_skill_gaps(
    req: SkillGapRequest,
    candidate_id: int,
    candidate_skills: list[str],
    capabilities: list[HiddenCapability],
) -> SkillGapResponse:
    """Compare candidate skills against a specific job's required & preferred skills."""
    cand_set = _expand_skill_set(candidate_skills)
    matching: list[str] = []
    missing: list[str] = []

    for skill in req.required_skills:
        norm = normalize_skill(skill)
        key = norm.lower()
        satisfied = key in cand_set
        if not satisfied:
            for concept, members in CONCEPT_GROUPS.items():
                if concept in key and any(m.lower() in cand_set for m in members):
                    satisfied = True
                    break
        if satisfied:
            matching.append(norm)
        else:
            missing.append(norm)

    preferred_gaps = [
        normalize_skill(s)
        for s in req.preferred_skills
        if normalize_skill(s).lower() not in cand_set
    ]

    coverage = (
        round((len(matching) / len(req.required_skills)) * 100.0, 1)
        if req.required_skills
        else 100.0
    )

    learning_recs = [
        {
            "skill": m,
            "priority": "required",
            "reason": f"Required for {req.job_title} and not found in candidate resume or project tech.",
            "suggestion": LEARNING_HINTS.get(
                m, f"Complete a hands-on project demonstrating {m} and document outcomes."
            ),
        }
        for m in missing
    ]

    return SkillGapResponse(
        job_id=req.job_id,
        job_title=req.job_title,
        candidate_id=candidate_id,
        matching_skills=matching,
        missing_skills=missing,
        preferred_gaps=preferred_gaps,
        related_capabilities=[c.capability for c in capabilities],
        learning_recommendations=learning_recs,
        coverage_percent=coverage,
    )
