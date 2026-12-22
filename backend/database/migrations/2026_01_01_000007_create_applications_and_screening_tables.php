<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 40)->default('applied')->index();
            $table->string('screening_status', 40)->default('pending')->index();
            $table->string('human_review_status', 40)->default('pending')->index();
            $table->decimal('overall_score', 5, 2)->nullable()->index();
            $table->unsignedInteger('rank_position')->nullable()->index();
            $table->boolean('is_shortlisted')->default(false)->index();
            $table->timestamp('interview_scheduled_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['job_id', 'candidate_id'], 'applications_job_candidate_unique');
        });

        Schema::create('screening_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_model_version_id')->nullable()->constrained('ai_model_versions')->nullOnDelete();
            $table->foreignId('scoring_configuration_id')->nullable()->constrained('scoring_configurations')->nullOnDelete();
            $table->decimal('overall_score', 5, 2)->index();
            $table->json('matched_skills')->nullable();
            $table->json('missing_required_skills')->nullable();
            $table->json('additional_relevant_skills')->nullable();
            $table->json('strengths')->nullable();
            $table->json('skill_gaps')->nullable();
            $table->json('limitations')->nullable();
            $table->text('explanation_summary')->nullable();
            $table->boolean('is_latest')->default(true)->index();
            $table->timestamp('screened_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('screening_score_breakdowns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screening_result_id')->constrained()->cascadeOnDelete();
            $table->string('category', 50)->index();
            $table->decimal('raw_score', 5, 2);
            $table->decimal('weight', 5, 2);
            $table->decimal('weighted_score', 5, 2);
            $table->text('explanation')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->unique(['screening_result_id', 'category'], 'score_breakdown_unique_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_score_breakdowns');
        Schema::dropIfExists('screening_results');
        Schema::dropIfExists('applications');
    }
};
