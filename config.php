<?php
// Konfigurasi. Nilai bisa diganti lewat variabel lingkungan atau diedit langsung.
define('DB_HOST', getenv('YDS_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('YDS_DB_NAME') ?: 'yudisium');
define('DB_USER', getenv('YDS_DB_USER') ?: 'root');
define('DB_PASS', getenv('YDS_DB_PASS') !== false ? getenv('YDS_DB_PASS') : '');
define('TZ', 'Asia/Jakarta');
// Idealnya letakkan STORAGE_DIR di luar folder web (document root).
define('STORAGE_DIR', getenv('YDS_STORAGE') ?: __DIR__ . '/storage');
define('MAX_UPLOAD_KB', 2048);
// Tampilkan daftar akun contoh di halaman login. Set false saat dipakai sungguhan.
define('SHOW_DEMO', true);
