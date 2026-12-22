"""Semantic embedding & cosine similarity helper with Sentence Transformers and TF-IDF fallback."""

from __future__ import annotations

import logging
import os
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

from app.core.config import settings

logger = logging.getLogger(__name__)


class EmbeddingEngine:
    """Lazy-loads SentenceTransformer model; falls back to TF-IDF if offline/unavailable."""

    def __init__(self) -> None:
        self._model = None
        self._attempted_load = False

    def _get_model(self):
        if self._attempted_load:
            return self._model
        self._attempted_load = True
        try:
            from sentence_transformers import SentenceTransformer

            self._model = SentenceTransformer(settings.embedding_model)
            logger.info("Loaded embedding model: %s", settings.embedding_model)
        except Exception as exc:
            logger.warning(
                "SentenceTransformer unavailable (%s); falling back to TF-IDF similarity.",
                exc,
            )
            self._model = None
        return self._model

    def compute_similarity(self, text_a: str, text_b: str) -> tuple[float, str]:
        """Return (cosine_similarity in [0, 1], active_engine_name)."""
        a = text_a.strip()
        b = text_b.strip()
        if not a or not b:
            return 0.0, "empty_input"

        model = self._get_model()
        if model is not None:
            vectors = model.encode([a, b], normalize_embeddings=True)
            sim = float(np.dot(vectors[0], vectors[1]))
            return max(0.0, min(1.0, sim)), settings.embedding_model

        vectorizer = TfidfVectorizer(ngram_range=(1, 2), stop_words="english")
        try:
            matrix = vectorizer.fit_transform([a, b])
            sim = float(cosine_similarity(matrix[0:1], matrix[1:2])[0][0])
        except ValueError:
            sim = 0.0
        return max(0.0, min(1.0, sim)), "tfidf-fallback"

    def persist_faiss_vector(self, vector_id: int, text: str) -> bool:
        """Optionally persist normalized embedding vector into local FAISS index."""
        model = self._get_model()
        if model is None:
            return False
        try:
            import faiss

            os.makedirs(settings.faiss_index_path, exist_ok=True)
            index_file = os.path.join(settings.faiss_index_path, "candidates.index")
            vec = model.encode([text], normalize_embeddings=True).astype("float32")
            dim = vec.shape[1]

            if os.path.exists(index_file):
                index = faiss.read_index(index_file)
            else:
                index = faiss.IndexIDMap(faiss.IndexFlatIP(dim))

            ids = np.array([vector_id], dtype="int64")
            index.add_with_ids(vec, ids)
            faiss.write_index(index, index_file)
            return True
        except Exception as exc:
            logger.warning("FAISS persistence skipped: %s", exc)
            return False


embedding_engine = EmbeddingEngine()
