<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\User;

class JobPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Job $job): bool
    {
        if ($user->isAdmin() || $user->isRecruiter()) {
            return true;
        }

        return $job->status === 'published';
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isRecruiter();
    }

    public function update(User $user, Job $job): bool
    {
        return $user->isAdmin() || ($user->isRecruiter() && $job->created_by === $user->id);
    }

    public function delete(User $user, Job $job): bool
    {
        return $this->update($user, $job);
    }
}
