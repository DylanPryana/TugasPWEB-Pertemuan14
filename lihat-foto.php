<?php
include("config.php");

// harus login dulu (dan akunnya masih aktif)
if (!user_login()) {
    http_response_code(403);
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

// ambil nama file foto + siapa pemiliknya
$stmt = mysqli_prepare($db, "SELECT foto, user_id FROM pendaftaran WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data || empty($data['foto'])) {
    http_response_code(404);
    exit;
}

// admin & verifikator boleh lihat semua foto, siswa cuma boleh lihat fotonya sendiri
if (!boleh('verifikasi') && $data['user_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    exit;
}

$lokasi = $folder_foto . basename($data['foto']);
if (!file_exists($lokasi)) {
    http_response_code(404);
    exit;
}

$ekstensi = strtolower(pathinfo($lokasi, PATHINFO_EXTENSION));
header("Content-Type: " . ($ekstensi == 'png' ? 'image/png' : 'image/jpeg'));
header("Content-Length: " . filesize($lokasi));
header("X-Content-Type-Options: nosniff");
// jangan disimpen di cache biar foto baru langsung keliatan
header("Cache-Control: no-store");
readfile($lokasi);
exit;
?>
