<?php
require_once __DIR__ . '/../app/bootstrap.php';

// Wajib ada agar route_url() dan asset_url() di views/layouts/header.php mengarah ke folder public
$baseUrl = '/AAS/uas-aas/aas-shop/public';

// Siapkan data user login & jumlah keranjang agar otomatis terbaca oleh navbar.php
$currentUser = $_SESSION['user'] ?? null;
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $jumlah) {
        $cartCount += (int) $jumlah;
    }
}

// Ambil flash message sekali pakai lalu hapus dari session
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Ambil path URL tanpa query string
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if (strpos($uri, $basePath = $baseUrl) === 0) {
    $uri = substr($uri, strlen($basePath));
}
if ($uri === '' || $uri === false) {
    $uri = '/';
}

// Daftar seluruh rute yang dipakai oleh Views (Whitelist)
$routes = [
    // Halaman Utama & Dashboard
    'GET /'                       => ['MasterController', 'katalog'],
    'GET /dashboard'              => ['MasterController', 'dashboard'],

    // Autentikasi
    'GET /login'                  => ['AuthController', 'halamanLogin'],
    'POST /login'                 => ['AuthController', 'prosesLogin'],
    'GET /register'               => ['AuthController', 'halamanRegister'],
    'POST /register'              => ['AuthController', 'prosesRegister'],
    'POST /logout'                => ['AuthController', 'prosesLogout'],
    'GET /forgot-password'        => ['AuthController', 'halamanLupaPassword'],
    'POST /forgot-password'       => ['AuthController', 'prosesLupaPassword'],

    // Profil & Alamat
    'GET /profil'                 => ['MasterController', 'halamanProfil'],
    'POST /profil'                => ['MasterController', 'prosesProfil'],

    // Master Barang, Kategori, User, Audit Log
    'GET /master/barang'          => ['MasterController', 'katalog'],
    'GET /master/barang/form'     => ['MasterController', 'formBarang'],
    'POST /master/barang/save'    => ['MasterController', 'simpanBarang'],
    'POST /master/barang/delete'  => ['MasterController', 'hapusBarang'],
    'GET /master/kategori'        => ['MasterController', 'halamanKategori'],
    'POST /master/kategori/save'  => ['MasterController', 'simpanKategori'],
    'POST /master/kategori/delete'=> ['MasterController', 'hapusKategori'],
    'GET /master/users'           => ['MasterController', 'halamanUsers'],
    'POST /master/users/save'     => ['MasterController', 'simpanUser'],
    'POST /master/users/toggle'   => ['MasterController', 'toggleUser'],
    'GET /master/audit-log'       => ['MasterController', 'halamanAuditLog'],

    // Transaksi, Pembayaran, Riwayat, Laporan PDF
    'GET /transaksi/checkout'     => ['TransaksiController', 'halamanCheckout'],
    'POST /transaksi/checkout'    => ['TransaksiController', 'prosesCheckout'],
    'GET /transaksi/pembayaran'   => ['TransaksiController', 'halamanPembayaran'],
    'POST /transaksi/pembayaran'  => ['TransaksiController', 'prosesPembayaran'],
    'GET /transaksi/riwayat'      => ['TransaksiController', 'halamanRiwayat'],
    'GET /transaksi/nota'         => ['TransaksiController', 'detailNota'],
    'GET /transaksi/laporan/pdf'  => ['LaporanController', 'cetakPdf'],
    'GET /transaksi/nota/pdf'     => ['LaporanController', 'cetakNotaPdf'],
];

$routeKey = $method . ' ' . $uri;

if (!isset($routes[$routeKey])) {
    http_response_code(404);
    require __DIR__ . '/../app/views/errors/404.php';
    exit;
}

$controllerName = $routes[$routeKey][0];
$actionName     = $routes[$routeKey][1];

require_once __DIR__ . '/../app/controllers/' . $controllerName . '.php';
$controller = new $controllerName($conn);
$controller->$actionName();