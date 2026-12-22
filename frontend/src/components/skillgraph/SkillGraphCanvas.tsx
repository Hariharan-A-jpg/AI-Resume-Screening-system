import { useMemo, useState } from 'react';
import {
  Background,
  Controls,
  MiniMap,
  ReactFlow,
  type Edge,
  type Node,
} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import { Check, Search, X } from 'lucide-react';
import type { SkillGraphEdge, SkillGraphNode } from '../../types/skillgraph';
import { Badge } from '../ui/Badge';
import { Button } from '../ui/Button';

const CATEGORY_STYLE: Record<string, { border: string; bg: string; text: string }> = {
  Candidate: { border: '#8B5CF6', bg: 'rgba(139,92,246,0.22)', text: '#F8FAFC' },
  Skill: { border: '#22D3EE', bg: 'rgba(34,211,238,0.16)', text: '#ECFEFF' },
  ProgrammingLanguage: { border: '#60A5FA', bg: 'rgba(96,165,250,0.16)', text: '#EFF6FF' },
  Framework: { border: '#60A5FA', bg: 'rgba(96,165,250,0.16)', text: '#EFF6FF' },
  Database: { border: '#60A5FA', bg: 'rgba(96,165,250,0.16)', text: '#EFF6FF' },
  Tool: { border: '#60A5FA', bg: 'rgba(96,165,250,0.16)', text: '#EFF6FF' },
  Technology: { border: '#60A5FA', bg: 'rgba(96,165,250,0.16)', text: '#EFF6FF' },
  Project: { border: '#34D399', bg: 'rgba(52,211,153,0.16)', text: '#ECFDF5' },
  Competency: { border: '#22D3EE', bg: 'rgba(34,211,238,0.14)', text: '#ECFEFF' },
  JobRole: { border: '#F59E0B', bg: 'rgba(245,158,11,0.18)', text: '#FFFBEB' },
  Industry: { border: '#F59E0B', bg: 'rgba(245,158,11,0.14)', text: '#FFFBEB' },
  Certification: { border: '#F472B6', bg: 'rgba(244,114,182,0.18)', text: '#FDF2F8' },
};

