<?php
require_once '../../config/database.php';
requireRole('pelanggan');

$pelanggan_id = $_SESSION['user_id'];

if (!isset($_GET['order_id'])) {
    flash('msg', 'ID Pesanan tidak valid.', 'danger');
    redirect('pages/pelanggan/orders.php');
}

$order_id = $_GET['order_id'];
$query = "SELECT * FROM orders WHERE id = ? AND pelanggan_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $pelanggan_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    flash('msg', 'Pesanan tidak ditemukan.', 'danger');
    redirect('pages/pelanggan/orders.php');
}

if ($order['payment_status'] == 'paid') {
    flash('msg', 'Pesanan ini sudah dibayar.', 'info');
    redirect('pages/pelanggan/orders.php');
}

// Handle Payment Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        flash('msg', 'Invalid CSRF Token.', 'danger');
        redirect('pages/pelanggan/payment.php?order_id=' . $order_id);
    }

    $payment_method = $_POST['payment_method'];
    $account_number = $_POST['account_number'];
    $amount = $_POST['amount'];
    
    // Validation
    $errors = [];
    
    // Validate Account Number Format
    if (in_array($payment_method, ['DANA', 'GoPay', 'OVO'])) {
        // E-Wallet should be phone number (numeric, 10-14 digits)
        if (!preg_match('/^[0-9]{10,14}$/', $account_number)) {
            $errors[] = "Nomor E-Wallet harus berupa angka 10-14 digit.";
        }
    } elseif (strpos($payment_method, 'Transfer Bank') !== false) {
        // Bank Account should be numeric (mostly)
        if (!preg_match('/^[0-9]+$/', $account_number)) {
            $errors[] = "Nomor Rekening Bank harus berupa angka.";
        }
    }

    if ($amount != $order['total_amount']) {
        $errors[] = "Jumlah pembayaran harus sesuai dengan total tagihan (" . formatRupiah($order['total_amount']) . ").";
    }

    if (!is_numeric($amount)) {
        $errors[] = "Format jumlah tidak valid.";
    }

    // File Upload
    $proof_file = '';
    if (isset($_FILES['proof_file'])) {
        if ($_FILES['proof_file']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
            $filename = $_FILES['proof_file']['name'];
            $filetype = $_FILES['proof_file']['type'];
            $filesize = $_FILES['proof_file']['size'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $errors[] = "Format file tidak diizinkan. Gunakan JPG, PNG, atau PDF.";
            }
            
            if ($filesize > 2 * 1024 * 1024) { // 2MB
                $errors[] = "Ukuran file terlalu besar (Maks 2MB).";
            }

            if (empty($errors)) {
                $upload_dir = '../../uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (!is_writable($upload_dir)) {
                     $errors[] = "Server Error: Folder uploads tidak dapat ditulis.";
                } else {
                    $new_filename = 'PROOF_' . time() . '_' . rand(100,999) . '.' . $ext;
                    $destination = $upload_dir . $new_filename;
                    if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $destination)) {
                        $proof_file = $new_filename;
                    } else {
                        $errors[] = "Gagal mengupload file bukti. Silakan coba lagi.";
                    }
                }
            }
        } elseif ($_FILES['proof_file']['error'] != UPLOAD_ERR_NO_FILE) {
             // Handle specific upload errors
             switch ($_FILES['proof_file']['error']) {
                 case UPLOAD_ERR_INI_SIZE:
                 case UPLOAD_ERR_FORM_SIZE:
                     $errors[] = "Ukuran file terlalu besar (melebihi batas server).";
                     break;
                 case UPLOAD_ERR_PARTIAL:
                     $errors[] = "File hanya terupload sebagian. Silakan ulangi.";
                     break;
                 case UPLOAD_ERR_NO_TMP_DIR:
                     $errors[] = "Server Error: Folder temporary hilang.";
                     break;
                 case UPLOAD_ERR_CANT_WRITE:
                     $errors[] = "Server Error: Gagal menulis ke disk.";
                     break;
                 default:
                     $errors[] = "Terjadi kesalahan saat upload file (Code: " . $_FILES['proof_file']['error'] . ")";
             }
        } else {
             $errors[] = "Bukti transfer wajib diupload.";
        }
    } else {
        $errors[] = "Bukti transfer wajib diupload.";
    }

    if (empty($errors)) {
        // Encrypt Account Number
        $encrypted_acc = encryptData($account_number);

        $conn->begin_transaction();
        try {
            // Insert Payment
            $stmt_pay = $conn->prepare("INSERT INTO payments (order_id, payment_method, account_number, amount, proof_file) VALUES (?, ?, ?, ?, ?)");
            $stmt_pay->bind_param("issds", $order_id, $payment_method, $encrypted_acc, $amount, $proof_file);
            
            if ($stmt_pay->execute()) {
                // Update Order Status to 'payment_verified' (waiting for admin/supplier verification actually, but let's assume 'pending' verification process)
                // But per requirement "Modul Pelacakan", status flow is: Pesanan Diterima -> Pembayaran Diverifikasi
                // So for now, we don't change order status to 'payment_verified' yet, maybe just 'pending' but with payment data attached.
                // The supplier will verify it.
                
                $conn->commit();
                flash('msg', 'Pembayaran berhasil dikirim. Menunggu verifikasi supplier.', 'success');
                redirect('pages/pelanggan/track.php?order_code=' . $order['order_code']);
            } else {
                throw new Exception("Gagal menyimpan data pembayaran.");
            }
        } catch (Exception $e) {
            $conn->rollback();
            // Delete uploaded file if DB insert fails
            if (!empty($proof_file) && file_exists('../../uploads/' . $proof_file)) {
                unlink('../../uploads/' . $proof_file);
            }
            flash('msg', 'Terjadi kesalahan: ' . $e->getMessage(), 'danger');
        }
    } else {
        flash('msg', implode('<br>', $errors), 'danger');
    }
}

