<?php
include("../config.php");
cek_akses('verifikasi');
$judul = "Detail Pendaftar";
$root = "../";

if (!isset($_GET['id'])) {
    header("Location: pendaftar.php");
    exit;
}
$id = (int) $_GET['id'];
$error = "";

// proses verifikasi
if (isset($_POST['verifikasi'])) {
    cek_csrf();
    $status = $_POST['status_verifikasi'];
    $catatan = trim($_POST['catatan_admin']);

    // ambil status sekarang buat dicatat di riwayat
    $stmt = mysqli_prepare($db, "SELECT status_verifikasi, foto FROM pendaftaran WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $sekarang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$sekarang || !in_array($status, ['menunggu', 'terverifikasi', 'ditolak'])) {
        $error = "Status tidak valid!";
    } elseif ($status == 'ditolak' && $catatan == "") {
        $error = "Kalau ditolak, isi catatan alasannya biar siswa tahu apa yang harus diperbaiki.";
    } elseif ($status == 'terverifikasi' && empty($sekarang['foto'])) {
        $error = "Pendaftar belum mengupload pas foto, belum bisa diverifikasi.";
    } elseif ($status == 'terverifikasi' && jumlah_berkas($db, $id) < count($daftar_berkas)) {
        $error = "Berkas belum lengkap, pendaftar belum bisa diverifikasi. Tolak dulu dengan catatan berkas yang kurang.";
    } else {
        // kalau status bukan terverifikasi, hasil seleksi di-reset
        if ($status == 'terverifikasi') {
            $sql = "UPDATE pendaftaran SET status_verifikasi = ?, catatan_admin = ? WHERE id = ?";
        } else {
            $sql = "UPDATE pendaftaran SET status_verifikasi = ?, catatan_admin = ?, status_seleksi = 'belum' WHERE id = ?";
        }
        $stmt = mysqli_prepare($db, $sql);
        mysqli_stmt_bind_param($stmt, "ssi", $status, $catatan, $id);
        mysqli_stmt_execute($stmt);

        // simpan ke riwayat (status lama -> status baru)
        catat_riwayat($db, $id, $sekarang['status_verifikasi'], $status, $catatan, $_SESSION['user_id']);

        // dan ke log aktivitas
        catat_log("Mengubah status pendaftar #" . $id . ": " . nama_status($sekarang['status_verifikasi']) . " -> " . nama_status($status));

        header("Location: detail.php?id=" . $id . "&pesan=sukses");
        exit;
    }
}

// ambil data pendaftar
$stmt = mysqli_prepare($db, "SELECT pendaftaran.*, jurusan.kode, jurusan.nama AS nama_jurusan, users.email
                             FROM pendaftaran
                             JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
                             JOIN users ON pendaftaran.user_id = users.id
                             WHERE pendaftaran.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$p) {
    die("Data tidak ditemukan...");
}

