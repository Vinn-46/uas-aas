<?php
// 1. Muat library Composer dan file .env
require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();
$dotenv->required(['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'APP_KEY'])->notEmpty();

// 2. Atur zona waktu default aplikasi
date_default_timezone_set('Asia/Jakarta');

// 3. Cek mode debug dari .env (true = mode pengembangan, false = mode produksi)
$isDebug = false;
if (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') {
    $isDebug = true;
}

// 4. Pastikan folder log tersedia
$folderLog = __DIR__ . '/../storage/logs';
if (!is_dir($folderLog)) {
    mkdir($folderLog, 0750, true);
}

// 5. Atur tampilan & penyimpanan error PHP
if ($isDebug) {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
}

ini_set('log_errors', '1');
ini_set('error_log', $folderLog . '/app_error.log');
error_reporting(E_ALL);

// 6. Penanganan error/exception global agar detail sistem tidak bocor ke user
function tanganiError($error) {
    global $isDebug;

    // Catat detail error ke file storage/logs/app_error.log
    $pesanLog = 'Error: ' . $error->getMessage()
        . ' di file ' . $error->getFile()
        . ' baris ' . $error->getLine();
    error_log($pesanLog);

    if (!headers_sent()) {
        http_response_code(500);
    }

    if ($isDebug) {
        echo '<pre>' . htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.';
    }
    exit;
}

set_exception_handler('tanganiError');

// 7. Kirim header keamanan HTTP dasar
if (!headers_sent()) {
    // Mencegah halaman dibuka di dalam iframe situs lain (anti-clickjacking)
    header('X-Frame-Options: SAMEORIGIN');
    // Mencegah browser menebak tipe file secara sembarangan
    header('X-Content-Type-Options: nosniff');
    // Membatasi informasi URL asal saat berpindah ke situs luar
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Membatasi sumber script, style, dan gambar yang boleh dimuat
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
}

// 8. Muat konfigurasi session, database, dan helper
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
$conn = getDBConnection();
require_once __DIR__ . '/helpers/security.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/upload.php';