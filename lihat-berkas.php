<?php
include("config.php");

// harus login dulu (dan akunnya masih aktif)
if (!user_login()) {
    header("Location: login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

// ambil data berkas + siapa pemiliknya
$stmt = mysqli_prepare($db, "SELECT berkas.*, pendaftaran.user_id
                             FROM berkas
                             JOIN pendaftaran ON berkas.pendaftaran_id = pendaftaran.id
                             WHERE berkas.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$berkas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$berkas) {
    die("Berkas tidak ditemukan.");
}

// admin & verifikator boleh lihat semua berkas, siswa cuma boleh lihat berkas miliknya sendiri
if (!boleh('verifikasi') && $berkas['user_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    die("Kamu tidak punya akses ke berkas ini.");
}

$lokasi = $folder_upload . basename($berkas['nama_file']);
if (!file_exists($lokasi)) {
    die("File tidak ditemukan di server.");
}

// tentuin jenis file biar browser bisa nampilin langsung
$ekstensi = strtolower(pathinfo($lokasi, PATHINFO_EXTENSION));
if ($ekstensi == 'pdf') {
    $tipe = 'application/pdf';
} elseif ($ekstensi == 'png') {
    $tipe = 'image/png';
} else {
    $tipe = 'image/jpeg';
}

header("Content-Type: " . $tipe);
header("Content-Length: " . filesize($lokasi));
$nama_tampil = str_replace(['"', "\r", "\n"], '', basename($berkas['nama_asli']));
header('Content-Disposition: inline; filename="' . $nama_tampil . '"');
header("X-Content-Type-Options: nosniff");
readfile($lokasi);
exit;
?>
