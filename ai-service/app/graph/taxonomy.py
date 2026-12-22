"""Curated SkillGraph taxonomy: node labels, technology dependencies, competencies & target roles."""

from app.extractors.skills_catalog import SKILL_CATEGORIES, normalize_skill

NODE_LABEL_MAP: dict[str, str] = {
    "languages": "ProgrammingLanguage",
    "frameworks": "Framework",
    "databases": "Database",
    "tools_platforms": "Tool",
    "soft_skills": "Competency",
}

# Explicit dependency & support edges: (source_skill, rel_type, target_node, target_label, explanation)
TECH_RELATIONSHIPS: list[tuple[str, str, str, str, str]] = [
    ("React", "DEPENDS_ON", "JavaScript", "ProgrammingLanguage", "React applications are built with JavaScript/TypeScript."),
    ("React", "RELATED_TO", "TypeScript", "ProgrammingLanguage", "TypeScript is widely paired with React for type-safe UIs."),
    ("React", "SUPPORTS", "Frontend Development", "Competency", "React is a core frontend UI framework."),
    ("Next.js", "DEPENDS_ON", "React", "Framework", "Next.js is a full-stack React framework."),
    ("Next.js", "SUPPORTS", "Frontend Development", "Competency", "Next.js powers modern SSR/React web apps."),
    ("Vue", "DEPENDS_ON", "JavaScript", "ProgrammingLanguage", "Vue is a JavaScript UI framework."),
    ("Vue", "SUPPORTS", "Frontend Development", "Competency", "Vue builds interactive frontend interfaces."),
    ("Angular", "DEPENDS_ON", "TypeScript", "ProgrammingLanguage", "Angular applications are written in TypeScript."),
    ("Angular", "SUPPORTS", "Frontend Development", "Competency", "Angular is an enterprise frontend framework."),
    ("Tailwind CSS", "SUPPORTS", "Frontend Development", "Competency", "Tailwind CSS styles modern frontend interfaces."),
    ("FastAPI", "DEPENDS_ON", "Python", "ProgrammingLanguage", "FastAPI is a Python web framework."),
    ("FastAPI", "SUPPORTS", "Backend Development", "Competency", "FastAPI builds high-performance REST APIs."),
    ("FastAPI", "SUPPORTS", "API Integration", "Competency", "FastAPI provides OpenAPI/REST endpoints."),
    ("Django", "DEPENDS_ON", "Python", "ProgrammingLanguage", "Django is a Python web framework."),
    ("Django", "SUPPORTS", "Backend Development", "Competency", "Django powers backend services and ORMs."),
    ("Laravel", "DEPENDS_ON", "PHP", "ProgrammingLanguage", "Laravel is a PHP backend framework."),
    ("Laravel", "SUPPORTS", "Backend Development", "Competency", "Laravel powers enterprise APIs, queues, and auth."),
    ("Spring Boot", "DEPENDS_ON", "Java", "ProgrammingLanguage", "Spring Boot is built on Java."),
    ("Spring Boot", "SUPPORTS", "Backend Development", "Competency", "Spring Boot builds production backend microservices."),
    ("Node.js", "DEPENDS_ON", "JavaScript", "ProgrammingLanguage", "Node.js runs JavaScript on the server."),
    ("Node.js", "SUPPORTS", "Backend Development", "Competency", "Node.js powers server-side APIs and services."),
    ("Express", "DEPENDS_ON", "Node.js", "Framework", "Express is a minimalist Node.js web framework."),
    ("MySQL", "PART_OF", "Relational Database", "Technology", "MySQL is an open-source relational database."),
    ("MySQL", "SUPPORTS", "Database Engineering", "Competency", "MySQL stores structured relational data."),
    ("PostgreSQL", "PART_OF", "Relational Database", "Technology", "PostgreSQL is an advanced relational database."),
    ("PostgreSQL", "SUPPORTS", "Database Engineering", "Competency", "PostgreSQL powers relational queries and indexing."),
    ("MongoDB", "SUPPORTS", "Database Engineering", "Competency", "MongoDB stores flexible document collections."),
    ("Redis", "SUPPORTS", "Database Engineering", "Competency", "Redis provides in-memory caching and job queues."),
    ("Docker", "SUPPORTS", "Cloud & DevOps", "Competency", "Docker packages applications into portable containers."),
    ("Kubernetes", "DEPENDS_ON", "Docker", "Tool", "Kubernetes orchestrates containerized workloads."),
    ("Kubernetes", "SUPPORTS", "Cloud & DevOps", "Competency", "Kubernetes automates container scaling and deployment."),
    ("AWS", "SUPPORTS", "Cloud & DevOps", "Competency", "AWS provides cloud compute, storage, and managed services."),
    ("Terraform", "SUPPORTS", "Cloud & DevOps", "Competency", "Terraform defines Infrastructure as Code."),
    ("CI/CD", "SUPPORTS", "Cloud & DevOps", "Competency", "CI/CD automates testing and deployment pipelines."),
    ("spaCy", "DEPENDS_ON", "Python", "ProgrammingLanguage", "spaCy is a Python NLP library."),
    ("spaCy", "SUPPORTS", "NLP & Machine Learning", "Competency", "spaCy performs tokenization, NER, and text processing."),
    ("Sentence Transformers", "DEPENDS_ON", "Python", "ProgrammingLanguage", "Sentence Transformers runs on Python & PyTorch."),
    ("Sentence Transformers", "SUPPORTS", "NLP & Machine Learning", "Competency", "Generates dense semantic embeddings."),
    ("Scikit-learn", "DEPENDS_ON", "Python", "ProgrammingLanguage", "Scikit-learn is a Python ML library."),
    ("Scikit-learn", "SUPPORTS", "NLP & Machine Learning", "Competency", "Provides classical ML models and similarity metrics."),
    ("PyTorch", "DEPENDS_ON", "Python", "ProgrammingLanguage", "PyTorch is a Python deep learning framework."),
    ("PyTorch", "SUPPORTS", "NLP & Machine Learning", "Competency", "Powers neural network training and inference."),
    ("FAISS", "SUPPORTS", "NLP & Machine Learning", "Competency", "FAISS accelerates vector similarity search."),
]

