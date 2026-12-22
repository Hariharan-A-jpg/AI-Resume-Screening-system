from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    """Runtime configuration for the TalentIQ AI Microservice."""

    model_config = SettingsConfigDict(env_file=".env", extra="ignore")

    app_name: str = "TalentIQ AI Service"
    model_version: str = "1.0.0"
    embedding_model: str = "sentence-transformers/all-MiniLM-L6-v2"
    ai_service_token: str = "change_me_with_64_char_random_hex"
    enable_ocr: bool = False
    faiss_index_path: str = "/data/faiss"
    log_level: str = "INFO"
    neo4j_uri: str = "bolt://neo4j:7687"
    neo4j_user: str = "neo4j"
    neo4j_password: str = "talentiq_neo4j_pass"


settings = Settings()
