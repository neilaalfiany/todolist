<?php
// Dashboard Kepala Sekolah (Kepsek)
// Tujuan: menampilkan ringkasan tugas yang telah diberikan kepada guru,
//        mengelompokkan tugas berdasarkan status, dan menyediakan akses cepat untuk edit/hapus.
// Alur:
// 1. Cek session login Kepala Sekolah
// 2. Muat koneksi database
// 3. Ambil data tugas beserta nama guru yang ditugaskan
// 4. Kelompokkan tugas berdasarkan status tugas
// 5. Tampilkan di halaman UI

session_start();
include 'config/database.php';

// Cek apakah user sudah login, jika belum redirect ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Cek apakah role user adalah kepsek, jika tidak redirect ke halaman login
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'kepsek') {
    header("Location: index.php");
    exit();
}

// Ambil semua tugas bersama data guru yang ditugaskan, diurutkan berdasarkan deadline
$query = "SELECT tugas.*, guru.nama as nama_guru 
          FROM tugas 
          LEFT JOIN users as guru ON tugas.assigned_to = guru.id
          ORDER BY tugas.deadline ASC";
$result = mysqli_query($koneksi, $query);

// Siapkan array untuk menyimpan tugas per kategori status
$tugas_belum = [];
$tugas_proses = [];
$tugas_selesai = [];

// Pisahkan tugas menjadi kategori berdasarkan field status
while ($row = mysqli_fetch_assoc($result)) {
    if ($row['status'] == 'Belum') {
        $tugas_belum[] = $row;
    } elseif ($row['status'] == 'Proses') {
        $tugas_proses[] = $row;
    } else {
        $tugas_selesai[] = $row;
    }
}

