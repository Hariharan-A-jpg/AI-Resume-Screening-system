import io
import re
from docx import Document
import fitz  # PyMuPDF

from app.core.config import settings


def clean_text(raw: str) -> str:
    """Normalize whitespace, control chars, and line breaks while keeping sections intact."""
    text = raw.replace("\r\n", "\n").replace("\r", "\n").replace("\x00", "")
    text = re.sub(r"[ \t]+", " ", text)
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()


def extract_text_from_pdf(data: bytes) -> tuple[str, list[str]]:
    """Extract text from PDF using PyMuPDF with optional OCR fallback for scanned PDFs."""
    if not data.startswith(b"%PDF-"):
        raise ValueError("Invalid PDF signature.")

    limitations: list[str] = []
    chunks: list[str] = []

    with fitz.open(stream=data, filetype="pdf") as doc:
        for page in doc:
            page_text = page.get_text("text") or ""
            chunks.append(page_text)

        text = clean_text("\n".join(chunks))

        if len(text) < 50:
            if settings.enable_ocr:
                try:
                    import pytesseract
                    from PIL import Image

                    ocr_chunks: list[str] = []
                    for page in doc:
                        pix = page.get_pixmap(dpi=200)
                        img = Image.open(io.BytesIO(pix.tobytes("png")))
                        ocr_chunks.append(pytesseract.image_to_string(img))
                    text = clean_text("\n".join(ocr_chunks))
                    limitations.append("Text extracted via OCR fallback; verify dates and emails.")
                except Exception as exc:  # pragma: no cover - depends on system tesseract
                    limitations.append(f"Scanned PDF detected; OCR fallback failed: {exc}")
            else:
                limitations.append(
                    "Very little selectable text detected (possibly scanned PDF). Enable OCR for image-based PDFs."
                )

    return text, limitations


def extract_text_from_docx(data: bytes) -> tuple[str, list[str]]:
    """Extract paragraphs and table text from DOCX using python-docx."""
    if not data.startswith(b"PK\x03\x04"):
        raise ValueError("Invalid DOCX ZIP signature.")

    limitations: list[str] = []
    doc = Document(io.BytesIO(data))
    parts: list[str] = [p.text for p in doc.paragraphs if p.text.strip()]

    for table in doc.tables:
        for row in table.rows:
            row_text = " | ".join(cell.text.strip() for cell in row.cells if cell.text.strip())
            if row_text:
                parts.append(row_text)

    text = clean_text("\n".join(parts))
    if not text:
        limitations.append("DOCX document contained no extractable text.")

    return text, limitations


def extract_document_text(data: bytes, filename: str) -> tuple[str, list[str]]:
    lower = filename.lower()
    if lower.endswith(".pdf") or data.startswith(b"%PDF-"):
        return extract_text_from_pdf(data)
    if lower.endswith(".docx") or data.startswith(b"PK\x03\x04"):
        return extract_text_from_docx(data)
    raise ValueError("Unsupported file type. Only PDF and DOCX files are supported.")
