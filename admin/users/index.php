<?php
include("../../config.php");
include("../../includes/users.php");
cek_akses('pengguna', "../../");
$judul = "Manajemen Pengguna";
$root = "../../";

// ===== filter & pencarian =====
$cari = trim($_GET['cari'] ?? '');
$filter_role = $_GET['role'] ?? '';
$filter_status = $_GET['status'] ?? '';
$per_halaman = 10;
$halaman = max(1, (int) ($_GET['halaman'] ?? 1));

$where = " WHERE 1 = 1";
$tipe = "";
$params = [];

if ($cari != '') {
    // bisa cari nama, email, atau ID
    $where .= " AND (nama LIKE ? OR email LIKE ? OR id = ?)";
    $kata = "%" . $cari . "%";
    $tipe .= "ssi";
    $params[] = $kata;
    $params[] = $kata;
    $params[] = (int) $cari;
}
if (isset(DAFTAR_ROLE[$filter_role])) {
    $where .= " AND role = ?";
    $tipe .= "s";
    $params[] = $filter_role;
}
if ($filter_status == 'aktif' || $filter_status == 'nonaktif') {
    $where .= " AND is_active = ?";
    $tipe .= "i";
    $params[] = $filter_status == 'aktif' ? 1 : 0;
}

// hitung total data (buat pagination)
$stmt = mysqli_prepare($db, "SELECT COUNT(*) FROM users" . $where);
if ($tipe != "") mysqli_stmt_bind_param($stmt, $tipe, ...$params);
mysqli_stmt_execute($stmt);
$total_data = mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
$total_halaman = max(1, ceil($total_data / $per_halaman));
$halaman = min($halaman, $total_halaman);
$mulai = ($halaman - 1) * $per_halaman;

// ambil data halaman ini
$stmt = mysqli_prepare($db, "SELECT * FROM users" . $where . " ORDER BY id DESC LIMIT ? OFFSET ?");
$tipe_data = $tipe . "ii";
$params_data = array_merge($params, [$per_halaman, $mulai]);
mysqli_stmt_bind_param($stmt, $tipe_data, ...$params_data);
mysqli_stmt_execute($stmt);
$daftar = mysqli_stmt_get_result($stmt);

// kartu statistik per role
$statistik = ['total' => 0];
$q = mysqli_query($db, "SELECT role, COUNT(*) AS jumlah FROM users GROUP BY role");
while ($r = mysqli_fetch_assoc($q)) {
    $statistik[$r['role']] = $r['jumlah'];
    $statistik['total'] += $r['jumlah'];
}

// bikin link pagination tanpa ngilangin filter
function link_halaman($nomor) {
    $query = $_GET;
    $query['halaman'] = $nomor;
    return "index.php?" . http_build_query($query);
}

$pesan_sukses = [
    'tambah-sukses' => 'Pengguna berhasil ditambahkan!',
    'edit-sukses' => 'Data pengguna berhasil diubah!',
    'hapus-sukses' => 'Pengguna berhasil dihapus!',
    'aktif-sukses' => 'Akun berhasil diaktifkan!',
    'nonaktif-sukses' => 'Akun berhasil dinonaktifkan!',
];

include("../../includes/header.php");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="mb-0">Manajemen Pengguna</h3>
        <small class="text-muted">Kelola akun dan hak akses pengguna PPDB.</small>
    </div>
    <div>
        <a href="logs.php" class="btn btn-outline-secondary">Log Aktivitas</a>
        <a href="create.php" class="btn btn-primary">+ Tambah Pengguna</a>
    </div>
</div>

<?php if (isset($pesan_sukses[$_GET['pesan'] ?? ''])): ?>
    <div class="alert alert-success"><?php echo $pesan_sukses[$_GET['pesan']] ?></div>
