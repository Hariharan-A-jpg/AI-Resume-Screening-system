# TalentIQ — AI-Powered Recruitment Intelligence & Resume Screening System

Enterprise recruitment intelligence platform built with React + TypeScript, Laravel (PHP 8.3+), MySQL 8, Redis, FastAPI (Python 3.11+), Sentence Transformers, spaCy, and FAISS.

## Architecture

- **Frontend (`frontend/`)**: React 19, TypeScript, Vite, Tailwind CSS v4, Framer Motion, Recharts, TanStack Query, React Hook Form + Zod, Axios
- **Backend (`backend/`)**: Laravel API (PHP 8.3+), Sanctum Auth, Eloquent ORM, Redis Queues & Scheduler, OpenAPI docs
- **AI Microservice (`ai-service/`)**: FastAPI, PyMuPDF, python-docx, spaCy, Sentence Transformers, Scikit-learn, FAISS
- **Infrastructure (`infrastructure/`)**: Docker Compose, Nginx, MySQL 8.4, Redis 7

## Quick Start (Docker)

```powershell
Copy-Item .env.example .env
docker compose up -d --build
```

Services:
- Frontend: `http://localhost:5173`
- Backend API (Nginx): `http://localhost:8080/api`
- AI Service (internal only): `http://ai-service:8001`
- MySQL: `localhost:3306`
- Redis: `localhost:6379`

## Development Phases

- [x] Phase 1: Project initialization and environment setup
- [x] Phase 2: Database architecture and migrations
- [x] Phase 3: Authentication and role-based access
- [x] Phase 4: Frontend design system and application layouts
- [x] Phase 5: Job management module
- [x] Phase 6: Resume upload and secure storage
- [x] Phase 7: Resume parsing AI microservice
- [x] Phase 8: Job description analysis
- [x] Phase 9: Semantic matching engine
- [x] Phase 10: Candidate scoring and ranking
- [x] Phase 11: Recruiter dashboard
- [x] Phase 12: Candidate management and comparison
- [x] Phase 13: AI recruitment assistant
- [x] Phase 14: Analytics and reporting
- [x] Phase 15: Notifications and background jobs
- [x] Phase 16: Security and performance optimization
- [x] Phase 17: Complete integration and automated testing
- [x] Phase 18: Documentation and deployment readiness
