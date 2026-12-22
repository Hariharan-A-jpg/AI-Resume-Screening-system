from fastapi import APIRouter

from app.core.config import settings
from app.graph.neo4j_client import neo4j_client

router = APIRouter(tags=["Health"])


@router.get("/health")
def health_check() -> dict:
    """Service liveness, Neo4j graph connectivity, and configuration metadata."""
    return {
        "status": "ok",
        "service": settings.app_name,
        "model_version": settings.model_version,
        "embedding_model": settings.embedding_model,
        "ocr_enabled": settings.enable_ocr,
        "neo4j": neo4j_client.health_check(),
    }
