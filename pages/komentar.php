<?php
require_once 'includes/config.php';
$conn = getConnection();

$pesan = '';
$tipe  = '';

// Generate CAPTCHA baru (simpan di session)
function buatCaptcha() {
    $a = rand(2, 15);
    $b = rand(1, 10);
    $_SESSION['captcha_a'] = $a;
    $_SESSION['captcha_b'] = $b;
    $_SESSION['captcha_answer'] = $a + $b;
    return "$a + $b";
}

// Inisialisasi CAPTCHA jika belum ada
if (empty($_SESSION['captcha_answer'])) {
    $_SESSION['captcha_soal'] = buatCaptcha();
}

// Data untuk tetap ditampilkan di form setelah error
$form_data = [
    'nama'      => '',
    'email'     => '',
    'telepon'   => '',
    'kategori'  => 'Lainnya',
    'rating'    => '3',
    'pesan'     => '',
];

// PROSES KIRIM KOMENTAR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_komentar'])) {

    // Pertahankan data form
    foreach ($form_data as $k => $v) {
        if (isset($_POST[$k])) {
            $form_data[$k] = $_POST[$k];
        }
    }

    // Validasi CAPTCHA
    $captcha_input = trim($_POST['captcha'] ?? '');
    $captcha_ok    = is_numeric($captcha_input) && (int)$captcha_input === (int)($_SESSION['captcha_answer'] ?? -1);

    if (!$captcha_ok) {
        $pesan = 'Jawaban CAPTCHA salah. Silakan coba lagi.';
        $tipe  = 'error';
        // Reset captcha
        $_SESSION['captcha_soal'] = buatCaptcha();

    } else {
        // Validasi field wajib
        $nama    = trim($conn->real_escape_string($_POST['nama'] ?? ''));
        $email   = trim($conn->real_escape_string($_POST['email'] ?? ''));
        $telp    = trim($conn->real_escape_string($_POST['telepon'] ?? ''));
        $msg     = trim($conn->real_escape_string($_POST['pesan'] ?? ''));
        $rating  = max(1, min(5, (int)($_POST['rating'] ?? 3)));
        $kat_arr = ['Pertanyaan','Saran','Pujian','Kritik','Lainnya'];
        $kategori = in_array($_POST['kategori'] ?? '', $kat_arr) ? $_POST['kategori'] : 'Lainnya';

        $errors = [];
        if (empty($nama))  $errors[] = 'Nama wajib diisi.';
        if (empty($email)) $errors[] = 'Email wajib diisi.';
        if (!filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
        if (empty($msg))   $errors[] = 'Pesan wajib diisi.';
        if (strlen($msg) < 10) $errors[] = 'Pesan minimal 10 karakter.';

        if (!empty($errors)) {
            $pesan = implode(' ', $errors);
            $tipe  = 'error';
        } else {
            $sql = "INSERT INTO komentar (nama, email, telepon, rating, kategori, pesan)
                    VALUES ('$nama','$email','$telp',$rating,'$kategori','$msg')";
            if ($conn->query($sql)) {
                $pesan = 'Komentar Anda berhasil dikirim! Terima kasih.';
                $tipe  = 'success';
                $form_data = array_fill_keys(array_keys($form_data), '');
                $form_data['kategori'] = 'Lainnya';
                $form_data['rating']   = '3';
            } else {
                $pesan = 'Gagal menyimpan komentar: ' . $conn->error;
                $tipe  = 'error';
            }
            // Reset CAPTCHA setelah submit
            $_SESSION['captcha_soal'] = buatCaptcha();
        }
    }
}

// Ambil daftar komentar yang disetujui
$result  = $conn->query("SELECT * FROM komentar WHERE status='disetujui' ORDER BY created_at DESC LIMIT 20");
$komentar_list = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Ambil semua komentar menunggu (untuk admin sederhana)
$result2 = $conn->query("SELECT * FROM komentar WHERE status='menunggu' ORDER BY created_at DESC");
$menunggu_list = $result2 ? $result2->fetch_all(MYSQLI_ASSOC) : [];

