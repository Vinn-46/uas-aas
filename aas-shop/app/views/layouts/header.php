<?php
/**
 * Shared HTML Header & View Helpers (OWASP-safe output escaping & CSRF helper).
 *
 * Expected optional variables from controller:
 * - string $pageTitle
 * - string $baseUrl
 * - string $csrfToken
 * - array  $currentUser  (id, nama, username, role, saldo, foto_profil)
 * - array  $flash        (['type' => 'success'|'danger'|'warning'|'info', 'message' => '...'])
 * - string $activeMenu   (catalog|dashboard|barang|kategori|users|checkout|pembayaran|riwayat|audit|profil|login|register)
 */

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('format_rupiah')) {
    function format_rupiah($amount): string
    {
        return 'Rp ' . number_format((float)($amount ?? 0), 0, ',', '.');
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        global $oldInput;
        if (isset($oldInput) && is_array($oldInput) && array_key_exists($key, $oldInput)) {
            return (string)$oldInput[$key];
        }
        return $default;
    }
}

if (!function_exists('csrf_token_value')) {
    function csrf_token_value(): string
    {
        global $csrfToken;
        if (!empty($csrfToken)) {
            return (string)$csrfToken;
        }
        if (isset($_SESSION['csrf_token'])) {
            return (string)$_SESSION['csrf_token'];
        }
        return '';
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token_value()) . '">';
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        global $baseUrl;
        $prefix = isset($baseUrl) ? rtrim((string)$baseUrl, '/') : '';
        return $prefix . '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('route_url')) {
    function route_url(string $key, array $params = []): string
    {
        global $routes, $baseUrl;
        $prefix = isset($baseUrl) ? rtrim((string)$baseUrl, '/') : '';
        if (isset($routes[$key])) {
            $url = (string)$routes[$key];
        } else {
            $defaultMap = [
                'home' => '/',
                'dashboard' => '/dashboard',
                'login' => '/login',
                'register' => '/register',
                'logout' => '/logout',
                'forgot_password' => '/forgot-password',
                'profil' => '/profil',
                'barang_list' => '/master/barang',
                'barang_form' => '/master/barang/form',
                'barang_save' => '/master/barang/save',
                'barang_delete' => '/master/barang/delete',
                'kategori' => '/master/kategori',
                'kategori_save' => '/master/kategori/save',
                'kategori_delete' => '/master/kategori/delete',
                'users' => '/master/users',
                'users_save' => '/master/users/save',
                'users_toggle' => '/master/users/toggle',
                'audit_log' => '/master/audit-log',
                'checkout' => '/transaksi/checkout',
                'pembayaran' => '/transaksi/pembayaran',
                'riwayat' => '/transaksi/riwayat',
                'detail_nota' => '/transaksi/nota',
                'laporan_pdf' => '/transaksi/laporan/pdf',
                'nota_pdf' => '/transaksi/nota/pdf',
            ];
            $url = $prefix . ($defaultMap[$key] ?? '/' . ltrim($key, '/'));
        }

        if (!empty($params)) {
            $sep = strpos($url, '?') === false ? '?' : '&';
            $url .= $sep . http_build_query($params);
        }
        return $url;
    }
}

$pageTitle = $pageTitle ?? 'DESIL10 - Sistem Penjualan & Pembelian';
$currentUser = $currentUser ?? null;
$activeMenu = $activeMenu ?? '';
$flash = $flash ?? ($_SESSION['flash'] ?? null);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-Content-Type-Options" content="nosniff">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body>
