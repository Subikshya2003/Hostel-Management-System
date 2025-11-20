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
    // Check if floor column exists
    $check_sql = "SHOW COLUMNS FROM `rooms` LIKE 'floor'";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows == 0) {
        // Column doesn't exist, so add it
        $add_column_sql = "ALTER TABLE `rooms` ADD COLUMN `floor` VARCHAR(10) DEFAULT '1' AFTER `room_type`";
        if ($conn->query($add_column_sql) === TRUE) {
            echo "Success: Floor column has been added to the rooms table.<br>";
            
            // Update all existing rooms to set floor to '1'
            $update_sql = "UPDATE `rooms` SET `floor` = '1' WHERE `floor` IS NULL";
            if ($conn->query($update_sql) === TRUE) {
                echo "Success: All existing rooms have been updated with default floor value.<br>";
            } else {
                echo "Error updating rooms: " . $conn->error . "<br>";
            }
        } else {
            echo "Error adding floor column: " . $conn->error . "<br>";
        }
    } else {
        echo "Floor column already exists in the rooms table.<br>";
    }
    
    echo "<p>You can now <a href='user/available_rooms.php'>view available rooms</a> or return to the <a href='admin/dashboard.php'>admin dashboard</a>.</p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 