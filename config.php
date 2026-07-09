<?php
// config.php

// Matikan error reporting ke publik demi keamanan, log tetap berjalan di server
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Definisikan kredensial API Pihak Ketiga
define('API_KEY', 'AIzaSyBsd-RAcDUJ5bc8_BtYDBkPp-1aA9jzZVI');
define('API_URL', 'https://www.googleapis.com/youtube/v3/search?part=snippet&q='); // Ganti dengan URL API target

// Tentukan durasi cache dalam detik (contoh: 3600 detik = 1 jam)
define('CACHE_EXPIRY', 3600);
define('CACHE_DIR', __DIR__ . '/cache/');

// Buat folder cache otomatis jika belum ada
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}