<?php
session_start();
require_once '../db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check if user is not admin
if ($_SESSION['role'] === 'admin') {
    header("Location: ../admin/dashboard.php");
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];

// Get student ID and details
$stmt = $conn->prepare("
    SELECT s.*, u.username, u.email 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // No student profile found, redirect to complete profile page
    header("Location: complete_profile.php");
    exit();
}

$student = $result->fetch_assoc();
$student_id = $student['id'];
// In the dashboard.php file, add this query after getting the student info
$stmt = $conn->prepare("
    SELECT rr.id, rr.request_date, rr.status, rr.admin_response, rr.response_date,
           r.room_number, r.room_type
    FROM room_requests rr
    JOIN rooms r ON rr.room_id = r.id
    WHERE rr.student_id = ?
    ORDER BY rr.request_date DESC
    LIMIT 5
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$room_requests = $stmt->get_result();
// Get room allocation details
$stmt = $conn->prepare("
    SELECT ra.id as allocation_id, ra.allocation_date, 
           r.id as room_id, r.room_number, r.room_type, r.capacity, r.fee
    FROM room_allocations ra
    JOIN rooms r ON ra.room_id = r.id
    WHERE ra.student_id = ? AND ra.status = 'active'
    LIMIT 1
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$room_allocation = $result->fetch_assoc();

// Get payment information
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
        SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
        COUNT(*) as total_payments,
        MAX(payment_date) as last_payment_date
    FROM fee_payments
    WHERE student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$payment_stats = $stmt->get_result()->fetch_assoc();

// Get maintenance request stats
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_requests,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests
    FROM maintenance_requests
    WHERE student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$maintenance_stats = $stmt->get_result()->fetch_assoc();

// Calculate monthly fee and dues
$monthly_fee = $room_allocation ? $room_allocation['fee'] : 0;
$total_paid = $payment_stats['total_paid'] ?? 0;
$total_pending = $payment_stats['total_pending'] ?? 0;

// Calculate outstanding dues if room is allocated
$outstanding_dues = 0;
if ($room_allocation) {
    $allocation_date = new DateTime($room_allocation['allocation_date']);
    $today = new DateTime();
    $interval = $allocation_date->diff($today);
    $months_allocated = ($interval->y * 12) + $interval->m + 1; // +1 for current month
    $total_expected = $monthly_fee * $months_allocated;
    $outstanding_dues = $total_expected - $total_paid - $total_pending;
    if ($outstanding_dues < 0) $outstanding_dues = 0;
}

// Get recent notifications (last 5 maintenance updates or payment confirmations)
$stmt = $conn->prepare("
    (SELECT 'maintenance' as type, 
            CONCAT('Your maintenance request for ', r.room_number, ' is now ', mr.status) as message, 
            mr.request_date as date,
            CASE 
                WHEN mr.status = 'pending' THEN 'warning'
                WHEN mr.status = 'in_progress' THEN 'info'
                WHEN mr.status = 'completed' THEN 'success'
                ELSE 'danger'
            END as status_type
     FROM maintenance_requests mr
     JOIN rooms r ON mr.room_id = r.id
     WHERE mr.student_id = ?)
    UNION
    (SELECT 'payment' as type, 
            CONCAT('Payment of ₹', fp.amount, ' is ', fp.status) as message, 
            fp.payment_date as date,
            CASE 
                WHEN fp.status = 'paid' THEN 'success'
                WHEN fp.status = 'pending' THEN 'warning'
                ELSE 'danger'
            END as status_type
     FROM fee_payments fp
     WHERE fp.student_id = ?)
    ORDER BY date DESC
    LIMIT 5
");
$stmt->bind_param("ii", $student_id, $student_id);
$stmt->execute();
$notifications = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="../css/auth.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="room_status.php"><i class="fas fa-bed"></i> Room Status</a></li>
                <li><a href="available_rooms.php"><i class="fas fa-search"></i> Available Rooms</a></li>
                <li><a href="payments.php"><i class="fas fa-rupee-sign"></i> Payments</a></li>
                <li><a href="maintenance.php"><i class="fas fa-tools"></i> Maintenance</a></li>
                <!-- <li><a href="notices.php"><i class="fas fa-bell"></i> Notices</a></li> -->
                <li><a href="../logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <?php if(isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>

        <div class="page-header" style="margin: 20px 0;">
            <h2>Welcome, <?php echo htmlspecialchars($student['full_name']); ?>!</h2>
        </div>

  <!-- Add this in the second row where you have maintenance and notifications -->
<div class="col" style="flex: 0 0 60%; max-width: 60%; padding: 0 15px;">
    <div class="card">
        <div class="card-header">
            <h3>My Room Requests</h3>
        </div>
        <div class="card-body">
            <?php if ($room_requests->num_rows > 0): ?>
                <ul style="list-style: none; padding: 0;">
                    <?php while ($request = $room_requests->fetch_assoc()): ?>
                        <li style="padding: 12px; border-bottom: 1px solid #eee;">
                            <div style="display: flex; justify-content: space-between;">
                                <div>
                                    <strong>Room <?php echo htmlspecialchars($request['room_number']); ?></strong>
                                    (<?php echo ucfirst(htmlspecialchars($request['room_type'])); ?>)
                                </div>
                                <span style="
                                    display: inline-block;
                                    padding: 4px 8px;
                                    border-radius: 4px;
                                    font-size: 12px;
                                    background-color: <?php 
                                        echo $request['status'] == 'approved' ? '#d4edda' : 
                                            ($request['status'] == 'pending' ? '#fff3cd' : '#f8d7da'); 
                                    ?>;
                                    color: <?php 
                                        echo $request['status'] == 'approved' ? '#155724' : 
                                            ($request['status'] == 'pending' ? '#856404' : '#721c24'); 
                                    ?>;
                                ">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </div>
                            <div style="font-size: 12px; color: var(--gray-color); margin-top: 5px;">
                                Requested on <?php echo date('d M Y', strtotime($request['request_date'])); ?>
                            </div>
                            
                            <?php if (!empty($request['admin_response'])): ?>
                                <div style="margin-top: 10px; padding: 10px; background-color: #f8f9fa; border-radius: 5px;">
                                    <div style="font-weight: bold; margin-bottom: 5px;">Admin Response:</div>
                                    <?php echo nl2br(htmlspecialchars($request['admin_response'])); ?>
                                    <?php if ($request['response_date']): ?>
                                        <div style="font-size: 12px; color: var(--gray-color); margin-top: 5px;">
                                            Responded on <?php echo date('d M Y', strtotime($request['response_date'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endwhile; ?>
                </ul>
                <!--<div style="margin-top: 15px;">
                    <a href="room_requests.php" class="btn btn-primary">View All Requests</a>
                </div> !-->
            <?php else: ?>
                <div style="text-align: center; padding: 20px;">
                    <p>No room requests found</p>
                    <a href="available_rooms.php" class="btn btn-primary">Request a Room</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
        <div class="row" style="display: flex; flex-wrap: wrap; margin: 20px -15px 0;">

        <!-- Personal Information -->
        <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -15px;">
            <div class="col" style="flex: 0 0 33.333%; max-width: 33.333%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Personal Information</h3>
                    </div>
                    <div class="card-body">
                        <div style="text-align: center; margin-bottom: 20px;">
                            <div style="width: 100px; height: 100px; margin: 0 auto; border-radius: 50%; background-color: var(--primary-light); display: flex; justify-content: center; align-items: center;">
                                <i class="fas fa-user" style="font-size: 40px; color: var(--primary-color);"></i>
                            </div>
                            <h3 style="margin-top: 10px;"><?php echo htmlspecialchars($student['full_name']); ?></h3>
                            <p style="color: var(--gray-color);"><?php echo htmlspecialchars($student['username']); ?></p>
                        </div>
                        
                        <table class="table">
                            <tr>
                                <th><i class="fas fa-envelope"></i> Email:</th>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                            </tr>
                            <tr>
                                <th><i class="fas fa-phone"></i> Contact:</th>
                                <td><?php echo htmlspecialchars($student['contact_number']); ?></td>
                            </tr>
                            <tr>
                                <th><i class="fas fa-map-marker-alt"></i> Address:</th>
                                <td><?php echo htmlspecialchars($student['address']); ?></td>
                            </tr>
                            <tr>
                                <th><i class="fas fa-user-friends"></i> Guardian:</th>
                                <td><?php echo htmlspecialchars($student['guardian_name']); ?></td>
                            </tr>
                            <tr>
                                <th><i class="fas fa-phone-alt"></i> Guardian Contact:</th>
                                <td><?php echo htmlspecialchars($student['guardian_contact']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Room Information -->
            <div class="col" style="flex: 0 0 33.333%; max-width: 33.333%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Room Information</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($room_allocation): ?>
                            <div style="text-align: center; margin-bottom: 20px;">
                                <div style="font-size: 48px; font-weight: bold; color: var(--primary-color);">
                                    <?php echo htmlspecialchars($room_allocation['room_number']); ?>
                                </div>
                                <div style="font-size: 18px; color: #6c757d;"><?php echo ucfirst(htmlspecialchars($room_allocation['room_type'])); ?> Room</div>
                            </div>
                            
                            <table class="table">
                                <tr>
                                    <th><i class="fas fa-users"></i> Capacity:</th>
                                    <td><?php echo $room_allocation['capacity']; ?> Person<?php echo $room_allocation['capacity'] > 1 ? 's' : ''; ?></td>
                                </tr>
                                <tr>
                                    <th><i class="fas fa-money-bill-alt"></i> Monthly Fee:</th>
                                    <td>₹<?php echo number_format($room_allocation['fee'], 2); ?></td>
                                </tr>
                                <tr>
                                    <th><i class="fas fa-calendar-check"></i> Allocation Date:</th>
                                    <td><?php echo date('d M Y', strtotime($room_allocation['allocation_date'])); ?></td>
                                </tr>
                            </table>
                            
                            <div style="margin-top: 20px;">
                                <a href="room_status.php" class="btn btn-primary" style="width: 100%;">View Room Details</a>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; padding: 30px 0;">
                                <i class="fas fa-bed" style="font-size: 48px; color: #6c757d;"></i>
                                <p style="margin-top: 15px;">No room allocated yet.</p>
                                <div style="margin-top: 20px;">
                                    <a href="available_rooms.php" class="btn btn-primary" style="width: 100%;">Browse Available Rooms</a>
                                </div>
                            </div>
                            
                            <?php 
                            // Check for pending room requests
                            $stmt = $conn->prepare("
                                SELECT rr.id, r.room_number, r.room_type, rr.request_date, rr.status
                                FROM room_requests rr
                                JOIN rooms r ON rr.room_id = r.id
                                WHERE rr.student_id = ? AND rr.status = 'pending'
                                ORDER BY rr.request_date DESC
                                LIMIT 1
                            ");
                            $stmt->bind_param("i", $student_id);
                            $stmt->execute();
                            $pending_request = $stmt->get_result()->fetch_assoc();
                            
                            if ($pending_request): 
                            ?>
                            <div style="margin-top: 20px; background-color: #fff3cd; padding: 15px; border-radius: 5px;">
                                <p style="margin: 0; color: #856404;">
                                    <i class="fas fa-clock"></i> You have a pending request for Room <?php echo htmlspecialchars($pending_request['room_number']); ?>
                                    (<?php echo ucfirst(htmlspecialchars($pending_request['room_type'])); ?>).
                                </p>
                                <p style="margin: 5px 0 0; color: #856404; font-size: 0.9em;">
                                    Requested on <?php echo date('d M Y', strtotime($pending_request['request_date'])); ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Payment Information -->
            <div class="col" style="flex: 0 0 33.333%; max-width: 33.333%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Payment Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="dashboard-stats" style="margin-bottom: 20px;">
                            <div class="stat-card" style="flex: 1 1 calc(50% - 20px);">
                                <i class="fas fa-money-bill-alt" style="font-size: 24px; color: var(--success-color);"></i>
                                <div class="stat-value">₹<?php echo number_format($payment_stats['total_paid'] ?? 0, 2); ?></div>
                                <div class="stat-label">Total Paid</div>
                            </div>
                            <div class="stat-card" style="flex: 1 1 calc(50% - 20px);">
                                <i class="fas fa-exclamation-circle" style="font-size: 24px; color: var(--danger-color);"></i>
                                <div class="stat-value">₹<?php echo number_format($outstanding_dues, 2); ?></div>
                                <div class="stat-label">Outstanding</div>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <span>Last Payment:</span>
                                <strong><?php echo $payment_stats['last_payment_date'] ? date('d M Y', strtotime($payment_stats['last_payment_date'])) : 'N/A'; ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span>Monthly Fee:</span>
                                <strong>₹<?php echo number_format($monthly_fee, 2); ?></strong>
                            </div>
                        </div>
                        
                        <?php if ($outstanding_dues > 0): ?>
                            <div style="background-color: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                <p style="margin: 0; color: #856404;"><i class="fas fa-exclamation-triangle"></i> You have an outstanding balance. Please clear your dues.</p>
                            </div>
                        <?php endif; ?>
                        
                        <div>
                            <a href="payments.php" class="btn btn-primary" style="width: 100%;">View Payment History</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Second Row -->
         <!-- Add this in the second row where you have maintenance and notifications -->
<!-- <div class="col" style="flex: 0 0 60%; max-width: 60%; padding: 0 15px;">
    <div class="card">
        <div class="card-header">
            <h3>My Room Requests</h3>
        </div>
        <div class="card-body">
            ?php if ($room_requests->num_rows > 0): ?>
                <ul style="list-style: none; padding: 0;">
                    ?php while ($request = $room_requests->fetch_assoc()): ?>
                        <li style="padding: 12px; border-bottom: 1px solid #eee;">
                            <div style="display: flex; justify-content: space-between;">
                                <div>
                                    <strong>Room ?php echo htmlspecialchars($request['room_number']); ?></strong>
                                    (?php echo ucfirst(htmlspecialchars($request['room_type'])); ?>)
                                </div>
                                <span style="
                                    display: inline-block;
                                    padding: 4px 8px;
                                    border-radius: 4px;
                                    font-size: 12px;
                                    background-color: ?php 
                                        echo $request['status'] == 'approved' ? '#d4edda' : 
                                            ($request['status'] == 'pending' ? '#fff3cd' : '#f8d7da'); 
                                    ?>;
                                    color: ?php 
                                        echo $request['status'] == 'approved' ? '#155724' : 
                                            ($request['status'] == 'pending' ? '#856404' : '#721c24'); 
                                    ?>;
                                ">
                                    ?php echo ucfirst($request['status']); ?>
                                </span>
                            </div>
                            <div style="font-size: 12px; color: var(--gray-color); margin-top: 5px;">
                                Requested on ?php echo date('d M Y', strtotime($request['request_date'])); ?>
                            </div>
                            
                            ?php if (!empty($request['admin_response'])): ?>
                                <div style="margin-top: 10px; padding: 10px; background-color: #f8f9fa; border-radius: 5px;">
                                    <div style="font-weight: bold; margin-bottom: 5px;">Admin Response:</div>
                                    ?php echo nl2br(htmlspecialchars($request['admin_response'])); ?>
                                    ?php if ($request['response_date']): ?>
                                        <div style="font-size: 12px; color: var(--gray-color); margin-top: 5px;">
                                            Responded on ?php echo date('d M Y', strtotime($request['response_date'])); ?>
                                        </div>
                                    ?php endif; ?>
                                </div>
                            ?php endif; ?>
                        </li>
                    ?php endwhile; ?>
                </ul> -->
                <!--<div style="margin-top: 15px;">
                    <a href="room_requests.php" class="btn btn-primary">View All Requests</a>
                </div> !-->
            <!-- ?php else: ?>
                <div style="text-align: center; padding: 20px;">
                    <p>No room requests found</p>
                    <a href="available_rooms.php" class="btn btn-primary">Request a Room</a>
                </div>
            ?php endif; ?>
        </div>
    </div>
</div> 
        <div class="row" style="display: flex; flex-wrap: wrap; margin: 20px -15px 0;">!-->
            <!-- Maintenance Requests -->
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Maintenance Requests</h3>
                    </div>
                    <div class="card-body">
                        <div class="dashboard-stats" style="margin-bottom: 20px;">
                            <div class="stat-card" style="flex: 1 1 calc(33.333% - 20px);">
                                <i class="fas fa-tools" style="font-size: 24px; color: var(--primary-color);"></i>
                                <div class="stat-value"><?php echo $maintenance_stats['total_requests'] ?? 0; ?></div>
                                <div class="stat-label">Total</div>
                            </div>
                            <div class="stat-card" style="flex: 1 1 calc(33.333% - 20px);">
                                <i class="fas fa-clock" style="font-size: 24px; color: var(--warning-color);"></i>
                                <div class="stat-value"><?php echo $maintenance_stats['pending_requests'] ?? 0; ?></div>
                                <div class="stat-label">Pending</div>
                            </div>
                            <div class="stat-card" style="flex: 1 1 calc(33.333% - 20px);">
                                <i class="fas fa-check-circle" style="font-size: 24px; color: var(--success-color);"></i>
                                <div class="stat-value"><?php echo $maintenance_stats['completed_requests'] ?? 0; ?></div>
                                <div class="stat-label">Completed</div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px; display: flex; gap: 10px;">
                            <a href="maintenance.php" class="btn btn-primary" style="flex: 1;">View Requests</a>
                            <?php if ($room_allocation): ?>
                                <a href="maintenance.php?new_request=1" class="btn btn-success" style="flex: 1;">New Request</a>
                            <?php else: ?>
                                <button class="btn btn-secondary disabled" style="flex: 1;">New Request</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Notifications -->
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Notifications</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($notifications->num_rows > 0): ?>
                            <ul style="list-style: none; padding: 0;">
                                <?php while ($notification = $notifications->fetch_assoc()): ?>
                                    <li style="padding: 12px; border-bottom: 1px solid #eee; display: flex; align-items: center;">
                                        <?php if ($notification['type'] == 'maintenance'): ?>
                                            <i class="fas fa-tools" style="margin-right: 15px; font-size: 20px; color: var(--primary-color);"></i>
                                        <?php else: ?>
                                            <i class="fas fa-money-bill-alt" style="margin-right: 15px; font-size: 20px; color: var(--success-color);"></i>
                                        <?php endif; ?>
                                        <div style="flex: 1;">
                                            <div style="margin-bottom: 5px;"><?php echo htmlspecialchars($notification['message']); ?></div>
                                            <div style="font-size: 12px; color: var(--gray-color);"><?php echo date('d M Y H:i', strtotime($notification['date'])); ?></div>
                                        </div>
                                        <span style="
                                            display: inline-block;
                                            padding: 4px 8px;
                                            border-radius: 4px;
                                            font-size: 12px;
                                            background-color: <?php echo $notification['status_type'] == 'success' ? '#d4edda' : ($notification['status_type'] == 'warning' ? '#fff3cd' : ($notification['status_type'] == 'info' ? '#d1ecf1' : '#f8d7da')); ?>;
                                            color: <?php echo $notification['status_type'] == 'success' ? '#155724' : ($notification['status_type'] == 'warning' ? '#856404' : ($notification['status_type'] == 'info' ? '#0c5460' : '#721c24')); ?>;
                                        ">
                                            <?php 
                                                echo $notification['status_type'] == 'success' ? 'Completed' : 
                                                    ($notification['status_type'] == 'warning' ? 'Pending' : 
                                                    ($notification['status_type'] == 'info' ? 'In Progress' : 'Due')); 
                                            ?>
                                        </span>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        <?php else: ?>
                            <div style="text-align: center; padding: 20px;">
                                <p>No recent notifications</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="card" style="margin-top: 20px;">
            <div class="card-header">
                <h3>Quick Links</h3>
            </div>
            <div class="card-body">
                <div style="display: flex; flex-wrap: wrap; gap: 15px;">
                    <a href="profile.php" class="btn btn-info" style="flex: 1; text-align: center; padding: 15px;">
                        <i class="fas fa-user-edit" style="display: block; font-size: 24px; margin-bottom: 10px;"></i>
                        My Profile
                    </a>
                    <a href="room_status.php" class="btn btn-primary" style="flex: 1; text-align: center; padding: 15px;">
                        <i class="fas fa-bed" style="display: block; font-size: 24px; margin-bottom: 10px;"></i>
                        Room Status
                    </a>
                    <a href="payments.php" class="btn btn-success" style="flex: 1; text-align: center; padding: 15px;">
                        <i class="fas fa-money-bill-alt" style="display: block; font-size: 24px; margin-bottom: 10px;"></i>
                        Payments
                    </a>
                    <a href="maintenance.php" class="btn btn-warning" style="flex: 1; text-align: center; padding: 15px;">
                        <i class="fas fa-tools" style="display: block; font-size: 24px; margin-bottom: 10px;"></i>
                        Maintenance
                    </a>
                    <a href="notices.php" class="btn btn-secondary" style="flex: 1; text-align: center; padding: 15px;">
                        <i class="fas fa-clipboard" style="display: block; font-size: 24px; margin-bottom: 10px;"></i>
                        Notices
                    </a>
                    <a href="../logout.php" class="btn btn-danger" style="flex: 1; text-align: center; padding: 15px;">
                        <i class="fas fa-sign-out-alt" style="display: block; font-size: 24px; margin-bottom: 10px;"></i>
                        Logout
                    </a>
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
</body>
</html> 