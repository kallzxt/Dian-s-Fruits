<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

if (!isLoggedIn() || !hasRole('supplier')) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$order_id = $_POST['order_id'] ?? null;
$status = $_POST['status'] ?? null;
$csrf_token = $_POST['csrf_token'] ?? '';

if (!validateCSRFToken($csrf_token)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF Token']);
    exit;
}

if (!$order_id || !$status) {
    echo json_encode(['status' => 'error', 'message' => 'Order ID and Status are required']);
    exit;
}

$supplier_id = $_SESSION['user_id'];

// Verify order belongs to supplier
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND supplier_id = ?");
$stmt->bind_param("ii", $order_id, $supplier_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Pesanan tidak ditemukan']);
    exit;
}

$order = $result->fetch_assoc();

// Update status
$stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $order_id);

if ($stmt->execute()) {
    // Logic for payment verification
    if ($status == 'payment_verified') {
        $conn->query("UPDATE orders SET payment_status = 'paid' WHERE id = $order_id");
        $conn->query("UPDATE payments SET status = 'verified' WHERE order_id = $order_id");
    }

    echo json_encode(['status' => 'success', 'message' => 'Status updated successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
}
?>