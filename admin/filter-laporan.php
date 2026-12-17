<?php
// ga boleh dibuka langsung, harus lewat laporan.php / export-csv.php / laporan-pdf.php
if (!isset($db)) {
    exit;
}

// file ini dipakai bareng sama laporan.php dan export-csv.php
// biar filter di tabel laporan dan isi file CSV-nya selalu sama

$filter_verifikasi = $_GET['verifikasi'] ?? '';
$filter_seleksi = $_GET['seleksi'] ?? '';
$filter_jurusan = $_GET['jurusan'] ?? '';

$sql_laporan = "SELECT pendaftaran.*, jurusan.kode, jurusan.nama AS nama_jurusan,
                       (SELECT COUNT(*) FROM berkas WHERE berkas.pendaftaran_id = pendaftaran.id) AS jml_berkas
                FROM pendaftaran
                JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
                WHERE 1 = 1";
$tipe_laporan = "";
$param_laporan = [];

if (in_array($filter_verifikasi, ['menunggu', 'terverifikasi', 'ditolak'])) {
    $sql_laporan .= " AND status_verifikasi = ?";
    $tipe_laporan .= "s";
    $param_laporan[] = $filter_verifikasi;
}
if (in_array($filter_seleksi, ['belum', 'diterima', 'tidak_diterima'])) {
    $sql_laporan .= " AND status_seleksi = ?";
    $tipe_laporan .= "s";
    $param_laporan[] = $filter_seleksi;
}
if ($filter_jurusan != '') {
    $sql_laporan .= " AND jurusan_id = ?";
    $tipe_laporan .= "i";
    $param_laporan[] = (int) $filter_jurusan;
}
$sql_laporan .= " ORDER BY jurusan.id, pendaftaran.nilai_rata DESC";

$stmt = mysqli_prepare($db, $sql_laporan);
if ($tipe_laporan != "") {
    mysqli_stmt_bind_param($stmt, $tipe_laporan, ...$param_laporan);
}
mysqli_stmt_execute($stmt);
$data_laporan = mysqli_stmt_get_result($stmt);
?>
