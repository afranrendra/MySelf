<?php
require_once 'includes/config.php';
$conn = getConnection();

$stats = [
    'galeri'      => ['label' => 'Foto di Galeri',  'icon' => '◧', 'color' => '#4A7C59'],
    'komentar'    => ['label' => 'Total Komentar',  'icon' => '◫', 'color' => '#2980B9'],
    'file_upload' => ['label' => 'File Tersedia',   'icon' => '◪', 'color' => '#8E44AD'],
];

$counts = [];
foreach ($stats as $table => $info) {
    $res = $conn->query("SELECT COUNT(*) as total FROM `$table`");
    $counts[$table] = $res ? (int)$res->fetch_assoc()['total'] : 0;
}

$q_komen = $conn->query("SELECT nama, pesan, created_at FROM komentar ORDER BY created_at DESC LIMIT 5");
$komentar_terbaru = $q_komen ? $q_komen->fetch_all(MYSQLI_ASSOC) : [];

$q_file = $conn->query("SELECT judul, tipe_file, created_at FROM file_upload ORDER BY created_at DESC LIMIT 5");
$file_terbaru = $q_file ? $q_file->fetch_all(MYSQLI_ASSOC) : [];

$q_gal = $conn->query("SELECT judul, nama_file FROM galeri ORDER BY created_at DESC LIMIT 4");
$galeri_terbaru = $q_gal ? $q_gal->fetch_all(MYSQLI_ASSOC) : [];

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<!-- STAT CARDS -->
<div style="display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:28px;">
<?php foreach ($stats as $table => $info): ?>
    <div class="stat-card">
        <div class="stat-icon" style="background:<?php echo $info['color']; ?>20; color:<?php echo $info['color']; ?>">
            <?php echo $info['icon']; ?>
        </div>
        <div>
            <div class="stat-label"><?php echo $info['label']; ?></div>
            <div class="stat-value"><?php echo $counts[$table]; ?></div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<div class="grid-2 mb-6">

    <!-- KOMENTAR TERBARU -->
    <div class="card">
        <div class="card-title">Komentar Terbaru</div>
        <div class="card-subtitle">5 komentar terakhir yang masuk</div>

        <?php if (empty($komentar_terbaru)): ?>
            <div class="empty">
                <div class="empty-icon">◫</div>
                <h3>Belum ada komentar</h3>
                <p>Komentar akan tampil di sini</p>
            </div>
        <?php else: ?>
            <ul class="activity-list">
            <?php foreach ($komentar_terbaru as $k): ?>
                <li class="activity-item">
                    <div class="activity-dot"></div>
                    <div>
                        <div class="activity-text">
                            <strong><?php echo htmlspecialchars($k['nama']); ?></strong>:
                            <?php echo htmlspecialchars(mb_strimwidth($k['pesan'], 0, 60, '...')); ?>
                        </div>
                        <div class="activity-time"><?php echo date('d M Y H:i', strtotime($k['created_at'])); ?></div>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <!-- FILE TERBARU -->
    <div class="card">
        <div class="card-title">File Terbaru</div>
        <div class="card-subtitle">File yang baru diunggah</div>

        <?php if (empty($file_terbaru)): ?>
            <div class="empty">
                <div class="empty-icon">◪</div>
                <h3>Belum ada file</h3>
                <p>Unggah file melalui menu Konten</p>
            </div>
        <?php else: ?>
            <ul class="activity-list">
            <?php foreach ($file_terbaru as $f): ?>
                <li class="activity-item">
                    <div class="activity-dot" style="background:#8E44AD"></div>
                    <div>
                        <div class="activity-text flex items-center gap-2">
                            <span class="file-badge badge-<?php echo $f['tipe_file']; ?>">
                                <?php echo strtoupper($f['tipe_file']); ?>
                            </span>
                            <?php echo htmlspecialchars($f['judul']); ?>
                        </div>
                        <div class="activity-time"><?php echo date('d M Y H:i', strtotime($f['created_at'])); ?></div>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

</div>

<!-- GALERI PREVIEW -->
<?php if (!empty($galeri_terbaru)): ?>
<div class="card">
    <div class="flex items-center justify-between mb-4">
        <div>
            <div class="card-title">Foto Terbaru</div>
            <div class="card-subtitle">Pratinjau galeri</div>
        </div>
        <a href="?page=galeri" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>
    <div class="gallery-grid" style="grid-template-columns:repeat(4,1fr)">
    <?php foreach ($galeri_terbaru as $g): ?>
        <div class="gallery-item">
            <img src="uploads/images/<?php echo htmlspecialchars($g['nama_file']); ?>"
                 alt="<?php echo htmlspecialchars($g['judul']); ?>"
                 class="gallery-img"
                 onerror="this.src='https://via.placeholder.com/200x165/E8F0EB/4A7C59?text=Foto'">
            <div class="gallery-caption">
                <h4><?php echo htmlspecialchars($g['judul']); ?></h4>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
