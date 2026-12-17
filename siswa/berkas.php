<?php
include("../config.php");
cek_login('siswa');
$judul = "Upload Berkas";
$root = "../";

$user_id = $_SESSION['user_id'];

// ambil data pendaftaran siswa yang login
$stmt = mysqli_prepare($db, "SELECT * FROM pendaftaran WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// harus isi biodata dulu baru bisa upload berkas
if (!$data) {
    header("Location: biodata.php");
    exit;
}

// kalau udah terverifikasi, berkas dikunci
$boleh_upload = $data['status_verifikasi'] != 'terverifikasi';

$error = "";
$ekstensi_boleh = ['jpg', 'jpeg', 'png', 'pdf'];
$tipe_boleh = ['image/jpeg', 'image/png', 'application/pdf'];
$ukuran_maks = 2 * 1024 * 1024; // 2 MB

if (isset($_POST['upload']) && $boleh_upload) {
    cek_csrf();
    $jenis = $_POST['jenis'] ?? '';
    $file = $_FILES['file'] ?? null;

    if (!isset($daftar_berkas[$jenis])) {
        $error = "Jenis berkas tidak valid!";
    } elseif (!$file || $file['error'] == UPLOAD_ERR_NO_FILE) {
        $error = "Pilih file dulu sebelum upload!";
    } elseif ($file['error'] == UPLOAD_ERR_INI_SIZE || $file['error'] == UPLOAD_ERR_FORM_SIZE) {
        $error = "Ukuran file maksimal 2 MB!";
    } elseif ($file['error'] != UPLOAD_ERR_OK) {
        $error = "Upload gagal, coba lagi.";
    } elseif ($file['size'] > $ukuran_maks) {
        $error = "Ukuran file maksimal 2 MB!";
    } else {
        // cek ekstensi dan isi file aslinya (biar ga bisa upload file .php yang di-rename)
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tipe = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($ekstensi, $ekstensi_boleh) || !in_array($tipe, $tipe_boleh)) {
            $error = "Format file harus JPG, PNG, atau PDF!";
        } else {
            // nama file di server diacak biar ga bisa ditebak
            $nama_baru = $data['id'] . "_" . $jenis . "_" . bin2hex(random_bytes(8)) . "." . $ekstensi;

            // nama yang ditampilkan disamain sesuai jenis berkasnya
            // contoh: Kartu Keluarga.pdf
            $nama_tampil = $daftar_berkas[$jenis] . "." . $ekstensi;

            if (move_uploaded_file($file['tmp_name'], $folder_upload . $nama_baru)) {
                // kalau jenis ini udah pernah diupload, hapus file lamanya
                $stmt = mysqli_prepare($db, "SELECT nama_file FROM berkas WHERE pendaftaran_id = ? AND jenis = ?");
                mysqli_stmt_bind_param($stmt, "is", $data['id'], $jenis);
                mysqli_stmt_execute($stmt);
                $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

                if ($lama) {
                    if (file_exists($folder_upload . $lama['nama_file'])) {
                        unlink($folder_upload . $lama['nama_file']);
                    }
                    $stmt = mysqli_prepare($db, "UPDATE berkas SET nama_file = ?, nama_asli = ?, ukuran = ?, tanggal_upload = CURRENT_TIMESTAMP WHERE pendaftaran_id = ? AND jenis = ?");
                    mysqli_stmt_bind_param($stmt, "ssiis", $nama_baru, $nama_tampil, $file['size'], $data['id'], $jenis);
                } else {
                    $stmt = mysqli_prepare($db, "INSERT INTO berkas (pendaftaran_id, jenis, nama_file, nama_asli, ukuran) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "isssi", $data['id'], $jenis, $nama_baru, $nama_tampil, $file['size']);
                }
                mysqli_stmt_execute($stmt);

                header("Location: berkas.php?pesan=sukses");
                exit;
            } else {
                $error = "File gagal disimpan, coba lagi.";
            }
        }
    }
}

// ambil berkas yang sudah diupload
$stmt = mysqli_prepare($db, "SELECT * FROM berkas WHERE pendaftaran_id = ?");
mysqli_stmt_bind_param($stmt, "i", $data['id']);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$sudah_upload = [];
while ($b = mysqli_fetch_assoc($hasil)) {
    $sudah_upload[$b['jenis']] = $b;
}

include("../includes/header.php");
?>

<h3 class="mb-1">Upload Berkas Persyaratan</h3>
<p class="text-muted">Upload dokumen asli yang jelas dan bisa dibaca. Format JPG, PNG, atau PDF, maksimal 2 MB per file.</p>

<?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'sukses'): ?>
    <div class="alert alert-success">Berkas berhasil diupload!</div>
<?php endif; ?>
<?php if ($error != ""): ?>
    <div class="alert alert-danger"><?php echo $error ?></div>
<?php endif; ?>
<?php if (!$boleh_upload): ?>
    <div class="alert alert-info">Pendaftaran kamu sudah <b>terverifikasi</b>, jadi berkas sudah dikunci dan tidak bisa diubah lagi.</div>
<?php endif; ?>

<p>Kelengkapan: <b><?php echo count($sudah_upload) ?> dari <?php echo count($daftar_berkas) ?></b> berkas</p>
<div class="progress mb-4" style="height: 10px;">
    <div class="progress-bar bg-success" style="width: <?php echo count($sudah_upload) / count($daftar_berkas) * 100 ?>%"></div>
</div>

<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead class="table-primary">
        <tr>
            <th>Nama Berkas</th>
            <th>Status</th>
            <th>File</th>
            <th>Waktu Upload</th>
            <?php if ($boleh_upload): ?><th width="380">Upload / Ganti</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($daftar_berkas as $kode => $nama): ?>
            <?php $b = $sudah_upload[$kode] ?? null; ?>
            <tr>
                <td><b><?php echo $nama ?></b></td>
                <td>
                    <?php if ($b): ?>
                        <span class="badge bg-success">Sudah Diupload</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Belum Ada</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($b): ?>
                        <a href="../lihat-berkas.php?id=<?php echo $b['id'] ?>" target="_blank"><?php echo aman($b['nama_asli']) ?></a>
                        <small class="text-muted">(<?php echo round($b['ukuran'] / 1024) ?> KB)</small>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td><?php echo $b ? date('d-m-Y H:i', strtotime($b['tanggal_upload'])) : '-' ?></td>
                <?php if ($boleh_upload): ?>
                    <td>
                        <form method="POST" enctype="multipart/form-data" class="d-flex gap-2">
            <?php echo input_csrf() ?>
                            <input type="hidden" name="jenis" value="<?php echo $kode ?>">
                            <input type="file" name="file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
                            <button type="submit" name="upload" class="btn btn-sm btn-primary"><?php echo $b ? 'Ganti' : 'Upload' ?></button>
                        </form>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<a href="dashboard.php" class="btn btn-secondary">&laquo; Kembali ke Dashboard</a>

<?php include("../includes/footer.php"); ?>
