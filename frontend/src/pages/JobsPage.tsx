import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Briefcase, Plus, Search, Sparkles, Trash2, MapPin, Users, Edit3, X } from 'lucide-react';
import { jobService } from '../services/jobService';
import { getApiErrorMessage } from '../services/api';
import { useAuth } from '../contexts/AuthContext';
import { useToast } from '../contexts/ToastContext';
import { Button } from '../components/ui/Button';
import { Card } from '../components/ui/Card';
import { Badge } from '../components/ui/Badge';
import { Input } from '../components/ui/Input';
import { Skeleton } from '../components/ui/Skeleton';
import { EmptyState } from '../components/ui/EmptyState';
import type { EmploymentType, Job, JobPayload, JobStatus } from '../types/job';

const statusTone: Record<JobStatus, 'neutral' | 'emerald' | 'amber' | 'rose'> = {
  draft: 'amber',
  published: 'emerald',
  closed: 'rose',
  archived: 'neutral',
};

export function JobsPage() {
  const { hasRole } = useAuth();
  const canManage = hasRole('admin', 'recruiter');
  const { showToast } = useToast();
  const queryClient = useQueryClient();

  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [modalOpen, setModalOpen] = useState(false);
  const [editingJob, setEditingJob] = useState<Job | null>(null);

  const [title, setTitle] = useState('');
  const [department, setDepartment] = useState('');
  const [location, setLocation] = useState('');
  const [employmentType, setEmploymentType] = useState<EmploymentType>('full_time');
  const [minExp, setMinExp] = useState('0');
  const [education, setEducation] = useState('');
  const [status, setStatus] = useState<JobStatus>('draft');
  const [description, setDescription] = useState('');
  const [requiredSkillsText, setRequiredSkillsText] = useState('');
  const [preferredSkillsText, setPreferredSkillsText] = useState('');

  const { data, isLoading, isError } = useQuery({
    queryKey: ['jobs', { search, statusFilter, page }],
    queryFn: () =>
      jobService.list({
        search: search || undefined,
        status: statusFilter || undefined,
        page,
        per_page: 12,
      }),
  });

  const saveMutation = useMutation({
    mutationFn: (payload: JobPayload) =>
      editingJob ? jobService.update(editingJob.id, payload) : jobService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['jobs'] });
      showToast(editingJob ? 'Job updated successfully.' : 'Job opening created.', 'success');
      closeModal();
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Failed to save job.'), 'error'),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => jobService.remove(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['jobs'] });
      showToast('Job opening deleted.', 'info');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Failed to delete job.'), 'error'),
  });

  const analyzeMutation = useMutation({
    mutationFn: (id: number) => jobService.analyzeDescription(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['jobs'] });
      showToast('AI job description analysis completed.', 'success');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'AI analysis unavailable.'), 'error'),
  });

  function openCreate() {
    setEditingJob(null);
    setTitle('');
    setDepartment('');
    setLocation('');
    setEmploymentType('full_time');
    setMinExp('0');
    setEducation('');
    setStatus('draft');
    setDescription('');
    setRequiredSkillsText('');
    setPreferredSkillsText('');
    setModalOpen(true);
  }

  function openEdit(job: Job) {
    setEditingJob(job);
    setTitle(job.title);
    setDepartment(job.department || '');
    setLocation(job.location || '');
    setEmploymentType(job.employment_type);
    setMinExp(String(job.min_experience_years));
    setEducation(job.required_education || '');
    setStatus(job.status);
    setDescription(job.description);
    setRequiredSkillsText(job.required_skills.join(', '));
    setPreferredSkillsText(job.preferred_skills.join(', '));
    setModalOpen(true);
  }

  function closeModal() {
    setModalOpen(false);
    setEditingJob(null);
  }

  function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    const parseSkills = (text: string) =>
      text
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);

    saveMutation.mutate({
      title,
      department: department || undefined,
      location: location || undefined,
      employment_type: employmentType,
      min_experience_years: Number(minExp) || 0,
      required_education: education || undefined,
      status,
      description,
      required_skills: parseSkills(requiredSkillsText),
      preferred_skills: parseSkills(preferredSkillsText),
    });
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
            Job Management
          </h1>
          <p className="mt-1 text-sm text-[var(--text-secondary)]">
            Manage open positions, required skills, and AI-extracted job requirements.
          </p>
        </div>
        {canManage && (
          <Button onClick={openCreate}>
            <Plus className="h-4 w-4" />
            Create Job
          </Button>
        )}
      </div>

      <Card className="p-4 flex flex-col sm:flex-row gap-3">
        <div className="relative flex-1">
          <Search className="h-4 w-4 text-[var(--text-muted)] absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            value={search}
            onChange={(e) => {
              setSearch(e.target.value);
              setPage(1);
            }}
            placeholder="Search by title, department, or location..."
            className="nl-input w-full rounded-xl pl-9 pr-3 py-2 text-sm"
          />
        </div>
        {canManage && (
          <select
            value={statusFilter}
            onChange={(e) => {
              setStatusFilter(e.target.value);
              setPage(1);
            }}
            className="nl-input rounded-xl px-3 py-2 text-sm sm:w-44"
          >
            <option value="">All statuses</option>
            <option value="draft">Draft</option>
            <option value="published">Published</option>
            <option value="closed">Closed</option>
            <option value="archived">Archived</option>
          </select>
        )}
      </Card>

      {isLoading ? (
        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
          {[1, 2, 3].map((n) => (
            <Skeleton key={n} className="h-52 w-full" />
          ))}
        </div>
      ) : isError ? (
        <Card className="p-6 text-sm text-rose-300 border-rose-500/30">
          Failed to load job openings. Verify the API service is running.
        </Card>
      ) : !data?.data.length ? (
        <EmptyState
          icon={Briefcase}
          title="No job openings found"
          description={
            canManage
              ? 'Create your first job opening to start analyzing requirements and screening candidates.'
              : 'There are no published roles matching your filter right now.'
          }
          action={
            canManage ? (
              <Button onClick={openCreate}>
                <Plus className="h-4 w-4" />
                Create Job
              </Button>
            ) : undefined
          }
        />
      ) : (
        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
          {data.data.map((job) => (
            <Card key={job.id} interactive className="p-5 flex flex-col justify-between gap-4">
              <div className="space-y-3">
                <div className="flex items-start justify-between gap-2">
                  <h3 className="font-display text-base font-semibold text-[var(--text-primary)] leading-snug">
                    {job.title}
                  </h3>
                  <Badge tone={statusTone[job.status]} className="capitalize shrink-0">
                    {job.status}
                  </Badge>
                </div>
                <div className="flex flex-wrap items-center gap-3 text-xs text-[var(--text-muted)]">
                  {job.department && <span className="text-[var(--accent-cyan)]">{job.department}</span>}
                  {job.location && (
                    <span className="inline-flex items-center gap-1">
                      <MapPin className="h-3.5 w-3.5" />
                      {job.location}
                    </span>
                  )}
                  <span className="inline-flex items-center gap-1">
                    <Users className="h-3.5 w-3.5" />
                    {job.applications_count ?? 0} applicants
                  </span>
                </div>
                <p className="text-sm text-[var(--text-secondary)] line-clamp-2">{job.description}</p>
                {job.required_skills.length > 0 && (
                  <div className="flex flex-wrap gap-1.5 pt-1">
                    {job.required_skills.slice(0, 4).map((skill) => (
                      <Badge key={skill} tone="violet">
                        {skill}
                      </Badge>
                    ))}
                    {job.required_skills.length > 4 && (
                      <Badge tone="neutral">+{job.required_skills.length - 4}</Badge>
                    )}
                  </div>
                )}
              </div>

              {canManage && (
                <div className="flex items-center gap-2 pt-3 border-t border-[var(--border-subtle)]">
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() => analyzeMutation.mutate(job.id)}
                    isLoading={analyzeMutation.isPending}
                  >
                    <Sparkles className="h-3.5 w-3.5 text-[var(--accent-cyan)]" />
                    Analyze JD
                  </Button>
                  <Button size="sm" variant="ghost" onClick={() => openEdit(job)}>
                    <Edit3 className="h-3.5 w-3.5" />
                    Edit
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    className="ml-auto hover:!text-rose-400 hover:!bg-rose-500/10"
                    onClick={() => {
                      if (window.confirm(`Delete "${job.title}"?`)) {
                        deleteMutation.mutate(job.id);
                      }
                    }}
                  >
                    <Trash2 className="h-3.5 w-3.5" />
                  </Button>
                </div>
              )}
            </Card>
          ))}
        </div>
      )}

      {data && data.meta.last_page > 1 && (
        <div className="flex items-center justify-between pt-2">
          <p className="text-xs text-[var(--text-muted)]">
            Page {data.meta.current_page} of {data.meta.last_page} ({data.meta.total} total)
          </p>
          <div className="flex gap-2">
            <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>
              Previous
            </Button>
            <Button size="sm" variant="outline" disabled={page >= data.meta.last_page} onClick={() => setPage((p) => p + 1)}>
              Next
            </Button>
          </div>
        </div>
      )}

      {modalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
          <div className="nl-surface w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl p-6 shadow-2xl">
            <div className="flex items-center justify-between mb-5">
              <h2 className="font-display text-lg font-semibold text-[var(--text-primary)]">
                {editingJob ? 'Edit Job Opening' : 'Create Job Opening'}
              </h2>
              <button
                type="button"
                onClick={closeModal}
                className="rounded-lg p-1.5 text-[var(--text-muted)] hover:bg-[var(--surface-hover)] hover:text-[var(--text-primary)]"
              >
                <X className="h-5 w-5" />
              </button>
            </div>
            <form onSubmit={handleSubmit} className="space-y-4">
              <Input label="Job title" value={title} onChange={(e) => setTitle(e.target.value)} required />
              <div className="grid sm:grid-cols-2 gap-4">
                <Input label="Department" value={department} onChange={(e) => setDepartment(e.target.value)} />
                <Input label="Location" value={location} onChange={(e) => setLocation(e.target.value)} />
              </div>
              <div className="grid sm:grid-cols-3 gap-4">
                <div className="space-y-1.5">
                  <label className="block text-xs font-medium uppercase tracking-wider text-[var(--text-secondary)]">
                    Type
                  </label>
                  <select
                    value={employmentType}
                    onChange={(e) => setEmploymentType(e.target.value as EmploymentType)}
                    className="nl-input block w-full rounded-xl px-3 py-2.5 text-sm"
                  >
                    <option value="full_time">Full-time</option>
                    <option value="part_time">Part-time</option>
                    <option value="contract">Contract</option>
                    <option value="internship">Internship</option>
                    <option value="remote">Remote</option>
                  </select>
                </div>
                <Input label="Min experience (yrs)" type="number" min="0" step="0.5" value={minExp} onChange={(e) => setMinExp(e.target.value)} />
                <div className="space-y-1.5">
                  <label className="block text-xs font-medium uppercase tracking-wider text-[var(--text-secondary)]">
                    Status
                  </label>
                  <select
                    value={status}
                    onChange={(e) => setStatus(e.target.value as JobStatus)}
                    className="nl-input block w-full rounded-xl px-3 py-2.5 text-sm"
                  >
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="closed">Closed</option>
                    <option value="archived">Archived</option>
                  </select>
                </div>
              </div>
              <Input label="Required education" value={education} onChange={(e) => setEducation(e.target.value)} placeholder="Bachelor in Computer Science" />
              <div className="space-y-1.5">
                <label className="block text-xs font-medium uppercase tracking-wider text-[var(--text-secondary)]">
                  Job description
                </label>
                <textarea
                  rows={5}
                  required
                  minLength={20}
                  value={description}
                  onChange={(e) => setDescription(e.target.value)}
                  className="nl-input block w-full rounded-xl px-3.5 py-2.5 text-sm"
                  placeholder="Describe responsibilities, required technologies, and experience..."
                />
              </div>
              <Input label="Required skills (comma-separated)" value={requiredSkillsText} onChange={(e) => setRequiredSkillsText(e.target.value)} placeholder="Python, FastAPI, MySQL, Docker" />
              <Input label="Preferred skills (comma-separated)" value={preferredSkillsText} onChange={(e) => setPreferredSkillsText(e.target.value)} placeholder="Redis, FAISS, Kubernetes" />
              <div className="flex justify-end gap-2 pt-3 border-t border-[var(--border-subtle)]">
                <Button type="button" variant="outline" onClick={closeModal}>Cancel</Button>
                <Button type="submit" isLoading={saveMutation.isPending}>
                  {editingJob ? 'Save changes' : 'Create job'}
                </Button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
