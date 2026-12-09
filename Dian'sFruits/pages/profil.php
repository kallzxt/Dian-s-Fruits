<?php
require_once '../config/database.php';
requireAuth();

$user_id = $_SESSION['user_id'];

// Fetch current user data
$stmt = $conn->prepare("SELECT name, email, avatar FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    flash('msg', 'Data pengguna tidak ditemukan.', 'danger');
    redirect('pages/auth/logout.php');
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        flash('msg', 'Sesi tidak valid, silakan coba lagi.', 'danger');
    } else {
        $name = trim($_POST['name'] ?? '');
        $upload_ok = true;
        $error_msg = '';
        $avatar = $user['avatar']; // Keep old photo by default

        if (empty($name)) {
            $upload_ok = false;
            $error_msg = 'Nama tidak boleh kosong.';
        }

        if ($upload_ok && isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $target_dir = "../uploads/";

            // 1. Check Directory
            if (!file_exists($target_dir)) {
                if (!mkdir($target_dir, 0777, true)) {
                    $upload_ok = false;
                    $error_msg = 'Gagal membuat direktori upload.';
                }
            }

            if ($upload_ok && !is_writable($target_dir)) {
                $upload_ok = false;
                $error_msg = 'Direktori upload tidak memiliki izin tulis.';
            }

            // 2. Validate File
            if ($upload_ok) {
                $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
                $file_tmp = $_FILES['avatar']['tmp_name'];
                $filesize = $_FILES['avatar']['size'];

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file_tmp);
                finfo_close($finfo);

                if ($filesize > 2 * 1024 * 1024) { // 2MB
                    $upload_ok = false;
                    $error_msg = 'Ukuran foto terlalu besar (Maks 2MB).';
                } elseif (!in_array($mime, $allowed_mimes)) {
                    $upload_ok = false;
                    $error_msg = 'Format foto tidak valid (Hanya JPG/PNG/WEBP). Terdeteksi: ' . $mime;
                }
            }

            // 3. Move File
            if ($upload_ok) {
                $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                $new_filename = 'AVATAR_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $target_file = $target_dir . $new_filename;

                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
                    // Delete old photo if exists
                    if (!empty($user['avatar']) && file_exists($target_dir . $user['avatar'])) {
                        @unlink($target_dir . $user['avatar']);
                    }
                    $avatar = $new_filename;
                } else {
                    $upload_ok = false;
                    $error_msg = 'Gagal memindahkan file ke server.';
                }
            }
        } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] != UPLOAD_ERR_NO_FILE) {
            $upload_ok = false;
            $error_msg = 'Error upload foto (Code: ' . $_FILES['avatar']['error'] . ')';
        }

        if (!$upload_ok) {
            flash('msg', $error_msg, 'danger');
        } else {
            $update_stmt = $conn->prepare("UPDATE users SET name = ?, avatar = ? WHERE id = ?");
            if ($update_stmt === false) {
                flash('msg', 'Database Error: ' . $conn->error, 'danger');
            } else {
                $update_stmt->bind_param("ssi", $name, $avatar, $user_id);
                if ($update_stmt->execute()) {
                    $_SESSION['name'] = $name;
                    flash('msg', 'Profil berhasil diperbarui.', 'success');
                    redirect('pages/profil.php');
                } else {
                    flash('msg', 'Gagal memperbarui profil: ' . $update_stmt->error, 'danger');
                }
            }
        }
    }
}

// Refresh displayed data
$stmt = $conn->prepare("SELECT name, email, avatar FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$avatar_url = (!empty($user['avatar']) && file_exists(dirname(__DIR__) . '/uploads/' . $user['avatar']))
    ? BASE_URL . 'uploads/' . rawurlencode($user['avatar'])
    : '';

$dashboard_url = BASE_URL . 'pages/' . (hasRole('supplier') ? 'supplier' : 'pelanggan') . '/dashboard.php';

include '../includes/header.php';
?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h3>Edit Profil</h3>
        <a href="<?php echo $dashboard_url; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>

    <div class="card-body">
        <?php echo flash('msg'); ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>

            <div class="form-group" style="text-align: center;">
                <div style="margin-bottom: 15px;">
                    <img id="avatarPreview" src="<?php echo $avatar_url ?: '#'; ?>" alt="Foto Profil"
                         style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #eee; <?php echo $avatar_url ? '' : 'display:none;'; ?> margin: 0 auto;">
                    <div id="avatarPlaceholder"
                         style="width: 120px; height: 120px; border-radius: 50%; background: <?php echo hasRole('supplier') ? 'var(--primary)' : 'var(--accent)'; ?>; color: #fff; display: <?php echo $avatar_url ? 'none' : 'flex'; ?>; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: bold; margin: 0 auto;">
                        <?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?>
                    </div>
                </div>
                <label for="avatarInput" class="btn btn-secondary" style="cursor: pointer;">
                    <i class="fas fa-camera"></i> Pilih Foto
                </label>
                <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display: none;" onchange="previewAvatar(this)">
                <small class="text-muted" style="display: block; margin-top: 8px;">Biarkan kosong jika tidak ingin mengubah foto. Maks 2MB (JPG/PNG/WEBP).</small>
            </div>

            <div class="form-group">
                <label>Nama Lengkap <span style="color: red;">*</span></label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" readonly>
                <small class="text-muted">Email tidak dapat diubah.</small>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" name="update_profile" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function previewAvatar(input) {
    var preview = document.getElementById('avatarPreview');
    var placeholder = document.getElementById('avatarPlaceholder');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (placeholder) { placeholder.style.display = 'none'; }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include '../includes/dashboard_footer.php'; ?>
