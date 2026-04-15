<?php
// Halaman tambah tugas: hanya bisa diakses oleh Kepala Sekolah
// Fungsi: menampilkan form tugas baru, menyimpan data tugas, dan upload lampiran jika ada

session_start();
include 'config/database.php';

// Redirect jika bukan user kepsek atau belum login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'kepsek') {
    header("Location: index.php");
    exit();
}

// Ambil daftar guru untuk ditugaskan tugas baru
$guru = mysqli_query($koneksi, "SELECT * FROM users WHERE role='guru'");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $tanggal_diberikan = $_POST['tanggal_diberikan'];
    $deadline = $_POST['deadline'];
    $assigned_to = $_POST['assigned_to'];
    $created_by = $_SESSION['user_id'];
    
    // Simpan tugas
    $query = "INSERT INTO tugas (judul, deskripsi, tanggal_diberikan, deadline, assigned_to, created_by) 
              VALUES ('$judul', '$deskripsi', '$tanggal_diberikan', '$deadline', '$assigned_to', '$created_by')";
    
    if (mysqli_query($koneksi, $query)) {
        header("Location: dashboard_kepsek.php");
        exit();
    } else {
        $error = "Gagal menyimpan: " . mysqli_error($koneksi);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Beri Tugas Baru</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f4f8;
            margin: 0;
            padding: 40px 20px;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 10px 24px rgba(0,0,0,0.08);
        }
        h2 {
            margin-top: 0;
            color: #2c3e50;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
        }
        input, textarea, select {
            width: 100%;
            padding: 10px;
            margin-bottom: 14px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }
        button {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 6px;
            background: #3498db;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background: #2980b9;
        }
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .container p {
            margin: 18px 0 0;
            font-size: 14px;
        }
        .container a {
            color: #3498db;
            text-decoration: none;
        }
        .container a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2> Beri Tugas Baru</h2>
        
        <?php if(isset($error)): ?>
            <!-- Tampilkan pesan error jika terjadi masalah saat menyimpan tugas -->
            <p style="color:red;"><?php echo $error; ?></p>
        <?php endif; ?>
        
        <!-- Form untuk memasukkan detail tugas baru -->
        <form method="POST">
            <label>Judul Tugas:</label><br>
            <input type="text" name="judul" required size="50"><br>
            
            <label>Deskripsi:</label><br>
            <textarea name="deskripsi" rows="4" cols="50"></textarea><br>
            
            <label>Tanggal Diberikan:</label><br>
            <input type="date" name="tanggal_diberikan" value="<?php echo date('Y-m-d'); ?>" readonly required><br>
            
            <label>Deadline (Batas Waktu):</label><br>
            <input type="date" name="deadline" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required><br>
            
            <label>Assign ke Guru:</label><br>
            <select name="assigned_to" required>
                <option value="">-- Pilih Guru --</option>
                <?php while($g = mysqli_fetch_assoc($guru)): ?>
                    <option value="<?php echo $g['id']; ?>"><?php echo $g['nama']; ?></option>
                <?php endwhile; ?>
            </select><br><br>
            
            <button type="submit">Berikan Tugas</button>
            <a href="dashboard_kepsek.php">Batal</a>
        </form>
        
        <?php if(mysqli_num_rows($guru) == 0): ?>
            <p style="color:orange;">⚠️ Belum ada guru. Silakan daftar guru dulu di halaman registrasi.</p>
        <?php endif; ?>
    </div>
</body>
</html>