<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rencana Tindak Lanjut (RTL) hasil tracer study - Pedoman BAB VI 6.4
        Schema::create('action_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tracer_period_id')->nullable();
            $table->unsignedBigInteger('study_program_id')->nullable();
            $table->string('category', 40)->comment('kurikulum, dosen, industri, layanan, lainnya');
            $table->text('issue')->comment('identifikasi masalah');
            $table->text('plan')->comment('rencana perbaikan');
            $table->string('target')->nullable();
            $table->string('indicator')->nullable()->comment('indikator keberhasilan');
            $table->string('pic')->nullable();
            $table->date('due_date')->nullable();
            $table->enum('status', ['planned', 'in_progress', 'done', 'cancelled'])->default('planned');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->text('evidence')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_plans');
    }
};
