<?php
require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

function getDBConnection(): mysqli {
    static $conn = null;

    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try{
            $conn = new mysqli(
                $_ENV['DB_HOST'],
                $_ENV['DB_USERNAME'],
                $_ENV['DB_PASSWORD'] ?? '',
                $_ENV['DB_DATABASE'],
                (int)($_ENV['DB_PORT'] ?? 3306)
            );
    
            $conn->set_charset('utf8mb4');
        } catch (Exception $ex){
            error_log("Koneksi DB Error: " . $ex->getMessage());
            header('Location: /AAS/uas-aas/desil10-shop/public/500.php');
        }
    }

    return $conn;
}