<?php
// File ini adalah halaman edit tugas untuk Kepala Sekolah
// Fungsi: Mengizinkan kepsek untuk mengedit detail tugas (judul, deskripsi, tanggal, deadline)
// Alur: Cek session dan role kepsek, ambil data tugas berdasarkan ID dari GET, jika POST update data ke database, lalu redirect ke dashboard

session_start();
include 'config/database.php';

// Cek apakah user login dan role-nya kepsek, jika tidak redirect ke login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'kepsek') {
    header("Location: index.php");
    exit();
}

// Ambil ID tugas dari parameter GET
$id = $_GET['id'];
$query = "SELECT * FROM tugas WHERE id=$id";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

// Jika form disubmit (POST), update data tugas di database
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $tanggal_diberikan = $_POST['tanggal_diberikan'];
    $deadline = $_POST['deadline'];
    
    $update = "UPDATE tugas SET judul='$judul', deskripsi='$deskripsi', tanggal_diberikan='$tanggal_diberikan', deadline='$deadline' WHERE id=$id";
    mysqli_query($koneksi, $update);
    header("Location: dashboard_kepsek.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Tugas</title>
    <!-- CSS sederhana untuk styling form edit -->
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        input, textarea { margin: 5px 0 15px 0; padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 100%; box-sizing: border-box; }
        .container { max-width: 500px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        button { background: #4CAF50; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #45a049; }
        a { color: #007BFF; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <!-- Container untuk form edit tugas -->
    <div class="container">
        <h2> Edit Tugas</h2>
        <!-- Form untuk mengedit detail tugas -->
        <form method="POST">
            <label>Judul Tugas:</label><br>
            <input type="text" name="judul" value="<?php echo $data['judul']; ?>" required size="50"><br>
            
            <label>Deskripsi:</label><br>
            <textarea name="deskripsi" rows="4" cols="50"><?php echo $data['deskripsi']; ?></textarea><br>
            
            <label>Tanggal Diberikan:</label><br>
            <input type="date" name="tanggal_diberikan" value="<?php echo date('Y-m-d'); ?>" readonly required><br>
            
            <label>Deadline (Batas Waktu):</label><br>
            <input type="date" name="deadline" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required><br>
            
            <button type="submit">Update</button>
            <a href="dashboard_kepsek.php">Batal</a>
        </form>
    </div>
</body>
</html>