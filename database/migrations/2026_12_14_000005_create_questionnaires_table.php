<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questionnaires', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title');
            $table->enum('target', ['alumni', 'employer'])->default('alumni');
            $table->string('version', 20)->default('1.0');
            $table->text('description')->nullable();
            $table->text('intro_text')->nullable();
            $table->text('closing_text')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_locked')->default(false)->comment('terkunci jika sudah ada respons');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('questionnaire_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('questionnaire_id');
            $table->string('code', 10);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('questionnaire_id');
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('questionnaire_id');
            $table->unsignedBigInteger('section_id');
            $table->string('code', 20)->comment('kode pertanyaan, mis. B6');
            $table->text('label');
            $table->text('help_text')->nullable();
            $table->string('type', 30)->comment('short_text,long_text,number,email,phone,date,single_choice,multiple_choice,dropdown,scale,matrix,matrix_dual');
            $table->boolean('is_required')->default(false);
            $table->json('options')->nullable()->comment('[{value,label,score,other}]');
            $table->json('settings')->nullable()->comment('rows, columns, scale, min, max, max_select, placeholder, prefill');
            $table->json('logic')->nullable()->comment('{question, operator, values}');
            $table->string('indicator', 40)->nullable()->comment('kunci indikator analitik');
            $table->string('dikti_code', 20)->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['questionnaire_id', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
        Schema::dropIfExists('questionnaire_sections');
        Schema::dropIfExists('questionnaires');
    }
};
