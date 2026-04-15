<?php
// File ini menghapus tugas dari database untuk Kepala Sekolah
// Fungsi: menerima ID tugas dari parameter GET, lalu menghapus data tugas tersebut
// Alur: cek session dan role kepsek, hapus record tugas, lalu redirect ke dashboard kepsek

session_start();
include 'config/database.php';

// Pastikan user sudah login dan memiliki role kepsek
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'kepsek') {
    header("Location: index.php");
    exit();
}

// Ambil ID tugas dari URL dan hapus tugas terkait
$id = $_GET['id'];
mysqli_query($koneksi, "DELETE FROM tugas WHERE id=$id");

// Kembali ke halaman dashboard kepala sekolah setelah penghapusan
header("Location: dashboard_kepsek.php");
exit();
?>