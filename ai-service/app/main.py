from contextlib import asynccontextmanager
from fastapi import FastAPI

from app.api.analyze import router as analyze_router
from app.api.health import router as health_router
from app.api.parse import router as parse_router
from app.api.skillgraph import router as skillgraph_router
from app.core.config import settings
from app.graph.neo4j_client import neo4j_client


@asynccontextmanager
async def lifespan(_app: FastAPI):
    neo4j_client.ensure_schema()
    yield
    neo4j_client.close()


app = FastAPI(
    title=settings.app_name,
    version=settings.model_version,
    description="NLP, Resume Parsing, JD Analysis, Semantic Matching & SkillGraph Engine for TalentIQ.",
    lifespan=lifespan,
)

app.include_router(health_router)
app.include_router(parse_router)
app.include_router(analyze_router)
app.include_router(skillgraph_router)
