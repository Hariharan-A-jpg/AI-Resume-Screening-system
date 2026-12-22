"""Neo4j Knowledge Graph Builder & Query Service for TalentIQ SkillGraph."""

from __future__ import annotations

from datetime import datetime, timezone
import logging

from app.extractors.skills_catalog import normalize_skill
from app.graph.capability_inference import discover_hidden_capabilities
from app.graph.neo4j_client import neo4j_client
from app.graph.recommender import recommend_job_roles
from app.graph.taxonomy import TECH_RELATIONSHIPS, classify_skill_node_label
from app.schemas.skillgraph import (
    CandidateGraphResponse,
    GenerateGraphRequest,
    SkillGraphEdge,
    SkillGraphNode,
)

logger = logging.getLogger(__name__)


def _now_iso() -> str:
    return datetime.now(timezone.utc).isoformat()


def _node_id(label: str, key: str | int) -> str:
    return f"{label}:{key}"


def generate_candidate_graph(req: GenerateGraphRequest) -> CandidateGraphResponse:
    """Persist candidate, skills, projects, capabilities, and role links idempotently in Neo4j."""
    now = _now_iso()
    capabilities = discover_hidden_capabilities(req.projects, req.explicit_skills)
    recommendations = recommend_job_roles(
        explicit_skills=req.explicit_skills,
        projects=req.projects,
        capabilities=capabilities,
        experience_years=req.total_experience_years,
    )

    try:
        with neo4j_client.session() as session:
            # 1. Mark existing candidate edges outdated before merging updated resume data
            session.run(
                """
                MATCH (c:Candidate {mysql_id: $cid})-[r]->()
                SET r.is_outdated = true
                """,
                cid=req.candidate_id,
            ).consume()

            # 2. Merge Candidate root node (no protected attributes)
            session.run(
                """
                MERGE (c:Candidate {mysql_id: $cid})
                SET c.name = $name,
                    c.experience_years = $exp,
                    c.education = $edu,
                    c.updated_at = $now
                """,
                cid=req.candidate_id,
                name=req.full_name or f"Candidate #{req.candidate_id}",
                exp=req.total_experience_years,
                edu=req.highest_education,
                now=now,
            ).consume()

            # 3. Merge explicit skills (verified) & taxonomy dependencies
            all_explicit = list(dict.fromkeys(normalize_skill(s) for s in req.explicit_skills if s.strip()))
            for skill in all_explicit:
                norm = skill.lower()
                label = classify_skill_node_label(skill)
                session.run(
                    f"""
                    MATCH (c:Candidate {{mysql_id: $cid}})
                    MERGE (s:Skill:{label} {{normalized_name: $norm}})
                    ON CREATE SET s.name = $name, s.category = $label
                    SET s.name = $name
                    MERGE (c)-[r:HAS_SKILL]->(s)
                    SET r.evidence_source = 'resume_skills_section',
                        r.confidence = 0.98,
                        r.extraction_method = 'canonical_dictionary',
                        r.verification_status = coalesce(r.verification_status, 'verified'),
                        r.is_outdated = false,
                        r.updated_at = $now
                    """,
                    cid=req.candidate_id,
                    norm=norm,
                    name=skill,
                    label=label,
                    now=now,
                ).consume()

            # 4. Merge Projects & USED_TECHNOLOGY edges
            for proj in req.projects:
                proj_key = f"{req.candidate_id}:{proj.title.strip().lower()[:80]}"
                session.run(
                    """
                    MATCH (c:Candidate {mysql_id: $cid})
                    MERGE (p:Project {project_key: $pkey})
                    SET p.title = $title, p.description = $desc, p.updated_at = $now
                    MERGE (c)-[r:BUILT_PROJECT]->(p)
                    SET r.evidence_source = 'resume_projects_section',
                        r.confidence = 0.95,
                        r.extraction_method = 'section_parser',
                        r.verification_status = 'verified',
                        r.is_outdated = false,
                        r.updated_at = $now
                    """,
                    cid=req.candidate_id,
                    pkey=proj_key,
                    title=proj.title,
                    desc=(proj.description or "")[:500],
                    now=now,
                ).consume()

                for raw_tech in proj.technologies:
                    tech = normalize_skill(raw_tech)
                    if not tech:
                        continue
                    norm = tech.lower()
                    label = classify_skill_node_label(tech)
                    session.run(
                        f"""
                        MATCH (p:Project {{project_key: $pkey}})
                        MERGE (t:Skill:{label} {{normalized_name: $norm}})
                        ON CREATE SET t.name = $name, t.category = $label
                        MERGE (p)-[r:USED_TECHNOLOGY]->(t)
                        SET r.evidence_source = $evidence,
                            r.confidence = 0.94,
                            r.extraction_method = 'project_tech_extraction',
                            r.verification_status = 'verified',
                            r.is_outdated = false,
                            r.updated_at = $now
                        """,
                        pkey=proj_key,
                        norm=norm,
                        name=tech,
                        label=label,
                        evidence=f"Project: {proj.title}",
                        now=now,
                    ).consume()

            # 5. Merge Certifications
            for cert in req.certifications:
                clean_cert = cert.strip()
                if not clean_cert:
                    continue
                session.run(
                    """
                    MATCH (c:Candidate {mysql_id: $cid})
                    MERGE (cert:Certification {normalized_name: $norm})
                    SET cert.name = $name
                    MERGE (c)-[r:HAS_CERTIFICATION]->(cert)
                    SET r.evidence_source = 'resume_certifications',
                        r.confidence = 0.95,
                        r.extraction_method = 'section_parser',
                        r.verification_status = 'verified',
                        r.is_outdated = false,
                        r.updated_at = $now
                    """,
                    cid=req.candidate_id,
                    norm=clean_cert.lower(),
                    name=clean_cert,
                    now=now,
                ).consume()

            # 6. Merge Curated Tech Dependency & Support Relationships
            candidate_skill_norms = {
                normalize_skill(s).lower()
                for s in [*all_explicit, *(t for p in req.projects for t in p.technologies)]
            }
            for src, rel_type, tgt, tgt_label, explanation in TECH_RELATIONSHIPS:
                if src.lower() not in candidate_skill_norms:
                    continue
                session.run(
                    f"""
                    MATCH (a:Skill {{normalized_name: $src_norm}})
                    MERGE (b:{tgt_label} {{normalized_name: $tgt_norm}})
                    ON CREATE SET b.name = $tgt_name, b.category = $tgt_label
                    MERGE (a)-[r:{rel_type}]->(b)
                    SET r.evidence_source = 'curated_taxonomy',
                        r.confidence = 0.92,
                        r.extraction_method = 'taxonomy_rule',
                        r.explanation = $explanation,
                        r.verification_status = 'verified',
                        r.updated_at = $now
                    """,
                    src_norm=src.lower(),
                    tgt_norm=tgt.lower(),
                    tgt_name=tgt,
                    tgt_label=tgt_label,
                    explanation=explanation,
                    now=now,
                ).consume()

            # 7. Merge Hidden Capabilities (strictly verification_status = 'inferred')
            for cap in capabilities:
                session.run(
                    """
                    MATCH (c:Candidate {mysql_id: $cid})
                    MERGE (comp:Competency {normalized_name: $norm})
                    SET comp.name = $name, comp.category = 'Competency'
                    MERGE (c)-[r:DEMONSTRATES_COMPETENCY]->(comp)
                    SET r.evidence_source = $evidence,
                        r.confidence = $conf,
                        r.extraction_method = 'hidden_capability_inference',
                        r.explanation = $explanation,
                        r.verification_status = CASE
                            WHEN r.verification_status IN ['verified', 'rejected'] THEN r.verification_status
                            ELSE 'inferred'
                        END,
                        r.is_outdated = false,
                        r.updated_at = $now
                    """,
                    cid=req.candidate_id,
                    norm=cap.capability.lower(),
                    name=cap.capability,
                    evidence=f"Project: {cap.supporting_project}",
                    conf=cap.confidence,
                    explanation=cap.explanation,
                    now=now,
                ).consume()

            # 8. Merge Recommended Job Roles & Industry
            for rec in recommendations:
                session.run(
                    """
                    MATCH (c:Candidate {mysql_id: $cid})
                    MERGE (jr:JobRole {normalized_name: $role_norm})
                    SET jr.name = $role_name, jr.category = 'JobRole'
                    MERGE (ind:Industry {normalized_name: $ind_norm})
                    SET ind.name = $ind_name
                    MERGE (jr)-[:BELONGS_TO_INDUSTRY]->(ind)
                    MERGE (c)-[r:SUITABLE_FOR]->(jr)
                    SET r.evidence_source = 'skillgraph_recommender',
                        r.confidence = $conf,
                        r.extraction_method = 'compatibility_scoring',
                        r.explanation = $explanation,
                        r.verification_status = 'inferred',
                        r.is_outdated = false,
                        r.updated_at = $now
                    """,
                    cid=req.candidate_id,
                    role_norm=rec.role.lower(),
                    role_name=rec.role,
                    ind_norm=rec.industry.lower(),
                    ind_name=rec.industry,
                    conf=round(rec.compatibility_score / 100.0, 2),
                    explanation=rec.explanation,
                    now=now,
                ).consume()
    except Exception as exc:
        logger.warning("Neo4j write failed for candidate %s: %s", req.candidate_id, exc)

    return get_candidate_graph(
        candidate_id=req.candidate_id,
        view_mode="complete",
        fallback_request=req,
        fallback_caps=capabilities,
        fallback_recs=recommendations,
    )


