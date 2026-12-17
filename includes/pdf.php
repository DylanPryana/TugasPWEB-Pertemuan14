<?php
// =====================================================
// bagian PDF yang dipakai bareng (laporan & bukti pendaftaran)
// library: FPDF (libs/fpdf), PDF dibuat di server, bukan di browser
// =====================================================
require_once(__DIR__ . "/../libs/fpdf/fpdf.php");

class PdfNusantara extends FPDF {
    public $judul = "";           // judul dokumen di bawah kop
    public $kolom = [];           // kolom tabel: [label, lebar, rata]
    public $ulang_kolom = false;  // true = judul kolom dicetak lagi di halaman baru
    public $dicetak_oleh = "";

    // kop sekolah, otomatis muncul di setiap halaman
    function Header() {
        $lebar = $this->GetPageWidth() - $this->lMargin - $this->rMargin;

        $this->SetTextColor(11, 79, 138);
        $this->SetFont('Helvetica', 'B', 15);
        $this->Cell($lebar, 7, 'SMK NUSANTARA', 0, 1, 'C');
        $this->SetTextColor(60, 60, 60);
        $this->SetFont('Helvetica', '', 9);
        $this->Cell($lebar, 5, teks_pdf('Penerimaan Peserta Didik Baru (PPDB) Online - Tahun Ajaran 2027/2028'), 0, 1, 'C');
        $this->Cell($lebar, 5, teks_pdf('Jl. Pendidikan No. 17, Surabaya · ppdb@smknusantara.sch.id'), 0, 1, 'C');

        // garis dobel di bawah kop
        $y = $this->GetY() + 2;
        $this->SetDrawColor(11, 79, 138);
        $this->SetLineWidth(0.8);
        $this->Line($this->lMargin, $y, $this->lMargin + $lebar, $y);
        $this->SetLineWidth(0.2);
        $this->Line($this->lMargin, $y + 1.2, $this->lMargin + $lebar, $y + 1.2);
        $this->SetDrawColor(0, 0, 0);
        $this->SetTextColor(0, 0, 0);
        $this->SetY($y + 5);

        if ($this->judul != "") {
            $this->SetFont('Helvetica', 'B', 12);
            $this->Cell($lebar, 7, teks_pdf($this->judul), 0, 1, 'C');
            $this->Ln(2);
        }

        // tabel panjang yang lanjut ke halaman berikutnya -> judul kolomnya ditulis lagi
        if ($this->ulang_kolom) {
            $this->judul_kolom();
        }
    }

