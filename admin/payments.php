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

// Handle Add Payment form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_payment'])) {
    $student_id = (int)$_POST['student_id'];
    $amount = (float)$_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'];
    $receipt_number = trim($_POST['receipt_number']);
    $status = $_POST['status'];
    
    // Validate input
    $errors = [];
    
    if (empty($student_id)) {
        $errors[] = "Student is required";
    }
    
    if ($amount <= 0) {
        $errors[] = "Amount must be greater than 0";
    }
    
    if (empty($payment_date)) {
        $errors[] = "Payment date is required";
    }
    
    if (empty($payment_method)) {
        $errors[] = "Payment method is required";
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO fee_payments (student_id, amount, payment_date, payment_method, receipt_number, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("idssss", $student_id, $amount, $payment_date, $payment_method, $receipt_number, $status);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Payment recorded successfully";
            $_SESSION['message_type'] = "success";
            header("Location: payments.php");
            exit();
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
        
        $stmt->close();
    } else {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}

// Handle Edit Payment form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_payment'])) {
    $payment_id = (int)$_POST['payment_id'];
    $amount = (float)$_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'];
    $receipt_number = trim($_POST['receipt_number']);
    $status = $_POST['status'];
    
    // Validate input
    $errors = [];
    
    if ($amount <= 0) {
        $errors[] = "Amount must be greater than 0";
    }
    
    if (empty($payment_date)) {
        $errors[] = "Payment date is required";
    }
    
    if (empty($payment_method)) {
        $errors[] = "Payment method is required";
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE fee_payments SET amount = ?, payment_date = ?, payment_method = ?, receipt_number = ?, status = ? WHERE id = ?");
        $stmt->bind_param("dssssi", $amount, $payment_date, $payment_method, $receipt_number, $status, $payment_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Payment updated successfully";
            $_SESSION['message_type'] = "success";
            header("Location: payments.php");
            exit();
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
        
        $stmt->close();
    } else {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}

// Handle Delete Payment
if (isset($_GET['delete_id'])) {
    $payment_id = (int)$_GET['delete_id'];
    
    $stmt = $conn->prepare("DELETE FROM fee_payments WHERE id = ?");
    $stmt->bind_param("i", $payment_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Payment deleted successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error: " . $stmt->error;
        $_SESSION['message_type'] = "danger";
    }
    
    $stmt->close();
    header("Location: payments.php");
    exit();
}

// Get payment data for editing if edit_id is provided
$edit_payment = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $stmt = $conn->prepare("
        SELECT fp.*, s.full_name as student_name
        FROM fee_payments fp
        JOIN students s ON fp.student_id = s.id
        WHERE fp.id = ?
    ");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $edit_payment = $result->fetch_assoc();
    }
    
    $stmt->close();
}

// Get all students for payment form
$stmt = $conn->prepare("SELECT id, full_name FROM students ORDER BY full_name");
$stmt->execute();
$students = $stmt->get_result();

// Pre-select a student if student_id is provided in URL
$selected_student = null;
if (isset($_GET['student_id']) && !empty($_GET['student_id'])) {
    $selected_student_id = (int)$_GET['student_id'];
    $stmt = $conn->prepare("SELECT id, full_name FROM students WHERE id = ?");
    $stmt->bind_param("i", $selected_student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $selected_student = $result->fetch_assoc();
    }
}

// Filter and search parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Query for payments with filters
$query = "
    SELECT fp.id, fp.amount, fp.payment_date, fp.payment_method, fp.receipt_number, fp.status, 
           s.id as student_id, s.full_name as student_name
    FROM fee_payments fp
    JOIN students s ON fp.student_id = s.id
";

$params = [];
$types = "";

// Apply status filter
if ($status_filter !== 'all') {
    $query .= " WHERE fp.status = ?";
    $params[] = $status_filter;
    $types .= "s";
    
    // Apply search filter if provided
    if (!empty($search)) {
        $query .= " AND (s.full_name LIKE ? OR fp.receipt_number LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "ss";
    }
} else if (!empty($search)) {
    // Only apply search filter
    $query .= " WHERE s.full_name LIKE ? OR fp.receipt_number LIKE ?";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

$query .= " ORDER BY fp.payment_date DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$payments = $stmt->get_result();

// Get payment statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_payments,
        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
        SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
        SUM(CASE WHEN status = 'due' THEN amount ELSE 0 END) as total_due
    FROM fee_payments
");
$stmt->execute();
$payment_stats = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments - Hostel Management System</title>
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
            <h2><?php echo $edit_payment ? 'Edit Payment' : 'Manage Payments'; ?></h2>
            <?php if(!$edit_payment && !isset($_GET['add_new'])): ?>
                <button class="btn btn-primary" id="add-payment-btn" onclick="togglePaymentForm()">Record New Payment</button>
            <?php endif; ?>
        </div>

        <!-- Payment Statistics -->
        <?php if(!$edit_payment && !isset($_GET['add_new'])): ?>
            <div class="dashboard-stats">
                <div class="stat-card">
                    <i class="fas fa-file-invoice" style="font-size: 24px; color: var(--primary-color);"></i>
                    <div class="stat-value"><?php echo $payment_stats['total_payments']; ?></div>
                    <div class="stat-label">Total Payments</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-money-bill-alt" style="font-size: 24px; color: var(--success-color);"></i>
                    <div class="stat-value">₹<?php echo number_format($payment_stats['total_paid'], 2); ?></div>
                    <div class="stat-label">Total Paid</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock" style="font-size: 24px; color: var(--warning-color);"></i>
                    <div class="stat-value">₹<?php echo number_format($payment_stats['total_pending'], 2); ?></div>
                    <div class="stat-label">Total Pending</div> !
                </div>
               <div class="stat-card">
                    <i class="fas fa-times-circle" style="font-size: 24px; color: var(--danger-color);"></i>
                    <div class="stat-value">₹<?php echo number_format($payment_stats['total_due'], 2); ?></div>
                    <div class="stat-label">Total Due</div> 
                </div>
            </div>
        <?php endif; ?>

        <!-- Add/Edit Payment Form -->
        <div class="form-container" id="payment-form" style="<?php echo ($edit_payment || isset($_GET['add_new']) || $selected_student) ? 'display: block;' : 'display: none;'; ?>">
            <h3 class="form-title"><?php echo $edit_payment ? 'Edit Payment' : 'Record New Payment'; ?></h3>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <?php if($edit_payment): ?>
                    <input type="hidden" name="payment_id" value="<?php echo $edit_payment['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="student_id">Student</label>
                    <?php if($edit_payment): ?>
                        <input type="hidden" name="student_id" value="<?php echo $edit_payment['student_id']; ?>">
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($edit_payment['student_name']); ?>" readonly>
                    <?php elseif($selected_student): ?>
                        <input type="hidden" name="student_id" value="<?php echo $selected_student['id']; ?>">
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($selected_student['full_name']); ?>" readonly>
                    <?php else: ?>
                        <select id="student_id" name="student_id" class="form-control" required>
                            <option value="">Select Student</option>
                            <?php while ($student = $students->fetch_assoc()): ?>
                                <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['full_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="amount">Amount (₹)</label>
                    <input type="number" id="amount" name="amount" class="form-control" min="0.01" step="0.01" required 
                           value="<?php echo $edit_payment ? $edit_payment['amount'] : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="payment_date">Payment Date</label>
                    <input type="date" id="payment_date" name="payment_date" class="form-control" required
                           value="<?php echo $edit_payment ? $edit_payment['payment_date'] : date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method" class="form-control" required>
                        <option value="">Select Method</option>
                        <option value="cash" <?php echo ($edit_payment && $edit_payment['payment_method'] == 'cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="online" <?php echo ($edit_payment && $edit_payment['payment_method'] == 'online') ? 'selected' : ''; ?>>Online</option>
                        <option value="bank transfer" <?php echo ($edit_payment && $edit_payment['payment_method'] == 'bank transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="receipt_number">Receipt Number</label>
                    <input type="text" id="receipt_number" name="receipt_number" class="form-control"
                           value="<?php echo $edit_payment ? htmlspecialchars($edit_payment['receipt_number']) : ''; ?>">
                    <small class="form-text text-muted">Optional for cash payments</small>
                </div>
                
                <div class="form-group">
                    <label for="status">Payment Status</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="paid" <?php echo ($edit_payment && $edit_payment['status'] == 'paid') ? 'selected' : ''; ?>>Paid</option>
                        <option value="pending" <?php echo ($edit_payment && $edit_payment['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option> !-->
                        <option value="due" <?php echo ($edit_payment && $edit_payment['status'] == 'due') ? 'selected' : ''; ?>>Due</option> 
                    </select>
                </div>
                
                <div class="form-group" style="display: flex; justify-content: space-between;">
                    <button type="submit" name="<?php echo $edit_payment ? 'edit_payment' : 'add_payment'; ?>" class="btn btn-success">
                        <?php echo $edit_payment ? 'Update Payment' : 'Record Payment'; ?>
                    </button>
                    <a href="payments.php" class="btn btn-danger">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Filter and Search Section -->
        <?php if(!$edit_payment && !isset($_GET['add_new']) && !$selected_student): ?>
            <div class="filter-section" style="margin: 20px 0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <label for="status-filter">Filter by status:</label>
                    <select id="status-filter" class="form-control" style="width: auto; display: inline-block; margin-left: 10px;" onchange="filterPayments()">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Payments</option>
                        <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="Pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option> !-->
                        <option value="due" <?php echo $status_filter === 'due' ? 'selected' : ''; ?>>Due</option> 
                    </select>
                </div>
                
                <div>
                    <form action="payments.php" method="get" style="display: flex; gap: 10px;">
                        <?php if($status_filter !== 'all'): ?>
                            <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                        <?php endif; ?>
                        <input type="text" name="search" id="search" class="form-control" placeholder="Search by student name or receipt number" value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <?php if(!empty($search)): ?>
                            <a href="payments.php<?php echo $status_filter !== 'all' ? '?status=' . $status_filter : ''; ?>" class="btn btn-danger">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Payments List -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Method</th>
                            <th>Receipt #</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($payments->num_rows > 0): ?>
                            <?php while ($payment = $payments->fetch_assoc()): ?>
                                <tr>
                                    <td><a href="student_details.php?id=<?php echo $payment['student_id']; ?>"><?php echo htmlspecialchars($payment['student_name']); ?></a></td>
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
                                            <span style="color: var(--danger-color);">Due</span>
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
                                <td colspan="7" style="text-align: center;">No payments found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <footer style="background-color: #343a40; color: #fff; text-align: center; padding: 20px 0; margin-top: 40px;">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
    <script>
        function togglePaymentForm() {
            window.location.href = 'payments.php?add_new=1';
        }
        
        function filterPayments() {
            const status = document.getElementById('status-filter').value;
            window.location.href = 'payments.php?status=' + status;
        }
    </script>
</body>
</html> 