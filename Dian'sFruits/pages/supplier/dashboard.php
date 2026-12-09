<?php
require_once '../../config/database.php';
requireRole('supplier');

$supplier_id = $_SESSION['user_id'];

// --- Data Fetching ---

// 1. Stats
$products_count = $conn->query("SELECT COUNT(*) FROM products WHERE supplier_id = $supplier_id")->fetch_row()[0];
$pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE supplier_id = $supplier_id AND (status = 'pending' OR status = 'paid')")->fetch_row()[0];
$total_earnings = $conn->query("SELECT SUM(total_amount) FROM orders WHERE supplier_id = $supplier_id AND status = 'completed'")->fetch_row()[0] ?? 0;

// 2. Chart Data (Earnings Last 6 Months)
$chart_labels = [];
$chart_values = [];
$query_chart = "
    SELECT DATE_FORMAT(created_at, '%M') as month_name, SUM(total_amount) as total 
    FROM orders 
    WHERE supplier_id = ? AND status = 'completed' 
    GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
    ORDER BY created_at ASC 
    LIMIT 6
";
$stmt = $conn->prepare($query_chart);
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result_chart = $stmt->get_result();
while ($row = $result_chart->fetch_assoc()) {
    $chart_labels[] = $row['month_name'];
    $chart_values[] = $row['total'];
}

// 3. Recent Orders
$query_recent = "
    SELECT o.id, u.name as buyer_name, o.total_amount, o.status, o.created_at 
    FROM orders o 
    JOIN users u ON o.pelanggan_id = u.id 
    WHERE o.supplier_id = ? 
    ORDER BY o.created_at DESC 
    LIMIT 5
";
$stmt = $conn->prepare($query_recent);
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$recent_orders = $stmt->get_result();

include '../../includes/dashboard_sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="dashboard-header" style="margin-bottom: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-end;">
        <div>
            <h2>Dashboard Supplier</h2>
            <p class="text-muted">Halo, <strong><?php echo $_SESSION['name']; ?></strong>! Pantau performa toko Anda.</p>
        </div>
        <div>
            <a href="products.php" class="btn btn-primary"><i class="fas fa-box-open"></i> Tambah Produk</a>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid-modern">
    <div class="stat-card-modern">
        <div class="stat-header">
            <div class="stat-icon-wrapper icon-blue">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-value"><?php echo $products_count; ?></div>
            <div class="stat-label">Total Produk</div>
        </div>
        <div class="stat-tooltip">Jumlah produk yang dijual</div>
    </div>
    <div class="stat-card-modern">
        <div class="stat-header">
            <div class="stat-icon-wrapper icon-orange">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="stat-value"><?php echo $pending_orders; ?></div>
            <div class="stat-label">Pesanan Perlu Proses</div>
        </div>
        <div class="stat-tooltip">Pesanan status pending/paid</div>
    </div>
    <div class="stat-card-modern">
        <div class="stat-header">
            <div class="stat-icon-wrapper icon-green">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="stat-value"><?php echo formatRupiah($total_earnings); ?></div>
            <div class="stat-label">Total Pendapatan</div>
        </div>
        <div class="stat-tooltip">Pendapatan dari pesanan selesai</div>
    </div>
</div>

<div class="row" style="display: flex; gap: 20px; flex-wrap: wrap;">
    <!-- Chart Section -->
    <div class="col-md-8" style="flex: 2; min-width: 300px;">
        <div class="chart-container" style="height: 400px; position: relative; width: 100%;">
            <h4><i class="fas fa-chart-bar" style="color: var(--primary);"></i> Statistik Penjualan</h4>
            <div style="position: relative; height: 320px; width: 100%;">
                <canvas id="mainChart" 
                    data-type="bar"
                    data-label="Pendapatan (Rp)"
                    data-labels='<?php echo json_encode($chart_labels); ?>'
                    data-values='<?php echo json_encode($chart_values); ?>'>
                </canvas>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-md-4" style="flex: 1; min-width: 300px;">
        <div class="recent-activity">
            <h4>Menu Cepat</h4>
            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 15px;">
                <a href="orders.php" class="btn btn-outline-warning" style="text-align: left;">
                    <i class="fas fa-clipboard-list"></i> Cek Pesanan Masuk
                    <?php if($pending_orders > 0): ?>
                        <span class="badge" style="float: right; background: red; color: white;"><?php echo $pending_orders; ?></span>
                    <?php endif; ?>
                </a>
                <a href="products.php" class="btn btn-outline-primary" style="text-align: left;">
                    <i class="fas fa-edit"></i> Update Stok Produk
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="recent-activity" style="margin-top: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h4>Pesanan Masuk Terbaru</h4>
        <a href="orders.php" style="font-size: 0.9rem;">Kelola Semua</a>
    </div>
    
    <div style="overflow-x: auto;">
        <table class="table-modern">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pembeli</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recent_orders->num_rows > 0): ?>
                    <?php while($order = $recent_orders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                            <td><?php echo formatRupiah($order['total_amount']); ?></td>
                            <td>
                                <?php 
                                $badgeClass = 'status-pending';
                                if($order['status'] == 'completed') $badgeClass = 'status-success';
                                if($order['status'] == 'cancelled') $badgeClass = 'status-danger';
                                ?>
                                <span class="status-badge <?php echo $badgeClass; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="orders.php" class="btn btn-sm btn-primary">Proses</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Belum ada pesanan masuk.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<footer style="margin-top: 50px; text-align: center; color: #888; font-size: 0.85rem;">
    &copy; <?php echo date('Y'); ?> Dian's Fruits.
</footer>

</main>
</div>

<script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/dashboard.js"></script>
</body>
</html>
