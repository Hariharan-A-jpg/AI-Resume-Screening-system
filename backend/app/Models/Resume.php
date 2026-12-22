<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resume extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'candidate_id',
        'uploaded_by',
        'file_uuid',
        'original_filename',
        'storage_path',
        'mime_type',
        'file_extension',
        'file_size_bytes',
        'sha256_hash',
        'is_duplicate',
        'duplicate_of_resume_id',
        'processing_status',
        'extracted_text',
        'parsed_data',
        'parsing_limitations',
        'processing_error',
        'virus_scan_status',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_duplicate' => 'boolean',
            'file_size_bytes' => 'integer',
            'parsed_data' => 'array',
            'parsing_limitations' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Resume::class, 'duplicate_of_resume_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
