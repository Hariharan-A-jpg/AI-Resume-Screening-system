import { api } from './api';
import type { Job, JobPayload, PaginatedResponse } from '../types/job';

export const jobService = {
  async list(params: {
    search?: string;
    status?: string;
    department?: string;
    page?: number;
    per_page?: number;
  }): Promise<PaginatedResponse<Job>> {
    const { data } = await api.get<PaginatedResponse<Job>>('/jobs', { params });
    return data;
  },

  async create(payload: JobPayload): Promise<Job> {
    const { data } = await api.post<{ data: Job }>('/jobs', payload);
    return data.data;
  },

  async update(id: number, payload: Partial<JobPayload>): Promise<Job> {
    const { data } = await api.put<{ data: Job }>(`/jobs/${id}`, payload);
    return data.data;
  },

  async remove(id: number): Promise<void> {
    await api.delete(`/jobs/${id}`);
  },

  async analyzeDescription(id: number): Promise<Record<string, unknown>> {
    const { data } = await api.post<{ data: Record<string, unknown> }>(
      `/jobs/${id}/analyze-description`
    );
    return data.data;
  },
};
