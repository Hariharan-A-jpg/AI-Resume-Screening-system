import { api } from './api';
import type { RankedApplication } from '../types/screening';

export const screeningService = {
  async uploadResume(
    file: File,
    jobId?: number,
    onProgress?: (pct: number) => void
  ): Promise<{ message: string; data: { id: number; is_duplicate: boolean; processing_status: string } }> {
    const formData = new FormData();
    formData.append('resume', file);
    if (jobId) formData.append('job_id', String(jobId));

    const { data } = await api.post('/resumes/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      onUploadProgress: (evt) => {
        if (evt.total && onProgress) {
          onProgress(Math.round((evt.loaded * 100) / evt.total));
        }
      },
    });
    return data;
  },

  async startScreening(jobId: number, applicationId?: number): Promise<{ message: string; queued_count: number }> {
    const { data } = await api.post('/screening/start', {
      job_id: jobId,
      application_id: applicationId,
    });
    return data;
  },

  async getJobRankings(
    jobId: number,
    params: { search?: string; skill?: string; min_experience?: number; page?: number } = {}
  ): Promise<{ job: { id: number; title: string }; data: RankedApplication[] }> {
    const { data } = await api.get(`/jobs/${jobId}/rankings`, { params });
    return data;
  },
};
