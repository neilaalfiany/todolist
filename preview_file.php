<?php
// File preview_file.php menampilkan preview dan opsi download untuk lampiran tugas
// Fungsi: cek login, ambil file berdasarkan ID, bangun path preview, lalu render tampilan sesuai tipe file

session_start();
include 'config/database.php';

// Pastikan user sudah login, jika belum kembalikan ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Ambil ID file dari parameter GET dan cari di tabel file_attachments
$file_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$query = "SELECT * FROM file_attachments WHERE id = $file_id";
$result = mysqli_query($koneksi, $query);
$file = mysqli_fetch_assoc($result);

if (!$file) {
    die("File tidak ditemukan.");
}

// Bangun URL file lengkap untuk preview dan download
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $host . '/tugas_sekolah1/';
$file_url = $base_url . ltrim(str_replace('\\', '/', $file['file_path']), '/');
$file_path = str_replace('\\', '/', $file['file_path']);

// Jika file tidak ditemukan di path yang disimpan, coba cari berdasarkan nama asli di folder uploads
$full_path = $_SERVER['DOCUMENT_ROOT'] . '/tugas_sekolah1/' . $file_path;
if (!file_exists($full_path)) {
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/tugas_sekolah1/uploads/';
    $search_pattern = $upload_dir . '*' . basename($file['file_original_name']);
    $matches = glob($search_pattern);
    
    if (!empty($matches) && file_exists($matches[0])) {
        $file_path = 'uploads/' . basename($matches[0]);
        $full_path = $matches[0];
    }
}

// Jika path menggunakan format Windows drive letter, ubah ke path relatif
if (preg_match('/^[A-Za-z]:\//', $file_path)) {
    $document_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $file_path = str_replace($document_root, '', $file_path);
    $file_path = ltrim($file_path, '/');
}

// Bangun src gambar untuk preview image
if (strpos($file_path, 'http://') === 0 || strpos($file_path, 'https://') === 0) {
    $image_src = $file_path;
} elseif (isset($file_path[0]) && $file_path[0] === '/') {
    $image_src = $protocol . $host . $file_path;
} else {
    $image_src = $base_url . ltrim($file_path, '/');
}

$file_ext = strtolower($file['file_type']);

// Fungsi tambahan untuk mengubah isi DOCX menjadi HTML sederhana
function docx_to_html($full_path) {
    if (!file_exists($full_path) || !class_exists('ZipArchive')) {
        return '';
    }

    $zip = new ZipArchive;
    if ($zip->open($full_path) !== true) {
        return '';
    }

    $index = $zip->locateName('word/document.xml');
    if ($index === false) {
        $zip->close();
        return '';
    }

    $document_xml = $zip->getFromIndex($index);
    $zip->close();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    if (!$dom->loadXML($document_xml)) {
        libxml_clear_errors();
        return '';
    }

    $paragraphs = $dom->getElementsByTagName('p');
    $html = '';

    foreach ($paragraphs as $paragraph) {
        $texts = $paragraph->getElementsByTagName('t');
        foreach ($texts as $text) {
            $html .= htmlspecialchars($text->nodeValue);
        }
        $html .= '<br>';
    }

    return $html;
}

$docx_preview_html = '';
if ($file_ext === 'docx') {
    $docx_preview_html = docx_to_html($full_path);
}

// Tentukan halaman tujuan tombol kembali berdasarkan role user
$back_url = 'index.php';
if (isset($_SESSION['role'])) {
    $back_url = $_SESSION['role'] === 'kepsek' ? 'dashboard_kepsek.php' : 'dashboard_guru.php';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Preview File</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .preview-container { width: 100%; height: 80vh; border: 1px solid #ccc; margin-top: 20px; }
        iframe { width: 100%; height: 100%; border: none; }
        img { max-width: 100%; max-height: 80vh; display: block; margin: 0 auto; }
        .info { background: #f5f5f5; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .download-btn { display: inline-block; background: #2c3e50; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; margin-top: 10px; }
    </style>
</head>
<body>
    <h2> Preview File</h2>
    
    <div class="info">
        <strong>Nama File:</strong> <?php echo htmlspecialchars($file['file_original_name']); ?><br>
        <strong>Tipe:</strong> <?php echo strtoupper($file['file_type']); ?><br>
        <strong>Diunggah:</strong> <?php echo $file['uploaded_at']; ?>
    </div>
    
    <?php if ($file_ext === 'pdf'): ?>
        <!-- Preview PDF di iframe browser -->
        <div class="preview-container">
            <iframe src="<?php echo htmlspecialchars($file_url); ?>"></iframe>
        </div>
        <p><small>*Preview PDF menggunakan viewer browser bawaan.</small></p>

    <?php elseif ($file_ext === 'docx'): ?>
        <?php if ($docx_preview_html !== ''): ?>
            <!-- Preview sederhana untuk file DOCX dalam bentuk teks HTML -->
            <div class="preview-container" style="overflow:auto; padding:20px; background:#fff;">
                <div style="font-family: Arial, sans-serif; line-height:1.6; color:#333;">
                    <?php echo $docx_preview_html; ?>
                </div>
            </div>
            <p><small>*Preview teks dari file DOCX.</small></p>
        <?php else: ?>
            <!-- Jika tidak bisa preview DOCX, hanya tampilkan tombol download -->
        <?php endif; ?>

    <?php elseif (in_array($file_ext, ['doc', 'xls', 'xlsx', 'ppt', 'pptx'])): ?>
        <!-- File Office lain tidak dipreview, hanya tersedia download -->

    <?php elseif (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>

        <!-- Preview gambar langsung -->
        <img src="<?php echo htmlspecialchars($image_src); ?>" alt="Preview Gambar">

    <?php else: ?>
        <p>⚠️ File ini tidak bisa di-preview secara online.</p>
    <?php endif; ?>
    
    <p>
        <a href="<?php echo $file_url; ?>" class="download-btn" download>📥 Download File</a>
    </p>

    <p><a href="<?php echo htmlspecialchars($back_url); ?>">← Kembali</a></p>
</body>
</html>