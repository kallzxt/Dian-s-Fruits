<?php
require_once 'config/database.php';

if (isLoggedIn()) {
    if (hasRole('supplier')) {
        redirect('pages/supplier/dashboard.php');
    } else {
        redirect('pages/pelanggan/dashboard.php');
    }
} else {
    redirect('pages/auth/login.php');
}
?>
