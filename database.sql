-- Database Sistem Pengaduan Mahasiswa
-- Hagaritha Cheroline Baliu (2311102441221) - UMKT

CREATE DATABASE IF NOT EXISTS db_pengaduan;
USE db_pengaduan;

DROP TABLE IF EXISTS pengaduan;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;

-- Tabel users untuk login admin dan mahasiswa
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(25) DEFAULT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'mahasiswa') NOT NULL DEFAULT 'mahasiswa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel kategori pengaduan (relasi ke tabel pengaduan)
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    keterangan VARCHAR(255) DEFAULT NULL
);

-- Tabel pengaduan mahasiswa
CREATE TABLE pengaduan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    kategori_id INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi_laporan TEXT NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    bukti_foto VARCHAR(255) DEFAULT NULL,
    status ENUM('Pending', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Pending',
    tanggapan TEXT DEFAULT NULL,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT
);

-- Data awal users
-- admin     : admin123
-- hagaritha : 123456
INSERT INTO users (nama, nim, username, password, role) VALUES
('Admin Kampus', NULL, 'admin', '$2y$10$Nz96yOWniahs1TSAeg5T6.rFCz/Z3gkmEBL3JM00/gbMjYZlGSrQm', 'admin'),
('Hagaritha Cheroline Baliu', '2311102441221', 'hagaritha', '$2y$10$pWhwathApwj5Kft8QKL.OeYhjLlrNHJPCTwwJywJ.1eXo6A2aSoOa', 'mahasiswa');

-- Data awal kategori
INSERT INTO kategori (nama_kategori, keterangan) VALUES
('Fasilitas Kampus', 'Kerusakan ruang kelas, AC, proyektor, meja, kursi, dan laboratorium'),
('Layanan Akademik', 'Kendala KRS, jadwal kuliah, nilai, dan administrasi prodi'),
('Jaringan & IT', 'Gangguan WiFi kampus dan sistem informasi akademik'),
('Kebersihan & Keamanan', 'Kebersihan lingkungan kampus, toilet, dan area parkir');

-- Data awal contoh pengaduan
INSERT INTO pengaduan (user_id, kategori_id, judul, isi_laporan, lokasi, bukti_foto, status, tanggapan) VALUES
(2, 1, 'AC Ruang 302 Tidak Dingin', 'AC di ruang 302 Gedung E tidak dingin saat jam perkuliahan siang, mohon bantuan pengecekan dari teknisi.', 'Gedung E Ruang 302', NULL, 'Diproses', 'Laporan sudah diteruskan ke bagian sarana prasarana untuk dicek minggu ini.'),
(2, 3, 'WiFi Perpustakaan Lantai 2 Lambat', 'Koneksi WiFi di lantai 2 perpustakaan sering putus saat dipakai membuka portal akademik.', 'Perpustakaan Lantai 2', NULL, 'Selesai', 'Perangkat router di lantai 2 sudah di-restart dan jaringan sudah kembali normal.'),
(2, 4, 'Lampu Parkir Motor Belakang Padam', 'Beberapa lampu di area parkir motor sisi belakang padam saat sore menjelang malam.', 'Parkir Motor Belakang', NULL, 'Pending', NULL);
