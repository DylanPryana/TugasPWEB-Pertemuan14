<?php
// aktifkan / nonaktifkan akun (cuma lewat POST + token CSRF)
include("../../config.php");
include("../../includes/users.php");
cek_akses('pengguna', "../../");
cek_csrf();

$akun = ambil_user($db, (int) ($_POST['id'] ?? 0));
if (!$akun) {
    header("Location: index.php?gagal=" . urlencode("Pengguna tidak ditemukan."));
    exit;
}

if ($akun['is_active'] == 1) {
    // mau dinonaktifkan -> cek aturannya dulu
    $alasan = alasan_tidak_bisa_nonaktif($db, $akun);
    if ($alasan != "") {
        header("Location: index.php?gagal=" . urlencode($alasan));
        exit;
    }
    $status_baru = 0;
} else {
    $status_baru = 1;
}

$stmt = mysqli_prepare($db, "UPDATE users SET is_active = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ii", $status_baru, $akun['id']);
mysqli_stmt_execute($stmt);

catat_log(($status_baru ? "Mengaktifkan" : "Menonaktifkan") . " akun " . $akun['email'] . " (#" . $akun['id'] . ")");
header("Location: index.php?pesan=" . ($status_baru ? "aktif-sukses" : "nonaktif-sukses"));
exit;
?>
