export type RoleSlug = 'admin' | 'recruiter' | 'candidate';

export interface UserProfile {
  phone: string | null;
  department: string | null;
  job_title: string | null;
  location: string | null;
  bio: string | null;
  timezone: string;
  notification_preferences: Record<string, boolean>;
}

export interface UserRole {
  slug: RoleSlug;
  name: string;
  permissions: string[];
}

export interface User {
  id: number;
  name: string;
  email: string;
  is_active: boolean;
  email_verified: boolean;
  email_verified_at: string | null;
  last_login_at: string | null;
  role: UserRole;
  profile?: UserProfile;
  created_at: string;
}

export interface AuthResponse {
  message: string;
  token: string;
  user: User;
}
