from fastapi import APIRouter, Depends, File, HTTPException, UploadFile, status

from app.core.security import verify_service_token
from app.extractors.resume_extractor import parse_resume_text
from app.parsers.document_parser import extract_document_text
from app.schemas.resume import ParsedResumeResponse

router = APIRouter(tags=["Resume Parsing"])


@router.post(
    "/parse-resume",
    response_model=ParsedResumeResponse,
    dependencies=[Depends(verify_service_token)],
)
async def parse_resume_endpoint(file: UploadFile = File(...)) -> ParsedResumeResponse:
    """Extract structured candidate information from an uploaded PDF or DOCX resume."""
    filename = file.filename or "resume"
    data = await file.read()

    if not data:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="Uploaded file is empty.",
        )

    try:
        raw_text, limitations = extract_document_text(data, filename)
    except ValueError as exc:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exc),
        ) from exc

    return parse_resume_text(raw_text, initial_limitations=limitations)
