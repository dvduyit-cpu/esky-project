<?php

namespace Tests\Feature;

use App\Models\PrivateRecord;
use App\Models\User;
use App\Support\PersonalData;
use App\Support\PrivateFiles;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function application(): PrivateRecord
    {
        $exam = DB::table('exam_sessions')->insertGetId([
            'title' => 'Test exam', 'level' => 'Cơ bản', 'exam_date' => now()->addMonth()->toDateString(),
            'deadline' => now()->addWeek()->toDateString(), 'location' => 'Test', 'published' => true,
        ]);
        $record = PrivateRecord::forTable('exam_applications');
        $record->fill(['exam_session_id' => $exam, 'code' => 'HS-TESTSECRET', 'name' => 'Private Name',
            'phone' => '0912345678', 'email' => 'private@example.test', 'birth_date' => '2000-01-01',
            'birth_place' => 'Private Place', 'identity' => '123456789012', 'address' => 'Private Address']);
        $record->save();

        return $record;
    }

    public function test_registration_is_encrypted_and_searchable_by_keyed_hash(): void
    {
        $this->post('/dang-ky', ['name' => 'Private Name', 'phone' => '0912345678',
            'email' => 'private@example.test', 'message' => 'Private message', 'consent' => 1])->assertRedirect();
        $raw = DB::table('registrations')->first();
        $this->assertNotSame('Private Name', $raw->name);
        $this->assertSame('Private Name', Crypt::decryptString($raw->name));
        $this->assertSame(PersonalData::index('phone', '0912345678'), $raw->phone_hash);
        $this->assertSame('Private message', PrivateRecord::forTable('registrations')->first()->message);
    }

    public function test_application_upload_is_encrypted_and_lookup_still_works(): void
    {
        Storage::fake('local');
        $existing = $this->application();
        $file = UploadedFile::fake()->image('identity.png');
        $contents = file_get_contents($file->getRealPath());
        $this->post('/nop-ho-so', ['name' => 'Applicant', 'phone' => '0987654321',
            'birth_date' => '2001-01-01', 'birth_place' => 'Private Place', 'identity' => '123456789012',
            'exam_session_id' => $existing->exam_session_id, 'consent' => 1, 'document_kind' => 'cccd',
            'identity_front' => $file, 'identity_back' => UploadedFile::fake()->image('back.png'), 'manual_review' => 1])->assertRedirect();
        $doc = PrivateRecord::forTable('application_documents')->first();
        $this->assertTrue((bool) $doc->encrypted);
        $this->assertNotSame($contents, Storage::disk('local')->get($doc->path));
        $this->assertSame($contents, PrivateFiles::read($doc->path));
        $this->assertNotSame('identity.png', DB::table('application_documents')->first()->name);
        $raw = DB::table('exam_applications')->where('id', $existing->id)->first();
        foreach (['code', 'name', 'phone', 'email', 'birth_date', 'birth_place', 'identity', 'address'] as $field) {
            $this->assertNotSame($existing->$field, $raw->$field);
            $this->assertSame($existing->$field, Crypt::decryptString($raw->$field));
        }
        $this->post('/tra-cuu-ho-so', ['phone' => '0912345678', 'code' => 'HS-TESTSECRET'])
            ->assertOk()->assertSee('HS-TESTSECRET')->assertDontSee('123456789012');
        $this->post('/tra-cuu-ho-so', ['phone' => '0999999999', 'code' => 'HS-TESTSECRET'])
            ->assertOk()->assertDontSee('Private Name');
    }

    public function test_encrypted_user_can_log_in_and_unassigned_user_is_blocked(): void
    {
        $user = User::factory()->create(['name' => 'Private Admin', 'email' => 'admin@example.test',
            'password' => 'Strong-Test-Pass123!', 'role' => 'admin']);
        $raw = DB::table('users')->first();
        $this->assertNotSame('admin@example.test', $raw->email);
        $this->assertNotSame('Private Admin', $raw->name);
        $this->post('/login', ['email' => 'ADMIN@example.test', 'password' => 'Strong-Test-Pass123!'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/');
        $user->role = 'none';
        $user->save();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'Strong-Test-Pass123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_private_files_require_correct_staff_role_and_download_original_bytes(): void
    {
        Storage::fake('local');
        $application = $this->application();
        $doc = PrivateRecord::forTable('application_documents');
        $doc->fill(['exam_application_id' => $application->id, 'name' => 'test.pdf',
            'path' => PrivateFiles::store('%PDF-private-bytes'), 'encrypted' => true]);
        $doc->save();
        $this->get('/admin/file/'.$doc->id)->assertRedirect('/login');
        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->get('/admin/file/'.$doc->id)->assertForbidden();
        $academic = User::factory()->create(['role' => 'academic']);
        $response = $this->actingAs($academic)->get('/admin/file/'.$doc->id)->assertOk();
        $this->assertSame('%PDF-private-bytes', $response->streamedContent());
        $this->actingAs($academic)->get('/admin/exam_applications?phone=0912345678')
            ->assertOk()->assertSee('Private Name')->assertDontSee('123456789012');
        $this->get('/admin/export-list')->assertOk()->assertDownload('danh-sach.csv');
        $export = $this->get('/admin/export/'.$application->id)->assertOk()->assertDownload('ho-so-'.$application->id.'.docx');
        $this->assertStringStartsWith('PK', $export->streamedContent());
        $this->assertEmpty(glob(storage_path('app/private/exports/*')));
    }

    public function test_csp_headers_and_private_cache_policy_are_enabled(): void
    {
        $response = $this->get('/login')->assertOk()->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        preg_match("/nonce-([^']+)/", $csp, $matches);
        $response->assertSee('nonce="'.$matches[1].'"', false);
        $this->get('/storage/applications/test.enc')->assertNotFound();
    }

    public function test_failed_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'blocked@example.test', 'password' => 'wrong'])->assertRedirect();
        }
        $this->post('/login', ['email' => 'blocked@example.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_legacy_upload_conversion_removes_plain_file(): void
    {
        Storage::fake('local');
        $application = $this->application();
        Storage::disk('local')->put('applications/legacy.pdf', 'legacy-secret');
        $doc = PrivateRecord::forTable('application_documents');
        $doc->fill(['exam_application_id' => $application->id, 'name' => 'legacy.pdf',
            'path' => 'applications/legacy.pdf', 'encrypted' => false]);
        $doc->save();
        $this->artisan('security:encrypt-files')->assertSuccessful();
        $doc->refresh();
        Storage::disk('local')->assertMissing('applications/legacy.pdf');
        $this->assertSame('legacy-secret', PrivateFiles::read($doc->path));
    }

    public function test_modified_ciphertext_cannot_be_read(): void
    {
        Storage::fake('local');
        $path = PrivateFiles::store('confidential');
        Storage::disk('local')->put($path, 'tampered');
        $this->expectException(DecryptException::class);
        PrivateFiles::read($path);
    }

    public function test_production_rejects_http_and_sends_hsts_over_https(): void
    {
        $this->app->instance('env', 'production');
        $this->get('/login')->assertForbidden();
        $this->get('https://localhost/login')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_internal_notes_are_not_exposed_by_public_lookup(): void
    {
        $application = $this->application();
        $application->note = 'Internal staff-only note';
        $application->save();
        $this->post('/tra-cuu-ho-so', ['phone' => '0912345678', 'code' => 'HS-TESTSECRET'])
            ->assertOk()->assertDontSee('Internal staff-only note');
    }
}
