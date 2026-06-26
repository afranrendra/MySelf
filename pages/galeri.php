<?php
require_once 'includes/config.php';
$conn = getConnection();

$pesan = '';
$tipe  = '';

// UPLOAD GAMBAR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_gambar'])) {
    $judul = trim($conn->real_escape_string($_POST['judul']));
    $deskripsi = trim($conn->real_escape_string($_POST['deskripsi']));

    if (empty($judul)) {
        $pesan = 'Judul foto wajib diisi.';
        $tipe  = 'error';
    } elseif (empty($_FILES['gambar']['name'])) {
        $pesan = 'Pilih file gambar terlebih dahulu.';
        $tipe  = 'error';
    } else {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_IMAGES)) {
            $pesan = 'Format tidak diizinkan. Gunakan: ' . implode(', ', array_map('strtoupper', ALLOWED_IMAGES));
            $tipe  = 'error';
        } elseif ($_FILES['gambar']['size'] > MAX_FILE_SIZE) {
            $pesan = 'Ukuran gambar maksimal 5MB.';
            $tipe  = 'error';
        } elseif ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $pesan = 'Terjadi kesalahan saat mengunggah.';
            $tipe  = 'error';
        } else {
            $nama_simpan = 'img_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], UPLOAD_IMAGE_DIR . $nama_simpan)) {
                $ukuran = $_FILES['gambar']['size'];
                $sql = "INSERT INTO galeri (judul, deskripsi, nama_file, ukuran)
                        VALUES ('$judul', '$deskripsi', '$nama_simpan', $ukuran)";
                if ($conn->query($sql)) {
                    $pesan = 'Gambar berhasil diunggah!';
                    $tipe  = 'success';
                } else {
                    unlink(UPLOAD_IMAGE_DIR . $nama_simpan);
                    $pesan = 'Gagal menyimpan ke database.';
                    $tipe  = 'error';
                }
            } else {
                $pesan = 'Gagal memindahkan file. Periksa izin folder uploads/images/.';
                $tipe  = 'error';
            }
        }
    }
}

// HAPUS GAMBAR
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $row = $conn->query("SELECT nama_file FROM galeri WHERE id=$id")->fetch_assoc();
    if ($row) {
        $file = UPLOAD_IMAGE_DIR . $row['nama_file'];
        if (file_exists($file)) unlink($file);
        $conn->query("DELETE FROM galeri WHERE id=$id");
        $pesan = 'Gambar berhasil dihapus.';
        $tipe  = 'success';
    }
}

// PAGINATION
$per_page = 12;
$halaman  = max(1, (int)($_GET['hal'] ?? 1));
$offset   = ($halaman - 1) * $per_page;
$total    = (int)$conn->query("SELECT COUNT(*) as t FROM galeri")->fetch_assoc()['t'];
$total_hal = ceil($total / $per_page);

// Ambil data galeri - array dan looping
$result  = $conn->query("SELECT * FROM galeri ORDER BY created_at DESC LIMIT $per_page OFFSET $offset");
$galeri  = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<!-- FORM UPLOAD -->
<div class="card mb-6">
    <div class="card-title">Unggah Gambar Baru</div>
    <div class="card-subtitle">Format yang didukung: JPG, PNG, GIF, WEBP — Maks 5MB</div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?php echo $tipe === 'success' ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="grid-2">
            <div class="form-group">
                <label for="judul">Judul Foto <span class="required">*</span></label>
                <input type="text" id="judul" name="judul" required placeholder="Masukkan judul foto">
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <input type="text" id="deskripsi" name="deskripsi" placeholder="Opsional">
            </div>
        </div>
        <div class="form-group">
            <label for="gambar">Pilih File Gambar <span class="required">*</span></label>
            <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.gif,.webp" required>
        </div>
        <button type="submit" name="upload_gambar" class="btn btn-primary">
            ↑ Unggah Gambar
        </button>
    </form>
</div>

<!-- GALERI GRID -->
<div class="flex items-center justify-between mb-4">
    <div>
        <div class="section-title">Galeri Foto</div>
        <div class="section-sub"><?php echo $total; ?> foto tersimpan</div>
    </div>
</div>

<?php if (empty($galeri)): ?>
    <div class="card empty">
        <div class="empty-icon">◧</div>
        <h3>Belum ada foto</h3>
        <p>Unggah foto pertama Anda menggunakan form di atas.</p>
    </div>
<?php else: ?>
    <div class="gallery-grid">
    <?php foreach ($galeri as $g): ?>
        <div class="gallery-item">
            <img src="<?php echo UPLOAD_IMAGE_DIR . htmlspecialchars($g['nama_file']); ?>"
                 alt="<?php echo htmlspecialchars($g['judul']); ?>"
                 class="gallery-img"
                 onerror="this.src='https://via.placeholder.com/200x165/E8F0EB/4A7C59?text=Foto'">
            <div class="gallery-caption">
                <h4><?php echo htmlspecialchars($g['judul']); ?></h4>
                <?php if ($g['deskripsi']): ?>
                    <p><?php echo htmlspecialchars(mb_strimwidth($g['deskripsi'], 0, 50, '...')); ?></p>
                <?php endif; ?>
                <div class="flex items-center justify-between" style="margin-top:10px">
                    <span class="text-xs text-muted">
                        <?php echo number_format($g['ukuran'] / 1024, 1); ?> KB
                    </span>
                    <a href="?page=galeri&hapus=<?php echo $g['id']; ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Hapus foto ini?')">✕</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>

    <!-- PAGINATION (Array & Looping) -->
    <?php if ($total_hal > 1): ?>
    <div class="pagination">
        <?php if ($halaman > 1): ?>
            <a href="?page=galeri&hal=<?php echo $halaman-1; ?>" class="page-link">← Prev</a>
        <?php endif; ?>

        <?php
        // Looping untuk membuat nomor halaman
        $range = range(max(1, $halaman-2), min($total_hal, $halaman+2));
        foreach ($range as $p):
        ?>
            <a href="?page=galeri&hal=<?php echo $p; ?>"
               class="page-link <?php echo ($p === $halaman) ? 'active' : ''; ?>">
               <?php echo $p; ?>
            </a>
        <?php endforeach; ?>

        <?php if ($halaman < $total_hal): ?>
            <a href="?page=galeri&hal=<?php echo $halaman+1; ?>" class="page-link">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
