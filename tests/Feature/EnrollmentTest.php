<?php

namespace Tests\Feature;

use App\Models\PrivateRecord;
use App\Support\BasicComputingCourse;
use App\Support\DocumentCheck;
use Database\Seeders\EskySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function fields(): array
    {
        $exam = DB::table('exam_sessions')->insertGetId(['title' => 'Test exam', 'level' => 'Cơ bản',
            'exam_date' => now()->addMonth()->toDateString(), 'deadline' => now()->addWeek()->toDateString(), 'location' => 'Test', 'published' => true]);

        return ['name' => 'NGUYEN VAN A', 'phone' => '0912345678', 'birth_date' => '2000-01-01', 'birth_place' => 'Test',
            'identity' => '000000000001', 'exam_session_id' => $exam, 'document_kind' => 'cccd', 'consent' => 1,
            'identity_front' => UploadedFile::fake()->image('front.jpg', 640, 400),
            'identity_back' => UploadedFile::fake()->image('back.jpg', 640, 400)];
    }

    public function test_basic_course_has_article_schedules_and_separate_registration_actions(): void
    {
        $this->seed(EskySeeder::class);
        $course = DB::table('courses')->where('title', BasicComputingCourse::TITLE)->first();
        $this->get('/khoa-hoc/'.$course->id)->assertOk()->assertSee('Thứ 2 · 4 · 6')->assertSee('Thứ 3 · 5 · 7')
            ->assertSee('/dang-ky?course='.$course->id, false)->assertSee('/nop-ho-so', false);
        $this->post('/dang-ky', ['name' => 'Test', 'phone' => '0912345678', 'course_id' => $course->id, 'registration_kind' => 'enrollment', 'consent' => 1])
            ->assertSessionHasErrors('study_schedule');
        $this->post('/dang-ky', ['name' => 'Test', 'phone' => '0912345678', 'course_id' => $course->id,
            'registration_kind' => 'enrollment', 'study_schedule' => '357', 'consent' => 1])->assertSessionHasNoErrors();
        $record = PrivateRecord::forTable('registrations')->first();
        $this->assertSame('enrollment', $record->registration_kind);
        $this->assertSame('357', $record->study_schedule);
    }

    public function test_application_form_is_visible_without_publishing_fake_exam(): void
    {
        $this->get('/nop-ho-so')->assertOk()->assertSee('identity_front', false)->assertSee('birth_certificate', false)
            ->assertSee('Chưa có kỳ thi mở đăng ký')->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $this->assertDatabaseCount('exam_sessions', 0);
        $this->get('/login')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $this->assertStringNotContainsString("'unsafe-eval'", $this->get('/nop-ho-so')->headers->get('Content-Security-Policy'));
        $this->get('/camera-worker')->assertOk()->assertHeader('Content-Type', 'application/javascript');
    }

    public function test_document_check_is_conservative_and_does_not_claim_authenticity(): void
    {
        $checker = new DocumentCheck;
        $entered = ['name' => 'Nguyễn Văn A', 'identity' => '000000000001', 'birth_date' => '2000-01-01'];
        $this->assertSame('matched', $checker->compare("HO VA TEN: NGUYEN VAN A\n000000000001\n01/01/2000", 95, $entered)['status']);
        $this->assertSame('mismatch', $checker->compare("NGUYEN VAN A\n000000000002\n01/01/2000", 95, $entered)['status']);
        $this->assertSame('unreadable', $checker->compare("NGUYEN VAN A\n000000000001\n01/01/2000", 20, $entered)['status']);
        $this->assertSame('unreadable', $checker->compare("TRAN VAN AN\n000000000001\n01/01/2000", 95, $entered)['status']);
    }

    public function test_receipt_is_bound_to_image_and_entered_values(): void
    {
        Storage::fake('local');
        $fields = $this->fields();
        $this->mock(DocumentCheck::class, function ($mock) {
            $mock->shouldReceive('read')->once()->andReturn(['status' => 'matched', 'checks' => ['name' => 'matched', 'identity' => 'matched', 'birth_date' => 'matched']]);
        });
        $receipt = $this->postJson('/nop-ho-so/doi-chieu', array_intersect_key($fields, array_flip(['name', 'birth_date', 'identity', 'identity_front', 'consent'])))
            ->assertOk()->json('token');
        $this->post('/nop-ho-so', $fields + ['verification_token' => $receipt])->assertSessionHasNoErrors();
        $record = PrivateRecord::forTable('exam_applications')->first();
        $this->assertSame('matched', json_decode($record->verification, true)['status']);
        $this->assertNotSame($record->verification, DB::table('exam_applications')->first()->verification);
        $this->assertDatabaseCount('application_documents', 2);
    }

    public function test_forged_token_does_not_bypass_server_check(): void
    {
        Storage::fake('local');
        $fields = $this->fields();
        $this->mock(DocumentCheck::class, function ($mock) {
            $mock->shouldReceive('read')->once()->andReturn(['status' => 'mismatch', 'checks' => []]);
        });
        $this->post('/nop-ho-so', $fields + ['verification_token' => 'forged-client-token'])->assertSessionHasErrors('manual_review');
        $this->assertDatabaseCount('exam_applications', 0);
    }

    public function test_changing_name_or_photo_invalidates_a_valid_ocr_receipt(): void
    {
        Storage::fake('local');
        $fields = $this->fields();
        $this->mock(DocumentCheck::class, function ($mock) {
            $mock->shouldReceive('read')->times(3)->andReturn(
                ['status' => 'matched', 'checks' => []], ['status' => 'mismatch', 'checks' => []], ['status' => 'unreadable', 'checks' => []]);
        });
        $receipt = $this->postJson('/nop-ho-so/doi-chieu', array_intersect_key($fields, array_flip(['name', 'birth_date', 'identity', 'identity_front', 'consent'])))
            ->assertOk()->json('token');
        $changed = $fields;
        $changed['name'] = 'SOMEONE ELSE';
        $this->post('/nop-ho-so', $changed + ['verification_token' => $receipt])->assertSessionHasErrors('manual_review');
        $changed = $fields;
        $changed['identity_front'] = UploadedFile::fake()->image('different.jpg', 641, 400);
        $this->post('/nop-ho-so', $changed + ['verification_token' => $receipt])->assertSessionHasErrors('manual_review');
        $this->assertDatabaseCount('exam_applications', 0);
    }

    public function test_birth_certificate_has_explicit_manual_review_and_encrypted_storage(): void
    {
        Storage::fake('local');
        $fields = $this->fields();
        unset($fields['identity'],$fields['identity_front'],$fields['identity_back']);
        $fields['document_kind'] = 'birth_certificate';
        $fields['birth_certificate'] = UploadedFile::fake()->create('birth.pdf', 20, 'application/pdf');
        $this->post('/nop-ho-so', $fields)->assertSessionHasNoErrors();
        $record = PrivateRecord::forTable('exam_applications')->first();
        $this->assertSame('manual', json_decode($record->verification, true)['status']);
        $this->assertSame('birth_certificate', DB::table('application_documents')->first()->document_type);
    }

    public function test_missing_sides_and_missing_consent_are_rejected(): void
    {
        $fields = $this->fields();
        unset($fields['identity_back'],$fields['consent']);
        $this->post('/nop-ho-so',$fields)->assertSessionHasErrors(['identity_back', 'consent']);
        $this->assertDatabaseCount('exam_applications',0);
    }
}
