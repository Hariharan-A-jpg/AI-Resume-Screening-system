# TalentIQ Database Schema & ER Diagram

Normalized MySQL 8.4 schema implementing all 24 core domain tables plus Sanctum & RBAC pivots.

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    ROLES }o--o{ PERMISSIONS : grants
    USERS ||--o| USER_PROFILES : has
    USERS ||--o| CANDIDATES : owns
    USERS ||--o{ JOBS : creates
    USERS ||--o{ RESUMES : uploads
    USERS ||--o{ AUDIT_LOGS : triggers
    USERS ||--o{ ASSISTANT_CONVERSATIONS : starts

    SCORING_CONFIGURATIONS ||--o{ JOBS : configures
    JOBS ||--o{ JOB_SKILLS : requires
    JOBS ||--o{ APPLICATIONS : receives

    CANDIDATES ||--o{ RESUMES : submits
    CANDIDATES ||--o{ CANDIDATE_SKILLS : has
    CANDIDATES ||--o{ CANDIDATE_EDUCATION : has
    CANDIDATES ||--o{ CANDIDATE_EXPERIENCE : has
    CANDIDATES ||--o{ CANDIDATE_PROJECTS : has
    CANDIDATES ||--o{ CERTIFICATIONS : holds
    CANDIDATES ||--o{ APPLICATIONS : submits

    APPLICATIONS ||--o{ SCREENING_RESULTS : produces
    APPLICATIONS ||--o{ CANDIDATE_STATUS_HISTORY : tracks
    APPLICATIONS ||--o{ RECRUITER_NOTES : annotates
    RESUMES ||--o{ APPLICATIONS : backs

    AI_MODEL_VERSIONS ||--o{ SCREENING_RESULTS : versions
    SCORING_CONFIGURATIONS ||--o{ SCREENING_RESULTS : weights
    SCREENING_RESULTS ||--o{ SCREENING_SCORE_BREAKDOWNS : details

    ASSISTANT_CONVERSATIONS ||--o{ ASSISTANT_MESSAGES : contains
```

## Key Integrity Rules
- `applications`: unique constraint on `(job_id, candidate_id)` prevents duplicate applications.
- `job_skills`: unique constraint on `(job_id, normalized_name, requirement_level)`.
- `candidate_skills`: unique constraint on `(candidate_id, normalized_name)`.
- `resumes`: indexed `sha256_hash` + `is_duplicate` + `duplicate_of_resume_id` for duplicate detection without unsafe auto-merging.
- `screening_score_breakdowns`: unique constraint on `(screening_result_id, category)`.
- Default `scoring_configurations`: Skills `40%`, Experience `25%`, Education `15%`, Semantic `20%` (total `100%`).
