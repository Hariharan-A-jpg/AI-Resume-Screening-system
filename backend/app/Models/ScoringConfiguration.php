<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScoringConfiguration extends Model
{
    protected $fillable = [
        'name',
        'version',
        'skill_weight',
        'experience_weight',
        'education_weight',
        'semantic_weight',
        'is_default',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'skill_weight' => 'float',
            'experience_weight' => 'float',
            'education_weight' => 'float',
            'semantic_weight' => 'float',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function weightsTotal(): float
    {
        return round(
            $this->skill_weight + $this->experience_weight + $this->education_weight + $this->semantic_weight,
            2
        );
    }

    public function hasValidWeights(): bool
    {
        return abs($this->weightsTotal() - 100.0) < 0.01;
    }
}
