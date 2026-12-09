<?php
require_once '../../config/database.php';

if (isLoggedIn()) {
    if (hasRole('supplier')) {
        redirect('pages/supplier/dashboard.php');
    } else {
        redirect('pages/pelanggan/dashboard.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            flash('msg', 'Selamat datang kembali, ' . $user['name'] . '!', 'success');
            
            if ($user['role'] == 'supplier') {
                redirect('pages/supplier/dashboard.php');
            } else {
                redirect('pages/pelanggan/dashboard.php');
            }
        } else {
            flash('msg', 'Password salah.', 'danger');
        }
    } else {
        flash('msg', 'Email tidak ditemukan.', 'danger');
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Dian's Fruits</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/modern_auth.css">
</head>
<body>

    <div class="auth-container">
        <!-- Left Side: Illustration -->
        <div class="auth-illustration">
            <!-- Using a fruit basket SVG/Icon if available or generic icon -->
            <i class="fas fa-apple-alt" style="font-size: 5rem; margin-bottom: 20px;"></i>
            <h2>Dian's Fruits</h2>
            <p>Platform B2B Buah Segar Terpercaya</p>
            <p style="font-size: 0.9rem; opacity: 0.8; margin-top: 10px;">Masuk untuk mengelola pesanan dan stok buah Anda dengan mudah.</p>
        </div>

        <!-- Right Side: Form -->
        <div class="auth-form-container">
            <div class="auth-header">
                <h2>Selamat Datang!</h2>
                <p>Silakan login ke akun Anda</p>
            </div>

            <?php echo flash('msg'); ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="nama@email.com" required>
                    <small class="validation-msg">Format email tidak valid</small>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password Anda" required>
                </div>

                <div class="form-actions" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Ingat Saya</label>
                    </div>
                </div>

                <button type="submit" class="btn-auth">Login</button>
            </form>

            <div class="divider">
                <span>Atau login dengan</span>
            </div>

            <div class="social-btns">
                <!-- <a href="login_google.php" class="btn-social">
                    <i class="fab fa-google" style="color: #DB4437;"></i> Google
                </a> -->
                <!-- <a href="login_facebook.php" class="btn-social">
                    <i class="fab fa-facebook-f" style="color: #4267B2;"></i> Facebook
                </a> -->
            </div>

            <div class="auth-footer">
                Belum punya akun? <a href="register.php">Daftar Sekarang</a>
            </div>
        </div>
    </div>

    <script src="<?php echo BASE_URL; ?>assets/js/auth_validation.js"></script>
</body>
</html>
