<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('stage', 30)->comment('exit_survey, pre_tracer, tracer_1, tracer_2, user_survey');
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('questionnaire_id');
            $table->unsignedSmallInteger('graduation_year_from')->nullable();
            $table->unsignedSmallInteger('graduation_year_to')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedTinyInteger('target_response_rate')->default(30);
            $table->unsignedTinyInteger('reminder_interval_days')->default(7);
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'open', 'closed'])->default('draft');
            $table->boolean('allow_public_access')->default(true)->comment('alumni boleh mengisi lewat login NIM tanpa undangan');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracer_periods');
    }
};
