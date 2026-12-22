<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('scoring_configuration_id')->nullable()->constrained('scoring_configurations')->nullOnDelete();
            $table->string('title', 180)->index();
            $table->string('department', 120)->nullable()->index();
            $table->longText('description');
            $table->string('required_education', 180)->nullable();
            $table->decimal('min_experience_years', 4, 1)->default(0);
            $table->decimal('max_experience_years', 4, 1)->nullable();
            $table->string('employment_type', 50)->default('full_time')->index();
            $table->string('location', 180)->nullable();
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->string('salary_currency', 10)->default('USD');
            $table->unsignedInteger('vacancies')->default(1);
            $table->date('application_deadline')->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->json('extracted_requirements')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('job_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->string('skill_name', 120);
            $table->string('normalized_name', 120)->index();
            $table->string('category', 50)->default('technical');
            $table->string('requirement_level', 30)->default('required')->index();
            $table->decimal('weight', 5, 2)->default(1.00);
            $table->timestamps();

            $table->unique(['job_id', 'normalized_name', 'requirement_level'], 'job_skills_unique_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_skills');
        Schema::dropIfExists('jobs');
    }
};
