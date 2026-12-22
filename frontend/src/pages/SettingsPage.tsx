import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import { api, getApiErrorMessage } from '../services/api';
import { useAuth } from '../contexts/AuthContext';
import { useToast } from '../contexts/ToastContext';
import { Card } from '../components/ui/Card';
import { Input } from '../components/ui/Input';
import { Button } from '../components/ui/Button';
import { Badge } from '../components/ui/Badge';

export function SettingsPage() {
  const { user, refreshUser, hasRole } = useAuth();
  const { showToast } = useToast();
  const canConfigureWeights = hasRole('admin', 'recruiter');

  const [name, setName] = useState(user?.name ?? '');
  const [department, setDepartment] = useState(user?.profile?.department ?? '');
  const [jobTitle, setJobTitle] = useState(user?.profile?.job_title ?? '');

  const [configName, setConfigName] = useState('Custom Balanced Profile');
  const [skillWeight, setSkillWeight] = useState(40);
  const [expWeight, setExpWeight] = useState(25);
  const [eduWeight, setEduWeight] = useState(15);
  const [semWeight, setSemWeight] = useState(20);

  const totalWeight = skillWeight + expWeight + eduWeight + semWeight;

  const profileMutation = useMutation({
    mutationFn: () => api.put('/auth/profile', { name, department, job_title: jobTitle }),
    onSuccess: async () => {
      await refreshUser();
      showToast('Profile settings saved.', 'success');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Unable to save profile.'), 'error'),
  });

  const weightsMutation = useMutation({
    mutationFn: () =>
      api.post('/scoring-configurations', {
        name: configName,
        skill_weight: skillWeight,
        experience_weight: expWeight,
        education_weight: eduWeight,
        semantic_weight: semWeight,
      }),
    onSuccess: () => showToast('Scoring weights configuration saved.', 'success'),
    onError: (err) => showToast(getApiErrorMessage(err, 'Weights must total 100%.'), 'error'),
  });

  return (
    <div className="space-y-6 max-w-3xl">
      <div>
        <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
          Settings
        </h1>
        <p className="mt-1 text-sm text-[var(--text-secondary)]">
          Update your profile details and configure AI screening category weights.
        </p>
      </div>

      <Card className="p-6 space-y-4">
        <h2 className="font-display text-base font-semibold text-[var(--text-primary)]">
          Profile Settings
        </h2>
        <div className="grid sm:grid-cols-2 gap-4">
          <Input label="Full name" value={name} onChange={(e) => setName(e.target.value)} />
          <Input label="Department" value={department} onChange={(e) => setDepartment(e.target.value)} />
          <Input label="Job title" value={jobTitle} onChange={(e) => setJobTitle(e.target.value)} />
        </div>
        <Button onClick={() => profileMutation.mutate()} isLoading={profileMutation.isPending}>
          Save Profile
        </Button>
      </Card>

      {canConfigureWeights && (
        <Card className="p-6 space-y-4">
          <div className="flex items-center justify-between">
            <h2 className="font-display text-base font-semibold text-[var(--text-primary)]">
              AI Scoring Weights
            </h2>
            <Badge tone={Math.abs(totalWeight - 100) < 0.01 ? 'emerald' : 'rose'}>
              Total: {totalWeight}%
            </Badge>
          </div>
          <Input
            label="Configuration Name"
            value={configName}
            onChange={(e) => setConfigName(e.target.value)}
          />
          <div className="grid sm:grid-cols-2 gap-4">
            <Input label="Skills Weight (%)" type="number" min="0" max="100" value={skillWeight} onChange={(e) => setSkillWeight(Number(e.target.value))} />
            <Input label="Experience Weight (%)" type="number" min="0" max="100" value={expWeight} onChange={(e) => setExpWeight(Number(e.target.value))} />
            <Input label="Education Weight (%)" type="number" min="0" max="100" value={eduWeight} onChange={(e) => setEduWeight(Number(e.target.value))} />
            <Input label="Semantic Weight (%)" type="number" min="0" max="100" value={semWeight} onChange={(e) => setSemWeight(Number(e.target.value))} />
          </div>
          <Button
            disabled={Math.abs(totalWeight - 100) > 0.01}
            isLoading={weightsMutation.isPending}
            onClick={() => weightsMutation.mutate()}
          >
            Save Scoring Weights
          </Button>
        </Card>
      )}
    </div>
  );
}
