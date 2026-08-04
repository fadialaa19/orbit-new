<?php

namespace Tests\Feature\Api\Mobile;

use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsMobileUser;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase, ActsAsMobileUser;

    public function test_can_upload_a_document(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->withMobileAuth($user)->postJson('/api/v1/documents', [
            'label' => 'جواز السفر',
            'category' => 'passport',
            'file' => UploadedFile::fake()->create('passport.pdf', 200, 'application/pdf'),
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('student_documents', [
            'user_id' => $user->id,
            'category' => 'passport',
        ]);
    }

    public function test_rejects_disallowed_file_type(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->withMobileAuth($user)->postJson('/api/v1/documents', [
            'label' => 'ملف تنفيذي',
            'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_rejects_file_over_5mb(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->withMobileAuth($user)->postJson('/api/v1/documents', [
            'label' => 'كبير جداً',
            'file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_uploading_same_category_replaces_existing_document(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->withMobileAuth($user)->postJson('/api/v1/documents', [
            'label' => 'الأولى',
            'category' => 'cv',
            'file' => UploadedFile::fake()->create('cv1.pdf', 100, 'application/pdf'),
        ]);

        $this->withMobileAuth($user)->postJson('/api/v1/documents', [
            'label' => 'الثانية',
            'category' => 'cv',
            'file' => UploadedFile::fake()->create('cv2.pdf', 100, 'application/pdf'),
        ]);

        $this->assertEquals(1, StudentDocument::where('user_id', $user->id)->where('category', 'cv')->count());
        $this->assertDatabaseHas('student_documents', ['user_id' => $user->id, 'category' => 'cv', 'label' => 'الثانية']);
    }

    public function test_cannot_delete_another_users_document(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $document = StudentDocument::create([
            'user_id' => $owner->id,
            'category' => 'cv',
            'label' => 'ملف',
            'file_path' => 'documents/fake.pdf',
        ]);

        $response = $this->withMobileAuth($intruder)->deleteJson("/api/v1/documents/{$document->id}");

        $response->assertStatus(403);
    }
}
