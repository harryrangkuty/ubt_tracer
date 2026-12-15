<?php

namespace App\Console\Commands;

use App\Services\UnitSyncService;
use Illuminate\Console\Command;

class SyncSidaraUnits extends Command
{
    protected $signature = 'sidara:sync-units {--units-only : Hanya simpan tabel units, tanpa membuat fakultas/prodi}';

    protected $description = 'Sinkron unit dari SI-DARA (/api/units) lalu perbarui Fakultas & Program Studi';

    public function handle(UnitSyncService $service): int
    {
        try {
            $units = $service->fetchFromSidara();
        } catch (\Throwable $e) {
            $this->error('Gagal mengambil unit SI-DARA: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$units} unit tersimpan.");

        if (! $this->option('units-only')) {
            $stat = $service->syncAcademic();
            $this->info("Fakultas: {$stat['faculties']}, Program Studi: {$stat['study_programs']}" . ($stat['skipped'] ? ", dilewati: {$stat['skipped']}" : ''));
        }

        return self::SUCCESS;
    }
}
