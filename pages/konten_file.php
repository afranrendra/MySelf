<?php
require_once 'includes/config.php';
$conn = getConnection();

$pesan = '';
$tipe  = '';

// DOWNLOAD FILE
if (isset($_GET['download']) && is_numeric($_GET['download'])) {
    $id = (int)$_GET['download'];
    $row = $conn->query("SELECT * FROM file_upload WHERE id=$id")->fetch_assoc();
    if ($row) {
        $path = UPLOAD_FILE_DIR . $row['nama_file_simpan'];
        if (file_exists($path)) {
            // Update jumlah download
            $conn->query("UPDATE file_upload SET jumlah_download = jumlah_download + 1 WHERE id=$id");

            // Headers untuk download
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $row['nama_file_asli'] . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        }
    }
    $pesan = 'File tidak ditemukan.';
    $tipe  = 'error';
}

// HAPUS FILE
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $row = $conn->query("SELECT nama_file_simpan FROM file_upload WHERE id=$id")->fetch_assoc();
    if ($row) {
        $path = UPLOAD_FILE_DIR . $row['nama_file_simpan'];
        if (file_exists($path)) unlink($path);
        $conn->query("DELETE FROM file_upload WHERE id=$id");
        $pesan = 'File berhasil dihapus.';
        $tipe  = 'success';
    }
}

// UPLOAD FILE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    $judul = trim($conn->real_escape_string($_POST['judul']));
    $deskripsi = trim($conn->real_escape_string($_POST['deskripsi']));

    if (empty($judul)) {
        $pesan = 'Judul file wajib diisi.';
        $tipe  = 'error';
    } elseif (empty($_FILES['file_upload']['name'])) {
        $pesan = 'Pilih file untuk diunggah.';
        $tipe  = 'error';
    } else {
        $nama_asli = $_FILES['file_upload']['name'];
        $ext = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));

        if (!in_array($ext, ALLOWED_FILES)) {
            $pesan = 'Format tidak diizinkan. Format yang didukung: ' . implode(', ', array_map('strtoupper', ALLOWED_FILES));
            $tipe  = 'error';
        } elseif ($_FILES['file_upload']['size'] > MAX_FILE_SIZE) {
            $pesan = 'Ukuran file maksimal 5MB.';
            $tipe  = 'error';
        } elseif ($_FILES['file_upload']['error'] !== UPLOAD_ERR_OK) {
            $pesan = 'Terjadi kesalahan saat mengunggah file.';
            $tipe  = 'error';
        } else {
            $nama_simpan = 'file_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (move_uploaded_file($_FILES['file_upload']['tmp_name'], UPLOAD_FILE_DIR . $nama_simpan)) {
                $ukuran = $_FILES['file_upload']['size'];
                $nama_esc = $conn->real_escape_string($nama_asli);
                $sql = "INSERT INTO file_upload (judul, nama_file_asli, nama_file_simpan, tipe_file, ukuran, deskripsi)
                        VALUES ('$judul','$nama_esc','$nama_simpan','$ext',$ukuran,'$deskripsi')";
                if ($conn->query($sql)) {
                    $pesan = 'File berhasil diunggah!';
                    $tipe  = 'success';
                } else {
                    unlink(UPLOAD_FILE_DIR . $nama_simpan);
                    $pesan = 'Gagal menyimpan ke database.';
                    $tipe  = 'error';
                }
            } else {
                $pesan = 'Gagal memindahkan file. Periksa izin folder uploads/files/.';
                $tipe  = 'error';
            }
        }
    }
}

// Ambil daftar file - array untuk looping
$result = $conn->query("SELECT * FROM file_upload ORDER BY created_at DESC");
$files  = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Hitung per tipe file - array & looping
$tipe_count = [];
foreach ($files as $f) {
    $t = $f['tipe_file'];
    $tipe_count[$t] = ($tipe_count[$t] ?? 0) + 1;
}

// Fungsi format ukuran file
function formatUkuran($bytes) {
    if ($bytes >= 1048576) return round($bytes/1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes/1024, 1) . ' KB';
    return $bytes . ' B';
}

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<!-- STATISTIK TIPE FILE (Array & Looping) -->
<?php if (!empty($tipe_count)): ?>
<div class="flex gap-2 mb-6" style="flex-wrap:wrap">
    <?php foreach ($tipe_count as $t => $c): ?>
        <span class="file-badge badge-<?php echo $t; ?>" style="padding:6px 12px; font-size:.8rem">
            <?php echo strtoupper($t); ?> (<?php echo $c; ?>)
        </span>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- FORM UPLOAD -->
<div class="card mb-6">
    <div class="card-title">Unggah File Baru</div>
    <div class="card-subtitle">
        Format didukung: DOC, DOCX, XLS, XLSX, PPT, PPTX, PDF, RAR, ZIP — Maks 5MB
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?php echo $tipe === 'success' ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="grid-2">
            <div class="form-group">
                <label for="judul">Judul File <span class="required">*</span></label>
                <input type="text" id="judul" name="judul" required placeholder="Nama / judul file">
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <input type="text" id="deskripsi" name="deskripsi" placeholder="Keterangan singkat (opsional)">
            </div>
        </div>
        <div class="form-group">
            <label for="file_upload">Pilih File <span class="required">*</span></label>
            <input type="file" id="file_upload" name="file_upload" required
                   accept=".doc,.docx,.xls,.xlsx,.ppt,.pptx,.pdf,.rar,.zip">
        </div>
        <button type="submit" name="upload_file" class="btn btn-primary">
            ↑ Unggah File
        </button>
    </form>
</div>

<!-- DAFTAR FILE -->
<div class="card-title mb-4">
    Daftar File (<?php echo count($files); ?> file)
</div>

<?php if (empty($files)): ?>
    <div class="card empty">
        <div class="empty-icon">◪</div>
        <h3>Belum ada file</h3>
        <p>Unggah file pertama Anda menggunakan form di atas.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Judul</th>
                    <th>Nama File Asli</th>
                    <th>Tipe</th>
                    <th>Ukuran</th>
                    <th>Unduhan</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php
            // Looping dengan index untuk nomor urut
            $no = 1;
            foreach ($files as $f):
            ?>
                <tr>
                    <td class="text-muted"><?php echo $no++; ?></td>
                    <td>
                        <div class="font-medium"><?php echo htmlspecialchars($f['judul']); ?></div>
                        <?php if ($f['deskripsi']): ?>
                            <div class="text-xs text-muted">
                                <?php echo htmlspecialchars(mb_strimwidth($f['deskripsi'], 0, 60, '...')); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="text-sm">
                        <?php echo htmlspecialchars(mb_strimwidth($f['nama_file_asli'], 0, 40, '...')); ?>
                    </td>
                    <td>
                        <span class="file-badge badge-<?php echo $f['tipe_file']; ?>">
                            <?php echo strtoupper($f['tipe_file']); ?>
                        </span>
                    </td>
                    <td class="text-sm"><?php echo formatUkuran($f['ukuran']); ?></td>
                    <td class="text-sm" style="text-align:center">
                        <?php echo $f['jumlah_download']; ?>×
                    </td>
                    <td class="text-sm text-muted">
                        <?php echo date('d M Y', strtotime($f['created_at'])); ?>
                    </td>
                    <td>
                        <div class="flex gap-2">
                            <a href="?page=konten&download=<?php echo $f['id']; ?>"
                               class="btn btn-sm btn-secondary">↓ Unduh</a>
                            <a href="?page=konten&hapus=<?php echo $f['id']; ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Hapus file ini?')">✕</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
