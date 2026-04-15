<?php
// File login utama untuk Sistem Tugas Sekolah
// Fungsi: menerima input nama dan password, memverifikasi user di database, lalu arahkan ke dashboard sesuai role

session_start();
include 'config/database.php';

// Jika sudah login, langsung diarahkan ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'kepsek') {
        header("Location: dashboard_kepsek.php");
        exit();
    } else {
        header("Location: dashboard_guru.php");
        exit();
    }
}

$error = '';

// Proses form login ketika method POST dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $password = md5($_POST['password']);
    
    // Cek data user di tabel users
    $query = "SELECT * FROM users WHERE nama='$nama' AND password='$password'";
    $result = mysqli_query($koneksi, $query);
    
    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];
        
        // Redirect berdasarkan role user
        if ($user['role'] == 'kepsek') {
            header("Location: dashboard_kepsek.php");
            exit();
        } else {
            header("Location: dashboard_guru.php");
            exit();
        }
    } else {
        $error = "Nama atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Sistem Tugas Sekolah</title>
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
        <h2> Login Sistem Tugas Sekolah</h2>
        
        <!-- Form login untuk memasukkan nama dan password -->
        <form method="POST">
            <label>Nama:</label><br>
            <input type="text" name="nama" required><br><br>
            
            <label>Password:</label><br>
            <input type="password" name="password" required><br><br>
            
            <button type="submit">Login</button>
        </form>
        
        <!-- Link menuju halaman pendaftaran jika belum punya akun -->
        <hr>
        <p>Belum punya akun? <a href="register.php">Daftar sebagai Guru</a></p>
    </div>
</body>
</html>