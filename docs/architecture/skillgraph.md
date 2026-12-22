# TalentIQ SkillGraph — Knowledge Graph Architecture

## Overview
**TalentIQ SkillGraph** extends TalentIQ with a **Neo4j Community Edition** talent knowledge graph, hidden capability inference engine, explainable job role recommender, and job-specific skill-gap analyzer.

## Architecture Flow
1. **Resume Upload & Parsing:** `ProcessResumeJob` parses PDF/DOCX resumes via FastAPI `/parse-resume` and persists structured records to MySQL.
2. **Async Graph Generation:** `ProcessResumeJob` dispatches `GenerateCandidateSkillGraphJob` on the Redis queue, calling FastAPI `POST /skillgraph/generate`.
3. **Graph Persistence (Neo4j):** `graph_builder.py` marks previous candidate edges `is_outdated = true`, `MERGE`s nodes (`Candidate`, `Skill`, `ProgrammingLanguage`, `Framework`, `Database`, `Tool`, `Project`, `Certification`, `Competency`, `JobRole`, `Industry`), and attaches `evidence_source`, `confidence`, `extraction_method`, and `verification_status` (`verified` vs `inferred`).
4. **Human Verification:** Recruiters inspect the interactive `@xyflow/react` graph on `/skillgraph` and can verify or reject inferred edges via `POST /api/skillgraph/relationships/verify` or `/reject`.
5. **Skill Gap & Recommendations:** Compare any candidate graph against any job opening (`GET /api/skillgraph/jobs/{id}/skill-gaps/{candidateId}`) with explainable coverage scores and learning paths.

## Environment Variables
- `NEO4J_URI=bolt://neo4j:7687`
- `NEO4J_USER=neo4j`
- `NEO4J_PASSWORD=<your_password>`
