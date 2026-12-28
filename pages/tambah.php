<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$isAdmin = ($_SESSION['role'] === 'admin');
$error = "";

// Ambil daftar kategori dari database
$daftarKategori = [];
$qKat = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
while ($k = mysqli_fetch_assoc($qKat)) {
    $daftarKategori[] = $k;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id     = (int)$_SESSION['user_id'];
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $judul       = trim($_POST['judul'] ?? '');
    $lokasi      = trim($_POST['lokasi'] ?? '');
    $isi_laporan = trim($_POST['isi_laporan'] ?? '');
    $nama_foto   = null;

    if ($kategori_id <= 0 || $judul === '' || $lokasi === '' || $isi_laporan === '') {
        $error = "Kategori, judul, lokasi, dan isi laporan wajib diisi.";
    }

    // Proses upload bukti foto jika ada file yang dipilih
    if ($error === '' && isset($_FILES['bukti_foto']) && $_FILES['bukti_foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['bukti_foto']['error'] !== UPLOAD_ERR_OK) {
            $error = "Gagal mengunggah file gambar.";
        } else {
            $ekstensiValid = ['jpg', 'jpeg', 'png'];
            $namaAsli      = $_FILES['bukti_foto']['name'];
            $ukuranFile    = $_FILES['bukti_foto']['size'];
            $tmpName       = $_FILES['bukti_foto']['tmp_name'];
            $ekstensi      = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

            // Validasi ekstensi dan ukuran maksimal 2 MB
            if (!in_array($ekstensi, $ekstensiValid, true)) {
                $error = "Format foto harus JPG, JPEG, atau PNG.";
            } elseif ($ukuranFile > 2 * 1024 * 1024) {
                $error = "Ukuran file maksimal 2 MB.";
            } elseif (@getimagesize($tmpName) === false) {
                $error = "File yang diunggah bukan gambar yang valid.";
            } else {
                $nama_foto = "bukti_" . time() . "_" . rand(100, 999) . "." . $ekstensi;
                $tujuan    = "../assets/uploads/" . $nama_foto;
                if (!move_uploaded_file($tmpName, $tujuan)) {
                    $error = "Gagal menyimpan foto ke folder uploads.";
                }
            }
        }
    }

    // Simpan ke tabel pengaduan dengan Prepared Statement
    if ($error === '') {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO pengaduan (user_id, kategori_id, judul, isi_laporan, lokasi, bukti_foto)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "iissss", $user_id, $kategori_id, $judul, $isi_laporan, $lokasi, $nama_foto);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: dashboard.php?pesan=tambah_sukses");
            exit;
        } else {
            $error = "Gagal menyimpan data pengaduan.";
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengaduan - Sistem Pengaduan Mahasiswa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container navbar">
            <a href="../index.php" class="logo">Pengaduan Mahasiswa</a>
            <nav>
                <a href="../index.php">Beranda</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="tambah.php" class="active">Buat Laporan</a>
                <?php if ($isAdmin): ?>
                    <a href="kategori.php">Kategori</a>
                <?php endif; ?>
                <a href="../auth/logout.php" class="btn btn-outline">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="card form-box">
            <h1>Buat Pengaduan Baru</h1>
            <p class="subtitle">Isi formulir berikut dan lampirkan bukti foto jika tersedia.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="kategori_id">Kategori Pengaduan</label>
                    <select id="kategori_id" name="kategori_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($daftarKategori as $kat): ?>
                            <option value="<?= $kat['id'] ?>" <?= (int)($_POST['kategori_id'] ?? 0) === (int)$kat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="judul">Judul Laporan</label>
                    <input type="text" id="judul" name="judul" required
                           placeholder="Contoh: Proyektor Ruang 204 Tidak Menyala"
                           value="<?= htmlspecialchars($_POST['judul'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi Kejadian</label>
                    <input type="text" id="lokasi" name="lokasi" required
                           placeholder="Contoh: Gedung E Lantai 2"
                           value="<?= htmlspecialchars($_POST['lokasi'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="isi_laporan">Isi Laporan</label>
                    <textarea id="isi_laporan" name="isi_laporan" rows="5" required
                              placeholder="Jelaskan detail kendala yang dialami..."><?= htmlspecialchars($_POST['isi_laporan'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="bukti_foto">Upload Bukti Foto (Opsional)</label>
                    <input type="file" id="bukti_foto" name="bukti_foto" accept=".jpg,.jpeg,.png">
                    <small class="hint">Format: JPG, JPEG, atau PNG. Maksimal ukuran 2 MB.</small>
                </div>

                <div class="form-buttons">
                    <a href="dashboard.php" class="btn btn-outline">Batal</a>
                    <button type="submit" class="btn">Kirim Pengaduan</button>
                </div>
            </form>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?= date('Y') ?> Sistem Pengaduan Mahasiswa — Hagaritha Cheroline Baliu (2311102441221)</p>
        </div>
    </footer>
</body>
</html>
