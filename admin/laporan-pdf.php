<?php
// laporan data calon peserta didik dalam bentuk PDF (pakai FPDF)
// filternya sama persis dengan halaman laporan.php
include("../config.php");
cek_akses('laporan');
include("../includes/pdf.php");
include("filter-laporan.php");

$unduh = isset($_GET['unduh']);

// ambil semua data dulu, sekalian hitung ringkasannya
$baris = [];
$jumlah = ['laki' => 0, 'perempuan' => 0, 'menunggu' => 0, 'terverifikasi' => 0, 'ditolak' => 0, 'diterima' => 0, 'tidak_diterima' => 0];
$per_jurusan = [];
while ($p = mysqli_fetch_assoc($data_laporan)) {
    $baris[] = $p;
    $jumlah[$p['jenis_kelamin'] == 'laki-laki' ? 'laki' : 'perempuan']++;
    $jumlah[$p['status_verifikasi']]++;
    if (isset($jumlah[$p['status_seleksi']])) {
        $jumlah[$p['status_seleksi']]++;
    }
    $per_jurusan[$p['kode']] = ($per_jurusan[$p['kode']] ?? 0) + 1;
}

// keterangan filter yang sedang dipakai
$nama_seleksi = ['belum' => 'Belum Diseleksi', 'diterima' => 'Diterima', 'tidak_diterima' => 'Tidak Diterima'];
$ket_jurusan = "Semua";
if ($filter_jurusan != '') {
    $stmt = mysqli_prepare($db, "SELECT kode FROM jurusan WHERE id = ?");
    $id_jurusan = (int) $filter_jurusan;
    mysqli_stmt_bind_param($stmt, "i", $id_jurusan);
    mysqli_stmt_execute($stmt);
    $j = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $ket_jurusan = $j ? $j['kode'] : "Semua";
}
$ket_filter = "Verifikasi: " . ($filter_verifikasi ? nama_status($filter_verifikasi) : "Semua")
            . "   |   Seleksi: " . ($nama_seleksi[$filter_seleksi] ?? "Semua")
            . "   |   Jurusan: " . $ket_jurusan;

// ===== bikin PDF A4 landscape =====
$pdf = new PdfNusantara('L', 'mm', 'A4');
$pdf->SetTitle('Laporan PPDB SMK Nusantara');
$pdf->SetAuthor('PPDB SMK Nusantara');
$pdf->judul = 'LAPORAN DATA CALON PESERTA DIDIK';
$pdf->dicetak_oleh = $_SESSION['nama'] . ' (' . nama_role($_SESSION['role']) . ')';
$pdf->SetMargins(10, 12, 10);
$pdf->SetAutoPageBreak(true, 16);
$pdf->AliasNbPages();
$pdf->AddPage();

// keterangan filter
$pdf->SetFont('Helvetica', '', 9);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(277, 5, teks_pdf($ket_filter), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(3);

// kotak ringkasan
$ringkasan = [
    ['Total Pendaftar', count($baris)],
    ['Laki-laki / Perempuan', $jumlah['laki'] . ' / ' . $jumlah['perempuan']],
    ['Menunggu Verifikasi', $jumlah['menunggu']],
    ['Terverifikasi', $jumlah['terverifikasi']],
    ['Ditolak', $jumlah['ditolak']],
    ['Diterima', $jumlah['diterima']],
];
$lebar_kotak = 277 / count($ringkasan);
$pdf->SetFillColor(232, 240, 248);
$pdf->SetDrawColor(180, 200, 220);
$pdf->SetFont('Helvetica', '', 8);
$pdf->SetTextColor(90, 90, 90);
foreach ($ringkasan as $r) {
    $pdf->Cell($lebar_kotak, 6, teks_pdf($r[0]), 'LTR', 0, 'C', true);
}
$pdf->Ln();
$pdf->SetFont('Helvetica', 'B', 13);
$pdf->SetTextColor(11, 79, 138);
foreach ($ringkasan as $r) {
    $pdf->Cell($lebar_kotak, 8, $r[1], 'LBR', 0, 'C', true);
}
$pdf->Ln(11);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetDrawColor(0, 0, 0);

// rekap jumlah per jurusan (dalam satu baris)
if ($per_jurusan) {
    $teks_jurusan = [];
    foreach ($per_jurusan as $kode => $n) {
        $teks_jurusan[] = $kode . ": " . $n;
    }
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->Cell(277, 5, teks_pdf("Jumlah per jurusan  -  " . implode("   ·   ", $teks_jurusan)), 0, 1);
    $pdf->Ln(2);
}

// tabel data rinci
$pdf->kolom = [
    ['No', 9, 'C'],
    ['No. Pendaftaran', 32, 'C'],
    ['NISN', 24, 'C'],
    ['Nama Lengkap', 50, 'L'],
    ['L/P', 9, 'C'],
    ['Asal Sekolah', 44, 'L'],
    ['Nilai', 14, 'C'],
    ['Jurusan', 16, 'C'],
    ['Berkas', 15, 'C'],
    ['Verifikasi', 36, 'C'],
    ['Seleksi', 28, 'C'],
];
$pdf->judul_kolom();
$pdf->ulang_kolom = true;   // mulai sekarang judul kolom ikut dicetak di halaman baru

$no = 1;
foreach ($baris as $p) {
    $pdf->baris_tabel([
        $no,
        $p['no_pendaftaran'],
        $p['nisn'],
        $p['nama_lengkap'],
        $p['jenis_kelamin'] == 'laki-laki' ? 'L' : 'P',
        $p['asal_sekolah'],
        $p['nilai_rata'],
        $p['kode'],
        $p['jml_berkas'] . '/' . count($daftar_berkas),
        nama_status($p['status_verifikasi']),
        $nama_seleksi[$p['status_seleksi']] ?? '-',
    ], $no % 2 == 0);
    $no++;
}
if (!$baris) {
    $pdf->SetFont('Helvetica', 'I', 9);
    $pdf->Cell(277, 8, 'Tidak ada data yang sesuai filter.', 1, 1, 'C');
}
$pdf->ulang_kolom = false;

catat_log(($unduh ? "Mengunduh" : "Membuka") . " laporan PDF (" . count($baris) . " data)");
kirim_pdf($pdf, 'Laporan-PPDB-' . date('Ymd-His') . '.pdf', $unduh);
