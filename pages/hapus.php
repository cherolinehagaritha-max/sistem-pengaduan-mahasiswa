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

if ($id > 0) {
    // Cek kepemilikan data & ambil nama file foto
    $stmt = mysqli_prepare($conn, "SELECT user_id, bukti_foto FROM pengaduan WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($data && ($isAdmin || (int)$data['user_id'] === $user_id)) {
        // Hapus file foto dari folder uploads jika ada
        if (!empty($data['bukti_foto'])) {
            $pathFoto = "../assets/uploads/" . basename($data['bukti_foto']);
            if (file_exists($pathFoto)) {
                unlink($pathFoto);
            }
        }

        // Hapus data dari database
        $del = mysqli_prepare($conn, "DELETE FROM pengaduan WHERE id = ?");
        mysqli_stmt_bind_param($del, "i", $id);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);

        header("Location: dashboard.php?pesan=hapus_sukses");
        exit;
    }
}

header("Location: dashboard.php");
exit;
?>
