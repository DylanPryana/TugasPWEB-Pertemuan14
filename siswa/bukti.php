<?php
include("../config.php");
cek_login('siswa');
$judul = "Bukti Pendaftaran";
$root = "../";

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($db, "SELECT pendaftaran.*, jurusan.kode, jurusan.nama AS nama_jurusan, users.email
                             FROM pendaftaran
                             JOIN jurusan ON pendaftaran.jurusan_id = jurusan.id
                             JOIN users ON pendaftaran.user_id = users.id
                             WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// belum isi biodata -> belum ada bukti
if (!$data) {
    header("Location: biodata.php");
    exit;
}

// berkas yang sudah diupload
$stmt = mysqli_prepare($db, "SELECT jenis FROM berkas WHERE pendaftaran_id = ?");
mysqli_stmt_bind_param($stmt, "i", $data['id']);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$sudah_upload = [];
while ($b = mysqli_fetch_assoc($hasil)) {
    $sudah_upload[] = $b['jenis'];
}

$dibuka = pengumuman_dibuka($db);
$hasil_seleksi = ['belum' => 'Belum Diumumkan', 'diterima' => 'Diterima', 'tidak_diterima' => 'Tidak Diterima'];

include("../includes/header.php");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 d-print-none" style="max-width: 780px; margin: 0 auto;">
    <div>
        <h3 class="mb-0">Bukti Pendaftaran</h3>
        <small class="text-muted">Unduh atau cetak bukti ini, lalu bawa saat daftar ulang.</small>
    </div>
    <div>
        <!-- PDF dibuat di server pakai FPDF -->
        <a href="bukti-pdf.php" target="_blank" class="btn btn-outline-primary">Lihat PDF</a>
        <a href="bukti-pdf.php?unduh=1" class="btn btn-warning">Unduh PDF</a>
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary">Cetak</button>
    </div>
</div>

<!-- tampilan bukti di halaman web -->
<div id="kartu-bukti" class="card mx-auto" style="max-width: 780px;">
    <div class="card-header bg-nusantara text-white d-flex justify-content-between align-items-center py-3">
        <div>
            <div class="fw-bold fs-5">SMK NUSANTARA</div>
            <small>Penerimaan Peserta Didik Baru · Tahun Ajaran 2027/2028</small>
        </div>
        <span class="small fw-bold">PPDB ONLINE</span>
    </div>
    <div class="card-body p-4">
        <h5 class="fw-bold mb-1">Bukti Pendaftaran</h5>
        <p class="small text-muted">Simpan bukti ini sebagai tanda bahwa pendaftaran kamu sudah tercatat.</p>

        <div class="p-3 rounded mb-4" style="background-color: #e8f0f8;">
            <div class="small text-muted">NOMOR PENDAFTARAN</div>
            <div class="fs-4 fw-bold" style="color: #0b4f8a; letter-spacing: 1px;"><?php echo aman($data['no_pendaftaran']) ?></div>
        </div>

        <div class="d-flex gap-4 align-items-start mb-4">
            <!-- pas foto 3x4 -->
            <div class="foto-3x4 border rounded overflow-hidden bg-light d-flex align-items-center justify-content-center">
                <?php if (!empty($data['foto'])): ?>
                    <img src="../lihat-foto.php?id=<?php echo $data['id'] ?>" alt="Pas foto">
                <?php else: ?>
                    <span class="small text-muted text-center">Pas foto 3x4</span>
                <?php endif; ?>
            </div>

            <table class="table table-sm flex-fill mb-0">
                <tr><td width="170" class="text-muted">Nama Lengkap</td><td class="fw-bold"><?php echo aman($data['nama_lengkap']) ?></td></tr>
                <tr><td class="text-muted">NISN</td><td><?php echo aman($data['nisn']) ?></td></tr>
                <tr><td class="text-muted">Jenis Kelamin</td><td><?php echo ucfirst($data['jenis_kelamin']) ?></td></tr>
                <tr><td class="text-muted">Tempat, Tgl Lahir</td><td><?php echo aman($data['tempat_lahir']) ?>, <?php echo date('d-m-Y', strtotime($data['tanggal_lahir'])) ?></td></tr>
                <tr><td class="text-muted">Agama</td><td><?php echo aman($data['agama']) ?></td></tr>
                <tr><td class="text-muted">Asal Sekolah</td><td><?php echo aman($data['asal_sekolah']) ?></td></tr>
                <tr><td class="text-muted">No. HP / Email</td><td><?php echo aman($data['no_hp']) ?> / <?php echo aman($data['email']) ?></td></tr>
                <tr><td class="text-muted">Alamat</td><td><?php echo aman($data['alamat']) ?></td></tr>
                <tr><td class="text-muted">Orang Tua / Wali</td><td><?php echo aman($data['nama_ortu']) ?> (<?php echo aman($data['no_hp_ortu']) ?>)</td></tr>
            </table>
        </div>

        <div class="small fw-bold text-muted mb-1">INFORMASI PENDAFTARAN</div>
        <table class="table table-sm">
            <tr><td width="220">Jurusan Pilihan</td><td class="fw-bold"><?php echo aman($data['kode'] . " - " . $data['nama_jurusan']) ?></td></tr>
            <tr><td>Nilai Rata-rata Rapor</td><td><?php echo $data['nilai_rata'] ?></td></tr>
            <tr><td>Tanggal Pendaftaran</td><td><?php echo date('d-m-Y H:i', strtotime($data['tanggal_daftar'])) ?> WIB</td></tr>
            <tr><td>Status Verifikasi</td><td><?php echo nama_status($data['status_verifikasi']) ?></td></tr>
            <tr><td>Hasil Seleksi</td><td><?php echo $dibuka ? $hasil_seleksi[$data['status_seleksi']] : 'Belum Diumumkan' ?></td></tr>
            <tr>
                <td>Berkas Terunggah</td>
                <td>
                    <?php foreach ($daftar_berkas as $kode => $nama): ?>
                        <?php echo in_array($kode, $sudah_upload) ? '&#10003;' : '&#10007;' ?> <?php echo $nama ?>&nbsp;&nbsp;
                    <?php endforeach; ?>
                </td>
            </tr>
        </table>

        <p class="small text-muted mb-0">
            Bukti ini bukan surat keputusan penerimaan. Keputusan akhir mengikuti hasil verifikasi dan seleksi sekolah.
            Pantau status pendaftaran melalui dashboard akun kamu.
        </p>
    </div>
    <div class="card-footer small text-muted d-flex justify-content-between">
        <span>PPDB Online SMK Nusantara</span>
        <span>Dicetak: <?php echo date('d-m-Y H:i') ?> WIB</span>
    </div>
</div>

<div class="text-center mt-3 d-print-none">
    <a href="dashboard.php" class="btn btn-secondary">&laquo; Kembali ke Dashboard</a>
</div>


<?php include("../includes/footer.php"); ?>
