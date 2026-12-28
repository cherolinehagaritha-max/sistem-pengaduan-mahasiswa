<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$isAdmin = ($_SESSION['role'] === 'admin');
$id      = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: dashboard.php");
    exit;
}

// Ambil data pengaduan yang akan diedit
$stmt = mysqli_prepare($conn, "SELECT * FROM pengaduan WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$data) {
    header("Location: dashboard.php");
    exit;
}

// Mahasiswa hanya boleh mengedit pengaduannya sendiri
if (!$isAdmin && (int)$data['user_id'] !== $user_id) {
    header("Location: dashboard.php");
    exit;
}

$daftarKategori = [];
$qKat = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
while ($k = mysqli_fetch_assoc($qKat)) {
    $daftarKategori[] = $k;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $judul       = trim($_POST['judul'] ?? '');
    $lokasi      = trim($_POST['lokasi'] ?? '');
    $isi_laporan = trim($_POST['isi_laporan'] ?? '');
    $status      = $data['status'];
    $tanggapan   = $data['tanggapan'];
    $nama_foto   = $data['bukti_foto'];

    // Hanya admin yang dapat mengubah status proses dan tanggapan
    if ($isAdmin) {
        $inputStatus = $_POST['status'] ?? 'Pending';
        if (in_array($inputStatus, ['Pending', 'Diproses', 'Selesai'], true)) {
            $status = $inputStatus;
        }
        $tanggapan = trim($_POST['tanggapan'] ?? '');
        if ($tanggapan === '') {
            $tanggapan = null;
        }
    }

    if ($kategori_id <= 0 || $judul === '' || $lokasi === '' || $isi_laporan === '') {
        $error = "Kategori, judul, lokasi, dan isi laporan wajib diisi.";
    }

    // Validasi upload foto baru jika diganti
    $fotoLama = $data['bukti_foto'];
    if ($error === '' && isset($_FILES['bukti_foto']) && $_FILES['bukti_foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['bukti_foto']['error'] !== UPLOAD_ERR_OK) {
            $error = "Gagal mengunggah foto baru.";
        } else {
            $ekstensiValid = ['jpg', 'jpeg', 'png'];
            $namaAsli      = $_FILES['bukti_foto']['name'];
            $ukuranFile    = $_FILES['bukti_foto']['size'];
            $tmpName       = $_FILES['bukti_foto']['tmp_name'];
            $ekstensi      = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

            if (!in_array($ekstensi, $ekstensiValid, true)) {
                $error = "Format foto harus JPG, JPEG, atau PNG.";
            } elseif ($ukuranFile > 2 * 1024 * 1024) {
                $error = "Ukuran file maksimal 2 MB.";
            } elseif (@getimagesize($tmpName) === false) {
                $error = "File yang diunggah bukan gambar yang valid.";
            } else {
                $namaBaru = "bukti_" . time() . "_" . rand(100, 999) . "." . $ekstensi;
                if (move_uploaded_file($tmpName, "../assets/uploads/" . $namaBaru)) {
                    $nama_foto = $namaBaru;
                    if (!empty($fotoLama) && file_exists("../assets/uploads/" . basename($fotoLama))) {
                        unlink("../assets/uploads/" . basename($fotoLama));
                    }
                } else {
                    $error = "Gagal menyimpan foto baru.";
                }
            }
        }
    }

    if ($error === '') {
        $upd = mysqli_prepare(
            $conn,
            "UPDATE pengaduan
             SET kategori_id = ?, judul = ?, isi_laporan = ?, lokasi = ?, bukti_foto = ?, status = ?, tanggapan = ?
             WHERE id = ?"
        );
        mysqli_stmt_bind_param($upd, "issssssi", $kategori_id, $judul, $isi_laporan, $lokasi, $nama_foto, $status, $tanggapan, $id);

        if (mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            header("Location: dashboard.php?pesan=edit_sukses");
            exit;
        } else {
            $error = "Gagal memperbarui data pengaduan.";
            mysqli_stmt_close($upd);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengaduan - Sistem Pengaduan Mahasiswa</title>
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
                <a href="../auth/logout.php" class="btn btn-outline">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="card form-box">
            <h1><?= $isAdmin ? 'Tanggapi &amp; Edit Pengaduan' : 'Edit Pengaduan' ?></h1>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="kategori_id">Kategori Pengaduan</label>
                    <select id="kategori_id" name="kategori_id" required>
                        <?php foreach ($daftarKategori as $kat): ?>
                            <option value="<?= $kat['id'] ?>" <?= (int)$data['kategori_id'] === (int)$kat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="judul">Judul Laporan</label>
                    <input type="text" id="judul" name="judul" required
                           value="<?= htmlspecialchars($data['judul'], ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi Kejadian</label>
                    <input type="text" id="lokasi" name="lokasi" required
                           value="<?= htmlspecialchars($data['lokasi'], ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="isi_laporan">Isi Laporan</label>
                    <textarea id="isi_laporan" name="isi_laporan" rows="4" required><?= htmlspecialchars($data['isi_laporan'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="bukti_foto">Ganti Bukti Foto (Opsional)</label>
                    <?php if (!empty($data['bukti_foto']) && file_exists("../assets/uploads/" . basename($data['bukti_foto']))): ?>
                        <div class="current-img">
                            <img src="../assets/uploads/<?= htmlspecialchars(basename($data['bukti_foto']), ENT_QUOTES, 'UTF-8') ?>" alt="Bukti saat ini" class="thumb-lg">
                        </div>
                    <?php endif; ?>
                    <input type="file" id="bukti_foto" name="bukti_foto" accept=".jpg,.jpeg,.png">
                    <small class="hint">Kosongkan jika tidak ingin mengganti foto. Format: JPG/PNG maks. 2 MB.</small>
                </div>

                <?php if ($isAdmin): ?>
                    <hr>
                    <div class="form-group">
                        <label for="status">Status Proses (Admin)</label>
                        <select id="status" name="status">
                            <option value="Pending" <?= $data['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="Diproses" <?= $data['status'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="Selesai" <?= $data['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="tanggapan">Tanggapan Admin</label>
                        <textarea id="tanggapan" name="tanggapan" rows="4"
                                  placeholder="Tulis tanggapan atau tindak lanjut untuk pelapor..."><?= htmlspecialchars($data['tanggapan'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                <?php endif; ?>

                <div class="form-buttons">
                    <a href="dashboard.php" class="btn btn-outline">Kembali</a>
                    <button type="submit" class="btn">Simpan Perubahan</button>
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
