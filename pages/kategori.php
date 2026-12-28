<?php
session_start();
require_once "../config/koneksi.php";

// Proteksi halaman: hanya admin yang boleh mengelola kategori
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$info  = "";

// Hapus kategori (cek relasi dulu agar tidak error foreign key)
if (isset($_GET['hapus'])) {
    $hapusId = (int)$_GET['hapus'];
    if ($hapusId > 0) {
        $cek = mysqli_prepare($conn, "SELECT COUNT(*) AS jml FROM pengaduan WHERE kategori_id = ?");
        mysqli_stmt_bind_param($cek, "i", $hapusId);
        mysqli_stmt_execute($cek);
        $jml = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($cek))['jml'];
        mysqli_stmt_close($cek);

        if ($jml > 0) {
            $error = "Kategori tidak dapat dihapus karena masih digunakan oleh {$jml} pengaduan.";
        } else {
            $del = mysqli_prepare($conn, "DELETE FROM kategori WHERE id = ?");
            mysqli_stmt_bind_param($del, "i", $hapusId);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
            header("Location: kategori.php?pesan=hapus_sukses");
            exit;
        }
    }
}

// Tambah atau edit kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idEdit        = (int)($_POST['id'] ?? 0);
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    $keterangan    = trim($_POST['keterangan'] ?? '');

    if ($nama_kategori === '') {
        $error = "Nama kategori wajib diisi.";
    } else {
        // Cek duplikat nama kategori agar tidak bentrok dengan UNIQUE
        if ($idEdit > 0) {
            $cekNama = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama_kategori = ? AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($cekNama, "si", $nama_kategori, $idEdit);
        } else {
            $cekNama = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama_kategori = ? LIMIT 1");
            mysqli_stmt_bind_param($cekNama, "s", $nama_kategori);
        }
        mysqli_stmt_execute($cekNama);
        mysqli_stmt_store_result($cekNama);
        $sudahAda = mysqli_stmt_num_rows($cekNama) > 0;
        mysqli_stmt_close($cekNama);

        if ($sudahAda) {
            $error = "Nama kategori sudah ada, silakan gunakan nama lain.";
        } elseif ($idEdit > 0) {
            $upd = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori = ?, keterangan = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, "ssi", $nama_kategori, $keterangan, $idEdit);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
            header("Location: kategori.php?pesan=edit_sukses");
            exit;
        } else {
            $ins = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori, keterangan) VALUES (?, ?)");
            mysqli_stmt_bind_param($ins, "ss", $nama_kategori, $keterangan);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
            header("Location: kategori.php?pesan=tambah_sukses");
            exit;
        }
    }
}

// Ambil data jika sedang mode edit
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $st = mysqli_prepare($conn, "SELECT * FROM kategori WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($st, "i", $editId);
    mysqli_stmt_execute($st);
    $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
}

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'tambah_sukses') $info = "Kategori berhasil ditambahkan.";
    if ($_GET['pesan'] === 'edit_sukses')   $info = "Kategori berhasil diperbarui.";
    if ($_GET['pesan'] === 'hapus_sukses')  $info = "Kategori berhasil dihapus.";
}

// Ambil semua kategori beserta jumlah pengaduan
$sqlKat = "SELECT k.*, COUNT(p.id) AS total_laporan
           FROM kategori k
           LEFT JOIN pengaduan p ON p.kategori_id = k.id
           GROUP BY k.id
           ORDER BY k.nama_kategori ASC";
$resKat = mysqli_query($conn, $sqlKat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Sistem Pengaduan Mahasiswa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container navbar">
            <a href="../index.php" class="logo">Pengaduan Mahasiswa</a>
            <nav>
                <a href="../index.php">Beranda</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="tambah.php">Buat Laporan</a>
                <a href="kategori.php" class="active">Kategori</a>
                <a href="../auth/logout.php" class="btn btn-outline">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="page-top">
            <div>
                <h1>Kelola Kategori Pengaduan</h1>
                <p>Tambah, ubah, atau hapus kategori layanan yang berelasi dengan tabel pengaduan.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline">Kembali ke Dashboard</a>
        </section>

        <?php if ($info !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="two-col">
            <div class="card">
                <h2><?= $editData ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
                <form method="POST" action="kategori.php">
                    <input type="hidden" name="id" value="<?= $editData ? (int)$editData['id'] : 0 ?>">

                    <div class="form-group">
                        <label for="nama_kategori">Nama Kategori</label>
                        <input type="text" id="nama_kategori" name="nama_kategori" required
                               value="<?= htmlspecialchars($editData['nama_kategori'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" rows="3"><?= htmlspecialchars($editData['keterangan'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="form-buttons">
                        <?php if ($editData): ?>
                            <a href="kategori.php" class="btn btn-outline">Batal</a>
                        <?php endif; ?>
                        <button type="submit" class="btn"><?= $editData ? 'Simpan' : 'Tambah' ?></button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Daftar Kategori</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Keterangan</th>
                                <th>Jumlah</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while ($k = mysqli_fetch_assoc($resKat)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($k['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($k['keterangan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int)$k['total_laporan'] ?></td>
                                    <td class="aksi-col">
                                        <a href="kategori.php?edit=<?= $k['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                        <a href="kategori.php?hapus=<?= $k['id'] ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Yakin ingin menghapus kategori ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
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
