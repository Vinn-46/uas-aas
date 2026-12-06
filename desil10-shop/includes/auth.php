<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$session_timeout = 3600;

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', $session_timeout);
    session_name('DESIL10_SHOP_SESSION');
    session_set_cookie_params([
        'lifetime' => $session_timeout,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function require_login_admin()
{
    if (!is_logged_in()) {
        header('Location: ../login.php');
        exit;
    }
}
function require_login()
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'administrator';
}

function require_admin()
{
    if (!is_admin()) {
        header('Location: ../login.php');
        exit;
    }
}

function is_pegawai()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'pegawai';
}

function require_pegawai()
{
    if (!is_pegawai()) {
        header('Location: ../login.php');
        exit;
    }
}


