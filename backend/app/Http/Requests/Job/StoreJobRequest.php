<?php

namespace App\Http\Requests\Job;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ($this->user()->isAdmin() || $this->user()->isRecruiter());
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'department' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20'],
            'required_education' => ['nullable', 'string', 'max:180'],
            'min_experience_years' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'max_experience_years' => ['nullable', 'numeric', 'gte:min_experience_years', 'max:60'],
            'employment_type' => ['nullable', 'string', 'in:full_time,part_time,contract,internship,remote'],
            'location' => ['nullable', 'string', 'max:180'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min'],
            'salary_currency' => ['nullable', 'string', 'size:3'],
            'vacancies' => ['nullable', 'integer', 'min:1', 'max:500'],
            'application_deadline' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'in:draft,published,closed,archived'],
            'required_skills' => ['nullable', 'array'],
            'required_skills.*' => ['string', 'max:120'],
            'preferred_skills' => ['nullable', 'array'],
            'preferred_skills.*' => ['string', 'max:120'],
        ];
    }
}
