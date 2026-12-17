<?php

namespace App\Services;

use App\Http\Middleware\Sso;
use App\Models\MasterData\Alumni;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Tarik dan sinkronkan data alumni dari SI-DARA (pola sama dengan "Tarik Semua Akun dari Pusat Data" di SIAKAD).
 * Hanya akun bertipe alumni (type 4, atur lewat SSO_ALUMNI_TYPES) yang diambil; tipe lain diabaikan.
 */
class AlumniSyncService
{
    /** Ambil {SIDARA_URL}/api/users_with_profiles lalu saring hanya alumni (type 4). */
    public function fetchAlumni(string $token): array
    {
        $response = Http::withToken($token)
            ->withoutVerifying()
            ->timeout(180)
            ->get(rtrim(config('services.sidara.url'), '/') . '/api/users_with_profiles', ['with_trashed' => 1]);

        if (! $response->successful()) {
            throw new \RuntimeException('Gagal mengambil data dari SI-DARA (HTTP ' . $response->status() . ').');
        }

        $rows = $response->json('data') ?? [];
        $types = array_map('trim', explode(',', (string) config('setting.sso_alumni_types', '4')));

        return collect($rows)
            ->filter(fn ($u) => is_array($u) && in_array((string) ($u['type'] ?? ''), $types, true))
            ->values()
            ->all();
    }

    /**
     * @param  bool  $create  true = tarik semua (alumni baru ikut dibuat); false = hanya perbarui alumni yang sudah ada
     */
    public function process(array $users, bool $create): array
    {
        @set_time_limit(0);

        // kolom dari migrasi 2026_12_15_000001 harus sudah ada, kalau belum hentikan dengan pesan yang jelas
        if (! Schema::hasColumn('alumni', 'sso_id') || ! Schema::hasColumn('alumni', 'photo')) {
            throw new \RuntimeException('Struktur database belum diperbarui (kolom sso_id/photo di tabel alumni belum ada). Jalankan: php artisan migrate');
        }

        $stat = ['total' => count($users), 'created' => 0, 'updated' => 0, 'skipped_deleted' => 0, 'skipped_no_prodi' => 0, 'skipped_other' => 0, 'errors' => 0];

        foreach ($users as $u) {
            try {
                $payload = json_decode(json_encode($u));
                $nim = trim((string) ($payload->identifier ?? ''));

                if ($nim === '' || empty($payload->id)) {
                    $stat['skipped_other']++;

                    continue;
                }
                if (! empty($payload->deleted_at)) {
                    $stat['skipped_deleted']++;

                    continue;
                }

                $alumni = Alumni::withTrashed()->where('sso_id', $payload->id)->first()
                    ?? Alumni::withTrashed()->where('nim', $nim)->first();

                if ($alumni) {
                    if ($alumni->trashed()) {
                        $alumni->restore();
                    }
                    $alumni->sso_id = $payload->id;
                    if (! empty($payload->name)) {
                        $alumni->name = $payload->name;
                    }
                    if (! empty($payload->photo)) {
                        $alumni->photo = $payload->photo;
                    }
                    Sso::fillMissingFromSso($alumni, $payload);
                    $alumni->saveQuietly();
                    Sso::linkUser($alumni, $payload);
                    $stat['updated']++;

                    continue;
                }

                if (! $create) {
                    $stat['skipped_other']++;

                    continue;
                }

                $alumni = Sso::createAlumniFromSso($payload);
                if (! $alumni) {
                    $stat['skipped_no_prodi']++;

                    continue;
                }
                Sso::linkUser($alumni, $payload);
                $stat['created']++;
            } catch (\Throwable $e) {
                $stat['errors']++;
                logger('Sinkron alumni SI-DARA gagal: ' . $e->getMessage());
            }
        }

        return $stat;
    }

    public static function summary(array $s, bool $create): string
    {
        $parts = [];
        if ($create) {
            $parts[] = "{$s['created']} alumni baru";
        }
        $parts[] = "{$s['updated']} diperbarui";
        if (! $create && $s['skipped_other']) {
            $parts[] = "{$s['skipped_other']} belum ada di data alumni (gunakan Tarik Semua Alumni)";
        }
        if ($s['skipped_no_prodi']) {
            $parts[] = "{$s['skipped_no_prodi']} dilewati karena unit/prodi belum dikenali (jalankan sinkron Unit SI-DARA dulu)";
        }
        if ($s['skipped_deleted']) {
            $parts[] = "{$s['skipped_deleted']} akun terhapus di SI-DARA dilewati";
        }
        if ($s['errors']) {
            $parts[] = "{$s['errors']} gagal (lihat log)";
        }

        return "Dari {$s['total']} akun alumni (type 4) di SI-DARA: " . implode(', ', $parts) . '.';
    }
}
