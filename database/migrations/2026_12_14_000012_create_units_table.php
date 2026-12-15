<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unit organisasi dari SI-DARA (sama seperti SIAKAD).
 * id mengikuti id unit di SI-DARA, diisi lewat UnitSeeder / php artisan sidara:sync-units.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('parent')->nullable();
            $table->string('code')->nullable();
            $table->string('name');
            $table->string('type')->nullable();
            $table->string('nim_label')->nullable();
            $table->string('level')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_satker')->default(false);
            $table->boolean('is_fakultas')->default(false);
            $table->boolean('is_prodi')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('parent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
