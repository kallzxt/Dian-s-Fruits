<?php
require_once '../../config/database.php';
requireRole('pelanggan');

$order = null;
$error = '';

if (isset($_GET['order_code'])) {
    $code = $_GET['order_code'];
    $pelanggan_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_code = ? AND pelanggan_id = ?");
    $stmt->bind_param("si", $code, $pelanggan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
    } else {
        $error = "Pesanan dengan kode #$code tidak ditemukan.";
    }
} else if (isset($_GET['order_id'])) {
    // Alternate search by ID (internal link)
    $id = $_GET['order_id'];
    $pelanggan_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND pelanggan_id = ?");
    $stmt->bind_param("ii", $id, $pelanggan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
    }
}

function getStepClass($current_status, $step_status) {
    $status_order = ['pending', 'payment_verified', 'processing', 'shipped', 'completed'];
    
    $current_idx = array_search($current_status, $status_order);
    $step_idx = array_search($step_status, $status_order);
    
    if ($current_status == 'cancelled') return 'cancelled'; // or handle specifically
    
    if ($step_idx < $current_idx) return 'completed';
    if ($step_idx == $current_idx) return 'active';
    return '';
}

include '../../includes/dashboard_sidebar.php';
?>

<!-- Add Tracking CSS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/tracking.css">

<div class="container-fluid">
    <div class="row">
        <div class="col-12" style="text-align: center;">
            <h2 style="margin-bottom: 20px;">Lacak Pesanan</h2>
            <form action="" method="GET" class="tracking-search">
                <input type="text" name="order_code" class="form-control" placeholder="Masukkan Kode Pesanan (Contoh: ORD-123...)" value="<?php echo isset($_GET['order_code']) ? htmlspecialchars($_GET['order_code']) : ''; ?>" required>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Cari</button>
            </form>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger" style="text-align: center; max-width: 500px; margin: 0 auto;"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($order): ?>
        <div class="card">
            <div class="card-header">
                <h3>Detail Pesanan #<?php echo $order['order_code']; ?></h3>
                <span class="badge badge-info"><?php echo strtoupper($order['status']); ?></span>
            </div>

            <div class="timeline-container">
                <div class="timeline">
                    <div class="timeline-step <?php echo getStepClass($order['status'], 'pending'); ?>">
                        <div class="timeline-icon"><i class="fas fa-file-alt"></i></div>
                        <div class="timeline-label">Pesanan Diterima</div>
                    </div>
                    <div class="timeline-step <?php echo getStepClass($order['status'], 'payment_verified'); ?>">
                        <div class="timeline-icon"><i class="fas fa-money-bill-wave"></i></div>
                        <div class="timeline-label">Pembayaran Diverifikasi</div>
                    </div>
                    <div class="timeline-step <?php echo getStepClass($order['status'], 'processing'); ?>">
                        <div class="timeline-icon"><i class="fas fa-box"></i></div>
                        <div class="timeline-label">Proses Produksi</div>
                    </div>
                    <div class="timeline-step <?php echo getStepClass($order['status'], 'shipped'); ?>">
                        <div class="timeline-icon"><i class="fas fa-truck"></i></div>
                        <div class="timeline-label">Pengiriman</div>
                    </div>
                    <div class="timeline-step <?php echo getStepClass($order['status'], 'completed'); ?>">
                        <div class="timeline-icon"><i class="fas fa-check"></i></div>
                        <div class="timeline-label">Selesai</div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 20px; display: flex; justify-content: space-between; border-top: 1px solid #eee; padding-top: 20px;">
                <div>
                    <strong>Tanggal Pemesanan:</strong><br>
                    <?php echo date('d F Y H:i', strtotime($order['created_at'])); ?>
                </div>
                <div>
                    <strong>Total Pembayaran:</strong><br>
                    <span style="color: var(--accent); font-weight: bold;"><?php echo formatRupiah($order['total_amount']); ?></span>
                </div>
                <div>
                    <strong>Status Pembayaran:</strong><br>
                    <?php if($order['payment_status'] == 'paid'): ?>
                        <span class="badge badge-success">Lunas</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Belum Lunas</span>
                        <br>
                        <a href="payment.php?order_id=<?php echo $order['id']; ?>" style="font-size: 0.8rem; color: var(--primary);">Bayar Sekarang</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

</main>
</div>
<script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
</body>
</html>
