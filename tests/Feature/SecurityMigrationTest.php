<?php

namespace Tests\Feature;

use App\Models\PrivateRecord;
use App\Models\User;
use App\Support\PersonalData;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityMigrationTest extends TestCase
{
    public function test_existing_plaintext_records_and_existing_identity_ciphertext_are_preserved(): void
    {
        Artisan::call('migrate:fresh', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
            'database/migrations/2026_12_09_000001_create_esky_tables.php',
            'database/migrations/2026_12_09_000002_add_role_to_users.php',
        ]]);
        DB::table('users')->insert(['name' => 'Existing Admin', 'email' => 'existing@example.test',
            'password' => Hash::make('Existing-Password123!'), 'role' => 'admin']);
        $exam = DB::table('exam_sessions')->insertGetId(['title' => 'Existing exam', 'level' => 'Cơ bản',
            'exam_date' => '2030-01-01', 'deadline' => '2029-12-01', 'location' => 'Test']);
        $identityCipher = Crypt::encryptString('123456789012');
        DB::table('exam_applications')->insert(['name' => 'Existing Applicant', 'phone' => '0912345678',
            'code' => 'HS-EXISTING', 'birth_date' => '2000-01-01', 'birth_place' => 'Existing Place',
            'identity' => $identityCipher, 'exam_session_id' => $exam]);
        DB::table('registrations')->insert(['name' => 'Existing Contact', 'phone' => '0987654321', 'message' => 'Existing message']);

        Artisan::call('migrate', ['--force' => true]);

        $application = PrivateRecord::forTable('exam_applications')->first();
        $this->assertSame('Existing Applicant', $application->name);
        $this->assertSame('2000-01-01', $application->birth_date);
        $this->assertSame('123456789012', $application->identity);
        $this->assertSame($identityCipher, DB::table('exam_applications')->first()->identity);
        $this->assertSame(PersonalData::index('phone', '0912345678'), $application->phone_hash);
        $this->assertSame('Existing message', PrivateRecord::forTable('registrations')->first()->message);
        $this->assertSame('Existing Admin', User::first()->name);
        $this->post('/login', ['email' => 'existing@example.test', 'password' => 'Existing-Password123!'])
            ->assertRedirect('/admin');
    }
}
