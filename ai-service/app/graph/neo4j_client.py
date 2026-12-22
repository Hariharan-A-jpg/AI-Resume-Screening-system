"""Neo4j Community Edition driver wrapper and SkillGraph schema manager."""

from __future__ import annotations

import logging
from contextlib import contextmanager
from typing import Any, Iterator

from neo4j import Driver, GraphDatabase, Session

from app.core.config import settings

logger = logging.getLogger(__name__)

# Uniqueness constraints prevent duplicate nodes across asynchronous jobs
SCHEMA_STATEMENTS: list[str] = [
    "CREATE CONSTRAINT candidate_mysql_id IF NOT EXISTS FOR (c:Candidate) REQUIRE c.mysql_id IS UNIQUE",
    "CREATE CONSTRAINT skill_norm IF NOT EXISTS FOR (s:Skill) REQUIRE s.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT tech_norm IF NOT EXISTS FOR (t:Technology) REQUIRE t.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT lang_norm IF NOT EXISTS FOR (l:ProgrammingLanguage) REQUIRE l.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT framework_norm IF NOT EXISTS FOR (f:Framework) REQUIRE f.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT tool_norm IF NOT EXISTS FOR (t:Tool) REQUIRE t.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT db_norm IF NOT EXISTS FOR (d:Database) REQUIRE d.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT project_key IF NOT EXISTS FOR (p:Project) REQUIRE p.project_key IS UNIQUE",
    "CREATE CONSTRAINT job_role_norm IF NOT EXISTS FOR (r:JobRole) REQUIRE r.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT industry_norm IF NOT EXISTS FOR (i:Industry) REQUIRE i.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT cert_norm IF NOT EXISTS FOR (c:Certification) REQUIRE c.normalized_name IS UNIQUE",
    "CREATE CONSTRAINT comp_norm IF NOT EXISTS FOR (c:Competency) REQUIRE c.normalized_name IS UNIQUE",
    "CREATE INDEX job_mysql_id IF NOT EXISTS FOR (r:JobRole) ON (r.mysql_job_id)",
]


class Neo4jClient:
    """Thread-safe Neo4j driver manager with connection pooling and schema setup."""

    def __init__(self) -> None:
        self._driver: Driver | None = None

    def connect(self) -> Driver:
        if self._driver is None:
            self._driver = GraphDatabase.driver(
                settings.neo4j_uri,
                auth=(settings.neo4j_user, settings.neo4j_password),
                max_connection_pool_size=25,
            )
        return self._driver

    def close(self) -> None:
        if self._driver is not None:
            self._driver.close()
            self._driver = None

    @contextmanager
    def session(self) -> Iterator[Session]:
        driver = self.connect()
        with driver.session() as session:
            yield session

    def ensure_schema(self) -> None:
        """Create constraints and indexes idempotently."""
        try:
            with self.session() as session:
                for stmt in SCHEMA_STATEMENTS:
                    session.run(stmt).consume()
            logger.info("Neo4j SkillGraph schema constraints verified (%d rules).", len(SCHEMA_STATEMENTS))
        except Exception as exc:
            logger.warning("Neo4j schema initialization deferred: %s", exc)

    def health_check(self) -> dict[str, Any]:
        try:
            with self.session() as session:
                record = session.run("RETURN 1 AS ok").single()
                return {"status": "ok" if record and record["ok"] == 1 else "degraded"}
        except Exception as exc:
            return {"status": "unreachable", "detail": str(exc)}


neo4j_client = Neo4jClient()
