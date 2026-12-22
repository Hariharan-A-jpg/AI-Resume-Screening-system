export type SkillGraphViewMode = 'complete' | 'skills' | 'projects' | 'recommendations';

export interface SkillGraphNode {
  id: string;
  label: string;
  category: string;
  properties: Record<string, unknown>;
}

export interface SkillGraphEdge {
  id: string;
  source: string;
  target: string;
  relationship: string;
  verification_status: 'verified' | 'inferred' | 'rejected' | string;
  confidence: number;
  evidence_source: string;
  extraction_method: string;
  explanation?: string | null;
}

export interface HiddenCapability {
  capability: string;
  supporting_project: string;
  technologies_involved: string[];
  explanation: string;
  confidence: number;
  verification_status: string;
}

export interface RoleRecommendation {
  role: string;
  industry: string;
  compatibility_score: number;
  matching_skills: string[];
  missing_skills: string[];
  supporting_projects: string[];
  related_capabilities: string[];
  explanation: string;
}

export interface CandidateGraphPayload {
  candidate_id: number;
  view_mode: SkillGraphViewMode;
  nodes: SkillGraphNode[];
  edges: SkillGraphEdge[];
  summary: {
    total_nodes?: number;
    total_relationships?: number;
    verified_relationships?: number;
    inferred_relationships?: number;
  };
  hidden_capabilities: HiddenCapability[];
  recommendations: RoleRecommendation[];
}

export interface SkillGapPayload {
  job_id: number;
  job_title: string;
  candidate_id: number;
  matching_skills: string[];
  missing_skills: string[];
  preferred_gaps: string[];
  related_capabilities: string[];
  learning_recommendations: {
    skill: string;
    priority: string;
    reason: string;
    suggestion: string;
  }[];
  coverage_percent: number;
}
