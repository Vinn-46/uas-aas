<?php
// Method untuk sanitasi input
function san($teks): string{
    if($teks==null){
        return '';
    }
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function buatTokenCsrf(): string{
    if(empty($_SESSION['csrf_token'])){
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function resetTokenCsrf(): String{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function inputCsrfToken(): string{
    $token = buatTokenCsrf();
    return '<input type="hidden" name="csrf_token" value="'. san($token) .'">';
}

function cekCsrfToken($formToken): bool{
    if(empty($_SESSION['csrf_token']) || empty($formToken)){
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $formToken);
}

function simpanLog($conn, $aksi, $tabel=null, $keterangan=null, $idUser=null): void{
    if(!$conn instanceof mysqli){
        return;
    }

    $waktu = date('Y-m-d H:i:s');    

    if($idUser === null && isset($_SESSION['user']['id'])){
        $idUser = $_SESSION['user']['id'];
    }

    if(isset($_SERVER['REMOTE_ADDR'])){
        $ipAdd = $_SERVER['REMOTE_ADDR'];
    } else{
        $ipAdd = "0.0.0.0";
    }

    if(isset($_SERVER['HTTP_USER_AGENT'])){
        $browser = substr($_SERVER['HTTP_USER_AGENT'],0,255);
    } else{
        $browser = "Tidak Diketahui";
    }

    $keterangan .= "IP" . $ipAdd . "Dengan Browser" . $browser;

    try{
        $sql = "INSERT INTO audit_logs (pengguna_id,aksi,target_table,keterangan,waktu) VALUES (?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        if($stmt){
            $stmt->bind_param("issss",$idUser, $aksi, $tabel, $keterangan, $waktu);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Exception $ex){
        error_log("Gagal Menyimpan Log: " . $ex->getMessage());
    }
}

function cekBatasLogin($maksPercobaan = 5, $waktuTungguDetik = 900) {
    if (!isset($_SESSION['login_gagal'])) {
        $_SESSION['login_gagal'] = ['jumlah' => 0, 'waktu_awal' => time()];
    }

    $data = $_SESSION['login_gagal'];

    // Reset hitungan jika sudah lewat waktu tunggu (15 menit)
    if ((time() - $data['waktu_awal']) > $waktuTungguDetik) {
        $_SESSION['login_gagal'] = ['jumlah' => 0, 'waktu_awal' => time()];
        return true;
    }

    if ($data['jumlah'] >= $maksPercobaan) {
        return false; // Ditolak sementara
    }

    return true;
}

function catatLoginGagal() {
    if (!isset($_SESSION['login_gagal'])) {
        $_SESSION['login_gagal'] = ['jumlah' => 0, 'waktu_awal' => time()];
    }
    $_SESSION['login_gagal']['jumlah'] += 1;
}

function resetLoginGagal() {
    unset($_SESSION['login_gagal']);
}