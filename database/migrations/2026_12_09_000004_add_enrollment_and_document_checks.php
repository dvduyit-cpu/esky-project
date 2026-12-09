<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('registration_kind', 20)->default('consultation');
            $table->string('study_schedule', 10)->nullable();
        });
        Schema::table('exam_applications', function (Blueprint $table) {
            $table->string('document_kind', 30)->nullable();
            $table->text('verification')->nullable();
        });
        Schema::table('application_documents', fn (Blueprint $table) => $table->string('document_type', 30)->default('other'));
    }

    public function down(): void
    {
        Schema::table('registrations', fn (Blueprint $table) => $table->dropColumn(['registration_kind', 'study_schedule']));
        Schema::table('exam_applications', fn (Blueprint $table) => $table->dropColumn(['document_kind', 'verification']));
        Schema::table('application_documents', fn (Blueprint $table) => $table->dropColumn('document_type'));
    }
};
