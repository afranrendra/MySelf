<?php
require_once 'includes/config.php';
$conn = getConnection();

$pesan = '';
$tipe  = '';

// ===== HAPUS FILE =====
if (isset($_GET['hapus_file']) && is_numeric($_GET['hapus_file'])) {
    $id = (int)$_GET['hapus_file'];
    $row = $conn->query("SELECT nama_file_simpan FROM file_upload WHERE id=$id")->fetch_assoc();
    if ($row) {
        $path = UPLOAD_FILE_DIR . $row['nama_file_simpan'];
        if (file_exists($path)) unlink($path);
        $conn->query("DELETE FROM file_upload WHERE id=$id");
        $pesan = 'File berhasil dihapus.'; $tipe = 'success';
    }
}

// ===== UPLOAD FILE =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    $judul = trim($conn->real_escape_string($_POST['judul_file']));
    $desk  = trim($conn->real_escape_string($_POST['deskripsi_file']));
    if (empty($judul)) { $pesan = 'Judul file wajib diisi.'; $tipe = 'error'; }
    elseif (empty($_FILES['file_upload']['name'])) { $pesan = 'Pilih file dulu.'; $tipe = 'error'; }
    else {
        $nama_asli = $_FILES['file_upload']['name'];
        $ext = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_FILES)) {
            $pesan = 'Format tidak diizinkan: '.implode(', ',array_map('strtoupper',ALLOWED_FILES)); $tipe='error';
        } elseif ($_FILES['file_upload']['size'] > MAX_FILE_SIZE) {
            $pesan = 'Maks 5MB.'; $tipe='error';
        } else {
            $ns = 'file_'.time().'_'.rand(100,999).'.'.$ext;
            if (move_uploaded_file($_FILES['file_upload']['tmp_name'], UPLOAD_FILE_DIR.$ns)) {
                $uk = $_FILES['file_upload']['size'];
                $na = $conn->real_escape_string($nama_asli);
                $sql = "INSERT INTO file_upload (judul,nama_file_asli,nama_file_simpan,tipe_file,ukuran,deskripsi)
                        VALUES ('$judul','$na','$ns','$ext',$uk,'$desk')";
                if ($conn->query($sql)) { $pesan='File berhasil diunggah!'; $tipe='success'; }
                else { unlink(UPLOAD_FILE_DIR.$ns); $pesan='Gagal simpan DB.'; $tipe='error'; }
            } else { $pesan='Gagal upload.'; $tipe='error'; }
        }
    }
}

$res_file = $conn->query("SELECT * FROM file_upload ORDER BY created_at DESC");
$files = $res_file ? $res_file->fetch_all(MYSQLI_ASSOC) : [];

$tipe_count = [];
foreach ($files as $f) {
    $t = $f['tipe_file'];
    $tipe_count[$t] = ($tipe_count[$t] ?? 0) + 1;
}

function fmtUk($b) {
    if ($b>=1048576) return round($b/1048576,1).' MB';
    if ($b>=1024)    return round($b/1024,1).' KB';
    return $b.' B';
}

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<?php if ($pesan): ?>
    <div class="alert alert-<?php echo $tipe==='success'?'success':'error'; ?>">
        <?php echo htmlspecialchars($pesan); ?>
    </div>
<?php endif; ?>

<div class="grid-2" style="align-items:start; gap:28px">

    <!-- FORM UPLOAD FILE -->
    <div class="card">
        <div class="card-title">↑ Unggah File</div>
        <div class="card-subtitle">DOC, DOCX, XLS, XLSX, PPT, PPTX, PDF, RAR, ZIP — Maks 5MB</div>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="judul_file">Judul File <span class="required">*</span></label>
                <input type="text" id="judul_file" name="judul_file" required placeholder="Nama / judul file">
            </div>
            <div class="form-group">
                <label for="deskripsi_file">Deskripsi</label>
                <input type="text" id="deskripsi_file" name="deskripsi_file" placeholder="Keterangan (opsional)">
            </div>
            <div class="form-group">
                <label for="file_upload">Pilih File <span class="required">*</span></label>
                <input type="file" id="file_upload" name="file_upload" required
                       accept=".doc,.docx,.xls,.xlsx,.ppt,.pptx,.pdf,.rar,.zip">
            </div>
            <button type="submit" name="upload_file" class="btn btn-primary btn-block">
                ↑ Unggah Sekarang
            </button>
        </form>

        <!-- Statistik tipe file -->
        <?php if (!empty($tipe_count)): ?>
        <hr class="divider">
        <div class="card-subtitle" style="margin-bottom:10px">Statistik Tipe File</div>
        <div class="flex gap-2" style="flex-wrap:wrap">
            <?php foreach ($tipe_count as $t => $c): ?>
            <span class="file-badge badge-<?php echo $t; ?>" style="padding:5px 12px;font-size:.78rem">
                <?php echo strtoupper($t); ?> (<?php echo $c; ?>)
            </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- DAFTAR FILE -->
    <div>
        <div class="section-title mb-4">
            Daftar File (<?php echo count($files); ?>)
        </div>

        <?php if (empty($files)): ?>
            <div class="card empty">
                <div class="empty-icon">◪</div><h3>Belum ada file</h3>
                <p>Unggah file menggunakan form.</p>
            </div>
        <?php else: ?>
            <?php
            $no = 1;
            foreach ($files as $f):
            ?>
            <div class="card-sm mb-4">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <span class="file-badge badge-<?php echo $f['tipe_file']; ?>">
                            <?php echo strtoupper($f['tipe_file']); ?>
                        </span>
                        <strong class="text-sm"><?php echo htmlspecialchars($f['judul']); ?></strong>
                    </div>
                    <span class="text-xs text-muted">#<?php echo $no++; ?></span>
                </div>
                <?php if ($f['deskripsi']): ?>
                    <p class="text-xs text-muted" style="margin-bottom:8px">
                        <?php echo htmlspecialchars($f['deskripsi']); ?>
                    </p>
                <?php endif; ?>
                <div class="flex items-center justify-between">
                    <div class="text-xs text-muted">
                        <?php echo htmlspecialchars(mb_strimwidth($f['nama_file_asli'],0,30,'...')); ?> &bull;
                        <?php echo fmtUk($f['ukuran']); ?> &bull;
                        <?php echo $f['jumlah_download']; ?>× diunduh &bull;
                        <?php echo date('d M Y',strtotime($f['created_at'])); ?>
                    </div>
                    <div class="flex gap-2">
                        <a href="?page=konten&download=<?php echo $f['id']; ?>"
                           class="btn btn-secondary btn-sm">↓ Unduh</a>
                        <a href="?page=konten&hapus_file=<?php echo $f['id']; ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Hapus file ini?')">✕</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
