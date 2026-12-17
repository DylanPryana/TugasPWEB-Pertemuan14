<?php
include("../config.php");
cek_login('siswa');
$judul = "Dashboard Calon Siswa";
$root = "../";

// ambil data pendaftaran punya siswa yang login
$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($db, "SELECT pendaftaran.*, jurusan.nama AS nama_jurusan
                             FROM pendaftaran
                             JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
                             WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$dibuka = pengumuman_dibuka($db);

// hitung berkas & ambil riwayat status (kalau udah daftar)
$jml_berkas = 0;
$riwayat = null;
if ($data) {
    $jml_berkas = jumlah_berkas($db, $data['id']);

    $stmt = mysqli_prepare($db, "SELECT riwayat_status.*, users.nama AS nama_admin
                                 FROM riwayat_status
                                 LEFT JOIN users ON riwayat_status.admin_id = users.id
                                 WHERE pendaftaran_id = ?
                                 ORDER BY waktu DESC, riwayat_status.id DESC");
    mysqli_stmt_bind_param($stmt, "i", $data['id']);
    mysqli_stmt_execute($stmt);
    $riwayat = mysqli_stmt_get_result($stmt);
}
$berkas_lengkap = $jml_berkas == count($daftar_berkas);

include("../includes/header.php");
?>

<h3>Halo, <?php echo aman($_SESSION['nama']) ?>!</h3>
<p class="text-muted">Pantau tahapan pendaftaran kamu di sini.</p>

<?php if (isset($_GET['status']) && $_GET['status'] == 'biodata-sukses'): ?>
    <div class="alert alert-success">Biodata dan pilihan jurusan berhasil disimpan! Jangan lupa lengkapi <a href="berkas.php">upload berkas</a> ya.</div>
<?php endif; ?>

<div class="row g-3 mb-4 row-cols-1 row-cols-md-3 row-cols-lg-5">
    <!-- tahap 1 -->
    <div class="col">
        <div class="card langkah selesai h-100"><div class="card-body">
            <span class="nomor mb-2">1</span>
            <h6 class="fw-bold">Registrasi Akun</h6>
            <span class="badge bg-success">Selesai</span>
        </div></div>
    </div>

    <!-- tahap 2 -->
    <div class="col">
        <div class="card langkah <?php echo $data ? 'selesai' : '' ?> h-100"><div class="card-body">
            <span class="nomor mb-2">2</span>
            <h6 class="fw-bold">Biodata & Jurusan</h6>
            <?php if ($data): ?>
                <span class="badge bg-success">Sudah Diisi</span>
            <?php else: ?>
                <span class="badge bg-secondary">Belum Diisi</span><br>
                <a href="biodata.php" class="btn btn-primary btn-sm mt-2">Isi Sekarang</a>
            <?php endif; ?>
        </div></div>
    </div>

    <!-- tahap 3 -->
    <div class="col">
        <div class="card langkah <?php echo $berkas_lengkap ? 'selesai' : '' ?> h-100"><div class="card-body">
            <span class="nomor mb-2">3</span>
            <h6 class="fw-bold">Upload Berkas</h6>
            <?php if (!$data): ?>
                <span class="text-muted small">Isi biodata dulu</span>
            <?php elseif ($berkas_lengkap): ?>
                <span class="badge bg-success">Lengkap (<?php echo $jml_berkas ?>/<?php echo count($daftar_berkas) ?>)</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark"><?php echo $jml_berkas ?>/<?php echo count($daftar_berkas) ?> Berkas</span><br>
                <a href="berkas.php" class="btn btn-primary btn-sm mt-2">Upload</a>
            <?php endif; ?>
        </div></div>
    </div>

    <!-- tahap 4 -->
    <div class="col">
        <div class="card langkah <?php echo ($data && $data['status_verifikasi'] == 'terverifikasi') ? 'selesai' : '' ?> h-100"><div class="card-body">
            <span class="nomor mb-2">4</span>
            <h6 class="fw-bold">Verifikasi</h6>
            <?php if ($data): ?>
                <?php echo badge_verifikasi($data['status_verifikasi']) ?>
            <?php else: ?>
                <span class="text-muted small">-</span>
            <?php endif; ?>
        </div></div>
    </div>

    <!-- tahap 5 -->
    <div class="col">
        <div class="card langkah <?php echo ($dibuka && $data && $data['status_seleksi'] == 'diterima') ? 'selesai' : '' ?> h-100"><div class="card-body">
            <span class="nomor mb-2">5</span>
            <h6 class="fw-bold">Pengumuman</h6>
            <?php if (!$dibuka): ?>
                <span class="badge bg-secondary">Belum Diumumkan</span>
            <?php elseif ($data): ?>
                <?php echo badge_seleksi($data['status_seleksi']) ?>
            <?php else: ?>
                <span class="text-muted small">-</span>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<?php if ($data && $data['status_verifikasi'] == 'ditolak'): ?>
    <div class="alert alert-danger">
        <b>Pendaftaran kamu ditolak.</b><br>
        Catatan panitia: <?php echo aman($data['catatan_admin']) ?><br>
        Silakan perbaiki <a href="biodata.php">biodata</a> atau <a href="berkas.php">berkas</a> kamu, lalu simpan biodata lagi untuk diverifikasi ulang.
    </div>
<?php endif; ?>

<?php if ($dibuka && $data && $data['status_seleksi'] == 'diterima'): ?>
    <div class="alert alert-success">
        <b>Selamat!</b> Kamu diterima di jurusan <b><?php echo aman($data['nama_jurusan']) ?></b>.
        Silakan datang ke sekolah untuk daftar ulang dengan membawa bukti pendaftaran.
    </div>
<?php elseif ($dibuka && $data && $data['status_seleksi'] == 'tidak_diterima'): ?>
    <div class="alert alert-danger">
        Mohon maaf, kamu belum diterima di jurusan <?php echo aman($data['nama_jurusan']) ?>. Tetap semangat!
    </div>
<?php endif; ?>

<?php if ($data): ?>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Ringkasan Pendaftaran</div>
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-start">
                    <div class="foto-3x4 border rounded overflow-hidden bg-light d-flex align-items-center justify-content-center">
                        <?php if (!empty($data['foto'])): ?>
                            <img src="../lihat-foto.php?id=<?php echo $data['id'] ?>" alt="Pas foto">
                        <?php else: ?>
                            <span class="small text-muted text-center px-1">Belum ada foto</span>
                        <?php endif; ?>
                    </div>
                    <table class="table table-sm mb-3 flex-fill">
                        <tr><td width="150">No. Pendaftaran</td><td><b><?php echo aman($data['no_pendaftaran']) ?></b></td></tr>
                        <tr><td>Nama Lengkap</td><td><?php echo aman($data['nama_lengkap']) ?></td></tr>
                        <tr><td>NISN</td><td><?php echo aman($data['nisn']) ?></td></tr>
                        <tr><td>Asal Sekolah</td><td><?php echo aman($data['asal_sekolah']) ?></td></tr>
                        <tr><td>Nilai Rata-rata</td><td><?php echo $data['nilai_rata'] ?></td></tr>
                        <tr><td>Jurusan Pilihan</td><td><?php echo aman($data['nama_jurusan']) ?></td></tr>
                    </table>
                    </div>

                    <?php if ($data['status_verifikasi'] != 'terverifikasi'): ?>
                        <a href="biodata.php" class="btn btn-outline-primary btn-sm">Edit Biodata</a>
                        <a href="berkas.php" class="btn btn-outline-primary btn-sm">Kelola Berkas</a>
                    <?php endif; ?>
                    <a href="bukti.php" class="btn btn-success btn-sm">Unduh Bukti Pendaftaran</a>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Riwayat Status Pendaftaran</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr><th>Waktu</th><th>Perubahan</th><th>Catatan</th></tr>
                        </thead>
                        <tbody>
                            <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                                <tr>
                                    <td class="small text-nowrap"><?php echo date('d-m-Y H:i', strtotime($r['waktu'])) ?></td>
                                    <td class="small">
                                        <?php echo $r['status_lama'] ? nama_status($r['status_lama']) . ' &rarr; ' : '' ?>
                                        <b><?php echo nama_status($r['status_baru']) ?></b>
                                    </td>
                                    <td class="small">
                                        <?php echo aman($r['catatan']) ?: '-' ?>
                                        <?php if ($r['nama_admin']): ?>
                                            <br><span class="text-muted">oleh <?php echo aman($r['nama_admin']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include("../includes/footer.php"); ?>
