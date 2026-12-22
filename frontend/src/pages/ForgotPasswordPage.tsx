import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Link } from 'react-router-dom';
import { AuthLayout } from '../layouts/AuthLayout';
import { Input } from '../components/ui/Input';
import { Button } from '../components/ui/Button';
import { authService } from '../services/authService';
import { useToast } from '../contexts/ToastContext';
import { getApiErrorMessage } from '../services/api';

const schema = z.object({
  email: z.string().email('Enter a valid email address.'),
});

type FormValues = z.infer<typeof schema>;

export function ForgotPasswordPage() {
  const { showToast } = useToast();
  const [submittedMessage, setSubmittedMessage] = useState<string | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({ resolver: zodResolver(schema) });

  async function onSubmit(values: FormValues) {
    try {
      const res = await authService.forgotPassword(values.email);
      setSubmittedMessage(res.message);
      showToast('Password reset instructions processed.', 'success');
    } catch (error) {
      showToast(getApiErrorMessage(error, 'Unable to process request.'), 'error');
    }
  }

  return (
    <AuthLayout
      title="Reset your password"
      subtitle="Enter your registered email to receive a secure reset link."
    >
      {submittedMessage ? (
        <div className="space-y-4">
          <p className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            {submittedMessage}
          </p>
          <Link
            to="/login"
            className="block text-center text-sm font-medium text-indigo-600 hover:text-indigo-700"
          >
            Back to sign in
          </Link>
        </div>
      ) : (
        <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
          <Input
            label="Email address"
            type="email"
            placeholder="you@company.com"
            error={errors.email?.message}
            {...register('email')}
          />
          <Button type="submit" size="lg" isLoading={isSubmitting} className="w-full">
            Send reset link
          </Button>
          <Link
            to="/login"
            className="block text-center text-sm font-medium text-slate-600 hover:text-slate-900 pt-1"
          >
            Back to sign in
          </Link>
        </form>
      )}
    </AuthLayout>
  );
}