// Helper function: ambil semua file lampiran untuk tugas tertentu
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
    <title>Dashboard Kepala Sekolah</title>
    <!-- Bagian CSS untuk styling halaman dashboard -->
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .header { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .menu { margin: 15px 0; }
        .menu a { margin-right: 15px; background: #3498db; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; }
        .menu a:hover { background: #2980b9; }
        
        /* Statistik Box */
        .stats { display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: nowrap; justify-content: flex-start; align-items: stretch; }
        .stat-box { flex: 1 1 320px; min-width: 280px; background: #fff; padding: 22px 24px; border-radius: 18px; box-shadow: 0 18px 40px rgba(0,0,0,0.08); border-left: 6px solid transparent; color: #333; text-align: left; position: relative; }
        .stat-box::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 6px; border-top-left-radius: 18px; border-top-right-radius: 18px; background: rgba(0,0,0,0.05); }
        .stat-belum { border-left-color: #DB1A1A; }
        .stat-proses { border-left-color: #3498db; }
        .stat-selesai { border-left-color: #27ae60; }
        .stat-box h1 { margin: 0; font-size: 42px; font-weight: 700; color: #1f2937; }
        .stat-box p { margin: 12px 0 0; font-size: 14px; color: #555; text-transform: uppercase; letter-spacing: 0.06em; }
        .stat-box .stat-desc { margin: 6px 0 0; color: #777; font-size: 13px; }
        
        /* Section Tugas */
        .kanban-board { display: flex; gap: 18px; align-items: flex-start; margin-bottom: 30px; flex-wrap: wrap; }
        .kanban-column { flex: 1 1 320px; min-width: 280px; background: #ffffff; border-radius: 24px; box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08); padding: 20px; }
        .kanban-header { font-size: 18px; font-weight: 700; margin-bottom: 18px; color: #111827; display: flex; justify-content: space-between; align-items: center; }
        .kanban-header span { font-size: 13px; color: #6b7280; }
        .task-card { background: #f8fafc; border-radius: 18px; padding: 20px; margin-bottom: 18px; border-left: 6px solid transparent; box-shadow: 0 12px 24px rgba(15,23,42,0.06); }
        .task-card:last-child { margin-bottom: 0; }
        .task-card .card-title { font-size: 16px; font-weight: 700; color: #111827; margin-bottom: 10px; }
        .task-card .card-desc { color: #4b5563; font-size: 14px; margin-bottom: 14px; line-height: 1.6; }
        .task-card .card-meta { display: grid; gap: 8px; margin-bottom: 16px; font-size: 13px; color: #6b7280; }
        .task-card .card-meta div { display: flex; align-items: center; gap: 8px; }
        .task-card .card-actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn-task { padding: 10px 14px; border-radius: 10px; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; transition: background 0.2s ease, color 0.2s ease; }
        .btn-view { background: #1f2937; color: #fff; }
        .btn-edit { background: #f5a524; color: #fff; }
        .btn-delete { background: #ef4444; color: #fff; }
        .btn-task:hover { opacity: 0.95; }
        .column-belum .task-card { border-left-color: #DB1A1A; }
        .column-proses .task-card { border-left-color: #3498db; }
        .column-selesai .task-card { border-left-color: #27ae60; }
        .badge-file { background: #e9ecef; padding: 4px 10px; font-size: 12px; border-radius: 999px; display: inline-block; margin: 2px 0; text-decoration: none; color: #111827; }
        .badge-file:hover { background: #3498db; color: white; }
        .aksi-link { margin-right: 10px; text-decoration: none; color: #3498db; }
        .aksi-link:hover { text-decoration: underline; }
        .hapus-link { color: #DB1A1A; }
    </style>
</head>
<body>
    <!-- Header halaman dengan salam untuk Kepala Sekolah -->
    <div class="header">
        <h1> Dashboard Kepala Sekolah</h1>
        <p>Halo, <strong><?php echo $_SESSION['nama']; ?></strong></p>
    </div>
    
    <!-- Menu navigasi untuk tambah tugas baru dan logout -->
    <div class="menu">
        <a href="tambah_tugas.php">+ Beri Tugas Baru</a>
        <a href="logout.php"> Logout</a>
    </div>
    
    <!-- Statistik ringkasan tugas: belum, proses, selesai -->
    <div class="stats">
        <div class="stat-box stat-belum">
            <h1><?php echo count($tugas_belum); ?></h1>
            <p> Belum Dikerjakan</p>
        </div>
        <div class="stat-box stat-proses">
            <h1><?php echo count($tugas_proses); ?></h1>
            <p> Sedang Proses</p>
        </div>
        <div class="stat-box stat-selesai">
            <h1><?php echo count($tugas_selesai); ?></h1>
            <p> Selesai</p>
        </div>
    </div>
    
    <!-- Section untuk menampilkan tugas sebagai kolom kartu -->
    <div class="kanban-board">
        <div class="kanban-column column-belum">
            <div class="kanban-header">Tugas Belum Dikerjakan <span>(<?php echo count($tugas_belum); ?>)</span></div>
            <?php if(count($tugas_belum) > 0): ?>
                <?php foreach($tugas_belum as $t): ?>
                    <?php $files = getFiles($koneksi, $t['id']); ?>
                    <div class="task-card">
                        <div class="card-title"><?php echo htmlspecialchars($t['judul']); ?></div>
                        <div class="card-desc"><?php echo substr(htmlspecialchars($t['deskripsi']), 0, 80); ?>...</div>
                        <div class="card-meta">
                            <div> Guru: <?php echo htmlspecialchars($t['nama_guru']); ?></div>
                            <div> Diberikan: <?php echo $t['tanggal_diberikan']; ?></div>
                            <div> Deadline: <?php echo $t['deadline']; ?></div>
                        </div>
                        <div class="card-meta">
                            <?php if(count($files) > 0): ?>
                                <?php foreach($files as $f): ?>
                                    <a href="preview_file.php?id=<?php echo $f['id']; ?>" target="_blank" class="badge-file">📎 <?php echo htmlspecialchars($f['file_original_name']); ?></a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color:gray;">Tidak ada lampiran</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-actions">
                            <?php if(count($files) > 0): ?>
                                <a href="preview_file.php?id=<?php echo $files[0]['id']; ?>" target="_blank" class="btn-task btn-view">Lihat File</a>
                            <?php endif; ?>
                            <a href="edit_tugas.php?id=<?php echo $t['id']; ?>" class="btn-task btn-edit">Edit</a>
                            <a href="hapus_tugas.php?id=<?php echo $t['id']; ?>" class="btn-task btn-delete" onclick="return confirm('Yakin hapus tugas ini?')">Hapus</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="task-card">Tidak ada tugas yang belum dikerjakan.</div>
            <?php endif; ?>
        </div>

        <div class="kanban-column column-proses">
            <div class="kanban-header">Tugas Sedang Diproses <span>(<?php echo count($tugas_proses); ?>)</span></div>
            <?php if(count($tugas_proses) > 0): ?>
                <?php foreach($tugas_proses as $t): ?>
                    <?php $files = getFiles($koneksi, $t['id']); ?>
                    <div class="task-card">
                        <div class="card-title"><?php echo htmlspecialchars($t['judul']); ?></div>
                        <div class="card-desc"><?php echo substr(htmlspecialchars($t['deskripsi']), 0, 80); ?>...</div>
                        <div class="card-meta">
                            <div> Guru: <?php echo htmlspecialchars($t['nama_guru']); ?></div>
                            <div> Diberikan: <?php echo $t['tanggal_diberikan']; ?></div>
                            <div> Deadline: <?php echo $t['deadline']; ?></div>
                        </div>
                        <div class="card-meta">
                            <?php if(count($files) > 0): ?>
                                <?php foreach($files as $f): ?>
                                    <a href="preview_file.php?id=<?php echo $f['id']; ?>" target="_blank" class="badge-file">📎 <?php echo htmlspecialchars($f['file_original_name']); ?></a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color:gray;">Tidak ada lampiran</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-actions">
                            <?php if(count($files) > 0): ?>
                                <a href="preview_file.php?id=<?php echo $files[0]['id']; ?>" target="_blank" class="btn-task btn-view">Lihat File</a>
                            <?php endif; ?>
                            <a href="edit_tugas.php?id=<?php echo $t['id']; ?>" class="btn-task btn-edit">Edit</a>
                            <a href="hapus_tugas.php?id=<?php echo $t['id']; ?>" class="btn-task btn-delete" onclick="return confirm('Yakin hapus tugas ini?')">Hapus</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="task-card">Tidak ada tugas yang sedang diproses.</div>
            <?php endif; ?>
        </div>

        <div class="kanban-column column-selesai">
            <div class="kanban-header">Tugas Selesai <span>(<?php echo count($tugas_selesai); ?>)</span></div>
            <?php if(count($tugas_selesai) > 0): ?>
                <?php foreach($tugas_selesai as $t): ?>
                    <?php $files = getFiles($koneksi, $t['id']); ?>
                    <div class="task-card">
                        <div class="card-title"><?php echo htmlspecialchars($t['judul']); ?></div>
                        <div class="card-desc"><?php echo substr(htmlspecialchars($t['deskripsi']), 0, 80); ?>...</div>
                        <div class="card-meta">
                            <div> Guru: <?php echo htmlspecialchars($t['nama_guru']); ?></div>
                            <div> Diberikan: <?php echo $t['tanggal_diberikan']; ?></div>
                            <div> Deadline: <?php echo $t['deadline']; ?></div>
                        </div>
                        <div class="card-meta">
                            <?php if(count($files) > 0): ?>
                                <?php foreach($files as $f): ?>
                                    <a href="preview_file.php?id=<?php echo $f['id']; ?>" target="_blank" class="badge-file"> <?php echo htmlspecialchars($f['file_original_name']); ?></a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color:gray;">Tidak ada lampiran</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-actions">
                            <?php if(count($files) > 0): ?>
                                <a href="preview_file.php?id=<?php echo $files[0]['id']; ?>" target="_blank" class="btn-task btn-view">Lihat File</a>
                            <?php endif; ?>
                            <a href="edit_tugas.php?id=<?php echo $t['id']; ?>" class="btn-task btn-edit">Edit</a>
                            <a href="hapus_tugas.php?id=<?php echo $t['id']; ?>" class="btn-task btn-delete" onclick="return confirm('Yakin hapus tugas ini?')">Hapus</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="task-card">Belum ada tugas yang selesai.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>