    // keterangan cetak + nomor halaman di bawah
    function Footer() {
        $this->SetY(-13);
        $lebar = $this->GetPageWidth() - $this->lMargin - $this->rMargin;
        $this->SetDrawColor(200, 200, 200);
        $this->Line($this->lMargin, $this->GetY(), $this->lMargin + $lebar, $this->GetY());
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(110, 110, 110);
        $kiri = 'Dicetak ' . date('d-m-Y H:i') . ' WIB' . ($this->dicetak_oleh ? ' oleh ' . $this->dicetak_oleh : '');
        $this->Cell($lebar / 2, 7, teks_pdf($kiri), 0, 0, 'L');
        $this->Cell($lebar / 2, 7, 'Halaman ' . $this->PageNo() . ' dari {nb}', 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(0, 0, 0);
    }

    // baris judul kolom tabel (warna biru, tulisan putih)
    function judul_kolom() {
        $this->SetFont('Helvetica', 'B', 8.5);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        foreach ($this->kolom as $k) {
            $this->Cell($k[1], 7, teks_pdf($k[0]), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
    }

    // satu baris data tabel, warnanya selang-seling biar gampang dibaca
    function baris_tabel($isi, $zebra = false) {
        $this->SetFont('Helvetica', '', 8.5);
        $this->SetFillColor(238, 244, 250);
        foreach ($this->kolom as $i => $k) {
            $this->Cell($k[1], 6.5, potong_pdf($this, $isi[$i], $k[1]), 1, 0, $k[2], $zebra);
        }
        $this->Ln();
    }

    // baris "label : isi" buat bukti pendaftaran
    function baris_info($label, $isi, $lebar_label, $lebar_isi, $tebal = false) {
        $this->SetFont('Helvetica', '', 9.5);
        $this->SetTextColor(100, 100, 100);
        $this->Cell($lebar_label, 6.5, teks_pdf($label), 'B', 0);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Helvetica', $tebal ? 'B' : '', 9.5);
        $this->Cell($lebar_isi, 6.5, potong_pdf($this, $isi, $lebar_isi), 'B', 1);
    }
}

// FPDF bawaan belum bisa UTF-8, jadi hurufnya diubah ke windows-1252 dulu
function teks_pdf($teks) {
    $teks = (string) $teks;
    $hasil = @iconv('UTF-8', 'windows-1252//TRANSLIT', $teks);
    return $hasil === false ? $teks : $hasil;
}

// teks kepanjangan dipotong + dikasih "..." biar ga keluar dari kotak tabel
function potong_pdf($pdf, $teks, $lebar) {
    $teks = teks_pdf($teks);
    $maks = $lebar - 2;
    if ($pdf->GetStringWidth($teks) <= $maks) {
        return $teks;
    }
    while ($teks != '' && $pdf->GetStringWidth($teks . '...') > $maks) {
        $teks = substr($teks, 0, -1);
    }
    return $teks . '...';
}

// pasang pas foto di PDF, ukurannya dijaga biar ga gepeng
// kalau format fotonya ga bisa dibaca FPDF, diubah dulu ke JPG pakai GD
function foto_pdf($pdf, $file, $x, $y, $w, $h) {
    $pdf->SetDrawColor(180, 180, 180);
    $pdf->Rect($x, $y, $w, $h);
    $pdf->SetDrawColor(0, 0, 0);

    $info = ($file && is_file($file)) ? @getimagesize($file) : false;
    if ($info) {
        // hitung ukuran yang pas di dalam kotak 3x4
        $skala = min($w / $info[0], $h / $info[1]);
        $lebar = $info[0] * $skala;
        $tinggi = $info[1] * $skala;
        $px = $x + ($w - $lebar) / 2;
        $py = $y + ($h - $tinggi) / 2;
        $tipe = $info[2] == IMAGETYPE_PNG ? 'PNG' : 'JPG';

        try {
            $pdf->Image($file, $px, $py, $lebar, $tinggi, $tipe);
            return;
        } catch (Exception $e) {
            // contoh: PNG 16-bit / interlace -> coba ubah ke JPG
            if (function_exists('imagecreatefromstring')) {
                $gambar = @imagecreatefromstring(file_get_contents($file));
                if ($gambar) {
                    $sementara = tempnam(sys_get_temp_dir(), 'foto') . '.jpg';
                    imagejpeg($gambar, $sementara, 90);
                    imagedestroy($gambar);
                    $pdf->Image($sementara, $px, $py, $lebar, $tinggi, 'JPG');
                    @unlink($sementara);
                    return;
                }
            }
        }
    }

    // ga ada foto -> tulis keterangan di kotaknya
    $pdf->SetXY($x, $y + $h / 2 - 3);
    $pdf->SetFont('Helvetica', 'I', 8);
    $pdf->SetTextColor(150, 150, 150);
    $pdf->Cell($w, 6, 'Pas Foto 3x4', 0, 0, 'C');
    $pdf->SetTextColor(0, 0, 0);
}

// kotak kecil hijau berisi centang (sudah ada) atau merah berisi silang (belum ada)
function tanda_cek($pdf, $x, $y, $ada) {
    if ($ada) {
        $pdf->SetFillColor(25, 135, 84);
    } else {
        $pdf->SetFillColor(220, 53, 69);
    }
    $pdf->Rect($x, $y, 4, 4, 'F');
    $pdf->SetDrawColor(255, 255, 255);
    $pdf->SetLineWidth(0.5);
    if ($ada) {
        $pdf->Line($x + 0.8, $y + 2.1, $x + 1.7, $y + 3.0);
        $pdf->Line($x + 1.7, $y + 3.0, $x + 3.3, $y + 1.0);
    } else {
        $pdf->Line($x + 1, $y + 1, $x + 3, $y + 3);
        $pdf->Line($x + 3, $y + 1, $x + 1, $y + 3);
    }
    $pdf->SetLineWidth(0.2);
    $pdf->SetDrawColor(0, 0, 0);
}

// kirim PDF ke browser: dibuka di tab (I) atau langsung diunduh (D)
function kirim_pdf($pdf, $nama_file, $unduh) {
    if (ob_get_length()) {
        ob_end_clean();
    }
    $pdf->Output($unduh ? 'D' : 'I', $nama_file);
    exit;
}

// =====================================================
// bukti pendaftaran (dipakai siswa/bukti-pdf.php dan admin/bukti-pdf.php)
// =====================================================
function buat_bukti_pdf($db, $pendaftaran_id, $dicetak_oleh) {
    global $daftar_berkas, $folder_foto;

    $stmt = mysqli_prepare($db, "SELECT pendaftaran.*, jurusan.kode, jurusan.nama AS nama_jurusan, users.email
                                 FROM pendaftaran
                                 JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
                                 JOIN users ON pendaftaran.user_id = users.id
                                 WHERE pendaftaran.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $pendaftaran_id);
    mysqli_stmt_execute($stmt);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$p) {
        return null;
    }

    $stmt = mysqli_prepare($db, "SELECT jenis, tanggal_upload FROM berkas WHERE pendaftaran_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $pendaftaran_id);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $berkas = [];
    while ($b = mysqli_fetch_assoc($hasil)) {
        $berkas[$b['jenis']] = $b['tanggal_upload'];
    }

    $pdf = new PdfNusantara('P', 'mm', 'A4');
    $pdf->SetTitle(teks_pdf('Bukti Pendaftaran ' . $p['no_pendaftaran']));
    $pdf->SetAuthor('PPDB SMK Nusantara');
    $pdf->judul = 'BUKTI PENDAFTARAN CALON PESERTA DIDIK';
    $pdf->dicetak_oleh = $dicetak_oleh;
    $pdf->SetMargins(18, 15, 18);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $lebar = 174;

    // kotak nomor pendaftaran
    $pdf->SetFillColor(232, 240, 248);
    $pdf->SetDrawColor(11, 79, 138);
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->SetTextColor(90, 90, 90);
    $pdf->Cell($lebar, 6, 'NOMOR PENDAFTARAN', 'LTR', 1, 'C', true);
    $pdf->SetFont('Helvetica', 'B', 18);
    $pdf->SetTextColor(11, 79, 138);
    $pdf->Cell($lebar, 10, teks_pdf($p['no_pendaftaran']), 'LBR', 1, 'C', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Ln(5);

    // data diri (kiri) + pas foto (kanan)
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell($lebar, 6, 'A. DATA CALON PESERTA DIDIK', 0, 1);
    $y_foto = $pdf->GetY();
    $tgl_lahir = date('d-m-Y', strtotime($p['tanggal_lahir']));
    $pdf->baris_info('Nama Lengkap', $p['nama_lengkap'], 42, 95, true);
    $pdf->baris_info('NISN', $p['nisn'], 42, 95);
    $pdf->baris_info('Jenis Kelamin', ucfirst($p['jenis_kelamin']), 42, 95);
    $pdf->baris_info('Tempat, Tgl Lahir', $p['tempat_lahir'] . ', ' . $tgl_lahir, 42, 95);
    $pdf->baris_info('Agama', $p['agama'], 42, 95);
    $pdf->baris_info('Asal Sekolah', $p['asal_sekolah'], 42, 95);
    $pdf->baris_info('No. HP', $p['no_hp'], 42, 95);
    $pdf->baris_info('Email', $p['email'], 42, 95);
    $pdf->baris_info('Alamat', $p['alamat'], 42, 95);
    $pdf->baris_info('Orang Tua / Wali', $p['nama_ortu'] . ' (' . $p['no_hp_ortu'] . ')', 42, 95);
    $y_selesai = $pdf->GetY();

    $file_foto = !empty($p['foto']) ? $folder_foto . $p['foto'] : '';
    foto_pdf($pdf, $file_foto, 18 + $lebar - 32, $y_foto + 1, 30, 40);
    $pdf->SetY($y_selesai + 6);

    // informasi pendaftaran
    $dibuka = pengumuman_dibuka($db);
    $hasil_seleksi = ['belum' => 'Belum Diumumkan', 'diterima' => 'DITERIMA', 'tidak_diterima' => 'Tidak Diterima'];
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell($lebar, 6, 'B. INFORMASI PENDAFTARAN', 0, 1);
    $pdf->baris_info('Jurusan Pilihan', $p['kode'] . ' - ' . $p['nama_jurusan'], 55, 119, true);
    $pdf->baris_info('Nilai Rata-rata Rapor', $p['nilai_rata'], 55, 119);
    $pdf->baris_info('Tanggal Pendaftaran', date('d-m-Y H:i', strtotime($p['tanggal_daftar'])) . ' WIB', 55, 119);
    $pdf->baris_info('Status Verifikasi', nama_status($p['status_verifikasi']), 55, 119, true);
    $pdf->baris_info('Hasil Seleksi', $dibuka ? $hasil_seleksi[$p['status_seleksi']] : 'Belum Diumumkan', 55, 119, true);
    $pdf->Ln(6);

    // kelengkapan berkas, tanda centang/silang digambar sendiri pakai garis
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell($lebar, 6, 'C. KELENGKAPAN BERKAS', 0, 1);
    $daftar_cek = ['foto' => 'Pas Foto 3x4'] + $daftar_berkas;
    foreach ($daftar_cek as $jenis => $nama) {
        $ada = $jenis == 'foto' ? !empty($p['foto']) : isset($berkas[$jenis]);
        tanda_cek($pdf, $pdf->GetX() + 1.5, $pdf->GetY() + 1.25, $ada);
        $pdf->Cell(8, 6.5, '', 0, 0);
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->Cell(59, 6.5, teks_pdf($nama), 0, 0);
        $pdf->SetFont('Helvetica', 'I', 9);
        $pdf->SetTextColor($ada ? 100 : 200, $ada ? 100 : 50, $ada ? 100 : 50);
        $keterangan = $ada ? 'Sudah diunggah' : 'Belum diunggah';
        if ($ada && $jenis != 'foto') {
            $keterangan .= ' (' . date('d-m-Y', strtotime($berkas[$jenis])) . ')';
        }
        $pdf->Cell(107, 6.5, teks_pdf($keterangan), 0, 1);
        $pdf->SetTextColor(0, 0, 0);
    }
    $pdf->Ln(6);

    // catatan + tanda tangan panitia
    $y = $pdf->GetY();
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->Cell(100, 5, 'Catatan:', 0, 1);
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->MultiCell(100, 4.5, teks_pdf("1. Simpan bukti ini sampai proses PPDB selesai.\n2. Bawa bukti ini beserta berkas asli saat daftar ulang (21 - 30 April 2027).\n3. Hasil seleksi dapat dicek di menu Pengumuman pada website PPDB."));
    $pdf->SetXY(18 + 115, $y);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->Cell(59, 5, teks_pdf('Surabaya, ' . date('d-m-Y')), 0, 2, 'C');
    $pdf->Cell(59, 5, 'Panitia PPDB SMK Nusantara', 0, 2, 'C');
    $pdf->Ln(16);
    $pdf->SetX(18 + 115);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->Cell(59, 5, '( ........................................ )', 0, 1, 'C');

    return ['pdf' => $pdf, 'data' => $p];
}
?>
