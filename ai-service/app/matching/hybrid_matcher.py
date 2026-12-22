"""Hybrid skill matcher combining exact, synonym, and concept-group matching."""

from app.extractors.skills_catalog import CONCEPT_GROUPS, normalize_skill


def match_skills_hybrid(
    required_skills: list[str],
    preferred_skills: list[str],
    candidate_skills: list[str],
    candidate_text: str,
) -> dict:
    """Compare job skills against candidate skills using exact, synonym & concept rules."""
    cand_norm_map: dict[str, str] = {}
    for raw in candidate_skills:
        norm = normalize_skill(raw)
        cand_norm_map[norm.lower()] = norm

    lower_text = candidate_text.lower()

    def candidate_satisfies(job_skill: str) -> tuple[bool, str | None]:
        norm_req = normalize_skill(job_skill)
        key = norm_req.lower()

        # 1. Exact or synonym match
        if key in cand_norm_map:
            return True, cand_norm_map[key]

        # 2. Concept-group match (e.g., "relational database" <-> MySQL / PostgreSQL)
        for concept, members in CONCEPT_GROUPS.items():
            if concept in key:
                for member in members:
                    if member.lower() in cand_norm_map:
                        return True, f"{cand_norm_map[member.lower()]} (satisfies {norm_req})"

        # 3. Direct presence inside resume text
        if key and key in lower_text:
            return True, norm_req

        return False, None

    matched_required: list[str] = []
    missing_required: list[str] = []
    used_candidate_keys: set[str] = set()

    for req in required_skills:
        ok, label = candidate_satisfies(req)
        if ok and label:
            matched_required.append(label)
            used_candidate_keys.add(normalize_skill(req).lower())
        else:
            missing_required.append(normalize_skill(req))

    matched_preferred: list[str] = []
    for pref in preferred_skills:
        ok, label = candidate_satisfies(pref)
        if ok and label and label not in matched_required:
            matched_preferred.append(label)
            used_candidate_keys.add(normalize_skill(pref).lower())

    additional_relevant = [
        val for key, val in cand_norm_map.items() if key not in used_candidate_keys
    ]

    if required_skills:
        req_ratio = len(matched_required) / len(required_skills)
    else:
        req_ratio = 1.0 if candidate_skills else 0.5

    pref_ratio = (len(matched_preferred) / len(preferred_skills)) if preferred_skills else 1.0
    skill_score = round(min(100.0, (req_ratio * 85.0) + (pref_ratio * 15.0)), 2)

    return {
        "skill_score": skill_score,
        "matched_skills": matched_required + matched_preferred,
        "missing_required_skills": missing_required,
        "additional_relevant_skills": additional_relevant[:15],
        "matched_required_count": len(matched_required),
        "total_required_count": len(required_skills),
    }