include '../../includes/dashboard_sidebar.php';
?>

<div class="row">
    <div class="col-12">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <div class="card-header">
                <h3>Pembayaran Pesanan #<?php echo $order['order_code']; ?></h3>
            </div>
            
            <div style="padding: 15px; background: #f8f9fa; border-bottom: 1px solid #eee; margin-bottom: 20px;">
                <p>Total Tagihan: <strong style="color: var(--accent); font-size: 1.2rem;"><?php echo formatRupiah($order['total_amount']); ?></strong></p>
                <div id="destination-info" style="margin-top: 10px; padding: 10px; background: #e9ecef; border-radius: 5px;">
                    <!-- Content populated by JS -->
                </div>
            </div>

            <form action="" method="POST" enctype="multipart/form-data" id="payment-form">
                <?php echo csrfField(); ?>
                
                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <select name="payment_method" id="payment_method" class="form-control" required onchange="updateDestination()">
                        <option value="">-- Pilih Metode --</option>
                        <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                        <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                        <option value="DANA">DANA</option>
                        <option value="GoPay">GoPay</option>
                        <option value="OVO">OVO</option>
                        <option value="Kartu Kredit">Kartu Kredit</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nomor Rekening / Kartu / E-Wallet Pengirim</label>
                    <input type="text" name="account_number" id="account_number" class="form-control" placeholder="Contoh: 1234567890" required>
                    <small style="color: #888;">Data ini akan dienkripsi untuk keamanan.</small>
                </div>

                <div class="form-group">
                    <label>Jumlah Transfer</label>
                    <input type="number" name="amount" class="form-control" value="<?php echo $order['total_amount']; ?>" readonly required>
                    <small style="color: #888;">Pastikan jumlah transfer sesuai hingga digit terakhir.</small>
                </div>

                <div class="form-group">
                    <label>Bukti Transfer (JPG, PNG, PDF)</label>
                    <input type="file" name="proof_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Kirim Bukti Pembayaran</button>
                <br><br>
                <a href="orders.php" class="btn btn-secondary" style="width: 100%;">Batal</a>
            </form>
        </div>
    </div>
</div>

<script>
    // Payment Configuration
    const PAYMENT_CONFIG = {
        DEFAULT_EWALLET_NUMBER: '082325745017',
        DEFAULT_EWALLET_NAME: "Dian's Fruits",
        BANK_ACCOUNTS: {
            'Transfer Bank BCA': { number: '123-456-7890', name: "Dian's Fruits" },
            'Transfer Bank Mandiri': { number: '100-000-123-456', name: "Dian's Fruits" }
        }
    };

    function updateDestination() {
        const method = document.getElementById('payment_method').value;
        const destInfo = document.getElementById('destination-info');
        
        if (!method) {
            destInfo.style.display = 'none';
            return;
        }

        destInfo.style.display = 'block';
        let html = '';

        if (['DANA', 'GoPay', 'OVO'].includes(method)) {
            // E-Wallet Default Flow
            html = `
                <strong style="color: #28a745;"><i class="fas fa-mobile-alt"></i> Transfer ke ${method}</strong><br>
                Nomor: <strong>${PAYMENT_CONFIG.DEFAULT_EWALLET_NUMBER}</strong><br>
                Atas Nama: ${PAYMENT_CONFIG.DEFAULT_EWALLET_NAME}
            `;
        } else if (method.includes('Transfer Bank')) {
            // Bank Transfer Flow
            const bank = PAYMENT_CONFIG.BANK_ACCOUNTS[method];
            html = `
                <strong style="color: #007bff;"><i class="fas fa-university"></i> Transfer ke ${method}</strong><br>
                Nomor: <strong>${bank.number}</strong><br>
                Atas Nama: ${bank.name}<br>
                <div class="alert alert-warning" style="font-size: 0.8rem; margin-top: 5px; padding: 5px;">
                    <i class="fas fa-exclamation-triangle"></i> PENTING: Jangan transfer ke nomor E-Wallet (${PAYMENT_CONFIG.DEFAULT_EWALLET_NUMBER}) untuk transaksi bank!
                </div>
            `;
        } else if (method === 'Kartu Kredit') {
            html = 'Silakan lanjutkan. Pembayaran akan diproses via Payment Gateway (Simulasi).';
        }

        destInfo.innerHTML = html;
    }

    // Initialize
    updateDestination();
</script>

</main>
</div>
<script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
</body>
</html>
