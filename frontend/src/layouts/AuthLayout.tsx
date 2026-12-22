import type { ReactNode } from 'react';
import { BrainCircuit, CheckCircle2, Moon, Scale, ShieldCheck, Sparkles, Sun } from 'lucide-react';
import { useTheme } from '../contexts/ThemeContext';
import { NeuralAmbientCanvas } from '../components/ui/NeuralAmbientCanvas';
import { AiIntelligenceOrb } from '../components/ui/AiIntelligenceOrb';

export function AuthLayout({
  title,
  subtitle,
  children,
}: {
  title: string;
  subtitle: string;
  children: ReactNode;
}) {
  const { theme, toggleTheme } = useTheme();

  return (
    <div className="relative min-h-screen grid lg:grid-cols-12 bg-[var(--bg-main)] text-[var(--text-primary)]">
      <NeuralAmbientCanvas density={22} />
      <button
        type="button"
        onClick={toggleTheme}
        className="fixed top-5 right-5 z-30 flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--border-subtle)] bg-[var(--surface-card)] text-[var(--text-secondary)] hover:text-[var(--accent-cyan)] transition-colors cursor-pointer"
        aria-label="Toggle theme"
      >
        {theme === 'dark' ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
      </button>

      {/* Left Neural Lux Brand Panel */}
      <div className="hidden lg:flex lg:col-span-6 xl:col-span-5 relative flex-col justify-between overflow-hidden bg-[#080B16] border-r border-slate-800/70 text-white p-12">
        <div className="nl-grid-bg absolute inset-0 pointer-events-none opacity-80" />
        <div className="absolute -top-28 -right-24 h-80 w-80 rounded-full bg-violet-600/20 blur-3xl pointer-events-none" />
        <div className="absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-cyan-500/12 blur-3xl pointer-events-none" />

        <div className="relative flex items-center gap-3">
          <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 to-cyan-500 text-white shadow-[0_8px_24px_rgba(139,92,246,0.4)]">
            <BrainCircuit className="h-5 w-5" />
          </div>
          <div>
            <span className="font-display text-lg font-bold tracking-tight block leading-none">
              TalentIQ
            </span>
            <span className="text-[10.5px] font-medium uppercase tracking-[0.16em] text-cyan-300">
              Neural Lux
            </span>
          </div>
        </div>

        <div className="relative max-w-md space-y-6">
          <div className="flex items-center gap-4">
            <AiIntelligenceOrb size={68} />
            <div className="inline-flex items-center gap-1.5 rounded-full border border-violet-400/25 bg-violet-500/10 px-3 py-1 text-xs font-medium text-violet-200">
              <Sparkles className="h-3.5 w-3.5 text-cyan-300" />
              AI Recruitment Intelligence
            </div>
          </div>
          <h1 className="font-display text-4xl font-semibold tracking-tight leading-[1.12]">
            Precision hiring with{' '}
            <span className="nl-gradient-text">explainable AI</span>.
          </h1>
          <p className="text-slate-400 text-sm leading-relaxed">
            Automate PDF & DOCX resume parsing, run hybrid semantic matching, and empower recruiters with transparent 4-category relevance scoring.
          </p>

          <div className="space-y-2.5 pt-1">
            {[
              { icon: Sparkles, text: 'Hybrid exact, synonym, concept & semantic matching' },
              { icon: Scale, text: 'Bias-aware scoring excluding protected attributes' },
              { icon: ShieldCheck, text: 'Role-based security, private storage & full audit trails' },
            ].map(({ icon: Icon, text }) => (
              <div
                key={text}
                className="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.03] px-3.5 py-2.5 text-sm text-slate-200"
              >
                <Icon className="h-4 w-4 text-cyan-300 shrink-0" />
                <span>{text}</span>
              </div>
            ))}
          </div>
        </div>

        <div className="relative flex items-center justify-between text-xs text-slate-500">
          <span>© {new Date().getFullYear()} TalentIQ</span>
          <span className="inline-flex items-center gap-1.5 text-emerald-400">
            <CheckCircle2 className="h-3.5 w-3.5" />
            Human-in-the-loop
          </span>
        </div>
      </div>

      {/* Right Auth Form */}
      <div className="lg:col-span-6 xl:col-span-7 flex items-center justify-center p-6 sm:p-10">
        <div className="w-full max-w-md space-y-6">
          <div className="flex items-center gap-2.5 lg:hidden">
            <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 to-cyan-500 text-white">
              <BrainCircuit className="h-5 w-5" />
            </div>
            <span className="font-display text-lg font-bold">TalentIQ</span>
          </div>

          <div>
            <h2 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
              {title}
            </h2>
            <p className="mt-1.5 text-sm text-[var(--text-secondary)]">{subtitle}</p>
          </div>

          <div className="nl-surface rounded-2xl p-6 sm:p-8">{children}</div>
        </div>
      </div>
    </div>
  );
}
