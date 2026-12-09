<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/PaymentValidator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

if (!isLoggedIn() || !hasRole('pelanggan')) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Get POST data
$order_id = $_POST['order_id'] ?? null;
$payment_method = $_POST['payment_method'] ?? null;
$account_number = $_POST['account_number'] ?? null;
$amount = $_POST['amount'] ?? 0;
$csrf_token = $_POST['csrf_token'] ?? '';

// Validate CSRF
if (!validateCSRFToken($csrf_token)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF Token']);
    exit;
}

// Basic validation
if (!$order_id || !$payment_method || !$amount) {
    echo json_encode(['status' => 'error', 'message' => 'Semua field harus diisi']);
    exit;
}

// Verify order belongs to user
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM orders WHERE id = ? AND pelanggan_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Pesanan tidak ditemukan']);
    exit;
}

$order = $result->fetch_assoc();

// Check if already paid
if ($order['payment_status'] == 'paid') {
    echo json_encode(['status' => 'error', 'message' => 'Pesanan ini sudah dibayar']);
    exit;
}

// Use Validator
$validation_errors = PaymentValidator::validate($_POST, $_FILES, $order['total_amount']);
if (!empty($validation_errors)) {
    echo json_encode(['status' => 'error', 'message' => implode(', ', $validation_errors)]);
    exit;
}

// Handle File Upload
$ext = strtolower(pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION));
$filename = 'PROOF_' . time() . '_' . rand(100,999) . '.' . $ext;
$upload_path = '../uploads/' . $filename;

if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $upload_path)) {
    // Encrypt sensitive data
    $encrypted_account = $account_number ? encryptData($account_number) : null;
    
    // Insert payment
    $stmt = $conn->prepare("INSERT INTO payments (order_id, payment_method, account_number, amount, proof_file) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issds", $order_id, $payment_method, $encrypted_account, $amount, $filename);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Pembayaran berhasil dikirim dan menunggu verifikasi']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengupload file']);
}
?>