import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ShieldCheck, Users, Activity, AlertCircle, Plus, X } from 'lucide-react';
import { api, getApiErrorMessage } from '../services/api';
import { useToast } from '../contexts/ToastContext';
import { Card } from '../components/ui/Card';
import { Badge } from '../components/ui/Badge';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import type { User } from '../types/auth';

export function AdminDashboardPage() {
  const { showToast } = useToast();
  const queryClient = useQueryClient();
  const [modalOpen, setModalOpen] = useState(false);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [roleSlug, setRoleSlug] = useState<'recruiter' | 'admin'>('recruiter');

  const { data: dash } = useQuery({
    queryKey: ['admin-dashboard'],
    queryFn: async () => (await api.get('/admin/dashboard')).data,
  });

  const { data: usersData } = useQuery<{ data: User[] }>({
    queryKey: ['admin-users'],
    queryFn: async () => (await api.get('/admin/users')).data,
  });

  const createMutation = useMutation({
    mutationFn: () =>
      api.post('/admin/users', { name, email, password, role_slug: roleSlug }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['admin-users'] });
      queryClient.invalidateQueries({ queryKey: ['admin-dashboard'] });
      showToast('Account created successfully.', 'success');
      setModalOpen(false);
      setName('');
      setEmail('');
      setPassword('');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Failed to create user.'), 'error'),
  });

  const toggleMutation = useMutation({
    mutationFn: (user: User) => api.put(`/admin/users/${user.id}`, { is_active: !user.is_active }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['admin-users'] });
      showToast('User status updated.', 'info');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Update failed.'), 'error'),
  });

  const aiOk = dash?.ai_health?.status === 'ok';

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
            Administration Console
          </h1>
          <p className="mt-1 text-sm text-[var(--text-secondary)]">
            Manage HR accounts, monitor AI service health, and inspect audit activity.
          </p>
        </div>
        <div className="flex items-center gap-3">
          <Badge tone={aiOk ? 'emerald' : 'rose'}>
            <Activity className="h-3.5 w-3.5" />
            AI Service: {aiOk ? 'Healthy' : 'Unreachable'}
          </Badge>
          <Button onClick={() => setModalOpen(true)}>
            <Plus className="h-4 w-4" />
            Add User
          </Button>
        </div>
      </div>

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {[
          { label: 'Total Users', value: dash?.kpis?.total_users ?? 0, icon: Users, tone: 'text-violet-400' },
          { label: 'Active Recruiters', value: dash?.kpis?.active_recruiters ?? 0, icon: ShieldCheck, tone: 'text-cyan-400' },
          { label: 'Total Screenings', value: dash?.kpis?.total_screenings ?? 0, icon: Activity, tone: 'text-emerald-400' },
          { label: 'Processing Failures', value: dash?.kpis?.processing_failures ?? 0, icon: AlertCircle, tone: 'text-rose-400' },
        ].map(({ label, value, icon: Icon, tone }) => (
          <Card key={label} interactive className="p-5 flex items-center justify-between">
            <div>
              <p className="text-xs font-medium text-[var(--text-muted)]">{label}</p>
              <p className="mt-1.5 font-display text-2xl font-bold text-[var(--text-primary)] tabular-nums">
                {value}
              </p>
            </div>
            <Icon className={`h-5 w-5 ${tone}`} />
          </Card>
        ))}
      </div>

      <Card className="overflow-hidden">
        <div className="px-5 py-4 border-b border-[var(--border-subtle)]">
          <h2 className="font-display text-sm font-semibold text-[var(--text-primary)]">
            Registered Accounts
          </h2>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="bg-[var(--bg-secondary)] text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wider">
              <tr>
                <th className="px-5 py-3 text-left">Name</th>
                <th className="px-5 py-3 text-left">Email</th>
                <th className="px-5 py-3 text-left">Role</th>
                <th className="px-5 py-3 text-left">Status</th>
                <th className="px-5 py-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--border-subtle)]">
              {usersData?.data.map((u) => (
                <tr key={u.id} className="hover:bg-[var(--surface-hover)]/60 transition-colors">
                  <td className="px-5 py-3.5 font-medium text-[var(--text-primary)]">{u.name}</td>
                  <td className="px-5 py-3.5 text-[var(--text-secondary)]">{u.email}</td>
                  <td className="px-5 py-3.5 capitalize">
                    <Badge tone="violet">{u.role.slug}</Badge>
                  </td>
                  <td className="px-5 py-3.5">
                    <Badge tone={u.is_active ? 'emerald' : 'rose'}>
                      {u.is_active ? 'Active' : 'Inactive'}
                    </Badge>
                  </td>
                  <td className="px-5 py-3.5 text-right">
                    <Button size="sm" variant="outline" onClick={() => toggleMutation.mutate(u)}>
                      {u.is_active ? 'Deactivate' : 'Activate'}
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>

      {modalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
          <div className="nl-surface w-full max-w-md rounded-2xl p-6 shadow-2xl">
            <div className="flex items-center justify-between mb-4">
              <h2 className="font-display text-lg font-semibold text-[var(--text-primary)]">
                Create Account
              </h2>
              <button
                type="button"
                onClick={() => setModalOpen(false)}
                className="rounded-lg p-1.5 text-[var(--text-muted)] hover:bg-[var(--surface-hover)]"
              >
                <X className="h-5 w-5" />
              </button>
            </div>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                createMutation.mutate();
              }}
              className="space-y-4"
            >
              <Input label="Full name" value={name} onChange={(e) => setName(e.target.value)} required />
              <Input label="Email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
              <Input label="Temporary password" type="password" value={password} onChange={(e) => setPassword(e.target.value)} required />
              <div className="space-y-1.5">
                <label className="block text-xs font-medium uppercase tracking-wider text-[var(--text-secondary)]">
                  Role
                </label>
                <select
                  value={roleSlug}
                  onChange={(e) => setRoleSlug(e.target.value as 'recruiter' | 'admin')}
                  className="nl-input block w-full rounded-xl px-3 py-2.5 text-sm"
                >
                  <option value="recruiter">HR / Recruiter</option>
                  <option value="admin">Administrator</option>
                </select>
              </div>
              <div className="flex justify-end gap-2 pt-2">
                <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>Cancel</Button>
                <Button type="submit" isLoading={createMutation.isPending}>Create account</Button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
