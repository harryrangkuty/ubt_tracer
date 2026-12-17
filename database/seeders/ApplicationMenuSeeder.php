<?php

namespace Database\Seeders;

use App\Models\ApplicationMenu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class ApplicationMenuSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('menu_has_permissions')->truncate();
        ApplicationMenu::truncate();
        Schema::enableForeignKeyConstraints();

        $order = 1;

        $this->menu(['key' => 'dashboard', 'icon' => 'solar:widget-5-linear', 'title' => 'Dashboard', 'url' => 'dashboard', 'permissions' => ['dashboard.view']], $order++);

        $master = $this->header('MASTER DATA', $order++);
        $this->menus($master->id, [
            ['units', 'solar:structure-linear', 'Unit SI-DARA', 'units', 'unit.view'],
            ['faculties', 'solar:buildings-3-linear', 'Fakultas', 'faculties', 'faculty.view'],
            ['study-programs', 'solar:square-academic-cap-2-linear', 'Program Studi', 'study-programs', 'study-program.view'],
            ['alumni', 'solar:users-group-two-rounded-linear', 'Data Alumni', 'alumni', 'alumni.view'],
            ['employers', 'solar:case-round-linear', 'Pengguna Lulusan', 'employers', 'employer.view'],
        ]);

        $tracer = $this->header('TRACER STUDY', $order++);
        $this->menus($tracer->id, [
            ['questionnaires', 'solar:clipboard-list-linear', 'Kuesioner', 'questionnaires', 'questionnaire.view'],
            ['tracer-periods', 'solar:calendar-mark-linear', 'Periode Survei', 'tracer-periods', 'tracer-period.view'],
            ['invitations', 'solar:letter-opened-linear', 'Undangan & Pengingat', 'invitations', 'invitation.view'],
            ['responses', 'solar:checklist-minimalistic-linear', 'Data Respons', 'responses', 'response.view'],
            ['monitoring', 'solar:radar-2-linear', 'Monitoring Response Rate', 'monitoring', 'monitoring.view'],
        ]);

        $analisis = $this->header('ANALISIS & LAPORAN', $order++);
        $this->menus($analisis->id, [
            ['analytics', 'solar:chart-square-linear', 'Analisis Alumni', 'analytics', 'analytics.view'],
            ['employer-analytics', 'solar:star-shine-linear', 'Kepuasan Pengguna', 'employer-analytics', 'employer-analytics.view'],
            ['reports', 'solar:document-medicine-linear', 'Laporan & Ekspor', 'reports', 'report.view'],
            ['action-plans', 'solar:target-linear', 'Rencana Tindak Lanjut', 'action-plans', 'action-plan.view'],
        ]);

        $portal = $this->header('PORTAL ALUMNI', $order++);
        $this->menus($portal->id, [
            ['job-vacancies', 'solar:bag-4-linear', 'Lowongan Kerja', 'job-vacancies', 'job-vacancy.view'],
            ['message-templates', 'solar:chat-square-like-linear', 'Template Pesan', 'message-templates', 'message-template.view'],
        ]);

        $pengaturan = $this->header('PENGATURAN', $order++);
        $this->menus($pengaturan->id, [
            ['users', 'solar:user-id-linear', 'Manajemen User', 'users'],
            ['roles', 'solar:shield-user-linear', 'Manajemen Role', 'roles'],
            ['permissions', 'solar:key-linear', 'Manajemen Permission', 'permissions'],
            ['application-menus', 'solar:hamburger-menu-linear', 'Menu Aplikasi', 'application-menus'],
            ['configurations', 'solar:settings-linear', 'Konfigurasi Sistem', 'configurations'],
        ], 'system.admin');

        \App\Services\MenuPermissionLinker::link();
    }

    private function menus(int $parentId, array $menus, ?string $defaultPermission = null): void
    {
        foreach ($menus as $i => $m) {
            $permissions = $m[4] ?? $defaultPermission;

            $this->menu([
                'key' => $m[0],
                'icon' => $m[1],
                'title' => $m[2],
                'url' => $m[3],
                'permissions' => $permissions ? explode(',', $permissions) : [],
            ], $i + 1, $parentId);
        }
    }

    private function header(string $title, int $order)
    {
        return ApplicationMenu::create([
            'type' => 'header',
            'title' => $title,
            'order' => $order,
            'is_active' => true,
        ]);
    }

    private function menu(array $data, int $order, ?int $parentId = null)
    {
        $menu = ApplicationMenu::create([
            'type' => 'menu',
            'parent_id' => $parentId,
            'key' => $data['key'] ?? null,
            'icon' => $data['icon'] ?? null,
            'title' => $data['title'],
            'url' => $data['url'] ?? null,
            'order' => $order,
            'is_active' => true,
        ]);

        if (! empty($data['permissions'])) {
            $permissionIds = Permission::whereIn('name', $data['permissions'])->pluck('id');
            $menu->permissions()->syncWithoutDetaching($permissionIds);
        }

        return $menu;
    }
}
