<?php
include("config.php");
$judul = "Pengumuman";
$root = "";

$dibuka = pengumuman_dibuka($db);
$hasil_cari = null;
$sudah_cari = false;

// cari hasil berdasarkan nomor pendaftaran
if ($dibuka && isset($_GET['no'])) {
    $sudah_cari = true;
    $no = trim($_GET['no']);

    $stmt = mysqli_prepare($db, "SELECT pendaftaran.*, jurusan.nama AS nama_jurusan
                                 FROM pendaftaran
                                 JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
                                 WHERE no_pendaftaran = ?");
    mysqli_stmt_bind_param($stmt, "s", $no);
    mysqli_stmt_execute($stmt);
    $hasil_cari = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// daftar siswa yang diterima
if ($dibuka) {
    $sql = "SELECT pendaftaran.no_pendaftaran, pendaftaran.nama_lengkap, pendaftaran.asal_sekolah, jurusan.nama AS nama_jurusan
            FROM pendaftaran
            JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
            WHERE status_seleksi = 'diterima'
            ORDER BY jurusan.id, pendaftaran.nilai_rata DESC";
    $diterima = mysqli_query($db, $sql);
}

include("includes/header.php");
?>

<h3 class="mb-3">Pengumuman Hasil Seleksi</h3>

<?php if (!$dibuka): ?>
    <div class="alert alert-info">
        Pengumuman hasil seleksi <b>belum dibuka</b>. Silakan cek kembali nanti.
    </div>

<?php else: ?>
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-8">
                    <input type="text" name="no" class="form-control" placeholder="Masukkan nomor pendaftaran, contoh: PPDB20260001"
                           value="<?php echo aman($_GET['no'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">Cek Hasil</button>
                </div>
            </form>

            <?php if ($sudah_cari && !$hasil_cari): ?>
                <div class="alert alert-warning mt-3 mb-0">Nomor pendaftaran tidak ditemukan.</div>
            <?php elseif ($hasil_cari): ?>
                <?php if ($hasil_cari['status_seleksi'] == 'diterima'): ?>
                    <div class="alert alert-success mt-3 mb-0">
                        Selamat <b><?php echo aman($hasil_cari['nama_lengkap']) ?></b>!
                        Kamu <b>DITERIMA</b> di jurusan <b><?php echo aman($hasil_cari['nama_jurusan']) ?></b>.
                        Silakan melakukan daftar ulang di sekolah.
                    </div>
                <?php elseif ($hasil_cari['status_seleksi'] == 'tidak_diterima'): ?>
                    <div class="alert alert-danger mt-3 mb-0">
                        Mohon maaf <b><?php echo aman($hasil_cari['nama_lengkap']) ?></b>,
                        kamu <b>belum diterima</b> di jurusan <?php echo aman($hasil_cari['nama_jurusan']) ?>.
                    </div>
                <?php else: ?>
                    <div class="alert alert-secondary mt-3 mb-0">
                        Data <b><?php echo aman($hasil_cari['nama_lengkap']) ?></b> belum ikut seleksi
                        (status verifikasi: <?php echo badge_verifikasi($hasil_cari['status_verifikasi']) ?>).
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <h5>Daftar Calon Siswa yang Diterima</h5>
    <table class="table table-bordered table-striped bg-white">
        <thead class="table-primary">
            <tr>
                <th>No</th>
                <th>No. Pendaftaran</th>
                <th>Nama</th>
                <th>Asal Sekolah</th>
                <th>Jurusan</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; ?>
            <?php while ($siswa = mysqli_fetch_assoc($diterima)): ?>
                <tr>
                    <td><?php echo $no++ ?></td>
                    <td><?php echo aman($siswa['no_pendaftaran']) ?></td>
                    <td><?php echo aman($siswa['nama_lengkap']) ?></td>
                    <td><?php echo aman($siswa['asal_sekolah']) ?></td>
                    <td><?php echo aman($siswa['nama_jurusan']) ?></td>
                </tr>
            <?php endwhile; ?>
            <?php if ($no == 1): ?>
                <tr><td colspan="5" class="text-center text-muted">Belum ada data.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include("includes/footer.php"); ?>
