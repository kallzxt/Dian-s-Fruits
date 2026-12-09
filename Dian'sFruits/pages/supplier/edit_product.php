<?php
require_once '../../config/database.php';
requireRole('supplier');

$supplier_id = $_SESSION['user_id'];
$id = $_GET['id'] ?? 0;

// Fetch Product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND supplier_id = ?");
$stmt->bind_param("ii", $id, $supplier_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    flash('msg', 'Produk tidak ditemukan atau Anda tidak memiliki akses.', 'danger');
    redirect('pages/supplier/products.php');
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    
    // Validate
    if (empty($name) || empty($price) || empty($stock)) {
        flash('msg', 'Harap isi semua field wajib.', 'danger');
    } else {
        // Image Upload Logic
        $upload_ok = true;
        $error_msg = "";
        $image = $product['image']; // Keep old image by default

        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../../uploads/";
            
            // 1. Check Directory
            if (!file_exists($target_dir)) {
                if (!mkdir($target_dir, 0777, true)) {
                    $upload_ok = false;
                    $error_msg = "Gagal membuat direktori upload.";
                }
            }
            
            if ($upload_ok && !is_writable($target_dir)) {
                $upload_ok = false;
                $error_msg = "Direktori upload tidak memiliki izin tulis.";
            }

            // 2. Validate File
            if ($upload_ok) {
                $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg'];
                $file_tmp = $_FILES['image']['tmp_name'];
                $filesize = $_FILES['image']['size'];
                
                // Secure MIME check
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file_tmp);
                finfo_close($finfo);

                if ($filesize > 2 * 1024 * 1024) { // 2MB
                    $upload_ok = false;
                    $error_msg = "Ukuran file terlalu besar (Maks 2MB).";
                } elseif (!in_array($mime, $allowed_mimes)) {
                    $upload_ok = false;
                    $error_msg = "Format file tidak valid (Hanya JPG/PNG). Terdeteksi: $mime";
                }
            }
            
            // 3. Move File
            if ($upload_ok) {
                $filename = $_FILES['image']['name'];
                // Sanitize filename
                $new_filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", basename($filename));
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    // Delete old image if exists
                    if ($product['image'] && file_exists($target_dir . $product['image'])) {
                        unlink($target_dir . $product['image']);
                    }
                    $image = $new_filename;
                } else {
                    $upload_ok = false;
                    $error_msg = "Gagal memindahkan file ke server.";
                }
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {
             // Handle partial uploads or other PHP upload errors
             $upload_ok = false;
             $error_msg = "Error upload file (Code: " . $_FILES['image']['error'] . ")";
        }

        if (!$upload_ok) {
            flash('msg', $error_msg, 'danger');
        } else {
            // Update DB
            $update_stmt = $conn->prepare("UPDATE products SET name=?, price=?, stock=?, category=?, description=?, image=? WHERE id=? AND supplier_id=?");
            
            if ($update_stmt === false) {
                // Handle prepare error gracefully
                flash('msg', 'Database Error: ' . $conn->error, 'danger');
            } else {
                $update_stmt->bind_param("sdisssii", $name, $price, $stock, $category, $description, $image, $id, $supplier_id);
                
                if ($update_stmt->execute()) {
                    flash('msg', 'Produk berhasil diperbarui.', 'success');
                    redirect('pages/supplier/products.php');
                } else {
                    flash('msg', 'Gagal memperbarui produk: ' . $update_stmt->error, 'danger');
                }
            }
        }
    }
}

include '../../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>Edit Produk</h3>
        <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
    
    <div class="card-body">
        <?php echo flash('msg'); ?>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nama Produk <span style="color:red">*</span></label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required>
            </div>
            
            <div class="row" style="display: flex; gap: 20px;">
                <div class="form-group" style="flex: 1;">
                    <label>Harga (Rp) <span style="color:red">*</span></label>
                    <input type="number" name="price" class="form-control" value="<?php echo $product['price']; ?>" required>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label>Stok (kg/box) <span style="color:red">*</span></label>
                    <input type="number" name="stock" class="form-control" value="<?php echo $product['stock']; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <select name="category" class="form-control">
                    <option value="">-- Pilih Kategori --</option>
                    <option value="Buah Lokal" <?php echo ($product['category'] == 'Buah Lokal') ? 'selected' : ''; ?>>Buah Lokal</option>
                    <option value="Buah Impor" <?php echo ($product['category'] == 'Buah Impor') ? 'selected' : ''; ?>>Buah Impor</option>
                    <option value="Buah Organik" <?php echo ($product['category'] == 'Buah Organik') ? 'selected' : ''; ?>>Buah Organik</option>
                    <option value="Buah Potong" <?php echo ($product['category'] == 'Buah Potong') ? 'selected' : ''; ?>>Buah Potong</option>
                    <option value="Parcel Buah" <?php echo ($product['category'] == 'Parcel Buah') ? 'selected' : ''; ?>>Parcel Buah</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Gambar Produk</label>
                <div style="margin-bottom: 10px;">
                    <img src="<?php echo getProductImage($product['image']); ?>" alt="Current Image" style="max-width: 150px; border-radius: 8px; border: 1px solid #ddd; padding: 5px;">
                    <p class="text-muted" style="font-size: 0.8rem;">Gambar saat ini</p>
                </div>
                <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(this)">
                <small class="text-muted">Biarkan kosong jika tidak ingin mengubah gambar</small>

                <div id="imagePreview" style="margin-top: 10px; display: none;">
                     <img id="preview" src="#" alt="Preview" style="max-width: 150px; border-radius: 8px;">
                     <p class="text-muted" style="font-size: 0.8rem;">Preview gambar baru</p>
                </div>
            </div>
            
            <div style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="submit" name="update_product" class="btn btn-primary" onclick="return confirm('Simpan perubahan pada produk ini?')">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
                <a href="products.php" class="btn btn-secondary">Batal</a>
                <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn btn-danger" style="margin-left: auto;" onclick="return confirm('Yakin ingin menghapus produk ini selamanya?')">
                    <i class="fas fa-trash"></i> Hapus Produk
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(input) {
    var preview = document.getElementById('preview');
    var previewDiv = document.getElementById('imagePreview');
    
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            previewDiv.style.display = 'block';
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        previewDiv.style.display = 'none';
    }
}
</script>

<?php include '../../includes/dashboard_footer.php'; ?>