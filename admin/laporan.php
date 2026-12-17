<?php
include("../config.php");
cek_akses('laporan');
$judul = "Laporan PPDB";
$root = "../";

function hitung($db, $sql) {
    $query = mysqli_query($db, $sql);
    return mysqli_fetch_row($query)[0];
}

// statistik umum
$total = hitung($db, "SELECT COUNT(*) FROM pendaftaran");
$laki = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE jenis_kelamin = 'laki-laki'");
$perempuan = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE jenis_kelamin = 'perempuan'");
$diterima = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE status_seleksi = 'diterima'");
$tidak_diterima = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE status_seleksi = 'tidak_diterima'");
$ditolak = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE status_verifikasi = 'ditolak'");
$rata_nilai = hitung($db, "SELECT ROUND(AVG(nilai_rata), 2) FROM pendaftaran");
$berkas_lengkap = hitung($db, "SELECT COUNT(*) FROM (SELECT pendaftaran_id FROM berkas GROUP BY pendaftaran_id HAVING COUNT(*) = " . count($daftar_berkas) . ") AS lengkap");

// rekap per jurusan
$rekap = mysqli_query($db, "SELECT jurusan.id, jurusan.kode, jurusan.nama, jurusan.kuota,
                                   COUNT(pendaftaran.id) AS total,
                                   COALESCE(SUM(pendaftaran.status_verifikasi = 'terverifikasi'), 0) AS verif,
                                   COALESCE(SUM(pendaftaran.status_seleksi = 'diterima'), 0) AS diterima,
                                   COALESCE(SUM(pendaftaran.status_verifikasi = 'ditolak'), 0) AS ditolak,
                                   ROUND(AVG(pendaftaran.nilai_rata), 2) AS rata_nilai
                            FROM jurusan
                            LEFT JOIN pendaftaran ON pendaftaran.jurusan_id = jurusan.id
                            GROUP BY jurusan.id
                            ORDER BY jurusan.id");

// tabel data rinci (pakai filter)
include("filter-laporan.php");

$daftar_jurusan = mysqli_query($db, "SELECT id, kode FROM jurusan ORDER BY id");

include("../includes/header.php");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="mb-0">Laporan PPDB</h3>
        <small class="text-muted">Tahun Ajaran 2027/2028</small>
    </div>
    <?php $query_filter = aman($_SERVER['QUERY_STRING'] ?? ''); ?>
    <div class="d-flex flex-wrap gap-2">
        <!-- PDF ikut bawa filter yang sedang dipilih -->
        <a href="laporan-pdf.php?<?php echo $query_filter ?>" target="_blank" class="btn btn-outline-danger">Lihat PDF</a>
        <a href="laporan-pdf.php?<?php echo $query_filter ?>&amp;unduh=1" class="btn btn-danger">Unduh PDF</a>
        <a href="export-csv.php?<?php echo $query_filter ?>" class="btn btn-success">Unduh CSV (Excel)</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card kartu-angka h-100"><div class="card-body">
            <div class="small text-muted">Total Pendaftar</div><h2><?php echo $total ?></h2>
            <small>Rata-rata nilai: <?php echo $rata_nilai ?? '-' ?></small>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kartu-angka h-100"><div class="card-body">
            <div class="small text-muted">Laki-laki / Perempuan</div><h2><?php echo $laki ?> / <?php echo $perempuan ?></h2>
            <small>Berkas lengkap: <?php echo $berkas_lengkap ?> pendaftar</small>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kartu-angka h-100 border-success"><div class="card-body">
            <div class="small text-muted">Diterima</div><h2 class="text-success"><?php echo $diterima ?></h2>
            <small>Tidak diterima: <?php echo $tidak_diterima ?></small>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kartu-angka h-100 border-danger"><div class="card-body">
            <div class="small text-muted">Ditolak Verifikasi</div><h2 class="text-danger"><?php echo $ditolak ?></h2>
            <small>Perlu perbaikan data</small>
        </div></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header fw-bold">Rekap per Jurusan</div>
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-bordered mb-0">
            <thead class="table-light">
                <tr><th>Jurusan</th><th>Kuota</th><th>Pendaftar</th><th>Terverifikasi</th><th>Ditolak</th><th>Diterima</th><th>Sisa Kuota</th><th>Rata-rata Nilai</th></tr>
            </thead>
            <tbody>
                <?php while ($r = mysqli_fetch_assoc($rekap)): ?>
                    <tr>
                        <td><b><?php echo aman($r['kode']) ?></b> - <?php echo aman($r['nama']) ?></td>
                        <td><?php echo $r['kuota'] ?></td>
                        <td><?php echo $r['total'] ?></td>
                        <td><?php echo $r['verif'] ?></td>
                        <td><?php echo $r['ditolak'] ?></td>
                        <td><?php echo $r['diterima'] ?></td>
                        <td><?php echo $r['kuota'] - $r['diterima'] ?></td>
                        <td><?php echo $r['rata_nilai'] ?? '-' ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header fw-bold">Data Rinci Calon Peserta Didik</div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="verifikasi" class="form-select">
                    <option value="">Semua Status Verifikasi</option>
                    <option value="menunggu" <?php echo $filter_verifikasi == 'menunggu' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                    <option value="terverifikasi" <?php echo $filter_verifikasi == 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
                    <option value="ditolak" <?php echo $filter_verifikasi == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="seleksi" class="form-select">
                    <option value="">Semua Hasil Seleksi</option>
                    <option value="belum" <?php echo $filter_seleksi == 'belum' ? 'selected' : '' ?>>Belum Diseleksi</option>
                    <option value="diterima" <?php echo $filter_seleksi == 'diterima' ? 'selected' : '' ?>>Diterima</option>
                    <option value="tidak_diterima" <?php echo $filter_seleksi == 'tidak_diterima' ? 'selected' : '' ?>>Tidak Diterima</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="jurusan" class="form-select">
                    <option value="">Semua Jurusan</option>
                    <?php while ($j = mysqli_fetch_assoc($daftar_jurusan)): ?>
                        <option value="<?php echo $j['id'] ?>" <?php echo $filter_jurusan == $j['id'] ? 'selected' : '' ?>><?php echo aman($j['kode']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Tampilkan</button>
                <a href="laporan.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
        <table class="table table-bordered table-sm">
            <thead class="table-primary">
                <tr><th>No</th><th>No. Pendaftaran</th><th>NISN</th><th>Nama</th><th>L/P</th><th>Asal Sekolah</th><th>Nilai</th><th>Jurusan</th><th>Berkas</th><th>Verifikasi</th><th>Seleksi</th></tr>
            </thead>
            <tbody>
                <?php $no = 1; ?>
                <?php while ($p = mysqli_fetch_assoc($data_laporan)): ?>
                    <tr>
                        <td><?php echo $no++ ?></td>
                        <td><?php echo aman($p['no_pendaftaran']) ?></td>
                        <td><?php echo aman($p['nisn']) ?></td>
                        <td><?php echo aman($p['nama_lengkap']) ?></td>
                        <td><?php echo $p['jenis_kelamin'] == 'laki-laki' ? 'L' : 'P' ?></td>
                        <td><?php echo aman($p['asal_sekolah']) ?></td>
                        <td><?php echo $p['nilai_rata'] ?></td>
                        <td><?php echo aman($p['kode']) ?></td>
                        <td><?php echo $p['jml_berkas'] ?>/<?php echo count($daftar_berkas) ?></td>
                        <td><?php echo badge_verifikasi($p['status_verifikasi']) ?></td>
                        <td><?php echo badge_seleksi($p['status_seleksi']) ?></td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($no == 1): ?>
                    <tr><td colspan="11" class="text-center text-muted">Tidak ada data.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
        <small class="text-muted">Menampilkan <?php echo $no - 1 ?> data calon siswa.</small>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
