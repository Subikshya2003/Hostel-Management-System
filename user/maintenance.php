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

// Get room allocation for the student
$stmt = $conn->prepare("
    SELECT ra.id, r.id as room_id, r.room_number
    FROM room_allocations ra
    JOIN rooms r ON ra.room_id = r.id
    WHERE ra.student_id = ? AND ra.status = 'active'
    LIMIT 1
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$room_allocation = $result->fetch_assoc();

// Handle maintenance request submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_request'])) {
    $issue_description = trim($_POST['issue_description']);
    $room_id = (int)$_POST['room_id'];
    
    // Validate input
    if (empty($issue_description)) {
        $_SESSION['message'] = "Please describe the issue";
        $_SESSION['message_type'] = "danger";
    } else {
        $stmt = $conn->prepare("INSERT INTO maintenance_requests (student_id, room_id, issue_description, status) VALUES (?, ?, ?, 'pending')");
        $stmt->bind_param("iis", $student_id, $room_id, $issue_description);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Maintenance request submitted successfully";
            $_SESSION['message_type'] = "success";
            header("Location: maintenance.php");
            exit();
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
    }
}

// Get maintenance request details if ID is provided
$request_details = null;
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $request_id = (int)$_GET['id'];
    
    // Verify that the request belongs to this student
    $stmt = $conn->prepare("
        SELECT mr.*, r.room_number
        FROM maintenance_requests mr
        JOIN rooms r ON mr.room_id = r.id
        WHERE mr.id = ? AND mr.student_id = ?
    ");
    $stmt->bind_param("ii", $request_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $request_details = $result->fetch_assoc();
    } else {
        $_SESSION['message'] = "Maintenance request not found";
        $_SESSION['message_type'] = "danger";
        header("Location: maintenance.php");
        exit();
    }
}

