<?php
// =====================================================
// RBAC (Role Based Access Control)
// ngatur role apa aja yang boleh buka halaman apa
// =====================================================

// daftar role + nama yang ditampilkan
const DAFTAR_ROLE = [
    'admin'       => 'Admin',
    'panitia'     => 'Panitia',
    'verifikator' => 'Verifikator',
    'siswa'       => 'Siswa',
];

// matriks hak akses: nama halaman => role yang boleh
const AKSES = [
    'dashboard'       => ['admin', 'panitia', 'verifikator'], // dashboard staf
    'pendaftar'       => ['admin', 'panitia', 'verifikator'], // lihat daftar pendaftar
    'verifikasi'      => ['admin', 'verifikator'],             // detail, verifikasi, lihat berkas & foto
    'hapus_pendaftar' => ['admin'],
    'seleksi'         => ['admin', 'panitia'],                 // proses seleksi & buka pengumuman
    'laporan'         => ['admin', 'panitia'],                 // laporan & export CSV
    'jurusan'         => ['admin'],
    'pengguna'        => ['admin'],                            // manajemen pengguna & log aktivitas
];

// role yang termasuk staf (bukan siswa)
const ROLE_STAF = ['admin', 'panitia', 'verifikator'];

// cek role yang login boleh buka halaman ini atau tidak (buat nampilin / nyembunyiin menu)
function boleh($halaman) {
    $role = $_SESSION['role'] ?? '';
    return isset(AKSES[$halaman]) && in_array($role, AKSES[$halaman]);
}

// dipanggil di paling atas halaman staf
// belum login -> ke halaman login, role ga sesuai -> halaman 403
function cek_akses($halaman, $root = "../") {
    $akun = user_login();

    if (!$akun) {
        header("Location: " . $root . "login.php");
        exit;
    }

    if (!boleh($halaman)) {
        catat_log("Mencoba membuka halaman tanpa izin: " . $halaman);
        tampil_403($root);
    }
}

// halaman "akses ditolak"
function tampil_403($root = "../") {
    http_response_code(403);
    $judul = "Akses Ditolak";
    include(__DIR__ . "/header.php");
    ?>
    <div class="text-center py-5">
        <h1 class="display-1 fw-bold text-danger">403</h1>
        <h4>Akses Ditolak</h4>
        <p class="text-muted">
            Akun kamu (role <b><?php echo nama_role($_SESSION['role'] ?? '') ?></b>) tidak punya izin untuk membuka halaman ini.
        </p>
        <a href="<?php echo $root ?><?php echo in_array($_SESSION['role'] ?? '', ROLE_STAF) ? 'admin/index.php' : 'siswa/dashboard.php' ?>" class="btn btn-primary">Kembali ke Dashboard</a>
    </div>
    <?php
    include(__DIR__ . "/footer.php");
    exit;
}

// nyatet aktivitas ke tabel activity_logs
// $user_id dikosongin = pakai akun yang lagi login
function catat_log($aktivitas, $user_id = null) {
    global $db;

    if ($user_id === null) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    $stmt = mysqli_prepare($db, "INSERT INTO activity_logs (user_id, aktivitas, ip_address) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iss", $user_id, $aktivitas, $ip);
    mysqli_stmt_execute($stmt);
}

function nama_role($role) {
    return DAFTAR_ROLE[$role] ?? '-';
}

function badge_role($role) {
    return "<span class='badge badge-role role-" . aman($role) . "'>" . nama_role($role) . "</span>";
}

// ===== token CSRF buat form hapus / ubah status =====
// biar aksi penting ga bisa dijalankan dari link atau website lain

function token_csrf() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function input_csrf() {
    return '<input type="hidden" name="csrf" value="' . token_csrf() . '">';
}

function cek_csrf() {
    if ($_SERVER['REQUEST_METHOD'] != 'POST' || !hash_equals(token_csrf(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die("Permintaan tidak valid (token CSRF salah). Silakan kembali dan coba lagi.");
    }
}
?>
