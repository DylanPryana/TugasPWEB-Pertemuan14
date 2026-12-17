<?php
include("config.php");

// catat dulu sebelum session-nya dihapus
if (isset($_SESSION['user_id'])) {
    catat_log("Logout");
}

// hapus semua data session lalu balik ke halaman login
session_unset();
session_destroy();

header("Location: login.php");
exit;
?>
