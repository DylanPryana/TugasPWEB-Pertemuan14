<?php
include("config.php");
$judul = "Registrasi Akun";
$root = "";

// kalau udah login ga perlu daftar lagi
if (user_login()) {
    header("Location: index.php");
    exit;
}

$error = "";

if (isset($_POST['daftar'])) {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $konfirmasi = $_POST['konfirmasi'];

    // validasi input
    if ($nama == "" || $email == "" || $pass == "") {
        $error = "Semua kolom wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } elseif (strlen($pass) < 6) {
        $error = "Password minimal 6 karakter!";
    } elseif ($pass != $konfirmasi) {
        $error = "Konfirmasi password tidak sama!";
    } else {
        // cek email udah dipakai atau belum
        $stmt = mysqli_prepare($db, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "Email sudah terdaftar, silakan login.";
        } else {
            // password di-hash dulu biar ga kesimpen polos
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($db, "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'siswa')");
            mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $hash);

            if (mysqli_stmt_execute($stmt)) {
                catat_log("Registrasi akun siswa baru: " . $email, mysqli_insert_id($db));
                header("Location: login.php?status=daftar-sukses");
                exit;
            } else {
                $error = "Registrasi gagal, coba lagi.";
            }
        }
    }
}

include("includes/header.php");
?>

<div class="card form-box">
    <div class="card-body p-4">
        <h4 class="mb-1">Registrasi Akun</h4>
        <p class="text-muted small">Buat akun untuk mulai mendaftar di SMK Nusantara.</p>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger py-2"><?php echo $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" value="<?php echo aman($_POST['nama'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo aman($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" name="konfirmasi" class="form-control" required>
            </div>
            <button type="submit" name="daftar" class="btn btn-primary w-100">Daftar</button>
        </form>

        <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="login.php">Login di sini</a></p>
    </div>
</div>

<?php include("includes/footer.php"); ?>