export function SkillGraphCanvas({
  rawNodes,
  rawEdges,
  onVerifyEdge,
}: {
  rawNodes: SkillGraphNode[];
  rawEdges: SkillGraphEdge[];
  onVerifyEdge?: (targetNorm: string, relationship: string, decision: 'verified' | 'rejected') => void;
}) {
  const [searchTerm, setSearchTerm] = useState('');
  const [categoryFilter, setCategoryFilter] = useState<string>('ALL');
  const [selectedNode, setSelectedNode] = useState<SkillGraphNode | null>(null);

  const categories = useMemo(
    () => ['ALL', ...Array.from(new Set(rawNodes.map((n) => n.category)))],
    [rawNodes]
  );

  const filteredRawNodes = useMemo(() => {
    const q = searchTerm.trim().toLowerCase();
    return rawNodes.filter((n) => {
      const catOk = categoryFilter === 'ALL' || n.category === categoryFilter || n.category === 'Candidate';
      const searchOk = !q || n.label.toLowerCase().includes(q) || n.category.toLowerCase().includes(q);
      return catOk && searchOk;
    });
  }, [rawNodes, categoryFilter, searchTerm]);

  const visibleIds = useMemo(() => new Set(filteredRawNodes.map((n) => n.id)), [filteredRawNodes]);

  const flowNodes: Node[] = useMemo(() => {
    const center = filteredRawNodes.find((n) => n.category === 'Candidate');
    const others = filteredRawNodes.filter((n) => n.category !== 'Candidate');

    const positioned: Node[] = [];
    if (center) {
      const style = CATEGORY_STYLE.Candidate;
      positioned.push({
        id: center.id,
        position: { x: 380, y: 240 },
        data: { label: center.label },
        style: {
          background: style.bg,
          border: `2px solid ${style.border}`,
          color: style.text,
          borderRadius: '14px',
          padding: '10px 16px',
          fontWeight: 700,
          fontSize: '13px',
          boxShadow: '0 0 24px rgba(139,92,246,0.35)',
        },
      });
    }

    others.forEach((node, idx) => {
      const ring = idx % 2 === 0 ? 220 : 340;
      const angle = (idx / Math.max(others.length, 1)) * Math.PI * 2;
      const x = 380 + Math.cos(angle) * ring;
      const y = 240 + Math.sin(angle) * (ring * 0.72);
      const style = CATEGORY_STYLE[node.category] ?? CATEGORY_STYLE.Skill;

      positioned.push({
        id: node.id,
        position: { x, y },
        data: { label: `${node.label}` },
        style: {
          background: style.bg,
          border: `1.5px solid ${style.border}`,
          color: style.text,
          borderRadius: '12px',
          padding: '7px 12px',
          fontWeight: 600,
          fontSize: '12px',
        },
      });
    });

    return positioned;
  }, [filteredRawNodes]);

  const flowEdges: Edge[] = useMemo(() => {
    return rawEdges
      .filter((e) => visibleIds.has(e.source) && visibleIds.has(e.target))
      .map((e) => {
        const isInferred = e.verification_status === 'inferred';
        return {
          id: e.id,
          source: e.source,
          target: e.target,
          label: `${e.relationship}${isInferred ? ` (${Math.round(e.confidence * 100)}%)` : ''}`,
          animated: isInferred,
          style: {
            stroke: isInferred ? '#22D3EE' : '#8B5CF6',
            strokeWidth: isInferred ? 1.5 : 2,
            strokeDasharray: isInferred ? '5 4' : undefined,
          },
          labelStyle: {
            fill: '#CBD5E1',
            fontSize: 10,
            fontWeight: 600,
          },
          labelBgStyle: {
            fill: '#0B1020',
            fillOpacity: 0.85,
          },
        };
      });
  }, [rawEdges, visibleIds]);

  const connectedEdges = useMemo(() => {
    if (!selectedNode) return [];
    return rawEdges.filter(
      (e) => e.source === selectedNode.id || e.target === selectedNode.id
    );
  }, [selectedNode, rawEdges]);

  return (
    <div className="space-y-3">
      {/* Filter & Legend Toolbar */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div className="flex flex-wrap items-center gap-2">
          <div className="relative">
            <Search className="h-3.5 w-3.5 text-[var(--text-muted)] absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              placeholder="Filter nodes..."
              className="nl-input rounded-xl pl-8 pr-3 py-1.5 text-xs w-44"
            />
          </div>
          <select
            value={categoryFilter}
            onChange={(e) => setCategoryFilter(e.target.value)}
            className="nl-input rounded-xl px-3 py-1.5 text-xs"
          >
            {categories.map((cat) => (
              <option key={cat} value={cat}>
                {cat === 'ALL' ? 'All Node Types' : cat}
              </option>
            ))}
          </select>
        </div>

        <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
          <Badge tone="violet">Candidate</Badge>
          <Badge tone="cyan">Skills / Competencies</Badge>
          <Badge tone="emerald">Projects</Badge>
          <Badge tone="amber">Job Roles</Badge>
          <Badge tone="rose">Certifications</Badge>
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-12">
        <div className="lg:col-span-8 h-[500px] rounded-2xl overflow-hidden border border-[var(--border-subtle)] bg-[#060914]">
          <ReactFlow
            nodes={flowNodes}
            edges={flowEdges}
            fitView
            onNodeClick={(_, node) => {
              const found = rawNodes.find((n) => n.id === node.id) ?? null;
              setSelectedNode(found);
            }}
          >
            <Background color="rgba(148,163,184,0.12)" gap={24} />
            <Controls />
            <MiniMap
              nodeColor="#8B5CF6"
              maskColor="rgba(6,9,20,0.75)"
              style={{ background: '#0B1020' }}
            />
          </ReactFlow>
        </div>

        {/* Node & Relationship Inspector */}
        <div className="lg:col-span-4 nl-surface rounded-2xl p-4 flex flex-col max-h-[500px] overflow-y-auto">
          <div className="flex items-center justify-between border-b border-[var(--border-subtle)] pb-3 mb-3">
            <h3 className="font-display text-sm font-semibold text-[var(--text-primary)]">
              {selectedNode ? selectedNode.label : 'Graph Inspector'}
            </h3>
            {selectedNode && (
              <Badge tone="cyan">{selectedNode.category}</Badge>
            )}
          </div>

          {!selectedNode ? (
            <p className="text-xs text-[var(--text-secondary)] leading-relaxed">
              Click any node in the interactive graph to inspect its relationships, evidence source, extraction method, confidence score, and verify or reject inferred edges.
            </p>
          ) : (
            <div className="space-y-3">
              <p className="text-xs text-[var(--text-muted)]">
                Connected relationships ({connectedEdges.length}):
              </p>
              {connectedEdges.map((edge) => (
                <div key={edge.id} className="nl-elevated rounded-xl p-3 space-y-2 text-xs">
                  <div className="flex items-center justify-between gap-2">
                    <span className="font-semibold text-[var(--accent-cyan)]">
                      {edge.relationship}
                    </span>
                    <Badge tone={edge.verification_status === 'verified' ? 'emerald' : 'amber'}>
                      {edge.verification_status} ({Math.round(edge.confidence * 100)}%)
                    </Badge>
                  </div>
                  <p className="text-[var(--text-secondary)]">
                    Evidence: <span className="text-[var(--text-primary)]">{edge.evidence_source || 'graph'}</span>
                  </p>
                  {edge.explanation && (
                    <p className="text-[11px] text-[var(--text-muted)]">{edge.explanation}</p>
                  )}
                  {onVerifyEdge &&
                    edge.verification_status === 'inferred' &&
                    typeof selectedNode.properties?.normalized_name === 'string' && (
                      <div className="flex gap-2 pt-1">
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() =>
                            onVerifyEdge(
                              String(selectedNode.properties.normalized_name),
                              edge.relationship,
                              'verified'
                            )
                          }
                        >
                          <Check className="h-3 w-3 text-emerald-400" />
                          Verify
                        </Button>
                        <Button
                          size="sm"
                          variant="danger"
                          onClick={() =>
                            onVerifyEdge(
                              String(selectedNode.properties.normalized_name),
                              edge.relationship,
                              'rejected'
                            )
                          }
                        >
                          <X className="h-3 w-3" />
                          Reject
                        </Button>
                      </div>
                    )}
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
