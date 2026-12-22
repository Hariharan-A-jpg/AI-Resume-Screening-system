<?php

namespace Database\Seeders;

use App\Models\AiModelVersion;
use App\Models\ScoringConfiguration;
use Illuminate\Database\Seeder;

class AiModelAndScoringSeeder extends Seeder
{
    public function run(): void
    {
        AiModelVersion::updateOrCreate(
            ['name' => 'TalentIQ Hybrid Screening Engine', 'version' => '1.0.0'],
            [
                'embedding_model' => env('EMBEDDING_MODEL', 'sentence-transformers/all-MiniLM-L6-v2'),
                'embedding_version' => 'v1',
                'is_active' => true,
                'metadata' => [
                    'matcher' => 'hybrid_exact_synonym_semantic',
                    'protected_attributes_excluded' => true,
                ],
            ]
        );

        ScoringConfiguration::updateOrCreate(
            ['name' => 'Default Balanced Scoring', 'version' => '1.0'],
            [
                'skill_weight' => 40.00,
                'experience_weight' => 25.00,
                'education_weight' => 15.00,
                'semantic_weight' => 20.00,
                'is_default' => true,
                'is_active' => true,
            ]
        );
    }
}
