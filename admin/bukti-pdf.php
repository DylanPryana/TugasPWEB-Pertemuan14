<?php
// staf (admin/verifikator) bisa membuka bukti pendaftaran siswa mana pun
include("../config.php");
cek_akses('verifikasi');
include("../includes/pdf.php");

$id = (int) ($_GET['id'] ?? 0);
$hasil = buat_bukti_pdf($db, $id, $_SESSION['nama'] . ' (' . nama_role($_SESSION['role']) . ')');
if (!$hasil) {
    header("Location: pendaftar.php");
    exit;
}

$unduh = isset($_GET['unduh']);
catat_log(($unduh ? "Mengunduh" : "Membuka") . " bukti pendaftaran PDF " . $hasil['data']['no_pendaftaran']);
kirim_pdf($hasil['pdf'], 'Bukti-Pendaftaran-' . $hasil['data']['no_pendaftaran'] . '.pdf', $unduh);
