<?php
include("../../config.php");
include("../../includes/users.php");
cek_akses('pengguna', "../../");
$judul = "Tambah Pengguna";
$root = "../../";

$error = "";
$isi = ['is_active' => 1];

if (isset($_POST['simpan'])) {
    cek_csrf();
    $isi = $_POST;
    $isi['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $error = validasi_user($db, $_POST);

    if ($error == "") {
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        $aktif = $isi['is_active'];

        $stmt = mysqli_prepare($db, "INSERT INTO users (nama, email, password, role, is_active) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssi", $nama, $email, $hash, $role, $aktif);
        mysqli_stmt_execute($stmt);

        catat_log("Menambah pengguna " . $email . " (" . nama_role($role) . ")");
        header("Location: index.php?pesan=tambah-sukses");
        exit;
    }
}

include("../../includes/header.php");
?>

<div class="mx-auto" style="max-width: 640px;">
    <a href="index.php" class="small">&laquo; Kembali ke daftar pengguna</a>
    <h3 class="mt-2 mb-3">Tambah Pengguna</h3>
    <div class="card">
        <div class="card-body">
            <?php $mode = 'tambah'; include("_form.php"); ?>
        </div>
    </div>
</div>

<?php include("../../includes/footer.php"); ?>
