<?php
require_once '../../config/database.php';
requireRole('pelanggan');

$pelanggan_id = $_SESSION['user_id'];

// --- Data Fetching ---

// 1. Key Stats
$total_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE pelanggan_id = $pelanggan_id")->fetch_row()[0];
$pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE pelanggan_id = $pelanggan_id AND status != 'completed' AND status != 'cancelled'")->fetch_row()[0];
$total_spent = $conn->query("SELECT SUM(total_amount) FROM orders WHERE pelanggan_id = $pelanggan_id AND status = 'completed'")->fetch_row()[0] ?? 0;

// 2. Chart Data (Expenditure Last 6 Months)
$chart_labels = [];
$chart_values = [];
$query_chart = "
    SELECT DATE_FORMAT(created_at, '%M') as month_name, SUM(total_amount) as total 
    FROM orders 
    WHERE pelanggan_id = ? AND status = 'completed' 
    GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
    ORDER BY created_at ASC 
    LIMIT 6
";
$stmt = $conn->prepare($query_chart);
$stmt->bind_param("i", $pelanggan_id);
$stmt->execute();
$result_chart = $stmt->get_result();
while ($row = $result_chart->fetch_assoc()) {
    $chart_labels[] = $row['month_name'];
    $chart_values[] = $row['total'];
}

// 3. Recent Orders
$query_recent = "
    SELECT o.id, u.name as supplier_name, o.total_amount, o.status, o.created_at 
    FROM orders o 
    JOIN users u ON o.supplier_id = u.id 
    WHERE o.pelanggan_id = ? 
    ORDER BY o.created_at DESC 
    LIMIT 5
";
$stmt = $conn->prepare($query_recent);
$stmt->bind_param("i", $pelanggan_id);
$stmt->execute();
$recent_orders = $stmt->get_result();

include '../../includes/dashboard_sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="dashboard-header" style="margin-bottom: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-end;">
        <div>
            <h2>Dashboard Overview</h2>
            <p class="text-muted">Selamat datang kembali, <strong><?php echo $_SESSION['name']; ?></strong>!</p>
        </div>
        <div>
            <a href="catalog.php" class="btn btn-primary"><i class="fas fa-plus"></i> Buat Pesanan Baru</a>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid-modern">
    <!-- Grid 1: Total Pesanan -->
    <div class="stat-card-modern">
        <div class="stat-header">
            <div class="stat-icon-wrapper icon-blue">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-value"><?php echo $total_orders; ?></div>
            <div class="stat-label">Total Pesanan</div>
        </div>
        <div class="stat-tooltip">Semua pesanan yang dibuat</div>
    </div>

    <!-- Grid 2: Pesanan Aktif -->
    <div class="stat-card-modern">
        <div class="stat-header">
            <div class="stat-icon-wrapper icon-orange">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value"><?php echo $pending_orders; ?></div>
            <div class="stat-label">Pesanan Aktif</div>
        </div>
        <div class="stat-tooltip">Pesanan dalam proses</div>
    </div>

    <!-- Grid 3: Total Pengeluaran -->
    <div class="stat-card-modern">
        <div class="stat-header">
            <div class="stat-icon-wrapper icon-green">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="stat-value"><?php echo formatRupiah($total_spent); ?></div>
            <div class="stat-label">Total Pengeluaran</div>
        </div>
        <div class="stat-tooltip">Total biaya pesanan selesai</div>
    </div>
</div>

<!-- Charts Row -->
<div class="row" style="margin-bottom: 30px;">
    <!-- Main Chart -->
    <div class="chart-container" style="width: 100%;">
        <h4><i class="fas fa-chart-line" style="color: var(--dash-primary);"></i> Statistik Pengeluaran</h4>
        <div style="position: relative; height: 320px; width: 100%;">
            <canvas id="mainChart" 
                data-type="line"
                data-label="Pengeluaran (Rp)"
                data-labels='<?php echo json_encode($chart_labels); ?>'
                data-values='<?php echo json_encode($chart_values); ?>'>
            </canvas>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="recent-activity" style="margin-top: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h4>Pesanan Terbaru</h4>
        <a href="orders.php" style="font-size: 0.9rem;">Lihat Semua</a>
    </div>
    
    <div style="overflow-x: auto;">
        <table class="table-modern">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Supplier</th>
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
                            <td><?php echo htmlspecialchars($order['supplier_name']); ?></td>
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
                                <a href="track.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Belum ada pesanan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../../includes/dashboard_footer.php'; ?>
<script>
// Additional Init for New Charts
document.addEventListener('DOMContentLoaded', function() {
    // Helper to safely parse JSON
    function safeParse(jsonStr, fallback) {
        try {
            return jsonStr ? JSON.parse(jsonStr) : fallback;
        } catch (e) {
            console.error('JSON Parse Error:', e);
            return fallback;
        }
    }

    // 1. Orders Trend Sparkline
    const trendCtx = document.getElementById('ordersTrendChart');
    if (trendCtx) {
        const labels = safeParse(trendCtx.getAttribute('data-labels'), []);
        const values = safeParse(trendCtx.getAttribute('data-values'), []);
        
        if (labels.length > 0 && values.length > 0) {
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        borderColor: '#3498db',
                        borderWidth: 2,
                        pointRadius: 0,
                        fill: false,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { enabled: false } },
                    scales: { x: { display: false }, y: { display: false } }
                }
            });
        }
    }

    // 2. Breakdown Doughnut
    const breakCtx = document.getElementById('breakdownChart');
    if (breakCtx) {
        const labels = safeParse(breakCtx.getAttribute('data-labels'), []);
        const values = safeParse(breakCtx.getAttribute('data-values'), []);
        
        // Check if we have data
        if (labels.length > 0 && values.length > 0 && values.some(v => v > 0)) {
            new Chart(breakCtx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: ['#4CAF50', '#FFC107', '#2196F3', '#E91E63', '#9C27B0'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { 
                            position: 'bottom', 
                            labels: { 
                                boxWidth: 12,
                                padding: 15,
                                font: { size: 11 }
                            } 
                        } 
                    },
                    layout: {
                        padding: {
                            bottom: 10
                        }
                    }
                }
            });
        } else {
            // Show "No Data" message if empty
            const parent = breakCtx.parentElement;
            parent.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#888;font-size:0.9rem;"><i class="fas fa-info-circle" style="margin-right:5px;"></i> Belum ada data pengeluaran</div>';
        }
    }
});
</script>
</body>
</html>
