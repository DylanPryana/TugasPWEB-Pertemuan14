<?php
include("../config.php");
cek_akses('jurusan');
$judul = "Kelola Jurusan";
$root = "../";

$error = "";

// simpan jurusan (tambah baru atau edit)
if (isset($_POST['simpan'])) {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $kode = strtoupper(trim($_POST['kode']));
    $nama = trim($_POST['nama']);
    $kuota = (int) $_POST['kuota'];
    $deskripsi = trim($_POST['deskripsi']);

    if ($kode == "" || $nama == "") {
        $error = "Kode dan nama jurusan wajib diisi!";
    } elseif ($kuota < 1) {
        $error = "Kuota minimal 1!";
    } else {
        if ($id == 0) {
            $stmt = mysqli_prepare($db, "INSERT INTO jurusan (kode, nama, kuota, deskripsi) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssis", $kode, $nama, $kuota, $deskripsi);
            $pesan = "tambah-sukses";
        } else {
            $stmt = mysqli_prepare($db, "UPDATE jurusan SET kode = ?, nama = ?, kuota = ?, deskripsi = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssisi", $kode, $nama, $kuota, $deskripsi, $id);
            $pesan = "edit-sukses";
        }
        mysqli_stmt_execute($stmt);
        catat_log(($id == 0 ? "Menambah jurusan " : "Mengubah jurusan ") . $kode . " - " . $nama . " (kuota " . $kuota . ")");
        header("Location: jurusan.php?pesan=" . $pesan);
        exit;
    }
}

// kalau ada ?edit=id, isi form dengan data jurusan itu
$edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $stmt = mysqli_prepare($db, "SELECT * FROM jurusan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_edit);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}
// kalau error, pakai inputan terakhir
$isi = isset($_POST['simpan']) ? $_POST : ($edit ?? []);

$sql = "SELECT jurusan.*, COUNT(pendaftaran.id) AS jumlah_pendaftar
        FROM jurusan
        LEFT JOIN pendaftaran ON pendaftaran.jurusan_id = jurusan.id
        GROUP BY jurusan.id
        ORDER BY jurusan.id";
$daftar_jurusan = mysqli_query($db, $sql);

include("../includes/header.php");
?>

<h3 class="mb-3">Kelola Jurusan</h3>

<?php if (isset($_GET['pesan'])): ?>
    <?php if ($_GET['pesan'] == 'tambah-sukses'): ?>
        <div class="alert alert-success">Jurusan berhasil ditambahkan!</div>
    <?php elseif ($_GET['pesan'] == 'edit-sukses'): ?>
        <div class="alert alert-success">Jurusan berhasil diubah!</div>
    <?php elseif ($_GET['pesan'] == 'hapus-sukses'): ?>
        <div class="alert alert-success">Jurusan berhasil dihapus!</div>
    <?php elseif ($_GET['pesan'] == 'masih-dipakai'): ?>
        <div class="alert alert-danger">Jurusan tidak bisa dihapus karena masih ada pendaftar yang memilihnya.</div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($error != ""): ?>
    <div class="alert alert-danger"><?php echo $error ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <table class="table table-bordered bg-white">
            <thead class="table-primary">
                <tr><th>Kode</th><th>Nama Jurusan</th><th>Kuota</th><th>Pendaftar</th><th>Tindakan</th></tr>
            </thead>
            <tbody>
                <?php while ($j = mysqli_fetch_assoc($daftar_jurusan)): ?>
                    <tr>
                        <td><b><?php echo aman($j['kode']) ?></b></td>
                        <td><?php echo aman($j['nama']) ?></td>
                        <td><?php echo $j['kuota'] ?></td>
                        <td><?php echo $j['jumlah_pendaftar'] ?></td>
                        <td class="text-nowrap">
                            <a href="jurusan.php?edit=<?php echo $j['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form method="POST" action="hapus-jurusan.php" class="d-inline" onsubmit="return confirm('Yakin hapus jurusan ini?')">
                                <?php echo input_csrf() ?>
                                <input type="hidden" name="id" value="<?php echo $j['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-bold"><?php echo $edit ? "Edit Jurusan" : "Tambah Jurusan" ?></div>
            <div class="card-body">
                <form method="POST" action="jurusan.php<?php echo $edit ? '?edit=' . $edit['id'] : '' ?>">
            <?php echo input_csrf() ?>
                    <input type="hidden" name="id" value="<?php echo aman($isi['id'] ?? '') ?>">
                    <div class="mb-2">
                        <label class="form-label">Kode</label>
                        <input type="text" name="kode" class="form-control" maxlength="10" value="<?php echo aman($isi['kode'] ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nama Jurusan</label>
                        <input type="text" name="nama" class="form-control" value="<?php echo aman($isi['nama'] ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Kuota</label>
                        <input type="number" name="kuota" class="form-control" min="1" value="<?php echo aman($isi['kuota'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"><?php echo aman($isi['deskripsi'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
                    <?php if ($edit): ?>
                        <a href="jurusan.php" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
