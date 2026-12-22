<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResumeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'file_uuid' => $this->file_uuid,
            'candidate_id' => $this->candidate_id,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'file_extension' => $this->file_extension,
            'file_size_bytes' => (int) $this->file_size_bytes,
            'is_duplicate' => (bool) $this->is_duplicate,
            'duplicate_of_resume_id' => $this->duplicate_of_resume_id,
            'processing_status' => $this->processing_status,
            'parsing_limitations' => $this->parsing_limitations ?? [],
            'processing_error' => $this->processing_error,
            'parsed_data' => $this->when($request->routeIs('resumes.show'), $this->parsed_data),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
