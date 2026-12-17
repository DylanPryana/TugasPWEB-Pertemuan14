<?php
// file ini ga boleh dibuka langsung, cuma di-include dari create.php / edit.php
if (!isset($isi)) {
    exit;
}
// form yang dipakai bareng sama create.php dan edit.php
// variabel yang dibutuhkan: $isi (isian form), $mode ('tambah' / 'edit'), $error
?>
<?php if ($error != ""): ?>
    <div class="alert alert-danger"><?php echo $error ?></div>
<?php endif; ?>

<form method="POST">
    <?php echo input_csrf() ?>

    <div class="mb-3">
        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" name="nama" class="form-control" value="<?php echo aman($isi['nama'] ?? '') ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control" value="<?php echo aman($isi['email'] ?? '') ?>" required>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label">Password <?php echo $mode == 'tambah' ? '<span class="text-danger">*</span>' : '' ?></label>
            <input type="password" name="password" class="form-control" minlength="6"
                   placeholder="<?php echo $mode == 'tambah' ? 'Minimal 6 karakter' : 'Kosongkan jika tidak diganti' ?>"
                   <?php echo $mode == 'tambah' ? 'required' : '' ?>>
        </div>
        <div class="col-md-6">
            <label class="form-label">Konfirmasi Password</label>
            <input type="password" name="konfirmasi" class="form-control">
        </div>
    </div>
    <div class="row g-3 mb-3 align-items-end">
        <div class="col-md-6">
            <label class="form-label">Role <span class="text-danger">*</span></label>
            <select name="role" class="form-select" required>
                <option value="">-- Pilih Role --</option>
                <?php foreach (DAFTAR_ROLE as $kode => $nama): ?>
                    <option value="<?php echo $kode ?>" <?php echo ($isi['role'] ?? '') == $kode ? 'selected' : '' ?>><?php echo $nama ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                       <?php echo ($isi['is_active'] ?? 1) == 1 ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_active">Akun aktif</label>
            </div>
        </div>
    </div>

    <div class="alert alert-light border small">
        <b>Hak akses:</b>
        Admin mengelola seluruh sistem ·
        Panitia memantau pendaftar, seleksi, dan laporan ·
        Verifikator memeriksa berkas dan status pendaftaran ·
        Siswa mengelola data pendaftarannya sendiri.
    </div>

    <button type="submit" name="simpan" class="btn btn-primary">Simpan Pengguna</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
