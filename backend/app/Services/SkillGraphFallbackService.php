<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Job;
use Illuminate\Support\Str;

/**
 * Builds deterministic SkillGraph nodes, edges, hidden capabilities, role matches,
 * and skill gaps from real MySQL candidate/job data when the Python Neo4j service is offline.
 */
class SkillGraphFallbackService
{
    private const ROLE_TEMPLATES = [
        ['role' => 'Backend Developer', 'industry' => 'Software & SaaS', 'req' => ['Python', 'PHP', 'Laravel', 'FastAPI', 'MySQL', 'PostgreSQL', 'REST API']],
        ['role' => 'Frontend Developer', 'industry' => 'Software & SaaS', 'req' => ['React', 'JavaScript', 'TypeScript', 'HTML', 'CSS', 'Tailwind CSS']],
        ['role' => 'Full Stack Developer', 'industry' => 'Software & SaaS', 'req' => ['React', 'TypeScript', 'JavaScript', 'Node.js', 'PostgreSQL', 'REST API']],
        ['role' => 'Machine Learning Engineer', 'industry' => 'AI & Data Science', 'req' => ['Python', 'Scikit-learn', 'PyTorch', 'spaCy', 'Sentence Transformers']],
        ['role' => 'DevOps Engineer', 'industry' => 'Cloud & Infrastructure', 'req' => ['Docker', 'Kubernetes', 'AWS', 'CI/CD', 'Linux']],
        ['role' => 'Data Analyst', 'industry' => 'Analytics & BI', 'req' => ['SQL', 'Python', 'MySQL', 'PostgreSQL', 'Communication']],
    ];

