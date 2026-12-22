from fastapi import APIRouter, Depends

from app.core.security import verify_service_token
from app.extractors.jd_analyzer import analyze_job_description
from app.schemas.matching import (
    AnalyzeJdRequest,
    AnalyzeJdResponse,
    MatchRequest,
    MatchResponse,
)
from app.scoring.weighted_scorer import score_candidate_for_job

router = APIRouter(tags=["JD Analysis & Matching"])


@router.post(
    "/analyze-jd",
    response_model=AnalyzeJdResponse,
    dependencies=[Depends(verify_service_token)],
)
def analyze_jd_endpoint(payload: AnalyzeJdRequest) -> AnalyzeJdResponse:
    """Extract structured skills, experience, education, and keywords from a job description."""
    return analyze_job_description(payload.title, payload.description)


@router.post(
    "/match",
    response_model=MatchResponse,
    dependencies=[Depends(verify_service_token)],
)
def match_endpoint(payload: MatchRequest) -> MatchResponse:
    """Evaluate a candidate against a job using hybrid semantic matching and weighted scoring."""
    return score_candidate_for_job(payload)
