<?php

namespace Tests\Feature;

use App\Jobs\ProcessResumeJob;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResumeUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_recruiter_can_upload_valid_pdf_and_duplicate_is_flagged(): void
    {
        $role = Role::where('slug', 'recruiter')->firstOrFail();
        $recruiter = User::create([
            'role_id' => $role->id,
            'name' => 'Recruiter User',
            'email' => 'recruiter@talentiq.test',
            'password' => 'StrongPass!123',
            'is_active' => true,
        ]);

        $pdfBytes = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF";
        $file1 = UploadedFile::fake()->createWithContent('alice_resume.pdf', $pdfBytes);

        $first = $this->actingAs($recruiter, 'sanctum')
            ->post('/api/resumes/upload', ['resume' => $file1]);

        $first->assertCreated()->assertJsonPath('data.is_duplicate', false);
        Queue::assertPushed(ProcessResumeJob::class);

        $file2 = UploadedFile::fake()->createWithContent('alice_copy.pdf', $pdfBytes);
        $second = $this->actingAs($recruiter, 'sanctum')
            ->post('/api/resumes/upload', ['resume' => $file2]);

        $second->assertCreated()->assertJsonPath('data.is_duplicate', true);
    }

    public function test_disguised_non_pdf_file_is_rejected(): void
    {
        $role = Role::where('slug', 'recruiter')->firstOrFail();
        $recruiter = User::create([
            'role_id' => $role->id,
            'name' => 'Recruiter User',
            'email' => 'sec@talentiq.test',
            'password' => 'StrongPass!123',
            'is_active' => true,
        ]);

        $fake = UploadedFile::fake()->createWithContent('malware.pdf', '<?php echo "evil"; ?>');

        $this->actingAs($recruiter, 'sanctum')
            ->post('/api/resumes/upload', ['resume' => $fake])
            ->assertUnprocessable();
    }
}
