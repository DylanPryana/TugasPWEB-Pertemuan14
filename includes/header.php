<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $judul ?> | PPDB SMK Nusantara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $root ?>assets/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-nusantara d-print-none">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?php echo $root ?>index.php">PPDB SMK Nusantara</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ROLE_STAF)): ?>
                    <!-- menu staf: muncul sesuai hak akses role-nya -->
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>admin/index.php">Dashboard</a></li>
                    <?php if (boleh('pendaftar')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>admin/pendaftar.php"><?php echo boleh('verifikasi') ? 'Verifikasi' : 'Pendaftar' ?></a></li>
                    <?php endif; ?>
                    <?php if (boleh('seleksi')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>admin/seleksi.php">Seleksi</a></li>
                    <?php endif; ?>
                    <?php if (boleh('jurusan')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>admin/jurusan.php">Jurusan</a></li>
                    <?php endif; ?>
                    <?php if (boleh('laporan')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>admin/laporan.php">Laporan</a></li>
                    <?php endif; ?>
                    <?php if (boleh('pengguna')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>admin/users/index.php">Pengguna</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $root ?>logout.php">
                            Logout (<?php echo aman($_SESSION['nama']) ?> <?php echo badge_role($_SESSION['role']) ?>)
                        </a>
                    </li>

                <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] == 'siswa'): ?>
                    <!-- menu calon siswa -->
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>siswa/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>siswa/biodata.php">Biodata & Jurusan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>siswa/berkas.php">Upload Berkas</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>siswa/bukti.php">Bukti</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>pengumuman.php">Pengumuman</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>logout.php">Logout (<?php echo aman($_SESSION['nama']) ?>)</a></li>

                <?php else: ?>
                    <!-- menu pengunjung -->
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>index.php">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>pengumuman.php">Pengumuman</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $root ?>login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-warning btn-sm ms-lg-2 mt-1" href="<?php echo $root ?>register.php">Daftar Akun</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
