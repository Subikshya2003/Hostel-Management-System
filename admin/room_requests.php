<?php
session_start();
require_once '../db_connection.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Check if allocated_by column exists
$show_db_update_message = false;
try {
    $check_sql = "SHOW COLUMNS FROM `room_allocations` LIKE 'allocated_by'";
    $result = $conn->query($check_sql);
    if ($result->num_rows == 0) {
        $show_db_update_message = true;
    }
} catch (Exception $e) {
    $show_db_update_message = true;
}

// Process room request approval or rejection
if (isset($_POST['update_request'])) {
    $request_id = $_POST['request_id'];
    $status = $_POST['status'];
    $admin_response = $_POST['admin_response'];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update request status
        $stmt = $conn->prepare("
            UPDATE room_requests 
            SET status = ?, 
                admin_response = ?, 
                responded_by = ?, 
                response_date = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("ssii", $status, $admin_response, $_SESSION['user_id'], $request_id);
        $stmt->execute();
        
        // If approved, need to handle the room allocation
        if ($status === 'approved') {
            // Get request details
            $stmt = $conn->prepare("
                SELECT student_id, room_id FROM room_requests WHERE id = ?
            ");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            
            // Check if student already has a room
            $stmt = $conn->prepare("
                SELECT id, room_id FROM room_allocations 
                WHERE student_id = ? AND status = 'active'
            ");
            $stmt->bind_param("i", $request['student_id']);
            $stmt->execute();
            $existing_allocation = $stmt->get_result()->fetch_assoc();
            
            if ($existing_allocation) {
                // Update existing allocation (room change)
                $stmt = $conn->prepare("
                    UPDATE room_allocations 
                    SET status = 'expired', 
                        end_date = NOW() 
                    WHERE id = ?
                ");
                $stmt->bind_param("i", $existing_allocation['id']);
                $stmt->execute();
                
                // Set old room as available
                $stmt = $conn->prepare("
                    UPDATE rooms 
                    SET availability = 1 
                    WHERE id = ?
                ");
                $stmt->bind_param("i", $existing_allocation['room_id']);
                $stmt->execute();
            }
            
            // Create new allocation
            $stmt = $conn->prepare("
                INSERT INTO room_allocations (student_id, room_id, allocation_date, status, allocated_by)
                VALUES (?, ?, NOW(), 'active', ?)
            ");
            $stmt->bind_param("iii", $request['student_id'], $request['room_id'], $_SESSION['user_id']);
            
            // If the above fails due to allocated_by column not existing, try without it
            if (!$stmt->execute()) {
                // Check if the error is due to missing column
                if (strpos($conn->error, "allocated_by") !== false) {
                    // Try again without the allocated_by column
                    $stmt = $conn->prepare("
                        INSERT INTO room_allocations (student_id, room_id, allocation_date, status)
                        VALUES (?, ?, NOW(), 'active')
                    ");
                    $stmt->bind_param("ii", $request['student_id'], $request['room_id']);
                    $stmt->execute();
                } else {
                    // If it's another error, throw an exception
                    throw new Exception($conn->error);
                }
            }
            
            // Check if room is full after this allocation
            $stmt = $conn->prepare("
                SELECT r.capacity, 
                       (SELECT COUNT(*) FROM room_allocations ra 
                        WHERE ra.room_id = r.id AND ra.status = 'active') as current_occupants
                FROM rooms r
                WHERE r.id = ?
            ");
            $stmt->bind_param("i", $request['room_id']);
            $stmt->execute();
            $room = $stmt->get_result()->fetch_assoc();
            
            // If room is now full, update availability
            if ($room['current_occupants'] >= $room['capacity']) {
                $stmt = $conn->prepare("
                    UPDATE rooms 
                    SET availability = 0 
                    WHERE id = ?
                ");
                $stmt->bind_param("i", $request['room_id']);
                $stmt->execute();
            }
        }
        
        // Commit the transaction
        $conn->commit();
        
        $_SESSION['message'] = "Room request has been " . ($status === 'approved' ? 'approved' : 'rejected') . " successfully!";
        $_SESSION['message_type'] = "success";
    } catch (Exception $e) {
        // Roll back the transaction on error
        $conn->rollback();
        
        $_SESSION['message'] = "Error processing room request: " . $e->getMessage();
        $_SESSION['message_type'] = "danger";
    }
    
    // Redirect to avoid form resubmission
    header("Location: room_requests.php");
    exit();
}

// Get all room requests with student and room details
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Base query
$query = "
    SELECT rr.id, rr.request_date, rr.message, rr.status, rr.admin_response, rr.response_date,
           s.id as student_id, s.full_name as student_name, s.contact_number,
           r.id as room_id, r.room_number, r.room_type, r.capacity, r.fee,
           u.username as admin_username
    FROM room_requests rr
    JOIN students s ON rr.student_id = s.id
    JOIN rooms r ON rr.room_id = r.id
    LEFT JOIN users u ON rr.responded_by = u.id
";

// Add filters
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_clauses[] = "(s.full_name LIKE ? OR r.room_number LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if (!empty($status_filter)) {
    $where_clauses[] = "rr.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY 
    CASE 
        WHEN rr.status = 'pending' THEN 0
        WHEN rr.status = 'approved' THEN 1
        WHEN rr.status = 'rejected' THEN 2
        ELSE 3
    END,
    rr.request_date DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Requests - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- <style>
        .request-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .request-title {
            font-size: 1.1em;
            font-weight: bold;
        }
        
        .request-status {
            font-size: 0.9em;
            padding: 3px 10px;
            border-radius: 15px;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .request-content {
            padding: 15px;
            display: flex;
            gap: 20px;
        }
        
        .request-details {
            flex: 1;
        }
        
        .request-info {
            margin-bottom: 15px;
        }
        
        .request-info h4 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 1em;
            color: #666;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        .detail-label {
            font-weight: bold;
            color: #555;
        }
        
        .response-section {
            flex: 1;
            border-left: 1px solid #eee;
            padding-left: 20px;
        }
        
        .request-footer {
            padding: 15px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .no-requests {
            text-align: center;
            padding: 50px 0;
        }
        
        .no-requests i {
            font-size: 48px;
            color: #ccc;
            margin-bottom: 15px;
        }
        
        .filters-form {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .filter-group {
            flex: 1;
        }
    </style> -->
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
                <li><a href="room_requests.php" class="active"><i class="fas fa-envelope"></i> Room Requests</a></li>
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
                <a href="../add_allocated_by_column.php?run=1" class="btn btn-primary btn-sm" style="margin-left: 10px;">Update Database Now</a>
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

        <div class="page-header" style="margin: 20px 0;">
            <h2></i> Room Requests</h2>
            <p>Manage student room requests.</p>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <h3 class="mb-3"><i class="fas fa-filter"></i> Filter Requests</h3>
                <form class="filters-form" method="GET" action="">
                    <div class="filter-group">
                        <input type="text" name="search" class="form-control" placeholder="Search by student name or room number" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="room_requests.php" class="btn btn-outline">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Requests List -->
        <?php if ($requests->num_rows == 0): ?>
            <div class="no-requests">
                <i class="fas fa-inbox"></i>
                <h3>No room requests found</h3>
                <p>There are no room requests matching your filter criteria.</p>
            </div>
        <?php else: ?>
            <div class="request-list">
                <?php while ($request = $requests->fetch_assoc()): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <div class="request-title">
                                Request from <?php echo htmlspecialchars($request['student_name']); ?> for Room <?php echo htmlspecialchars($request['room_number']); ?>
                            </div>
                            <div class="request-status status-<?php echo $request['status']; ?>">
                                <?php echo ucfirst($request['status']); ?>
                            </div>
                        </div>
                        
                        <div class="request-content">
                            <div class="request-details">
                                <div class="request-info">
                                    <h4>Student Information</h4>
                                    <div class="detail-row">
                                        <span class="detail-label">Name:</span>
                                        <span><?php echo htmlspecialchars($request['student_name']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Contact:</span>
                                        <span><?php echo htmlspecialchars($request['contact_number']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Request Date:</span>
                                        <span><?php echo date('d M Y, h:i A', strtotime($request['request_date'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="request-info">
                                    <h4>Room Information</h4>
                                    <div class="detail-row">
                                        <span class="detail-label">Room Number:</span>
                                        <span><?php echo htmlspecialchars($request['room_number']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Type:</span>
                                        <span><?php echo ucfirst(htmlspecialchars($request['room_type'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Capacity:</span>
                                        <span><?php echo $request['capacity']; ?> Person<?php echo $request['capacity'] > 1 ? 's' : ''; ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Fee:</span>
                                        <span>₹<?php echo number_format($request['fee'], 2); ?>/month</span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($request['message'])): ?>
                                    <div class="request-info">
                                        <h4>Student's Message</h4>
                                        <div style="background-color: #f9f9f9; padding: 10px; border-radius: 5px;">
                                            <?php echo nl2br(htmlspecialchars($request['message'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="response-section">
                                <?php if ($request['status'] !== 'pending'): ?>
                                    <div class="request-info">
                                        <h4>Response Information</h4>
                                        <div class="detail-row">
                                            <span class="detail-label">Status:</span>
                                            <span><?php echo ucfirst($request['status']); ?></span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Response Date:</span>
                                            <span><?php echo date('d M Y, h:i A', strtotime($request['response_date'])); ?></span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Responded By:</span>
                                            <span><?php echo htmlspecialchars($request['admin_username']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($request['admin_response'])): ?>
                                        <div class="request-info">
                                            <h4>Admin Response</h4>
                                            <div style="background-color: #f9f9f9; padding: 10px; border-radius: 5px;">
                                                <?php echo nl2br(htmlspecialchars($request['admin_response'])); ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <form method="POST" action="" id="request_form_<?php echo $request['id']; ?>">
                                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                        
                                        <div class="form-group">
                                            <label for="status_<?php echo $request['id']; ?>">Update Status:</label>
                                            <select name="status" id="status_<?php echo $request['id']; ?>" class="form-control" required>
                                                <option value="approved">Approve Request</option>
                                                <option value="rejected">Reject Request</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="admin_response_<?php echo $request['id']; ?>">Response Message:</label>
                                            <textarea name="admin_response" id="admin_response_<?php echo $request['id']; ?>" class="form-control" rows="3" placeholder="Enter your response to the student..."></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <button type="submit" name="update_request" class="btn btn-primary">
                                                <i class="fas fa-paper-plane"></i> Submit Response
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($request['status'] === 'pending'): ?>
                            <div class="request-footer">
                                <button type="button" class="btn btn-success approve-btn" 
                                        onclick="document.getElementById('status_<?php echo $request['id']; ?>').value='approved'; document.getElementById('request_form_<?php echo $request['id']; ?>').submit();">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button type="button" class="btn btn-danger reject-btn"
                                        onclick="document.getElementById('status_<?php echo $request['id']; ?>').value='rejected'; document.getElementById('request_form_<?php echo $request['id']; ?>').submit();">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Mobile menu toggle
            $('.menu-toggle').click(function() {
                $('.navbar .nav-links').toggleClass('active');
            });
        });
    </script>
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
