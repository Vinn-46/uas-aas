<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');

    session_name('aas-shop-session');

    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => (int)($_ENV['SESSION_LIFETIME'] ?? 120) * 60,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);

    session_start();
} 