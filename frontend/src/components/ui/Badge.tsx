import type { ReactNode } from 'react';

type BadgeTone = 'neutral' | 'indigo' | 'violet' | 'cyan' | 'emerald' | 'amber' | 'rose';

const toneClasses: Record<BadgeTone, string> = {
  neutral: 'bg-slate-500/12 text-[var(--text-secondary)] border-[var(--border-subtle)]',
  indigo: 'bg-violet-500/14 text-violet-300 border-violet-500/25',
  violet: 'bg-violet-500/15 text-violet-300 border-violet-400/30',
  cyan: 'bg-cyan-500/12 text-cyan-300 border-cyan-400/25',
  emerald: 'bg-emerald-500/12 text-emerald-300 border-emerald-400/25',
  amber: 'bg-amber-500/12 text-amber-300 border-amber-400/25',
  rose: 'bg-rose-500/12 text-rose-300 border-rose-400/25',
};

export function Badge({
  tone = 'neutral',
  className = '',
  children,
}: {
  tone?: BadgeTone;
  className?: string;
  children: ReactNode;
}) {
  return (
    <span
      className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11.5px] font-medium tracking-wide ${toneClasses[tone]} ${className}`}
    >
      {children}
    </span>
  );
}
