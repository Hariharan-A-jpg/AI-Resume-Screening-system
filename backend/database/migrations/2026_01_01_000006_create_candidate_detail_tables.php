<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->string('skill_name', 120);
            $table->string('normalized_name', 120)->index();
            $table->string('category', 50)->default('technical')->index();
            $table->string('proficiency', 40)->nullable();
            $table->decimal('years_used', 4, 1)->nullable();
            $table->timestamps();

            $table->unique(['candidate_id', 'normalized_name'], 'candidate_skills_unique_idx');
        });

        Schema::create('candidate_education', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->string('degree', 180)->nullable();
            $table->string('specialization', 180)->nullable();
            $table->string('institution', 200)->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable()->index();
            $table->text('details')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_experience', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->string('company', 200)->nullable();
            $table->string('job_title', 180)->nullable();
            $table->string('start_date', 30)->nullable();
            $table->string('end_date', 30)->nullable();
            $table->unsignedInteger('duration_months')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('responsibilities')->nullable();
            $table->text('achievements')->nullable();
            $table->json('technologies')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->json('technologies')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 200);
            $table->string('issuer', 180)->nullable();
            $table->string('issue_date', 30)->nullable();
            $table->string('expiry_date', 30)->nullable();
            $table->string('credential_id', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certifications');
        Schema::dropIfExists('candidate_projects');
        Schema::dropIfExists('candidate_experience');
        Schema::dropIfExists('candidate_education');
        Schema::dropIfExists('candidate_skills');
    }
};
