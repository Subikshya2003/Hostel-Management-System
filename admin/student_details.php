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

// Check if student ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = "Student ID is required";
    $_SESSION['message_type'] = "danger";
    header("Location: students.php");
    exit();
}

$student_id = (int)$_GET['id'];

// Get student information
$stmt = $conn->prepare("
    SELECT s.*, u.username, u.email
    FROM students s
    LEFT JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['message'] = "Student not found";
    $_SESSION['message_type'] = "danger";
    header("Location: students.php");
    exit();
}

$student = $result->fetch_assoc();

// Get room allocation
$stmt = $conn->prepare("
    SELECT ra.id, ra.allocation_date, ra.status, r.room_number, r.room_type, r.capacity, r.fee
    FROM room_allocations ra
    JOIN rooms r ON ra.room_id = r.id
    WHERE ra.student_id = ? AND ra.status = 'active'
    LIMIT 1
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$room_result = $stmt->get_result();
$room_allocation = $room_result->fetch_assoc();

// Get payment history
$stmt = $conn->prepare("
    SELECT id, amount, payment_date, payment_method, receipt_number, status
    FROM fee_payments
    WHERE student_id = ?
    ORDER BY payment_date DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$payment_history = $stmt->get_result();

// Get maintenance requests
$stmt = $conn->prepare("
    SELECT mr.id, r.room_number, mr.issue_description, mr.request_date, mr.status
    FROM maintenance_requests mr
    JOIN rooms r ON mr.room_id = r.id
    WHERE mr.student_id = ?
    ORDER BY mr.request_date DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$maintenance_requests = $stmt->get_result();

// Calculate total amount paid and pending
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
        SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending
    FROM fee_payments
    WHERE student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$payment_result = $stmt->get_result();
$payment_totals = $payment_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Details - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="navbar">
            <a href="../index.php" class="logo" style="font-family: 'Arial', sans-serif; font-weight: bold; font-size: 1.5rem;">SP Hostel</a>
            <ul class="nav-links">
                <li><a href="../index.php">Home</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="students.php">Students</a></li>
                <li><a href="rooms.php">Rooms</a></li>
                <li><a href="allocations.php">Allocations</a></li>
                <li><a href="room_requests.php">Room Requests</a></li>
                <li><a href="maintenance.php">Maintenance</a></li>
                <li><a href="payments.php">Payments</a></li>
                <li><a href="../logout.php">Logout</a></li>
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

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0;">
            <h2>Student Details: <?php echo htmlspecialchars($student['full_name']); ?></h2>
            <div>
                <a href="students.php" class="btn btn-primary">Back to Students</a>
                <?php if (!$room_allocation): ?>
                    <a href="allocations.php?student_id=<?php echo $student_id; ?>" class="btn btn-success">Allocate Room</a>
                <?php endif; ?>
                <a href="payments.php?student_id=<?php echo $student_id; ?>" class="btn btn-primary">Record Payment</a>
            </div>
        </div>

        <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -15px;">
            <!-- Student Information -->
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Personal Information</h3>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <tr>
                                <th>Name:</th>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Gender:</th>
                                <td><?php echo ucfirst(htmlspecialchars($student['gender'])); ?></td>
                            </tr>
                            <tr>
                                <th>Contact:</th>
                                <td><?php echo htmlspecialchars($student['contact_number']); ?></td>
                            </tr>
                            <tr>
                                <th>Address:</th>
                                <td><?php echo htmlspecialchars($student['address']); ?></td>
                            </tr>
                            <tr>
                                <th>Guardian:</th>
                                <td><?php echo htmlspecialchars($student['guardian_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Guardian Contact:</th>
                                <td><?php echo htmlspecialchars($student['guardian_contact']); ?></td>
                            </tr>
                            <?php if ($student['username']): ?>
                                <tr>
                                    <th>Username:</th>
                                    <td><?php echo htmlspecialchars($student['username']); ?></td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Room Information -->
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Room Information</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($room_allocation): ?>
                            <table class="table">
                                <tr>
                                    <th>Room Number:</th>
                                    <td><?php echo htmlspecialchars($room_allocation['room_number']); ?></td>
                                </tr>
                                <tr>
                                    <th>Room Type:</th>
                                    <td><?php echo ucfirst(htmlspecialchars($room_allocation['room_type'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Capacity:</th>
                                    <td><?php echo $room_allocation['capacity']; ?></td>
                                </tr>
                                <tr>
                                    <th>Monthly Fee:</th>
                                    <td>₹<?php echo number_format($room_allocation['fee'], 2); ?></td>
                                </tr>
                                <tr>
                                    <th>Allocation Date:</th>
                                    <td><?php echo date('d M Y', strtotime($room_allocation['allocation_date'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td><?php echo ucfirst($room_allocation['status']); ?></td>
                                </tr>
                            </table>
                            <div style="margin-top: 15px; display: flex; gap: 10px;">
                                <a href="allocations.php?deallocate=<?php echo $room_allocation['id']; ?>" class="btn btn-danger" data-confirm="Are you sure you want to deallocate this room?">Deallocate Room</a>
                                <a href="allocations.php?change=<?php echo $room_allocation['id']; ?>" class="btn btn-primary">Change Room</a>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; padding: 20px;">
                                <p>This student doesn't have a room allocation yet.</p>
                                <a href="allocations.php?student_id=<?php echo $student_id; ?>" class="btn btn-success">Allocate Room</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row" style="display: flex; flex-wrap: wrap; margin: 30px -15px 0;">
            <!-- Payment Information -->
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3>Payment History</h3>
                        <div>
                            <span style="margin-right: 15px;">Total Paid: <strong>₹<?php echo number_format($payment_totals['total_paid'] ?? 0, 2); ?></strong></span>
                            <span>Pending: <strong>₹<?php echo number_format($payment_totals['total_pending'] ?? 0, 2); ?></strong></span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-container" style="max-height: 300px; overflow-y: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Receipt #</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($payment_history->num_rows > 0): ?>
                                        <?php while ($payment = $payment_history->fetch_assoc()): ?>
                                            <tr>
                                                <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                                <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                                                <td><?php echo htmlspecialchars($payment['receipt_number'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <?php if ($payment['status'] == 'paid'): ?>
                                                        <span style="color: var(--success-color);">Paid</span>
                                                    <?php elseif ($payment['status'] == 'pending'): ?>
                                                        <span style="color: var(--warning-color);">Pending</span>
                                                    <?php else: ?>
                                                        <span style="color: var(--danger-color);">Failed</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="payments.php?edit_id=<?php echo $payment['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">Edit</a>
                                                    <a href="payments.php?delete_id=<?php echo $payment['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;" data-confirm="Are you sure you want to delete this payment?">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center;">No payment history</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="text-align: right; margin-top: 15px;">
                            <a href="payments.php?student_id=<?php echo $student_id; ?>" class="btn btn-primary">Record New Payment</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Maintenance Requests -->
            <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Maintenance Requests</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-container" style="max-height: 300px; overflow-y: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Room</th>
                                        <th>Issue</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($maintenance_requests->num_rows > 0): ?>
                                        <?php while ($request = $maintenance_requests->fetch_assoc()): ?>
                                            <tr>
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
                                            <td colspan="5" style="text-align: center;">No maintenance requests</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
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