# TalentIQ Production Deployment Guide

## 1. Server Prerequisites
- Ubuntu 22.04+ / Debian 12+ (or any Linux VPS with 4+ GB RAM recommended for PyTorch + Neo4j + MySQL)
- Docker Engine & Docker Compose v2
- Domain name pointing to your server IP (for HTTPS via Nginx/Certbot or Cloudflare)

## 2. Production Environment Setup
```bash
git clone <your-repo-url> talentiq && cd talentiq
cp .env.example .env
cp backend/.env.example backend/.env
```
Update `.env` and `backend/.env` with strong production secrets:
- `APP_ENV=production`, `APP_DEBUG=false`
- `APP_URL=https://your-domain.com`, `FRONTEND_URL=https://your-domain.com`
- `VITE_API_BASE_URL=/api`
- Strong `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `NEO4J_PASSWORD`, and 64-hex `AI_SERVICE_TOKEN`
- Configure `MAIL_MAILER=smtp` with your SMTP provider for verification & password-reset emails

## 3. Build & Launch Production Stack
```bash
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec backend composer install --no-dev --optimize-autoloader
docker compose -f docker-compose.prod.yml exec backend php artisan key:generate --force
docker compose -f docker-compose.prod.yml exec backend php artisan migrate --force
docker compose -f docker-compose.prod.yml exec backend php artisan db:seed --class=RolePermissionSeeder --force
docker compose -f docker-compose.prod.yml exec backend php artisan db:seed --class=AiModelAndScoringSeeder --force
docker compose -f docker-compose.prod.yml exec backend php artisan config:cache
docker compose -f docker-compose.prod.yml exec backend php artisan route:cache
```

## 4. Permissions & Health Verification
```bash
docker compose -f docker-compose.prod.yml exec backend chown -R www-data:www-data storage bootstrap/cache
curl -s http://localhost/api/health
```
Place a TLS reverse proxy (Caddy, Nginx + Certbot, or Cloudflare Tunnel) in front of port `80` so all traffic is served over HTTPS.