// Get all maintenance requests for the student
$stmt = $conn->prepare("
    SELECT mr.id, mr.issue_description, r.room_number, mr.request_date, mr.status, mr.completed_date
    FROM maintenance_requests mr
    JOIN rooms r ON mr.room_id = r.id
    WHERE mr.student_id = ?
    ORDER BY 
        CASE 
            WHEN mr.status = 'pending' THEN 1
            WHEN mr.status = 'in_progress' THEN 2
            WHEN mr.status = 'completed' THEN 3
            ELSE 4
        END,
        mr.request_date DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$maintenance_requests = $stmt->get_result();

// Check if a specific room_id was passed for a new request
$selected_room_id = isset($_GET['room_id']) ? (int)$_GET['room_id'] : ($room_allocation ? $room_allocation['room_id'] : null);

// Count requests by status
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM maintenance_requests
    WHERE student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$counts = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Requests - Hostel Management System</title>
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
                <li><a href="payments.php"><i class="fas fa-rupee-sign"></i> Payments</a></li>
                <li><a href="maintenance.php" class="active"><i class="fas fa-tools"></i> Maintenance</a></li>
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
                <?php if($request_details): ?>
                    Maintenance Request Details
                <?php elseif(isset($_GET['new_request'])): ?>
                    New Maintenance Request
                <?php else: ?>
                    Maintenance Requests
                <?php endif; ?>
            </h2>
            <?php if(!$request_details && !isset($_GET['new_request'])): ?>
                <?php if($room_allocation): ?>
                    <a href="maintenance.php?new_request=1" class="btn btn-primary">New Request</a>
                <?php else: ?>
                    <span class="btn btn-secondary disabled">No Room Allocated</span>
                <?php endif; ?>
            <?php elseif($request_details || isset($_GET['new_request'])): ?>
                <a href="maintenance.php" class="btn btn-primary">Back to Requests</a>
            <?php endif; ?>
        </div>

        <?php if($request_details): ?>
            <!-- Request Details -->
            <div class="card">
                <div class="card-header">
                    <h3>Request Information</h3>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th>Room Number:</th>
                            <td><?php echo htmlspecialchars($request_details['room_number']); ?></td>
                        </tr>
                        <tr>
                            <th>Request Date:</th>
                            <td><?php echo date('d M Y', strtotime($request_details['request_date'])); ?></td>
                        </tr>
                        <tr>
                            <th>Status:</th>
                            <td>
                                <?php if ($request_details['status'] == 'pending'): ?>
                                    <span style="color: var(--warning-color);">Pending</span>
                                <?php elseif ($request_details['status'] == 'in_progress'): ?>
                                    <span style="color: var(--primary-color);">In Progress</span>
                                <?php elseif ($request_details['status'] == 'completed'): ?>
                                    <span style="color: var(--success-color);">Completed</span>
                                <?php else: ?>
                                    <span style="color: var(--danger-color);">Rejected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ($request_details['completed_date']): ?>
                            <tr>
                                <th>Completion Date:</th>
                                <td><?php echo date('d M Y', strtotime($request_details['completed_date'])); ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                    
                    <div style="margin-top: 20px;">
                        <h4>Issue Description:</h4>
                        <div style="padding: 15px; background-color: #f8f9fa; border-radius: 5px; margin-top: 10px;">
                            <?php echo nl2br(htmlspecialchars($request_details['issue_description'])); ?>
                        </div>
                    </div>
                    
                    <?php if ($request_details['status'] == 'pending'): ?>
                        <div style="margin-top: 20px; color: var(--warning-color);">
                            <p><i class="fas fa-info-circle"></i> Your request is pending. Hostel staff will review it soon.</p>
                        </div>
                    <?php elseif ($request_details['status'] == 'in_progress'): ?>
                        <div style="margin-top: 20px; color: var(--primary-color);">
                            <p><i class="fas fa-spinner fa-spin"></i> Your request is being processed. Our maintenance team is working on it.</p>
                        </div>
                    <?php elseif ($request_details['status'] == 'completed'): ?>
                        <div style="margin-top: 20px; color: var(--success-color);">
                            <p><i class="fas fa-check-circle"></i> Your request has been completed. If you still face issues, please submit a new request.</p>
                        </div>
                    <?php else: ?>
                        <div style="margin-top: 20px; color: var(--danger-color);">
                            <p><i class="fas fa-times-circle"></i> Your request was rejected. Please contact the hostel administration for more information.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php elseif(isset($_GET['new_request'])): ?>
            <!-- New Request Form -->
            <?php if($room_allocation): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Submit New Maintenance Request</h3>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <input type="hidden" name="room_id" value="<?php echo $selected_room_id; ?>">
                            
                            <div class="form-group">
                                <label for="room_number">Room Number:</label>
                                <input type="text" id="room_number" class="form-control" value="<?php echo htmlspecialchars($room_allocation['room_number']); ?>" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label for="issue_description">Issue Description:</label>
                                <textarea id="issue_description" name="issue_description" class="form-control" rows="6" required></textarea>
                                <small class="form-text text-muted">Please describe the maintenance issue in detail. Include specific information about what's not working or needs repair.</small>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="submit_request" class="btn btn-success">Submit Request</button>
                                <a href="maintenance.php" class="btn btn-danger">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <p>You don't have an active room allocation. Please contact the hostel administration.</p>
                </div>
                <div style="text-align: center; margin: 20px 0;">
                    <a href="maintenance.php" class="btn btn-primary">Back to Requests</a>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- Requests Overview -->
            <div class="dashboard-stats">
                <div class="stat-card">
                    <i class="fas fa-tools" style="font-size: 24px; color: var(--primary-color);"></i>
                    <div class="stat-value"><?php echo $counts['total'] ?? 0; ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock" style="font-size: 24px; color: var(--warning-color);"></i>
                    <div class="stat-value"><?php echo $counts['pending'] ?? 0; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-spinner" style="font-size: 24px; color: var(--primary-color);"></i>
                    <div class="stat-value"><?php echo $counts['in_progress'] ?? 0; ?></div>
                    <div class="stat-label">In Progress</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle" style="font-size: 24px; color: var(--success-color);"></i>
                    <div class="stat-value"><?php echo $counts['completed'] ?? 0; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>

            <!-- Request List -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3>Your Maintenance Requests</h3>
                </div>
                <div class="card-body">
                    <?php if ($maintenance_requests->num_rows > 0): ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Room</th>
                                        <th>Issue Description</th>
                                        <th>Request Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($request = $maintenance_requests->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($request['room_number']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($request['issue_description'], 0, 50) . (strlen($request['issue_description']) > 50 ? '...' : '')); ?></td>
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
                                                <a href="maintenance.php?id=<?php echo $request['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View Details</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px;">
                            <p>You haven't submitted any maintenance requests yet.</p>
                            <?php if($room_allocation): ?>
                                <a href="maintenance.php?new_request=1" class="btn btn-primary">Submit New Request</a>
                            <?php else: ?>
                                <p>You don't have an active room allocation. Please contact the hostel administration.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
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