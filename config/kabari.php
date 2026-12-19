<?php

// KABARI-DOK — pengaturan aplikasi. Nilai rahasia HANYA di berkas .env (tidak ikut ke GitHub).
return [
    'demo_mode' => (bool) env('DEMO_MODE', false),                  // true = halaman demo, simulator WA, dan reset data aktif
    'tampil_akun_demo' => (bool) env('TAMPIL_AKUN_DEMO', false),    // true = halaman login menampilkan akun demo
    'site_name' => env('APP_NAME', 'KABARI-DOK'),
    'hospital' => env('HOSPITAL', 'RS AR Fachrudin UMS'),

    // Kontak RS (bisa ditimpa admin di Kelola → Kontak RS)
    'kontak' => [
        'alamat' => env('KONTAK_ALAMAT', ''),
        'telepon' => env('KONTAK_TELEPON', ''),
        'wa' => env('KONTAK_WA', ''),
        'email' => env('KONTAK_EMAIL', ''),
        'igd' => env('KONTAK_IGD', ''),
        'jam' => env('KONTAK_JAM', 'Senin–Sabtu, 07.00–17.00 WIB'),
        'peta_embed' => env('KONTAK_PETA_EMBED', ''),
        'peta_link' => env('KONTAK_PETA_LINK', ''),
    ],

    'bpjs_mode' => env('BPJS_MODE', 'simulated'),                   // simulated | live (konektor sungguhan belum dibuat)
    'cron_key' => (string) env('CRON_KEY', ''),                     // kunci /cron?key=... (kosong = hanya lewat scheduler)

    'doctor_confirm_timeout_min' => (int) env('DOCTOR_CONFIRM_TIMEOUT_MIN', 120),
    'patient_timeout_min' => (int) env('PATIENT_TIMEOUT_MIN', 30),
    'patient_timeout_urgent_min' => (int) env('PATIENT_TIMEOUT_URGENT_MIN', 15),
    'token_ttl_h' => (int) env('TOKEN_TTL_H', 24),
    'sim_delivery_ms' => 800,

    // Gateway WhatsApp sungguhan. Mode (simulator / WA asli) dipilih di Kelola → Saluran WhatsApp.
    'wa_gateway_url' => (string) env('WA_GATEWAY_URL', ''),
    'wa_gateway_key' => (string) env('WA_GATEWAY_KEY', ''),
    'wa_gateway_auth' => (string) env('WA_GATEWAY_AUTH', 'bearer'),          // bearer | basic | header:<Nama> | query:<nama> | none
    'wa_gateway_field_to' => (string) env('WA_GATEWAY_FIELD_TO', 'number'),
    'wa_gateway_field_msg' => (string) env('WA_GATEWAY_FIELD_MSG', 'message'),
    'wa_gateway_no_format' => (string) env('WA_GATEWAY_NO_FORMAT', '62'),    // 62 | 0 | jid | cus (WAHA)
    'wa_gateway_extra' => (string) env('WA_GATEWAY_EXTRA', ''),              // JSON tetap, mis. {"session":"kabar"}
    'wa_callback_key' => (string) env('WA_CALLBACK_KEY', ''),
    'wa_callback_ips' => (string) env('WA_CALLBACK_IPS', ''),

    // Alamat API SIMRS Khanza simulasi. Kosong = alamat situs ini sendiri (hosting); lokal memakai alamat XAMPP.
    'khanza_api_url' => (string) env('KHANZA_API_URL', ''),

    // SATUSEHAT (Kemenkes)
    'satusehat_env' => (string) env('SATUSEHAT_ENV', 'sandbox'),             // sandbox | production
    'satusehat_org_id' => (string) env('SATUSEHAT_ORG_ID', ''),
    'satusehat_client_id' => (string) env('SATUSEHAT_CLIENT_ID', ''),
    'satusehat_client_secret' => (string) env('SATUSEHAT_CLIENT_SECRET', ''),
];
