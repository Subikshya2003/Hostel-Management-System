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

// Get student ID
$stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // No student profile found, redirect to complete profile page
    header("Location: complete_profile.php");
    exit();
}

$student_id = $result->fetch_assoc()['id'];

// Get student information
$stmt = $conn->prepare("
    SELECT s.full_name, s.contact_number
    FROM students s
    WHERE s.id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get room allocation details
$stmt = $conn->prepare("
    SELECT r.room_number, r.room_type, r.fee, ra.allocation_date
    FROM room_allocations ra
    JOIN rooms r ON ra.room_id = r.id
    WHERE ra.student_id = ? AND ra.status = 'active'
    LIMIT 1
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$room_allocation = $stmt->get_result()->fetch_assoc();

// Calculate months since allocation if room is allocated
$months_allocated = 0;
$monthly_fee = 0;
$total_expected = 0;

if ($room_allocation) {
    $allocation_date = new DateTime($room_allocation['allocation_date']);
    $today = new DateTime();
    $interval = $allocation_date->diff($today);
    $months_allocated = ($interval->y * 12) + $interval->m + 1; // +1 for current month
    $monthly_fee = $room_allocation['fee'];
    $total_expected = $monthly_fee * $months_allocated;
}

// Get all payments for the student
$stmt = $conn->prepare("
    SELECT id, amount, payment_date, payment_method, receipt_number, status
    FROM fee_payments
    WHERE student_id = ?
    ORDER BY payment_date DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$payments = $stmt->get_result();

// Calculate total amount paid and pending
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
        SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
        SUM(CASE WHEN status = 'due' THEN amount ELSE 0 END) as total_due
    FROM fee_payments
    WHERE student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$payment_totals = $stmt->get_result()->fetch_assoc();

// Calculate outstanding dues
$total_paid = $payment_totals['total_paid'] ?? 0;
$total_pending = $payment_totals['total_pending'] ?? 0;
$total_due = $payment_totals['total_due'] ?? 0;
$outstanding_dues = $total_expected - $total_paid - $total_pending;

// Get payment details if ID is provided
$payment_details = null;
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $payment_id = (int)$_GET['id'];
    $stmt = $conn->prepare("
        SELECT fp.*
        FROM fee_payments fp
        WHERE fp.id = ? AND fp.student_id = ?
    ");
    $stmt->bind_param("ii", $payment_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $payment_details = $result->fetch_assoc();
    } else {
        $_SESSION['message'] = "Payment not found";
        $_SESSION['message_type'] = "danger";
        header("Location: payments.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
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
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="room_status.php"><i class="fas fa-bed"></i> Room Status</a></li>
                <li><a href="available_rooms.php"><i class="fas fa-search"></i> Available Rooms</a></li>
                <li><a href="payments.php" class="active"><i class="fas fa-rupee-sign"></i> Payments</a></li>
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

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0;">
            <h2>
                <?php if($payment_details): ?>
                    Payment Details
                <?php else: ?>
                    Payment History
                <?php endif; ?>
            </h2>
            <?php if($payment_details): ?>
                <a href="payments.php" class="btn btn-primary">Back to Payments</a>
            <?php endif; ?>
        </div>

        <?php if($payment_details): ?>
            <!-- Payment Details View -->
            <div class="card">
                <div class="card-header">
                    <h3>Payment Information</h3>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th>Amount:</th>
                            <td>₹<?php echo number_format($payment_details['amount'], 2); ?></td>
                        </tr>
                        <tr>
                            <th>Payment Date:</th>
                            <td><?php echo date('d M Y', strtotime($payment_details['payment_date'])); ?></td>
                        </tr>
                        <tr>
                            <th>Payment Method:</th>
                            <td><?php echo ucfirst(str_replace('_', ' ', $payment_details['payment_method'])); ?></td>
                        </tr>
                        <tr>
                            <th>Receipt Number:</th>
                            <td><?php echo $payment_details['receipt_number'] ? htmlspecialchars($payment_details['receipt_number']) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <th>Status:</th>
                            <td>
                                <?php if ($payment_details['status'] == 'paid'): ?>
                                    <span style="color: var(--success-color);">Paid</span>
                                <?php elseif ($payment_details['status'] == 'pending'): ?>
                                    <span style="color: var(--warning-color);">Pending</span>
                                <?php else: ?>
                                    <span style="color: var(--danger-color);">Due</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                    
                    <?php if ($payment_details['status'] == 'pending'): ?>
                        <div style="margin-top: 20px; padding: 15px; background-color: #fff3cd; border-radius: 5px; color: #856404;">
                            <h4><i class="fas fa-info-circle"></i> Payment Status Information</h4>
                            <p>Your payment is still being processed. This may take 1-2 business days. If you have any questions, please contact the hostel administration.</p>
                        </div>
                    <?php elseif ($payment_details['status'] == 'due'): ?>
                        <div style="margin-top: 20px; padding: 15px; background-color: #f8d7da; border-radius: 5px; color: #721c24;">
                            <h4><i class="fas fa-exclamation-triangle"></i> Payment Due</h4>
                            <p>Your payment transaction due. This could be due to insufficient funds or other banking issues. Please contact the hostel administration for assistance.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Payment Summary -->
            <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -15px;">
                <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                    <div class="card">
                        <div class="card-header">
                            <h3>Payment Overview</h3>
                        </div>
                        <div class="card-body">
                            <div class="dashboard-stats" style="margin-bottom: 20px;">
                                <div class="stat-card">
                                    <i class="fas fa-money-bill-alt" style="font-size: 24px; color: var(--success-color);"></i>
                                    <div class="stat-value">₹<?php echo number_format($total_paid, 2); ?></div>
                                    <div class="stat-label">Total Paid</div>
                                </div>
                                <div class="stat-card">
                                    <i class="fas fa-clock" style="font-size: 24px; color: var(--warning-color);"></i>
                                    <div class="stat-value">₹<?php echo number_format($total_pending, 2); ?></div>
                                    <div class="stat-label">Pending</div>
                                </div>
                                <div class="stat-card">
                                    <i class="fas fa-exclamation-circle" style="font-size: 24px; color: var(--danger-color);"></i>
                                    <div class="stat-value">₹<?php echo number_format($outstanding_dues > 0 ? $outstanding_dues : 0, 2); ?></div>
                                    <div class="stat-label">Outstanding</div>
                                </div>
                            </div>
                            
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
                                        <th>Monthly Fee:</th>
                                        <td>₹<?php echo number_format($room_allocation['fee'], 2); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Allocation Date:</th>
                                        <td><?php echo date('d M Y', strtotime($room_allocation['allocation_date'])); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Months Allocated:</th>
                                        <td><?php echo $months_allocated; ?></td>
                                    </tr>
                                    <tr>
                                        <th>Total Expected:</th>
                                        <td>₹<?php echo number_format($total_expected, 2); ?></td>
                                    </tr>
                                </table>
                                
                                <?php if ($outstanding_dues > 0): ?>
                                    <div style="margin-top: 20px; padding: 15px; background-color: #f8d7da; border-radius: 5px; color: #721c24;">
                                        <h4><i class="fas fa-exclamation-triangle"></i> Payment Due</h4>
                                        <p>You have an outstanding balance of ₹<?php echo number_format($outstanding_dues, 2); ?>. Please make the payment as soon as possible to avoid any inconvenience.</p>
                                        <p>Contact the hostel administration for payment options.</p>
                                    </div>
                                <?php elseif ($outstanding_dues <= 0): ?>
                                    <div style="margin-top: 20px; padding: 15px; background-color: #d4edda; border-radius: 5px; color: #155724;">
                                        <h4><i class="fas fa-check-circle"></i> Payment Status</h4>
                                        <p>Your payments are up to date. Thank you for your timely payments!</p>
                                    </div>
                                <?php endif; ?>
                                
                            <?php else: ?>
                                <div style="text-align: center; padding: 20px;">
                                    <p>You don't have an active room allocation. Please contact the hostel administration.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                    <div class="card">
                        <div class="card-header">
                            <h3>Payment History</h3>
                        </div>
                        <div class="card-body">
                            <?php if ($payments->num_rows > 0): ?>
                                <div class="table-container" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Amount</th>
                                                <th>Date</th>
                                                <th>Method</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($payment = $payments->fetch_assoc()): ?>
                                                <tr>
                                                    <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                                                    <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                                                    <td>
                                                        <?php if ($payment['status'] == 'paid'): ?>
                                                            <span style="color: var(--success-color);">Paid</span>
                                                        <?php elseif ($payment['status'] == 'pending'): ?>
                                                            <span style="color: var(--warning-color);">Pending</span>
                                                        <?php else: ?>
                                                            <span style="color: var(--danger-color);">Due</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <a href="payments.php?id=<?php echo $payment['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">Details</a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div style="text-align: center; padding: 20px;">
                                    <p>No payment records found.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <footer style="background-color: #343a40; color: #fff; text-align: center; padding: 20px 0; margin-top: 40px;">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
</body>
</html> 