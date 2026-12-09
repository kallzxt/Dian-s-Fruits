<?php
require_once '../../config/database.php';
requireRole('pelanggan');

// Add to Cart Logic
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $supplier_id = $_POST['supplier_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Structure: $_SESSION['cart'][supplier_id][product_id] = quantity
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (!isset($_SESSION['cart'][$supplier_id])) {
        $_SESSION['cart'][$supplier_id] = [];
    }
    
    if (isset($_SESSION['cart'][$supplier_id][$product_id])) {
        $_SESSION['cart'][$supplier_id][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$supplier_id][$product_id] = $quantity;
    }
    
    flash('msg', 'Produk ditambahkan ke keranjang.', 'success');
    redirect('pages/pelanggan/catalog.php');
}

// Get Products
$query = "SELECT p.*, u.name as supplier_name 
          FROM products p 
          JOIN users u ON p.supplier_id = u.id 
          ORDER BY p.created_at DESC";
$products = $conn->query($query);

include '../../includes/dashboard_sidebar.php';
?>

<div class="row">
    <div class="col-12" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Katalog Buah Segar</h2>
        <a href="cart.php" class="btn btn-primary">
            <i class="fas fa-shopping-cart"></i> Lihat Keranjang
            <?php 
                $count = 0;
                if(isset($_SESSION['cart'])) {
                    foreach($_SESSION['cart'] as $s_cart) {
                        $count += count($s_cart);
                    }
                }
                if($count > 0) echo "($count)";
            ?>
        </a>
    </div>
</div>

<div class="product-grid">
    <?php if ($products->num_rows > 0): ?>
        <?php while($row = $products->fetch_assoc()): ?>
            <div class="product-card">
                <div style="height: 200px; background: #eee; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                    <img src="<?php echo getProductImage($row['image']); ?>" class="product-img" alt="<?php echo htmlspecialchars($row['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div class="product-body">
                    <div class="product-title"><?php echo htmlspecialchars($row['name']); ?></div>
                    <div style="font-size: 0.9rem; color: #777; margin-bottom: 5px;">
                        <i class="fas fa-store"></i> <?php echo htmlspecialchars($row['supplier_name']); ?>
                    </div>
                    <div class="product-price"><?php echo formatRupiah($row['price']); ?> / box</div>
                    <p style="font-size: 0.9rem; color: #555; margin-bottom: 10px; height: 40px; overflow: hidden;">
                        <?php echo htmlspecialchars($row['description']); ?>
                    </p>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.85rem;">Stok: <strong><?php echo $row['stock']; ?></strong></span>
                    </div>
                    
                    <form action="" method="POST" style="margin-top: 15px; display: flex; gap: 5px;">
                        <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                        <input type="hidden" name="supplier_id" value="<?php echo $row['supplier_id']; ?>">
                        <input type="number" name="quantity" value="1" min="1" max="<?php echo $row['stock']; ?>" class="form-control" style="width: 70px; padding: 5px;">
                        <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm" style="flex: 1;">
                            <i class="fas fa-cart-plus"></i> Beli
                        </button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <p>Belum ada produk yang tersedia.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/dashboard_footer.php'; ?>