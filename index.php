<?php
include("config.php");
$judul = "Beranda";
$root = "";

// ambil data jurusan sekalian hitung jumlah pendaftarnya
$sql = "SELECT jurusan.*, COUNT(pendaftaran.id) AS jumlah_pendaftar
        FROM jurusan
        LEFT JOIN pendaftaran ON pendaftaran.jurusan_id = jurusan.id
        GROUP BY jurusan.id
        ORDER BY jurusan.id";
$daftar_jurusan = mysqli_query($db, $sql);

$akun = user_login();
include("includes/header.php");
?>

<div class="hero text-white p-5 rounded-3 mb-4">
    <h1 class="fw-bold">Penerimaan Peserta Didik Baru</h1>
    <p class="lead mb-1">SMK Nusantara Tahun Ajaran 2027/2028</p>
    <p>Pendaftaran dilakukan secara online: buat akun, isi biodata, pilih jurusan, upload berkas, lalu tunggu verifikasi dan pengumuman hasil seleksi.</p>
    <?php if ($akun): ?>
        <!-- udah login: tombol ke dashboard sesuai role -->
        <a href="<?php echo in_array($akun['role'], ROLE_STAF) ? 'admin/index.php' : 'siswa/dashboard.php' ?>" class="btn btn-warning fw-bold me-2">
            Ke Dashboard <?php echo nama_role($akun['role']) ?>
        </a>
    <?php else: ?>
        <a href="register.php" class="btn btn-warning fw-bold me-2">Daftar Sekarang</a>
        <a href="login.php" class="btn btn-outline-light me-2">Login</a>
    <?php endif; ?>
    <a href="pengumuman.php" class="btn btn-outline-light">Cek Pengumuman</a>
</div>

<h4 class="mb-3">Alur Pendaftaran</h4>
<div class="row g-3 mb-4 row-cols-1 row-cols-md-3 row-cols-lg-5">
    <div class="col">
        <div class="card langkah h-100"><div class="card-body">
            <span class="nomor mb-2">1</span>
            <h6 class="fw-bold">Registrasi Akun</h6>
            <p class="small mb-0">Buat akun dengan nama, email, dan password.</p>
        </div></div>
    </div>
    <div class="col">
        <div class="card langkah h-100"><div class="card-body">
            <span class="nomor mb-2">2</span>
            <h6 class="fw-bold">Biodata & Jurusan</h6>
            <p class="small mb-0">Lengkapi data diri, pas foto, data orang tua, nilai, dan jurusan pilihan.</p>
        </div></div>
    </div>
    <div class="col">
        <div class="card langkah h-100"><div class="card-body">
            <span class="nomor mb-2">3</span>
            <h6 class="fw-bold">Upload Berkas</h6>
            <p class="small mb-0">Unggah Kartu Keluarga, Akta Kelahiran, dan Rapor.</p>
        </div></div>
    </div>
    <div class="col">
        <div class="card langkah h-100"><div class="card-body">
            <span class="nomor mb-2">4</span>
            <h6 class="fw-bold">Verifikasi</h6>
            <p class="small mb-0">Panitia memeriksa data dan berkas pendaftaran kamu.</p>
        </div></div>
    </div>
    <div class="col">
        <div class="card langkah h-100"><div class="card-body">
            <span class="nomor mb-2">5</span>
            <h6 class="fw-bold">Pengumuman</h6>
            <p class="small mb-0">Hasil seleksi diumumkan berdasarkan nilai dan kuota jurusan.</p>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-bold">Persyaratan Pendaftaran</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item">
                    <b>Lulusan SMP/MTs</b><br>
                    <small class="text-muted">Sudah lulus atau sedang duduk di kelas 9 SMP/MTs sederajat.</small>
                </li>
                <li class="list-group-item">
                    <b>Kartu Keluarga & Akta Kelahiran</b><br>
                    <small class="text-muted">Hasil scan atau foto yang jelas, format JPG/PNG/PDF maksimal 2 MB.</small>
                </li>
                <li class="list-group-item">
                    <b>Rapor SMP/MTs</b><br>
                    <small class="text-muted">Rapor semester terakhir, dipakai untuk pengisian nilai rata-rata.</small>
                </li>
                <li class="list-group-item">
                    <b>Pas Foto Terbaru</b><br>
                    <small class="text-muted">Ukuran 3x4, foto formal dengan latar belakang polos, JPG/PNG maksimal 2 MB.</small>
                </li>
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-bold">Jadwal Pelaksanaan</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead class="table-light">
                        <tr><th>Kegiatan</th><th>Waktu</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Pendaftaran Online & Upload Berkas</td><td>4 Januari – 31 Maret 2027</td></tr>
                        <tr><td>Verifikasi Berkas</td><td>1 – 15 April 2027</td></tr>
                        <tr><td>Pengumuman Hasil Seleksi</td><td>20 April 2027</td></tr>
                        <tr><td>Daftar Ulang</td><td>21 – 30 April 2027</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-muted">Jadwal dapat menyesuaikan kalender pendidikan dinas setempat.</div>
        </div>
    </div>
</div>

<h4 class="mb-3">Pilihan Jurusan</h4>
<div class="row g-3">
    <?php while ($jurusan = mysqli_fetch_assoc($daftar_jurusan)): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <span class="badge bg-primary mb-2"><?php echo aman($jurusan['kode']) ?></span>
                    <h6 class="fw-bold"><?php echo aman($jurusan['nama']) ?></h6>
                    <p class="small text-muted"><?php echo aman($jurusan['deskripsi']) ?></p>
                </div>
                <div class="card-footer small">
                    Kuota: <b><?php echo $jurusan['kuota'] ?></b> |
                    Pendaftar: <b><?php echo $jurusan['jumlah_pendaftar'] ?></b>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<?php include("includes/footer.php"); ?>
