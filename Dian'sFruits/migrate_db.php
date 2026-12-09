<?php
require_once 'config/database.php';

// 1. Update Users Table Role ENUM
echo "Migrating 'users' table role...\n";
// First, extend ENUM to include 'pelanggan'
$sql = "ALTER TABLE users MODIFY COLUMN role ENUM('supplier', 'owner', 'pelanggan') NOT NULL";
if ($conn->query($sql) === TRUE) {
    echo "  - Added 'pelanggan' to ENUM.\n";
} else {
    die("  - Error modifying ENUM: " . $conn->error . "\n");
}

// Update existing records
$sql = "UPDATE users SET role = 'pelanggan' WHERE role = 'owner'";
if ($conn->query($sql) === TRUE) {
    echo "  - Updated role values from 'owner' to 'pelanggan'.\n";
} else {
    die("  - Error updating records: " . $conn->error . "\n");
}

// Remove 'owner' from ENUM
$sql = "ALTER TABLE users MODIFY COLUMN role ENUM('supplier', 'pelanggan') NOT NULL";
if ($conn->query($sql) === TRUE) {
    echo "  - Removed 'owner' from ENUM.\n";
} else {
    die("  - Error finalizing ENUM: " . $conn->error . "\n");
}

// 2. Update Orders Table Column
echo "Migrating 'orders' table column...\n";
// Check if we need to drop FK first. Let's try to just change the column.
// Note: In some MySQL versions, you might need to drop the FK first. 
// We will try to find the FK name just in case, but let's attempt the direct change first.
$sql = "ALTER TABLE orders CHANGE owner_id pelanggan_id INT(11) UNSIGNED NOT NULL";
if ($conn->query($sql) === TRUE) {
    echo "  - Renamed 'owner_id' to 'pelanggan_id'.\n";
} else {
    echo "  - Direct rename failed: " . $conn->error . "\n";
    echo "  - Attempting to drop FK first...\n";
    
    // Find FK name
    $result = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_NAME = 'orders' AND COLUMN_NAME = 'owner_id' AND TABLE_SCHEMA = DATABASE()");
    if ($result && $row = $result->fetch_assoc()) {
        $fk_name = $row['CONSTRAINT_NAME'];
        echo "  - Found FK: $fk_name\n";
        $conn->query("ALTER TABLE orders DROP FOREIGN KEY $fk_name");
        
        // Retry rename
        if ($conn->query($sql) === TRUE) {
            echo "  - Renamed 'owner_id' to 'pelanggan_id' (after dropping FK).\n";
            // Re-add FK
            $conn->query("ALTER TABLE orders ADD CONSTRAINT fk_orders_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users(id) ON DELETE CASCADE");
            echo "  - Re-added Foreign Key.\n";
        } else {
            die("  - Error renaming column: " . $conn->error . "\n");
        }
    } else {
        die("  - Could not find FK to drop. Manual intervention required.\n");
    }
}

echo "Migration completed successfully.\n";
?>
