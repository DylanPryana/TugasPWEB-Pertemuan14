# PPDB Online SMK Nusantara v5 (PHP + MySQL)

Tugas Pemrograman Web Pertemuan 14: menambah fitur ekspor dan unduh PDF menggunakan library FPDF pada aplikasi PPDB Online SMK Nusantara.
Dibuat dengan PHP native, MySQL, Bootstrap 5, dan FPDF.

## Yang Baru di Versi 5 (Pertemuan 14)
- **Library FPDF** (`libs/fpdf/`): PDF dibuat di server, tidak butuh koneksi internet atau library JavaScript
- **includes/pdf.php**: kelas `PdfNusantara` (turunan `FPDF`) dengan kop sekolah dan footer (waktu cetak, dicetak oleh, nomor halaman "Halaman x dari y") di setiap halaman, judul kolom tabel otomatis diulang di halaman baru, teks panjang dipotong dengan "...", pas foto dijaga rasionya, dan tanda centang/silang digambar sendiri
- **Laporan PDF** (`admin/laporan-pdf.php`, role Admin & Panitia): A4 landscape, mengikuti filter di halaman Laporan, berisi ringkasan jumlah per status, jumlah per jurusan, dan tabel data rinci
- **Bukti pendaftaran PDF** (`siswa/bukti-pdf.php`): A4 portrait berisi nomor pendaftaran, data diri + pas foto, informasi pendaftaran, kelengkapan berkas, catatan, dan tempat tanda tangan panitia
- **Bukti PDF dari sisi staf** (`admin/bukti-pdf.php`, role Admin & Verifikator): tombol di halaman Detail Pendaftar
- Setiap PDF punya pilihan **Lihat PDF** (dibuka di tab baru) dan **Unduh PDF** (langsung tersimpan), dan tercatat di log aktivitas
- Tombol unduh bukti versi lama (html2pdf.js) diganti dengan PDF dari server

## Fitur dari Versi 4 (Pertemuan 13)
- **4 role**: Admin, Panitia, Verifikator, dan Siswa, masing-masing dengan menu dan dashboard sendiri
- **Hak akses (RBAC)** diatur di `includes/rbac.php`; halaman yang tidak boleh dibuka menampilkan **403 Akses Ditolak**
- **Manajemen pengguna** (`admin/users/`, khusus admin): statistik per role, cari nama/email/ID, filter role & status, pagination 10 data, tambah, edit (password boleh dikosongkan), aktifkan/nonaktifkan, hapus
- **Akun nonaktif** tidak bisa login, dan sesi yang sedang aktif langsung dikeluarkan
- **Log aktivitas**: login, logout, akses ditolak, perubahan status pendaftar, seleksi, dan perubahan akun tercatat beserta IP
- **Aturan keamanan**: admin tidak bisa menghapus/menonaktifkan/mengubah role akunnya sendiri; admin aktif terakhir dilindungi; siswa yang sudah mendaftar dan staf yang pernah mengubah status tidak bisa dihapus (pakai Nonaktifkan)
- Semua form POST memakai **token CSRF**, aksi hapus tidak bisa lewat link GET
- Database: role jadi `ENUM('admin','panitia','verifikator','siswa')`, kolom `is_active` & `updated_at`, tabel baru `activity_logs`

### Hak Akses per Role
| Fitur | Admin | Panitia | Verifikator | Siswa |
|---|:-:|:-:|:-:|:-:|
| Dashboard staf & data pendaftar | ✓ | ✓ | ✓ | – |
| Verifikasi berkas & status | ✓ | – | ✓ | – |
| Seleksi & pengumuman | ✓ | ✓ | – | – |
| Laporan, export CSV & laporan PDF | ✓ | ✓ | – | – |
| Kelola jurusan | ✓ | – | – | – |
| Hapus pendaftar | ✓ | – | – | – |
| Manajemen pengguna & log | ✓ | – | – | – |
| Bukti pendaftaran PDF siswa mana pun | ✓ | – | ✓ | – |
| Biodata, berkas, bukti pendaftaran (PDF) | – | – | – | ✓ |

## Fitur dari Versi 3 (Pertemuan 12)
- **Pas foto di biodata**: upload pas foto 3x4 (JPG/PNG, maks. 2 MB) dengan pratinjau dan cek ukuran langsung di browser, wajib diisi
- **lihat-foto.php**: menampilkan pas foto dengan cek hak akses (siswa hanya fotonya sendiri, admin semua)
- **Bukti pendaftaran** (`siswa/bukti.php`): nomor pendaftaran, pas foto, biodata, jurusan, status, dan daftar berkas, dengan tombol **Unduh PDF** dan **Cetak**
- Menu **Bukti** di navbar siswa, pas foto tampil di dashboard siswa dan detail admin
- Admin tidak bisa memverifikasi pendaftar yang belum mengupload pas foto
- Nama berkas otomatis sesuai jenisnya (contoh: `Kartu Keluarga.pdf`)
- Database: `ALTER TABLE pendaftaran ADD COLUMN foto VARCHAR(255) NULL AFTER no_hp`

