<?php
require_once 'includes/config.php';
$conn = getConnection();

$pesan  = '';
$tipe   = '';

// Daftar hobi - array untuk looping checkbox
$daftar_hobi = ['Membaca', 'Coding', 'Fotografi', 'Memasak', 'Olahraga', 'Musik', 'Traveling', 'Desain'];

// Proses form update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {

    $nama   = trim($conn->real_escape_string($_POST['nama']));
    $email  = trim($conn->real_escape_string($_POST['email']));
    $telp   = trim($conn->real_escape_string($_POST['telepon']));
    $alamat = trim($conn->real_escape_string($_POST['alamat']));
    $bio    = trim($conn->real_escape_string($_POST['bio']));
    $jk     = in_array($_POST['jenis_kelamin'], ['Laki-laki', 'Perempuan'])
              ? $_POST['jenis_kelamin'] : 'Laki-laki';

    // Array hobi dari checkbox - looping validasi
    $hobi_dipilih = [];
    if (!empty($_POST['hobi']) && is_array($_POST['hobi'])) {
        foreach ($_POST['hobi'] as $h) {
            if (in_array($h, $daftar_hobi)) {
                $hobi_dipilih[] = $h;
            }
        }
    }
    $hobi_json = $conn->real_escape_string(json_encode($hobi_dipilih));

    // Upload foto profil
    $foto_baru = '';
    if (!empty($_FILES['foto']['name'])) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_IMAGES)) {
            $pesan = 'Format foto tidak diizinkan. Gunakan: JPG, PNG, GIF, WEBP.';
            $tipe  = 'error';
        } elseif ($_FILES['foto']['size'] > MAX_FILE_SIZE) {
            $pesan = 'Ukuran foto maksimal 5MB.';
            $tipe  = 'error';
        } else {
            $nama_file = 'profil_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], UPLOAD_IMAGE_DIR . $nama_file)) {
                $foto_baru = $nama_file;
            } else {
                $pesan = 'Gagal mengunggah foto.';
                $tipe  = 'error';
            }
        }
    }

    if ($tipe !== 'error') {
        // Cek apakah profil sudah ada
        $cek = $conn->query("SELECT id, foto FROM profil LIMIT 1")->fetch_assoc();

        if ($cek) {
            $sql_foto = $foto_baru ? ", foto='$foto_baru'" : '';
            $sql = "UPDATE profil SET nama='$nama', email='$email', telepon='$telp',
                    alamat='$alamat', bio='$bio', jenis_kelamin='$jk', hobi='$hobi_json'
                    $sql_foto WHERE id={$cek['id']}";
            // Hapus foto lama jika ada foto baru
            if ($foto_baru && !empty($cek['foto']) && file_exists(UPLOAD_IMAGE_DIR . $cek['foto'])) {
                unlink(UPLOAD_IMAGE_DIR . $cek['foto']);
            }
        } else {
            $foto_val = $foto_baru ?: 'NULL';
            $sql = "INSERT INTO profil (nama, email, telepon, alamat, bio, jenis_kelamin, hobi, foto)
                    VALUES ('$nama','$email','$telp','$alamat','$bio','$jk','$hobi_json',
                    " . ($foto_baru ? "'$foto_baru'" : "NULL") . ")";
        }

        if ($conn->query($sql)) {
            $pesan = 'Profil berhasil disimpan!';
            $tipe  = 'success';
        } else {
            $pesan = 'Gagal menyimpan: ' . $conn->error;
            $tipe  = 'error';
        }
    }
}