// berkas milik pendaftar ini
$stmt = mysqli_prepare($db, "SELECT * FROM berkas WHERE pendaftaran_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$berkas = [];
while ($b = mysqli_fetch_assoc($hasil)) {
    $berkas[$b['jenis']] = $b;
}

// riwayat status
$stmt = mysqli_prepare($db, "SELECT riwayat_status.*, users.nama AS nama_admin
                             FROM riwayat_status
                             LEFT JOIN users ON riwayat_status.admin_id = users.id
                             WHERE pendaftaran_id = ?
                             ORDER BY waktu DESC, riwayat_status.id DESC");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$riwayat = mysqli_stmt_get_result($stmt);

include("../includes/header.php");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="mb-0">Detail Pendaftar</h3>
    <div>
        <a href="bukti-pdf.php?id=<?php echo $p['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Bukti PDF</a>
        <a href="bukti-pdf.php?id=<?php echo $p['id'] ?>&amp;unduh=1" class="btn btn-primary btn-sm">Unduh Bukti PDF</a>
    </div>
</div>

<?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'sukses'): ?>
    <div class="alert alert-success">Status verifikasi berhasil disimpan!</div>
<?php endif; ?>
<?php if ($error != ""): ?>
    <div class="alert alert-danger"><?php echo $error ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header fw-bold"><?php echo aman($p['no_pendaftaran']) ?> - <?php echo aman($p['nama_lengkap']) ?></div>
            <div class="card-body">
                <div class="mb-3 d-flex gap-3 align-items-end">
                    <div class="foto-3x4 border rounded overflow-hidden bg-light d-flex align-items-center justify-content-center">
                        <?php if (!empty($p['foto'])): ?>
                            <a href="../lihat-foto.php?id=<?php echo $p['id'] ?>" target="_blank"><img src="../lihat-foto.php?id=<?php echo $p['id'] ?>" alt="Pas foto"></a>
                        <?php else: ?>
                            <span class="small text-danger text-center px-1">Belum ada pas foto</span>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted">Pas foto 3x4<?php echo !empty($p['foto']) ? ' (klik untuk memperbesar)' : '' ?></small>
                </div>
                <table class="table table-sm">
                    <tr><td width="200">NISN</td><td><?php echo aman($p['nisn']) ?></td></tr>
                    <tr><td>Nama Lengkap</td><td><?php echo aman($p['nama_lengkap']) ?></td></tr>
                    <tr><td>Tempat, Tgl Lahir</td><td><?php echo aman($p['tempat_lahir']) ?>, <?php echo date('d-m-Y', strtotime($p['tanggal_lahir'])) ?></td></tr>
                    <tr><td>Jenis Kelamin</td><td><?php echo ucfirst($p['jenis_kelamin']) ?></td></tr>
                    <tr><td>Agama</td><td><?php echo aman($p['agama']) ?></td></tr>
                    <tr><td>Alamat</td><td><?php echo aman($p['alamat']) ?></td></tr>
                    <tr><td>No. HP</td><td><?php echo aman($p['no_hp']) ?></td></tr>
                    <tr><td>Email</td><td><?php echo aman($p['email']) ?></td></tr>
                    <tr><td>Asal Sekolah</td><td><?php echo aman($p['asal_sekolah']) ?></td></tr>
                    <tr><td>Orang Tua / Wali</td><td><?php echo aman($p['nama_ortu']) ?> (<?php echo aman($p['no_hp_ortu']) ?>)</td></tr>
                    <tr><td>Nilai Rata-rata</td><td><b><?php echo $p['nilai_rata'] ?></b></td></tr>
                    <tr><td>Jurusan Pilihan</td><td><?php echo aman($p['kode'] . " - " . $p['nama_jurusan']) ?></td></tr>
                    <tr><td>Tanggal Daftar</td><td><?php echo date('d-m-Y H:i', strtotime($p['tanggal_daftar'])) ?></td></tr>
                    <tr><td>Status Seleksi</td><td><?php echo badge_seleksi($p['status_seleksi']) ?></td></tr>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header fw-bold">Berkas Persyaratan (<?php echo count($berkas) ?>/<?php echo count($daftar_berkas) ?>)</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($daftar_berkas as $kode => $nama): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><?php echo $nama ?></span>
                        <?php if (isset($berkas[$kode])): ?>
                            <a href="../lihat-berkas.php?id=<?php echo $berkas[$kode]['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat File</a>
                        <?php else: ?>
                            <span class="badge bg-danger">Belum Diupload</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="card mt-3">
            <div class="card-header fw-bold">Riwayat Status</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Waktu</th><th>Perubahan</th><th>Catatan</th><th>Oleh</th></tr></thead>
                    <tbody>
                        <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                            <tr>
                                <td class="small text-nowrap"><?php echo date('d-m-Y H:i', strtotime($r['waktu'])) ?></td>
                                <td class="small"><?php echo $r['status_lama'] ? nama_status($r['status_lama']) . ' &rarr; ' : '' ?><b><?php echo nama_status($r['status_baru']) ?></b></td>
                                <td class="small"><?php echo aman($r['catatan']) ?: '-' ?></td>
                                <td class="small"><?php echo $r['nama_admin'] ? aman($r['nama_admin']) : 'Calon siswa' ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header fw-bold">Verifikasi Data</div>
            <div class="card-body">
                <p>Status sekarang: <?php echo badge_verifikasi($p['status_verifikasi']) ?></p>
                <form method="POST">
            <?php echo input_csrf() ?>
                    <div class="mb-3">
                        <label class="form-label">Ubah Status</label>
                        <select name="status_verifikasi" class="form-select">
                            <option value="menunggu" <?php echo $p['status_verifikasi'] == 'menunggu' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                            <option value="terverifikasi" <?php echo $p['status_verifikasi'] == 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi (data valid)</option>
                            <option value="ditolak" <?php echo $p['status_verifikasi'] == 'ditolak' ? 'selected' : '' ?>>Ditolak (perlu perbaikan)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan untuk Siswa</label>
                        <textarea name="catatan_admin" class="form-control" rows="3" placeholder="Wajib diisi kalau ditolak"><?php echo aman($p['catatan_admin']) ?></textarea>
                    </div>
                    <button type="submit" name="verifikasi" class="btn btn-primary w-100">Simpan Verifikasi</button>
                </form>
            </div>
        </div>
        <a href="pendaftar.php" class="btn btn-secondary mt-3">&laquo; Kembali ke Data Pendaftar</a>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
