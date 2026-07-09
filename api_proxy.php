<?php
// api_proxy.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Sesuaikan jika domain frontend berbeda

require_once 'config.php';

// Ambil parameter yang dikirim oleh frontend (misal: keyword pencarian atau halaman)
$query = isset($_GET['q']) ? urlencode($_GET['q']) : '';
$page  = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Buat nama file cache yang unik berdasarkan parameter request agar tidak tertukar
$cache_file_name = 'cache_' . md5($query . '_' . $page) . '.json';
$cache_file_path = CACHE_DIR . $cache_file_name;

// Cek apakah file cache ada dan usianya belum melewati batas kedaluwarsa
if (file_exists($cache_file_path) && (time() - filemtime($cache_file_path) < CACHE_EXPIRY)) {
    // CACHE HIT: Ambil data langsung dari file lokal server kita
    $cached_data = file_get_contents($cache_file_path);
    echo $cached_data;
    exit;
}

// CACHE MISS: Jika cache tidak ada atau sudah kedaluwarsa, lakukan request ke API luar menggunakan cURL
$target_url = API_URL . "?search=" . $query . "&page=" . $page;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $target_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Batasi waktu tunggu maksimal 10 detik

// Masukkan API Key ke dalam HTTP Header demi keamanan
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . API_KEY,
    'Accept: application/json'
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, HTTP_CODE);
curl_close($ch);

// Validasi response dari API luar
if ($http_code === 200 && $response !== false) {
    // Simpan response terbaru ke dalam file cache lokal untuk request berikutnya
    file_put_contents($cache_file_path, $response);
    
    // Kirim data ke frontend
    echo $response;
} else {
    // Jika API luar error, coba gunakan cache lama yang sudah expired sebagai cadangan (Fallback)
    if (file_exists($cache_file_path)) {
        echo file_get_contents($cache_file_path);
    } else {
        // Jika benar-benar tidak ada data, kirim pesan error format JSON
        http_response_code($http_code ?: 500);
        echo json_encode([
            'status' => false,
            'message' => 'Gagal mengambil data dari server pusat.'
        ]);
    }
}