import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useSearchParams } from 'react-router-dom';
import {
  Briefcase,
  GitBranch,
  Network,
  RefreshCw,
  Sparkles,
  Target,
} from 'lucide-react';
import { api, getApiErrorMessage } from '../services/api';
import { jobService } from '../services/jobService';
import { skillgraphService } from '../services/skillgraphService';
import { useToast } from '../contexts/ToastContext';
import { Card } from '../components/ui/Card';
import { Badge } from '../components/ui/Badge';
import { Button } from '../components/ui/Button';
import { Skeleton } from '../components/ui/Skeleton';
import { EmptyState } from '../components/ui/EmptyState';
import { ScoreRing } from '../components/ui/ScoreRing';
import { SkillGraphCanvas } from '../components/skillgraph/SkillGraphCanvas';
import type { SkillGraphViewMode } from '../types/skillgraph';

const VIEW_MODES: { id: SkillGraphViewMode; label: string }[] = [
  { id: 'complete', label: 'Complete Graph' },
  { id: 'skills', label: 'Technical Skills' },
  { id: 'projects', label: 'Projects & Capabilities' },
  { id: 'recommendations', label: 'Career Roles' },
];

export function SkillGraphPage() {
  const { showToast } = useToast();
  const queryClient = useQueryClient();
  const [searchParams] = useSearchParams();

  const initialCand = searchParams.get('candidate') ? Number(searchParams.get('candidate')) : '';
  const [candidateId, setCandidateId] = useState<number | ''>(initialCand);
  const [jobId, setJobId] = useState<number | ''>('');
  const [viewMode, setViewMode] = useState<SkillGraphViewMode>('complete');

  const { data: candidatesData } = useQuery<{ data: { id: number; full_name: string | null }[] }>({
    queryKey: ['candidates', 'skillgraph-list'],
    queryFn: async () => (await api.get('/candidates', { params: { per_page: 50 } })).data,
  });

  const { data: jobsData } = useQuery({
    queryKey: ['jobs', 'skillgraph-list'],
    queryFn: () => jobService.list({ per_page: 50 }),
  });

  useEffect(() => {
    if (!candidateId && candidatesData?.data?.length) {
      setCandidateId(candidatesData.data[0].id);
    }
  }, [candidateId, candidatesData]);

  const { data: graphRes, isLoading: graphLoading } = useQuery({
    queryKey: ['skillgraph', candidateId, viewMode],
    queryFn: () => skillgraphService.getCandidateGraph(Number(candidateId), viewMode),
    enabled: Boolean(candidateId),
  });

  const { data: skillGapData } = useQuery({
    queryKey: ['skillgap', jobId, candidateId],
    queryFn: () => skillgraphService.getSkillGaps(Number(jobId), Number(candidateId)),
    enabled: Boolean(jobId && candidateId),
  });

  const regenerateMutation = useMutation({
    mutationFn: () => skillgraphService.generateGraph(Number(candidateId)),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['skillgraph', candidateId] });
      showToast('Candidate SkillGraph rebuilt in Neo4j.', 'success');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Failed to generate SkillGraph.'), 'error'),
  });

  const verifyMutation = useMutation({
    mutationFn: (args: { targetNorm: string; rel: string; decision: 'verified' | 'rejected' }) =>
      skillgraphService.verifyEdge(Number(candidateId), args.targetNorm, args.rel, args.decision),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['skillgraph', candidateId] });
      showToast('Relationship verification updated.', 'success');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Verification update failed.'), 'error'),
  });

  const graph = graphRes?.data;

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
            TalentIQ SkillGraph
          </h1>
          <p className="mt-1 text-sm text-[var(--text-secondary)]">
            Neo4j-backed talent knowledge graph, hidden capability inference, career recommendations, and skill gaps.
          </p>
        </div>
        <Button
          disabled={!candidateId}
          isLoading={regenerateMutation.isPending}
          onClick={() => regenerateMutation.mutate()}
        >
          <RefreshCw className="h-4 w-4" />
          Rebuild Graph
        </Button>
      </div>

      {/* Controls */}
      <Card className="p-4 grid gap-4 md:grid-cols-2">
        <div className="space-y-1.5">
          <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
            Candidate Profile
          </label>
          <select
            value={candidateId}
            onChange={(e) => setCandidateId(e.target.value ? Number(e.target.value) : '')}
            className="nl-input block w-full rounded-xl px-3.5 py-2.5 text-sm"
          >
            <option value="">Select candidate...</option>
            {candidatesData?.data.map((c) => (
              <option key={c.id} value={c.id}>
                {c.full_name || `Candidate #${c.id}`}
              </option>
            ))}
          </select>
        </div>

        <div className="space-y-1.5">
          <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
            Compare Skill Gaps Against Job (Optional)
          </label>
          <select
            value={jobId}
            onChange={(e) => setJobId(e.target.value ? Number(e.target.value) : '')}
            className="nl-input block w-full rounded-xl px-3.5 py-2.5 text-sm"
          >
            <option value="">Select a job for skill-gap analysis...</option>
            {jobsData?.data.map((j) => (
              <option key={j.id} value={j.id}>
                {j.title}
              </option>
            ))}
          </select>
        </div>
      </Card>

      {!candidateId ? (
        <EmptyState
          icon={Network}
          title="Select a candidate to explore their SkillGraph"
          description="Pick a candidate above to inspect their Neo4j knowledge graph, inferred capabilities, and role matches."
        />
      ) : graphLoading ? (
        <Skeleton className="h-[520px] w-full" />
      ) : !graph ? (
        <EmptyState
          icon={Network}
          title="No graph available yet"
          description="Click Rebuild Graph above to generate this candidate's Neo4j knowledge graph."
        />
      ) : (
        <>
          {/* Graph Summary KPIs + View Tabs */}
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {[
              { label: 'Graph Nodes', value: graph.summary.total_nodes ?? graph.nodes.length },
              { label: 'Relationships', value: graph.summary.total_relationships ?? graph.edges.length },
              { label: 'Verified Edges', value: graph.summary.verified_relationships ?? 0 },
              { label: 'Inferred Edges', value: graph.summary.inferred_relationships ?? 0 },
            ].map((item) => (
              <Card key={item.label} className="p-4 flex items-center justify-between">
                <span className="text-xs font-medium text-[var(--text-secondary)]">{item.label}</span>
                <span className="font-display text-xl font-bold text-[var(--text-primary)] tabular-nums">
                  {item.value}
                </span>
              </Card>
            ))}
          </div>

          <div className="flex flex-wrap gap-2">
            {VIEW_MODES.map((m) => (
              <Button
                key={m.id}
                size="sm"
                variant={viewMode === m.id ? 'primary' : 'outline'}
                onClick={() => setViewMode(m.id)}
              >
                <GitBranch className="h-3.5 w-3.5" />
                {m.label}
              </Button>
            ))}
          </div>

          {/* Interactive @xyflow/react Canvas */}
          <Card className="p-4 sm:p-5">
            <SkillGraphCanvas
              rawNodes={graph.nodes}
              rawEdges={graph.edges}
              onVerifyEdge={(targetNorm, rel, decision) =>
                verifyMutation.mutate({ targetNorm, rel, decision })
              }
            />
          </Card>

          {/* Job-Specific Skill Gap Analysis */}
          {skillGapData && (
            <Card className="p-5 sm:p-6 space-y-4">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div className="flex items-center gap-2.5">
                  <Target className="h-5 w-5 text-[var(--accent-cyan)]" />
                  <div>
                    <h2 className="font-display text-base font-semibold text-[var(--text-primary)]">
                      Skill Gap Analysis: {skillGapData.job_title}
                    </h2>
                    <p className="text-xs text-[var(--text-muted)]">
                      Required skill coverage compared against candidate graph
                    </p>
                  </div>
                </div>
                <ScoreRing score={skillGapData.coverage_percent} size={52} strokeWidth={4.5} />
              </div>

              <div className="grid md:grid-cols-2 gap-4">
                <div className="nl-elevated rounded-xl p-4 space-y-2">
                  <p className="text-xs font-semibold text-emerald-400">Matching Skills</p>
                  <div className="flex flex-wrap gap-1.5">
                    {skillGapData.matching_skills.length ? (
                      skillGapData.matching_skills.map((s) => (
                        <Badge key={s} tone="emerald">✓ {s}</Badge>
                      ))
                    ) : (
                      <span className="text-xs text-[var(--text-muted)]">None matched</span>
                    )}
                  </div>
                </div>

                <div className="nl-elevated rounded-xl p-4 space-y-2">
                  <p className="text-xs font-semibold text-rose-400">Missing Required Skills</p>
                  <div className="flex flex-wrap gap-1.5">
                    {skillGapData.missing_skills.length ? (
                      skillGapData.missing_skills.map((s) => (
                        <Badge key={s} tone="rose">{s}</Badge>
                      ))
                    ) : (
                      <span className="text-xs text-emerald-400">All required skills covered</span>
                    )}
                  </div>
                </div>
              </div>

              {skillGapData.learning_recommendations.length > 0 && (
                <div className="space-y-2">
                  <p className="text-xs font-semibold uppercase tracking-wider text-[var(--text-muted)]">
                    Recommended Learning Paths
                  </p>
                  <div className="grid sm:grid-cols-2 gap-2.5">
                    {skillGapData.learning_recommendations.map((lr) => (
                      <div key={lr.skill} className="nl-elevated rounded-xl p-3 text-xs space-y-1">
                        <p className="font-semibold text-[var(--accent-cyan)]">{lr.skill}</p>
                        <p className="text-[var(--text-secondary)]">{lr.suggestion}</p>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </Card>
          )}

          {/* Hidden Capabilities & Job Role Recommendations */}
          <div className="grid gap-6 lg:grid-cols-2">
            <Card className="p-5 space-y-4">
              <div className="flex items-center gap-2">
                <Sparkles className="h-4.5 w-4.5 text-[var(--accent-cyan)]" />
                <h2 className="font-display text-base font-semibold text-[var(--text-primary)]">
                  Hidden Capability Discovery
                </h2>
              </div>
              {!graph.hidden_capabilities.length ? (
                <p className="text-xs text-[var(--text-muted)]">
                  No additional inferred capabilities detected beyond explicit resume skills.
                </p>
              ) : (
                <div className="space-y-3">
                  {graph.hidden_capabilities.map((cap) => (
                    <div key={cap.capability} className="nl-elevated rounded-xl p-3.5 space-y-2">
                      <div className="flex items-center justify-between gap-2">
                        <p className="font-semibold text-sm text-[var(--text-primary)]">
                          {cap.capability}
                        </p>
                        <Badge tone="cyan">
                          Inferred ({Math.round(cap.confidence * 100)}%)
                        </Badge>
                      </div>
                      <p className="text-xs text-[var(--text-secondary)]">{cap.explanation}</p>
                      <p className="text-[11px] text-[var(--text-muted)]">
                        Evidence project: <span className="text-[var(--text-primary)]">{cap.supporting_project}</span>
                      </p>
                    </div>
                  ))}
                </div>
              )}
            </Card>

            <Card className="p-5 space-y-4">
              <div className="flex items-center gap-2">
                <Briefcase className="h-4.5 w-4.5 text-[var(--accent-violet-bright)]" />
                <h2 className="font-display text-base font-semibold text-[var(--text-primary)]">
                  Job Role Recommendations
                </h2>
              </div>
              {!graph.recommendations.length ? (
                <p className="text-xs text-[var(--text-muted)]">
                  Add skills or projects to generate role compatibility recommendations.
                </p>
              ) : (
                <div className="space-y-3">
                  {graph.recommendations.map((rec) => (
                    <div key={rec.role} className="nl-elevated rounded-xl p-3.5 flex items-center justify-between gap-4">
                      <div className="min-w-0 space-y-1">
                        <div className="flex items-center gap-2">
                          <p className="font-semibold text-sm text-[var(--text-primary)] truncate">
                            {rec.role}
                          </p>
                          <Badge tone="amber">{rec.industry}</Badge>
                        </div>
                        <p className="text-xs text-[var(--text-secondary)]">{rec.explanation}</p>
                      </div>
                      <ScoreRing score={rec.compatibility_score} size={46} strokeWidth={4} />
                    </div>
                  ))}
                </div>
              )}
            </Card>
          </div>
        </>
      )}
    </div>
  );
}