    public function buildCandidateGraph(Candidate $candidate, string $view = 'complete'): array
    {
        $candidate->loadMissing(['skills', 'projects', 'certifications', 'experience']);

        $nodes = [];
        $edges = [];

        $candId = "Candidate:{$candidate->id}";
        $nodes[] = [
            'id' => $candId,
            'label' => $candidate->full_name ?: "Candidate #{$candidate->id}",
            'category' => 'Candidate',
            'properties' => [
                'mysql_id' => $candidate->id,
                'experience_years' => $candidate->total_experience_years,
            ],
        ];

        $skillNames = $candidate->skills->pluck('skill_name')->filter()->unique()->values()->all();
        if ($view === 'complete' || $view === 'skills' || $view === 'recommendations') {
            foreach ($skillNames as $skill) {
                $norm = Str::lower($skill);
                $skillId = "Skill:{$norm}";
                $nodes[] = [
                    'id' => $skillId,
                    'label' => $skill,
                    'category' => 'Skill',
                    'properties' => ['normalized_name' => $norm],
                ];
                $edges[] = [
                    'id' => "{$candId}-HAS_SKILL->{$skillId}",
                    'source' => $candId,
                    'target' => $skillId,
                    'relationship' => 'HAS_SKILL',
                    'verification_status' => 'verified',
                    'confidence' => 0.98,
                    'evidence_source' => 'mysql_candidate_skills',
                    'extraction_method' => 'canonical_dictionary',
                    'explanation' => 'Explicitly stored candidate skill.',
                ];
            }
        }

        $capabilities = [];
        $capTriggers = [
            'Frontend Development' => ['React', 'Next.js', 'TypeScript', 'Tailwind CSS', 'HTML', 'CSS'],
            'Backend Development' => ['FastAPI', 'Laravel', 'PHP', 'Node.js', 'Spring Boot', 'Python'],
            'Database Engineering' => ['MySQL', 'PostgreSQL', 'Redis', 'MongoDB', 'SQL'],
            'Cloud & DevOps Automation' => ['Docker', 'Kubernetes', 'AWS', 'Terraform', 'CI/CD'],
            'NLP & Machine Learning' => ['spaCy', 'Sentence Transformers', 'Hugging Face', 'PyTorch', 'Scikit-learn', 'FAISS'],
        ];

        foreach ($candidate->projects as $project) {
            $projId = "Project:{$candidate->id}:{$project->id}";
            $techs = $project->technologies ?? [];

            if ($view === 'complete' || $view === 'projects') {
                $nodes[] = [
                    'id' => $projId,
                    'label' => $project->title,
                    'category' => 'Project',
                    'properties' => ['project_id' => $project->id],
                ];
                $edges[] = [
                    'id' => "{$candId}-BUILT_PROJECT->{$projId}",
                    'source' => $candId,
                    'target' => $projId,
                    'relationship' => 'BUILT_PROJECT',
                    'verification_status' => 'verified',
                    'confidence' => 0.95,
                    'evidence_source' => 'mysql_candidate_projects',
                    'extraction_method' => 'section_parser',
                    'explanation' => $project->description,
                ];

                foreach ($techs as $tech) {
                    $norm = Str::lower($tech);
                    $techId = "Skill:{$norm}";
                    if (! collect($nodes)->contains('id', $techId)) {
                        $nodes[] = [
                            'id' => $techId,
                            'label' => $tech,
                            'category' => 'Technology',
                            'properties' => ['normalized_name' => $norm],
                        ];
                    }
                    $edges[] = [
                        'id' => "{$projId}-USED_TECHNOLOGY->{$techId}",
                        'source' => $projId,
                        'target' => $techId,
                        'relationship' => 'USED_TECHNOLOGY',
                        'verification_status' => 'verified',
                        'confidence' => 0.94,
                        'evidence_source' => "Project: {$project->title}",
                        'extraction_method' => 'project_tech_extraction',
                        'explanation' => null,
                    ];
                }
            }

            foreach ($capTriggers as $capName => $triggers) {
                if (collect($capabilities)->contains('capability', $capName)) {
                    continue;
                }
                $hits = array_values(array_intersect($triggers, $techs));
                if (! empty($hits)) {
                    $conf = round(min(0.92, 0.68 + 0.08 * count($hits)), 2);
                    $capabilities[] = [
                        'capability' => $capName,
                        'supporting_project' => $project->title,
                        'technologies_involved' => $hits,
                        'explanation' => 'Inferred from project technologies: ' . implode(', ', $hits) . '.',
                        'confidence' => $conf,
                        'verification_status' => 'inferred',
                    ];

                    if ($view === 'complete' || $view === 'projects') {
                        $compId = 'Competency:' . Str::lower($capName);
                        $nodes[] = [
                            'id' => $compId,
                            'label' => $capName,
                            'category' => 'Competency',
                            'properties' => ['normalized_name' => Str::lower($capName)],
                        ];
                        $edges[] = [
                            'id' => "{$candId}-DEMONSTRATES_COMPETENCY->{$compId}",
                            'source' => $candId,
                            'target' => $compId,
                            'relationship' => 'DEMONSTRATES_COMPETENCY',
                            'verification_status' => 'inferred',
                            'confidence' => $conf,
                            'evidence_source' => "Project: {$project->title}",
                            'extraction_method' => 'hidden_capability_inference',
                            'explanation' => 'Inferred from project stack.',
                        ];
                    }
                }
            }
        }

        // Role recommendations
        $candLower = array_map('strtolower', $skillNames);
        $recommendations = [];
        foreach (self::ROLE_TEMPLATES as $tpl) {
            $matched = array_values(array_filter($tpl['req'], fn ($r) => in_array(strtolower($r), $candLower, true)));
            $missing = array_values(array_diff($tpl['req'], $matched));
            if (empty($matched)) {
                continue;
            }
            $score = round(min(96.0, (count($matched) / count($tpl['req'])) * 86.0 + ($candidate->total_experience_years >= 3 ? 8 : 2)), 1);
            $recommendations[] = [
                'role' => $tpl['role'],
                'industry' => $tpl['industry'],
                'compatibility_score' => $score,
                'matching_skills' => $matched,
                'missing_skills' => $missing,
                'supporting_projects' => $candidate->projects->pluck('title')->values()->all(),
                'related_capabilities' => array_column($capabilities, 'capability'),
                'explanation' => 'Matched ' . count($matched) . '/' . count($tpl['req']) . ' core skills.',
            ];

            if ($view === 'complete' || $view === 'recommendations') {
                $roleId = 'JobRole:' . Str::lower($tpl['role']);
                $nodes[] = [
                    'id' => $roleId,
                    'label' => $tpl['role'],
                    'category' => 'JobRole',
                    'properties' => ['normalized_name' => Str::lower($tpl['role'])],
                ];
                $edges[] = [
                    'id' => "{$candId}-SUITABLE_FOR->{$roleId}",
                    'source' => $candId,
                    'target' => $roleId,
                    'relationship' => 'SUITABLE_FOR',
                    'verification_status' => 'inferred',
                    'confidence' => round($score / 100.0, 2),
                    'evidence_source' => 'skillgraph_recommender',
                    'extraction_method' => 'compatibility_scoring',
                    'explanation' => 'Matched ' . count($matched) . '/' . count($tpl['req']) . ' core skills.',
                ];
            }
        }
        usort($recommendations, fn ($a, $b) => $b['compatibility_score'] <=> $a['compatibility_score']);

        $verifiedCount = count(array_filter($edges, fn ($e) => $e['verification_status'] === 'verified'));
        $inferredCount = count(array_filter($edges, fn ($e) => $e['verification_status'] === 'inferred'));

        return [
            'candidate_id' => $candidate->id,
            'view_mode' => $view,
            'nodes' => $nodes,
            'edges' => $edges,
            'summary' => [
                'total_nodes' => count($nodes),
                'total_relationships' => count($edges),
                'verified_relationships' => $verifiedCount,
                'inferred_relationships' => $inferredCount,
            ],
            'hidden_capabilities' => $capabilities,
            'recommendations' => $recommendations,
        ];
    }

