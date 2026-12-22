"""Hidden Capability Inference Engine (strictly labeled as inferred, never verified)."""

from app.extractors.resume_extractor import extract_skills
from app.extractors.skills_catalog import normalize_skill
from app.schemas.skillgraph import HiddenCapability, ProjectInput

CAPABILITY_RULES: list[dict] = [
    {
        "capability": "Frontend Development",
        "triggers": {"React", "Next.js", "Vue", "Angular", "Tailwind CSS", "HTML", "CSS", "TypeScript"},
        "min_hits": 1,
        "reason": "Project uses modern UI/frontend frameworks or styling technologies.",
    },
    {
        "capability": "Backend Development",
        "triggers": {"FastAPI", "Django", "Flask", "Laravel", "Symfony", "Node.js", "Express", "Spring Boot", "PHP"},
        "min_hits": 1,
        "reason": "Project implements server-side logic or backend framework architecture.",
    },
    {
        "capability": "API Integration & Design",
        "triggers": {"REST API", "GraphQL", "FastAPI", "Laravel", "Express", "Spring Boot"},
        "min_hits": 1,
        "reason": "Project exposes or consumes structured APIs.",
    },
    {
        "capability": "Database Engineering",
        "triggers": {"MySQL", "PostgreSQL", "MongoDB", "Redis", "SQLite", "SQL", "FAISS", "Elasticsearch"},
        "min_hits": 1,
        "reason": "Project persists, queries, or caches data using database engines.",
    },
    {
        "capability": "Full-Stack Application Development",
        "requires_both": (
            {"React", "Next.js", "Vue", "Angular", "HTML"},
            {"FastAPI", "Django", "Laravel", "Node.js", "Express", "Spring Boot", "MySQL", "PostgreSQL", "MongoDB"},
        ),
        "reason": "Project combines frontend UI technologies with backend/database layers.",
    },
    {
        "capability": "Cloud & DevOps Automation",
        "triggers": {"Docker", "Kubernetes", "AWS", "GCP", "Azure", "Terraform", "CI/CD", "Nginx"},
        "min_hits": 1,
        "reason": "Project utilizes containerization, cloud infrastructure, or CI/CD automation.",
    },
    {
        "capability": "NLP & Machine Learning",
        "triggers": {"spaCy", "Sentence Transformers", "Hugging Face", "Scikit-learn", "PyTorch", "TensorFlow", "FAISS"},
        "min_hits": 1,
        "reason": "Project applies NLP, embeddings, or machine learning models.",
    },
]


def discover_hidden_capabilities(
    projects: list[ProjectInput],
    explicit_skills: list[str],
) -> list[HiddenCapability]:
    """Infer capabilities from project descriptions & tech stacks without over-claiming."""
    explicit_set = {normalize_skill(s).lower() for s in explicit_skills}
    discovered: list[HiddenCapability] = []
    seen_caps: set[str] = set()

    for project in projects:
        text_skills = extract_skills(f"{project.title} {project.description or ''}")
        proj_skills = {
            normalize_skill(s)
            for s in ([*project.technologies, *text_skills])
            if s.strip()
        }
        if not proj_skills:
            continue

        for rule in CAPABILITY_RULES:
            cap_name = rule["capability"]
            if cap_name in seen_caps:
                continue

            matched_techs: list[str] = []
            if "requires_both" in rule:
                set_a, set_b = rule["requires_both"]
                hits_a = [s for s in proj_skills if s in set_a]
                hits_b = [s for s in proj_skills if s in set_b]
                if hits_a and hits_b:
                    matched_techs = sorted(set(hits_a + hits_b))
            else:
                hits = [s for s in proj_skills if s in rule["triggers"]]
                if len(hits) >= rule["min_hits"]:
                    matched_techs = sorted(hits)

            if not matched_techs:
                continue

            # Higher confidence when backed by >=2 distinct technologies in the project
            confidence = round(min(0.92, 0.68 + 0.08 * len(matched_techs)), 2)
            novelty_note = (
                "Not explicitly listed as a standalone skill; inferred from project evidence."
                if cap_name.lower() not in explicit_set
                else "Supported by project technologies."
            )

            discovered.append(
                HiddenCapability(
                    capability=cap_name,
                    supporting_project=project.title,
                    technologies_involved=matched_techs,
                    explanation=f"{rule['reason']} {novelty_note}",
                    confidence=confidence,
                    verification_status="inferred",
                )
            )
            seen_caps.add(cap_name)

    return discovered
