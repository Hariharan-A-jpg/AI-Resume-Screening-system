<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_active' => (bool) $this->is_active,
            'email_verified' => $this->email_verified_at !== null,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'role' => $this->whenLoaded('role', fn () => [
                'slug' => $this->role->slug,
                'name' => $this->role->name,
                'permissions' => $this->role->relationLoaded('permissions')
                    ? $this->role->permissions->pluck('slug')->values()
                    : [],
            ]),
            'profile' => $this->whenLoaded('profile', fn () => [
                'phone' => $this->profile->phone,
                'department' => $this->profile->department,
                'job_title' => $this->profile->job_title,
                'location' => $this->profile->location,
                'bio' => $this->profile->bio,
                'timezone' => $this->profile->timezone,
                'notification_preferences' => $this->profile->notification_preferences ?? [],
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