// Proses approve/tolak
if (isset($_GET['aksi']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_k  = (int)$_GET['id'];
    $aksi  = $_GET['aksi'];
    if (in_array($aksi, ['disetujui','ditolak'])) {
        $conn->query("UPDATE komentar SET status='$aksi' WHERE id=$id_k");
        header("Location: ?page=komentar");
        exit;
    }
}

// Array rating bintang untuk looping
$rating_options = [
    1 => '★ Sangat Buruk',
    2 => '★★ Buruk',
    3 => '★★★ Cukup',
    4 => '★★★★ Baik',
    5 => '★★★★★ Sangat Baik',
];

$kategori_options = ['Pertanyaan','Saran','Pujian','Kritik','Lainnya'];

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<div class="grid-2" style="align-items:start">

    <!-- FORM KOMENTAR -->
    <div class="card">
        <div class="card-title">Kirim Komentar</div>
        <div class="card-subtitle">Sampaikan pertanyaan, saran, atau pujian Anda</div>

        <?php if ($pesan): ?>
            <div class="alert alert-<?php echo $tipe === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label for="nama">Nama Lengkap <span class="required">*</span></label>
                <input type="text" id="nama" name="nama" required
                       value="<?php echo htmlspecialchars($form_data['nama']); ?>"
                       placeholder="Nama Anda">
            </div>

            <div class="form-group">
                <label for="email">Alamat Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($form_data['email']); ?>"
                       placeholder="email@contoh.com">
            </div>

            <div class="form-group">
                <label for="telepon">Nomor Telepon</label>
                <input type="tel" id="telepon" name="telepon"
                       value="<?php echo htmlspecialchars($form_data['telepon']); ?>"
                       placeholder="Opsional">
            </div>

            <!-- RADIO BUTTON - Kategori Komentar -->
            <div class="form-group">
                <label>Kategori Komentar <span class="required">*</span></label>
                <div class="radio-group">
                    <?php foreach ($kategori_options as $kat): ?>
                    <div class="radio-option">
                        <input type="radio" id="kat_<?php echo $kat; ?>"
                               name="kategori" value="<?php echo $kat; ?>"
                               <?php echo ($form_data['kategori'] === $kat) ? 'checked' : ''; ?>>
                        <label for="kat_<?php echo $kat; ?>"><?php echo $kat; ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- RADIO BUTTON - Rating (Array & Looping) -->
            <div class="form-group">
                <label>Rating Penilaian <span class="required">*</span></label>
                <div class="radio-group" style="flex-direction:column; gap:6px">
                    <?php foreach ($rating_options as $val => $lbl): ?>
                    <div class="radio-option">
                        <input type="radio" id="rating_<?php echo $val; ?>"
                               name="rating" value="<?php echo $val; ?>"
                               <?php echo ((string)$form_data['rating'] === (string)$val) ? 'checked' : ''; ?>>
                        <label for="rating_<?php echo $val; ?>" style="color:var(--warning)">
                            <?php echo $lbl; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="pesan">Pesan <span class="required">*</span></label>
                <textarea id="pesan" name="pesan" rows="5" required
                          placeholder="Tuliskan pesan Anda (minimal 10 karakter)..."><?php echo htmlspecialchars($form_data['pesan']); ?></textarea>
            </div>

            <!-- CAPTCHA MATEMATIKA (PHP only, no JS) -->
            <div class="form-group">
                <label>Verifikasi CAPTCHA <span class="required">*</span></label>
                <div class="captcha-box">
                    <div class="captcha-question">
                        <?php echo htmlspecialchars($_SESSION['captcha_soal'] ?? buatCaptcha()); ?>
                    </div>
                    <span class="text-muted">=</span>
                    <input type="number" name="captcha" required
                           placeholder="?" style="width:80px; text-align:center">
                    <span class="text-xs text-muted">Isi jawaban dari soal di samping</span>
                </div>
            </div>

            <button type="submit" name="kirim_komentar" class="btn btn-primary btn-block">
                ✓ Kirim Komentar
            </button>
        </form>
    </div>

    <!-- PANEL KANAN: List komentar & moderasi -->
    <div>

        <!-- MENUNGGU MODERASI -->
        <?php if (!empty($menunggu_list)): ?>
        <div class="card mb-6">
            <div class="card-title">⏳ Menunggu Moderasi</div>
            <div class="card-subtitle"><?php echo count($menunggu_list); ?> komentar perlu ditinjau</div>

            <?php foreach ($menunggu_list as $k): ?>
            <div class="card-sm mb-4">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <strong><?php echo htmlspecialchars($k['nama']); ?></strong>
                        <span class="file-badge badge-pdf" style="margin-left:6px">
                            <?php echo htmlspecialchars($k['kategori']); ?>
                        </span>
                    </div>
                    <div class="stars" title="<?php echo $k['rating']; ?>/5">
                        <?php echo str_repeat('★', (int)$k['rating']) . str_repeat('☆', 5-(int)$k['rating']); ?>
                    </div>
                </div>
                <p class="text-sm" style="margin-bottom:10px">
                    <?php echo nl2br(htmlspecialchars($k['pesan'])); ?>
                </p>
                <div class="flex gap-2">
                    <a href="?page=komentar&aksi=disetujui&id=<?php echo $k['id']; ?>"
                       class="btn btn-sm" style="background:var(--success-light);color:var(--success)">
                        ✓ Setujui
                    </a>
                    <a href="?page=komentar&aksi=ditolak&id=<?php echo $k['id']; ?>"
                       class="btn btn-danger btn-sm">✕ Tolak</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- KOMENTAR DISETUJUI -->
        <div class="card">
            <div class="card-title">Komentar Pengunjung</div>
            <div class="card-subtitle">Komentar yang telah disetujui</div>

            <?php if (empty($komentar_list)): ?>
                <div class="empty">
                    <div class="empty-icon">◫</div>
                    <h3>Belum ada komentar</h3>
                    <p>Jadilah yang pertama berkomentar!</p>
                </div>
            <?php else: ?>
                <?php foreach ($komentar_list as $k): ?>
                <div style="padding:14px 0; border-bottom:1px solid var(--border)">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <strong class="text-sm"><?php echo htmlspecialchars($k['nama']); ?></strong>
                            <span class="text-xs text-muted" style="margin-left:8px">
                                <?php echo date('d M Y', strtotime($k['created_at'])); ?>
                            </span>
                        </div>
                        <div class="stars" style="font-size:.8rem">
                            <?php echo str_repeat('★', (int)$k['rating']) . str_repeat('☆', 5-(int)$k['rating']); ?>
                        </div>
                    </div>
                    <span class="file-badge badge-doc" style="margin-bottom:6px; display:inline-block">
                        <?php echo htmlspecialchars($k['kategori']); ?>
                    </span>
                    <p class="text-sm" style="color:var(--text-2)">
                        <?php echo nl2br(htmlspecialchars($k['pesan'])); ?>
                    </p>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