<?php elseif (isset($_GET['gagal'])): ?>
    <div class="alert alert-danger"><?php echo aman($_GET['gagal']) ?></div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-6 col-md">
        <div class="card kartu-angka"><div class="card-body">
            <div class="small text-muted">Total Pengguna</div><h2 class="text-primary"><?php echo $statistik['total'] ?></h2>
        </div></div>
    </div>
    <?php foreach (DAFTAR_ROLE as $kode => $nama): ?>
        <div class="col-6 col-md">
            <div class="card kartu-angka"><div class="card-body">
                <div class="small text-muted"><?php echo $nama ?></div><h2><?php echo $statistik[$kode] ?? 0 ?></h2>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="cari" class="form-control" placeholder="Cari nama, email, atau ID" value="<?php echo aman($cari) ?>">
    </div>
    <div class="col-md-2">
        <select name="role" class="form-select">
            <option value="">Semua Role</option>
            <?php foreach (DAFTAR_ROLE as $kode => $nama): ?>
                <option value="<?php echo $kode ?>" <?php echo $filter_role == $kode ? 'selected' : '' ?>><?php echo $nama ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Semua Status</option>
            <option value="aktif" <?php echo $filter_status == 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?php echo $filter_status == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Cari</button>
        <a href="index.php" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead class="table-primary">
        <tr><th>No</th><th>Nama Lengkap</th><th>Email</th><th>Role</th><th>Status</th><th>Dibuat</th><th width="230">Aksi</th></tr>
    </thead>
    <tbody>
        <?php $no = $mulai + 1; ?>
        <?php while ($u = mysqli_fetch_assoc($daftar)): ?>
            <?php
            $alasan_hapus = alasan_tidak_bisa_hapus($db, $u);
            $alasan_nonaktif = alasan_tidak_bisa_nonaktif($db, $u);
            ?>
            <tr class="<?php echo $u['is_active'] ? '' : 'baris-nonaktif' ?>">
                <td><?php echo $no++ ?></td>
                <td>
                    <b><?php echo aman($u['nama']) ?></b>
                    <?php if ($u['id'] == $_SESSION['user_id']): ?><small class="text-muted">(Anda)</small><?php endif; ?>
                    <br><small class="text-muted">ID <?php echo $u['id'] ?></small>
                </td>
                <td><?php echo aman($u['email']) ?></td>
                <td><?php echo badge_role($u['role']) ?></td>
                <td>
                    <?php if ($u['is_active']): ?>
                        <span class="badge bg-success">Aktif</span>
                    <?php else: ?>
                        <span class="badge badge-nonaktif">Nonaktif</span>
                    <?php endif; ?>
                </td>
                <td class="small"><?php echo date('d-m-Y', strtotime($u['created_at'])) ?></td>
                <td class="text-nowrap">
                    <a href="edit.php?id=<?php echo $u['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>

                    <!-- aktif / nonaktif -->
                    <form method="POST" action="status.php" class="d-inline">
                        <?php echo input_csrf() ?>
                        <input type="hidden" name="id" value="<?php echo $u['id'] ?>">
                        <?php if ($u['is_active']): ?>
                            <button type="submit" class="btn btn-sm btn-outline-warning" <?php echo $alasan_nonaktif ? 'disabled' : '' ?>
                                    title="<?php echo aman($alasan_nonaktif ?: 'Nonaktifkan akun') ?>">Nonaktifkan</button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-sm btn-outline-success" title="Aktifkan akun">Aktifkan</button>
                        <?php endif; ?>
                    </form>

                    <!-- hapus -->
                    <form method="POST" action="delete.php" class="d-inline"
                          onsubmit="return confirm('Yakin hapus akun <?php echo aman($u['email']) ?>?')">
                        <?php echo input_csrf() ?>
                        <input type="hidden" name="id" value="<?php echo $u['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" <?php echo $alasan_hapus ? 'disabled' : '' ?>
                                title="<?php echo aman($alasan_hapus ?: 'Hapus akun') ?>">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($total_data == 0): ?>
            <tr><td colspan="7" class="text-center text-muted">Tidak ada pengguna yang cocok.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <small class="text-muted">
        Menampilkan <?php echo $total_data ? ($mulai + 1) : 0 ?>–<?php echo min($mulai + $per_halaman, $total_data) ?> dari <?php echo $total_data ?> pengguna.
        Tombol abu-abu artinya aksi tidak diizinkan (arahkan kursor untuk melihat alasannya).
    </small>
    <?php if ($total_halaman > 1): ?>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?php echo $halaman <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?php echo aman(link_halaman($halaman - 1)) ?>">&laquo;</a></li>
            <?php for ($i = 1; $i <= $total_halaman; $i++): ?>
                <li class="page-item <?php echo $i == $halaman ? 'active' : '' ?>"><a class="page-link" href="<?php echo aman(link_halaman($i)) ?>"><?php echo $i ?></a></li>
            <?php endfor; ?>
            <li class="page-item <?php echo $halaman >= $total_halaman ? 'disabled' : '' ?>"><a class="page-link" href="<?php echo aman(link_halaman($halaman + 1)) ?>">&raquo;</a></li>
        </ul>
    <?php endif; ?>
</div>

<?php include("../../includes/footer.php"); ?>
