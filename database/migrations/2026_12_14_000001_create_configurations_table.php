<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configurations', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('label')->nullable();
            $table->text('value')->nullable();
            $table->string('message')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configurations');
    }
};
