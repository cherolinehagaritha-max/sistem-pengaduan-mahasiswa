<?php
session_start();
require_once "config/koneksi.php";

// Hitung ringkasan status pengaduan
$total    = 0;
$pending  = 0;
$diproses = 0;
$selesai  = 0;

$qStat = mysqli_query($conn, "SELECT status, COUNT(*) AS jumlah FROM pengaduan GROUP BY status");
if ($qStat) {
    while ($row = mysqli_fetch_assoc($qStat)) {
        $total += (int)$row['jumlah'];
        if ($row['status'] === 'Pending')  $pending  = (int)$row['jumlah'];
        if ($row['status'] === 'Diproses') $diproses = (int)$row['jumlah'];
        if ($row['status'] === 'Selesai')  $selesai  = (int)$row['jumlah'];
    }
}

// Ambil 5 pengaduan terbaru untuk ditampilkan di halaman utama
$sqlTerbaru = "SELECT p.judul, p.lokasi, p.status, p.tanggal, k.nama_kategori
               FROM pengaduan p
               JOIN kategori k ON p.kategori_id = k.id
               ORDER BY p.tanggal DESC
               LIMIT 5";
$resTerbaru = mysqli_query($conn, $sqlTerbaru);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pengaduan Mahasiswa - UMKT</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="container navbar">
            <a href="index.php" class="logo">Pengaduan Mahasiswa</a>
            <nav>
                <a href="index.php" class="active">Beranda</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="pages/dashboard.php">Dashboard</a>
                    <a href="pages/tambah.php">Buat Laporan</a>
                    <a href="auth/logout.php" class="btn btn-outline">Logout</a>
                <?php else: ?>
                    <a href="auth/login.php">Login</a>
                    <a href="auth/register.php" class="btn">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <h1>Sistem Pengaduan &amp; Layanan Mahasiswa</h1>
            <p>
                Media penyampaian laporan kendala fasilitas, akademik, jaringan, maupun layanan kampus
                di lingkungan Universitas Muhammadiyah Kalimantan Timur.
            </p>
            <div class="hero-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="pages/tambah.php" class="btn">Ajukan Pengaduan</a>
                    <a href="pages/dashboard.php" class="btn btn-outline">Lihat Dashboard</a>
                <?php else: ?>
                    <a href="auth/register.php" class="btn">Daftar Akun Mahasiswa</a>
                    <a href="auth/login.php" class="btn btn-outline">Masuk</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="stats">
            <div class="stat-box">
                <span>Total Laporan</span>
                <strong><?= $total ?></strong>
            </div>
            <div class="stat-box pending">
                <span>Pending</span>
                <strong><?= $pending ?></strong>
            </div>
            <div class="stat-box diproses">
                <span>Diproses</span>
                <strong><?= $diproses ?></strong>
            </div>
            <div class="stat-box selesai">
                <span>Selesai</span>
                <strong><?= $selesai ?></strong>
            </div>
        </section>

        <section class="card">
            <h2>Pengaduan Terbaru</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul Laporan</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resTerbaru && mysqli_num_rows($resTerbaru) > 0): ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($resTerbaru)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($row['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($row['lokasi'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                                    <td>
                                        <span class="badge badge-<?= strtolower($row['status']) ?>">
                                            <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">Belum ada data pengaduan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?= date('Y') ?> Sistem Pengaduan Mahasiswa — Hagaritha Cheroline Baliu (2311102441221) | UMKT</p>
        </div>
    </footer>
</body>
</html>
