<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alumni yang login SSO: simpan id akun SI-DARA (sso_id) dan foto dari /api/me.
 * Tahun lulus boleh kosong untuk alumni yang dibuat dari SSO tanpa data kelulusan
 * (dilengkapi lewat impor SIAKAD / edit Data Alumni).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->unsignedBigInteger('sso_id')->nullable()->after('user_id')->comment('id akun SI-DARA');
            $table->index('sso_id');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE alumni MODIFY graduation_year SMALLINT UNSIGNED NULL');

            // alumni SSO lama: tahun lulus tetap, ditandai perlu diperiksa dengan data SIAKAD
            DB::table('alumni')->where('notes', 'like', '%tahun lulus perlu diperiksa%')->update([
                'notes' => 'Dibuat otomatis dari login SSO SI-DARA. Tahun lulus perkiraan, periksa dengan data SIAKAD.',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropIndex(['sso_id']);
            $table->dropColumn('sso_id');
        });
    }
};
