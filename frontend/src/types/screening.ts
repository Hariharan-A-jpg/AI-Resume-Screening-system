export interface ScoreBreakdown {
  id: number;
  category: 'skills' | 'experience' | 'education' | 'semantic';
  raw_score: number;
  weight: number;
  weighted_score: number;
  explanation: string | null;
}

export interface ScreeningResult {
  id: number;
  overall_score: number;
  matched_skills: string[];
  missing_required_skills: string[];
  additional_relevant_skills: string[];
  strengths: string[];
  skill_gaps: string[];
  limitations: string[];
  explanation_summary: string | null;
  screened_at: string;
  breakdowns: ScoreBreakdown[];
}

export interface RankedApplication {
  id: number;
  job_id: number;
  candidate_id: number;
  status: string;
  screening_status: string;
  overall_score: number | null;
  rank_position: number | null;
  is_shortlisted: boolean;
  candidate: {
    id: number;
    full_name: string | null;
    email: string | null;
    total_experience_years: number | null;
    highest_education: string | null;
    skills?: { skill_name: string }[];
  };
  latest_screening?: ScreeningResult | null;
}