TARGET_JOB_ROLES: list[dict] = [
    {
        "role": "Frontend Developer",
        "industry": "Software & SaaS",
        "required": ["React", "JavaScript", "TypeScript", "HTML", "CSS"],
        "preferred": ["Tailwind CSS", "Next.js", "REST API", "Git"],
    },
    {
        "role": "Backend Developer",
        "industry": "Software & SaaS",
        "required": ["Python", "PHP", "Laravel", "FastAPI", "MySQL", "PostgreSQL", "REST API"],
        "preferred": ["Redis", "Docker", "Git"],
    },
    {
        "role": "Full Stack Developer",
        "industry": "Software & SaaS",
        "required": ["React", "TypeScript", "JavaScript", "Node.js", "PostgreSQL", "REST API"],
        "preferred": ["Docker", "Next.js", "Tailwind CSS", "Git"],
    },
    {
        "role": "Python Developer",
        "industry": "Software & AI",
        "required": ["Python", "FastAPI", "Django", "PostgreSQL", "REST API"],
        "preferred": ["Docker", "Redis", "Git"],
    },
    {
        "role": "Machine Learning Engineer",
        "industry": "AI & Data Science",
        "required": ["Python", "Scikit-learn", "PyTorch", "spaCy", "Sentence Transformers"],
        "preferred": ["Hugging Face", "FAISS", "FastAPI", "Docker"],
    },
    {
        "role": "Data Analyst",
        "industry": "Analytics & BI",
        "required": ["SQL", "Python", "MySQL", "PostgreSQL"],
        "preferred": ["Communication", "Problem Solving"],
    },
    {
        "role": "DevOps Engineer",
        "industry": "Cloud & Infrastructure",
        "required": ["Docker", "Kubernetes", "AWS", "CI/CD", "Linux"],
        "preferred": ["Terraform", "Nginx", "Git"],
    },
    {
        "role": "Cloud Engineer",
        "industry": "Cloud & Infrastructure",
        "required": ["AWS", "Docker", "Kubernetes", "Terraform", "Linux"],
        "preferred": ["GCP", "Azure", "CI/CD"],
    },
]

LEARNING_HINTS: dict[str, str] = {
    "Spring Boot": "Build a REST microservice with Spring Boot, JPA, and MySQL.",
    "Docker": "Containerize an existing API + database with a Dockerfile and Compose.",
    "Kubernetes": "Deploy a multi-service app to a local cluster (kind/minikube) with health probes.",
    "TypeScript": "Migrate a React/Node module to strict TypeScript interfaces.",
    "FastAPI": "Create a typed FastAPI service with Pydantic validation and pytest.",
    "Terraform": "Provision VPC/storage resources declaratively using Terraform modules.",
}


def classify_skill_node_label(skill_name: str) -> str:
    norm = normalize_skill(skill_name)
    for cat, items in SKILL_CATEGORIES.items():
        if norm in items:
            return NODE_LABEL_MAP.get(cat, "Skill")
    return "Skill"
