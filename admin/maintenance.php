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

// Handle status update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $request_id = (int)$_POST['request_id'];
    $status = $_POST['status'];
    
    $completed_date = null;
    if ($status == 'completed') {
        $completed_date = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("UPDATE maintenance_requests SET status = ?, completed_date = ? WHERE id = ?");
        $stmt->bind_param("ssi", $status, $completed_date, $request_id);
    } else {
        $stmt = $conn->prepare("UPDATE maintenance_requests SET status = ?, completed_date = NULL WHERE id = ?");
        $stmt->bind_param("si", $status, $request_id);
    }
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Maintenance request status updated successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error: " . $stmt->error;
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: maintenance.php");
    exit();
}

// Get request details if ID is provided
$request_details = null;
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $request_id = (int)$_GET['id'];
    $stmt = $conn->prepare("
        SELECT mr.*, s.full_name, s.contact_number, r.room_number
        FROM maintenance_requests mr
        JOIN students s ON mr.student_id = s.id
        JOIN rooms r ON mr.room_id = r.id
        WHERE mr.id = ?
    ");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $request_details = $result->fetch_assoc();
    }
}

// Filter maintenance requests
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$query = "
    SELECT mr.id, mr.issue_description, mr.request_date, mr.status, mr.completed_date,
           s.full_name as student_name, r.room_number
    FROM maintenance_requests mr
    JOIN students s ON mr.student_id = s.id
    JOIN rooms r ON mr.room_id = r.id
";

$params = [];
$types = "";

// Apply status filter
if ($status_filter !== 'all') {
    $query .= " WHERE mr.status = ?";
    $params[] = $status_filter;
    $types .= "s";
    
    // Apply search filter if provided
    if (!empty($search)) {
        $query .= " AND (s.full_name LIKE ? OR r.room_number LIKE ? OR mr.issue_description LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "sss";
    }
} else if (!empty($search)) {
    // Only apply search filter
    $query .= " WHERE s.full_name LIKE ? OR r.room_number LIKE ? OR mr.issue_description LIKE ?";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$query .= " ORDER BY 
    CASE 
        WHEN mr.status = 'pending' THEN 1
        WHEN mr.status = 'in_progress' THEN 2
        WHEN mr.status = 'completed' THEN 3
        ELSE 4
    END, 
    mr.request_date DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$maintenance_requests = $stmt->get_result();

// Get counts for each status
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM maintenance_requests
");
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
            <h2>
                <?php if($request_details): ?>
                    Maintenance Request Details
                <?php else: ?>
                    Maintenance Requests
                <?php endif; ?>
            </h2>
            <?php if($request_details): ?>
                <a href="maintenance.php" class="btn btn-primary">Back to List</a>
            <?php endif; ?>
        </div>
        
        <?php if(!$request_details): ?>
            <!-- Status Overview -->
            <div class="dashboard-stats">
                <div class="stat-card">
                    <i class="fas fa-tools" style="font-size: 24px; color: var(--primary-color);"></i>
                    <div class="stat-value"><?php echo $counts['total']; ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock" style="font-size: 24px; color: var(--warning-color);"></i>
                    <div class="stat-value"><?php echo $counts['pending']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-spinner" style="font-size: 24px; color: var(--primary-color);"></i>
                    <div class="stat-value"><?php echo $counts['in_progress']; ?></div>
                    <div class="stat-label">In Progress</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle" style="font-size: 24px; color: var(--success-color);"></i>
                    <div class="stat-value"><?php echo $counts['completed']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>

            <!-- Filter and Search Section -->
            <div class="filter-section" style="margin: 20px 0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <label for="status-filter">Filter by status:</label>
                    <select id="status-filter" class="form-control" style="width: auto; display: inline-block; margin-left: 10px;" onchange="filterRequests()">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Requests</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                
                <div>
                    <form action="maintenance.php" method="get" style="display: flex; gap: 10px;">
                        <?php if($status_filter !== 'all'): ?>
                            <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                        <?php endif; ?>
                        <input type="text" name="search" id="search" class="form-control" placeholder="Search by student, room or issue description" value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <?php if(!empty($search)): ?>
                            <a href="maintenance.php<?php echo $status_filter !== 'all' ? '?status=' . $status_filter : ''; ?>" class="btn btn-danger">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Maintenance Requests List -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Room</th>
                            <th>Issue Description</th>
                            <th>Request Date</th>
                            <th>Status</th>
                            <th>Completion Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($maintenance_requests->num_rows > 0): ?>
                            <?php while ($request = $maintenance_requests->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($request['student_name']); ?></td>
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
                                    <td><?php echo $request['completed_date'] ? date('d M Y', strtotime($request['completed_date'])) : '-'; ?></td>
                                    <td>
                                        <a href="maintenance.php?id=<?php echo $request['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View/Update</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No maintenance requests found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <!-- Request Details -->
            <div class="card">
                <div class="card-header">
                    <h3>Request Information</h3>
                </div>
                <div class="card-body">
                    <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -15px;">
                        <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                            <table class="table">
                                <tr>
                                    <th>Student:</th>
                                    <td><?php echo htmlspecialchars($request_details['full_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Contact:</th>
                                    <td><?php echo htmlspecialchars($request_details['contact_number']); ?></td>
                                </tr>
                                <tr>
                                    <th>Room Number:</th>
                                    <td><?php echo htmlspecialchars($request_details['room_number']); ?></td>
                                </tr>
                                <tr>
                                    <th>Request Date:</th>
                                    <td><?php echo date('d M Y', strtotime($request_details['request_date'])); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col" style="flex: 0 0 50%; max-width: 50%; padding: 0 15px;">
                            <table class="table">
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
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <h4>Issue Description:</h4>
                        <div style="padding: 15px; background-color: #f8f9fa; border-radius: 5px; margin-top: 10px;">
                            <?php echo nl2br(htmlspecialchars($request_details['issue_description'])); ?>
                        </div>
                    </div>
                    
                    <div style="margin-top: 30px;">
                        <h4>Update Status:</h4>
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <input type="hidden" name="request_id" value="<?php echo $request_details['id']; ?>">
                            <div class="form-group">
                                <select name="status" class="form-control">
                                    <option value="pending" <?php echo $request_details['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $request_details['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="completed" <?php echo $request_details['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="rejected" <?php echo $request_details['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" name="update_status" class="btn btn-success">Update Status</button>
                            </div>
                        </form>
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
    <script>
        function filterRequests() {
            const status = document.getElementById('status-filter').value;
            window.location.href = 'maintenance.php?status=' + status;
        }
    </script>
    
    <script src="../js/script.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/modern.js"></script>
</body>
</html> 