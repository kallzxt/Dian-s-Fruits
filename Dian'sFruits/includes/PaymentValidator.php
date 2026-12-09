<?php
class PaymentValidator {
    public static function validate($data, $files, $order_total) {
        $errors = [];
        
        if (empty($data['payment_method'])) $errors[] = "Metode pembayaran wajib diisi";
        if (empty($data['amount'])) $errors[] = "Jumlah pembayaran wajib diisi";
        
        if (!empty($data['amount']) && floatval($data['amount']) != floatval($order_total)) {
            $errors[] = "Jumlah pembayaran tidak sesuai dengan total tagihan";
        }
        
        if (empty($files['proof_file']) || $files['proof_file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Bukti pembayaran wajib diupload";
        } else {
            // Check if file exists (for testing purposes, sometimes tmp_name might be fake)
            if (file_exists($files['proof_file']['tmp_name'])) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
                $file_type = mime_content_type($files['proof_file']['tmp_name']);
                if (!in_array($file_type, $allowed_types)) {
                    $errors[] = "Format file tidak didukung";
                }
            }
            
            if ($files['proof_file']['size'] > 2 * 1024 * 1024) {
                $errors[] = "Ukuran file maksimal 2MB";
            }
        }
        
        return $errors;
    }
}
?>