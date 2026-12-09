<?php
require_once '../../config/database.php';
requireRole('pelanggan');

$pelanggan_id = $_SESSION['user_id'];

// Handle Remove Item
if (isset($_GET['remove_supplier']) && isset($_GET['remove_product'])) {
    $s_id = $_GET['remove_supplier'];
    $p_id = $_GET['remove_product'];
    unset($_SESSION['cart'][$s_id][$p_id]);
    if (empty($_SESSION['cart'][$s_id])) {
        unset($_SESSION['cart'][$s_id]);
    }
    flash('msg', 'Produk dihapus dari keranjang.', 'warning');
    redirect('pages/pelanggan/cart.php');
}

// Handle Checkout
if (isset($_POST['checkout'])) {
    if (empty($_SESSION['cart'])) {
        flash('msg', 'Keranjang kosong.', 'danger');
        redirect('pages/pelanggan/cart.php');
    }

    $conn->begin_transaction();
    try {
        foreach ($_SESSION['cart'] as $supplier_id => $items) {
            $total_amount = 0;
            $order_items_data = [];

            // Calculate Total & Validate Stock
            foreach ($items as $product_id => $quantity) {
                $res = $conn->query("SELECT price, stock FROM products WHERE id = $product_id FOR UPDATE");
                if ($res->num_rows == 0) continue;
                $product = $res->fetch_assoc();
                
                if ($product['stock'] < $quantity) {
                    throw new Exception("Stok tidak mencukupi untuk salah satu produk.");
                }
                
                $price = $product['price'];
                $total_amount += $price * $quantity;
                $order_items_data[] = [
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'price' => $price,
                    'current_stock' => $product['stock']
                ];
            }

            if (empty($order_items_data)) continue;

            // Create Order
            $order_code = 'ORD-' . time() . rand(100, 999);
            $stmt = $conn->prepare("INSERT INTO orders (pelanggan_id, supplier_id, order_code, total_amount, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->bind_param("iisd", $pelanggan_id, $supplier_id, $order_code, $total_amount);
            $stmt->execute();
            $order_id = $conn->insert_id;

            // Insert Items & Update Stock & Log
            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt_log = $conn->prepare("INSERT INTO stock_logs (product_id, order_id, old_stock, new_stock, change_amount, change_type, note) VALUES (?, ?, ?, ?, ?, 'order', 'Pesanan baru')");

            foreach ($order_items_data as $item) {
                // Insert Order Item
                $stmt_item->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $stmt_item->execute();

                // Update Stock
                $stmt_stock->bind_param("ii", $item['quantity'], $item['product_id']);
                $stmt_stock->execute();

                // Log Stock Change
                $old_stock = $item['current_stock'];
                $new_stock = $old_stock - $item['quantity'];
                $stmt_log->bind_param("iiiii", $item['product_id'], $order_id, $old_stock, $new_stock, $item['quantity']);
                $stmt_log->execute();
            }
        }

        $conn->commit();
        unset($_SESSION['cart']);
        flash('msg', 'Pesanan berhasil dibuat!', 'success');
        redirect('pages/pelanggan/orders.php');

    } catch (Exception $e) {
        $conn->rollback();
        flash('msg', 'Terjadi kesalahan: ' . $e->getMessage(), 'danger');
    }
}

include '../../includes/dashboard_sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h3>Keranjang Belanja</h3>
    </div>

    <?php if (empty($_SESSION['cart'])): ?>
        <p style="text-align: center; padding: 20px;">Keranjang Anda kosong. <a href="catalog.php" style="color: var(--primary);">Mulai Belanja</a></p>
    <?php else: ?>
        <form action="" method="POST">
            <?php foreach ($_SESSION['cart'] as $supplier_id => $items): 
                $supplier_name = $conn->query("SELECT name FROM users WHERE id = $supplier_id")->fetch_object()->name;
            ?>
                <div style="margin-bottom: 20px; border: 1px solid #eee; border-radius: 5px; overflow: hidden;">
                    <div style="background: #f8f9fa; padding: 10px 15px; font-weight: bold; border-bottom: 1px solid #eee;">
                        <i class="fas fa-store"></i> Supplier: <?php echo htmlspecialchars($supplier_name); ?>
                    </div>
                    <table class="table" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $subtotal = 0;
                            foreach ($items as $product_id => $qty): 
                                $prod = $conn->query("SELECT name, price, image FROM products WHERE id = $product_id")->fetch_assoc();
                                $line_total = $prod['price'] * $qty;
                                $subtotal += $line_total;
                            ?>
                            <tr>
                                <td style="display: flex; align-items: center; gap: 10px;">
                                    <?php if($prod['image']): ?>
                                        <img src="../../uploads/<?php echo $prod['image']; ?>" width="40" height="40" style="object-fit: cover; border-radius: 4px;">
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($prod['name']); ?>
                                </td>
                                <td><?php echo formatRupiah($prod['price']); ?></td>
                                <td><?php echo $qty; ?></td>
                                <td><?php echo formatRupiah($line_total); ?></td>
                                <td>
                                    <a href="cart.php?remove_supplier=<?php echo $supplier_id; ?>&remove_product=<?php echo $product_id; ?>" class="text-danger"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="text-align: right; font-weight: bold;">Subtotal Supplier:</td>
                                <td colspan="2" style="font-weight: bold; color: var(--accent);"><?php echo formatRupiah($subtotal); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endforeach; ?>
            
            <div style="text-align: right; margin-top: 20px;">
                <a href="catalog.php" class="btn btn-secondary">Lanjut Belanja</a>
                <button type="submit" name="checkout" class="btn btn-primary" onclick="return confirm('Proses semua pesanan?')">Checkout Semua</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include '../../includes/dashboard_footer.php'; ?>
