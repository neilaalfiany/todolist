<?php
// File logout untuk mengakhiri session pengguna
// Fungsi: memulai session, menghapus semua data session, lalu redirect kembali ke halaman login

session_start();
session_destroy();
header("Location: index.php");
exit();
?>