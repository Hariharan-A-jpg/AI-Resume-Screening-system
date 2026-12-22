from fastapi import APIRouter, Depends, HTTPException, Query, status

from app.core.security import verify_service_token
from app.graph.capability_inference import discover_hidden_capabilities
from app.graph.graph_builder import (
    generate_candidate_graph,
    get_candidate_graph,
    update_edge_verification,
)
from app.graph.recommender import analyze_skill_gaps
from app.schemas.skillgraph import (
    CandidateGraphResponse,
    GenerateGraphRequest,
    SkillGapRequest,
    SkillGapResponse,
    VerifyEdgeRequest,
)

router = APIRouter(prefix="/skillgraph", tags=["SkillGraph"])


@router.post(
    "/generate",
    response_model=CandidateGraphResponse,
    dependencies=[Depends(verify_service_token)],
)
def generate_graph_endpoint(payload: GenerateGraphRequest) -> CandidateGraphResponse:
    """Build or update a candidate's Neo4j knowledge graph with evidence & capability inference."""
    return generate_candidate_graph(payload)


@router.get(
    "/candidates/{candidate_id}",
    response_model=CandidateGraphResponse,
    dependencies=[Depends(verify_service_token)],
)
def get_candidate_graph_endpoint(
    candidate_id: int,
    view: str = Query(default="complete", pattern="^(complete|skills|projects|recommendations)$"),
) -> CandidateGraphResponse:
    """Return a bounded Neo4j knowledge subgraph for a candidate."""
    return get_candidate_graph(candidate_id=candidate_id, view_mode=view)


@router.post(
    "/candidates/{candidate_id}/skill-gaps",
    response_model=SkillGapResponse,
    dependencies=[Depends(verify_service_token)],
)
def skill_gaps_endpoint(
    candidate_id: int,
    payload: dict,
) -> SkillGapResponse:
    """Compute job-specific skill gaps & learning paths against candidate graph."""
    job_req = SkillGapRequest(**payload["job"])
    candidate_skills: list[str] = payload.get("candidate_skills", [])
    capabilities = discover_hidden_capabilities([], candidate_skills)
    return analyze_skill_gaps(
        req=job_req,
        candidate_id=candidate_id,
        candidate_skills=candidate_skills,
        capabilities=capabilities,
    )


@router.post(
    "/relationships/verify",
    dependencies=[Depends(verify_service_token)],
)
def verify_relationship_endpoint(payload: VerifyEdgeRequest) -> dict:
    """Verify or reject an inferred graph relationship."""
    updated = update_edge_verification(
        candidate_id=payload.candidate_id,
        target_normalized_name=payload.target_normalized_name,
        relationship=payload.relationship,
        decision=payload.decision,
    )
    if not updated:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Matching graph relationship not found.",
        )
    return {"status": "updated", "decision": payload.decision}
