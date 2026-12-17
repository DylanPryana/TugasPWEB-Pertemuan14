<?php
include("../config.php");
cek_akses('seleksi');
$judul = "Seleksi & Pengumuman";
$root = "../";

// proses seleksi otomatis: ranking nilai per jurusan sesuai kuota
if (isset($_POST['proses_seleksi'])) {
    cek_csrf();
    // reset dulu semua hasil seleksi
    mysqli_query($db, "UPDATE pendaftaran SET status_seleksi = 'belum'");

    $semua_jurusan = mysqli_query($db, "SELECT id, kuota FROM jurusan");
    while ($j = mysqli_fetch_assoc($semua_jurusan)) {
        // ambil pendaftar terverifikasi, urut dari nilai tertinggi
        // kalau nilainya sama, yang daftar duluan menang
        $stmt = mysqli_prepare($db, "SELECT id FROM pendaftaran
                                     WHERE jurusan_id = ? AND status_verifikasi = 'terverifikasi'
                                     ORDER BY nilai_rata DESC, tanggal_daftar ASC");
        mysqli_stmt_bind_param($stmt, "i", $j['id']);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);

        $urutan = 1;
        while ($p = mysqli_fetch_assoc($hasil)) {
            $status = ($urutan <= $j['kuota']) ? 'diterima' : 'tidak_diterima';

            $update = mysqli_prepare($db, "UPDATE pendaftaran SET status_seleksi = ? WHERE id = ?");
            mysqli_stmt_bind_param($update, "si", $status, $p['id']);
            mysqli_stmt_execute($update);

            $urutan++;
        }
    }

    catat_log("Menjalankan proses seleksi otomatis");
    header("Location: seleksi.php?pesan=seleksi-sukses");
    exit;
}

// buka / tutup pengumuman
if (isset($_POST['ubah_pengumuman'])) {
    cek_csrf();
    $nilai = ($_POST['ubah_pengumuman'] == 'buka') ? 1 : 0;
    $stmt = mysqli_prepare($db, "UPDATE pengaturan SET pengumuman_dibuka = ? WHERE id = 1");
    mysqli_stmt_bind_param($stmt, "i", $nilai);
    mysqli_stmt_execute($stmt);

    catat_log($nilai ? "Membuka pengumuman hasil seleksi" : "Menutup pengumuman hasil seleksi");
    header("Location: seleksi.php?pesan=" . ($nilai ? 'dibuka' : 'ditutup'));
    exit;
}

$dibuka = pengumuman_dibuka($db);
$jumlah_menunggu = mysqli_fetch_row(mysqli_query($db, "SELECT COUNT(*) FROM pendaftaran WHERE status_verifikasi = 'menunggu'"))[0];
$semua_jurusan = mysqli_query($db, "SELECT * FROM jurusan ORDER BY id");

include("../includes/header.php");
?>

<h3 class="mb-3">Seleksi & Pengumuman</h3>

<?php if (isset($_GET['pesan'])): ?>
    <?php if ($_GET['pesan'] == 'seleksi-sukses'): ?>
        <div class="alert alert-success">Proses seleksi selesai! Hasil sudah dihitung berdasarkan nilai dan kuota tiap jurusan.</div>
    <?php elseif ($_GET['pesan'] == 'dibuka'): ?>
        <div class="alert alert-success">Pengumuman berhasil dibuka. Calon siswa sekarang bisa melihat hasil seleksi.</div>
    <?php elseif ($_GET['pesan'] == 'ditutup'): ?>
        <div class="alert alert-warning">Pengumuman ditutup.</div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($jumlah_menunggu > 0): ?>
    <div class="alert alert-warning">
        Masih ada <b><?php echo $jumlah_menunggu ?></b> pendaftar yang belum diverifikasi. Pendaftar yang belum terverifikasi tidak ikut seleksi.
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        <form method="POST" onsubmit="return confirm('Proses seleksi sekarang? Hasil seleksi sebelumnya akan dihitung ulang.')">
            <?php echo input_csrf() ?>
            <button type="submit" name="proses_seleksi" class="btn btn-primary">Proses Seleksi Otomatis</button>
        </form>

        <form method="POST">
            <?php echo input_csrf() ?>
            <?php if ($dibuka): ?>
                <button type="submit" name="ubah_pengumuman" value="tutup" class="btn btn-outline-danger">Tutup Pengumuman</button>
            <?php else: ?>
                <button type="submit" name="ubah_pengumuman" value="buka" class="btn btn-success">Buka Pengumuman</button>
            <?php endif; ?>
        </form>

        <span class="ms-auto">
            Status pengumuman:
            <?php echo $dibuka ? "<span class='badge bg-success'>Dibuka</span>" : "<span class='badge bg-secondary'>Ditutup</span>" ?>
        </span>
    </div>
</div>

<p class="text-muted small">Seleksi mengurutkan pendaftar terverifikasi berdasarkan nilai rata-rata tertinggi. Pendaftar dalam batas kuota jurusan dinyatakan diterima.</p>

<?php while ($j = mysqli_fetch_assoc($semua_jurusan)): ?>
    <?php
    $stmt = mysqli_prepare($db, "SELECT * FROM pendaftaran
                                 WHERE jurusan_id = ? AND status_verifikasi = 'terverifikasi'
                                 ORDER BY nilai_rata DESC, tanggal_daftar ASC");
    mysqli_stmt_bind_param($stmt, "i", $j['id']);
    mysqli_stmt_execute($stmt);
    $peserta = mysqli_stmt_get_result($stmt);
    ?>
    <div class="card mb-3">
        <div class="card-header fw-bold">
            <?php echo aman($j['kode'] . " - " . $j['nama']) ?>
            <span class="badge bg-primary ms-2">Kuota <?php echo $j['kuota'] ?></span>
        </div>
        <div class="card-body p-0">
            <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                    <tr><th width="70">Rank</th><th>No. Pendaftaran</th><th>Nama</th><th>Asal Sekolah</th><th>Nilai</th><th>Hasil</th></tr>
                </thead>
                <tbody>
                    <?php $rank = 1; ?>
                    <?php while ($p = mysqli_fetch_assoc($peserta)): ?>
                        <tr>
                            <td><?php echo $rank++ ?></td>
                            <td><?php echo aman($p['no_pendaftaran']) ?></td>
                            <td><?php echo aman($p['nama_lengkap']) ?></td>
                            <td><?php echo aman($p['asal_sekolah']) ?></td>
                            <td><?php echo $p['nilai_rata'] ?></td>
                            <td><?php echo badge_seleksi($p['status_seleksi']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($rank == 1): ?>
                        <tr><td colspan="6" class="text-center text-muted">Belum ada pendaftar terverifikasi.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endwhile; ?>

<?php include("../includes/footer.php"); ?>
