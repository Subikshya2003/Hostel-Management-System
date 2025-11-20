<?php
session_start();
require_once '../db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

// Show database update message for error handling
$show_db_update_message = false;
try {
    // Check if floor column exists in rooms table
    $check_column_sql = "SHOW COLUMNS FROM `rooms` LIKE 'floor'";
    $result = $conn->query($check_column_sql);
    if ($result->num_rows == 0) {
        $show_db_update_message = true;
    }
} catch (Exception $e) {
    // If there's an error, show database update message
    $show_db_update_message = true;
}

// Get statistics from database
// Total students
$stmt = $conn->query("SELECT COUNT(*) as total FROM students");
$total_students = $stmt->fetch_assoc()['total'];

// Total rooms
$stmt = $conn->query("SELECT COUNT(*) as total FROM rooms");
$total_rooms = $stmt->fetch_assoc()['total'];

// Available rooms
$stmt = $conn->query("SELECT COUNT(*) as total FROM rooms WHERE availability = 1");
$available_rooms = $stmt->fetch_assoc()['total'];

// Total maintenance requests
$stmt = $conn->query("SELECT COUNT(*) as total FROM maintenance_requests");
$total_requests = $stmt->fetch_assoc()['total'];

// Pending maintenance requests
$stmt = $conn->query("SELECT COUNT(*) as total FROM maintenance_requests WHERE status = 'pending'");
$pending_maintenance = $stmt->fetch_assoc()['total'];

