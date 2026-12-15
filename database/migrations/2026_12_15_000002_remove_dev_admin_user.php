<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Mode DEV_LOGIN dihapus: akun lokal dev-admin tidak dipakai lagi. */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('users')->where('identifier', 'dev-admin')->whereNull('sso_id')->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }
        DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->whereIn('model_id', $ids)->delete();
        DB::table('model_has_permissions')->where('model_type', 'App\\Models\\User')->whereIn('model_id', $ids)->delete();
        DB::table('users')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
    }
};
