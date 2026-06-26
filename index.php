<?php
/**
 * INDEX.PHP - Router utama website
 * Website PHP & MySQL - Tanpa JavaScript
 */
require_once 'includes/config.php';

$page = isset($_GET['page']) ? trim($_GET['page']) : 'dashboard';
$allowed = ['dashboard', 'profil', 'galeri', 'komentar', 'konten'];
if (!in_array($page, $allowed)) $page = 'dashboard';

// Handle download file (dari halaman konten)
if ($page === 'konten' && isset($_GET['download']) && is_numeric($_GET['download'])) {
    $conn = getConnection();
    $id   = (int)$_GET['download'];
    $row  = $conn->query("SELECT * FROM file_upload WHERE id=$id")->fetch_assoc();
    if ($row) {
        $path = UPLOAD_FILE_DIR . $row['nama_file_simpan'];
        if (file_exists($path)) {
            $conn->query("UPDATE file_upload SET jumlah_download = jumlah_download + 1 WHERE id=$id");
            $conn->close();
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($row['nama_file_asli']) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($path));
            ob_clean(); flush();
            readfile($path);
            exit;
        }
    }
    $conn->close();
    header("Location: ?page=konten&msg=file_not_found");
    exit;
}

$page_files = [
    'dashboard' => 'pages/dashboard.php',
    'profil'    => 'pages/profil.php',
    'galeri'    => 'pages/galeri.php',
    'komentar'  => 'pages/komentar.php',
    'konten'    => 'pages/konten.php',
];

$file = $page_files[$page] ?? 'pages/dashboard.php';
if (file_exists($file)) {
    include $file;
} else {
    include 'includes/header.php';
    echo '<div class="card empty"><div class="empty-icon">⚠</div><h3>Halaman tidak ditemukan</h3></div>';
    include 'includes/footer.php';
}
