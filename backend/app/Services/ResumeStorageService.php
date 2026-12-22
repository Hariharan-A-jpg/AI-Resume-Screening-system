<?php

namespace App\Services;

use App\Models\Resume;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ResumeStorageService
{
    private const ALLOWED_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    /**
     * Validate MIME type, file signature (magic bytes), size, and store privately.
     *
     * @return array{
     *   file_uuid: string,
     *   original_filename: string,
     *   storage_path: string,
     *   mime_type: string,
     *   file_extension: string,
     *   file_size_bytes: int,
     *   sha256_hash: string,
     *   is_duplicate: bool,
     *   duplicate_of_resume_id: ?int
     * }
     */
    public function validateAndStore(UploadedFile $file): array
    {
        $maxBytes = ((int) env('MAX_RESUME_SIZE_MB', 10)) * 1024 * 1024;
        $size = (int) $file->getSize();

        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidArgumentException(
                'File size must be between 1 byte and '.env('MAX_RESUME_SIZE_MB', 10).' MB.'
            );
        }

        $detectedMime = $this->detectMimeType($file->getRealPath());
        if (! isset(self::ALLOWED_MIME_TYPES[$detectedMime])) {
            throw new InvalidArgumentException(
                'Unsupported or invalid file format. Only genuine PDF and DOCX files are accepted.'
            );
        }

        $extension = self::ALLOWED_MIME_TYPES[$detectedMime];
        if (! $this->hasValidSignature($file->getRealPath(), $extension)) {
            throw new InvalidArgumentException(
                'File signature check failed. The uploaded file may be corrupted or disguised.'
            );
        }

        $hash = hash_file('sha256', $file->getRealPath());
        if ($hash === false) {
            throw new InvalidArgumentException('Unable to compute file integrity hash.');
        }

        $existing = Resume::where('sha256_hash', $hash)->first();
        $uuid = (string) Str::uuid();
        $safeFilename = $uuid.'.'.$extension;
        $directory = 'private/resumes/'.now()->format('Y/m');
        $storagePath = $file->storeAs($directory, $safeFilename, 'local');

        if ($storagePath === false) {
            throw new InvalidArgumentException('Failed to persist resume file securely.');
        }

        return [
            'file_uuid' => $uuid,
            'original_filename' => $this->sanitizeFilename($file->getClientOriginalName(), $extension),
            'storage_path' => $storagePath,
            'mime_type' => $detectedMime,
            'file_extension' => $extension,
            'file_size_bytes' => $size,
            'sha256_hash' => $hash,
            'is_duplicate' => $existing !== null,
            'duplicate_of_resume_id' => $existing?->id,
        ];
    }

    public function absolutePath(Resume $resume): string
    {
        return Storage::disk('local')->path($resume->storage_path);
    }

    public function deleteFile(Resume $resume): void
    {
        if (Storage::disk('local')->exists($resume->storage_path)) {
            Storage::disk('local')->delete($resume->storage_path);
        }
    }

    private function detectMimeType(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return (string) ($finfo->file($path) ?: '');
    }

    private function hasValidSignature(string $path, string $extension): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $header = fread($handle, 8);
        fclose($handle);

        if ($header === false) {
            return false;
        }

        return match ($extension) {
            'pdf' => str_starts_with($header, '%PDF-'),
            'docx' => str_starts_with($header, "PK\x03\x04"),
            default => false,
        };
    }

    private function sanitizeFilename(string $filename, string $extension): string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $clean = preg_replace('/[^A-Za-z0-9._ -]/', '', $base) ?: 'resume';
        return Str::limit(trim($clean), 120, '').'.'.$extension;
    }
}
