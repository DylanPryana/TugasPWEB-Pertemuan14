<?php
// bukti pendaftaran milik siswa yang sedang login, dibuat jadi PDF di server
include("../config.php");
cek_login('siswa');
include("../includes/pdf.php");

// cari pendaftaran milik akun ini (siswa ga bisa minta bukti orang lain)
$stmt = mysqli_prepare($db, "SELECT id FROM pendaftaran WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$punya = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$punya) {
    // belum isi biodata -> belum ada bukti
    header("Location: biodata.php");
    exit;
}

$unduh = isset($_GET['unduh']);
$hasil = buat_bukti_pdf($db, $punya['id'], $_SESSION['nama']);

catat_log(($unduh ? "Mengunduh" : "Membuka") . " bukti pendaftaran PDF " . $hasil['data']['no_pendaftaran']);
kirim_pdf($hasil['pdf'], 'Bukti-Pendaftaran-' . $hasil['data']['no_pendaftaran'] . '.pdf', $unduh);
