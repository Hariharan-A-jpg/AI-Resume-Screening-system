import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Download, FileBarChart2 } from 'lucide-react';
import { api, getApiErrorMessage } from '../services/api';
import { jobService } from '../services/jobService';
import { useToast } from '../contexts/ToastContext';
import { Card } from '../components/ui/Card';
import { Button } from '../components/ui/Button';

export function ReportsPage() {
  const { showToast } = useToast();
  const [jobId, setJobId] = useState<string>('');
  const [downloading, setDownloading] = useState<string | null>(null);

  const { data: jobs } = useQuery({
    queryKey: ['jobs', 'reports'],
    queryFn: () => jobService.list({ per_page: 50 }),
  });

  async function downloadCsv(type: string) {
    setDownloading(type);
    try {
      const response = await api.get('/reports/export', {
        params: { type, job_id: jobId || undefined },
        responseType: 'blob',
      });
      const url = window.URL.createObjectURL(new Blob([response.data]));
      const link = document.createElement('a');
      link.href = url;
      link.download = `talentiq_${type}.csv`;
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.URL.revokeObjectURL(url);
      showToast('Report downloaded successfully.', 'success');
    } catch (err) {
      showToast(getApiErrorMessage(err, 'Unable to export report.'), 'error');
    } finally {
      setDownloading(null);
    }
  }

  const reportCards = [
    {
      type: 'job_ranking',
      title: 'Job-Wise Candidate Ranking',
      description: 'Ranked list with overall score, stage, shortlist status, and screening timestamp.',
    },
    {
      type: 'shortlisted',
      title: 'Shortlisted Candidates Report',
      description: 'All manually shortlisted candidates ready for interview scheduling.',
    },
    {
      type: 'skill_gap',
      title: 'Skill Gap Analysis Report',
      description: 'Frequency of missing required skills across screened applications.',
    },
  ];

  return (
    <div className="space-y-6">
      <div>
        <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
          Reports & Exports
        </h1>
        <p className="mt-1 text-sm text-[var(--text-secondary)]">
          Export permission-scoped recruitment reports generated from live database records.
        </p>
      </div>

      <Card className="p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <label className="text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
          Filter by Job:
        </label>
        <select
          value={jobId}
          onChange={(e) => setJobId(e.target.value)}
          className="nl-input rounded-xl px-3.5 py-2 text-sm sm:w-80"
        >
          <option value="">All Jobs</option>
          {jobs?.data.map((j) => (
            <option key={j.id} value={j.id}>
              {j.title}
            </option>
          ))}
        </select>
      </Card>

      <div className="grid gap-4 md:grid-cols-3">
        {reportCards.map((report) => (
          <Card key={report.type} interactive className="p-5 flex flex-col justify-between gap-5">
            <div className="space-y-3">
              <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-500/14 text-[var(--accent-violet-bright)] ring-1 ring-violet-400/25">
                <FileBarChart2 className="h-5 w-5" />
              </div>
              <h3 className="font-display text-base font-semibold text-[var(--text-primary)]">
                {report.title}
              </h3>
              <p className="text-sm text-[var(--text-secondary)]">{report.description}</p>
            </div>
            <Button
              variant="outline"
              isLoading={downloading === report.type}
              onClick={() => void downloadCsv(report.type)}
            >
              <Download className="h-4 w-4 text-[var(--accent-cyan)]" />
              Export CSV
            </Button>
          </Card>
        ))}
      </div>
    </div>
  );
}
