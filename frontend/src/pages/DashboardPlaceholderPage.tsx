import { Briefcase, Sparkles } from 'lucide-react';
import { Card } from '../components/ui/Card';
import { Badge } from '../components/ui/Badge';
import { EmptyState } from '../components/ui/EmptyState';
import { useAuth } from '../contexts/AuthContext';

export function DashboardPlaceholderPage({
  title,
  description,
  phaseNote,
}: {
  title: string;
  description: string;
  phaseNote?: string;
}) {
  const { user } = useAuth();

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">{title}</h1>
          <p className="mt-1 text-sm text-slate-600">{description}</p>
        </div>
        {phaseNote && (
          <Badge tone="indigo">
            <Sparkles className="h-3 w-3" />
            {phaseNote}
          </Badge>
        )}
      </div>

      <Card className="p-6">
        <EmptyState
          icon={Briefcase}
          title={`${title} workspace ready`}
          description={`Signed in as ${user?.name ?? 'User'} (${user?.role.slug ?? 'member'}). This module connects directly to live MySQL and FastAPI endpoints as subsequent phases are wired.`}
        />
      </Card>
    </div>
  );
}
