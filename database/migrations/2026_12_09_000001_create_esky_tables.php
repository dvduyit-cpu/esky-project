<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('courses',function(Blueprint $t){$t->id();$t->string('title');$t->text('description');$t->string('category');$t->string('duration')->nullable();$t->string('fee')->nullable();$t->boolean('published')->default(false);$t->timestamps();});
 Schema::create('posts',function(Blueprint $t){$t->id();$t->string('title');$t->text('body');$t->boolean('published')->default(false);$t->timestamps();});
 Schema::create('exam_sessions',function(Blueprint $t){$t->id();$t->string('title');$t->string('level');$t->date('exam_date');$t->date('deadline');$t->string('location');$t->boolean('published')->default(false);$t->timestamps();});
 Schema::create('registrations',function(Blueprint $t){$t->id();$t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();$t->string('name');$t->string('phone')->index();$t->string('email')->nullable();$t->text('message')->nullable();$t->string('status')->default('Mới đăng ký');$t->text('note')->nullable();$t->timestamps();});
 Schema::create('exam_applications',function(Blueprint $t){$t->id();$t->string('code')->unique();$t->foreignId('exam_session_id')->constrained()->restrictOnDelete();$t->string('name');$t->string('phone')->index();$t->string('email')->nullable();$t->date('birth_date');$t->string('birth_place');$t->text('identity')->nullable();$t->text('address')->nullable();$t->string('status')->default('Mới tiếp nhận');$t->text('note')->nullable();$t->timestamps();});
 Schema::create('application_documents',function(Blueprint $t){$t->id();$t->foreignId('exam_application_id')->constrained()->cascadeOnDelete();$t->string('path');$t->string('name');$t->timestamps();});
 Schema::create('application_histories',function(Blueprint $t){$t->id();$t->foreignId('exam_application_id')->constrained()->cascadeOnDelete();$t->string('status');$t->text('note')->nullable();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->timestamps();});
 }
 public function down():void{foreach(['application_histories','application_documents','exam_applications','registrations','exam_sessions','posts','courses'] as $table) Schema::dropIfExists($table);}
};
