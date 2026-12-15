<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tracer_period_id');
            $table->unsignedBigInteger('questionnaire_id');
            $table->enum('target', ['alumni', 'employer'])->default('alumni');
            $table->unsignedBigInteger('alumni_id')->nullable();
            $table->unsignedBigInteger('employer_id')->nullable();
            $table->unsignedBigInteger('invitation_id')->nullable();
            $table->unsignedBigInteger('study_program_id')->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->enum('status', ['draft', 'submitted'])->default('draft');
            $table->enum('source', ['online', 'manual', 'import'])->default('online');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->boolean('is_valid')->default(false)->comment('mengisi > 50% pertanyaan');
            $table->string('current_section', 30)->nullable();
            // indikator utama (denormalisasi untuk analitik cepat & ekspor Dikti)
            $table->string('employment_status', 30)->nullable();
            $table->decimal('waiting_months', 5, 1)->nullable();
            $table->string('waiting_range', 40)->nullable();
            $table->string('field_match', 30)->nullable();
            $table->string('level_match', 30)->nullable();
            $table->string('income_range', 40)->nullable();
            $table->unsignedBigInteger('income_value')->nullable();
            $table->string('company_type', 40)->nullable();
            $table->string('sector', 60)->nullable();
            $table->string('company_name')->nullable();
            $table->string('job_position')->nullable();
            $table->string('work_province')->nullable();
            $table->string('further_study', 10)->nullable();
            $table->decimal('satisfaction_score', 4, 2)->nullable();
            $table->decimal('employer_score', 4, 2)->nullable();
            $table->string('recommend', 40)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedBigInteger('entered_by')->nullable()->comment('petugas entri manual');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tracer_period_id', 'status']);
            $table->index(['study_program_id', 'graduation_year']);
            $table->index('alumni_id');
        });

        Schema::create('response_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('response_id');
            $table->unsignedBigInteger('question_id');
            $table->string('question_code', 20);
            $table->text('value')->nullable()->comment('json untuk pilihan ganda / matriks');
            $table->string('other_text')->nullable();
            $table->timestamps();

            $table->unique(['response_id', 'question_id']);
            $table->index('question_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_answers');
        Schema::dropIfExists('responses');
    }
};
