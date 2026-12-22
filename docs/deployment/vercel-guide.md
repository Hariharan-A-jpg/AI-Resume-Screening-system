# Deploying TalentIQ with Vercel (Frontend) + Docker Host (Backend & AI)

## Architecture Note
- **Vercel** hosts the **React + TypeScript + Vite frontend (`frontend/`)** globally on its Edge CDN.
- **Laravel PHP 8.3 (`backend/`), FastAPI + PyTorch AI (`ai-service/`), MySQL 8.4, Redis 7, and Neo4j 5** require persistent containers/databases and cannot run inside Vercel's stateless serverless functions. Host them on **Railway**, **Render**, **Fly.io**, or an **Ubuntu VPS** using `docker-compose.prod.yml`.

## Step 1: Deploy Backend + AI + Databases
1. Deploy `backend/`, `ai-service/`, `mysql`, `redis`, and `neo4j` on Railway, Render, or a VPS.
2. Set `FRONTEND_URL=https://your-app.vercel.app` in `backend/.env` so Laravel CORS allows your Vercel domain.
3. Confirm `https://your-api-domain.com/api/health` returns `{"status":"ok"}`.

## Step 2: Deploy Frontend to Vercel
1. In Vercel Dashboard, click **Add New → Project** and import `Hariharan-A-jpg/AI-Resume-Screening-system`.
2. Set **Root Directory** to `frontend`.
3. Add Environment Variable:
   - `VITE_API_BASE_URL` = `https://your-api-domain.com/api`
   - `VITE_APP_NAME` = `TalentIQ`
4. Click **Deploy** (`frontend/vercel.json` handles Vite build & React Router SPA rewrites automatically).
