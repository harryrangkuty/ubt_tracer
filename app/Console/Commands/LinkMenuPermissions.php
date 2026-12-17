<?php

namespace App\Console\Commands;

use App\Services\MenuPermissionLinker;
use Illuminate\Console\Command;

class LinkMenuPermissions extends Command
{
    protected $signature = 'tracer:link-permissions {--dry-run : Hanya tampilkan, tanpa menyimpan}';

    protected $description = 'Tautkan permission yang belum terhubung ke menu aplikasi';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $r = MenuPermissionLinker::link($dry);

        if (! $r['added']) {
            $this->info('Semua permission sudah tertaut ke menu.');
        } else {
            $rows = [];
            foreach ($r['added'] as $menu => $perms) {
                $rows[] = [$menu, count($perms), implode(', ', $perms)];
            }
            $this->table(['Menu', 'Jumlah', 'Permission'], $rows);
            $this->info(($dry ? '[dry-run] Akan ditautkan' : 'Berhasil ditautkan').': '.array_sum(array_map('count', $r['added'])).' permission.');
        }

        if ($r['orphans']) {
            $this->warn('Masih tanpa menu: '.implode(', ', $r['orphans']));
        }

        return self::SUCCESS;
    }
}
