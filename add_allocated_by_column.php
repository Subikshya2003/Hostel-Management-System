<?php
// Database configuration
require_once 'db_connection.php';

// Check if user is accessing directly or from admin
session_start();
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// If accessed via URL, require admin
if (!isset($_GET['run']) && !$is_admin) {
    echo "Access denied. Only administrators can run this script.";
    exit();
}

try {
    // Check if allocated_by column exists
    $check_sql = "SHOW COLUMNS FROM `room_allocations` LIKE 'allocated_by'";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows == 0) {
        // Column doesn't exist, so add it
        $add_column_sql = "ALTER TABLE `room_allocations` ADD COLUMN `allocated_by` INT(11) DEFAULT NULL AFTER `status`, ADD FOREIGN KEY (`allocated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL";
        if ($conn->query($add_column_sql) === TRUE) {
            echo "Success: allocated_by column has been added to the room_allocations table.<br>";
        } else {
            echo "Error adding allocated_by column: " . $conn->error . "<br>";
        }
    } else {
        echo "allocated_by column already exists in the room_allocations table.<br>";
    }
    
    echo "<p>You can now <a href='admin/room_requests.php'>manage room requests</a> or return to the <a href='admin/dashboard.php'>admin dashboard</a>.</p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 