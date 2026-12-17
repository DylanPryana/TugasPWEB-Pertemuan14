<?php
include("../config.php");
cek_login('siswa');
$judul = "Biodata & Pilihan Jurusan";
$root = "../";

$user_id = $_SESSION['user_id'];

// cek siswa ini udah pernah isi biodata atau belum
$stmt = mysqli_prepare($db, "SELECT * FROM pendaftaran WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// kalau udah terverifikasi, biodata udah ga boleh diubah
$boleh_edit = !$data || $data['status_verifikasi'] != 'terverifikasi';

$daftar_jurusan = mysqli_query($db, "SELECT * FROM jurusan ORDER BY id");
$daftar_agama = ["Islam", "Kristen", "Katolik", "Hindu", "Buddha", "Konghucu"];
$error = "";

if (isset($_POST['simpan']) && $boleh_edit) {
    cek_csrf();
    // ambil semua inputan
    $nisn = trim($_POST['nisn']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $tempat_lahir = trim($_POST['tempat_lahir']);
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jk = $_POST['jenis_kelamin'] ?? '';
    $agama = $_POST['agama'];
    $alamat = trim($_POST['alamat']);
    $no_hp = trim($_POST['no_hp']);
    $asal_sekolah = trim($_POST['asal_sekolah']);
    $nama_ortu = trim($_POST['nama_ortu']);
    $no_hp_ortu = trim($_POST['no_hp_ortu']);
    $nilai = $_POST['nilai_rata'];
    $jurusan_id = (int) $_POST['jurusan_id'];

    // ===== cek pas foto =====
    $foto = $_FILES['foto'] ?? null;
    $ada_foto_baru = $foto && $foto['error'] != UPLOAD_ERR_NO_FILE;
    $sudah_punya_foto = $data && !empty($data['foto']);
    $error_foto = "";
    $ekstensi_foto = "";

    if (!$ada_foto_baru) {
        // foto wajib, kecuali sebelumnya sudah pernah upload
        if (!$sudah_punya_foto) {
            $error_foto = "Pas foto wajib diupload!";
        }
    } elseif ($foto['error'] == UPLOAD_ERR_INI_SIZE || $foto['error'] == UPLOAD_ERR_FORM_SIZE || $foto['size'] > 2 * 1024 * 1024) {
        $error_foto = "Ukuran pas foto maksimal 2 MB!";
    } elseif ($foto['error'] != UPLOAD_ERR_OK) {
        $error_foto = "Upload pas foto gagal, coba lagi.";
    } else {
        // cek ekstensi + isi file beneran gambar JPG/PNG
        $ekstensi_foto = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tipe_foto = finfo_file($finfo, $foto['tmp_name']);
        finfo_close($finfo);

        if (!in_array($ekstensi_foto, ['jpg', 'jpeg', 'png']) || !in_array($tipe_foto, ['image/jpeg', 'image/png']) || !getimagesize($foto['tmp_name'])) {
            $error_foto = "Pas foto harus berupa gambar JPG atau PNG!";
        }
    }

    // cek jurusan yang dipilih beneran ada
    $cek = mysqli_prepare($db, "SELECT id FROM jurusan WHERE id = ?");
    mysqli_stmt_bind_param($cek, "i", $jurusan_id);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);

    // validasi
    if ($error_foto != "") {
        $error = $error_foto;
    } elseif (!ctype_digit($nisn) || strlen($nisn) != 10) {
        $error = "NISN harus 10 digit angka!";
    } elseif ($nama_lengkap == "" || $tempat_lahir == "" || $tanggal_lahir == "" || $alamat == "" || $asal_sekolah == "" || $nama_ortu == "") {
        $error = "Semua kolom wajib diisi!";
    } elseif ($jk != "laki-laki" && $jk != "perempuan") {
        $error = "Pilih jenis kelamin!";
    } elseif (!in_array($agama, $daftar_agama)) {
        $error = "Pilih agama!";
    } elseif (!ctype_digit($no_hp) || !ctype_digit($no_hp_ortu)) {
        $error = "Nomor HP hanya boleh angka!";
    } elseif (!is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
        $error = "Nilai rata-rata harus antara 0 sampai 100!";
    } elseif (mysqli_stmt_num_rows($cek) == 0) {
        $error = "Pilih jurusan yang tersedia!";
    } else {
        if (!$data) {
            // belum pernah isi -> INSERT
            $sql = "INSERT INTO pendaftaran (user_id, nisn, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, agama, alamat, no_hp, asal_sekolah, nama_ortu, no_hp_ortu, nilai_rata, jurusan_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($db, $sql);
            mysqli_stmt_bind_param($stmt, "isssssssssssdi", $user_id, $nisn, $nama_lengkap, $tempat_lahir, $tanggal_lahir, $jk, $agama, $alamat, $no_hp, $asal_sekolah, $nama_ortu, $no_hp_ortu, $nilai, $jurusan_id);
            mysqli_stmt_execute($stmt);

            // bikin nomor pendaftaran dari id, contoh: PPDB20260005
            $id_baru = mysqli_insert_id($db);
            $no_pendaftaran = "PPDB" . date('Y') . sprintf("%04d", $id_baru);
            $stmt = mysqli_prepare($db, "UPDATE pendaftaran SET no_pendaftaran = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $no_pendaftaran, $id_baru);
            mysqli_stmt_execute($stmt);

            // catat di riwayat
            catat_riwayat($db, $id_baru, null, 'menunggu', 'Pendaftaran dikirim oleh calon siswa', null);
        } else {
            // udah pernah isi -> UPDATE, status balik ke menunggu biar dicek ulang
            $sql = "UPDATE pendaftaran SET nisn = ?, nama_lengkap = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, agama = ?, alamat = ?, no_hp = ?, asal_sekolah = ?, nama_ortu = ?, no_hp_ortu = ?, nilai_rata = ?, jurusan_id = ?,
                    status_verifikasi = 'menunggu', catatan_admin = NULL, status_seleksi = 'belum'
                    WHERE user_id = ?";
            $stmt = mysqli_prepare($db, $sql);
            mysqli_stmt_bind_param($stmt, "sssssssssssdii", $nisn, $nama_lengkap, $tempat_lahir, $tanggal_lahir, $jk, $agama, $alamat, $no_hp, $asal_sekolah, $nama_ortu, $no_hp_ortu, $nilai, $jurusan_id, $user_id);
            mysqli_stmt_execute($stmt);

            // kalau sebelumnya ditolak, catat kalau siswa udah memperbaiki data
            if ($data['status_verifikasi'] == 'ditolak') {
                catat_riwayat($db, $data['id'], 'ditolak', 'menunggu', 'Biodata diperbaiki oleh calon siswa', null);
            }
        }

        // ===== simpan pas foto (kalau ada yang baru) =====
        if ($ada_foto_baru) {
            $id_pendaftaran = $data ? $data['id'] : $id_baru;
            $nama_foto = "foto_" . $id_pendaftaran . "_" . bin2hex(random_bytes(8)) . "." . $ekstensi_foto;

            if (move_uploaded_file($foto['tmp_name'], $folder_foto . $nama_foto)) {
                // hapus foto lama biar ga numpuk
                if ($sudah_punya_foto && file_exists($folder_foto . $data['foto'])) {
                    unlink($folder_foto . $data['foto']);
                }
                $stmt = mysqli_prepare($db, "UPDATE pendaftaran SET foto = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $nama_foto, $id_pendaftaran);
                mysqli_stmt_execute($stmt);
            }
        }

        header("Location: dashboard.php?status=biodata-sukses");
        exit;
    }
}

// isi form: pakai inputan terakhir kalau ada error, kalau ga ya pakai data dari database
if (isset($_POST['simpan'])) {
    $isi = $_POST;
} elseif ($data) {
    $isi = $data;
} else {
    $isi = ['nama_lengkap' => $_SESSION['nama']];
}

include("../includes/header.php");
?>

<h3 class="mb-3">Biodata & Pilihan Jurusan</h3>

<?php if (!$boleh_edit): ?>
    <div class="alert alert-info">Data kamu sudah <b>terverifikasi</b>, jadi biodata tidak bisa diubah lagi.</div>
<?php endif; ?>

<?php if ($error != ""): ?>
    <div class="alert alert-danger"><?php echo $error ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
            <?php echo input_csrf() ?>
    <fieldset <?php echo $boleh_edit ? '' : 'disabled' ?>>

    <div class="card mb-3">
        <div class="card-header fw-bold">Pas Foto</div>
        <div class="card-body d-flex flex-wrap gap-4 align-items-start">
            <!-- ukuran pratinjau 3x4 -->
            <div class="foto-3x4 border rounded bg-light d-flex align-items-center justify-content-center overflow-hidden">
                <?php if ($data && !empty($data['foto'])): ?>
                    <img id="pratinjau" src="../lihat-foto.php?id=<?php echo $data['id'] ?>" alt="Pas foto">
                <?php else: ?>
                    <img id="pratinjau" src="" alt="Pas foto" class="d-none">
                    <span id="belum-ada" class="small text-muted text-center px-2">Belum ada foto</span>
                <?php endif; ?>
            </div>
            <div class="flex-fill" style="min-width: 250px;">
                <label class="form-label">Upload Pas Foto (3x4, JPG/PNG, maks. 2 MB)</label>
                <input type="file" name="foto" id="input-foto" class="form-control" accept=".jpg,.jpeg,.png"
                       <?php echo ($data && !empty($data['foto'])) ? '' : 'required' ?>>
                <div class="form-text">
                    Gunakan foto formal dengan wajah terlihat jelas dan latar belakang polos.
                    <?php if ($data && !empty($data['foto'])): ?>Kosongkan kalau tidak ingin mengganti foto.<?php endif; ?>
                </div>
                <div id="error-foto" class="text-danger small mt-1"></div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-bold">Data Diri</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">NISN</label>
                <input type="text" name="nisn" class="form-control" maxlength="10" placeholder="10 digit angka" value="<?php echo aman($isi['nisn'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" value="<?php echo aman($isi['nama_lengkap'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Tempat Lahir</label>
                <input type="text" name="tempat_lahir" class="form-control" value="<?php echo aman($isi['tempat_lahir'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" class="form-control" value="<?php echo aman($isi['tanggal_lahir'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">Jenis Kelamin</label>
                <?php $jk = $isi['jenis_kelamin'] ?? ''; ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="jenis_kelamin" value="laki-laki" id="jk1" <?php echo ($jk == 'laki-laki') ? 'checked' : '' ?> required>
                    <label class="form-check-label" for="jk1">Laki-laki</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="jenis_kelamin" value="perempuan" id="jk2" <?php echo ($jk == 'perempuan') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="jk2">Perempuan</label>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Agama</label>
                <select name="agama" class="form-select" required>
                    <option value="">-- Pilih Agama --</option>
                    <?php foreach ($daftar_agama as $agama): ?>
                        <option <?php echo (($isi['agama'] ?? '') == $agama) ? 'selected' : '' ?>><?php echo $agama ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Alamat</label>
                <textarea name="alamat" class="form-control" rows="2" required><?php echo aman($isi['alamat'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">No. HP</label>
                <input type="text" name="no_hp" class="form-control" maxlength="15" value="<?php echo aman($isi['no_hp'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Asal Sekolah (SMP/MTs)</label>
                <input type="text" name="asal_sekolah" class="form-control" value="<?php echo aman($isi['asal_sekolah'] ?? '') ?>" required>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-bold">Data Orang Tua / Wali</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama Orang Tua / Wali</label>
                <input type="text" name="nama_ortu" class="form-control" value="<?php echo aman($isi['nama_ortu'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">No. HP Orang Tua / Wali</label>
                <input type="text" name="no_hp_ortu" class="form-control" maxlength="15" value="<?php echo aman($isi['no_hp_ortu'] ?? '') ?>" required>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-bold">Nilai & Pilihan Jurusan</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Nilai Rata-rata Rapor</label>
                <input type="number" name="nilai_rata" class="form-control" step="0.01" min="0" max="100" value="<?php echo aman($isi['nilai_rata'] ?? '') ?>" required>
                <div class="form-text">Nilai dipakai untuk perankingan saat seleksi.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Jurusan Pilihan</label>
                <select name="jurusan_id" class="form-select" required>
                    <option value="">-- Pilih Jurusan --</option>
                    <?php while ($j = mysqli_fetch_assoc($daftar_jurusan)): ?>
                        <option value="<?php echo $j['id'] ?>" <?php echo (($isi['jurusan_id'] ?? '') == $j['id']) ? 'selected' : '' ?>>
                            <?php echo aman($j['kode'] . " - " . $j['nama']) ?> (kuota <?php echo $j['kuota'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
    </div>

    <button type="submit" name="simpan" class="btn btn-primary">Simpan Biodata</button>
    </fieldset>
    <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
</form>

<script>
// pratinjau pas foto + cek ukuran langsung di browser sebelum dikirim
document.getElementById('input-foto').addEventListener('change', function () {
    var file = this.files[0];
    var pesan = document.getElementById('error-foto');
    var gambar = document.getElementById('pratinjau');
    var tulisan = document.getElementById('belum-ada');
    pesan.textContent = '';

    if (!file) return;

    if (file.type != 'image/jpeg' && file.type != 'image/png') {
        pesan.textContent = 'Pas foto harus berupa gambar JPG atau PNG!';
        this.value = '';
        return;
    }
    if (file.size > 2 * 1024 * 1024) {
        pesan.textContent = 'Ukuran pas foto maksimal 2 MB! (file kamu ' + (file.size / 1024 / 1024).toFixed(1) + ' MB)';
        this.value = '';
        return;
    }

    gambar.src = URL.createObjectURL(file);
    gambar.classList.remove('d-none');
    if (tulisan) tulisan.classList.add('d-none');
});
</script>

<?php include("../includes/footer.php"); ?>
