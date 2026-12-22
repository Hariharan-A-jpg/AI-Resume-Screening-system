<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('full_name', 180)->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->string('phone', 40)->nullable()->index();
            $table->string('location', 180)->nullable();
            $table->json('professional_links')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->text('summary')->nullable();
            $table->decimal('total_experience_years', 5, 2)->nullable()->index();
            $table->string('highest_education', 180)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->uuid('file_uuid')->unique();
            $table->string('original_filename');
            $table->string('storage_path');
            $table->string('mime_type', 120);
            $table->string('file_extension', 16);
            $table->unsignedBigInteger('file_size_bytes');
            $table->char('sha256_hash', 64)->index();
            $table->boolean('is_duplicate')->default(false)->index();
            $table->foreignId('duplicate_of_resume_id')->nullable()->constrained('resumes')->nullOnDelete();
            $table->string('processing_status', 40)->default('uploaded')->index();
            $table->longText('extracted_text')->nullable();
            $table->json('parsed_data')->nullable();
            $table->json('parsing_limitations')->nullable();
            $table->text('processing_error')->nullable();
            $table->string('virus_scan_status', 30)->default('skipped');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumes');
        Schema::dropIfExists('candidates');
    }
};
