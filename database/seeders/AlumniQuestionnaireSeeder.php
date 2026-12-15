<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Kuesioner Tracer Study Alumni sesuai Pedoman Tracer Study UBT 2025 (BAB IV, bagian A-F)
 * + bagian G (kontak atasan) untuk menghubungkan ke Survei Pengguna Lulusan.
 */
class AlumniQuestionnaireSeeder extends Seeder
{
    use BuildsQuestionnaire;

    public function run(): void
    {
        $employed = ['bekerja', 'wiraswasta', 'freelance'];

        $this->startQuestionnaire([
            'code' => 'TS-ALUMNI-2025',
            'title' => 'Kuesioner Tracer Study Universitas Bunda Thamrin',
            'target' => 'alumni',
            'version' => '2025',
            'description' => 'Survei Lulusan (Alumni) berbasis Panduan Kemendiktisaintek - Pedoman Tracer Study UBT 2025.',
            'intro_text' => "Terima kasih telah meluangkan waktu. Kuesioner ini terdiri dari 6 bagian dan membutuhkan sekitar 10-15 menit.\nSeluruh data dijamin kerahasiaannya dan hanya dipublikasikan dalam bentuk agregat.",
            'closing_text' => 'Terima kasih atas partisipasi Anda! Jawaban Anda sangat berarti bagi pengembangan mutu pendidikan di Universitas Bunda Thamrin.',
            'is_active' => true,
        ]);

        // ================= BAGIAN A =================
        $this->section('A', 'Data Pribadi', 'Pastikan data Anda sesuai ijazah dan dapat dihubungi.', 'solar:user-id-bold-duotone');
        $this->q('A1', 'short_text', 'Nama lengkap (sesuai ijazah)', ['is_required' => true, 'settings' => ['prefill' => 'name']]);
        $this->q('A2', 'single_choice', 'Jenis Kelamin', ['is_required' => true, 'settings' => ['prefill' => 'gender', 'inline' => true],
            'options' => $this->opts([['L', 'Laki-laki'], ['P', 'Perempuan']])]);
        $this->q('A3', 'date', 'Tanggal Lahir', ['is_required' => true, 'settings' => ['prefill' => 'birth_date']]);
        $this->q('A4', 'phone', 'Nomor Telepon / WhatsApp yang dapat dihubungi', ['is_required' => true, 'settings' => ['prefill' => 'phone', 'placeholder' => '08xxxxxxxxxx']]);
        $this->q('A5', 'email', 'Alamat E-mail aktif', ['is_required' => true, 'settings' => ['prefill' => 'email', 'placeholder' => 'nama@email.com']]);
        $this->q('A6a', 'dropdown', 'Domisili saat ini - Provinsi', ['is_required' => true, 'settings' => ['prefill' => 'province'], 'options' => $this->provinceOptions(true)]);
        $this->q('A6b', 'short_text', 'Domisili saat ini - Kota / Kabupaten', ['is_required' => true, 'settings' => ['prefill' => 'city', 'placeholder' => 'Contoh: Kota Medan']]);
        $this->q('A7', 'single_choice', 'Apakah Anda Warga Negara Indonesia?', ['is_required' => true, 'settings' => ['inline' => true],
            'options' => $this->opts([['ya', 'Ya'], ['tidak', 'Tidak, sebutkan', null, true]])]);

        // ================= BAGIAN B =================
        $this->section('B', 'Riwayat Pendidikan & Pekerjaan Pertama', 'Informasi masa studi dan transisi menuju dunia kerja.', 'solar:diploma-verified-bold-duotone');
        $this->q('B1', 'number', 'IPK Akhir (skala 4.00)', ['is_required' => true, 'dikti_code' => null,
            'settings' => ['min' => 0, 'max' => 4, 'step' => 0.01, 'placeholder' => 'Contoh: 3.45']]);
        $this->q('B2', 'single_choice', 'Berapa lama masa studi Anda di Universitas Bunda Thamrin?', ['is_required' => true,
            'options' => $this->opts([['kurang', 'Kurang dari waktu normal'], ['tepat', 'Tepat waktu'], ['lebih', 'Lebih dari waktu normal']])]);
        $this->q('B3', 'single_choice', 'Setelah lulus, apakah Anda melanjutkan pendidikan ke jenjang yang lebih tinggi?', ['is_required' => true,
            'indicator' => 'further_study', 'dikti_code' => 'f18a', 'settings' => ['inline' => true],
            'options' => $this->opts([['ya', 'Ya'], ['tidak', 'Tidak']])]);
        $this->q('B4', 'single_choice', 'Jenjang pendidikan yang sedang / telah ditempuh', ['is_required' => true, 'dikti_code' => 'f18c',
            'logic' => $this->when('B3', ['ya']),
            'options' => $this->opts([['S2', 'S2 / Magister'], ['S3', 'S3 / Doktor'], ['Profesi', 'Profesi'], ['Lainnya', 'Lainnya', null, true]])]);
        $this->q('B5', 'short_text', 'Nama perguruan tinggi tempat melanjutkan studi', ['is_required' => true, 'dikti_code' => 'f18b',
            'logic' => $this->when('B3', ['ya'])]);
        $this->q('B6', 'single_choice', 'Berapa lama waktu yang dibutuhkan untuk mendapatkan pekerjaan PERTAMA setelah lulus?', [
            'is_required' => true, 'indicator' => 'waiting_time', 'dikti_code' => 'f502',
            'help_text' => 'Indikator Masa Tunggu Kerja.',
            'options' => $this->opts([
                ['sebelum', 'Sebelum lulus / saat wisuda', 0],
                ['lt1', '< 1 bulan setelah lulus', 0.5],
                ['1-3', '1 - 3 bulan setelah lulus', 2],
                ['4-6', '4 - 6 bulan setelah lulus', 5],
                ['7-12', '7 - 12 bulan setelah lulus', 9.5],
                ['gt12', '> 12 bulan setelah lulus', 15],
                ['belum', 'Belum / tidak bekerja'],
            ])]);
        $this->q('B7', 'single_choice', 'Apa alasan utama dalam mencari pekerjaan pertama Anda?', ['is_required' => true, 'indicator' => 'job_reason',
            'logic' => $this->when('B6', ['belum'], 'not_in'),
            'options' => $this->opts([
                ['gaji', 'Gaji / penghasilan yang ditawarkan'], ['bidang', 'Kesesuaian dengan bidang studi'],
                ['lokasi', 'Lokasi / jarak dari tempat tinggal'], ['reputasi', 'Reputasi / nama baik perusahaan'],
                ['karir', 'Peluang pengembangan karir'], ['lainnya', 'Lainnya', null, true],
            ])]);
        $this->q('B8', 'single_choice', 'Melalui apa Anda mendapatkan pekerjaan pertama?', ['is_required' => true, 'indicator' => 'job_search_method', 'dikti_code' => 'f4',
            'logic' => $this->when('B6', ['belum'], 'not_in'),
            'options' => $this->opts([
                ['iklan', 'Iklan lowongan kerja (online/cetak)'], ['relasi', 'Informasi dari teman/keluarga'],
                ['jobfair', 'Job fair / bursa kerja kampus'], ['magang', 'Magang yang berlanjut menjadi pekerjaan tetap'],
                ['langsung', 'Melamar langsung ke perusahaan'], ['wirausaha', 'Wirausaha (mendirikan usaha sendiri)'],
                ['lainnya', 'Lainnya', null, true],
            ])]);

        // ================= BAGIAN C =================
        $this->section('C', 'Situasi Kerja Saat Ini', 'Mengacu pada kondisi pekerjaan Anda SAAT INI (pada saat mengisi kuesioner).', 'solar:case-minimalistic-bold-duotone');
        $this->q('C1', 'single_choice', 'Apa status pekerjaan Anda saat ini?', ['is_required' => true, 'indicator' => 'employment_status', 'dikti_code' => 'f8',
            'options' => $this->opts([
                ['bekerja', 'Bekerja (pegawai/karyawan)'], ['wiraswasta', 'Wiraswasta / berwirausaha'],
                ['freelance', 'Freelancer / bekerja paruh waktu'], ['mencari', 'Sedang mencari pekerjaan'],
                ['studi', 'Melanjutkan studi (tidak bekerja)'], ['tidak', 'Tidak bekerja dan tidak mencari pekerjaan'],
            ])]);
        $this->q('C2', 'short_text', 'Nama instansi / perusahaan tempat bekerja', ['is_required' => true, 'indicator' => 'company_name', 'dikti_code' => 'f5b',
            'logic' => $this->when('C1', $employed)]);
        $this->q('C3', 'single_choice', 'Jenis instansi / perusahaan tempat bekerja', ['is_required' => true, 'indicator' => 'company_type', 'dikti_code' => 'f1101',
            'logic' => $this->when('C1', $employed),
            'options' => $this->opts([
                ['pemerintah', 'Instansi pemerintah / BUMN'], ['swasta', 'Perusahaan swasta nasional'],
                ['asing', 'Perusahaan asing / multinasional'], ['nirlaba', 'Organisasi nirlaba / LSM'],
                ['wiraswasta', 'Usaha mandiri / wirausaha'], ['lainnya', 'Lainnya', null, true],
            ])]);
        $this->q('C4', 'dropdown', 'Bidang usaha / sektor instansi tempat bekerja', ['is_required' => true, 'indicator' => 'sector',
            'logic' => $this->when('C1', $employed),
            'options' => $this->opts([
                ['pendidikan', 'Pendidikan'], ['kesehatan', 'Kesehatan'], ['keuangan', 'Keuangan & Perbankan'],
                ['ti', 'Teknologi Informasi'], ['manufaktur', 'Manufaktur'], ['perdagangan', 'Perdagangan'],
                ['konstruksi', 'Konstruksi'], ['transportasi', 'Transportasi & Logistik'], ['media', 'Media & Komunikasi'],
                ['pariwisata', 'Pariwisata & Perhotelan'], ['hukum', 'Hukum'], ['lainnya', 'Lainnya', null, true],
            ])]);
        $this->q('C5', 'short_text', 'Jabatan / posisi Anda saat ini', ['is_required' => true, 'indicator' => 'job_position', 'dikti_code' => 'f5c',
            'logic' => $this->when('C1', $employed)]);
        $this->q('C6a', 'dropdown', 'Lokasi tempat bekerja - Provinsi', ['is_required' => true, 'indicator' => 'work_location', 'dikti_code' => 'f5a1',
            'logic' => $this->when('C1', $employed), 'options' => $this->provinceOptions(true)]);
        $this->q('C6b', 'short_text', 'Lokasi tempat bekerja - Kota / Kabupaten (atau negara bila di luar negeri)', ['is_required' => true, 'dikti_code' => 'f5a2',
            'logic' => $this->when('C1', $employed)]);
        $this->q('C7', 'single_choice', 'Berapa pendapatan bersih Anda per bulan (dalam Rupiah)?', ['is_required' => true, 'indicator' => 'income', 'dikti_code' => 'f505',
            'logic' => $this->when('C1', $employed),
            'options' => $this->opts([
                ['lt2', '< Rp 2.000.000', 1500000], ['2-4', 'Rp 2.000.001 - 4.000.000', 3000000],
                ['4-7', 'Rp 4.000.001 - 7.000.000', 5500000], ['7-10', 'Rp 7.000.001 - 10.000.000', 8500000],
                ['10-15', 'Rp 10.000.001 - 15.000.000', 12500000], ['gt15', '> Rp 15.000.000', 17500000],
            ])]);
        $this->q('C8', 'single_choice', 'Apakah pekerjaan Anda saat ini sesuai dengan bidang studi Anda?', ['is_required' => true, 'indicator' => 'field_match', 'dikti_code' => 'f14',
            'logic' => $this->when('C1', $employed),
            'options' => $this->opts([
                ['sangat_sesuai', 'Sangat sesuai'], ['cukup_sesuai', 'Cukup sesuai'],
                ['kurang_sesuai', 'Kurang sesuai'], ['tidak_sesuai', 'Tidak sesuai sama sekali'],
            ])]);
        $this->q('C9', 'single_choice', 'Jika kurang / tidak sesuai, apa alasan utamanya?', ['is_required' => true,
            'logic' => $this->when('C8', ['kurang_sesuai', 'tidak_sesuai']),
            'options' => $this->opts([
                ['tidak_tersedia', 'Pekerjaan yang tersedia tidak sesuai bidang studi'],
                ['gaji_rendah', 'Gaji pekerjaan sesuai bidang studi lebih rendah'],
                ['tertarik_lain', 'Lebih tertarik pada pekerjaan di luar bidang studi'],
                ['mudah', 'Pekerjaan saat ini lebih mudah diperoleh'], ['lainnya', 'Lainnya', null, true],
            ])]);
        $this->q('C10', 'single_choice', 'Apakah dalam pekerjaan ini Anda memerlukan pendidikan tinggi?', ['is_required' => true, 'indicator' => 'level_match', 'dikti_code' => 'f15',
            'logic' => $this->when('C1', $employed),
            'options' => $this->opts([
                ['wajib', 'Ya, wajib memiliki gelar sarjana'],
                ['lebih_baik', 'Lebih baik memiliki gelar sarjana, tetapi tidak wajib'],
                ['tidak_perlu', 'Tidak diperlukan'],
            ])]);
        $this->q('C11', 'single_choice', 'Apakah Anda saat ini atau sebelumnya pernah memanfaatkan layanan Pusat Pengembangan Karir dan Alumni (PPKA) Universitas Bunda Thamrin?', [
            'is_required' => true, 'settings' => ['inline' => true], 'options' => $this->opts([['ya', 'Ya'], ['tidak', 'Tidak']])]);
        $this->q('C12', 'single_choice', 'Jika Anda belum bekerja, apa aktivitas Anda saat ini?', ['is_required' => true,
            'logic' => $this->when('C1', ['mencari', 'studi', 'tidak']),
            'options' => $this->opts([
                ['mencari', 'Sedang aktif mencari pekerjaan'], ['rumah_tangga', 'Mengurus rumah tangga / keluarga'],
                ['studi', 'Melanjutkan pendidikan'], ['lainnya', 'Lainnya', null, true],
            ])]);

        // ================= BAGIAN D =================
        $this->section('D', 'Kepuasan & Relevansi Pendidikan', 'Nilai kepuasan Anda terhadap berbagai aspek pendidikan di UBT.', 'solar:star-fall-bold-duotone');
        $this->q('D', 'matrix', 'Seberapa puas Anda terhadap aspek-aspek berikut?', ['is_required' => true, 'indicator' => 'satisfaction',
            'settings' => [
                'scale' => ['min' => 1, 'max' => 5, 'labels' => ['Sangat Tidak Puas', 'Tidak Puas', 'Cukup Puas', 'Puas', 'Sangat Puas']],
                'rows' => $this->rows('D', [
                    'Kualitas pengajaran dosen', 'Relevansi kurikulum dengan kebutuhan dunia kerja',
                    'Fasilitas dan sarana prasarana perkuliahan', 'Layanan administrasi akademik',
                    'Ketersediaan bahan pustaka / perpustakaan', 'Laboratorium dan peralatan praktikum',
                    'Kegiatan kemahasiswaan dan organisasi', 'Layanan bimbingan karir dan informasi kerja',
                    'Atmosfer akademik dan suasana kampus', 'Kualitas program magang / praktik lapangan',
                    'Bimbingan tugas akhir / skripsi', 'Kepuasan secara keseluruhan terhadap pendidikan di UBT',
                ]),
            ]]);

        // ================= BAGIAN E =================
        $this->section('E', 'Penilaian Kompetensi', 'Nilai (1) penguasaan kompetensi saat lulus dari UBT dan (2) kebutuhan kompetensi tersebut dalam pekerjaan Anda.', 'solar:medal-ribbons-star-bold-duotone');
        $this->q('E', 'matrix_dual', 'Tingkat kompetensi: penguasaan saat lulus vs kebutuhan di pekerjaan', ['is_required' => true, 'indicator' => 'competency', 'dikti_code' => 'f1761-f1774',
            'help_text' => 'Bagi yang belum bekerja, isi kolom kebutuhan berdasarkan pekerjaan yang Anda harapkan.',
            'settings' => [
                'scale' => ['min' => 1, 'max' => 5, 'labels' => ['Sangat Rendah', 'Rendah', 'Cukup', 'Tinggi', 'Sangat Tinggi']],
                'columns' => [['key' => 'a', 'label' => 'Penguasaan Saat Lulus'], ['key' => 'b', 'label' => 'Kebutuhan di Pekerjaan']],
                'rows' => $this->rows('E', [
                    'Pengetahuan di bidang / disiplin ilmu', 'Pengetahuan di luar bidang ilmu (lintas disiplin)', 'Pengetahuan umum',
                    'Kemampuan berbahasa asing (terutama Inggris)', 'Kemampuan berkomunikasi lisan dan tertulis',
                    'Kemampuan berpikir kritis dan analitis', 'Kemampuan memecahkan masalah (problem solving)',
                    'Kemampuan bekerja dalam tim (teamwork)', 'Kemampuan memimpin (leadership)',
                    'Kemampuan perencanaan, koordinasi, dan pengelolaan kerja', 'Kemampuan menggunakan teknologi informasi',
                    'Kemampuan bekerja di bawah tekanan dan memenuhi tenggat waktu', 'Kemampuan beradaptasi dengan lingkungan baru',
                    'Etika profesi dan integritas', 'Kemampuan belajar secara mandiri / lifelong learning',
                    'Kemampuan berwirausaha / inovasi', 'Kemampuan riset dan penulisan ilmiah', 'Kemampuan negosiasi dan presentasi',
                ]),
            ]]);

        // ================= BAGIAN F =================
        $this->section('F', 'Saran & Rekomendasi', 'Masukan Anda untuk pengembangan Universitas Bunda Thamrin.', 'solar:lightbulb-bolt-bold-duotone');
        $this->q('F1', 'multiple_choice', 'Menurut Anda, aspek apa yang PALING PERLU ditingkatkan oleh Universitas Bunda Thamrin? (pilih maksimal 3)', [
            'is_required' => true, 'indicator' => 'improvement', 'settings' => ['max_select' => 3],
            'options' => $this->opts([
                ['dosen', 'Kualitas pengajaran dan kompetensi dosen'], ['kurikulum', 'Relevansi dan pembaruan kurikulum'],
                ['fasilitas', 'Fasilitas kampus dan laboratorium'], ['industri', 'Jaringan kerjasama industri / magang'],
                ['karir', 'Layanan karir dan alumni'], ['kemahasiswaan', 'Kegiatan kemahasiswaan'],
                ['administrasi', 'Layanan administrasi akademik'], ['lainnya', 'Lainnya', null, true],
            ])]);
        $this->q('F2', 'single_choice', 'Apakah Anda merekomendasikan Universitas Bunda Thamrin kepada orang lain?', ['is_required' => true, 'indicator' => 'recommend',
            'options' => $this->opts([
                ['5', 'Sangat merekomendasikan', 5], ['4', 'Merekomendasikan', 4], ['3', 'Ragu-ragu', 3],
                ['2', 'Tidak merekomendasikan', 2], ['1', 'Sangat tidak merekomendasikan', 1],
            ])]);
        $this->q('F3', 'short_text', 'Jika ada program studi baru yang ingin Anda rekomendasikan untuk dibuka di UBT, sebutkan');
        $this->q('F4', 'single_choice', 'Apakah Anda bersedia dihubungi untuk wawancara lanjutan dalam rangka tracer study?', ['is_required' => true, 'settings' => ['inline' => true],
            'options' => $this->opts([['ya', 'Ya, saya bersedia'], ['tidak', 'Tidak bersedia']])]);
        $this->q('F5', 'long_text', 'Tuliskan saran dan masukan Anda secara bebas untuk pengembangan Universitas Bunda Thamrin', ['settings' => ['rows' => 5]]);

        // ================= BAGIAN G (tambahan sistem) =================
        $this->section('G', 'Kontak Atasan (Opsional)', 'Untuk Survei Kepuasan Pengguna Lulusan. Kami akan mengundang atasan Anda menilai kompetensi lulusan UBT; penilaian tidak dibagikan kepada Anda maupun pihak lain.', 'solar:user-handshake-bold-duotone');
        $this->q('G1', 'single_choice', 'Bersediakah Anda memberikan kontak atasan langsung Anda?', ['is_required' => true, 'indicator' => 'employer_nomination', 'settings' => ['inline' => true],
            'logic' => $this->when('C1', $employed),
            'options' => $this->opts([['ya', 'Ya, bersedia'], ['tidak', 'Tidak']])]);
        $this->q('G2', 'short_text', 'Nama atasan langsung', ['is_required' => true, 'settings' => ['nomination_field' => 'name'], 'logic' => $this->when('G1', ['ya'])]);
        $this->q('G3', 'short_text', 'Jabatan atasan', ['settings' => ['nomination_field' => 'position'], 'logic' => $this->when('G1', ['ya'])]);
        $this->q('G4', 'email', 'Email atasan', ['settings' => ['nomination_field' => 'email'], 'logic' => $this->when('G1', ['ya'])]);
        $this->q('G5', 'phone', 'No. WhatsApp atasan', ['settings' => ['nomination_field' => 'phone'], 'logic' => $this->when('G1', ['ya'])]);
    }

    protected function rows(string $prefix, array $labels): array
    {
        $out = [];
        foreach ($labels as $i => $l) {
            $out[] = ['key' => $prefix . ($i + 1), 'label' => $l];
        }

        return $out;
    }
}
