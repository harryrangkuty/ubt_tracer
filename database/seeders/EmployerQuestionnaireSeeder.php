<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Survei Kepuasan Pengguna Lulusan (7 aspek kompetensi standar Kemendiktisaintek / BAN-PT).
 */
class EmployerQuestionnaireSeeder extends Seeder
{
    use BuildsQuestionnaire;

    public function run(): void
    {
        $this->startQuestionnaire([
            'code' => 'TS-PENGGUNA-2025',
            'title' => 'Survei Kepuasan Pengguna Lulusan Universitas Bunda Thamrin',
            'target' => 'employer',
            'version' => '2025',
            'description' => 'Penilaian kinerja lulusan UBT oleh atasan / pengguna lulusan.',
            'intro_text' => "Yth. Bapak/Ibu Pimpinan, kami memohon kesediaan Anda menilai kinerja lulusan Universitas Bunda Thamrin yang bekerja di instansi Anda.\nPengisian membutuhkan sekitar 5 menit. Penilaian bersifat rahasia.",
            'closing_text' => 'Terima kasih atas penilaian Bapak/Ibu. Masukan ini menjadi dasar perbaikan kurikulum dan layanan kami.',
            'is_active' => true,
        ]);

        $this->section('A', 'Identitas Instansi & Penilai', null, 'solar:buildings-2-bold-duotone');
        $this->q('P1', 'short_text', 'Nama instansi / perusahaan', ['is_required' => true, 'indicator' => 'company_name', 'settings' => ['prefill' => 'company_name']]);
        $this->q('P2', 'single_choice', 'Jenis instansi', ['is_required' => true, 'indicator' => 'company_type',
            'options' => $this->opts([
                ['pemerintah', 'Instansi pemerintah / BUMN'], ['swasta', 'Perusahaan swasta nasional'],
                ['asing', 'Perusahaan asing / multinasional'], ['nirlaba', 'Organisasi nirlaba / LSM'],
                ['wiraswasta', 'Usaha mandiri'], ['lainnya', 'Lainnya', null, true],
            ])]);
        $this->q('P3', 'dropdown', 'Bidang usaha / sektor', ['is_required' => true, 'indicator' => 'sector',
            'options' => $this->opts([
                ['pendidikan', 'Pendidikan'], ['kesehatan', 'Kesehatan'], ['keuangan', 'Keuangan & Perbankan'],
                ['ti', 'Teknologi Informasi'], ['manufaktur', 'Manufaktur'], ['perdagangan', 'Perdagangan'],
                ['konstruksi', 'Konstruksi'], ['transportasi', 'Transportasi & Logistik'], ['media', 'Media & Komunikasi'],
                ['pariwisata', 'Pariwisata & Perhotelan'], ['hukum', 'Hukum'], ['lainnya', 'Lainnya', null, true],
            ])]);
        $this->q('P4', 'short_text', 'Nama penilai', ['is_required' => true, 'settings' => ['prefill' => 'contact_name']]);
        $this->q('P5', 'short_text', 'Jabatan penilai', ['is_required' => true, 'settings' => ['prefill' => 'contact_position']]);
        $this->q('P6', 'email', 'Email penilai', ['settings' => ['prefill' => 'email']]);
        $this->q('P7', 'dropdown', 'Lokasi instansi - Provinsi', ['indicator' => 'work_location', 'options' => $this->provinceOptions(true)]);

        $this->section('B', 'Identitas Lulusan yang Dinilai', null, 'solar:user-check-rounded-bold-duotone');
        $this->q('P8', 'short_text', 'Nama lulusan UBT yang dinilai', ['is_required' => true, 'settings' => ['prefill' => 'alumni_name']]);
        $this->q('P9', 'short_text', 'Program studi lulusan', ['settings' => ['prefill' => 'alumni_prodi']]);
        $this->q('P10', 'single_choice', 'Lama lulusan bekerja di instansi Anda', ['is_required' => true,
            'options' => $this->opts([['lt1', '< 1 tahun'], ['1-2', '1 - 2 tahun'], ['2-3', '2 - 3 tahun'], ['gt3', '> 3 tahun']])]);
        $this->q('P11', 'short_text', 'Posisi / jabatan lulusan', ['indicator' => 'job_position']);

        $this->section('C', 'Penilaian Kinerja Lulusan', 'Berikan penilaian sesuai kinerja lulusan di tempat kerja.', 'solar:star-bold-duotone');
        $this->q('K', 'matrix', 'Bagaimana kinerja lulusan pada aspek berikut?', ['is_required' => true, 'indicator' => 'employer_rating',
            'settings' => [
                'scale' => ['min' => 1, 'max' => 4, 'labels' => ['Kurang', 'Cukup', 'Baik', 'Sangat Baik']],
                'rows' => [
                    ['key' => 'K1', 'label' => 'Etika (integritas, kejujuran, tanggung jawab)'],
                    ['key' => 'K2', 'label' => 'Keahlian pada bidang ilmu (kompetensi utama)'],
                    ['key' => 'K3', 'label' => 'Kemampuan berbahasa asing'],
                    ['key' => 'K4', 'label' => 'Penggunaan teknologi informasi'],
                    ['key' => 'K5', 'label' => 'Kemampuan berkomunikasi'],
                    ['key' => 'K6', 'label' => 'Kerja sama tim'],
                    ['key' => 'K7', 'label' => 'Pengembangan diri'],
                ],
            ]]);

        $this->section('D', 'Harapan & Saran', null, 'solar:chat-round-like-bold-duotone');
        $this->q('P12', 'single_choice', 'Secara umum, seberapa sesuai kompetensi lulusan UBT dengan kebutuhan instansi Anda?', ['is_required' => true,
            'options' => $this->opts([['sangat_sesuai', 'Sangat sesuai', 4], ['sesuai', 'Sesuai', 3], ['kurang_sesuai', 'Kurang sesuai', 2], ['tidak_sesuai', 'Tidak sesuai', 1]])]);
        $this->q('P13', 'single_choice', 'Apakah instansi Anda bersedia menerima lulusan UBT kembali?', ['is_required' => true, 'indicator' => 'recommend',
            'options' => $this->opts([['ya', 'Ya, bersedia'], ['mungkin', 'Mungkin'], ['tidak', 'Tidak']])]);
        $this->q('P14', 'multiple_choice', 'Kompetensi yang perlu ditingkatkan oleh lulusan UBT (pilih maksimal 3)', ['indicator' => 'improvement', 'settings' => ['max_select' => 3],
            'options' => $this->opts([
                ['etika', 'Etika'], ['keahlian', 'Keahlian bidang ilmu'], ['bahasa', 'Bahasa asing'], ['ti', 'Teknologi informasi'],
                ['komunikasi', 'Komunikasi'], ['tim', 'Kerja sama tim'], ['pengembangan', 'Pengembangan diri'],
            ])]);
        $this->q('P15', 'long_text', 'Saran dan masukan untuk Universitas Bunda Thamrin', ['settings' => ['rows' => 4]]);
    }
}
