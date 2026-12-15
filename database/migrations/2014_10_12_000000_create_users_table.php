<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sso_id')->nullable();
            $table->string('identifier');
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->unsignedBigInteger('type')->default(2);
            $table->string('photo')->nullable();
            $table->string('password')->nullable();
            $table->unsignedBigInteger('active_role_id')->nullable();
            // cakupan data untuk admin fakultas / kaprodi (null = semua)
            $table->unsignedBigInteger('faculty_id')->nullable();
            $table->unsignedBigInteger('study_program_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
