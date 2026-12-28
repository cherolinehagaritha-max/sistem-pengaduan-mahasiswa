<?php
session_start();
require_once "../config/koneksi.php";

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

$error = "";
$info  = "";

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'daftar_sukses') {
        $info = "Registrasi berhasil! Silakan login dengan akun Anda.";
    } elseif ($_GET['pesan'] === 'logout') {
        $info = "Anda telah berhasil logout.";
    } elseif ($_GET['pesan'] === 'belum_login') {
        $error = "Silakan login terlebih dahulu untuk mengakses halaman tersebut.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        // Prepared Statement untuk mencegah SQL Injection
        $stmt = mysqli_prepare($conn, "SELECT id, nama, nim, username, password, role FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['nim']      = $user['nim'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            header("Location: ../pages/dashboard.php");
            exit;
        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Pengaduan Mahasiswa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container navbar">
            <a href="../index.php" class="logo">Pengaduan Mahasiswa</a>
            <nav>
                <a href="../index.php">Beranda</a>
                <a href="login.php" class="active">Login</a>
                <a href="register.php" class="btn">Daftar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="auth-box card">
            <h1>Login</h1>
            <p class="subtitle">Masuk sebagai mahasiswa atau admin untuk mengelola pengaduan.</p>

            <?php if ($info !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required
                           value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-full">Masuk</button>
            </form>

            <p class="auth-link">Belum punya akun? <a href="register.php">Daftar di sini</a></p>

            <div class="demo-info">
                <strong>Akun Demo:</strong>
                <p>Admin: <code>admin</code> / <code>admin123</code></p>
                <p>Mahasiswa: <code>hagaritha</code> / <code>123456</code></p>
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
