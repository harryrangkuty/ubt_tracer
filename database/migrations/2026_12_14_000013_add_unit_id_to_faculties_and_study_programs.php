<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menautkan fakultas & program studi ke unit SI-DARA (units.id).
 * Alumni yang login SSO dipetakan ke prodi lewat unit_id pada /api/me.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_id')->nullable()->after('id')->comment('units.id (SI-DARA)');
            $table->index('unit_id');
        });

        Schema::table('study_programs', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_id')->nullable()->after('id')->comment('units.id (SI-DARA)');
            $table->index('unit_id');
        });
    }

    public function down(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->dropIndex(['unit_id']);
            $table->dropColumn('unit_id');
        });

        Schema::table('study_programs', function (Blueprint $table) {
            $table->dropIndex(['unit_id']);
            $table->dropColumn('unit_id');
        });
    }
};
