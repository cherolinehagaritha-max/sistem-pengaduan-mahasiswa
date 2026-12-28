# Sistem Pengaduan & Layanan Mahasiswa (UMKT)

Tugas Proyek Individu — Mata Kuliah **Pemrograman Web Dasar**

- **Nama**: Hagaritha Cheroline Baliu
- **NIM**: 2311102441221
- **Universitas**: Universitas Muhammadiyah Kalimantan Timur

## Deskripsi Singkat

Aplikasi web berbasis PHP Native, HTML5, CSS3 Native, dan MySQL untuk mengelola pengaduan mahasiswa kampus. Mahasiswa dapat mendaftar akun, mengirim pengaduan lengkap dengan unggah bukti foto, serta melihat status proses (`Pending`, `Diproses`, `Selesai`) dan tanggapan dari admin. Admin dapat mengelola semua laporan, memberikan tanggapan, mengubah status, serta melakukan CRUD pada tabel kategori.

## Fitur Utama

- Autentikasi Register, Login, dan Logout menggunakan `$_SESSION`, `password_hash()`, dan `password_verify()`.
- CRUD lengkap pada 2 tabel yang saling berelasi (`kategori` dan `pengaduan`).
- Pencarian data menggunakan SQL `LIKE` serta filter berdasarkan kategori dan status.
- Upload bukti foto dengan validasi ekstensi (`jpg`, `jpeg`, `png`) dan ukuran maksimal 2 MB.
- Keamanan dasar menggunakan Prepared Statements (`mysqli_prepare`) dan `htmlspecialchars()`.
- Tampilan responsif menggunakan CSS Native (Flexbox, Grid, dan Media Queries) tanpa framework CSS.

## Cara Instalasi di Localhost (XAMPP / Laragon)

1. Ekstrak folder `project-web` ke dalam direktori server lokal:
   - **XAMPP**: `C:\xampp\htdocs\project-web`
   - **Laragon**: `C:\laragon\www\project-web`
2. Jalankan layanan **Apache** dan **MySQL** melalui XAMPP Control Panel atau Laragon.
3. Buka `http://localhost/phpmyadmin`, masuk ke tab **Import**, pilih file `database.sql` yang ada di dalam folder proyek, lalu klik **Go / Import**.
4. Pastikan pengaturan koneksi di `config/koneksi.php` sudah sesuai (default: host `localhost`, user `root`, password kosong, database `db_pengaduan`).
5. Buka browser dan akses:
   ```
   http://localhost/project-web/
   ```

## Akun Demo

- **Admin**
  - Username: `admin`
  - Password: `admin123`
- **Mahasiswa**
  - Username: `hagaritha`
  - Password: `123456`
