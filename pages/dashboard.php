<?php
session_start();
require_once "../config/koneksi.php";

// Proteksi halaman: wajib login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$role    = $_SESSION['role'];
$isAdmin = ($role === 'admin');

// Ambil parameter pencarian dan filter
$cari     = trim($_GET['cari'] ?? '');
$kategori = (int)($_GET['kategori'] ?? 0);
$status   = trim($_GET['status'] ?? '');

// Ambil daftar kategori untuk dropdown filter
$daftarKategori = [];
$qKat = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
while ($k = mysqli_fetch_assoc($qKat)) {
    $daftarKategori[] = $k;
}

// Susun query pencarian (LIKE) dan filter kategori/status dengan Prepared Statement
$sql = "SELECT p.*, k.nama_kategori, u.nama AS nama_pelapor, u.nim
        FROM pengaduan p
        JOIN kategori k ON p.kategori_id = k.id
        JOIN users u ON p.user_id = u.id
        WHERE 1=1";

$params = [];
$types  = "";

if (!$isAdmin) {
    $sql .= " AND p.user_id = ?";
    $params[] = $user_id;
    $types .= "i";
}

if ($cari !== '') {
    $sql .= " AND (p.judul LIKE ? OR p.isi_laporan LIKE ? OR p.lokasi LIKE ?)";
    $like = "%" . $cari . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if ($kategori > 0) {
    $sql .= " AND p.kategori_id = ?";
    $params[] = $kategori;
    $types .= "i";
}

if (in_array($status, ['Pending', 'Diproses', 'Selesai'], true)) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY p.tanggal DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$dataPengaduan = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Hitung ringkasan status
$total = 0; $pending = 0; $diproses = 0; $selesai = 0;
if ($isAdmin) {
    $stStat = mysqli_prepare($conn, "SELECT status, COUNT(*) AS jml FROM pengaduan GROUP BY status");
} else {
    $stStat = mysqli_prepare($conn, "SELECT status, COUNT(*) AS jml FROM pengaduan WHERE user_id = ? GROUP BY status");
    mysqli_stmt_bind_param($stStat, "i", $user_id);
}
mysqli_stmt_execute($stStat);
$resStat = mysqli_stmt_get_result($stStat);
while ($s = mysqli_fetch_assoc($resStat)) {
    $total += (int)$s['jml'];
    if ($s['status'] === 'Pending')  $pending  = (int)$s['jml'];
    if ($s['status'] === 'Diproses') $diproses = (int)$s['jml'];
    if ($s['status'] === 'Selesai')  $selesai  = (int)$s['jml'];
}
mysqli_stmt_close($stStat);

// Pesan notifikasi sederhana
$pesan = "";
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'tambah_sukses') $pesan = "Pengaduan baru berhasil dikirim.";
    if ($_GET['pesan'] === 'edit_sukses')   $pesan = "Data pengaduan berhasil diperbarui.";
    if ($_GET['pesan'] === 'hapus_sukses')  $pesan = "Data pengaduan berhasil dihapus.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Pengaduan Mahasiswa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container navbar">
            <a href="../index.php" class="logo">Pengaduan Mahasiswa</a>
            <nav>
                <a href="../index.php">Beranda</a>
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="tambah.php">Buat Laporan</a>
                <?php if ($isAdmin): ?>
                    <a href="kategori.php">Kategori</a>
                <?php endif; ?>
                <a href="../auth/logout.php" class="btn btn-outline">Logout (<?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="page-top">
            <div>
                <h1>Dashboard <?= $isAdmin ? 'Admin' : 'Mahasiswa' ?></h1>
                <p>Selamat datang, <strong><?= htmlspecialchars($_SESSION['nama'], ENT_QUOTES, 'UTF-8') ?></strong><?= !$isAdmin && !empty($_SESSION['nim']) ? ' (NIM: ' . htmlspecialchars($_SESSION['nim'], ENT_QUOTES, 'UTF-8') . ')' : '' ?></p>
            </div>
            <div class="top-actions">
                <?php if ($isAdmin): ?>
                    <a href="kategori.php" class="btn btn-outline">Kelola Kategori</a>
                <?php endif; ?>
                <a href="tambah.php" class="btn">+ Tambah Pengaduan</a>
            </div>
        </section>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="stats">
            <div class="stat-box">
                <span>Total</span>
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
            <h2>Daftar Pengaduan</h2>

            <form method="GET" action="" class="filter-form">
                <input type="text" name="cari" placeholder="Cari judul, isi, atau lokasi..."
                       value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>">

                <select name="kategori">
                    <option value="0">Semua Kategori</option>
                    <?php foreach ($daftarKategori as $kat): ?>
                        <option value="<?= $kat['id'] ?>" <?= $kategori === (int)$kat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Diproses" <?= $status === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                    <option value="Selesai" <?= $status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>

                <button type="submit" class="btn">Cari</button>
                <?php if ($cari !== '' || $kategori > 0 || $status !== ''): ?>
                    <a href="dashboard.php" class="btn btn-outline">Reset</a>
                <?php endif; ?>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul &amp; Laporan</th>
                            <th>Kategori</th>
                            <?php if ($isAdmin): ?>
                                <th>Pelapor</th>
                            <?php endif; ?>
                            <th>Bukti Foto</th>
                            <th>Status &amp; Tanggapan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($dataPengaduan) > 0): ?>
                            <?php $no = 1; foreach ($dataPengaduan as $row): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <p class="small-text"><?= nl2br(htmlspecialchars($row['isi_laporan'], ENT_QUOTES, 'UTF-8')) ?></p>
                                        <p class="meta-text">Lokasi: <?= htmlspecialchars($row['lokasi'], ENT_QUOTES, 'UTF-8') ?> | <?= date('d-m-Y H:i', strtotime($row['tanggal'])) ?></p>
                                    </td>
                                    <td><?= htmlspecialchars($row['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php if ($isAdmin): ?>
                                        <td>
                                            <?= htmlspecialchars($row['nama_pelapor'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php if (!empty($row['nim'])): ?>
                                                <div class="meta-text"><?= htmlspecialchars($row['nim'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td>
                                        <?php if (!empty($row['bukti_foto']) && file_exists('../assets/uploads/' . basename($row['bukti_foto']))): ?>
                                            <a href="../assets/uploads/<?= htmlspecialchars(basename($row['bukti_foto']), ENT_QUOTES, 'UTF-8') ?>" target="_blank">
                                                <img src="../assets/uploads/<?= htmlspecialchars(basename($row['bukti_foto']), ENT_QUOTES, 'UTF-8') ?>" alt="Bukti foto" class="thumb">
                                            </a>
                                        <?php else: ?>
                                            <span class="meta-text">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= strtolower($row['status']) ?>">
                                            <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if (!empty($row['tanggapan'])): ?>
                                            <p class="tanggapan-text">
                                                <strong>Tanggapan:</strong> <?= nl2br(htmlspecialchars($row['tanggapan'], ENT_QUOTES, 'UTF-8')) ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="meta-text">Belum ada tanggapan</p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="aksi-col">
                                        <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline">
                                            <?= $isAdmin ? 'Tanggapi / Edit' : 'Edit' ?>
                                        </a>
                                        <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Yakin ingin menghapus pengaduan ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= $isAdmin ? 7 : 6 ?>" class="text-center">Data pengaduan tidak ditemukan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?= date('Y') ?> Sistem Pengaduan Mahasiswa — Hagaritha Cheroline Baliu (2311102441221)</p>
        </div>
    </footer>
</body>
</html>
