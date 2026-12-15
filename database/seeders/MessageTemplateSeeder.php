<?php

namespace Database\Seeders;

use App\Models\Portal\MessageTemplate;
use Illuminate\Database\Seeder;

class MessageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['alumni_invitation_email', 'Undangan Alumni (Email)', 'email', 'Undangan Pengisian Tracer Study {kampus}',
                "Yth. {nama},\nAlumni {prodi} tahun lulus {tahun_lulus}\n\nSalam hangat dari almamater! {kampus} sedang melaksanakan {periode}. Kami mengundang Anda untuk berbagi perjalanan karier setelah lulus melalui kuesioner singkat (10-15 menit).\n\nPartisipasi Anda sangat penting untuk peningkatan mutu kurikulum, akreditasi, dan layanan karier bagi adik-adik tingkat.\n\nMohon diisi sebelum {batas}.\n\nHormat kami,\n{unit}"],
            ['alumni_reminder_email', 'Pengingat Alumni (Email)', 'email', 'Pengingat: Tracer Study {kampus}',
                "Yth. {nama},\n\nKami belum menerima jawaban tracer study Anda. Masih ada waktu hingga {batas} - hanya butuh sekitar 10 menit.\n\nTerima kasih atas kepedulian Anda kepada almamater.\n\n{unit}"],
            ['alumni_invitation_whatsapp', 'Undangan Alumni (WhatsApp)', 'whatsapp', null,
                "Halo {nama} 👋\nAlumni {prodi} ({tahun_lulus})\n\n{kampus} mengundang Anda mengisi *{periode}* (±10 menit). Jawaban Anda membantu peningkatan mutu kampus 🙏\n\nIsi di sini: {link}\nBatas pengisian: {batas}\n\n- {unit}"],
            ['alumni_reminder_whatsapp', 'Pengingat Alumni (WhatsApp)', 'whatsapp', null,
                "Halo {nama}, sekadar mengingatkan 😊 tracer study {kampus} belum terisi. Yuk luangkan 10 menit: {link}\nTerima kasih!"],
            ['employer_invitation_email', 'Undangan Pengguna Lulusan (Email)', 'email', 'Permohonan Penilaian Lulusan {kampus}',
                "Yth. {nama}\n{perusahaan}\n\nSaudara/i {alumni}, lulusan {kampus}, menyebutkan Bapak/Ibu sebagai atasan langsung. Kami memohon kesediaan Bapak/Ibu menilai kinerja lulusan kami melalui survei singkat (±5 menit).\n\nPenilaian bersifat rahasia dan digunakan untuk perbaikan kurikulum.\n\nHormat kami,\n{unit}"],
            ['employer_invitation_whatsapp', 'Undangan Pengguna Lulusan (WhatsApp)', 'whatsapp', null,
                "Yth. {nama} ({perusahaan}),\nMohon kesediaan Bapak/Ibu menilai kinerja lulusan {kampus} a.n. {alumni} melalui survei singkat (±5 menit): {link}\nTerima kasih 🙏\n- {unit}"],
        ];

        foreach ($rows as [$key, $name, $channel, $subject, $body]) {
            MessageTemplate::updateOrCreate(['key' => $key], compact('name', 'channel', 'subject', 'body') + ['is_active' => true]);
        }
    }
}
