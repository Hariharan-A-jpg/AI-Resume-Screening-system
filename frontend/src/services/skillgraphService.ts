import { api } from './api';
import type {
  CandidateGraphPayload,
  SkillGapPayload,
  SkillGraphViewMode,
} from '../types/skillgraph';

export const skillgraphService = {
  async getCandidateGraph(
    candidateId: number,
    view: SkillGraphViewMode = 'complete'
  ): Promise<{ candidate: Record<string, unknown>; data: CandidateGraphPayload }> {
    const { data } = await api.get(`/skillgraph/candidates/${candidateId}`, {
      params: { view },
    });
    return data;
  },

  async generateGraph(candidateId: number): Promise<CandidateGraphPayload> {
    const { data } = await api.post(`/skillgraph/candidates/${candidateId}/generate`);
    return data.data;
  },

  async getSkillGaps(jobId: number, candidateId: number): Promise<SkillGapPayload> {
    const { data } = await api.get(`/skillgraph/jobs/${jobId}/skill-gaps/${candidateId}`);
    return data.data;
  },

  async verifyEdge(
    candidateId: number,
    targetNormalizedName: string,
    relationship: string,
    decision: 'verified' | 'rejected'
  ): Promise<void> {
    await api.post(`/skillgraph/relationships/${decision === 'verified' ? 'verify' : 'reject'}`, {
      candidate_id: candidateId,
      target_normalized_name: targetNormalizedName,
      relationship,
    });
  },
};
