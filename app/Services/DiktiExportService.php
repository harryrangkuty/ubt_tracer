<?php

namespace App\Services;

use App\Models\Tracer\Response;

/**
 * Ekspor data responden ke kolom kuesioner wajib Tracer Study Kemendiktisaintek.
 * Pemetaan dari kode pertanyaan kuesioner UBT (Pedoman 2025) ke kode Dikti.
 * CATATAN: cocokkan kembali dengan template unggah terbaru di laman tracer study Dikti
 * sebelum mengunggah, karena format kolom bisa berubah tiap tahun.
 */
class DiktiExportService
{
    // C1 (status) -> f8: 1 bekerja, 2 belum memungkinkan bekerja, 3 wiraswasta, 4 studi lanjut, 5 mencari kerja
    public const F8 = [
        'bekerja' => 1, 'freelance' => 1, 'tidak' => 2, 'wiraswasta' => 3, 'studi' => 4, 'mencari' => 5,
    ];

    // C3 jenis instansi -> f1101
    public const F1101 = [
        'pemerintah' => 1, 'nirlaba' => 2, 'swasta' => 3, 'asing' => 3, 'wiraswasta' => 4, 'lainnya' => 5,
    ];

    // C8 kesesuaian bidang -> f14 (1 sangat erat ... 5 tidak sama sekali)
    public const F14 = [
        'sangat_sesuai' => 1, 'cukup_sesuai' => 3, 'kurang_sesuai' => 4, 'tidak_sesuai' => 5,
    ];

    // C10 level pendidikan -> f15 (1 setingkat lebih tinggi, 2 sama, 3 lebih rendah, 4 tidak perlu PT)
    public const F15 = [
        'wajib' => 2, 'lebih_baik' => 3, 'tidak_perlu' => 4,
    ];

    // Kompetensi Dikti (f1761..f1774) <- baris E (penguasaan = kolom a, kebutuhan = kolom b)
    public const COMPETENCY = [
        ['E14', 'f1761', 'f1762'], // etika
        ['E1', 'f1763', 'f1764'],  // keahlian bidang ilmu
        ['E4', 'f1765', 'f1766'],  // bahasa inggris
        ['E11', 'f1767', 'f1768'], // teknologi informasi
        ['E5', 'f1769', 'f1770'],  // komunikasi
        ['E8', 'f1771', 'f1772'],  // kerja sama tim
        ['E15', 'f1773', 'f1774'], // pengembangan diri
    ];

    public static function headings(): array
    {
        $h = ['kdptimsmh', 'kdpstmsmh', 'nimhsmsmh', 'nmmhsmsmh', 'telpomsmh', 'emailmsmh', 'tahun_lulus', 'nik', 'npwp',
            'f8', 'f504', 'f502', 'f505', 'f5a1', 'f5a2', 'f1101', 'f5b', 'f5c', 'f5d', 'f18a', 'f18b', 'f18c', 'f14', 'f15'];
        foreach (self::COMPETENCY as $c) {
            $h[] = $c[1];
            $h[] = $c[2];
        }

        return $h;
    }

    public static function rows($query): array
    {
        $ptCode = setting('institution_code');

        return $query->with(['alumni', 'studyProgram', 'answers'])->get()->map(function (Response $r) use ($ptCode) {
            $ans = $r->answers->mapWithKeys(fn ($a) => [$a->question_code => $a->decoded_value])->all();
            $other = $r->answers->mapWithKeys(fn ($a) => [$a->question_code => $a->other_text])->all();
            $al = $r->alumni;
            $f8 = self::F8[$r->employment_status] ?? '';
            $worked = in_array($r->employment_status, ['bekerja', 'freelance', 'wiraswasta']);

            $row = [
                $ptCode,
                $r->studyProgram?->dikti_code,
                $al?->nim,
                $al?->name,
                $al?->phone,
                $al?->email,
                $r->graduation_year,
                $al?->nik,
                $al?->npwp,
                $f8,
                $r->waiting_months !== null ? ($r->waiting_months <= 6 ? 1 : 2) : '',
                $r->waiting_months !== null ? (int) ceil($r->waiting_months) : '',
                $worked ? ($r->income_value ?? '') : '',
                $worked ? ($r->work_province ?? '') : '',
                $worked ? ($ans['C6b'] ?? '') : '',
                $worked ? (self::F1101[$ans['C3'] ?? ''] ?? '') : '',
                $worked ? ($r->company_name ?? '') : '',
                $r->employment_status === 'wiraswasta' ? ($r->job_position ?? '') : '',
                $worked ? self::scale($ans['C3'] ?? null) : '',
                ($ans['B3'] ?? null) === 'ya' ? 1 : '',
                ($ans['B3'] ?? null) === 'ya' ? ($ans['B5'] ?? '') : '',
                ($ans['B3'] ?? null) === 'ya' ? (is_string($ans['B4'] ?? null) ? $ans['B4'] . (! empty($other['B4']) ? ' - ' . $other['B4'] : '') : '') : '',
                $worked ? (self::F14[$r->field_match] ?? '') : '',
                $worked ? (self::F15[$r->level_match] ?? '') : '',
            ];

            $comp = $ans['E'] ?? null;
            foreach (self::COMPETENCY as $c) {
                $row[] = is_array($comp) ? ($comp[$c[0]]['a'] ?? '') : '';
                $row[] = is_array($comp) ? ($comp[$c[0]]['b'] ?? '') : '';
            }

            return $row;
        })->all();
    }

    // f5d tingkat tempat kerja: 1 lokal/wirausaha tidak berbadan hukum, 2 nasional, 3 multinasional
    protected static function scale($companyType): string|int
    {
        return match ($companyType) {
            'asing' => 3,
            'pemerintah', 'swasta' => 2,
            'wiraswasta', 'nirlaba' => 1,
            default => '',
        };
    }
}
