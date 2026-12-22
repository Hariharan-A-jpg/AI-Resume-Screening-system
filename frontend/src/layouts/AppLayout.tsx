import { useEffect, useState, type ReactNode } from 'react';
import { NavLink, useLocation, useNavigate } from 'react-router-dom';
import { AnimatePresence, motion } from 'framer-motion';
import {
  BarChart3,
  Bell,
  BrainCircuit,
  Briefcase,
  ChevronLeft,
  ChevronRight,
  FileBarChart2,
  LayoutDashboard,
  LogOut,
  Menu,
  MessageSquareText,
  Moon,
  Network,
  Plus,
  ScanSearch,
  Search,
  Settings,
  Shield,
  Sparkles,
  Star,
  Sun,
  Users,
  X,
} from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { useTheme } from '../contexts/ThemeContext';
import { useToast } from '../contexts/ToastContext';
import { CommandPalette } from '../components/ui/CommandPalette';
import { NeuralAmbientCanvas } from '../components/ui/NeuralAmbientCanvas';

interface NavGroup {
  label: string;
  items: { to: string; label: string; icon: typeof LayoutDashboard }[];
}

export function AppLayout({ children }: { children: ReactNode }) {
  const { user, logout, hasRole } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const { showToast } = useToast();
  const navigate = useNavigate();
  const location = useLocation();

  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [collapsed, setCollapsed] = useState(false);
  const [commandOpen, setCommandOpen] = useState(false);

  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setCommandOpen((prev) => !prev);
      }
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, []);

  const groups: NavGroup[] = hasRole('candidate')
    ? [
        {
          label: 'Workspace',
          items: [
            { to: '/dashboard', label: 'Overview', icon: LayoutDashboard },
            { to: '/jobs', label: 'Open Jobs', icon: Briefcase },
          ],
        },
        {
          label: 'System',
          items: [
            { to: '/notifications', label: 'Notifications', icon: Bell },
            { to: '/settings', label: 'Settings', icon: Settings },
          ],
        },
      ]
    : [
        {
          label: 'Intelligence',
          items: [
            { to: '/dashboard', label: 'Overview', icon: LayoutDashboard },
            { to: '/skillgraph', label: 'SkillGraph', icon: Network },
            { to: '/analytics', label: 'Analytics', icon: BarChart3 },
            { to: '/assistant', label: 'AI Assistant', icon: MessageSquareText },
          ],
        },
        {
          label: 'Hiring',
          items: [
            { to: '/jobs', label: 'Job Management', icon: Briefcase },
            { to: '/screening', label: 'Resume Screening', icon: ScanSearch },
            { to: '/candidates', label: 'Candidates', icon: Users },
            { to: '/shortlist', label: 'Shortlist', icon: Star },
          ],
        },
        {
          label: 'System',
          items: [
            { to: '/reports', label: 'Reports', icon: FileBarChart2 },
            { to: '/notifications', label: 'Notifications', icon: Bell },
            { to: '/settings', label: 'Settings', icon: Settings },
            ...(hasRole('admin')
              ? [{ to: '/admin', label: 'Administration', icon: Shield }]
              : []),
          ],
        },
      ];

  const allItems = groups.flatMap((g) => g.items);
  const currentTitle =
    allItems.find((item) => location.pathname.startsWith(item.to))?.label ?? 'Workspace';

  async function handleLogout() {
    await logout();
    showToast('Signed out successfully.', 'info');
    navigate('/login');
  }

  const renderSidebar = (isMobile = false) => {
    const isNarrow = collapsed && !isMobile;
    return (
      <div className="flex h-full flex-col nl-surface rounded-none lg:rounded-3xl lg:m-3 lg:h-[calc(100vh-1.5rem)] overflow-hidden select-none">
        {/* Brand */}
        <div className="flex h-16 items-center justify-between px-4 border-b border-[var(--border-subtle)]">
          <div className="flex items-center gap-2.5 overflow-hidden">
            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 to-cyan-500 text-white shadow-[0_0_20px_rgba(139,92,246,0.45)]">
              <BrainCircuit className="h-5 w-5" />
            </div>
            {!isNarrow && (
              <div className="min-w-0">
                <p className="font-display text-[15px] font-bold tracking-tight text-[var(--text-primary)] leading-none">
                  TalentIQ
                </p>
                <p className="text-[10px] font-semibold tracking-[0.18em] uppercase text-[var(--accent-cyan)] mt-1">
                  Neural Lux
                </p>
              </div>
            )}
          </div>
          {isMobile ? (
            <button
              type="button"
              className="rounded-lg p-1.5 text-[var(--text-muted)] hover:bg-[var(--surface-hover)]"
              onClick={() => setSidebarOpen(false)}
              aria-label="Close navigation"
            >
              <X className="h-5 w-5" />
            </button>
          ) : (
            <button
              type="button"
              onClick={() => setCollapsed((c) => !c)}
              className="hidden lg:flex h-7 w-7 items-center justify-center rounded-lg border border-[var(--border-subtle)] text-[var(--text-muted)] hover:bg-[var(--surface-hover)] hover:text-[var(--text-primary)] transition-colors cursor-pointer"
              aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
            >
              {collapsed ? <ChevronRight className="h-3.5 w-3.5" /> : <ChevronLeft className="h-3.5 w-3.5" />}
            </button>
          )}
        </div>

        {/* Navigation Groups */}
        <nav className="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Main navigation">
          {groups.map((group) => (
            <div key={group.label} className="space-y-1">
              {!isNarrow && (
                <p className="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-[0.16em] text-[var(--text-muted)]">
                  {group.label}
                </p>
              )}
              {group.items.map(({ to, label, icon: Icon }) => (
                <NavLink
                  key={to}
                  to={to}
                  onClick={() => setSidebarOpen(false)}
                  title={isNarrow ? label : undefined}
                  className={({ isActive }) =>
                    `relative flex items-center ${isNarrow ? 'justify-center px-0' : 'gap-3 px-3'} py-2.5 rounded-xl text-[13.5px] font-medium transition-all ${
                      isActive
                        ? 'text-[var(--text-primary)]'
                        : 'text-[var(--text-secondary)] hover:bg-[var(--surface-hover)] hover:text-[var(--text-primary)]'
                    }`
                  }
                >
                  {({ isActive }) => (
                    <>
                      {isActive && (
                        <motion.span
                          layoutId={isMobile ? 'nl-nav-mob' : 'nl-nav-desk'}
                          className="absolute inset-0 rounded-xl bg-gradient-to-r from-violet-500/25 via-indigo-500/12 to-cyan-500/10 border border-violet-400/30 shadow-[0_0_20px_rgba(139,92,246,0.16)]"
                          transition={{ type: 'spring', stiffness: 380, damping: 32 }}
                        />
                      )}
                      {isActive && (
                        <span className="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-gradient-to-b from-violet-400 to-cyan-400" />
                      )}
                      <Icon
                        className={`relative z-10 h-[18px] w-[18px] shrink-0 ${
                          isActive ? 'text-[var(--accent-cyan)]' : 'text-[var(--text-muted)]'
                        }`}
                      />
                      {!isNarrow && <span className="relative z-10 truncate">{label}</span>}
                    </>
                  )}
                </NavLink>
              ))}
            </div>
          ))}
        </nav>

        {/* Footer */}
        <div className="border-t border-[var(--border-subtle)] p-3 space-y-2">
          <div
            className={`flex items-center ${isNarrow ? 'justify-center' : 'gap-2.5'} rounded-xl bg-[var(--bg-secondary)]/80 border border-[var(--border-subtle)] p-2`}
          >
            <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-violet-600/35 to-cyan-500/30 text-xs font-bold text-white uppercase ring-1 ring-violet-400/35">
              {user?.name?.slice(0, 2) || 'IQ'}
            </div>
            {!isNarrow && (
              <div className="min-w-0 flex-1">
                <p className="truncate text-xs font-semibold text-[var(--text-primary)]">
                  {user?.name}
                </p>
                <p className="text-[10.5px] font-medium text-[var(--accent-cyan)] capitalize">
                  {user?.role.slug}
                </p>
              </div>
            )}
          </div>
          <button
            type="button"
            onClick={handleLogout}
            title={isNarrow ? 'Sign out' : undefined}
            className="flex w-full items-center justify-center gap-2 rounded-xl border border-[var(--border-subtle)] py-2 text-xs font-medium text-[var(--text-secondary)] hover:bg-rose-500/10 hover:text-rose-400 hover:border-rose-500/25 transition-colors cursor-pointer"
          >
            <LogOut className="h-3.5 w-3.5" />
            {!isNarrow && <span>Sign out</span>}
          </button>
        </div>
      </div>
    );
  };

  return (
    <div className="relative min-h-screen flex bg-[var(--bg-main)] text-[var(--text-primary)]">
      {/* Ambient interactive Neural Mesh behind all layers */}
      <NeuralAmbientCanvas density={26} />

      {/* Floating Collapsible Desktop Sidebar */}
      <aside
        className={`hidden lg:fixed lg:inset-y-0 lg:flex lg:flex-col transition-all duration-200 z-30 ${
          collapsed ? 'lg:w-[100px]' : 'lg:w-[276px]'
        }`}
      >
        {renderSidebar(false)}
      </aside>

      {/* Mobile Drawer */}
      <AnimatePresence>
        {sidebarOpen && (
          <div className="fixed inset-0 z-40 lg:hidden flex">
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              className="fixed inset-0 bg-black/65 backdrop-blur-sm"
              onClick={() => setSidebarOpen(false)}
            />
            <motion.aside
              initial={{ x: -270 }}
              animate={{ x: 0 }}
              exit={{ x: -270 }}
              transition={{ type: 'spring', stiffness: 360, damping: 32 }}
              className="relative z-50 w-64 max-w-[82vw]"
            >
              {renderSidebar(true)}
            </motion.aside>
          </div>
        )}
      </AnimatePresence>

      {/* Content Column */}
      <div
        className={`relative z-10 flex-1 flex flex-col min-w-0 transition-all duration-200 ${
          collapsed ? 'lg:pl-[100px]' : 'lg:pl-[276px]'
        }`}
      >
        {/* FLOATING TOP NAVIGATION BAR */}
        <div className="sticky top-0 z-20 px-4 sm:px-6 lg:px-8 pt-3">
          <header className="nl-floating-nav nl-glow-border flex h-14 items-center justify-between gap-3 rounded-2xl px-4 sm:px-5">
            <div className="flex items-center gap-3 min-w-0">
              <button
                type="button"
                className="lg:hidden rounded-lg p-1.5 text-[var(--text-secondary)] hover:bg-[var(--surface-hover)]"
                onClick={() => setSidebarOpen(true)}
                aria-label="Open navigation"
              >
                <Menu className="h-5 w-5" />
              </button>
              <div className="flex items-center gap-2 min-w-0">
                <span className="hidden sm:inline text-xs text-[var(--text-muted)]">TalentIQ</span>
                <span className="hidden sm:inline text-xs text-[var(--text-muted)]">/</span>
                <span className="font-display text-sm sm:text-[15px] font-semibold text-[var(--text-primary)] truncate">
                  {currentTitle}
                </span>
              </div>
            </div>

            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={() => setCommandOpen(true)}
                className="hidden md:flex items-center gap-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-secondary)]/80 px-3 py-1.5 text-xs text-[var(--text-muted)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)] transition-all w-52 cursor-pointer"
              >
                <Search className="h-3.5 w-3.5 text-[var(--accent-cyan)]" />
                <span className="flex-1 text-left">Search anything...</span>
                <kbd className="rounded bg-[var(--surface-card)] px-1.5 py-0.5 text-[10px] font-mono border border-[var(--border-subtle)]">
                  ⌘K
                </kbd>
              </button>

              <span className="hidden xl:inline-flex items-center gap-1.5 rounded-full border border-emerald-500/25 bg-emerald-500/10 px-2.5 py-1 text-[11px] font-medium text-emerald-400">
                <Sparkles className="h-3 w-3" />
                AI Live
              </span>

              {hasRole('admin', 'recruiter') && (
                <button
                  type="button"
                  onClick={() => navigate('/jobs')}
                  className="hidden sm:inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-violet-600 to-cyan-500 px-3 py-1.5 text-xs font-semibold text-white shadow-[0_4px_16px_rgba(139,92,246,0.35)] hover:opacity-95 transition-opacity cursor-pointer"
                >
                  <Plus className="h-3.5 w-3.5" />
                  New Job
                </button>
              )}

              <button
                type="button"
                onClick={() => navigate('/notifications')}
                className="flex h-8.5 w-8.5 items-center justify-center rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-secondary)]/70 text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors cursor-pointer"
                aria-label="Notifications"
              >
                <Bell className="h-4 w-4" />
              </button>

              <button
                type="button"
                onClick={toggleTheme}
                className="flex h-8.5 w-8.5 items-center justify-center rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-secondary)]/70 text-[var(--text-secondary)] hover:text-[var(--accent-cyan)] transition-colors cursor-pointer"
                aria-label="Toggle theme"
              >
                {theme === 'dark' ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
              </button>
            </div>
          </header>
        </div>

        <main className="flex-1 p-4 sm:p-6 lg:px-8 lg:py-6 max-w-[1440px] w-full mx-auto">
          <motion.div
            key={location.pathname}
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.24, ease: [0.22, 1, 0.36, 1] }}
          >
            {children}
          </motion.div>
        </main>
      </div>

      <CommandPalette open={commandOpen} onClose={() => setCommandOpen(false)} />
    </div>
  );
}
