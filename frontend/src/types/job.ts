export type JobStatus = 'draft' | 'published' | 'closed' | 'archived';
export type EmploymentType = 'full_time' | 'part_time' | 'contract' | 'internship' | 'remote';

export interface Job {
  id: number;
  title: string;
  department: string | null;
  description: string;
  required_education: string | null;
  min_experience_years: number;
  max_experience_years: number | null;
  employment_type: EmploymentType;
  location: string | null;
  salary_min: number | null;
  salary_max: number | null;
  salary_currency: string;
  vacancies: number;
  application_deadline: string | null;
  status: JobStatus;
  extracted_requirements: Record<string, unknown> | null;
  published_at: string | null;
  applications_count?: number;
  required_skills: string[];
  preferred_skills: string[];
  creator?: { id: number; name: string };
  created_at: string;
}

export interface JobPayload {
  title: string;
  department?: string;
  description: string;
  required_education?: string;
  min_experience_years?: number;
  max_experience_years?: number | null;
  employment_type?: EmploymentType;
  location?: string;
  vacancies?: number;
  status?: JobStatus;
  required_skills?: string[];
  preferred_skills?: string[];
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}
