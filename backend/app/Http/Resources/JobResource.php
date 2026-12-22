<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'department' => $this->department,
            'description' => $this->description,
            'required_education' => $this->required_education,
            'min_experience_years' => (float) $this->min_experience_years,
            'max_experience_years' => $this->max_experience_years !== null ? (float) $this->max_experience_years : null,
            'employment_type' => $this->employment_type,
            'location' => $this->location,
            'salary_min' => $this->salary_min !== null ? (float) $this->salary_min : null,
            'salary_max' => $this->salary_max !== null ? (float) $this->salary_max : null,
            'salary_currency' => $this->salary_currency,
            'vacancies' => (int) $this->vacancies,
            'application_deadline' => $this->application_deadline?->toDateString(),
            'status' => $this->status,
            'extracted_requirements' => $this->extracted_requirements,
            'published_at' => $this->published_at?->toIso8601String(),
            'applications_count' => $this->whenCounted('applications'),
            'required_skills' => $this->whenLoaded(
                'skills',
                fn () => $this->skills->where('requirement_level', 'required')->pluck('skill_name')->values()
            ),
            'preferred_skills' => $this->whenLoaded(
                'skills',
                fn () => $this->skills->where('requirement_level', 'preferred')->pluck('skill_name')->values()
            ),
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
