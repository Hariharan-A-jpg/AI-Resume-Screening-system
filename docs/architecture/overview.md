# TalentIQ Architecture & AI Screening Workflow

## System Architecture

```mermaid
flowchart LR
    U["Users (Admin / Recruiter / Candidate)"] --> FE["React 19 + TS + Vite<br/>(:5173)"]
    FE -->|"REST API + Sanctum Bearer"| NX["Nginx Gateway (:8080)"]
    NX --> API["Laravel API (PHP 8.3)"]
    API --> DB[("MySQL 8.4<br/>24 Core Tables")]
    API --> RD[("Redis 7<br/>Queues & Cache")]
    RD --> QW["Queue Worker<br/>(ParseResumeJob / ScreenApplicationJob)"]
    QW -->|"X-AI-Service-Token"| AI["FastAPI AI Service (:8001)"]
    API -->|"JD Analysis & Health"| AI
    AI --> FA["FAISS Vector Index"]
    API --> ST["Private Resume Storage<br/>(Outside Web Root)"]
```

## AI Screening Pipeline

```mermaid
flowchart TD
    A["Resume Upload (PDF/DOCX)"] --> B["MIME + Magic-Byte + SHA-256 Check"]
    B --> C["Private Storage + Duplicate Flag"]
    C --> D["ProcessResumeJob (Redis Queue)"]
    D --> E["FastAPI /parse-resume<br/>(PyMuPDF / python-docx / Optional OCR)"]
    E --> F["Structured JSON Saved to MySQL<br/>(No invented missing values)"]
    F --> G["ScreenApplicationJob<br/>(Protected attributes excluded)"]
    G --> H["Hybrid Matcher<br/>(Exact + Synonym + Concept + Semantic)"]
    H --> I["Weighted Scorer (40/25/15/20 = 100%)"]
    I --> J["RankingService Recalculates Ranks"]
    J --> K["Human Recruiter Review & Decision"]
```

## Fairness & Explainability Controls
- Protected attributes (name, gender, age, photo, nationality, religion, disability, caste) are **never** passed into `ScreenApplicationJob` scoring payloads or `/match`.
- Every score stores the AI model version, scoring configuration version, 4 category breakdowns, matched skills, missing required skills, and honest missing-data limitations.
- AI outputs are strictly advisory — all shortlisting, interviewing, and rejection actions require a recorded human recruiter decision and are logged in `audit_logs`.