def get_candidate_graph(
    candidate_id: int,
    view_mode: str = "complete",
    fallback_request: GenerateGraphRequest | None = None,
    fallback_caps: list | None = None,
    fallback_recs: list | None = None,
) -> CandidateGraphResponse:
    """Fetch bounded subgraph for a candidate from Neo4j (never returns unrestricted full DB)."""
    nodes: dict[str, SkillGraphNode] = {}
    edges: list[SkillGraphEdge] = []

    rel_filter = {
        "skills": "['HAS_SKILL', 'DEPENDS_ON', 'RELATED_TO', 'PART_OF', 'SUPPORTS']",
        "projects": "['BUILT_PROJECT', 'USED_TECHNOLOGY', 'DEMONSTRATES_COMPETENCY']",
        "recommendations": "['HAS_SKILL', 'SUITABLE_FOR', 'BELONGS_TO_INDUSTRY']",
    }.get(view_mode)

    try:
        with neo4j_client.session() as session:
            cypher = """
            MATCH (c:Candidate {mysql_id: $cid})-[r1]->(n1)
            WHERE coalesce(r1.is_outdated, false) = false
              AND coalesce(r1.verification_status, 'verified') <> 'rejected'
            OPTIONAL MATCH (n1)-[r2]->(n2)
            WHERE coalesce(r2.is_outdated, false) = false
              AND coalesce(r2.verification_status, 'verified') <> 'rejected'
            RETURN c, r1, n1, r2, n2
            LIMIT 120
            """
            rows = list(session.run(cypher, cid=candidate_id))

            for row in rows:
                c = row["c"]
                c_id = _node_id("Candidate", c["mysql_id"])
                nodes.setdefault(
                    c_id,
                    SkillGraphNode(
                        id=c_id,
                        label=c.get("name") or f"Candidate #{candidate_id}",
                        category="Candidate",
                        properties={"mysql_id": c["mysql_id"], "experience_years": c.get("experience_years")},
                    ),
                )

                n1 = row["n1"]
                r1 = row["r1"]
                if n1 is not None and r1 is not None:
                    if rel_filter and r1.type not in rel_filter:
                        continue
                    n1_labels = [lb for lb in n1.labels if lb != "Skill"]
                    n1_cat = n1_labels[0] if n1_labels else "Skill"
                    n1_key = n1.get("normalized_name") or n1.get("project_key") or str(n1.element_id)
                    n1_id = _node_id(n1_cat, n1_key)
                    nodes.setdefault(
                        n1_id,
                        SkillGraphNode(
                            id=n1_id,
                            label=n1.get("name") or n1.get("title") or str(n1_key),
                            category=n1_cat,
                            properties={"normalized_name": n1.get("normalized_name")},
                        ),
                    )
                    edge_id = f"{c_id}-{r1.type}->{n1_id}"
                    if not any(e.id == edge_id for e in edges):
                        edges.append(
                            SkillGraphEdge(
                                id=edge_id,
                                source=c_id,
                                target=n1_id,
                                relationship=r1.type,
                                verification_status=r1.get("verification_status", "verified"),
                                confidence=float(r1.get("confidence", 1.0)),
                                evidence_source=r1.get("evidence_source", ""),
                                extraction_method=r1.get("extraction_method", "explicit"),
                                explanation=r1.get("explanation"),
                            )
                        )

                    n2 = row["n2"]
                    r2 = row["r2"]
                    if n2 is not None and r2 is not None:
                        if rel_filter and r2.type not in rel_filter:
                            continue
                        n2_labels = [lb for lb in n2.labels if lb != "Skill"]
                        n2_cat = n2_labels[0] if n2_labels else "Skill"
                        n2_key = n2.get("normalized_name") or n2.get("project_key") or str(n2.element_id)
                        n2_id = _node_id(n2_cat, n2_key)
                        nodes.setdefault(
                            n2_id,
                            SkillGraphNode(
                                id=n2_id,
                                label=n2.get("name") or n2.get("title") or str(n2_key),
                                category=n2_cat,
                                properties={"normalized_name": n2.get("normalized_name")},
                            ),
                        )
                        edge2_id = f"{n1_id}-{r2.type}->{n2_id}"
                        if not any(e.id == edge2_id for e in edges):
                            edges.append(
                                SkillGraphEdge(
                                    id=edge2_id,
                                    source=n1_id,
                                    target=n2_id,
                                    relationship=r2.type,
                                    verification_status=r2.get("verification_status", "verified"),
                                    confidence=float(r2.get("confidence", 0.9)),
                                    evidence_source=r2.get("evidence_source", ""),
                                    extraction_method=r2.get("extraction_method", "taxonomy"),
                                    explanation=r2.get("explanation"),
                                )
                            )
    except Exception as exc:
        logger.warning("Neo4j read fallback for candidate %s: %s", candidate_id, exc)

    caps = fallback_caps or (
        discover_hidden_capabilities(fallback_request.projects, fallback_request.explicit_skills)
        if fallback_request
        else []
    )
    recs = fallback_recs or (
        recommend_job_roles(
            fallback_request.explicit_skills,
            fallback_request.projects,
            caps,
            fallback_request.total_experience_years,
        )
        if fallback_request
        else []
    )

    verified_count = sum(1 for e in edges if e.verification_status == "verified")
    inferred_count = sum(1 for e in edges if e.verification_status == "inferred")

    return CandidateGraphResponse(
        candidate_id=candidate_id,
        view_mode=view_mode,
        nodes=list(nodes.values()),
        edges=edges,
        summary={
            "total_nodes": len(nodes),
            "total_relationships": len(edges),
            "verified_relationships": verified_count,
            "inferred_relationships": inferred_count,
        },
        hidden_capabilities=caps,
        recommendations=recs,
    )


def update_edge_verification(
    candidate_id: int,
    target_normalized_name: str,
    relationship: str,
    decision: str,
) -> bool:
    """Allow authorized recruiters to verify or reject an inferred SkillGraph edge."""
    try:
        with neo4j_client.session() as session:
            result = session.run(
                """
                MATCH (c:Candidate {mysql_id: $cid})-[r]->(n)
                WHERE type(r) = $rel AND n.normalized_name = $norm
                SET r.verification_status = $decision, r.updated_at = $now
                RETURN count(r) AS updated
                """,
                cid=candidate_id,
                rel=relationship,
                norm=target_normalized_name.lower(),
                decision=decision,
                now=_now_iso(),
            ).single()
            return bool(result and result["updated"] > 0)
    except Exception as exc:
        logger.warning("Edge verification update failed: %s", exc)
        return False
