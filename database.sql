-- database PPDB Online SMK Nusantara (versi 5: laporan & bukti pendaftaran PDF dengan FPDF)
CREATE DATABASE IF NOT EXISTS ppdb_smk_nusantara_v5;
USE ppdb_smk_nusantara_v5;

-- tabel akun (calon siswa & admin)
CREATE TABLE IF NOT EXISTS users (
    id INT(11) NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('siswa', 'admin') NOT NULL DEFAULT 'siswa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);

-- tabel jurusan yang bisa dipilih
CREATE TABLE IF NOT EXISTS jurusan (
    id INT(11) NOT NULL AUTO_INCREMENT,
    kode VARCHAR(10) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    kuota INT(11) NOT NULL,
    deskripsi TEXT,
    PRIMARY KEY (id)
);

-- tabel biodata + pilihan jurusan + status pendaftaran
CREATE TABLE IF NOT EXISTS pendaftaran (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL UNIQUE,
    no_pendaftaran VARCHAR(20),
    nisn VARCHAR(10) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    tempat_lahir VARCHAR(50) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    jenis_kelamin VARCHAR(20) NOT NULL,
    agama VARCHAR(20) NOT NULL,
    alamat TEXT NOT NULL,
    no_hp VARCHAR(15) NOT NULL,
    asal_sekolah VARCHAR(100) NOT NULL,
    nama_ortu VARCHAR(100) NOT NULL,
    no_hp_ortu VARCHAR(15) NOT NULL,
    nilai_rata DECIMAL(5,2) NOT NULL,
    jurusan_id INT(11) NOT NULL,
    status_verifikasi ENUM('menunggu', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'menunggu',
    catatan_admin TEXT,
    status_seleksi ENUM('belum', 'diterima', 'tidak_diterima') NOT NULL DEFAULT 'belum',
    tanggal_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (jurusan_id) REFERENCES jurusan(id)
);

-- berkas persyaratan yang diupload siswa (KK, akta, rapor, pas foto)
CREATE TABLE IF NOT EXISTS berkas (
    id INT(11) NOT NULL AUTO_INCREMENT,
    pendaftaran_id INT(11) NOT NULL,
    jenis ENUM('kk', 'akta', 'rapor') NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    nama_asli VARCHAR(255) NOT NULL,
    ukuran INT(11) NOT NULL,
    tanggal_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY satu_jenis_per_pendaftar (pendaftaran_id, jenis),
    FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran(id) ON DELETE CASCADE
);

-- riwayat perubahan status verifikasi
CREATE TABLE IF NOT EXISTS riwayat_status (
    id INT(11) NOT NULL AUTO_INCREMENT,
    pendaftaran_id INT(11) NOT NULL,
    status_lama VARCHAR(20),
    status_baru VARCHAR(20) NOT NULL,
    catatan TEXT,
    admin_id INT(11),
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
);

-- pengaturan (buat buka/tutup pengumuman)
CREATE TABLE IF NOT EXISTS pengaturan (
    id INT(11) NOT NULL,
    pengumuman_dibuka TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
);

INSERT INTO pengaturan (id, pengumuman_dibuka) VALUES (1, 0);

-- data jurusan
INSERT INTO jurusan (kode, nama, kuota, deskripsi) VALUES
('RPL', 'Rekayasa Perangkat Lunak', 36, 'Belajar pemrograman, pembuatan website, aplikasi mobile, dan database.'),
('TKJ', 'Teknik Komputer dan Jaringan', 36, 'Belajar merakit komputer, instalasi jaringan, server, dan keamanan jaringan.'),
('AKL', 'Akuntansi dan Keuangan Lembaga', 32, 'Belajar pencatatan keuangan, perpajakan, dan aplikasi akuntansi.'),
('DKV', 'Desain Komunikasi Visual', 32, 'Belajar desain grafis, fotografi, ilustrasi, dan video.');

-- akun admin (password: admin123)
INSERT INTO users (nama, email, password, role) VALUES
('Admin PPDB', 'admin@smknusantara.sch.id', '$2y$10$NKNUJp0TAmEEOSj0DdvKiOmWjJ2WXyiF1uDGqlPMLFe/TWaCie6Wa', 'admin');

-- akun contoh calon siswa (password semua: siswa123)
INSERT INTO users (nama, email, password, role) VALUES
('Rizky Pratama', 'rizky@gmail.com', '$2y$10$bhhV/SljpOiBJm4w1adwpO7AcGnXZitzPXNhL9hANluj6BXROA2Yu', 'siswa'),
('Nabila Putri', 'nabila@gmail.com', '$2y$10$bhhV/SljpOiBJm4w1adwpO7AcGnXZitzPXNhL9hANluj6BXROA2Yu', 'siswa'),
('Dimas Saputra', 'dimas@gmail.com', '$2y$10$bhhV/SljpOiBJm4w1adwpO7AcGnXZitzPXNhL9hANluj6BXROA2Yu', 'siswa'),
('Ayu Lestari', 'ayu@gmail.com', '$2y$10$bhhV/SljpOiBJm4w1adwpO7AcGnXZitzPXNhL9hANluj6BXROA2Yu', 'siswa');

-- contoh data pendaftaran biar ga kosong
INSERT INTO pendaftaran (user_id, no_pendaftaran, nisn, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, agama, alamat, no_hp, asal_sekolah, nama_ortu, no_hp_ortu, nilai_rata, jurusan_id, status_verifikasi) VALUES
(2, 'PPDB20260001', '0112233445', 'Rizky Pratama', 'Surabaya', '2011-03-14', 'laki-laki', 'Islam', 'Jl. Keputih No. 12, Surabaya', '081234567801', 'SMPN 6 Surabaya', 'Bambang Pratama', '081234567802', 88.50, 1, 'terverifikasi'),
(3, 'PPDB20260002', '0112233446', 'Nabila Putri', 'Sidoarjo', '2011-07-02', 'perempuan', 'Islam', 'Jl. Pahlawan No. 3, Sidoarjo', '081234567803', 'SMPN 1 Sidoarjo', 'Sri Wahyuni', '081234567804', 91.25, 1, 'terverifikasi'),
(4, 'PPDB20260003', '0112233447', 'Dimas Saputra', 'Gresik', '2010-11-20', 'laki-laki', 'Kristen', 'Jl. Veteran No. 21, Gresik', '081234567805', 'SMP Petra 2', 'Yohanes Saputra', '081234567806', 82.00, 2, 'menunggu'),
(5, 'PPDB20260004', '0112233448', 'Ayu Lestari', 'Surabaya', '2011-01-09', 'perempuan', 'Hindu', 'Jl. Mulyosari No. 5, Surabaya', '081234567807', 'SMPN 19 Surabaya', 'Made Lestari', '081234567808', 85.75, 4, 'menunggu');

-- contoh berkas untuk data awal (file contohnya ada di folder uploads)
INSERT INTO berkas (pendaftaran_id, jenis, nama_file, nama_asli, ukuran) VALUES
(1, 'kk', 'contoh_1_kk.png', 'Kartu Keluarga.png', 11128),
(1, 'akta', 'contoh_1_akta.png', 'Akta Kelahiran.png', 10653),
(1, 'rapor', 'contoh_1_rapor.png', 'Rapor.png', 11412),
(2, 'kk', 'contoh_2_kk.png', 'Kartu Keluarga.png', 10507),
(2, 'akta', 'contoh_2_akta.png', 'Akta Kelahiran.png', 10029),
(2, 'rapor', 'contoh_2_rapor.png', 'Rapor.png', 10792),
(3, 'kk', 'contoh_3_kk.png', 'Kartu Keluarga.png', 11374),
(3, 'akta', 'contoh_3_akta.png', 'Akta Kelahiran.png', 10896),
(3, 'rapor', 'contoh_3_rapor.png', 'Rapor.png', 11658),
(4, 'kk', 'contoh_4_kk.png', 'Kartu Keluarga.png', 11056),
(4, 'akta', 'contoh_4_akta.png', 'Akta Kelahiran.png', 10580);

-- contoh riwayat status
INSERT INTO riwayat_status (pendaftaran_id, status_lama, status_baru, catatan, admin_id) VALUES
(1, NULL, 'menunggu', 'Pendaftaran dikirim oleh calon siswa', NULL),
(1, 'menunggu', 'terverifikasi', 'Data dan berkas lengkap', 1),
(2, NULL, 'menunggu', 'Pendaftaran dikirim oleh calon siswa', NULL),
(2, 'menunggu', 'terverifikasi', 'Data dan berkas lengkap', 1),
(3, NULL, 'menunggu', 'Pendaftaran dikirim oleh calon siswa', NULL),
(4, NULL, 'menunggu', 'Pendaftaran dikirim oleh calon siswa', NULL);

-- =====================================================
-- PERTEMUAN 12: tambah kolom pas foto di tabel pendaftaran
-- =====================================================
ALTER TABLE pendaftaran ADD COLUMN foto VARCHAR(255) NULL AFTER no_hp;

-- pas foto contoh untuk data awal (filenya ada di folder uploads/foto)
UPDATE pendaftaran SET foto = 'contoh_foto_1.png' WHERE id = 1;
UPDATE pendaftaran SET foto = 'contoh_foto_2.png' WHERE id = 2;
UPDATE pendaftaran SET foto = 'contoh_foto_3.png' WHERE id = 3;
UPDATE pendaftaran SET foto = 'contoh_foto_4.png' WHERE id = 4;

-- =====================================================
-- PERTEMUAN 13: role user, status akun, dan log aktivitas
-- =====================================================

-- menambah role panitia dan verifikator
ALTER TABLE users
    MODIFY role ENUM('admin', 'panitia', 'verifikator', 'siswa') NOT NULL DEFAULT 'siswa';

-- menambah status aktif/nonaktif akun + waktu perubahan
ALTER TABLE users
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role,
    ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- tabel log aktivitas pengguna
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NULL,
    aktivitas VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_log_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- akun staf contoh
-- panitia@smknusantara.sch.id     / panitia123
-- verifikator@smknusantara.sch.id / verifikator123
INSERT INTO users (nama, email, password, role) VALUES
('Panitia PPDB', 'panitia@smknusantara.sch.id', '$2y$10$KwKo5mRTtvFs5p4aRTWWPOQlQuaM0rNOI9XfvYQA2ihmr0v51Mv5G', 'panitia'),
('Verifikator PPDB', 'verifikator@smknusantara.sch.id', '$2y$10$lv0t7v4Tx/SAfeLKqMQPH.eZo3g00zZCotoJP5SNLVbxNO4DOCdCG', 'verifikator');
