<?php

$latitude = env('BUSINESS_LATITUDE');
$longitude = env('BUSINESS_LONGITUDE');

return [
    /*
    |--------------------------------------------------------------------------
    | Akun Admin
    |--------------------------------------------------------------------------
    |
    | Hanya satu akun admin yang dibuat oleh AdminSeeder. Kredensial diambil
    | dari .env supaya tidak ada kata sandi yang tertulis di dalam kode.
    |
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Pemilik Warung'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Profil Usaha Default
    |--------------------------------------------------------------------------
    |
    | Nilai awal untuk tabel settings. Nama usaha dan lokasi diambil dari
    | .env; config ini menjadi satu-satunya sumber untuk seeder dan tampilan
    | aplikasi. Koordinat di sini hanya cadangan terakhir jika GPS browser
    | dan lokasi tetap warung tidak tersedia.
    |
    */
    'usaha' => [
        'nama' => env('BUSINESS_NAME', 'Catat Bebek'),
        'jam_buka' => env('BUSINESS_OPEN_HOUR', '10:00'),
        'jam_tutup' => env('BUSINESS_CLOSE_HOUR', '22:00'),
        'location_name' => env('BUSINESS_LOCATION_NAME'),
        'latitude' => is_numeric($latitude) ? (float) $latitude : null,
        'longitude' => is_numeric($longitude) ? (float) $longitude : null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | TTL dalam detik. Data agregat dan menu publik boleh di-cache sebentar;
    | data sensitif per pengguna tidak pernah di-cache di sini.
    |
    */
    'cache' => [
        'landing_menu' => (int) env('CACHE_TTL_LANDING_MENU', 300),
        'dashboard' => (int) env('CACHE_TTL_DASHBOARD', 60),
        'report_harian' => (int) env('CACHE_TTL_REPORT_HARIAN', 120),
        'report_mingguan' => (int) env('CACHE_TTL_REPORT_MINGGUAN', 300),
        'weather' => (int) env('CACHE_TTL_WEATHER', 10800),
    ],

    /*
    |--------------------------------------------------------------------------
    | OCR Nota
    |--------------------------------------------------------------------------
    |
    | Mesin OCR default adalah Tesseract. TESSERACT_PATH diisi path lengkap
    | executable tesseract jika tidak tersedia di PATH sistem. TESSDATA_PATH
    | opsional untuk memakai folder bahasa khusus (mis. ind+eng). Pada CI dan
    | pengujian, OCR_ENGINE=fake dipakai agar tidak butuh biner Tesseract.
    |
    */
    'ocr' => [
        'engine' => env('OCR_ENGINE', 'tesseract'),
        'tesseract_path' => env('TESSERACT_PATH'),
        'tessdata_path' => env('TESSDATA_PATH'),
        'language' => env('TESSERACT_LANG', 'ind+eng'),
        'psm' => (int) env('OCR_PSM', 6),
        'max_kb' => (int) env('OCR_MAX_KB', 10240),
        'llm' => [
            'driver' => env('OCR_LLM_DRIVER', 'none'),
            'model' => env('OCR_LLM_MODEL', 'openai/gpt-oss-120b'),
            'mode' => env('OCR_LLM_MODE', 'fallback'),
            'timeout' => (int) env('OCR_LLM_TIMEOUT', 30),
            'max_chars' => (int) env('OCR_LLM_MAX_CHARS', 16000),
        ],
        'vision' => [
            'driver' => env('OCR_VISION_DRIVER', 'none'),
            'model' => env('OCR_VISION_MODEL', 'meta-llama/llama-4-scout-17b-16e-instruct'),
            'timeout' => (int) env('OCR_VISION_TIMEOUT', 60),
            'max_image_px' => (int) env('OCR_VISION_MAX_IMAGE_PX', 2000),
        ],
    ],
];
