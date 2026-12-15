<?php

namespace Database\Seeders;

use App\Models\Configuration;
use Illuminate\Database\Seeder;

class ConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['institution_name', 'Nama Perguruan Tinggi', 'Universitas Bunda Thamrin', 'Tampil di portal, email, dan laporan'],
            ['institution_short', 'Singkatan', 'UBT', null],
            ['institution_code', 'Kode PT (PDDikti)', '', 'Dipakai pada kolom kdptimsmh ekspor Dikti'],
            ['unit_name', 'Unit Pengelola', 'Unit Layanan Karir dan Alumni', 'Pedoman BAB II'],
            ['target_response_rate', 'Target Response Rate (%)', '30', 'Target UBT 30%, minimal Dikti 20%'],
            ['dikti_min_response_rate', 'Minimal Response Rate Dikti (%)', '20', null],
            ['contact_email', 'Email Kontak', 'karir@ubtsu.ac.id', 'Tampil di portal alumni'],
            ['contact_whatsapp', 'WhatsApp Kontak', '', 'Format 62812xxxx'],
            ['portal_headline', 'Judul Portal', 'Tracer Study Universitas Bunda Thamrin', 'Judul besar halaman depan'],
            ['portal_tagline', 'Tagline Portal', 'Sampaikan perjalanan karier Anda setelah lulus untuk mendukung peningkatan mutu pendidikan dan relevansi kurikulum.', null],
        ];

        foreach ($rows as [$key, $label, $value, $message]) {
            Configuration::updateOrCreate(['key' => $key], ['label' => $label, 'value' => $value, 'message' => $message]);
        }
    }
}
