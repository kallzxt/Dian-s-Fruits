<?php
require_once '../../config/database.php';
requireRole('supplier');

$supplier_id = $_SESSION['user_id'];

// Handle Status Update
if (isset($_POST['update_status'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        flash('msg', 'Invalid CSRF Token.', 'danger');
        redirect('pages/supplier/orders.php');
    }

    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    
    $conn->begin_transaction();
    try {
        // Get current status
        $stmt_check = $conn->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
        $stmt_check->bind_param("i", $order_id);
        $stmt_check->execute();
        $current_order = $stmt_check->get_result()->fetch_assoc();
        $old_status = $current_order['status'];

        // Check if updating to payment_verified, then set payment_status to 'paid'
        if ($status == 'payment_verified') {
            $conn->query("UPDATE orders SET status = '$status', payment_status = 'paid' WHERE id = $order_id AND supplier_id = $supplier_id");
            $conn->query("UPDATE payments SET status = 'verified' WHERE order_id = $order_id");
        } else {
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ? AND supplier_id = ?");
            $stmt->bind_param("sii", $status, $order_id, $supplier_id);
            $stmt->execute();
        }

        // Handle Stock Restoration if cancelling/rejecting
        // Only restore if it wasn't already cancelled
        if ($status == 'cancelled' && $old_status != 'cancelled') {
            $items = $conn->query("SELECT product_id, quantity FROM order_items WHERE order_id = $order_id");
            
            $stmt_stock = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            $stmt_log = $conn->prepare("INSERT INTO stock_logs (product_id, order_id, old_stock, new_stock, change_amount, change_type, note) VALUES (?, ?, ?, ?, ?, 'cancel_order', ?)");
            
            while ($item = $items->fetch_assoc()) {
                // Get current stock for logging (lock row)
                $prod_res = $conn->query("SELECT stock FROM products WHERE id = {$item['product_id']} FOR UPDATE");
                $prod_data = $prod_res->fetch_assoc();
                $current_stock = $prod_data['stock'];
                
                // Restore Stock
                $stmt_stock->bind_param("ii", $item['quantity'], $item['product_id']);
                $stmt_stock->execute();
                
                // Log
                $new_stock = $current_stock + $item['quantity'];
                $note = "Order #" . $order_id . " dibatalkan/ditolak";
                $stmt_log->bind_param("iiiiis", $item['product_id'], $order_id, $current_stock, $new_stock, $item['quantity'], $note);
                $stmt_log->execute();
            }
        }

        $conn->commit();
        
        // Fetch order details for notification
        $stmt_info = $conn->prepare("SELECT pelanggan_id, order_code FROM orders WHERE id = ?");
        $stmt_info->bind_param("i", $order_id);
        $stmt_info->execute();
        $order_info = $stmt_info->get_result()->fetch_assoc();

        flash('msg', 'Status pesanan diperbarui.', 'success');
    } catch (Exception $e) {
        $conn->rollback();
        // Log actual error for admin/debugging but show generic message to user
        error_log("Order Update Error: " . $e->getMessage()); 
        flash('msg', 'Terjadi kesalahan sistem. Silakan coba lagi atau hubungi admin.', 'danger');
    }
    
    redirect('pages/supplier/orders.php');
}

// Get Orders with Payment Info
$query = "SELECT o.*, u.name as pelanggan_name, 
          (SELECT COUNT(*) FROM payments WHERE order_id = o.id) as has_payment
          FROM orders o 
          JOIN users u ON o.pelanggan_id = u.id 
          WHERE o.supplier_id = $supplier_id 
          ORDER BY o.created_at DESC";
$orders = $conn->query($query);

include '../../includes/dashboard_sidebar.php';
?>

<div class="card" style="border:none; box-shadow:none; background:transparent;">
    <div class="card-header" style="background:transparent; border-bottom:none; padding-left:0; padding-right:0;">
        <h3>Pesanan Masuk</h3>
    </div>
    
    <?php if ($orders->num_rows > 0): ?>
        <?php while($order = $orders->fetch_assoc()): ?>
            <div class="card" style="border: 1px solid #eee; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 15px; border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 15px;">
                    <div>
                        <strong style="font-size: 1.1rem; color: var(--dash-primary);">#<?php echo $order['order_code']; ?></strong>
                        <span style="color: #999; font-size: 0.9rem; margin-left: 10px;"> <i class="far fa-clock"></i> <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></span>
                        <div style="margin-top: 5px;">
                            <small class="text-muted">Pemesan:</small> <strong><?php echo htmlspecialchars($order['pelanggan_name']); ?></strong>
                            <?php if($order['has_payment'] > 0): ?>
                                <span class="badge badge-info" style="margin-left: 10px;"><i class="fas fa-receipt"></i> Ada Bukti Bayar</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <span class="badge badge-<?php echo ($order['status'] == 'completed') ? 'success' : (($order['status'] == 'pending') ? 'warning' : 'info'); ?>" style="font-size: 0.9rem; padding: 8px 12px;">
                            <?php echo strtoupper(str_replace('_', ' ', $order['status'])); ?>
                        </span>
                    </div>
                </div>
                
                <div style="margin-bottom: 20px;">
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

                    <?php if($order['has_payment'] > 0): 
                        $pay = $conn->query("SELECT * FROM payments WHERE order_id = $order_id ORDER BY id DESC LIMIT 1")->fetch_assoc();
                    ?>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 20px; border: 1px solid #e9ecef;">
                            <h5 style="margin-bottom: 10px; color: var(--dash-text);"><i class="fas fa-money-bill-wave"></i> Data Pembayaran</h5>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                                <div><small class="text-muted">Metode:</small><br><strong><?php echo $pay['payment_method']; ?></strong></div>
                                <div><small class="text-muted">Akun Pengirim:</small><br><strong><?php echo decryptData($pay['account_number']); ?></strong></div>
                                <?php
                                $proof = $pay['proof_file'] ?? '';
                                $proofExists = !empty($proof) && file_exists(__DIR__ . '/../../uploads/' . $proof);
                                ?>
                                <div><small class="text-muted">Bukti:</small><br>
                                    <?php if ($proofExists): ?>
                                        <a href="<?php echo BASE_URL . 'uploads/' . rawurlencode($proof); ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> Lihat Bukti</a>
                                    <?php else: ?>
                                        <span class="text-danger"><i class="fas fa-exclamation-circle"></i> Bukti tidak tersedia</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <form action="" method="POST" style="display: flex; gap: 10px; align-items: center; justify-content: flex-end; background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px;">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <label style="margin-bottom: 0; font-weight: 500;">Update Status:</label>
                    <select name="status" class="form-control" style="width: auto; min-width: 200px;">
                        <option value="pending" <?php echo ($order['status'] == 'pending') ? 'selected' : ''; ?>>Pesanan Diterima</option>
                        <option value="payment_verified" <?php echo ($order['status'] == 'payment_verified') ? 'selected' : ''; ?>>Pembayaran Diverifikasi</option>
                        <option value="processing" <?php echo ($order['status'] == 'processing') ? 'selected' : ''; ?>>Proses Produksi</option>
                        <option value="shipped" <?php echo ($order['status'] == 'shipped') ? 'selected' : ''; ?>>Pengiriman</option>
                        <option value="completed" <?php echo ($order['status'] == 'completed') ? 'selected' : ''; ?>>Selesai</option>
                        <option value="cancelled" <?php echo ($order['status'] == 'cancelled') ? 'selected' : ''; ?>>Dibatalkan</option>
                    </select>
                    <button type="submit" name="update_status" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                </form>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 40px;">
            <i class="fas fa-inbox fa-3x" style="color: #ddd; margin-bottom: 20px;"></i>
            <p style="color: #777;">Belum ada pesanan masuk.</p>
        </div>
    <?php endif; ?>
</div>

</main>
</div>
<script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
</body>
</html>