    public function buildSkillGaps(Job $job, Candidate $candidate): array
    {
        $job->loadMissing('skills');
        $candidate->loadMissing(['skills', 'projects']);

        $candSkills = $candidate->skills->pluck('skill_name')
            ->merge($candidate->projects->flatMap(fn ($p) => $p->technologies ?? []))
            ->unique()
            ->values()
            ->all();
        $candLower = array_map('strtolower', $candSkills);

        $reqSkills = $job->skills->where('requirement_level', 'required')->pluck('skill_name')->values()->all();
        $prefSkills = $job->skills->where('requirement_level', 'preferred')->pluck('skill_name')->values()->all();

        $matching = [];
        $missing = [];
        foreach ($reqSkills as $rs) {
            if (in_array(strtolower($rs), $candLower, true)) {
                $matching[] = $rs;
            } else {
                $missing[] = $rs;
            }
        }

        $prefGaps = array_values(array_filter($prefSkills, fn ($ps) => ! in_array(strtolower($ps), $candLower, true)));
        $coverage = count($reqSkills) ? round((count($matching) / count($reqSkills)) * 100.0, 1) : 100.0;

        $learning = array_map(fn ($m) => [
            'skill' => $m,
            'priority' => 'required',
            'reason' => "Required for {$job->title} and not found in candidate resume or project tech.",
            'suggestion' => "Complete a hands-on project demonstrating {$m} and document outcomes.",
        ], $missing);

        return [
            'job_id' => $job->id,
            'job_title' => $job->title,
            'candidate_id' => $candidate->id,
            'matching_skills' => $matching,
            'missing_skills' => $missing,
            'preferred_gaps' => $prefGaps,
            'related_capabilities' => [],
            'learning_recommendations' => $learning,
            'coverage_percent' => $coverage,
        ];
    }
}
