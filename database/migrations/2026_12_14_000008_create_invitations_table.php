<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tracer_period_id');
            $table->enum('target', ['alumni', 'employer'])->default('alumni');
            $table->unsignedBigInteger('alumni_id')->nullable()->comment('alumni yang diundang / yang dinilai');
            $table->unsignedBigInteger('employer_id')->nullable();
            $table->string('token', 64)->unique();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->enum('status', ['pending', 'sent', 'opened', 'started', 'completed', 'failed'])->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('reminder_count')->default(0);
            $table->timestamp('last_reminded_at')->nullable();
            $table->string('last_channel', 20)->nullable()->comment('email, whatsapp');
            $table->string('error_message')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tracer_period_id', 'target', 'status']);
            $table->index('alumni_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
