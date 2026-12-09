<?php
require_once '../../config/database.php';
requireRole('pelanggan');

$pelanggan_id = $_SESSION['user_id'];

// Get Orders
$query = "SELECT o.*, u.name as supplier_name 
          FROM orders o 
          JOIN users u ON o.supplier_id = u.id 
          WHERE o.pelanggan_id = $pelanggan_id 
          ORDER BY o.created_at DESC";
$orders = $conn->query($query);

include '../../includes/dashboard_sidebar.php';
?>

<div class="card" style="border:none; box-shadow:none; background:transparent;">
    <div class="card-header" style="background:transparent; border-bottom:none; padding-left:0; padding-right:0;">
        <h3>Riwayat Pesanan Saya</h3>
    </div>
    
    <?php if ($orders->num_rows > 0): ?>
        <?php while($order = $orders->fetch_assoc()): ?>
            <div class="card" style="border: 1px solid #eee; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 15px;">
                    <div>
                        <strong style="font-size: 1.1rem; color: var(--dash-primary);">#<?php echo $order['order_code']; ?></strong>
                        <span style="color: #999; font-size: 0.9rem; margin-left: 10px;"> <i class="far fa-clock"></i> <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></span>
                        <div style="margin-top: 5px;">
                            <small class="text-muted">Supplier:</small> <strong><?php echo htmlspecialchars($order['supplier_name']); ?></strong>
                        </div>
                    </div>
                    <div>
                        <span class="badge badge-<?php echo ($order['status'] == 'completed') ? 'success' : (($order['status'] == 'pending') ? 'warning' : 'info'); ?>" style="font-size: 0.9rem; padding: 8px 12px;">
                            <?php echo strtoupper($order['status']); ?>
                        </span>
                        <?php if($order['status'] == 'pending' && $order['payment_status'] != 'paid'): ?>
                            <div style="margin-top: 10px; text-align: right;">
                                <a href="payment.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-credit-card"></i> Bayar Sekarang</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div>
                    <table class="table-modern" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Jumlah</th>
                                <th>Harga</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $order_id = $order['id'];
                            $items = $conn->query("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = $order_id");
                            while($item = $items->fetch_assoc()):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo formatRupiah($item['price']); ?></td>
                                <td><?php echo formatRupiah($item['price'] * $item['quantity']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr style="border-top: 2px solid #eee;">
                                <td colspan="3" style="text-align: right; font-weight: bold; padding-top: 15px;">Total Order:</td>
                                <td style="font-weight: bold; color: var(--dash-orange); font-size: 1.1rem; padding-top: 15px;"><?php echo formatRupiah($order['total_amount']); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 40px;">
            <i class="fas fa-shopping-basket fa-3x" style="color: #ddd; margin-bottom: 20px;"></i>
            <p style="color: #777;">Belum ada pesanan.</p>
            <a href="catalog.php" class="btn btn-primary" style="margin-top: 10px;">Mulai Belanja</a>
        </div>
    <?php endif; ?>
</div>

</main>
</div>
<script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
</body>
</html>
