<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_programs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('faculty_id');
            $table->string('code', 20)->unique();
            $table->string('dikti_code', 20)->nullable()->comment('kode prodi PDDikti (kdpstmsmh)');
            $table->string('name');
            $table->string('level', 10)->default('S1')->comment('D3, D4, S1, S2, S3, Profesi');
            $table->unsignedTinyInteger('normal_semesters')->default(8);
            $table->string('accreditation', 30)->nullable();
            $table->string('head_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('faculty_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_programs');
    }
};
