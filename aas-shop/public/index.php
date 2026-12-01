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