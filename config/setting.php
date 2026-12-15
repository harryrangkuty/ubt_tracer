<?php

return [
    'domain' => env('APP_DOMAIN', '.ubtsu.ac.id'),
    // tipe akun SI-DARA yang dianggap alumni (boleh lebih dari satu, pisah koma)
    'sso_alumni_types' => env('SSO_ALUMNI_TYPES', '4'),

    // Login lokal tanpa SI-DARA (HANYA untuk pengembangan, APP_ENV=local)

    // ===== Tracer Study =====
    'institution_name' => 'Universitas Bunda Thamrin',
    'institution_short' => 'UBT',
    'institution_code' => env('PT_CODE', ''),          // kode PT PDDikti (kdptimsmh)
    'institution_website' => 'https://ubtsu.ac.id',
    'unit_name' => 'Unit Layanan Karir dan Alumni',
    'target_response_rate' => 30,                      // Pedoman BAB III 3.1 (minimal Dikti 20%)
    'dikti_min_response_rate' => 20,
    'contact_email' => env('TRACER_CONTACT_EMAIL', 'karir@ubtsu.ac.id'),
    'contact_whatsapp' => env('TRACER_CONTACT_WA', ''),
];
