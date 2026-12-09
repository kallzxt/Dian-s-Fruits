<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dian's Fruits - Platform Supply Buah</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <a href="<?php echo BASE_URL; ?>" class="logo"><i class="fas fa-lemon"></i> Dian's Fruits</a>
        <ul class="nav-links">
            <?php if (isLoggedIn()): ?>
                <?php if (hasRole('supplier')): ?>
                    <li><a href="<?php echo BASE_URL; ?>pages/supplier/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pages/supplier/products.php"><i class="fas fa-box"></i> Produk Saya</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pages/supplier/orders.php"><i class="fas fa-list"></i> Pesanan Masuk</a></li>
                <?php else: ?>
                    <li><a href="<?php echo BASE_URL; ?>pages/pelanggan/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pages/pelanggan/catalog.php"><i class="fas fa-store"></i> Katalog Buah</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pages/pelanggan/cart.php"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pages/pelanggan/orders.php"><i class="fas fa-history"></i> Riwayat Pesanan</a></li>
                <?php endif; ?>
                
                <?php 
                    // Fetch email & avatar for profile dropdown
                    $user_email = '';
                    $user_avatar = '';
                    if (isset($conn) && isset($_SESSION['user_id'])) {
                         $stmt_u = $conn->prepare("SELECT email, avatar FROM users WHERE id = ?");
                         $stmt_u->bind_param("i", $_SESSION['user_id']);
                         $stmt_u->execute();
                         $res_u = $stmt_u->get_result();
                         if($res_u->num_rows > 0) {
                             $row_u = $res_u->fetch_assoc();
                             $user_email = $row_u['email'];
                             $user_avatar = $row_u['avatar'] ?? '';
                         }
                    }
                    $avatar_url = (!empty($user_avatar) && file_exists(dirname(__DIR__) . '/uploads/' . $user_avatar))
                        ? BASE_URL . 'uploads/' . rawurlencode($user_avatar)
                        : '';
                ?>
                <li class="profile-menu-container">
                    <div class="profile-toggle" id="profileToggle" tabindex="0" role="button" aria-haspopup="true" aria-expanded="false">
                        <div class="profile-avatar <?php echo hasRole('supplier') ? 'avatar-supplier' : 'avatar-pelanggan'; ?>" style="overflow: hidden;">
                            <?php if ($avatar_url): ?>
                                <img src="<?php echo $avatar_url; ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <span class="profile-name"><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></span>
                        <i class="fas fa-chevron-down" style="font-size: 0.8rem; color: #777;"></i>
                    </div>
                    <div class="profile-dropdown" id="profileDropdown" role="menu">
                        <div class="dropdown-header">
                            <strong><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></strong>
                            <small style="display:block;"><?php echo htmlspecialchars($user_email); ?></small>
                            <span class="badge badge-<?php echo hasRole('supplier') ? 'primary' : 'warning'; ?>" style="margin-top:5px; display:inline-block;">
                                <?php echo ($_SESSION['role'] == 'pelanggan' ? 'Pelanggan' : ucfirst($_SESSION['role'] ?? 'Guest')); ?>
                            </span>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo BASE_URL; ?>pages/profil.php" class="dropdown-item">
                            <i class="fas fa-user-edit"></i> Edit Profil
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo BASE_URL; ?>pages/auth/logout.php" id="logoutBtn" class="dropdown-item text-danger">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </li>
            <?php else: ?>
                <li><a href="<?php echo BASE_URL; ?>pages/auth/login.php">Login</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/auth/register.php" class="btn btn-primary btn-sm">Daftar</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<div class="container" style="min-height: 80vh; padding-top: 30px;">
    <?php echo flash('msg'); ?>
