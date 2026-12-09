<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Dian's Fruits</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard_modern.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">

</head>
<body class="dashboard-body">

<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-lemon"></i> Dian's Fruits
        </div>
        
        <nav class="sidebar-nav">
            <?php 
            $current_page = basename($_SERVER['PHP_SELF']);
            function isActive($page, $current) {
                return $page === $current ? 'active' : '';
            }
            ?>

            <?php if (hasRole('pelanggan')): ?>
                <a href="dashboard.php" class="nav-link <?php echo isActive('dashboard.php', $current_page); ?>">
                    <i class="fas fa-home"></i> <span>Dashboard</span>
                </a>
                <a href="catalog.php" class="nav-link <?php echo isActive('catalog.php', $current_page); ?>">
                    <i class="fas fa-store"></i> <span>Katalog Buah</span>
                </a>
                <a href="cart.php" class="nav-link <?php echo isActive('cart.php', $current_page); ?>">
                    <i class="fas fa-shopping-cart"></i> <span>Keranjang</span>
                </a>
                <a href="orders.php" class="nav-link <?php echo isActive('orders.php', $current_page); ?>">
                    <i class="fas fa-history"></i> <span>Riwayat Pesanan</span>
                </a>
                <a href="payment.php" class="nav-link <?php echo isActive('payment.php', $current_page); ?>">
                    <i class="fas fa-credit-card"></i> <span>Pembayaran</span>
                </a>
                <a href="track.php" class="nav-link <?php echo isActive('track.php', $current_page); ?>">
                    <i class="fas fa-truck"></i> <span>Pelacakan</span>
                </a>
            <?php elseif (hasRole('supplier')): ?>
                <a href="dashboard.php" class="nav-link <?php echo isActive('dashboard.php', $current_page); ?>">
                    <i class="fas fa-home"></i> <span>Dashboard</span>
                </a>
                <a href="products.php" class="nav-link <?php echo isActive('products.php', $current_page); ?>">
                    <i class="fas fa-box"></i> <span>Produk Saya</span>
                </a>
                <a href="orders.php" class="nav-link <?php echo isActive('orders.php', $current_page); ?>">
                    <i class="fas fa-clipboard-list"></i> <span>Pesanan Masuk</span>
                </a>
            <?php endif; ?>
            
            <div style="flex-grow: 1;"></div>
            
            <a href="../../pages/auth/logout.php" class="nav-link" style="color: #e74c3c;">
                <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
            </a>
        </nav>
    </aside>
    
    <main class="main-content">
        <!-- Top Bar with Toggle & Profile -->
        <div class="top-bar">
            <div>
                 <button id="sidebarToggle" class="btn-icon" style="display: none; background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--dash-text);">
                    <i class="fas fa-bars"></i>
                 </button>
            </div>
            <div style="display: flex; align-items: center; gap: 15px;">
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
                <div class="profile-menu-container">
                    <div class="profile-toggle" id="profileToggle" tabindex="0" role="button" aria-haspopup="true" aria-expanded="false" style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 5px 10px; border-radius: 8px; transition: background 0.3s;">
                        <div class="profile-avatar <?php echo hasRole('supplier') ? 'avatar-supplier' : 'avatar-pelanggan'; ?>" style="width: 35px; height: 35px; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; background: <?php echo hasRole('supplier') ? 'var(--dash-green)' : 'var(--dash-orange)'; ?>;">
                            <?php if ($avatar_url): ?>
                                <img src="<?php echo $avatar_url; ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="profile-info-text">
                            <span class="profile-name" style="font-weight: 500; display: block; line-height: 1.2;"><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></span>
                            <small style="display: block; opacity: 0.7; font-size: 0.75rem;"><?php echo ($_SESSION['role'] == 'pelanggan' ? 'Pelanggan' : ucfirst($_SESSION['role'])); ?></small>
                        </div>
                        <i class="fas fa-chevron-down" style="font-size: 0.8rem; color: #777;"></i>
                    </div>
                    <div class="profile-dropdown" id="profileDropdown" role="menu">
                        <div class="dropdown-header">
                            <strong><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></strong>
                            <small style="display:block;"><?php echo htmlspecialchars($user_email); ?></small>
                            <span class="badge badge-<?php echo hasRole('supplier') ? 'primary' : 'warning'; ?>" style="margin-top:5px; display:inline-block;">
                                <?php echo ucfirst($_SESSION['role'] ?? 'Guest'); ?>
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
                </div>
            </div>
        </div>
        
        <?php echo flash('msg'); ?>
