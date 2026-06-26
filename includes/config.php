<?php
// =============================================
// KONFIGURASI DATABASE
// Sesuaikan dengan pengaturan phpMyAdmin Anda
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // ganti dengan username MySQL Anda
define('DB_PASS', '');             // ganti dengan password MySQL Anda
define('DB_NAME', 'website_db');

// Koneksi ke database
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('<div style="padding:20px;background:#fee;color:#c00;border:1px solid #c00;margin:20px;font-family:sans-serif;">
            <strong>Koneksi Database Gagal:</strong> ' . $conn->connect_error . '
            <br><small>Pastikan MySQL aktif dan konfigurasi di includes/config.php sudah benar.</small>
        </div>');
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Base URL
define('BASE_URL', '');
define('UPLOAD_IMAGE_DIR', 'uploads/images/');
define('UPLOAD_FILE_DIR', 'uploads/files/');

// Ekstensi yang diizinkan
define('ALLOWED_IMAGES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_FILES', ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pdf', 'rar', 'zip']);

// Batas ukuran file (5MB)
define('MAX_FILE_SIZE', 5 * 1024 * 1024);

session_start();
?>
