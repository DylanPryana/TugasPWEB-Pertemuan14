<?php
include("../../config.php");
cek_akses('pengguna', "../../");
$judul = "Log Aktivitas";
$root = "../../";

$cari = trim($_GET['cari'] ?? '');

$sql = "SELECT activity_logs.*, users.nama, users.role
        FROM activity_logs
        LEFT JOIN users ON activity_logs.user_id = users.id";
if ($cari != '') {
    $sql .= " WHERE activity_logs.aktivitas LIKE ? OR users.nama LIKE ?";
}
$sql .= " ORDER BY activity_logs.id DESC LIMIT 200";

$stmt = mysqli_prepare($db, $sql);
if ($cari != '') {
    $kata = "%" . $cari . "%";
    mysqli_stmt_bind_param($stmt, "ss", $kata, $kata);
}
mysqli_stmt_execute($stmt);
$log = mysqli_stmt_get_result($stmt);

include("../../includes/header.php");
?>

<a href="index.php" class="small">&laquo; Kembali ke manajemen pengguna</a>
<h3 class="mt-2 mb-3">Log Aktivitas</h3>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-8">
        <input type="text" name="cari" class="form-control" placeholder="Cari aktivitas atau nama pengguna" value="<?php echo aman($cari) ?>">
    </div>
    <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Cari</button>
        <a href="logs.php" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="table-responsive">
<table class="table table-bordered table-sm bg-white">
    <thead class="table-primary">
        <tr><th width="160">Waktu</th><th width="260">Pengguna</th><th>Aktivitas</th><th width="120">IP</th></tr>
    </thead>
    <tbody>
        <?php $ada = false; ?>
        <?php while ($l = mysqli_fetch_assoc($log)): $ada = true; ?>
            <tr>
                <td class="small"><?php echo date('d-m-Y H:i:s', strtotime($l['created_at'])) ?></td>
                <td>
                    <?php if ($l['nama']): ?>
                        <?php echo aman($l['nama']) ?> <?php echo badge_role($l['role']) ?>
                    <?php else: ?>
                        <span class="text-muted">Pengguna terhapus</span>
                    <?php endif; ?>
                </td>
                <td><?php echo aman($l['aktivitas']) ?></td>
                <td class="small text-muted"><?php echo aman($l['ip_address']) ?: '-' ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if (!$ada): ?>
            <tr><td colspan="4" class="text-center text-muted">Belum ada aktivitas.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</div>
<small class="text-muted">Menampilkan maksimal 200 aktivitas terbaru.</small>

<?php include("../../includes/footer.php"); ?>
