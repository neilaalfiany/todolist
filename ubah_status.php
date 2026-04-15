<?php
// File ini menangani update status tugas untuk Guru atau Kepsek
// Fungsi: menerima POST data tugas_id dan status baru, update database, lalu redirect ke dashboard sesuai role

session_start();
include 'config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Ambil data dari form POST
$tugas_id = $_POST['tugas_id'];
$status = $_POST['status'];

// Pastikan user memiliki akses ke tugas ini (guru hanya tugas assigned, kepsek semua)
if ($_SESSION['role'] == 'guru') {
    $check_query = "SELECT assigned_to FROM tugas WHERE id=$tugas_id";
    $check_result = mysqli_query($koneksi, $check_query);
    if (mysqli_num_rows($check_result) == 1) {
        $tugas = mysqli_fetch_assoc($check_result);
        if ($tugas['assigned_to'] != $_SESSION['user_id']) {
            header("Location: dashboard_guru.php");
            exit();
        }
    } else {
        header("Location: dashboard_guru.php");
        exit();
    }
}

// Update status tugas di database
$query = "UPDATE tugas SET status='$status' WHERE id=$tugas_id";
mysqli_query($koneksi, $query);

// PROSES UPLOAD FILE (jika ada)
if (!empty($_FILES['attachments']['name'][0])) {
    $upload_dir = 'uploads/';
    
    // Buat folder uploads jika belum ada
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Jenis file yang diizinkan
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
    
    for ($i = 0; $i < count($_FILES['attachments']['name']); $i++) {
        if ($_FILES['attachments']['error'][$i] == 0) {
            $file_name = $_FILES['attachments']['name'][$i];
            $file_tmp = $_FILES['attachments']['tmp_name'][$i];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if (in_array($file_ext, $allowed_types)) {
                // Buat nama file unik
                $new_filename = time() . '_' . $i . '_' . rand(1000, 9999) . '.' . $file_ext;
                $file_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $file_query = "INSERT INTO file_attachments (tugas_id, file_name, file_original_name, file_path, file_type) 
                                   VALUES ('$tugas_id', '$new_filename', '$file_name', '$file_path', '$file_ext')";
                    mysqli_query($koneksi, $file_query);
                }
            }
        }
    }
}

// Redirect ke dashboard sesuai role user
if ($_SESSION['role'] == 'kepsek') {
    header("Location: dashboard_kepsek.php");
} else {
    header("Location: dashboard_guru.php");
}
exit();
?>