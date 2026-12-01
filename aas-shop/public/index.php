<?php
require_once __DIR__ . '/../app/bootstrap.php';

// Ambil path URL tanpa query string
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Sesuaikan jika proyek berada di subfolder (mis. /aas-shop/public)
$basePath = '/aas-shop/public';
if (strpos($uri, $basePath) === 0) {
    $uri = substr($uri, strlen($basePath));
}
if ($uri === '' || $uri === false) {
    $uri = '/';
}

// Daftar rute yang diizinkan (Whitelist)
$routes = [
    'GET /'            => ['AuthController', 'halamanLogin'],
    'GET /login'       => ['AuthController', 'halamanLogin'],
    'POST /login'      => ['AuthController', 'prosesLogin'],
    'POST /logout'     => ['AuthController', 'prosesLogout'],
    'POST /checkout'   => ['TransaksiController', 'prosesCheckout'],
    'GET /laporan/pdf' => ['LaporanController', 'cetakPdf'],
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



//INI CONFIG DARI ANTIGRAVITY, ADA REDUNDANCY/DUPLICATES!!


/**
 * Frontend Preview Router (untuk melihat & mencoba seluruh tampilan HTML/PHP dengan data contoh).
 * Jalankan: php -S localhost:8000 -t public
 *
 * Catatan: Untuk integrasi backend sesungguhnya, folder `views/` dan `public/assets/`
 * dapat langsung dipakai oleh controller backend Anda.
 */
//declare(strict_types=1);

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Serve static assets when using PHP built-in server
if (preg_match('#^/assets/#', $uriPath)) {
    $file = __DIR__ . $uriPath;
    if (is_file($file)) {
        return false;
    }
}

// Role switcher for previewing different roles easily (?as=administrator|pegawai|customer|guest)
if (isset($_GET['as'])) {
    $_SESSION['preview_role'] = $_GET['as'];
}
$previewRole = $_SESSION['preview_role'] ?? 'customer';

$sampleUsers = [
    'administrator' => [
        'id' => 1,
        'nama' => 'Admin Sistem',
        'username' => 'admin_utama',
        'email' => 'admin@niagasec.local',
        'no_telp' => '081111111111',
        'role' => 'administrator',
        'saldo' => 5000000,
        'foto_profil' => '',
        'is_active' => 1,
        'status_login' => 'Online',
    ],
    'pegawai' => [
        'id' => 2,
        'nama' => 'Rina Penjual',
        'username' => 'rina_toko',
        'email' => 'rina@niagasec.local',
        'no_telp' => '082222222222',
        'role' => 'pegawai',
        'saldo' => 2750000,
        'foto_profil' => '',
        'is_active' => 1,
        'status_login' => 'Online',
    ],
    'customer' => [
        'id' => 3,
        'nama' => 'Budi Pembeli',
        'username' => 'budi_cust',
        'email' => 'budi@niagasec.local',
        'no_telp' => '083333333333',
        'role' => 'customer',
        'saldo' => 1500000,
        'foto_profil' => '',
        'is_active' => 1,
        'status_login' => 'Online',
    ],
    'guest' => null,
];

$currentUser = $sampleUsers[$previewRole] ?? $sampleUsers['customer'];

// Sample ERD Data
$kategoriList = [
    ['id' => 1, 'nama_kategori' => 'Elektronik', 'deskripsi' => 'Perangkat komputer, audio, dan aksesoris kerja'],
    ['id' => 2, 'nama_kategori' => 'Peralatan Kantor', 'deskripsi' => 'Perlengkapan meja kerja dan ATK'],
    ['id' => 3, 'nama_kategori' => 'Merchandise Custom', 'deskripsi' => 'Produk cetak dan pre-order khusus'],
];

$tokoList = [
    ['id' => 1, 'nama_toko' => 'Toko Sumber Makmur', 'pemilik_toko_id' => 2],
    ['id' => 2, 'nama_toko' => 'Tekno Sentosa', 'pemilik_toko_id' => 2],
];

$barangList = [
    [
        'id' => 101,
        'kategori_id' => 1,
        'nama_kategori' => 'Elektronik',
        'toko_id' => 2,
        'nama_toko' => 'Tekno Sentosa',
        'nama_barang' => 'Keyboard Mechanical Wireless',
        'deskripsi' => 'Keyboard 75% hot-swappable dengan koneksi Bluetooth dan kabel USB-C.',
        'harga_beli' => 450000,
        'harga_jual' => 650000,
        'stok' => 18,
        'gambar_barang' => '',
        'is_preorder' => 0,
        'estimasi_po' => 0,
    ],
    [
        'id' => 102,
        'kategori_id' => 2,
        'nama_kategori' => 'Peralatan Kantor',
        'toko_id' => 1,
        'nama_toko' => 'Toko Sumber Makmur',
        'nama_barang' => 'Stand Laptop Aluminium Ergonomis',
        'deskripsi' => 'Penyangga laptop lipat berbahan aluminium kokoh dan anti selip.',
        'harga_beli' => 110000,
        'harga_jual' => 185000,
        'stok' => 4,
        'gambar_barang' => '',
        'is_preorder' => 0,
        'estimasi_po' => 0,
    ],
    [
        'id' => 103,
        'kategori_id' => 3,
        'nama_kategori' => 'Merchandise Custom',
        'toko_id' => 1,
        'nama_toko' => 'Toko Sumber Makmur',
        'nama_barang' => 'Jaket Hoodie Custom Tim (Pre-Order)',
        'deskripsi' => 'Bahan fleece premium dengan bordir logo khusus sesuai pesanan.',
        'harga_beli' => 160000,
        'harga_jual' => 245000,
        'stok' => 0,
        'gambar_barang' => '',
        'is_preorder' => 1,
        'estimasi_po' => 7,
    ],
];

$alamatList = [
    ['id' => 1, 'alamat_lengkap' => 'Jl. Ahmad Yani No. 88, Surabaya, Jawa Timur 60231', 'is_deleted' => 0, 'pengguna_id' => 3],
    ['id' => 2, 'alamat_lengkap' => 'Jl. Raya Darmo Permai II No. 14, Surabaya', 'is_deleted' => 0, 'pengguna_id' => 3],
];

$cartItems = [
    [
        'barang_id' => 101,
        'nama_barang' => 'Keyboard Mechanical Wireless',
        'harga_satuan' => 650000,
        'qty' => 1,
        'stok' => 18,
        'is_preorder' => 0,
        'estimasi_po' => 0,
        'gambar_barang' => '',
    ],
    [
        'barang_id' => 103,
        'nama_barang' => 'Jaket Hoodie Custom Tim (Pre-Order)',
        'harga_satuan' => 245000,
        'qty' => 2,
        'stok' => 0,
        'is_preorder' => 1,
        'estimasi_po' => 7,
        'gambar_barang' => '',
    ],
];
$cartCount = count($cartItems);

$transaksiList = [
    [
        'id' => 1,
        'nomor_nota' => 'INV-20261201-001',
        'tanggal_beli' => '2026-12-01 08:15:00',
        'status_pesanan' => 'Diproses',
        'status_pembayaran' => 'Menunggu Verifikasi',
        'total_bayar' => 1140000,
        'total_item' => 3,
        'jenis_transaksi' => 'Pre-Order',
        'nama_customer' => 'Budi Pembeli',
        'username' => 'budi_cust',
        'email' => 'budi@niagasec.local',
        'no_telp' => '083333333333',
        'alamat_lengkap' => 'Jl. Ahmad Yani No. 88, Surabaya, Jawa Timur 60231',
    ],
    [
        'id' => 2,
        'nomor_nota' => 'INV-20261130-014',
        'tanggal_beli' => '2026-11-30 14:22:00',
        'status_pesanan' => 'Menunggu Pembayaran',
        'status_pembayaran' => 'Menunggu Pembayaran',
        'total_bayar' => 185000,
        'total_item' => 1,
        'jenis_transaksi' => 'Penjualan',
        'nama_customer' => 'Budi Pembeli',
        'username' => 'budi_cust',
        'email' => 'budi@niagasec.local',
        'no_telp' => '083333333333',
        'alamat_lengkap' => 'Jl. Ahmad Yani No. 88, Surabaya, Jawa Timur 60231',
    ],
    [
        'id' => 3,
        'nomor_nota' => 'INV-20261129-009',
        'tanggal_beli' => '2026-11-29 10:05:00',
        'status_pesanan' => 'Selesai',
        'status_pembayaran' => 'Terverifikasi',
        'total_bayar' => 650000,
        'total_item' => 1,
        'jenis_transaksi' => 'Penjualan',
        'nama_customer' => 'Budi Pembeli',
        'username' => 'budi_cust',
        'email' => 'budi@niagasec.local',
        'no_telp' => '083333333333',
        'alamat_lengkap' => 'Jl. Ahmad Yani No. 88, Surabaya, Jawa Timur 60231',
    ],
];

$logs = [
    ['id' => 1, 'pengguna_id' => 3, 'username' => 'budi_cust', 'aksi' => 'LOGIN_FAILED', 'target_table' => 'pengguna', 'ip_address' => '192.168.1.24', 'keterangan' => 'Percobaan login gagal (password salah)', 'waktu' => '2026-12-01 08:01:12'],
    ['id' => 2, 'pengguna_id' => 1, 'username' => 'admin_utama', 'aksi' => 'CHANGE_ROLE', 'target_table' => 'pengguna', 'ip_address' => '127.0.0.1', 'keterangan' => 'Ubah role user #2 menjadi pegawai', 'waktu' => '2026-12-01 08:10:45'],
    ['id' => 3, 'pengguna_id' => 2, 'username' => 'rina_toko', 'aksi' => 'VERIFY_PAYMENT', 'target_table' => 'transaksi', 'ip_address' => '192.168.1.15', 'keterangan' => 'Verifikasi pembayaran INV-20261129-009', 'waktu' => '2026-12-01 08:20:03'],
    ['id' => 4, 'pengguna_id' => 1, 'username' => 'admin_utama', 'aksi' => 'EXPORT_PDF', 'target_table' => 'transaksi', 'ip_address' => '127.0.0.1', 'keterangan' => 'Cetak laporan penjualan PDF', 'waktu' => '2026-12-01 08:35:19'],
];

$viewsDir = dirname(__DIR__) . '/views';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'info', 'message' => 'Mode Preview Frontend: Form POST diterima (sambungkan ke Controller backend Anda untuk menyimpan ke database).'];
}

