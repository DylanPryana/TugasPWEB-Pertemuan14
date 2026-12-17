<?php
include("../config.php");
cek_akses('hapus_pendaftar');

// hapus cuma boleh lewat form (POST) yang ada token CSRF-nya
cek_csrf();

if (isset($_POST['id'])) {
    $id = (int) $_POST['id'];

    // cari dulu user_id nya
    $stmt = mysqli_prepare($db, "SELECT user_id, no_pendaftaran, nama_lengkap FROM pendaftaran WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($data) {
        // hapus pas fotonya
        $stmt = mysqli_prepare($db, "SELECT foto FROM pendaftaran WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $f_foto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($f_foto && !empty($f_foto['foto']) && file_exists($folder_foto . $f_foto['foto'])) {
            unlink($folder_foto . $f_foto['foto']);
        }

        // hapus dulu file berkasnya dari folder uploads
        $stmt = mysqli_prepare($db, "SELECT nama_file FROM berkas WHERE pendaftaran_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $daftar_file = mysqli_stmt_get_result($stmt);
        while ($f = mysqli_fetch_assoc($daftar_file)) {
            if (file_exists($folder_upload . $f['nama_file'])) {
                unlink($folder_upload . $f['nama_file']);
            }
        }

        catat_log("Menghapus pendaftar " . $data['no_pendaftaran'] . " (" . $data['nama_lengkap'] . ")");

        // hapus akunnya, data pendaftaran ikut kehapus (ON DELETE CASCADE)
        $stmt = mysqli_prepare($db, "DELETE FROM users WHERE id = ? AND role = 'siswa'");
        mysqli_stmt_bind_param($stmt, "i", $data['user_id']);
        mysqli_stmt_execute($stmt);
        header("Location: pendaftar.php?pesan=hapus-sukses");
    } else {
        header("Location: pendaftar.php?pesan=gagal");
    }
} else {
    die("Akses dilarang...");
}
?>
