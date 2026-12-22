"""Normalized skill taxonomy and synonym mappings for resume & JD intelligence."""

SKILL_CATEGORIES: dict[str, list[str]] = {
    "languages": [
        "Python", "PHP", "JavaScript", "TypeScript", "Java", "C#", "C++", "Go",
        "Rust", "Ruby", "Kotlin", "Swift", "SQL", "HTML", "CSS", "Bash", "R",
    ],
    "frameworks": [
        "React", "Next.js", "Vue", "Angular", "Laravel", "Symfony", "Django",
        "FastAPI", "Flask", "Node.js", "Express", "Spring Boot", "ASP.NET",
        "Tailwind CSS", "PyTorch", "TensorFlow", "Scikit-learn", "spaCy",
        "Hugging Face", "Sentence Transformers", "LangChain",
    ],
    "databases": [
        "MySQL", "PostgreSQL", "SQLite", "MongoDB", "Redis", "Oracle",
        "SQL Server", "Elasticsearch", "DynamoDB", "FAISS", "Pinecone",
    ],
    "tools_platforms": [
        "Docker", "Kubernetes", "AWS", "GCP", "Azure", "Git", "GitHub",
        "GitLab", "CI/CD", "Nginx", "Linux", "Terraform", "Jenkins",
        "Jira", "REST API", "GraphQL", "Kafka", "RabbitMQ",
    ],
    "soft_skills": [
        "Communication", "Leadership", "Problem Solving", "Teamwork",
        "Agile", "Scrum", "Project Management", "Mentoring", "Collaboration",
    ],
}

# Maps common aliases / variations to canonical skill name
SKILL_SYNONYMS: dict[str, str] = {
    "js": "JavaScript",
    "ts": "TypeScript",
    "reactjs": "React",
    "react.js": "React",
    "nextjs": "Next.js",
    "vuejs": "Vue",
    "vue.js": "Vue",
    "nodejs": "Node.js",
    "node": "Node.js",
    "postgres": "PostgreSQL",
    "psql": "PostgreSQL",
    "mariadb": "MySQL",
    "mssql": "SQL Server",
    "sklearn": "Scikit-learn",
    "scikit learn": "Scikit-learn",
    "huggingface": "Hugging Face",
    "restful": "REST API",
    "rest apis": "REST API",
    "tailwind": "Tailwind CSS",
    "k8s": "Kubernetes",
    "amazon web services": "AWS",
    "google cloud": "GCP",
    "github actions": "CI/CD",
    "py": "Python",
}

# Conceptual group mappings (for non-keyword semantic boost)
CONCEPT_GROUPS: dict[str, list[str]] = {
    "relational database": ["MySQL", "PostgreSQL", "Oracle", "SQL Server", "SQLite", "SQL"],
    "rdbms": ["MySQL", "PostgreSQL", "Oracle", "SQL Server", "SQLite"],
    "nosql": ["MongoDB", "Redis", "DynamoDB", "Elasticsearch"],
    "vector database": ["FAISS", "Pinecone", "Elasticsearch"],
    "containerization": ["Docker", "Kubernetes"],
    "cloud": ["AWS", "GCP", "Azure"],
    "nlp": ["spaCy", "Hugging Face", "Sentence Transformers", "PyTorch", "TensorFlow"],
    "machine learning": ["Scikit-learn", "PyTorch", "TensorFlow", "Python"],
    "frontend": ["React", "Vue", "Angular", "TypeScript", "JavaScript", "Tailwind CSS"],
    "backend": ["Laravel", "PHP", "FastAPI", "Django", "Node.js", "Spring Boot", "Python"],
}

ALL_CANONICAL_SKILLS: list[str] = [
    skill for skills in SKILL_CATEGORIES.values() for skill in skills
]


def normalize_skill(name: str) -> str:
    """Return canonical skill display name if known, else trimmed input."""
    cleaned = " ".join(name.strip().split())
    lower = cleaned.lower()
    if lower in SKILL_SYNONYMS:
        return SKILL_SYNONYMS[lower]
    for canonical in ALL_CANONICAL_SKILLS:
        if canonical.lower() == lower:
            return canonical
    return cleaned


def categorize_skills(skills: list[str]) -> dict[str, list[str]]:
    grouped: dict[str, list[str]] = {k: [] for k in SKILL_CATEGORIES}
    for skill in skills:
        for cat, cat_skills in SKILL_CATEGORIES.items():
            if skill in cat_skills and skill not in grouped[cat]:
                grouped[cat].append(skill)
    return {k: v for k, v in grouped.items() if v}
