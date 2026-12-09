<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dian_fruits_db');
define('BASE_URL', 'http://localhost/Dian%27sFruits/');

// Encryption Key (Should be in environment variable in production)
define('ENCRYPTION_KEY', 'dianfruits_secret_key_2026');
define('ENCRYPTION_METHOD', 'AES-256-CBC');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Helper Functions

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function formatRupiah($number) {
    return "Rp " . number_format($number, 0, ',', '.');
}

function flash($name, $message = '', $type = 'success') {
    if (!empty($message)) {
        $_SESSION[$name] = [
            'message' => $message,
            'type' => $type
        ];
    } elseif (isset($_SESSION[$name])) {
        $msg = $_SESSION[$name];
        unset($_SESSION[$name]);
        return '<div class="alert alert-' . $msg['type'] . '">' . $msg['message'] . '</div>';
    }
    return '';
}

// Security Functions

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function encryptData($data) {
    $key = hash('sha256', ENCRYPTION_KEY);
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(ENCRYPTION_METHOD));
    $encrypted = openssl_encrypt($data, ENCRYPTION_METHOD, $key, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

function decryptData($data) {
    if (empty($data)) {
        return '';
    }

    // Data lama/placeholder tidak selalu berformat ciphertext 'cipher::iv'
    $decoded = base64_decode($data, true);
    if ($decoded === false || strpos($decoded, '::') === false) {
        return $data;
    }

    list($encrypted_data, $iv) = explode('::', $decoded, 2);
    $key = hash('sha256', ENCRYPTION_KEY);
    $decrypted = openssl_decrypt($encrypted_data, ENCRYPTION_METHOD, $key, 0, $iv);
    return ($decrypted === false) ? $data : $decrypted;
}

// Check auth middleware for pages
function requireAuth() {
    if (!isLoggedIn()) {
        redirect('pages/auth/login.php');
    }
}

function requireRole($role) {
    requireAuth();
    if (!hasRole($role)) {
        // Redirect to their respective dashboard if they try to access wrong page
        if (hasRole('supplier')) {
            redirect('pages/supplier/dashboard.php');
        } else {
            redirect('pages/pelanggan/dashboard.php');
        }
    }
}

function getProductImage($filename) {
    $uploadDir = dirname(__DIR__) . '/uploads/';
    if (!empty($filename) && file_exists($uploadDir . $filename)) {
        return BASE_URL . 'uploads/' . $filename;
    }
    return BASE_URL . 'assets/img/placeholder.svg';
}

?>
