<?php
require_once 'config/database.php';

// Add columns for Social Login
$alter_sql = [
    "ALTER TABLE users ADD COLUMN google_id VARCHAR(255) NULL AFTER role",
    "ALTER TABLE users ADD COLUMN facebook_id VARCHAR(255) NULL AFTER google_id",
    "ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER facebook_id"
];

foreach ($alter_sql as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Column added successfully: " . $sql . "\n";
    } else {
        // Ignore duplicate column error (1060)
        if ($conn->errno == 1060) {
            echo "Column already exists, skipping.\n";
        } else {
            echo "Error updating table: " . $conn->error . "\n";
        }
    }
}

// Ensure password is nullable for social login users (if they don't have a password initially)
// However, for security, we might keep it NOT NULL and generate a random one. 
// Let's modify it to allow NULL for flexibility, or we'll handle it in PHP.
// Ideally, users table should allow null password for OAuth users.
$modify_pass = "ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NULL";
if ($conn->query($modify_pass) === TRUE) {
    echo "Password column modified to allow NULL.\n";
} else {
    echo "Error modifying password column: " . $conn->error . "\n";
}

echo "Database schema updated for Social Login.\n";
?>
