<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_program_id');
            $table->unsignedBigInteger('user_id')->nullable()->comment('akun SSO SI-DARA (jika ada)');
            $table->string('nim', 30)->unique();
            $table->string('nik', 20)->nullable();
            $table->string('npwp', 30)->nullable();
            $table->string('name');
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('nationality', 60)->default('Indonesia');
            $table->unsignedSmallInteger('entry_year')->nullable();
            $table->date('graduation_date')->nullable();
            $table->unsignedSmallInteger('graduation_year');
            $table->string('graduation_period')->nullable()->comment('periode wisuda');
            $table->decimal('gpa', 4, 2)->nullable();
            $table->unsignedTinyInteger('study_semesters')->nullable();
            $table->string('thesis_title', 500)->nullable();
            $table->string('linkedin')->nullable();
            $table->string('photo')->nullable();
            $table->string('access_code', 64)->unique()->comment('kode akses portal alumni');
            // ringkasan status terakhir (diisi otomatis dari respons tracer)
            $table->string('employment_status', 30)->nullable();
            $table->string('current_company')->nullable();
            $table->string('current_position')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_responded_at')->nullable();
            $table->boolean('is_contactable')->default(true);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['study_program_id', 'graduation_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni');
    }
};
