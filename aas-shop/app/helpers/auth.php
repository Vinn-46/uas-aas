<?php

    function cekLogin(int $timeout = 1800): void{
        if(!isset($_SESSION['user']['id'])){
            header('Location: /aas-shop/public/login.php');
            exit;
        }

        if(isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)){
            $_SESSION = [];
            session_destroy();
            header('Location: /aas-shop/public/login.php?timeout=1');
            exit;
        }

        $_SESSION['last_activity'] = time();
    }

    function cekRoleUser($roleDiizinkan): void{
        cekLogin();

        if($_SESSION['user']['role'] !== $roleDiizinkan){
            global $conn;
            if(isset($conn)){
                simpanLog($conn,'AKSES DITOLAK', null, null, "Percobaan Akses Halaman Tanpa Hak Akses " . $roleDiizinkan);
            }
            http_response_code(403);
            die('403 Forbidden: Anda tidak memiliki hak akses untuk halaman ini!');
        }
    }

    function cekSudahLogin(){
        if(isset($_SESSION['user']['id'])){
            if($_SESSION['user']['role']==='admin'){
                $tujuan = 'admin/dashboard.php';
            }else{
                $tujuan = 'index.php';
            }
            header('Location: /aas-shop/public/' . $tujuan);
            exit;
        }
    }
?>