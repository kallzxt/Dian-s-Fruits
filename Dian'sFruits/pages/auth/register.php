<?php
require_once '../../config/database.php';

if (isLoggedIn()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password']; // Added confirmation check
    $role = $_POST['role'];

    if ($password !== $confirm_password) {
        flash('msg', 'Konfirmasi password tidak cocok.', 'danger');
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            flash('msg', 'Email sudah terdaftar.', 'danger');
        } else {
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $password_hash, $role);
            
            if ($stmt->execute()) {
                flash('msg', 'Registrasi berhasil! Silakan login.', 'success');
                redirect('pages/auth/login.php');
            } else {
                flash('msg', 'Gagal mendaftar: ' . $conn->error, 'danger');
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Dian's Fruits</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/modern_auth.css">
</head>
<body>

    <div class="auth-container">
        <!-- Left Side: Illustration -->
        <div class="auth-illustration">
            <i class="fas fa-seedling" style="font-size: 5rem; margin-bottom: 20px;"></i>
            <h2>Bergabung Bersama Kami</h2>
            <p>Mulai perjalanan bisnis buah Anda hari ini.</p>
            <ul style="text-align: left; margin-top: 20px; list-style: none; padding: 0;">
                <li style="margin-bottom: 10px;"><i class="fas fa-check-circle"></i> Akses ke supplier terpercaya</li>
                <li style="margin-bottom: 10px;"><i class="fas fa-check-circle"></i> Manajemen pesanan mudah</li>
                <li style="margin-bottom: 10px;"><i class="fas fa-check-circle"></i> Laporan transaksi real-time</li>
            </ul>
        </div>

        <!-- Right Side: Form -->
        <div class="auth-form-container" style="padding: 30px 50px;"> <!-- Reduced padding for denser form -->
            <div class="auth-header" style="margin-bottom: 20px;">
                <h2>Buat Akun Baru</h2>
                <p>Isi data diri Anda dengan lengkap</p>
            </div>

            <?php echo flash('msg'); ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" name="name" id="name" class="form-control" placeholder="Nama Anda" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="nama@email.com" required>
                    <small class="validation-msg">Format email tidak valid</small>
                </div>

                <div style="display: flex; gap: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 karakter" required>
                        <small class="validation-msg" id="pass-strength"></small>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label for="confirm_password">Konfirmasi</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Ulangi password" required>
                        <small class="validation-msg" id="pass-match"></small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="role">Daftar Sebagai</label>
                    <select name="role" id="role" class="form-control" required>
                        <option value="pelanggan">Pelanggan (Buyer)</option>
                        <option value="supplier">Supplier Buah (Seller)</option>
                    </select>
                </div>

                <div class="form-group checkbox-wrapper" style="margin-bottom: 20px;">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms" style="display: inline; font-weight: normal;">Saya menyetujui <a href="#">Syarat dan Ketentuan</a></label>
                </div>

                <button type="submit" class="btn-auth">Daftar</button>
            </form>


            <div class="auth-footer">
                Sudah punya akun? <a href="login.php">Login disini</a>
            </div>
        </div>
    </div>

    <script src="<?php echo BASE_URL; ?>assets/js/auth_validation.js"></script>
</body>
</html>
