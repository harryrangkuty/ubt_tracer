<?php

namespace App\Models\Tracer;

use App\Models\Model;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use SoftDeletes, HasAuditColumns;

    public const TYPES = [
        'short_text' => 'Isian Singkat',
        'long_text' => 'Paragraf',
        'number' => 'Angka',
        'email' => 'Email',
        'phone' => 'Telepon / WhatsApp',
        'date' => 'Tanggal',
        'single_choice' => 'Pilihan Tunggal (Radio)',
        'multiple_choice' => 'Pilihan Ganda (Checkbox)',
        'dropdown' => 'Dropdown',
        'scale' => 'Skala Likert',
        'matrix' => 'Matriks Skala',
        'matrix_dual' => 'Matriks Ganda (Penguasaan vs Kebutuhan)',
    ];

    public const CHOICE_TYPES = ['single_choice', 'multiple_choice', 'dropdown'];

    public const INDICATORS = [
        'employment_status' => 'Status Pekerjaan',
        'waiting_time' => 'Masa Tunggu Kerja',
        'field_match' => 'Kesesuaian Bidang Kerja',
        'level_match' => 'Kesesuaian Level Pendidikan',
        'income' => 'Pendapatan',
        'company_type' => 'Jenis Instansi',
        'sector' => 'Sektor Usaha',
        'company_name' => 'Nama Instansi',
        'job_position' => 'Jabatan',
        'work_location' => 'Lokasi Kerja',
        'further_study' => 'Studi Lanjut',
        'satisfaction' => 'Kepuasan Pendidikan',
        'competency' => 'Gap Kompetensi',
        'improvement' => 'Aspek Perlu Ditingkatkan',
        'recommend' => 'Rekomendasi Kampus',
        'job_search_method' => 'Cara Mendapat Kerja',
        'job_reason' => 'Alasan Memilih Pekerjaan',
        'employer_rating' => 'Penilaian Pengguna Lulusan',
        'employer_nomination' => 'Kontak Atasan (Pengguna Lulusan)',
    ];

    protected $fillable = [
        'questionnaire_id', 'section_id', 'code', 'label', 'help_text', 'type', 'is_required',
        'options', 'settings', 'logic', 'indicator', 'dikti_code', 'order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'options' => 'array',
        'settings' => 'array',
        'logic' => 'array',
    ];

    public function questionnaire()
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function section()
    {
        return $this->belongsTo(QuestionnaireSection::class, 'section_id');
    }

    public function optionLabel($value): ?string
    {
        foreach ($this->options ?? [] as $opt) {
            if ((string) ($opt['value'] ?? '') === (string) $value) {
                return $opt['label'] ?? (string) $value;
            }
        }

        return $value === null ? null : (string) $value;
    }

    public function optionScore($value): ?float
    {
        foreach ($this->options ?? [] as $opt) {
            if ((string) ($opt['value'] ?? '') === (string) $value) {
                return isset($opt['score']) && $opt['score'] !== '' && $opt['score'] !== null ? (float) $opt['score'] : null;
            }
        }

        return null;
    }
}
