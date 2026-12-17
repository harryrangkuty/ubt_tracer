<?php

namespace App\Services;

use App\Models\ApplicationMenu;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menautkan semua permission ke menu yang sesuai.
 * Aturan: permission "faculty.create" ikut menu yang sudah punya "faculty.view"
 * (awalan sebelum titik pertama sama persis).
 */
class MenuPermissionLinker
{
    public static function link(bool $dryRun = false): array
    {
        $all = Permission::query()->pluck('name', 'id');
        $added = [];
        $linked = [];

        $menus = ApplicationMenu::with('permissions')->where('type', 'menu')->get();

        foreach ($menus as $menu) {
            $current = $menu->permissions->pluck('name')->all();
            $bases = collect($current)
                ->map(fn ($n) => explode('.', $n)[0])
                ->filter(fn ($b) => $b !== 'system')
                ->unique();

            if ($bases->isEmpty() && $menu->key && ! $menu->permissions->contains(fn ($p) => $p->name === 'system.admin')) {
                $bases = collect([$menu->key]);
            }

            $ids = $all->filter(fn ($name) => $bases->contains(explode('.', $name)[0]))->keys();
            $new = $ids->diff($menu->permissions->pluck('id'));

            foreach ($menu->permissions as $p) {
                $linked[$p->id] = true;
            }
            foreach ($ids as $id) {
                $linked[$id] = true;
            }

            if ($new->isNotEmpty()) {
                $added[$menu->title] = $new->map(fn ($id) => $all[$id])->values()->all();
                if (! $dryRun) {
                    $menu->permissions()->syncWithoutDetaching($new->all());
                }
            }
        }

        if (! $dryRun) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        $orphans = $all->reject(fn ($n, $id) => isset($linked[$id]))->values()->all();

        return ['added' => $added, 'orphans' => $orphans];
    }
}
