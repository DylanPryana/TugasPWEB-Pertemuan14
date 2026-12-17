<?php
// =====================================================
// aturan & validasi untuk modul manajemen pengguna
// =====================================================

// ambil satu akun berdasarkan id
function ambil_user($db, $id) {
    $stmt = mysqli_prepare($db, "SELECT * FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// hitung admin aktif selain akun $kecuali_id
function jumlah_admin_aktif_lain($db, $kecuali_id) {
    $stmt = mysqli_prepare($db, "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?");
    mysqli_stmt_bind_param($stmt, "i", $kecuali_id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
}

// apakah akun ini admin aktif terakhir?
function admin_aktif_terakhir($db, $akun) {
    return $akun['role'] == 'admin' && $akun['is_active'] == 1 && jumlah_admin_aktif_lain($db, $akun['id']) == 0;
}

// alasan kenapa akun tidak boleh dihapus ("" kalau boleh)
function alasan_tidak_bisa_hapus($db, $akun) {
    if ($akun['id'] == $_SESSION['user_id']) {
        return "Kamu tidak bisa menghapus akunmu sendiri.";
    }
    if (admin_aktif_terakhir($db, $akun)) {
        return "Admin aktif terakhir tidak bisa dihapus.";
    }

    // siswa yang sudah daftar -> datanya penting, jangan dihapus
    $stmt = mysqli_prepare($db, "SELECT COUNT(*) FROM pendaftaran WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $akun['id']);
    mysqli_stmt_execute($stmt);
    if (mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0] > 0) {
        return "Siswa ini sudah punya data pendaftaran. Gunakan fitur Nonaktifkan.";
    }

    // staf yang pernah mengubah status pendaftaran -> jejaknya harus tetap ada
    $stmt = mysqli_prepare($db, "SELECT COUNT(*) FROM riwayat_status WHERE admin_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $akun['id']);
    mysqli_stmt_execute($stmt);
    if (mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0] > 0) {
        return "Akun ini tercatat pernah mengubah status pendaftaran. Gunakan fitur Nonaktifkan.";
    }

    return "";
}

// alasan kenapa akun tidak boleh dinonaktifkan ("" kalau boleh)
function alasan_tidak_bisa_nonaktif($db, $akun) {
    if ($akun['id'] == $_SESSION['user_id']) {
        return "Kamu tidak bisa menonaktifkan akunmu sendiri.";
    }
    if (admin_aktif_terakhir($db, $akun)) {
        return "Admin aktif terakhir tidak bisa dinonaktifkan.";
    }
    return "";
}

// validasi form tambah / ubah pengguna
// $lama = data akun sebelum diubah (null kalau tambah baru)
function validasi_user($db, $input, $lama = null) {
    $nama = trim($input['nama'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $konfirmasi = $input['konfirmasi'] ?? '';
    $role = $input['role'] ?? '';
    $aktif = isset($input['is_active']) ? 1 : 0;

    if ($nama == "" || $email == "") {
        return "Nama dan email wajib diisi!";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Format email tidak valid!";
    }
    if (!isset(DAFTAR_ROLE[$role])) {
        return "Pilih role yang tersedia!";
    }

    // email ga boleh dipakai akun lain
    $id_lama = $lama ? $lama['id'] : 0;
    $stmt = mysqli_prepare($db, "SELECT id FROM users WHERE email = ? AND id <> ?");
    mysqli_stmt_bind_param($stmt, "si", $email, $id_lama);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        return "Email sudah dipakai akun lain!";
    }

    // password wajib waktu tambah, boleh kosong waktu edit (artinya ga diganti)
    if (!$lama || $password != "") {
        if (strlen($password) < 6) {
            return "Password minimal 6 karakter!";
        }
        if ($password != $konfirmasi) {
            return "Konfirmasi password tidak sama!";
        }
    }

    if ($lama) {
        // ga boleh nurunin role / nonaktifin diri sendiri
        if ($lama['id'] == $_SESSION['user_id'] && $role != $lama['role']) {
            return "Kamu tidak bisa mengubah role akunmu sendiri.";
        }
        if ($lama['id'] == $_SESSION['user_id'] && $aktif == 0) {
            return "Kamu tidak bisa menonaktifkan akunmu sendiri.";
        }
        // admin aktif terakhir harus tetap admin dan tetap aktif
        if (admin_aktif_terakhir($db, $lama) && ($role != 'admin' || $aktif == 0)) {
            return "Ini admin aktif terakhir, role-nya tidak bisa diturunkan atau dinonaktifkan.";
        }
    }

    return "";
}
?>
