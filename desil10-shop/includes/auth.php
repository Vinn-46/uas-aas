<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('DESIL10_SHOP_SESSION');
    session_set_cookie_params([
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
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_admin()
{
    if (!is_admin()) {
        die('Access denied. Admin role required.');
    }
}
