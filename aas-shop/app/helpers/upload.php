<?php
function uploadGambarAman($fileInput, $folderTujuan) {
    // 1. Pastikan tidak ada error upload
    if (!isset($fileInput['error']) || $fileInput['error'] !== UPLOAD_ERR_OK) {
        return ['sukses' => false, 'pesan' => 'Upload file gagal.'];
    }

    // 2. Batasi ukuran maksimal (contoh: 2 MB)
    $maksUkuran = 2 * 1024 * 1024;
    if ($fileInput['size'] > $maksUkuran) {
        return ['sukses' => false, 'pesan' => 'Ukuran file maksimal 2 MB.'];
    }

    // 3. Cek tipe MIME asli dari isi file (bukan dari nama file)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeAsli = finfo_file($finfo, $fileInput['tmp_name']);
    finfo_close($finfo);

    $ekstensiDiizinkan = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($ekstensiDiizinkan[$mimeAsli])) {
        return ['sukses' => false, 'pesan' => 'Format file harus JPG, PNG, atau WEBP.'];
    }

    // 4. Pastikan file benar-benar gambar valid
    if (getimagesize($fileInput['tmp_name']) === false) {
        return ['sukses' => false, 'pesan' => 'File bukan gambar yang valid.'];
    }

    // 5. Buat nama file acak agar aman dari Path Traversal
    $namaBaru = bin2hex(random_bytes(16)) . '.' . $ekstensiDiizinkan[$mimeAsli];

    if (!is_dir($folderTujuan)) {
        mkdir($folderTujuan, 0750, true);
    }

    $pathTujuan = rtrim($folderTujuan, '/') . '/' . $namaBaru;
    if (!move_uploaded_file($fileInput['tmp_name'], $pathTujuan)) {
        return ['sukses' => false, 'pesan' => 'Gagal menyimpan file.'];
    }

    return ['sukses' => true, 'nama_file' => $namaBaru];
}