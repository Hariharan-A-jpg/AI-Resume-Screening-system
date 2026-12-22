import { useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { AnimatePresence, motion } from 'framer-motion';
import {
  BarChart3,
  Bell,
  Briefcase,
  FileBarChart2,
  LayoutDashboard,
  MessageSquareText,
  Network,
  ScanSearch,
  Search,
  Settings,
  Shield,
  Star,
  Users,
  X,
} from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';

export function CommandPalette({
  open,
  onClose,
}: {
  open: boolean;
  onClose: () => void;
}) {
  const navigate = useNavigate();
  const { hasRole } = useAuth();
  const [query, setQuery] = useState('');

  useEffect(() => {
    if (!open) setQuery('');
  }, [open]);

  const commands = useMemo(() => {
    const base = [
      { label: 'Overview Dashboard', hint: 'Metrics & AI analytics', to: '/dashboard', icon: LayoutDashboard },
      { label: 'Job Management', hint: 'Create, analyze & publish roles', to: '/jobs', icon: Briefcase },
      { label: 'Notifications', hint: 'Pipeline & screening alerts', to: '/notifications', icon: Bell },
      { label: 'Settings', hint: 'Profile & scoring weights', to: '/settings', icon: Settings },
    ];
    if (hasRole('admin', 'recruiter')) {
      base.splice(
        2,
        0,
        { label: 'Resume Screening', hint: 'Upload PDF/DOCX & run AI match', to: '/screening', icon: ScanSearch },
        { label: 'SkillGraph Explorer', hint: 'Neo4j talent knowledge graph & skill gaps', to: '/skillgraph', icon: Network },
        { label: 'Candidates', hint: 'Search & compare applicants', to: '/candidates', icon: Users },
        { label: 'Shortlist', hint: 'Human-reviewed shortlist', to: '/shortlist', icon: Star },
        { label: 'AI Assistant', hint: 'Query live recruitment data', to: '/assistant', icon: MessageSquareText },
        { label: 'Analytics', hint: 'Funnel & skill distributions', to: '/analytics', icon: BarChart3 },
        { label: 'Reports & Export', hint: 'Download CSV reports', to: '/reports', icon: FileBarChart2 }
      );
    }
    if (hasRole('admin')) {
      base.push({ label: 'Administration', hint: 'Users, AI health & audit logs', to: '/admin', icon: Shield });
    }
    return base;
  }, [hasRole]);

  const filtered = commands.filter((cmd) => {
    const q = query.trim().toLowerCase();
    return !q || cmd.label.toLowerCase().includes(q) || cmd.hint.toLowerCase().includes(q);
  });

  function go(to: string) {
    navigate(to);
    onClose();
  }

  return (
    <AnimatePresence>
      {open && (
        <div
          className="fixed inset-0 z-50 flex items-start justify-center pt-[14vh] px-4"
          role="dialog"
          aria-modal="true"
          aria-label="Global Command Center"
        >
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            className="fixed inset-0 bg-black/65 backdrop-blur-sm"
            onClick={onClose}
          />
          <motion.div
            initial={{ opacity: 0, scale: 0.96, y: -8 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.97, y: -6 }}
            transition={{ duration: 0.16 }}
            className="relative z-10 w-full max-w-xl overflow-hidden rounded-2xl nl-surface shadow-2xl"
          >
            <div className="flex items-center gap-3 border-b border-[var(--border-subtle)] px-4 py-3.5">
              <Search className="h-4.5 w-4.5 text-[var(--accent-violet-bright)] shrink-0" />
              <input
                autoFocus
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                onKeyDown={(e) => {
                  if (e.key === 'Escape') onClose();
                  if (e.key === 'Enter' && filtered[0]) go(filtered[0].to);
                }}
                placeholder="Jump to page or action..."
                className="w-full bg-transparent text-sm text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none"
              />
              <button
                type="button"
                onClick={onClose}
                className="rounded-lg p-1 text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--surface-hover)]"
                aria-label="Close command palette"
              >
                <X className="h-4 w-4" />
              </button>
            </div>
            <div className="max-h-80 overflow-y-auto p-2 space-y-0.5">
              {filtered.length === 0 ? (
                <p className="px-4 py-8 text-center text-sm text-[var(--text-muted)]">
                  No matching commands found.
                </p>
              ) : (
                filtered.map((cmd) => {
                  const Icon = cmd.icon;
                  return (
                    <button
                      key={cmd.to}
                      type="button"
                      onClick={() => go(cmd.to)}
                      className="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-[var(--surface-hover)] cursor-pointer"
                    >
                      <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-500/12 text-[var(--accent-violet-bright)]">
                        <Icon className="h-4 w-4" />
                      </div>
                      <div className="min-w-0 flex-1">
                        <p className="text-sm font-medium text-[var(--text-primary)]">{cmd.label}</p>
                        <p className="text-xs text-[var(--text-muted)] truncate">{cmd.hint}</p>
                      </div>
                    </button>
                  );
                })
              )}
            </div>
            <div className="flex items-center justify-between border-t border-[var(--border-subtle)] bg-[var(--bg-secondary)] px-4 py-2 text-[11px] text-[var(--text-muted)]">
              <span>Press Enter to open • Esc to dismiss</span>
              <span className="font-mono">Ctrl + K</span>
            </div>
          </motion.div>
        </div>
      )}
    </AnimatePresence>
  );
}
