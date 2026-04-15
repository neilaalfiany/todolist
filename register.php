<?php
// File ini adalah halaman pendaftaran untuk Guru
// Fungsi: memproses form register, validasi input, cek apakah nama sudah ada, lalu simpan user baru dengan role guru

session_start();
include 'config/database.php';

// Jika user sudah login, pastikan role-nya kepsek, jika tidak redirect ke dashboard masing-masing
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] != 'kepsek') {
        if ($_SESSION['role'] == 'guru') {
            header("Location: dashboard_guru.php");
        } else {
            header("Location: index.php");
        }
        exit();
    }
}

$error = '';
$success = '';

// Tangani data form ketika dikirim dengan POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi input sederhana
    if (empty($nama) || empty($password)) {
        $error = "Nama dan password harus diisi!";
    } elseif ($password != $confirm_password) {
        $error = "Password tidak cocok!";
    } elseif (strlen($password) < 4) {
        $error = "Password minimal 4 karakter!";
    } else {
        // Cek apakah nama sudah digunakan
        $check = mysqli_query($koneksi, "SELECT id FROM users WHERE nama='$nama'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Nama sudah terdaftar!";
        } else {
            // Simpan user baru dengan role guru
            $hashed_password = md5($password);
            $query = "INSERT INTO users (nama, password, role) VALUES ('$nama', '$hashed_password', 'guru')";
            
            if (mysqli_query($koneksi, $query)) {
                $success = "Pendaftaran berhasil! Silakan login.";
            } else {
                $error = "Gagal mendaftar: " . mysqli_error($koneksi);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Daftar Akun Guru</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f4f8;
            margin: 0;
            padding: 40px 20px;
            color: #333;
        }
        .container {
            max-width: 420px;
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
        input {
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
        .error {
            color: #e74c3c;
            margin-bottom: 14px;
        }
        .success {
            color: #27ae60;
            margin-bottom: 14px;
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
        <h2> Daftar Akun Guru</h2>
        
        <!-- Tampilkan pesan error jika validasi gagal -->
        <?php if($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>
        
        <!-- Tampilkan pesan sukses jika pendaftaran berhasil -->
        <?php if($success): ?>
            <p class="success"><?php echo $success; ?></p>
            <p><a href="index.php">Klik di sini untuk login</a></p>
        <?php else: ?>
            <!-- Form pendaftaran user baru -->
            <form method="POST">
                <label>Nama Lengkap:</label><br>
                <input type="text" name="nama" required><br><br>
                
                <label>Password:</label><br>
                <input type="password" name="password" required><br><br>
                
                <label>Konfirmasi Password:</label><br>
                <input type="password" name="confirm_password" required><br><br>
                
                <button type="submit">Daftar</button>
                <a href="index.php">Sudah punya akun? Login</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>