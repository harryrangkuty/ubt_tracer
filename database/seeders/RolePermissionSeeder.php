<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $crud = fn (string $p) => ["$p.view", "$p.create", "$p.update", "$p.delete"];

        $permissions = array_merge(
            ['system.admin', 'dashboard.view'],
            // MASTER DATA
            ['unit.view', 'unit.sync'],
            $crud('faculty'),
            $crud('study-program'),
            $crud('alumni'), ['alumni.import', 'alumni.export'],
            $crud('employer'),
            // TRACER STUDY
            $crud('questionnaire'),
            $crud('tracer-period'),
            $crud('invitation'), ['invitation.send'],
            $crud('response'), ['response.export'],
            ['monitoring.view'],
            // ANALISIS & LAPORAN
            ['analytics.view', 'employer-analytics.view', 'report.view', 'report.export', 'report.dikti'],
            $crud('action-plan'),
            // PORTAL
            $crud('job-vacancy'),
            $crud('message-template'),
        );

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $all = Permission::where('name', '!=', 'system.admin')->pluck('name')->all();

        $roles = [
            'superadmin' => Permission::pluck('name')->all(),

            // Wakil Rektor / Biro / Unit Layanan Karir & Alumni (pengelola utama)
            'administrator' => $all,
            'tracer_admin' => $all,

            // SPMI: pengawasan mutu - lihat semua data & laporan
            'spmi' => [
                'dashboard.view', 'monitoring.view', 'analytics.view', 'employer-analytics.view', 'report.view',
                'report.export', 'questionnaire.view', 'tracer-period.view', 'response.view', 'action-plan.view',
            ],

            // Pimpinan: ringkasan & laporan
            'pimpinan' => [
                'dashboard.view', 'monitoring.view', 'analytics.view', 'employer-analytics.view', 'report.view', 'report.export',
                'action-plan.view',
            ],

            // Ketua Program Studi (data dibatasi prodi pada akun user)
            'kaprodi' => [
                'dashboard.view', 'alumni.view', 'alumni.update', 'alumni.export', 'employer.view',
                'invitation.view', 'invitation.send', 'response.view', 'response.create', 'response.export',
                'monitoring.view', 'analytics.view', 'employer-analytics.view', 'report.view', 'report.export',
                'action-plan.view', 'action-plan.create', 'action-plan.update', 'action-plan.delete',
            ],

            // Operator pengumpulan data
            'operator' => [
                'dashboard.view', 'alumni.view', 'alumni.create', 'alumni.update', 'alumni.import', 'employer.view',
                'employer.create', 'employer.update', 'invitation.view', 'invitation.create', 'invitation.send',
                'response.view', 'response.create', 'response.update', 'monitoring.view', 'job-vacancy.view',
                'job-vacancy.create', 'job-vacancy.update',
            ],

            // Role bawaan hasil pemetaan tipe user SSO SI-DARA
            'staff' => [],
            'lecturer' => [],
            'student' => [],
            // akun alumni dari SSO: hanya portal alumni
            'alumni' => [],
            'restricted' => [],
        ];

        foreach ($roles as $role => $perms) {
            $r = Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
            $r->syncPermissions($perms);
        }
    }
}