// Ambil data profil
$profil = $conn->query("SELECT * FROM profil LIMIT 1")->fetch_assoc();
$hobi_aktif = $profil ? json_decode($profil['hobi'] ?? '[]', true) : [];
if (!is_array($hobi_aktif)) $hobi_aktif = [];

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<!-- TAMPILAN PROFIL -->
<?php if ($profil): ?>
<div class="card mb-6">
    <div class="profile-header">
        <div class="profile-avatar-wrap">
            <?php if (!empty($profil['foto']) && file_exists(UPLOAD_IMAGE_DIR . $profil['foto'])): ?>
                <img src="<?php echo UPLOAD_IMAGE_DIR . htmlspecialchars($profil['foto']); ?>"
                     alt="Foto Profil" class="profile-avatar">
            <?php else: ?>
                <div class="avatar-placeholder">
                    <?php echo mb_strtoupper(mb_substr($profil['nama'], 0, 1)); ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="profile-meta">
            <h2><?php echo htmlspecialchars($profil['nama']); ?></h2>
            <p>✉ <?php echo htmlspecialchars($profil['email']); ?></p>
            <?php if ($profil['telepon']): ?>
                <p>✆ <?php echo htmlspecialchars($profil['telepon']); ?></p>
            <?php endif; ?>
            <?php if ($profil['jenis_kelamin']): ?>
                <p>◉ <?php echo htmlspecialchars($profil['jenis_kelamin']); ?></p>
            <?php endif; ?>
            <?php if ($profil['alamat']): ?>
                <p>◎ <?php echo htmlspecialchars($profil['alamat']); ?></p>
            <?php endif; ?>
            <?php if (!empty($hobi_aktif)): ?>
                <div class="mt-4">
                    <?php foreach ($hobi_aktif as $h): ?>
                        <span class="tag"><?php echo htmlspecialchars($h); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($profil['bio']): ?>
                <p class="text-sm" style="margin-top:12px; color:var(--text-2)">
                    <?php echo nl2br(htmlspecialchars($profil['bio'])); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- FORM EDIT PROFIL -->
<div class="card">
    <div class="card-title">Edit Profil</div>
    <div class="card-subtitle">Perbarui informasi profil Anda</div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?php echo $tipe === 'success' ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <div class="grid-2">
            <div class="form-group">
                <label for="nama">Nama Lengkap <span class="required">*</span></label>
                <input type="text" id="nama" name="nama" required
                       value="<?php echo htmlspecialchars($profil['nama'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="email">Alamat Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($profil['email'] ?? ''); ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="telepon">Nomor Telepon</label>
                <input type="tel" id="telepon" name="telepon"
                       value="<?php echo htmlspecialchars($profil['telepon'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="alamat">Alamat</label>
                <input type="text" id="alamat" name="alamat"
                       value="<?php echo htmlspecialchars($profil['alamat'] ?? ''); ?>">
            </div>
        </div>

        <!-- RADIO BUTTON - Jenis Kelamin -->
        <div class="form-group">
            <label>Jenis Kelamin <span class="required">*</span></label>
            <div class="radio-group">
                <?php
                $jk_options = ['Laki-laki' => '♂ Laki-laki', 'Perempuan' => '♀ Perempuan'];
                foreach ($jk_options as $val => $lbl):
                    $checked = (($profil['jenis_kelamin'] ?? '') === $val) ? 'checked' : '';
                ?>
                <div class="radio-option">
                    <input type="radio" id="jk_<?php echo $val; ?>"
                           name="jenis_kelamin" value="<?php echo $val; ?>" <?php echo $checked; ?>>
                    <label for="jk_<?php echo $val; ?>"><?php echo $lbl; ?></label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- CHECKBOX - Hobi (Array & Looping) -->
        <div class="form-group">
            <label>Hobi / Minat</label>
            <div class="checkbox-group">
                <?php foreach ($daftar_hobi as $hobi): ?>
                <label class="checkbox-item">
                    <input type="checkbox" name="hobi[]"
                           value="<?php echo htmlspecialchars($hobi); ?>"
                           <?php echo in_array($hobi, $hobi_aktif) ? 'checked' : ''; ?>>
                    <?php echo htmlspecialchars($hobi); ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="bio">Bio / Tentang Saya</label>
            <textarea id="bio" name="bio" rows="4"><?php echo htmlspecialchars($profil['bio'] ?? ''); ?></textarea>
        </div>

        <!-- UPLOAD FOTO -->
        <div class="form-group">
            <label for="foto">Foto Profil</label>
            <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.gif,.webp">
            <div class="text-xs text-muted" style="margin-top:5px">
                Format: JPG, PNG, GIF, WEBP — Maksimal 5MB
            </div>
        </div>

        <hr class="divider">

        <button type="submit" name="simpan_profil" class="btn btn-primary">
            ✓ Simpan Profil
        </button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
