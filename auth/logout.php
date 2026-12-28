<?php
session_start();

// Hapus seluruh data session
$_SESSION = [];
session_destroy();

header("Location: login.php?pesan=logout");
exit;
?>
