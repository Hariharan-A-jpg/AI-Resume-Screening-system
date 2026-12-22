import { useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { AnimatePresence, motion } from 'framer-motion';
import {
  AlertTriangle,
  Award,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Play,
  Search,
  Sparkles,
  UploadCloud,
} from 'lucide-react';
import { jobService } from '../services/jobService';
import { screeningService } from '../services/screeningService';
import { getApiErrorMessage } from '../services/api';
import { useToast } from '../contexts/ToastContext';
import { Button } from '../components/ui/Button';
import { Card } from '../components/ui/Card';
import { Badge } from '../components/ui/Badge';
import { Skeleton } from '../components/ui/Skeleton';
import { EmptyState } from '../components/ui/EmptyState';
import { ScoreRing } from '../components/ui/ScoreRing';

function barColor(score: number): string {
  if (score >= 80) return 'bg-violet-500';
  if (score >= 60) return 'bg-cyan-400';
  return 'bg-slate-500';
}

export function ScreeningPage() {
  const { showToast } = useToast();
  const queryClient = useQueryClient();
  const fileInputRef = useRef<HTMLInputElement>(null);

  const [selectedJobId, setSelectedJobId] = useState<number | ''>('');
  const [search, setSearch] = useState('');
  const [skillFilter, setSkillFilter] = useState('');
  const [uploadProgress, setUploadProgress] = useState<number | null>(null);
  const [expandedId, setExpandedId] = useState<number | null>(null);

  const { data: jobsData } = useQuery({
    queryKey: ['jobs', 'screening-dropdown'],
    queryFn: () => jobService.list({ per_page: 50 }),
  });

  const { data: rankingsData, isLoading: rankingsLoading } = useQuery({
    queryKey: ['job-rankings', selectedJobId, search, skillFilter],
    queryFn: () =>
      screeningService.getJobRankings(Number(selectedJobId), {
        search: search || undefined,
        skill: skillFilter || undefined,
      }),
    enabled: Boolean(selectedJobId),
  });

  const screenMutation = useMutation({
    mutationFn: () => screeningService.startScreening(Number(selectedJobId)),
    onSuccess: (res) => {
      showToast(res.message, 'success');
      queryClient.invalidateQueries({ queryKey: ['job-rankings', selectedJobId] });
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Unable to start AI screening.'), 'error'),
  });

  async function handleFiles(files: FileList | null) {
    if (!files || !files.length) return;
    setUploadProgress(0);
    for (const file of Array.from(files)) {
      try {
        const res = await screeningService.uploadResume(
          file,
          selectedJobId ? Number(selectedJobId) : undefined,
          setUploadProgress
        );
        showToast(`${file.name}: ${res.message}`, res.data.is_duplicate ? 'info' : 'success');
      } catch (err) {
        showToast(`${file.name}: ${getApiErrorMessage(err, 'Upload failed.')}`, 'error');
      }
    }
    setUploadProgress(null);
    if (selectedJobId) {
      queryClient.invalidateQueries({ queryKey: ['job-rankings', selectedJobId] });
    }
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
            Resume Screening & Ranking
          </h1>
          <p className="mt-1 text-sm text-[var(--text-secondary)]">
            Upload PDF/DOCX resumes, run hybrid semantic matching, and inspect explainable relevance scores.
          </p>
        </div>
        <Button
          disabled={!selectedJobId}
          isLoading={screenMutation.isPending}
          onClick={() => screenMutation.mutate()}
        >
          <Play className="h-4 w-4" />
          Run AI Screening
        </Button>
      </div>

      {/* Upload & Job Selector Workspace */}
      <Card className="p-5 grid gap-5 md:grid-cols-2 items-center">
        <div className="space-y-2.5">
          <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
            Target Job Position
          </label>
          <select
            value={selectedJobId}
            onChange={(e) => setSelectedJobId(e.target.value ? Number(e.target.value) : '')}
            className="nl-input block w-full rounded-xl px-3.5 py-2.5 text-sm"
          >
            <option value="">Choose a job position...</option>
            {jobsData?.data.map((job) => (
              <option key={job.id} value={job.id}>
                {job.title} ({job.status})
              </option>
            ))}
          </select>
          <p className="text-xs text-[var(--text-muted)] flex items-center gap-1.5">
            <Sparkles className="h-3.5 w-3.5 text-[var(--accent-cyan)]" />
            Protected attributes are automatically excluded from AI scoring.
          </p>
        </div>

        <div
          onDragOver={(e) => e.preventDefault()}
          onDrop={(e) => {
            e.preventDefault();
            void handleFiles(e.dataTransfer.files);
          }}
          onClick={() => fileInputRef.current?.click()}
          className="cursor-pointer rounded-2xl border border-dashed border-violet-400/40 hover:border-cyan-400/70 bg-gradient-to-br from-violet-500/8 via-transparent to-cyan-500/8 px-5 py-6 text-center transition-all"
        >
          <input
            ref={fileInputRef}
            type="file"
            accept=".pdf,.docx"
            multiple
            className="hidden"
            onChange={(e) => void handleFiles(e.target.files)}
          />
          <div className="mx-auto mb-2.5 flex h-11 w-11 items-center justify-center rounded-xl bg-violet-500/15 text-[var(--accent-violet-bright)] ring-1 ring-violet-400/30">
            <UploadCloud className="h-5 w-5" />
          </div>
          <p className="text-sm font-semibold text-[var(--text-primary)]">
            Drop PDF or DOCX resumes, or click to browse
          </p>
          <p className="text-xs text-[var(--text-muted)] mt-1">
            MIME type, magic-byte signature & SHA-256 duplicate protection
          </p>
          {uploadProgress !== null && (
            <div className="mt-3 h-1.5 w-full rounded-full bg-[var(--bg-tertiary)] overflow-hidden">
              <div
                className="h-full bg-gradient-to-r from-violet-500 to-cyan-400 transition-all"
                style={{ width: `${uploadProgress}%` }}
              />
            </div>
          )}
        </div>
      </Card>

      {!selectedJobId ? (
        <EmptyState
          icon={Award}
          title="Select a job to open the ranking workspace"
          description="Choose an active role above to upload resumes, launch AI screening, and inspect animated score rings."
        />
      ) : (
        <div className="space-y-4">
          <Card className="p-4 flex flex-col sm:flex-row gap-3">
            <div className="relative flex-1">
              <Search className="h-4 w-4 text-[var(--text-muted)] absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search candidates by name or email..."
                className="nl-input w-full rounded-xl pl-9 pr-3 py-2 text-sm"
              />
            </div>
            <input
              value={skillFilter}
              onChange={(e) => setSkillFilter(e.target.value)}
              placeholder="Filter by skill (e.g. Python)"
              className="nl-input rounded-xl px-3 py-2 text-sm sm:w-56"
            />
          </Card>

          {rankingsLoading ? (
            <div className="space-y-3">
              {[1, 2, 3].map((n) => (
                <Skeleton key={n} className="h-20 w-full" />
              ))}
            </div>
          ) : !rankingsData?.data.length ? (
            <EmptyState
              icon={Award}
              title="No screened applications yet"
              description="Upload resumes or wait for candidates to apply, then click Run AI Screening."
            />
          ) : (
            <div className="space-y-3">
              {rankingsData.data.map((app) => {
                const isOpen = expandedId === app.id;
                const score = app.overall_score;

                return (
                  <Card key={app.id} interactive className="overflow-hidden">
                    <button
                      type="button"
                      onClick={() => setExpandedId(isOpen ? null : app.id)}
                      className="w-full p-4.5 sm:p-5 flex items-center justify-between gap-4 text-left cursor-pointer"
                    >
                      <div className="flex items-center gap-4 min-w-0">
                        <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--surface-elevated)] border border-[var(--border-subtle)] font-display text-xs font-bold text-[var(--accent-cyan)]">
                          #{app.rank_position ?? '–'}
                        </div>
                        <div className="min-w-0">
                          <div className="flex flex-wrap items-center gap-2">
                            <p className="font-semibold text-[var(--text-primary)] truncate">
                              {app.candidate.full_name || 'Name unavailable'}
                            </p>
                            {app.is_shortlisted && (
                              <Badge tone="emerald">
                                <CheckCircle2 className="h-3 w-3" />
                                Shortlisted
                              </Badge>
                            )}
                          </div>
                          <p className="text-xs text-[var(--text-muted)] truncate mt-0.5">
                            {app.candidate.email || 'Email unavailable'} •{' '}
                            {app.candidate.total_experience_years ?? 'N/A'} yrs exp •{' '}
                            {app.candidate.highest_education || 'Education N/A'}
                          </p>
                        </div>
                      </div>

                      <div className="flex items-center gap-4 shrink-0">
                        {score !== null ? (
                          <ScoreRing score={score} size={52} strokeWidth={4.5} />
                        ) : (
                          <Badge tone="neutral">{app.screening_status}</Badge>
                        )}
                        {isOpen ? (
                          <ChevronUp className="h-4 w-4 text-[var(--text-muted)]" />
                        ) : (
                          <ChevronDown className="h-4 w-4 text-[var(--text-muted)]" />
                        )}
                      </div>
                    </button>

                    <AnimatePresence>
                      {isOpen && app.latest_screening && (
                        <motion.div
                          initial={{ opacity: 0, height: 0 }}
                          animate={{ opacity: 1, height: 'auto' }}
                          exit={{ opacity: 0, height: 0 }}
                          className="overflow-hidden border-t border-[var(--border-subtle)] bg-[var(--bg-secondary)]"
                        >
                          <div className="p-5 space-y-4">
                            <p className="text-sm text-[var(--text-secondary)] leading-relaxed">
                              {app.latest_screening.explanation_summary}
                            </p>

                            <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                              {app.latest_screening.breakdowns.map((b) => (
                                <div key={b.id} className="nl-elevated rounded-xl p-4">
                                  <div className="flex items-center justify-between text-xs text-[var(--text-muted)] capitalize">
                                    <span>{b.category}</span>
                                    <span>{b.weight}%</span>
                                  </div>
                                  <p className="mt-1.5 font-display text-xl font-bold text-[var(--text-primary)] tabular-nums">
                                    {b.raw_score.toFixed(1)}
                                  </p>
                                  <div className="mt-2 h-1.5 w-full rounded-full bg-[var(--bg-main)] overflow-hidden">
                                    <div
                                      className={`h-full rounded-full ${barColor(b.raw_score)}`}
                                      style={{ width: `${Math.min(100, Math.max(0, b.raw_score))}%` }}
                                    />
                                  </div>
                                  <p className="mt-2 text-[11px] text-[var(--text-muted)] leading-snug">
                                    {b.explanation}
                                  </p>
                                </div>
                              ))}
                            </div>

                            <div className="flex flex-wrap gap-1.5">
                              {app.latest_screening.matched_skills.map((s) => (
                                <Badge key={s} tone="emerald">
                                  ✓ {s}
                                </Badge>
                              ))}
                              {app.latest_screening.missing_required_skills.map((s) => (
                                <Badge key={s} tone="rose">
                                  Missing: {s}
                                </Badge>
                              ))}
                            </div>

                            {app.latest_screening.limitations.length > 0 && (
                              <div className="flex items-start gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-200">
                                <AlertTriangle className="h-4 w-4 shrink-0 mt-0.5 text-amber-400" />
                                <span>{app.latest_screening.limitations.join(' ')}</span>
                              </div>
                            )}
                          </div>
                        </motion.div>
                      )}
                    </AnimatePresence>
                  </Card>
                );
              })}
            </div>
          )}
        </div>
      )}
    </div>
  );
}
