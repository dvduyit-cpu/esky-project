<?php

use App\Support\PersonalData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['email']);
            $t->string('email_hash', 64)->nullable()->unique();
        });
        foreach (['registrations', 'exam_applications'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropIndex(['phone']);
                $t->string('phone_hash', 64)->nullable()->index();
                if ($table === 'exam_applications') {
                    $t->dropUnique(['code']);
                    $t->string('code_hash', 64)->nullable()->unique();
                }
            });
        }
        foreach (PersonalData::FIELDS as $table => $fields) {
            Schema::table($table, function (Blueprint $t) use ($fields) {
                foreach (array_filter($fields, fn ($field) => $field !== 'verification') as $field) {
                    $t->text($field)->nullable()->change();
                }
            });
        }
        Schema::table('application_documents', fn (Blueprint $t) => $t->boolean('encrypted')->default(false));
        DB::transaction(function () {
            foreach (PersonalData::FIELDS as $table => $fields) {
                DB::table($table)->orderBy('id')->chunkById(100, function ($rows) use ($table, $fields) {
                    foreach ($rows as $row) {
                        $values = [];
                        if ($table === 'users') {
                            $values['email_hash'] = PersonalData::index('email', mb_strtolower(trim($row->email)));
                        }
                        if (in_array($table, ['registrations', 'exam_applications'])) {
                            $values['phone_hash'] = PersonalData::index('phone', preg_replace('/[^0-9]/', '', $row->phone));
                        }
                        if ($table === 'exam_applications') {
                            $values['code_hash'] = PersonalData::index('code', strtoupper(trim($row->code)));
                        }
                        foreach (array_filter($fields, fn ($field) => $field !== 'verification') as $field) {
                            // Identity was encrypted by the original application already.
                            if ($row->$field !== null && ! ($table === 'exam_applications' && $field === 'identity')) {
                                $values[$field] = Crypt::encryptString((string) $row->$field);
                            }
                        }
                        DB::table($table)->where('id', $row->id)->update($values);
                    }
                });
            }
            // Existing session payloads used a different storage format.
            DB::table('sessions')->delete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Encryption migration cannot be rolled back automatically. Restore an encrypted backup with its original APP_KEY.');
    }
};
