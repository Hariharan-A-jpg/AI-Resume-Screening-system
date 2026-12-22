import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Users, Star, Search, GitCompare, Network, X } from 'lucide-react';
import { api, getApiErrorMessage } from '../services/api';
import { useToast } from '../contexts/ToastContext';
import { Card } from '../components/ui/Card';
import { Badge } from '../components/ui/Badge';
import { Button } from '../components/ui/Button';
import { Skeleton } from '../components/ui/Skeleton';
import { EmptyState } from '../components/ui/EmptyState';
import { ScoreRing } from '../components/ui/ScoreRing';

interface CandidateRow {
  id: number;
  full_name: string | null;
  email: string | null;
  location: string | null;
  total_experience_years: number | null;
  highest_education: string | null;
  skills: { skill_name: string }[];
  applications: {
    id: number;
    status: string;
    overall_score: number | null;
    is_shortlisted: boolean;
    job?: { id: number; title: string };
  }[];
}

export function CandidatesPage({ shortlistedOnly = false }: { shortlistedOnly?: boolean }) {
  const navigate = useNavigate();
  const { showToast } = useToast();
  const queryClient = useQueryClient();

  const [search, setSearch] = useState('');
  const [skill, setSkill] = useState('');
  const [compareIds, setCompareIds] = useState<number[]>([]);
  const [compareOpen, setCompareOpen] = useState(false);

  const { data, isLoading } = useQuery<{ data: CandidateRow[] }>({
    queryKey: ['candidates', { search, skill, shortlistedOnly }],
    queryFn: async () =>
      (
        await api.get('/candidates', {
          params: {
            search: search || undefined,
            skill: skill || undefined,
            shortlisted_only: shortlistedOnly ? 1 : undefined,
          },
        })
      ).data,
  });

  const shortlistMutation = useMutation({
    mutationFn: (payload: { candidateId: number; applicationId: number; shortlisted: boolean }) =>
      api.post(`/candidates/${payload.candidateId}/shortlist`, {
        application_id: payload.applicationId,
        shortlisted: payload.shortlisted,
      }),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['candidates'] });
      showToast(res.data.message, 'success');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Action failed.'), 'error'),
  });

  const candidates = data?.data ?? [];
  const compareCandidates = candidates.filter((c) => compareIds.includes(c.id));

  function toggleCompare(id: number) {
    setCompareIds((prev) =>
      prev.includes(id) ? prev.filter((x) => x !== id) : prev.length < 3 ? [...prev, id] : prev
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
            {shortlistedOnly ? 'Shortlisted Candidates' : 'Candidates'}
          </h1>
          <p className="mt-1 text-sm text-[var(--text-secondary)]">
            Review extracted profiles, compare up to 3 candidates side-by-side, and manage shortlists.
          </p>
        </div>
        {compareIds.length >= 2 && (
          <Button onClick={() => setCompareOpen(true)}>
            <GitCompare className="h-4 w-4" />
            Compare ({compareIds.length})
          </Button>
        )}
      </div>

      <Card className="p-4 flex flex-col sm:flex-row gap-3">
        <div className="relative flex-1">
          <Search className="h-4 w-4 text-[var(--text-muted)] absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search by name, email, or location..."
            className="nl-input w-full rounded-xl pl-9 pr-3 py-2 text-sm"
          />
        </div>
        <input
          value={skill}
          onChange={(e) => setSkill(e.target.value)}
          placeholder="Filter by skill..."
          className="nl-input rounded-xl px-3 py-2 text-sm sm:w-52"
        />
      </Card>

      {isLoading ? (
        <div className="space-y-3">
          {[1, 2, 3].map((n) => (
            <Skeleton key={n} className="h-24 w-full" />
          ))}
        </div>
      ) : !candidates.length ? (
        <EmptyState
          icon={shortlistedOnly ? Star : Users}
          title={shortlistedOnly ? 'No shortlisted candidates yet' : 'No candidates found'}
          description="Upload and parse resumes in Resume Screening to populate your talent pool."
        />
      ) : (
        <div className="space-y-3">
          {candidates.map((cand) => {
            const app = cand.applications[0];
            const selected = compareIds.includes(cand.id);
            return (
              <Card
                key={cand.id}
                interactive
                className={`p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 ${
                  selected ? '!border-violet-400/50' : ''
                }`}
              >
                <div className="flex items-start gap-3.5 min-w-0">
                  <input
                    type="checkbox"
                    checked={selected}
                    onChange={() => toggleCompare(cand.id)}
                    className="mt-1.5 h-4 w-4 rounded accent-violet-500 cursor-pointer"
                    aria-label={`Select ${cand.full_name || 'candidate'} for comparison`}
                  />
                  <div className="min-w-0 space-y-1.5">
                    <div className="flex flex-wrap items-center gap-2">
                      <h3 className="font-display font-semibold text-[var(--text-primary)]">
                        {cand.full_name || 'Name unavailable'}
                      </h3>
                      {app?.is_shortlisted && <Badge tone="emerald">Shortlisted</Badge>}
                      {app?.job?.title && <Badge tone="cyan">{app.job.title}</Badge>}
                    </div>
                    <p className="text-xs text-[var(--text-muted)]">
                      {cand.email || 'Email unavailable'} • {cand.total_experience_years ?? 'N/A'} yrs •{' '}
                      {cand.highest_education || 'Education unavailable'}
                    </p>
                    <div className="flex flex-wrap gap-1.5 pt-0.5">
                      {cand.skills.slice(0, 6).map((s) => (
                        <Badge key={s.skill_name} tone="violet">
                          {s.skill_name}
                        </Badge>
                      ))}
                    </div>
                  </div>
                </div>

                <div className="flex items-center gap-3 shrink-0">
                  {app?.overall_score !== null && app?.overall_score !== undefined && (
                    <ScoreRing score={app.overall_score} size={48} strokeWidth={4} />
                  )}
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() => navigate(`/skillgraph?candidate=${cand.id}`)}
                  >
                    <Network className="h-3.5 w-3.5 text-[var(--accent-cyan)]" />
                    SkillGraph
                  </Button>
                  {app && (
                    <Button
                      size="sm"
                      variant={app.is_shortlisted ? 'outline' : 'primary'}
                      onClick={() =>
                        shortlistMutation.mutate({
                          candidateId: cand.id,
                          applicationId: app.id,
                          shortlisted: !app.is_shortlisted,
                        })
                      }
                    >
                      <Star className="h-3.5 w-3.5" />
                      {app.is_shortlisted ? 'Remove' : 'Shortlist'}
                    </Button>
                  )}
                </div>
              </Card>
            );
          })}
        </div>
      )}

      {compareOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
          <div className="nl-surface w-full max-w-4xl max-h-[85vh] overflow-y-auto rounded-2xl p-6 shadow-2xl space-y-5">
            <div className="flex items-center justify-between">
              <h2 className="font-display text-lg font-semibold text-[var(--text-primary)]">
                Candidate Comparison
              </h2>
              <button
                type="button"
                onClick={() => setCompareOpen(false)}
                className="rounded-lg p-1.5 text-[var(--text-muted)] hover:bg-[var(--surface-hover)]"
              >
                <X className="h-5 w-5" />
              </button>
            </div>
            <div className="grid gap-4 md:grid-cols-3">
              {compareCandidates.map((c) => (
                <div key={c.id} className="nl-elevated rounded-xl p-4 space-y-3">
                  <div className="flex items-center justify-between gap-2">
                    <div className="min-w-0">
                      <p className="font-display font-semibold text-[var(--text-primary)] truncate">
                        {c.full_name || 'Unavailable'}
                      </p>
                      <p className="text-xs text-[var(--text-muted)] truncate">{c.email || '—'}</p>
                    </div>
                    {c.applications[0]?.overall_score !== null &&
                      c.applications[0]?.overall_score !== undefined && (
                        <ScoreRing score={c.applications[0].overall_score} size={46} strokeWidth={4} />
                      )}
                  </div>
                  <div className="text-xs space-y-1.5 text-[var(--text-secondary)]">
                    <p><span className="text-[var(--text-muted)]">Experience:</span> {c.total_experience_years ?? 'N/A'} yrs</p>
                    <p><span className="text-[var(--text-muted)]">Education:</span> {c.highest_education || 'N/A'}</p>
                    <p><span className="text-[var(--text-muted)]">Stage:</span> {c.applications[0]?.status || '—'}</p>
                  </div>
                  <div className="flex flex-wrap gap-1.5">
                    {c.skills.slice(0, 8).map((s) => (
                      <Badge key={s.skill_name} tone="violet">
                        {s.skill_name}
                      </Badge>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
