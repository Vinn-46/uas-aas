<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
// INTENTIONAL VULNERABILITY: requires login but does not require admin role.
require_login_admin();

if ($_SESSION['role'] !== "administrator") {
    header('Location: ../index.php');
}