import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell, CheckCheck } from 'lucide-react';
import { api } from '../services/api';
import { useToast } from '../contexts/ToastContext';
import { Card } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { EmptyState } from '../components/ui/EmptyState';

interface NotificationRow {
  id: string;
  data: { title?: string; message?: string };
  read_at: string | null;
  created_at: string;
}

export function NotificationsPage() {
  const { showToast } = useToast();
  const queryClient = useQueryClient();

  const { data } = useQuery<{ unread_count: number; data: NotificationRow[] }>({
    queryKey: ['notifications'],
    queryFn: async () => (await api.get('/notifications')).data,
  });

  const markAllMutation = useMutation({
    mutationFn: () => api.post('/notifications/read-all'),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['notifications'] });
      showToast('All notifications marked as read.', 'info');
    },
  });

  const items = data?.data ?? [];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
            Notifications
          </h1>
          <p className="mt-1 text-sm text-[var(--text-secondary)]">
            Real-time updates on resume processing, screenings, and recruitment stage changes.
          </p>
        </div>
        {items.length > 0 && (
          <Button variant="outline" size="sm" onClick={() => markAllMutation.mutate()}>
            <CheckCheck className="h-4 w-4 text-[var(--accent-cyan)]" />
            Mark all read
          </Button>
        )}
      </div>

      {!items.length ? (
        <EmptyState
          icon={Bell}
          title="You're all caught up"
          description="Screening completion alerts, new applications, and stage updates will appear here."
        />
      ) : (
        <div className="space-y-2.5">
          {items.map((n) => (
            <Card
              key={n.id}
              className={`p-4 flex items-start justify-between gap-3 ${
                n.read_at ? 'opacity-65' : '!border-violet-400/35'
              }`}
            >
              <div className="flex items-start gap-3">
                {!n.read_at && (
                  <span className="mt-1.5 h-2 w-2 rounded-full bg-cyan-400 shrink-0" />
                )}
                <div>
                  <p className="text-sm font-medium text-[var(--text-primary)]">
                    {n.data?.title || 'System Notification'}
                  </p>
                  <p className="text-xs text-[var(--text-secondary)] mt-0.5">
                    {n.data?.message || ''}
                  </p>
                </div>
              </div>
              <span className="text-[11px] text-[var(--text-muted)] whitespace-nowrap">
                {new Date(n.created_at).toLocaleDateString()}
              </span>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}
