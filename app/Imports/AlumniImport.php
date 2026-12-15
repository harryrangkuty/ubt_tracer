<?php

namespace App\Imports;

use App\Models\MasterData\Alumni;
use App\Models\MasterData\StudyProgram;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import alumni dari Excel (template: menu Data Alumni > Unduh Template).
 * Kolom: nim, nama, kode_prodi (kode prodi Tracer / kode PDDikti / unit_id SI-DARA; atau kolom unit_id), jenis_kelamin, tempat_lahir, tanggal_lahir, email, no_hp,
 *        kota, provinsi, tahun_masuk, tanggal_lulus, tahun_lulus, ipk, nik, judul_skripsi
 * Baris dengan NIM yang sudah ada akan diperbarui.
 */
class AlumniImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;
    public int $updated = 0;
    public array $errors = [];

    public function collection(Collection $rows)
    {
        // kode prodi bisa berupa kode Tracer, kode PDDikti, atau unit_id SI-DARA
        $prodis = collect();
        $byUnit = collect();
        foreach (StudyProgram::get(['id', 'code', 'dikti_code', 'unit_id']) as $sp) {
            if ($sp->dikti_code) {
                $prodis[strtoupper($sp->dikti_code)] = $sp->id;
            }
            $prodis[strtoupper($sp->code)] = $sp->id;
            if ($sp->unit_id) {
                $byUnit[(string) $sp->unit_id] = $sp->id;
            }
        }

        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $nim = trim((string) ($row['nim'] ?? ''));
            if ($nim === '') {
                continue;
            }
            $kode = strtoupper(trim((string) ($row['kode_prodi'] ?? '')));
            $prodiId = ($row['unit_id'] ?? null) ? ($byUnit[trim((string) $row['unit_id'])] ?? null) : null;
            $prodiId ??= $prodis[$kode] ?? $byUnit[$kode] ?? null;
            if (! $prodiId) {
                $this->errors[] = "Baris {$line}: kode_prodi '" . ($row['kode_prodi'] ?? '') . "'" . (($row['unit_id'] ?? null) ? " / unit_id '{$row['unit_id']}'" : '') . " tidak ditemukan.";

                continue;
            }
            $gradYear = (int) ($row['tahun_lulus'] ?? 0);
            $gradDate = $this->date($row['tanggal_lulus'] ?? null);
            if (! $gradYear && $gradDate) {
                $gradYear = (int) substr($gradDate, 0, 4);
            }
            if (! $gradYear) {
                $this->errors[] = "Baris {$line}: tahun_lulus wajib diisi.";

                continue;
            }

            $alumni = Alumni::withTrashed()->where('nim', $nim)->first() ?? new Alumni(['nim' => $nim]);
            $isNew = ! $alumni->exists;
            if ($alumni->trashed()) {
                $alumni->restore();
            }

            $gender = strtoupper(substr(trim((string) ($row['jenis_kelamin'] ?? '')), 0, 1));

            $alumni->fill(array_filter([
                'study_program_id' => $prodiId,
                'name' => trim((string) ($row['nama'] ?? '')) ?: $alumni->name,
                'gender' => in_array($gender, ['L', 'P']) ? $gender : null,
                'birth_place' => $row['tempat_lahir'] ?? null,
                'birth_date' => $this->date($row['tanggal_lahir'] ?? null),
                'email' => $row['email'] ?? null,
                'phone' => isset($row['no_hp']) ? (string) $row['no_hp'] : null,
                'city' => $row['kota'] ?? null,
                'province' => $row['provinsi'] ?? null,
                'entry_year' => $row['tahun_masuk'] ?? null,
                'graduation_date' => $gradDate,
                'graduation_year' => $gradYear,
                'gpa' => isset($row['ipk']) && $row['ipk'] !== '' ? (float) str_replace(',', '.', (string) $row['ipk']) : null,
                'nik' => isset($row['nik']) ? (string) $row['nik'] : null,
                'thesis_title' => $row['judul_skripsi'] ?? null,
            ], fn ($v) => $v !== null && $v !== ''));

            if (! $alumni->name) {
                $this->errors[] = "Baris {$line}: nama wajib diisi.";

                continue;
            }

            $alumni->save();
            $isNew ? $this->created++ : $this->updated++;
        }
    }

    protected function date($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        try {
            if (is_numeric($v)) {
                return ExcelDate::excelToDateTimeObject($v)->format('Y-m-d');
            }

            return Carbon::parse(str_replace('/', '-', (string) $v))->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
