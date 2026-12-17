<?php
include("../../config.php");
include("../../includes/users.php");
cek_akses('pengguna', "../../");
$judul = "Ubah Pengguna";
$root = "../../";

$id = (int) ($_GET['id'] ?? 0);
$lama = ambil_user($db, $id);
if (!$lama) {
    header("Location: index.php?pesan=tidak-ada");
    exit;
}

$error = "";
$isi = $lama;

if (isset($_POST['simpan'])) {
    cek_csrf();
    $isi = $_POST;
    $isi['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $error = validasi_user($db, $_POST, $lama);

    if ($error == "") {
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $aktif = $isi['is_active'];

        if ($_POST['password'] != "") {
            // password diganti
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($db, "UPDATE users SET nama = ?, email = ?, password = ?, role = ?, is_active = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssssii", $nama, $email, $hash, $role, $aktif, $id);
        } else {
            // password kosong -> tetap pakai hash yang lama
            $stmt = mysqli_prepare($db, "UPDATE users SET nama = ?, email = ?, role = ?, is_active = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssii", $nama, $email, $role, $aktif, $id);
        }
        mysqli_stmt_execute($stmt);

        // catat apa aja yang berubah
        $perubahan = [];
        if ($role != $lama['role']) $perubahan[] = "role " . nama_role($lama['role']) . " -> " . nama_role($role);
        if ($aktif != $lama['is_active']) $perubahan[] = $aktif ? "diaktifkan" : "dinonaktifkan";
        if ($_POST['password'] != "") $perubahan[] = "password diganti";
        catat_log("Mengubah pengguna " . $email . " (#" . $id . ")" . ($perubahan ? ": " . implode(", ", $perubahan) : ""));

        header("Location: index.php?pesan=edit-sukses");
        exit;
    }
}

include("../../includes/header.php");
?>

<div class="mx-auto" style="max-width: 640px;">
    <a href="index.php" class="small">&laquo; Kembali ke daftar pengguna</a>
    <h3 class="mt-2 mb-1">Ubah Pengguna</h3>
    <p class="text-muted small">ID #<?php echo $lama['id'] ?> · dibuat <?php echo date('d-m-Y H:i', strtotime($lama['created_at'])) ?>
        <?php if ($lama['updated_at']): ?> · terakhir diubah <?php echo date('d-m-Y H:i', strtotime($lama['updated_at'])) ?><?php endif; ?>
    </p>
    <div class="card">
        <div class="card-body">
            <?php $mode = 'edit'; include("_form.php"); ?>
        </div>
    </div>
</div>

<?php include("../../includes/footer.php"); ?>