switch ($uriPath) {
    case '/':
    case '/dashboard':
        $stats = [
            'total_transaksi' => 42,
            'menunggu_verifikasi' => 3,
            'total_barang' => count($barangList),
            'total_pendapatan' => 14850000,
            'menunggu_pembayaran' => 1,
            'total_pesanan' => 3,
        ];
        $recentTransactions = $transaksiList;
        $recentLogs = $logs;
        require $viewsDir . '/dashboard.php';
        break;

    case '/login':
        require $viewsDir . '/auth/login.php';
        break;

    case '/register':
        require $viewsDir . '/auth/register.php';
        break;

    case '/forgot-password':
        require $viewsDir . '/auth/forgot_password.php';
        break;

    case '/profil':
        $user = $currentUser ?? $sampleUsers['customer'];
        $tokoInfo = ($previewRole === 'pegawai') ? $tokoList[0] : null;
        require $viewsDir . '/master/profil.php';
        break;

    case '/master/barang':
        require $viewsDir . '/master/barang_list.php';
        break;

    case '/master/barang/form':
        $id = (int)($_GET['id'] ?? 0);
        $barang = [];
        foreach ($barangList as $b) {
            if ($b['id'] === $id) {
                $barang = $b;
                break;
            }
        }
        require $viewsDir . '/master/barang_form.php';
        break;

    case '/master/kategori':
        require $viewsDir . '/master/kategori.php';
        break;

    case '/master/users':
        $userList = [
            $sampleUsers['administrator'],
            $sampleUsers['pegawai'],
            $sampleUsers['customer'],
            [
                'id' => 4,
                'nama' => 'Siti Nonaktif',
                'username' => 'siti_lama',
                'email' => 'siti@niagasec.local',
                'no_telp' => '084444444444',
                'role' => 'customer',
                'saldo' => 0,
                'is_active' => 0,
                'status_login' => 'Offline',
            ],
        ];
        require $viewsDir . '/master/user_list.php';
        break;

    case '/master/audit-log':
        require $viewsDir . '/master/audit_log.php';
        break;

    case '/transaksi/checkout':
        require $viewsDir . '/transaksi/checkout.php';
        break;

    case '/transaksi/pembayaran':
        $isStaff = in_array($previewRole, ['administrator', 'pegawai'], true);
        $pendingOrders = array_values(array_filter($transaksiList, static function ($t) use ($isStaff) {
            return $isStaff
                ? $t['status_pembayaran'] === 'Menunggu Verifikasi'
                : $t['status_pembayaran'] === 'Menunggu Pembayaran';
        }));
        require $viewsDir . '/transaksi/pembayaran.php';
        break;

    case '/transaksi/riwayat':
        require $viewsDir . '/transaksi/riwayat.php';
        break;

    case '/transaksi/nota':
        $id = (int)($_GET['id'] ?? 1);
        $transaksi = $transaksiList[0];
        foreach ($transaksiList as $t) {
            if ($t['id'] === $id) {
                $transaksi = $t;
                break;
            }
        }
        $details = [
            ['nama_barang' => 'Keyboard Mechanical Wireless', 'jumlah' => 1, 'harga_satuan' => 650000, 'subtotal' => 650000, 'is_preorder' => 0, 'estimasi_po' => 0],
            ['nama_barang' => 'Jaket Hoodie Custom Tim (Pre-Order)', 'jumlah' => 2, 'harga_satuan' => 245000, 'subtotal' => 490000, 'is_preorder' => 1, 'estimasi_po' => 7],
        ];
        require $viewsDir . '/transaksi/detail_nota.php';
        break;

    case '/403':
        http_response_code(403);
        require $viewsDir . '/errors/403.php';
        break;

    case '/500':
        http_response_code(500);
        require $viewsDir . '/errors/500.php';
        break;

    default:
        http_response_code(404);
        require $viewsDir . '/errors/404.php';
        break;
}
?>
<!-- Preview Role Bar (Hapus saat integrasi backend) -->
<div class="no-print" style="position:fixed; bottom:16px; right:16px; z-index:99; background:rgba(93,7,3,0.86); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px); border:1px solid rgba(255,255,255,0.28); color:#eedcc8; padding:7px 14px; border-radius:999px; font-size:12px; display:flex; align-items:center; gap:9px; box-shadow:0 10px 26px rgba(22,20,19,0.2);">
  <span>Preview Role:</span>
  <a href="?as=administrator" style="color:<?= $previewRole === 'administrator' ? '#ffffff' : '#eedcc8' ?>; font-weight:700;">Admin</a>
  <a href="?as=pegawai" style="color:<?= $previewRole === 'pegawai' ? '#ffffff' : '#eedcc8' ?>; font-weight:700;">Pegawai</a>
  <a href="?as=customer" style="color:<?= $previewRole === 'customer' ? '#ffffff' : '#eedcc8' ?>; font-weight:700;">Customer</a>
  <a href="?as=guest" style="color:<?= $previewRole === 'guest' ? '#ffffff' : '#eedcc8' ?>; font-weight:700;">Guest</a>
</div>
