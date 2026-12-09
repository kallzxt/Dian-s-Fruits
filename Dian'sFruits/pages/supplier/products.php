<?php
require_once '../../config/database.php';
requireRole('supplier');

$supplier_id = $_SESSION['user_id'];

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND supplier_id = ?");
    $stmt->bind_param("ii", $id, $supplier_id);
    if ($stmt->execute()) {
        flash('msg', 'Produk berhasil dihapus.', 'success');
    } else {
        flash('msg', 'Gagal menghapus produk.', 'danger');
    }
    redirect('pages/supplier/products.php');
}

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    
    // Image Upload Logic (Improved)
    $image = '';
    $upload_ok = true;
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../../uploads/";
        
        // Check dir
        if (!file_exists($target_dir)) {
             mkdir($target_dir, 0777, true);
        }
        
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg'];
        $file_tmp = $_FILES['image']['tmp_name'];
        $filesize = $_FILES['image']['size'];
        
        // Validate MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        if ($filesize > 2 * 1024 * 1024) {
             $upload_ok = false;
             flash('msg', 'Ukuran file terlalu besar (Maks 2MB).', 'danger');
        } elseif (!in_array($mime, $allowed_mimes)) {
             $upload_ok = false;
             flash('msg', 'Format file tidak valid (Hanya JPG/PNG).', 'danger');
        }
        
        if ($upload_ok) {
            $file_name = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", basename($_FILES["image"]["name"]));
            $target_file = $target_dir . $file_name;
            if (move_uploaded_file($file_tmp, $target_file)) {
                $image = $file_name;
            } else {
                $upload_ok = false;
                flash('msg', 'Gagal memindahkan file upload.', 'danger');
            }
        }
    }
    
    if ($upload_ok) {
        $stmt = $conn->prepare("INSERT INTO products (supplier_id, name, price, stock, category, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isdisss", $supplier_id, $name, $price, $stock, $category, $description, $image);
            if ($stmt->execute()) {
                flash('msg', 'Produk berhasil ditambahkan.', 'success');
            } else {
                flash('msg', 'Gagal menambah produk: ' . $stmt->error, 'danger');
            }
        } else {
            flash('msg', 'Database Error: ' . $conn->error, 'danger');
        }
    }
    redirect('pages/supplier/products.php');
}

// Get Products
$result = $conn->query("SELECT * FROM products WHERE supplier_id = $supplier_id ORDER BY created_at DESC");

include '../../includes/dashboard_sidebar.php';
?>

<div class="card" style="border:none; box-shadow:none; background:transparent;">
    <div class="card-header" style="background:transparent; border-bottom:none; padding-left:0; padding-right:0;">
        <h3>Kelola Produk</h3>
        <button onclick="document.getElementById('addProductForm').style.display='block'" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Produk
        </button>
    </div>
    
    <!-- Add Product Form (Hidden by default) -->
    <div id="addProductForm" style="display: none; margin-bottom: 20px; padding: 25px; background: #fff; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <h4 style="margin-bottom: 20px;">Tambah Produk Baru</h4>
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nama Produk</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="row" style="display: flex; gap: 20px;">
                <div class="form-group" style="flex:1;">
                    <label>Harga (Rp)</label>
                    <input type="number" name="price" class="form-control" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>Stok (kg/box)</label>
                    <input type="number" name="stock" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="category" class="form-control" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="Buah Lokal">Buah Lokal</option>
                    <option value="Buah Impor">Buah Impor</option>
                    <option value="Buah Organik">Buah Organik</option>
                    <option value="Buah Potong">Buah Potong</option>
                    <option value="Parcel Buah">Parcel Buah</option>
                </select>
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Gambar Produk</label>
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div style="margin-top: 20px;">
                <button type="submit" name="add_product" class="btn btn-primary">Simpan</button>
                <button type="button" onclick="document.getElementById('addProductForm').style.display='none'" class="btn btn-secondary">Batal</button>
            </div>
        </form>
    </div>

    <div style="overflow-x: auto; background: white; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <table class="table-modern">
            <thead>
                <tr>
                    <th>Gambar</th>
                    <th>Nama</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <img src="<?php echo getProductImage($row['image']); ?>" width="50" height="50" style="object-fit: cover; border-radius: 5px; border: 1px solid #eee;">
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($row['name']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($row['category'] ?? '-'); ?></small>
                        </td>
                        <td><?php echo formatRupiah($row['price']); ?></td>
                        <td><?php echo $row['stock']; ?></td>
                        <td>
                            <a href="edit_product.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                            <a href="products.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus?')" class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">Belum ada produk.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../../includes/dashboard_footer.php'; ?>
