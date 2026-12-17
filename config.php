<?php
// pakai zona waktu WIB biar jam yang ditampilkan sesuai
date_default_timezone_set('Asia/Jakarta');

// mulai session buat nyimpen data login
// nama session dibedain biar ga ketuker sama aplikasi lain di localhost (misal versi pertemuan sebelumnya)
session_name("PPDB_NUSANTARA_V5");
session_start();

// setting koneksi database (default XAMPP: user root, password kosong)
$server = "localhost";
$user = "root";
$password = "";
$nama_database = "ppdb_smk_nusantara_v5";

$db = mysqli_connect($server, $user, $password, $nama_database);

if (!$db) {
    die("Gagal terhubung ke database: " . mysqli_connect_error());
}

// ambil data akun yang sedang login langsung dari database
// jadi kalau admin ganti role / nonaktifkan akun, efeknya langsung terasa tanpa nunggu logout
// return null kalau belum login, akunnya udah dihapus, atau dinonaktifkan
function user_login() {
    global $db;

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $stmt = mysqli_prepare($db, "SELECT id, nama, email, role, is_active FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$akun || $akun['is_active'] != 1) {
        session_unset();
        session_destroy();
        return null;
    }

    // samain session sama data terbaru
    $_SESSION['nama'] = $akun['nama'];
    $_SESSION['role'] = $akun['role'];
    return $akun;
}

// khusus halaman siswa: harus login sebagai siswa
// $root = jalan balik ke folder utama (contoh "../")
function cek_login($role, $root = "../") {
    $akun = user_login();
    if (!$akun || $akun['role'] != $role) {
        header("Location: " . $root . "login.php");
        exit;
    }
}

// biar aman waktu nampilin data ke html
function aman($teks) {
    return htmlspecialchars($teks ?? '');
}

// label status verifikasi
function badge_verifikasi($status) {
    if ($status == 'terverifikasi') {
        return "<span class='badge bg-success'>Terverifikasi</span>";
    } elseif ($status == 'ditolak') {
        return "<span class='badge bg-danger'>Ditolak</span>";
    } else {
        return "<span class='badge bg-warning text-dark'>Menunggu Verifikasi</span>";
    }
}

// label status seleksi
function badge_seleksi($status) {
    if ($status == 'diterima') {
        return "<span class='badge bg-success'>Diterima</span>";
    } elseif ($status == 'tidak_diterima') {
        return "<span class='badge bg-danger'>Tidak Diterima</span>";
    } else {
        return "<span class='badge bg-secondary'>Belum Diseleksi</span>";
    }
}

// folder tempat nyimpen berkas upload siswa
$folder_upload = __DIR__ . "/uploads/";

// folder khusus pas foto (dibuat otomatis kalau belum ada)
$folder_foto = __DIR__ . "/uploads/foto/";
if (!is_dir($folder_foto)) {
    mkdir($folder_foto, 0755, true);
}

// daftar berkas yang wajib diupload
// (pas foto sekarang diupload di halaman biodata, bukan di sini)
$daftar_berkas = [
    'kk'    => 'Kartu Keluarga',
    'akta'  => 'Akta Kelahiran',
    'rapor' => 'Rapor',
];

// nyatet setiap perubahan status ke tabel riwayat_status
// $admin_id = null kalau perubahannya dari siswa sendiri
function catat_riwayat($db, $pendaftaran_id, $status_lama, $status_baru, $catatan, $admin_id) {
    $stmt = mysqli_prepare($db, "INSERT INTO riwayat_status (pendaftaran_id, status_lama, status_baru, catatan, admin_id) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isssi", $pendaftaran_id, $status_lama, $status_baru, $catatan, $admin_id);
    mysqli_stmt_execute($stmt);
}

// nama status yang enak dibaca
function nama_status($status) {
    $nama = [
        'menunggu' => 'Menunggu Verifikasi',
        'terverifikasi' => 'Terverifikasi',
        'ditolak' => 'Ditolak',
    ];
    return $nama[$status] ?? '-';
}

// hitung berkas yang sudah diupload sama satu pendaftar
function jumlah_berkas($db, $pendaftaran_id) {
    $stmt = mysqli_prepare($db, "SELECT COUNT(*) FROM berkas WHERE pendaftaran_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $pendaftaran_id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
}

// cek pengumuman udah dibuka admin atau belum
function pengumuman_dibuka($db) {
    $query = mysqli_query($db, "SELECT pengumuman_dibuka FROM pengaturan WHERE id = 1");
    $data = mysqli_fetch_assoc($query);
    return $data && $data['pengumuman_dibuka'] == 1;
}

// fitur role, hak akses, dan log aktivitas
include(__DIR__ . "/includes/rbac.php");
?>
