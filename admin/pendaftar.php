<?php
include("../config.php");
cek_akses('pendaftar');
$judul = "Data Pendaftar";
$root = "../";

// ambil filter dari url
$filter_status = $_GET['status_verifikasi'] ?? '';
$filter_jurusan = $_GET['jurusan'] ?? '';
$cari = trim($_GET['cari'] ?? '');

// susun query sesuai filter yang diisi
$sql = "SELECT pendaftaran.*, jurusan.kode,
               (SELECT COUNT(*) FROM berkas WHERE berkas.pendaftaran_id = pendaftaran.id) AS jml_berkas
        FROM pendaftaran
        JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
        WHERE 1 = 1";
$tipe = "";
$params = [];

if ($filter_status != '') {
    $sql .= " AND status_verifikasi = ?";
    $tipe .= "s";
    $params[] = $filter_status;
}
if ($filter_jurusan != '') {
    $sql .= " AND jurusan_id = ?";
    $tipe .= "i";
    $params[] = (int) $filter_jurusan;
}
if ($cari != '') {
    $sql .= " AND (nama_lengkap LIKE ? OR no_pendaftaran LIKE ? OR nisn LIKE ?)";
    $tipe .= "sss";
    $kata = "%" . $cari . "%";
    $params[] = $kata;
    $params[] = $kata;
    $params[] = $kata;
}
$sql .= " ORDER BY tanggal_daftar DESC";

$stmt = mysqli_prepare($db, $sql);
if ($tipe != "") {
    mysqli_stmt_bind_param($stmt, $tipe, ...$params);
}
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$daftar_jurusan = mysqli_query($db, "SELECT id, kode FROM jurusan ORDER BY id");

include("../includes/header.php");
?>

<h3 class="mb-3">Data Pendaftar</h3>

<?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'hapus-sukses'): ?>
    <div class="alert alert-success">Data pendaftar berhasil dihapus!</div>
<?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal'): ?>
    <div class="alert alert-danger">Terjadi kesalahan!</div>
<?php endif; ?>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="status_verifikasi" class="form-select">
            <option value="">Semua Status</option>
            <option value="menunggu" <?php echo $filter_status == 'menunggu' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
            <option value="terverifikasi" <?php echo $filter_status == 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="ditolak" <?php echo $filter_status == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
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
    <div class="col-md-4">
        <input type="text" name="cari" class="form-control" placeholder="Cari nama / no. pendaftaran / NISN" value="<?php echo aman($cari) ?>">
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">Filter</button>
    </div>
</form>

<div class="table-responsive">
<table class="table table-bordered table-hover bg-white">
    <thead class="table-primary">
        <tr>
            <th>No</th>
            <th>No. Pendaftaran</th>
            <th>Nama</th>
            <th>Asal Sekolah</th>
            <th>Nilai</th>
            <th>Jurusan</th>
            <th>Berkas</th>
            <th>Verifikasi</th>
            <th>Seleksi</th>
            <th>Tindakan</th>
        </tr>
    </thead>
    <tbody>
        <?php $no = 1; ?>
        <?php while ($p = mysqli_fetch_assoc($hasil)): ?>
            <tr>
                <td><?php echo $no++ ?></td>
                <td><?php echo aman($p['no_pendaftaran']) ?></td>
                <td><?php echo aman($p['nama_lengkap']) ?></td>
                <td><?php echo aman($p['asal_sekolah']) ?></td>
                <td><?php echo $p['nilai_rata'] ?></td>
                <td><?php echo aman($p['kode']) ?></td>
                <td>
                    <span class="badge <?php echo $p['jml_berkas'] == count($daftar_berkas) ? 'bg-success' : 'bg-warning text-dark' ?>">
                        <?php echo $p['jml_berkas'] ?>/<?php echo count($daftar_berkas) ?>
                    </span>
                </td>
                <td><?php echo badge_verifikasi($p['status_verifikasi']) ?></td>
                <td><?php echo badge_seleksi($p['status_seleksi']) ?></td>
                <td class="text-nowrap">
                    <?php if (boleh('verifikasi')): ?>
                        <a href="detail.php?id=<?php echo $p['id'] ?>" class="btn btn-sm btn-primary">Detail</a>
                    <?php endif; ?>
                    <?php if (boleh('hapus_pendaftar')): ?>
                        <form method="POST" action="hapus-pendaftar.php" class="d-inline"
                              onsubmit="return confirm('Yakin hapus pendaftar ini? Akun dan datanya akan ikut terhapus.')">
                            <?php echo input_csrf() ?>
                            <input type="hidden" name="id" value="<?php echo $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!boleh('verifikasi') && !boleh('hapus_pendaftar')): ?>
                        <span class="text-muted small">Hanya lihat</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($no == 1): ?>
            <tr><td colspan="10" class="text-center text-muted">Tidak ada data.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<p>Total: <?php echo $no - 1 ?> pendaftar</p>

<?php include("../includes/footer.php"); ?>
