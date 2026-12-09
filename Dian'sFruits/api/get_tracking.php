<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$order_code = $_GET['order_code'] ?? null;

if (!$order_code) {
    echo json_encode(['status' => 'error', 'message' => 'Order Code is required']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Query based on role
if ($role == 'supplier') {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_code = ? AND supplier_id = ?");
} else {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_code = ? AND pelanggan_id = ?");
}

$stmt->bind_param("si", $order_code, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Pesanan tidak ditemukan']);
    exit;
}

$order = $result->fetch_assoc();

// Construct response
$response = [
    'status' => 'success',
    'data' => [
        'order_code' => $order['order_code'],
        'status' => $order['status'],
        'payment_status' => $order['payment_status'],
        'total_amount' => $order['total_amount'],
        'created_at' => $order['created_at'],
        'steps' => [
            ['status' => 'pending', 'label' => 'Pesanan Diterima', 'completed' => true],
            ['status' => 'payment_verified', 'label' => 'Pembayaran Diverifikasi', 'completed' => in_array($order['status'], ['payment_verified', 'processing', 'shipped', 'completed'])],
            ['status' => 'processing', 'label' => 'Proses Produksi', 'completed' => in_array($order['status'], ['processing', 'shipped', 'completed'])],
            ['status' => 'shipped', 'label' => 'Pengiriman', 'completed' => in_array($order['status'], ['shipped', 'completed'])],
            ['status' => 'completed', 'label' => 'Selesai', 'completed' => $order['status'] == 'completed']
        ]
    ]
];

echo json_encode($response);
?>