## Fitur dari Versi 2 (Pertemuan 11)
- **Upload berkas persyaratan**: Kartu Keluarga, Akta Kelahiran, dan Rapor (JPG/PNG/PDF, maks. 2 MB)
- **Akses berkas aman**: file disimpan dengan nama acak, folder `uploads/` diblokir, dan file hanya bisa dibuka lewat `lihat-berkas.php` oleh pemiliknya atau admin
- **Riwayat status**: setiap perubahan status verifikasi tercatat (waktu, status lama → baru, catatan, oleh siapa)
- **Laporan admin**: statistik pendaftar, rekap per jurusan (sisa kuota, rata-rata nilai), tabel data dengan filter
- **Export CSV (Excel)** sesuai filter laporan
- **Beranda lebih lengkap**: persyaratan pendaftaran dan jadwal pelaksanaan
- Verifikasi hanya bisa dilakukan jika berkas sudah lengkap

## Fitur Lengkap

**Calon Siswa**
- Registrasi akun dan login
- Mengisi biodata + pas foto, data orang tua, nilai rata-rata, dan memilih jurusan
- Upload berkas persyaratan
- Dashboard 5 tahapan (registrasi → biodata → berkas → verifikasi → pengumuman) + riwayat status
- Memperbaiki biodata/berkas jika ditolak panitia
- Unduh / cetak bukti pendaftaran dengan pas foto

**Staf PPDB (sesuai role)**
- Dashboard rekap pendaftar
- Data pendaftar dengan filter, pencarian, dan kelengkapan berkas
- Detail pendaftar: lihat berkas, verifikasi (terverifikasi / ditolak + catatan), riwayat status
- Seleksi otomatis: ranking nilai per jurusan sesuai kuota
- Buka / tutup pengumuman hasil seleksi
- Kelola jurusan (tambah, edit, hapus, atur kuota)
- Laporan PPDB + unduh CSV

**Umum**
- Beranda: alur pendaftaran, persyaratan, jadwal, dan daftar jurusan
- Pengumuman: cek hasil seleksi dengan nomor pendaftaran

## Struktur Folder
```
ppdb-smk-nusantara-v5/
├── config.php              # koneksi database, session, fungsi bantu (cek login, riwayat, dll)
├── includes/
│   ├── header.php / footer.php
│   ├── pdf.php             # kelas PdfNusantara (kop, footer, tabel) + bukti pendaftaran PDF
│   ├── rbac.php            # daftar role, hak akses, 403, log aktivitas, CSRF
│   └── users.php           # validasi & aturan manajemen pengguna
├── assets/style.css
├── index.php               # beranda
├── register.php / login.php / logout.php
├── pengumuman.php          # cek hasil seleksi
├── lihat-berkas.php        # menampilkan berkas dengan cek hak akses
├── lihat-foto.php          # menampilkan pas foto dengan cek hak akses
├── libs/fpdf/              # library FPDF (fpdf.org)
├── uploads/                # berkas siswa (diblokir lewat .htaccess)
│   └── foto/               # pas foto siswa
├── siswa/                  # dashboard, biodata + pas foto, berkas, bukti pendaftaran, bukti-pdf
├── admin/                  # dashboard, pendaftar, detail, seleksi, jurusan, laporan, export-csv, laporan-pdf, bukti-pdf
│   └── users/              # index, create, edit, _form, status, delete, logs
├── README.md
└── database.sql            # struktur dan data awal database
```

## Tabel Database (`ppdb_smk_nusantara_v5`)
| Tabel | Isi |
|---|---|
| `users` | akun login, role (`admin` / `panitia` / `verifikator` / `siswa`), status aktif, password di-hash |
| `jurusan` | kode, nama, kuota, deskripsi |
| `pendaftaran` | biodata, **pas foto**, nilai, jurusan pilihan, status verifikasi, status seleksi |
| `berkas` | berkas yang diupload (jenis, nama file, ukuran, waktu upload) |
| `riwayat_status` | riwayat perubahan status verifikasi |
| `pengaturan` | status pengumuman dibuka / ditutup |
| `activity_logs` | log aktivitas pengguna (aktivitas, IP, waktu) |

## Cara Menjalankan (XAMPP)
1. Copy folder `ppdb-smk-nusantara-v5` ke `C:\xampp\htdocs\`
2. Start **Apache** dan **MySQL** di XAMPP Control Panel
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `database.sql` → **Import**
4. Buka `http://localhost/ppdb-smk-nusantara-v5`

## Akun Demo
| Role | Email | Password |
|---|---|---|
| Admin | admin@smknusantara.sch.id | admin123 |
| Panitia | panitia@smknusantara.sch.id | panitia123 |
| Verifikator | verifikator@smknusantara.sch.id | verifikator123 |
| Calon siswa | rizky@gmail.com | siswa123 |

Akun calon siswa lain: nabila@gmail.com, dimas@gmail.com, ayu@gmail.com (password: siswa123).
Akun Ayu sengaja belum mengupload Rapor untuk contoh berkas yang belum lengkap.
