import type { HTMLAttributes, ReactNode } from 'react';

interface CardProps extends HTMLAttributes<HTMLDivElement> {
  children: ReactNode;
  interactive?: boolean;
}

export function Card({ className = '', interactive = false, children, ...props }: CardProps) {
  return (
    <div
      className={`nl-surface rounded-2xl transition-all duration-200 ${
        interactive
          ? 'hover:border-[var(--border-strong)] hover:bg-[var(--surface-elevated)]'
          : ''
      } ${className}`}
      {...props}
    >
      {children}
    </div>
  );
}
