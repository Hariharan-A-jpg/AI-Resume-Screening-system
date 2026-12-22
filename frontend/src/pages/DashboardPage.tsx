import { useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import {
  Area,
  AreaChart,
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import {
  Briefcase,
  CheckCircle2,
  Clock,
  RefreshCw,
  ScanSearch,
  Sparkles,
  Star,
  TrendingUp,
  Users,
} from 'lucide-react';
import { api } from '../services/api';
import { useAuth } from '../contexts/AuthContext';
import { Card } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Skeleton } from '../components/ui/Skeleton';
import { AnimatedCounter } from '../components/ui/AnimatedCounter';
import { AiIntelligenceOrb } from '../components/ui/AiIntelligenceOrb';

interface OverviewResponse {
  kpis: {
    total_jobs: number;
    total_applicants: number;
    resumes_processed: number;
    pending_screenings: number;
    shortlisted_candidates: number;
    interviews_scheduled: number;
    awaiting_review: number;
    average_match_score: number;
  };
  charts: {
    funnel: { stage: string; count: number }[];
    score_distribution: { range: string; count: number }[];
    job_distribution: { job: string; applicants: number }[];
    top_skills: { skill: string; count: number }[];
    application_trends: { date: string; applications: number }[];
  };
}

const SCORE_COLORS = ['#718096', '#60A5FA', '#22D3EE', '#8B5CF6'];

const tooltipStyle = {
  backgroundColor: '#111A2C',
  border: '1px solid rgba(148,163,184,0.22)',
  borderRadius: '12px',
  color: '#F8FAFC',
  fontSize: '12px',
  boxShadow: '0 12px 30px rgba(2,6,23,0.6)',
};

export function DashboardPage() {
  const { user, hasRole } = useAuth();
  const navigate = useNavigate();
  const isCandidate = hasRole('candidate');

  const { data, isLoading, isFetching, refetch } = useQuery<OverviewResponse>({
    queryKey: ['dashboard-overview'],
    queryFn: async () => (await api.get<OverviewResponse>('/reports/overview')).data,
    enabled: !isCandidate,
  });

  if (isCandidate) {
    return (
      <div className="space-y-6">
        <div className="relative overflow-hidden rounded-2xl nl-surface nl-glow-border p-6">
          <div className="nl-grid-bg absolute inset-0 pointer-events-none opacity-60" />
          <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div className="flex items-center gap-4">
              <div className="hidden sm:block">
                <AiIntelligenceOrb size={64} />
              </div>
              <div className="space-y-1">
                <p className="text-xs font-medium uppercase tracking-wider text-[var(--accent-cyan)]">
                  Candidate Portal
                </p>
                <h1 className="font-display text-2xl font-semibold text-[var(--text-primary)]">
                  Welcome, <span className="nl-gradient-text">{user?.name?.split(' ')[0] ?? 'Candidate'}</span>
                </h1>
                <p className="text-sm text-[var(--text-secondary)]">
                  Browse open roles, keep your profile updated, and track your application progress.
                </p>
              </div>
            </div>
            <Button onClick={() => navigate('/jobs')}>
              <Briefcase className="h-4 w-4" />
              Browse Open Jobs
            </Button>
          </div>
        </div>
        <div className="grid gap-4 md:grid-cols-3">
          <Card interactive className="p-5 space-y-2 cursor-pointer" onClick={() => navigate('/jobs')}>
            <Briefcase className="h-5 w-5 text-[var(--accent-violet-bright)]" />
            <h3 className="font-display font-semibold text-[var(--text-primary)]">Open Positions</h3>
            <p className="text-xs text-[var(--text-secondary)]">Explore published job openings matched to your skills.</p>
          </Card>
          <Card interactive className="p-5 space-y-2 cursor-pointer" onClick={() => navigate('/notifications')}>
            <Sparkles className="h-5 w-5 text-[var(--accent-cyan)]" />
            <h3 className="font-display font-semibold text-[var(--text-primary)]">Notifications</h3>
            <p className="text-xs text-[var(--text-secondary)]">Check status updates and interview invitations.</p>
          </Card>
          <Card interactive className="p-5 space-y-2 cursor-pointer" onClick={() => navigate('/settings')}>
            <Users className="h-5 w-5 text-emerald-400" />
            <h3 className="font-display font-semibold text-[var(--text-primary)]">My Profile</h3>
            <p className="text-xs text-[var(--text-secondary)]">Update your contact details and preferences.</p>
          </Card>
        </div>
      </div>
    );
  }

  const kpis = data?.kpis;
  const today = new Date().toLocaleDateString(undefined, {
    weekday: 'long',
    month: 'short',
    day: 'numeric',
  });

  const metricCards = [
    { label: 'Total Applicants', value: kpis?.total_applicants ?? 0, icon: Users, accent: 'from-violet-500/20 to-transparent', iconColor: 'text-violet-400' },
    { label: 'Active Jobs', value: kpis?.total_jobs ?? 0, icon: Briefcase, accent: 'from-cyan-500/20 to-transparent', iconColor: 'text-cyan-400' },
    { label: 'Resumes Processed', value: kpis?.resumes_processed ?? 0, icon: CheckCircle2, accent: 'from-emerald-500/20 to-transparent', iconColor: 'text-emerald-400' },
    { label: 'Shortlisted', value: kpis?.shortlisted_candidates ?? 0, icon: Star, accent: 'from-violet-400/20 to-transparent', iconColor: 'text-violet-300' },
    { label: 'Pending Reviews', value: kpis?.awaiting_review ?? 0, icon: Clock, accent: 'from-amber-500/20 to-transparent', iconColor: 'text-amber-400' },
    { label: 'Avg Match Score', value: kpis?.average_match_score ?? 0, decimals: 1, suffix: '%', icon: TrendingUp, accent: 'from-cyan-400/20 to-transparent', iconColor: 'text-cyan-300' },
  ];

  return (
    <div className="space-y-6">
      {/* Compact Futuristic Hero */}
      <div className="relative overflow-hidden rounded-2xl nl-surface nl-glow-border p-6">
        <div className="nl-grid-bg absolute inset-0 pointer-events-none opacity-60" />
        <div className="absolute -right-12 -top-12 h-44 w-44 rounded-full bg-violet-600/20 blur-3xl pointer-events-none" />
        <div className="relative flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div className="flex items-center gap-4">
            <div className="hidden sm:block">
              <AiIntelligenceOrb size={64} />
            </div>
            <div className="space-y-1">
              <div className="flex items-center gap-2 text-xs text-[var(--text-muted)]">
                <span className="inline-flex h-2 w-2 rounded-full bg-emerald-400 animate-pulse" />
                <span>{today}</span>
                <span>•</span>
                <span className="text-[var(--accent-cyan)]">Neural Lux Intelligence</span>
              </div>
              <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
                Welcome back, <span className="nl-gradient-text">{user?.name?.split(' ')[0] ?? 'Recruiter'}</span>
              </h1>
              <p className="text-sm text-[var(--text-secondary)]">
                Real-time overview of candidates, semantic screenings, and hiring funnel velocity.
              </p>
            </div>
          </div>
          <div className="flex flex-wrap items-center gap-2.5 shrink-0">
            <Button variant="outline" size="sm" onClick={() => refetch()} isLoading={isFetching}>
              <RefreshCw className="h-3.5 w-3.5" />
              Refresh
            </Button>
            {hasRole('admin', 'recruiter') && (
              <Button size="sm" onClick={() => navigate('/screening')}>
                <ScanSearch className="h-3.5 w-3.5" />
                Screen Resumes
              </Button>
            )}
          </div>
        </div>
      </div>

      {/* KPI Metric Cards */}
      {isLoading ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
          {[1, 2, 3, 4, 5, 6].map((n) => (
            <Skeleton key={n} className="h-28 w-full" />
          ))}
        </div>
      ) : (
        <>
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            {metricCards.map(({ label, value, decimals = 0, suffix = '', icon: Icon, accent, iconColor }) => (
              <Card
                key={label}
                interactive
                className="relative overflow-hidden p-4.5 group"
              >
                <div className={`pointer-events-none absolute inset-x-0 top-0 h-14 bg-gradient-to-b ${accent} opacity-60`} />
                <div className="relative flex items-start justify-between gap-2">
                  <p className="text-[11.5px] font-medium text-[var(--text-secondary)]">{label}</p>
                  <Icon className={`h-4 w-4 ${iconColor} shrink-0`} />
                </div>
                <p className="relative mt-3 font-display text-2xl font-bold tracking-tight text-[var(--text-primary)]">
                  <AnimatedCounter value={value} decimals={decimals} suffix={suffix} />
                </p>
                <p className="relative mt-1 flex items-center gap-1 text-[10.5px] text-[var(--text-muted)]">
                  <Sparkles className="h-2.5 w-2.5 text-[var(--accent-cyan)]" />
                  Live database metric
                </p>
              </Card>
            ))}
          </div>

          {/* Analytics Grid */}
          <div className="grid gap-5 lg:grid-cols-2">
            <Card className="p-5 sm:p-6">
              <div className="mb-4 flex items-center justify-between">
                <div>
                  <h3 className="font-display text-sm font-semibold text-[var(--text-primary)]">
                    Applicant Growth
                  </h3>
                  <p className="text-xs text-[var(--text-muted)]">Last 30 days application trend</p>
                </div>
              </div>
              <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <AreaChart data={data?.charts.application_trends ?? []}>
                    <defs>
                      <linearGradient id="nlTrend" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#8B5CF6" stopOpacity={0.38} />
                        <stop offset="100%" stopColor="#22D3EE" stopOpacity={0.02} />
                      </linearGradient>
                    </defs>
                    <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.12)" vertical={false} />
                    <XAxis dataKey="date" tick={{ fontSize: 11, fill: '#718096' }} axisLine={false} tickLine={false} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#718096' }} axisLine={false} tickLine={false} />
                    <Tooltip contentStyle={tooltipStyle} />
                    <Area type="monotone" dataKey="applications" stroke="#8B5CF6" strokeWidth={2.5} fill="url(#nlTrend)" />
                  </AreaChart>
                </ResponsiveContainer>
              </div>
            </Card>

            <Card className="p-5 sm:p-6">
              <div className="mb-4">
                <h3 className="font-display text-sm font-semibold text-[var(--text-primary)]">
                  Candidate Score Distribution
                </h3>
                <p className="text-xs text-[var(--text-muted)]">AI relevance score tiers across screened pool</p>
              </div>
              <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={data?.charts.score_distribution ?? []}>
                    <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.12)" vertical={false} />
                    <XAxis dataKey="range" tick={{ fontSize: 11, fill: '#718096' }} axisLine={false} tickLine={false} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#718096' }} axisLine={false} tickLine={false} />
                    <Tooltip contentStyle={tooltipStyle} />
                    <Bar dataKey="count" radius={[8, 8, 0, 0]}>
                      {(data?.charts.score_distribution ?? []).map((_, idx) => (
                        <Cell key={idx} fill={SCORE_COLORS[idx % SCORE_COLORS.length]} />
                      ))}
                    </Bar>
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </Card>

            <Card className="p-5 sm:p-6">
              <div className="mb-4">
                <h3 className="font-display text-sm font-semibold text-[var(--text-primary)]">
                  Recruitment Funnel
                </h3>
                <p className="text-xs text-[var(--text-muted)]">Candidates by active workflow stage</p>
              </div>
              <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={data?.charts.funnel ?? []} layout="vertical">
                    <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.12)" horizontal={false} />
                    <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11, fill: '#718096' }} axisLine={false} tickLine={false} />
                    <YAxis type="category" dataKey="stage" width={120} tick={{ fontSize: 11, fill: '#A8B3C7' }} axisLine={false} tickLine={false} />
                    <Tooltip contentStyle={tooltipStyle} />
                    <Bar dataKey="count" fill="#22D3EE" radius={[0, 8, 8, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </Card>

            <Card className="p-5 sm:p-6">
              <div className="mb-4">
                <h3 className="font-display text-sm font-semibold text-[var(--text-primary)]">
                  Top Skills Distribution
                </h3>
                <p className="text-xs text-[var(--text-muted)]">Most prevalent normalized skills extracted</p>
              </div>
              <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={data?.charts.top_skills ?? []}>
                    <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.12)" vertical={false} />
                    <XAxis dataKey="skill" tick={{ fontSize: 10.5, fill: '#718096' }} axisLine={false} tickLine={false} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#718096' }} axisLine={false} tickLine={false} />
                    <Tooltip contentStyle={tooltipStyle} />
                    <Bar dataKey="count" fill="#34D399" radius={[8, 8, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </Card>
          </div>
        </>
      )}
    </div>
  );
}
