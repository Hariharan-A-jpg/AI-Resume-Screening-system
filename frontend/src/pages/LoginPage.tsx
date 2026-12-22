import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Link, useNavigate } from 'react-router-dom';
import { Shield, Briefcase, UserCheck } from 'lucide-react';
import { AuthLayout } from '../layouts/AuthLayout';
import { Input } from '../components/ui/Input';
import { Button } from '../components/ui/Button';
import { useAuth } from '../contexts/AuthContext';
import { useToast } from '../contexts/ToastContext';
import { getApiErrorMessage } from '../services/api';

const loginSchema = z.object({
  email: z.string().email('Enter a valid email address.'),
  password: z.string().min(1, 'Password is required.'),
});

type LoginFormValues = z.infer<typeof loginSchema>;

const DEMO_ACCOUNTS = [
  {
    role: 'Admin',
    email: 'admin@talentiq.local',
    password: 'AdminPass!123',
    icon: Shield,
  },
  {
    role: 'HR / Recruiter',
    email: 'recruiter@talentiq.local',
    password: 'RecruiterPass!123',
    icon: Briefcase,
  },
  {
    role: 'Candidate',
    email: 'priya.sharma@talentiq.local',
    password: 'CandidatePass!123',
    icon: UserCheck,
  },
];

export function LoginPage() {
  const { login } = useAuth();
  const { showToast } = useToast();
  const navigate = useNavigate();

  const {
    register,
    handleSubmit,
    setValue,
    formState: { errors, isSubmitting },
  } = useForm<LoginFormValues>({
    resolver: zodResolver(loginSchema),
  });

  async function onSubmit(values: LoginFormValues) {
    try {
      const user = await login(values);
      showToast(`Welcome back, ${user.name}.`, 'success');
      navigate(user.role.slug === 'admin' ? '/admin' : '/dashboard');
    } catch (error) {
      showToast(getApiErrorMessage(error, 'Invalid email or password.'), 'error');
    }
  }

  function fillDemo(email: string, password: string) {
    setValue('email', email, { shouldValidate: true });
    setValue('password', password, { shouldValidate: true });
  }

  return (
    <AuthLayout
      title="Sign in to TalentIQ"
      subtitle="Access your recruitment workspace and AI screening tools."
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Input
          label="Work email"
          type="email"
          placeholder="you@company.com"
          autoComplete="email"
          error={errors.email?.message}
          {...register('email')}
        />
        <Input
          label="Password"
          type="password"
          placeholder="••••••••"
          autoComplete="current-password"
          error={errors.password?.message}
          {...register('password')}
        />

        <div className="flex items-center justify-end">
          <Link
            to="/forgot-password"
            className="text-xs font-medium text-[var(--accent-cyan)] hover:underline"
          >
            Forgot password?
          </Link>
        </div>

        <Button type="submit" size="lg" isLoading={isSubmitting} className="w-full">
          Sign in
        </Button>

        {/* Quick Demo Accounts */}
        <div className="pt-3 border-t border-[var(--border-subtle)] space-y-2">
          <p className="text-[11px] font-semibold uppercase tracking-wider text-[var(--text-muted)]">
            Quick Demo Login (Click to fill)
          </p>
          <div className="grid grid-cols-3 gap-2">
            {DEMO_ACCOUNTS.map(({ role, email, password, icon: Icon }) => (
              <button
                key={role}
                type="button"
                onClick={() => fillDemo(email, password)}
                className="flex flex-col items-center justify-center gap-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-secondary)]/80 hover:border-violet-400/50 hover:bg-[var(--surface-hover)] px-2 py-2 text-[11px] font-medium text-[var(--text-primary)] transition-all cursor-pointer"
              >
                <Icon className="h-3.5 w-3.5 text-[var(--accent-cyan)]" />
                <span>{role}</span>
              </button>
            ))}
          </div>
        </div>

        <p className="text-center text-sm text-[var(--text-secondary)] pt-1">
          New candidate?{' '}
          <Link to="/register" className="font-medium text-[var(--accent-violet-bright)] hover:underline">
            Create an account
          </Link>
        </p>
      </form>
    </AuthLayout>
  );
}
