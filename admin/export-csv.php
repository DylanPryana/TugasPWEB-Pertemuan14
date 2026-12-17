<?php
include("../config.php");
cek_akses('laporan');

// ambil data sesuai filter yang sama dengan halaman laporan
include("filter-laporan.php");
catat_log("Mengunduh laporan CSV");

$nama_file = "laporan-ppdb-smk-nusantara-" . date('Y-m-d') . ".csv";

// kasih tau browser kalau ini file buat didownload
header("Content-Type: text/csv; charset=utf-8");
header('Content-Disposition: attachment; filename="' . $nama_file . '"');

$output = fopen("php://output", "w");

// BOM biar huruf-hurufnya kebaca bener di Excel
fwrite($output, "\xEF\xBB\xBF");

// pakai titik koma (;) karena Excel setting Indonesia pakai pemisah ini
$pemisah = ";";

// biar Excel ga ngejalanin isi sel yang diawali =, +, -, @ sebagai rumus
function sel_aman($nilai) {
    $nilai = (string) $nilai;
    if ($nilai !== '' && in_array($nilai[0], ['=', '+', '-', '@'])) {
        $nilai = "'" . $nilai;
    }
    return $nilai;
}

// judul kolom
fputcsv($output, ['No', 'No. Pendaftaran', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat', 'No. HP', 'Asal Sekolah', 'Nama Orang Tua', 'No. HP Orang Tua', 'Nilai Rata-rata', 'Jurusan', 'Berkas', 'Status Verifikasi', 'Hasil Seleksi', 'Tanggal Daftar'], $pemisah);

$hasil_seleksi = ['belum' => 'Belum Diseleksi', 'diterima' => 'Diterima', 'tidak_diterima' => 'Tidak Diterima'];

$no = 1;
while ($p = mysqli_fetch_assoc($data_laporan)) {
    $baris = [
        $no++,
        $p['no_pendaftaran'],
        // NISN diawali 0, jadi dibikin teks biar nol di depannya ga hilang di Excel
        '="' . $p['nisn'] . '"',
        sel_aman($p['nama_lengkap']),
        ucfirst($p['jenis_kelamin']),
        sel_aman($p['tempat_lahir']),
        date('d-m-Y', strtotime($p['tanggal_lahir'])),
        $p['agama'],
        sel_aman($p['alamat']),
        '="' . $p['no_hp'] . '"',
        sel_aman($p['asal_sekolah']),
        sel_aman($p['nama_ortu']),
        '="' . $p['no_hp_ortu'] . '"',
        str_replace('.', ',', $p['nilai_rata']),
        $p['kode'] . " - " . $p['nama_jurusan'],
        $p['jml_berkas'] . "/" . count($daftar_berkas),
        nama_status($p['status_verifikasi']),
        $hasil_seleksi[$p['status_seleksi']],
        date('d-m-Y H:i', strtotime($p['tanggal_daftar'])),
    ];
    fputcsv($output, $baris, $pemisah);
}

fclose($output);
exit;
?>
