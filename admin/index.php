<?php
include("../config.php");
cek_akses('dashboard');
$judul = "Dashboard";
$root = "../";

// fungsi kecil buat ngambil satu angka hasil COUNT
function hitung($db, $sql) {
    $query = mysqli_query($db, $sql);
    $baris = mysqli_fetch_row($query);
    return $baris[0];
}

$total = hitung($db, "SELECT COUNT(*) FROM pendaftaran");
$menunggu = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE status_verifikasi = 'menunggu'");
$terverifikasi = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE status_verifikasi = 'terverifikasi'");
$ditolak = hitung($db, "SELECT COUNT(*) FROM pendaftaran WHERE status_verifikasi = 'ditolak'");

// rekap per jurusan
$sql = "SELECT jurusan.kode, jurusan.nama, jurusan.kuota,
               COUNT(pendaftaran.id) AS total,
               COALESCE(SUM(pendaftaran.status_verifikasi = 'terverifikasi'), 0) AS verif,
               COALESCE(SUM(pendaftaran.status_seleksi = 'diterima'), 0) AS diterima
        FROM jurusan
        LEFT JOIN pendaftaran ON pendaftaran.jurusan_id = jurusan.id
        GROUP BY jurusan.id
        ORDER BY jurusan.id";
$rekap = mysqli_query($db, $sql);

// pendaftar yang masih nunggu verifikasi (5 paling lama)
$antrian = mysqli_query($db, "SELECT pendaftaran.id, no_pendaftaran, nama_lengkap, jurusan.kode, tanggal_daftar
                              FROM pendaftaran
                              JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
                              WHERE status_verifikasi = 'menunggu'
                              ORDER BY tanggal_daftar ASC
                              LIMIT 5");

// khusus admin: jumlah pengguna per role + aktivitas terbaru
if (boleh('pengguna')) {
    $per_role = [];
    $q = mysqli_query($db, "SELECT role, COUNT(*) AS jumlah, SUM(is_active = 0) AS nonaktif FROM users GROUP BY role");
    while ($r = mysqli_fetch_assoc($q)) {
        $per_role[$r['role']] = $r;
    }
    $aktivitas = mysqli_query($db, "SELECT activity_logs.*, users.nama, users.role
                                    FROM activity_logs
                                    LEFT JOIN users ON activity_logs.user_id = users.id
                                    ORDER BY activity_logs.id DESC
                                    LIMIT 6");
}

include("../includes/header.php");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="mb-0">Dashboard <?php echo nama_role($_SESSION['role']) ?></h3>
        <small class="text-muted">Halo, <?php echo aman($_SESSION['nama']) ?>! Berikut ringkasan PPDB SMK Nusantara.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <!-- tombol aksi cepat, muncul sesuai hak akses role -->
        <?php if (boleh('verifikasi')): ?>
            <a href="pendaftar.php?status_verifikasi=menunggu" class="btn btn-primary btn-sm">Verifikasi Pendaftar</a>
        <?php endif; ?>
        <?php if (boleh('seleksi')): ?>
            <a href="seleksi.php" class="btn btn-outline-primary btn-sm">Seleksi & Pengumuman</a>
        <?php endif; ?>
        <?php if (boleh('laporan')): ?>
            <a href="laporan.php" class="btn btn-outline-primary btn-sm">Buka Laporan</a>
        <?php endif; ?>
        <?php if (boleh('pengguna')): ?>
            <a href="users/index.php" class="btn btn-outline-secondary btn-sm">Kelola Pengguna</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card kartu-angka text-bg-primary"><div class="card-body">
            <div>Total Pendaftar</div><h2><?php echo $total ?></h2>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card kartu-angka text-bg-warning"><div class="card-body">
            <div>Menunggu Verifikasi</div><h2><?php echo $menunggu ?></h2>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card kartu-angka text-bg-success"><div class="card-body">
            <div>Terverifikasi</div><h2><?php echo $terverifikasi ?></h2>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card kartu-angka text-bg-danger"><div class="card-body">
            <div>Ditolak</div><h2><?php echo $ditolak ?></h2>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header fw-bold">Rekap per Jurusan</div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>Jurusan</th><th>Kuota</th><th>Pendaftar</th><th>Terverifikasi</th><th>Diterima</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($r = mysqli_fetch_assoc($rekap)): ?>
                            <tr>
                                <td><b><?php echo aman($r['kode']) ?></b> - <?php echo aman($r['nama']) ?></td>
                                <td><?php echo $r['kuota'] ?></td>
                                <td><?php echo $r['total'] ?></td>
                                <td><?php echo $r['verif'] ?></td>
                                <td><?php echo $r['diterima'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header fw-bold">Antrian Verifikasi</div>
            <ul class="list-group list-group-flush">
                <?php $ada = false; ?>
                <?php while ($a = mysqli_fetch_assoc($antrian)): $ada = true; ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <b><?php echo aman($a['nama_lengkap']) ?></b><br>
                            <small class="text-muted"><?php echo aman($a['no_pendaftaran']) ?> | <?php echo aman($a['kode']) ?></small>
                        </div>
                        <?php if (boleh('verifikasi')): ?>
                            <a href="detail.php?id=<?php echo $a['id'] ?>" class="btn btn-sm btn-primary">Verifikasi</a>
                        <?php endif; ?>
                    </li>
                <?php endwhile; ?>
                <?php if (!$ada): ?>
                    <li class="list-group-item text-muted">Tidak ada antrian.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php if (boleh('pengguna')): ?>
<div class="row g-3 mt-1">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                Pengguna per Role
                <a href="users/index.php" class="btn btn-sm btn-outline-secondary">Kelola</a>
            </div>
            <ul class="list-group list-group-flush">
                <?php foreach (DAFTAR_ROLE as $kode => $nama): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?php echo badge_role($kode) ?>
                        <span>
                            <b><?php echo $per_role[$kode]['jumlah'] ?? 0 ?></b> akun
                            <?php if (($per_role[$kode]['nonaktif'] ?? 0) > 0): ?>
                                <small class="text-danger">(<?php echo $per_role[$kode]['nonaktif'] ?> nonaktif)</small>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                Aktivitas Terbaru
                <a href="users/logs.php" class="btn btn-sm btn-outline-secondary">Semua Log</a>
            </div>
            <ul class="list-group list-group-flush">
                <?php while ($l = mysqli_fetch_assoc($aktivitas)): ?>
                    <li class="list-group-item">
                        <div><?php echo aman($l['aktivitas']) ?></div>
                        <small class="text-muted">
                            <?php echo $l['nama'] ? aman($l['nama']) : 'Pengguna terhapus' ?>
                            · <?php echo date('d-m-Y H:i', strtotime($l['created_at'])) ?>
                        </small>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include("../includes/footer.php"); ?>
