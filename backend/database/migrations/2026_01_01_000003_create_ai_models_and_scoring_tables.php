<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_versions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('version', 40);
            $table->string('embedding_model', 180);
            $table->string('embedding_version', 40)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['name', 'version']);
        });

        Schema::create('scoring_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('version', 40)->default('1.0');
            $table->decimal('skill_weight', 5, 2)->default(40.00);
            $table->decimal('experience_weight', 5, 2)->default(25.00);
            $table->decimal('education_weight', 5, 2)->default(15.00);
            $table->decimal('semantic_weight', 5, 2)->default(20.00);
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scoring_configurations');
        Schema::dropIfExists('ai_model_versions');
    }
};
