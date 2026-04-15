<?php
// File ini adalah dashboard untuk Guru
// Fungsi: Menampilkan daftar tugas yang ditugaskan kepada guru yang sedang login
// Alur: Cek session login, ambil tugas berdasarkan assigned_to user_id, tampilkan dalam card dengan opsi update status

session_start();
include 'config/database.php';

// Cek apakah user sudah login, jika belum redirect ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Cek apakah role user adalah guru, jika tidak redirect ke halaman login
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: index.php");
    exit();
}

// Ambil ID user dari session untuk query tugas yang ditugaskan kepada guru ini
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM tugas WHERE assigned_to = $user_id ORDER BY deadline ASC";
$result = mysqli_query($koneksi, $query);

// Fungsi untuk mengambil lampiran file dari database berdasarkan ID tugas
function getFiles($koneksi, $tugas_id) {
    $q = mysqli_query($koneksi, "SELECT * FROM file_attachments WHERE tugas_id=$tugas_id");
    $files = [];
    while ($f = mysqli_fetch_assoc($q)) {
        $files[] = $f;
    }
    return $files;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Guru</title>
    <!-- Bagian CSS untuk styling halaman dashboard guru -->
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .header { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .menu { margin: 15px 0; }
        .menu a { background: #e74c3c; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; }
        .task-card { border: 1px solid #ddd; padding: 15px; margin: 15px 0; border-radius: 10px; background: white; }
        .belum { border-left: 5px solid #e67e22; }
        .proses { border-left: 5px solid #3498db; }
        .selesai { border-left: 5px solid #27ae60; background: #f0fff0; }
        .badge-file { background: #e9ecef; padding: 3px 8px; font-size: 12px; border-radius: 12px; display: inline-block; margin: 2px; text-decoration: none; color: #333; }
        .badge-file:hover { background: #3498db; color: white; }
        select, button { padding: 8px; margin-top: 10px; border-radius: 5px; border: 1px solid #ddd; }
        button { background: #2c3e50; color: white; cursor: pointer; }
        .status-label { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-belum { background: #e67e22; color: white; }
        .status-proses { background: #3498db; color: white; }
        .status-selesai { background: #27ae60; color: white; }
    </style>
</head>
<body>
    <!-- Header halaman dengan salam untuk guru -->
    <div class="header">
        <h1> Dashboard Guru</h1>
        <p>Halo, <strong><?php echo $_SESSION['nama']; ?></strong></p>
    </div>
    
    <!-- Menu navigasi -->
    <div class="menu">
        <a href="logout.php"> Logout</a>
    </div>
    
    <!-- Judul section daftar tugas -->
    <h3> Daftar Tugas yang Diberikan</h3>
    
    <!-- Loop untuk menampilkan setiap tugas dalam card -->
    <?php while($t = mysqli_fetch_assoc($result)): 
        // Tentukan class dan text status berdasarkan status tugas
        $status_class = '';
        $status_text = '';
        if($t['status'] == 'Belum') {
            $status_class = 'belum';
            $status_text = 'status-belum';
        } elseif($t['status'] == 'Proses') {
            $status_class = 'proses';
            $status_text = 'status-proses';
        } else {
            $status_class = 'selesai';
            $status_text = 'status-selesai';
        }
    ?>
        <!-- Card untuk setiap tugas -->
        <div class="task-card <?php echo $status_class; ?>">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3><?php echo htmlspecialchars($t['judul']); ?></h3>
                <span class="status-label <?php echo $status_text; ?>"><?php echo $t['status']; ?></span>
            </div>
            <p><strong>Deskripsi:</strong> <?php echo nl2br(htmlspecialchars($t['deskripsi'])); ?></p>
            <p><strong>Tanggal Diberikan:</strong> <?php echo $t['tanggal_diberikan']; ?></p>
            <p><strong>Deadline:</strong> <?php echo $t['deadline']; ?></p>
            
            <!-- Section lampiran file -->
            <?php $files = getFiles($koneksi, $t['id']); ?>
            <?php if(count($files) > 0): ?>
                <p><strong> Lampiran File:</strong><br>
                <?php foreach($files as $f): ?>
                    <a href="preview_file.php?id=<?php echo $f['id']; ?>" target="_blank" class="badge-file">📄 <?php echo htmlspecialchars($f['file_original_name']); ?></a>
                <?php endforeach; ?>
                </p>
            <?php endif; ?>
            
            <!-- Form untuk update status tugas -->
            <?php if ($t['status'] != 'Selesai'): ?>
            <form method="POST" action="ubah_status.php" enctype="multipart/form-data" style="margin-top: 10px;">
                <input type="hidden" name="tugas_id" value="<?php echo $t['id']; ?>">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <label style="font-weight: bold;">Status:</label>
                    <select name="status" style="padding: 4px;">
                        <option value="Belum" <?php echo $t['status']=='Belum' ? 'selected' : ''; ?>>Belum</option>
                        <option value="Proses" <?php echo $t['status']=='Proses' ? 'selected' : ''; ?>>Proses</option>
                        <option value="Selesai" <?php echo $t['status']=='Selesai' ? 'selected' : ''; ?>>Selesai</option>
                    </select>
                    <button type="submit" style="padding: 6px 10px; font-size: 12px;">Update</button>
                    <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx" style="font-size: 12px;">
                    <button type="submit" style="padding: 6px 10px; font-size: 12px;">Upload</button>
                </div>
            </form>
            <?php else: ?>
            <p style="margin-top: 10px; font-weight: bold; color: green;">Tugas Selesai - Tidak dapat diubah lagi.</p>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
    
    <!-- Pesan jika tidak ada tugas yang ditugaskan -->
    <?php if(mysqli_num_rows($result) == 0): ?>
        <div style="background: white; padding: 20px; text-align: center; border-radius: 10px;">
            <p> Belum ada tugas yang diberikan kepada Anda.</p>
        </div>
    <?php endif; ?>
</body>
</html>