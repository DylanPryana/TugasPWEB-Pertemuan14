<?php
// hapus akun pengguna (cuma lewat POST + token CSRF)
include("../../config.php");
include("../../includes/users.php");
cek_akses('pengguna', "../../");
cek_csrf();

$akun = ambil_user($db, (int) ($_POST['id'] ?? 0));
if (!$akun) {
    header("Location: index.php?gagal=" . urlencode("Pengguna tidak ditemukan."));
    exit;
}

// cek aturan keamanan (akun sendiri, admin terakhir, punya data pendaftaran, dll)
$alasan = alasan_tidak_bisa_hapus($db, $akun);
if ($alasan != "") {
    header("Location: index.php?gagal=" . urlencode($alasan));
    exit;
}

$stmt = mysqli_prepare($db, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $akun['id']);
mysqli_stmt_execute($stmt);

catat_log("Menghapus akun " . $akun['email'] . " (" . nama_role($akun['role']) . ", #" . $akun['id'] . ")");
header("Location: index.php?pesan=hapus-sukses");
exit;
?>
