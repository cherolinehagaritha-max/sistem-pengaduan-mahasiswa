<?php
session_start();
require_once "../config/koneksi.php";

if (isset($_SESSION['user_id'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $nim        = trim($_POST['nim'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $nim === '' || $username === '' || $password === '') {
        $error = "Semua kolom wajib diisi.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        // Cek apakah username sudah dipakai
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = "Username sudah digunakan, silakan pilih yang lain.";
            mysqli_stmt_close($cek);
        } else {
            mysqli_stmt_close($cek);

            // Enkripsi password dengan password_hash()
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = "mahasiswa";

            $stmt = mysqli_prepare($conn, "INSERT INTO users (nama, nim, username, password, role) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssss", $nama, $nim, $username, $hash, $role);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: login.php?pesan=daftar_sukses");
                exit;
            } else {
                $error = "Gagal mendaftar, silakan coba lagi.";
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - Sistem Pengaduan Mahasiswa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container navbar">
            <a href="../index.php" class="logo">Pengaduan Mahasiswa</a>
            <nav>
                <a href="../index.php">Beranda</a>
                <a href="login.php">Login</a>
                <a href="register.php" class="btn active">Daftar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="auth-box card">
            <h1>Daftar Akun Mahasiswa</h1>
            <p class="subtitle">Isi data di bawah untuk membuat akun pelapor.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" required
                           value="<?= htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="nim">NIM</label>
                    <input type="text" id="nim" name="nim" required
                           value="<?= htmlspecialchars($_POST['nim'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required
                           value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="konfirmasi">Konfirmasi Password</label>
                    <input type="password" id="konfirmasi" name="konfirmasi" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-full">Daftar</button>
            </form>

            <p class="auth-link">Sudah punya akun? <a href="login.php">Login di sini</a></p>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?= date('Y') ?> Sistem Pengaduan Mahasiswa — Hagaritha Cheroline Baliu (2311102441221)</p>
        </div>
    </footer>
</body>
</html>