// Recent allocations
$stmt = $conn->prepare("
    SELECT ra.id, s.full_name, r.room_number, ra.allocation_date
    FROM room_allocations ra
    JOIN students s ON ra.student_id = s.id
    JOIN rooms r ON ra.room_id = r.id
    WHERE ra.status = 'active'
    ORDER BY ra.allocation_date DESC
    LIMIT 5
");
$stmt->execute();
$recent_allocations = $stmt->get_result();

// Recent payments
$stmt = $conn->prepare("
    SELECT fp.id, s.full_name, fp.amount, fp.payment_date, fp.status
    FROM fee_payments fp
    JOIN students s ON fp.student_id = s.id
    ORDER BY fp.payment_date DESC
    LIMIT 5
");
$stmt->execute();
$recent_payments = $stmt->get_result();

// Recent maintenance requests
$stmt = $conn->prepare("
    SELECT mr.id, s.full_name, r.room_number, mr.issue_description, mr.status, mr.request_date
    FROM maintenance_requests mr
    JOIN students s ON mr.student_id = s.id
    JOIN rooms r ON mr.room_id = r.id
    ORDER BY mr.request_date DESC
    LIMIT 5
");
$stmt->execute();
$recent_maintenance = $stmt->get_result();

// Pending room requests
$stmt = $conn->query("SELECT COUNT(*) as total FROM room_requests WHERE status = 'pending'");
$pending_requests = $stmt->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <!-- <link rel="stylesheet" href="css/home.css"> -->
    <!-- <link rel="stylesheet" href="css/auth.css"> -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .dashboard-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: #fff;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            flex: 1 1 calc(25% - 20px);
            min-width: 200px;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            margin: 10px 0;
            color: var(--primary-color);
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }

        .dashboard-card {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            padding: 20px;
        }
        
        .card-content {
            display: flex;
            align-items: center;
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right: 15px;
        }
        
        .card-icon i {
            font-size: 24px;
        }
        
        .card-info h3 {
            margin: 0;
            font-size: 28px;
        }
        
        .card-info p {
            margin: 5px 0 0;
            color: #6c757d;
        }
        
        .card-actions {
            margin-top: 15px;
            text-align: right;
        }
    </style>
</head>
<body>
    <header>
        <div class="navbar">
            <a href="../index.php" class="logo" style="font-family: 'Arial', sans-serif; font-weight: bold; font-size: 1.5rem;"><i class="fas fa-building"></i> SP Hostel</a>
            <div class="menu-toggle">
                <i class="fas fa-bars"></i>
            </div>
            <ul class="nav-links">
                <li><a href="../index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="students.php"><i class="fas fa-user-graduate"></i> Students</a></li>
                <li><a href="rooms.php"><i class="fas fa-door-open"></i> Rooms</a></li>
                <li><a href="allocations.php"><i class="fas fa-bed"></i> Allocations</a></li>
                <li><a href="room_requests.php"><i class="fas fa-envelope"></i> Room Requests</a></li>
                <li><a href="payments.php"><i class="fas fa-rupee-sign"></i> Payments</a></li>
                <li><a href="maintenance.php"><i class="fas fa-tools"></i> Maintenance</a></li>
                <li><a href="../logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <?php if($show_db_update_message): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Database Update Required:</strong> The system needs a database update to function properly.
                <a href="../add_floor_column.php?run=1" class="btn btn-primary btn-sm" style="margin-left: 10px;">Update Database Now</a>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-header" style="margin: 20px 0;">
            <h2>Admin Dashboard</h2>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <i class="fas fa-user-graduate" style="font-size: 40px; color: #3498db;"></i>
                <div class="stat-value"><?php echo $total_students; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-door-open" style="font-size: 40px; color: #2ecc71;"></i>
                <div class="stat-value"><?php echo $total_rooms; ?></div>
                <div class="stat-label">Total Rooms</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-bed" style="font-size: 40px; color: #f39c12;"></i>
                <div class="stat-value"><?php echo $available_rooms; ?></div>
                <div class="stat-label">Available Rooms</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-tools" style="font-size: 40px; color: #e74c3c;"></i>
                <div class="stat-value"><?php echo $pending_maintenance; ?></div>
                <div class="stat-label">Pending Maintenance</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-envelope" style="font-size: 40px; color: #9b59b6;"></i>
                <div class="stat-value"><?php echo $pending_requests; ?></div>
                <div class="stat-label">Pending Room Requests</div>
                <div style="margin-top: 10px;">
                    <a href="room_requests.php" class="btn btn-outline">Manage Requests</a>
                </div>
            </div>
        </div>

        <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -15px;">
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Allocations</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-container" style="max-height: 300px; overflow-y: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Room</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_allocations->num_rows > 0): ?>
                                        <?php while ($allocation = $recent_allocations->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($allocation['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($allocation['room_number']); ?></td>
                                                <td><?php echo date('d M Y', strtotime($allocation['allocation_date'])); ?></td>
                                                <td>
                                                    <a href="allocations.php?id=<?php echo $allocation['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center;">No recent allocations</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="text-align: right; margin-top: 10px;">
                            <a href="allocations.php" class="btn btn-primary" style="padding: 8px 15px;">View All</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Payments</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-container" style="max-height: 300px; overflow-y: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_payments->num_rows > 0): ?>
                                        <?php while ($payment = $recent_payments->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($payment['full_name']); ?></td>
                                                <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                                <td>
                                                    <?php if ($payment['status'] == 'paid'): ?>
                                                        <span style="color: var(--success-color);">Paid</span>
                                                    <?php elseif ($payment['status'] == 'pending'): ?>
                                                        <span style="color: var(--warning-color);">Pending</span>
                                                    <?php else: ?>
                                                        <span style="color: var(--danger-color);">Due</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center;">No recent payments</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="text-align: right; margin-top: 10px;">
                            <a href="payments.php" class="btn btn-primary" style="padding: 8px 15px;">View All</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 30px;">
            <div class="card-header">
                <h3>Recent Maintenance Requests</h3>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Room</th>
                                <th>Issue</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_maintenance->num_rows > 0): ?>
                                <?php while ($request = $recent_maintenance->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($request['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($request['room_number']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($request['issue_description'], 0, 30) . (strlen($request['issue_description']) > 30 ? '...' : '')); ?></td>
                                        <td><?php echo date('d M Y', strtotime($request['request_date'])); ?></td>
                                        <td>
                                            <?php if ($request['status'] == 'pending'): ?>
                                                <span style="color: var(--warning-color);">Pending</span>
                                            <?php elseif ($request['status'] == 'in_progress'): ?>
                                                <span style="color: var(--primary-color);">In Progress</span>
                                            <?php elseif ($request['status'] == 'completed'): ?>
                                                <span style="color: var(--success-color);">Completed</span>
                                            <?php else: ?>
                                                <span style="color: var(--danger-color);">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="maintenance.php?id=<?php echo $request['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">No maintenance requests</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div style="text-align: right; margin-top: 10px;">
                    <a href="maintenance.php" class="btn btn-primary" style="padding: 8px 15px;">View All</a>
                </div>
            </div>
        </div>
    </div>

    <footer style="background-color: #343a40; color: #fff; text-align: center; padding: 20px 0; margin-top: 40px;">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/modern.js"></script>
</body>
</html> 