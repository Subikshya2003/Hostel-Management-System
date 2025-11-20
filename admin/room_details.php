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

// Check if room ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = "Room ID is required";
    $_SESSION['message_type'] = "danger";
    header("Location: rooms.php");
    exit();
}

$room_id = (int)$_GET['id'];

// Get room details
$stmt = $conn->prepare("
    SELECT * FROM rooms 
    WHERE id = ?
");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['message'] = "Room not found";
    $_SESSION['message_type'] = "danger";
    header("Location: rooms.php");
    exit();
}

$room = $result->fetch_assoc();

// Get current occupants (active allocations)
$stmt = $conn->prepare("
    SELECT ra.id, ra.allocation_date, s.id as student_id, s.full_name, s.contact_number
    FROM room_allocations ra
    JOIN students s ON ra.student_id = s.id
    WHERE ra.room_id = ? AND ra.status = 'active'
    ORDER BY ra.allocation_date
");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$occupants = $stmt->get_result();

// Get maintenance history for the room
$stmt = $conn->prepare("
    SELECT mr.id, mr.issue_description, mr.request_date, mr.status, mr.completed_date,
           s.full_name as student_name
    FROM maintenance_requests mr
    JOIN students s ON mr.student_id = s.id
    WHERE mr.room_id = ?
    ORDER BY mr.request_date DESC
    LIMIT 10
");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$maintenance_history = $stmt->get_result();

// Get allocation history for the room
$stmt = $conn->prepare("
    SELECT ra.id, ra.allocation_date, ra.end_date, ra.status,
           s.id as student_id, s.full_name
    FROM room_allocations ra
    JOIN students s ON ra.student_id = s.id
    WHERE ra.room_id = ? AND ra.status != 'active'
    ORDER BY ra.allocation_date DESC
    LIMIT 10
");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$allocation_history = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Details - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="../css/room-details.css">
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
                <li><a href="rooms.php" class="active"><i class="fas fa-door-open"></i> Rooms</a></li>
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
                <i class="fas fa-<?php echo $_SESSION['message_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0;">
            <h2>Room Details: <?php echo htmlspecialchars($room['room_number']); ?></h2>
            <div>
                <a href="rooms.php?edit_id=<?php echo $room['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Room
                </a>
                <a href="rooms.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Rooms
                </a>
            </div>
        </div>

        <div class="room-detail-container">
            <!-- Room Information -->
            <div class="room-info-section">
                <div class="card">
                    <div class="card-header" style="background-color: <?php echo $room['availability'] ? 'var(--success-color)' : 'var(--danger-color)'; ?>; color: white;">
                        <h3><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($room['room_number']); ?> - <?php echo ucfirst(htmlspecialchars($room['room_type'])); ?> Room</h3>
                    </div>
                    <div class="card-body">
                        <?php if(!empty($room['image_path']) && file_exists('../uploads/rooms/' . $room['image_path'])): ?>
                            <div style="margin-bottom: 20px; text-align: center;">
                                <img src="../uploads/rooms/<?php echo htmlspecialchars($room['image_path']); ?>" alt="Room <?php echo htmlspecialchars($room['room_number']); ?>" style="max-width: 100%; max-height: 300px; border-radius: var(--border-radius); box-shadow: var(--card-shadow);">
                            </div>
                        <?php endif; ?>
                        
                        <div class="room-specifications">
                            <div class="room-specs-grid">
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-door-open"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Room Number</span>
                                        <span class="spec-value"><?php echo htmlspecialchars($room['room_number']); ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-home"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Room Type</span>
                                        <span class="spec-value"><?php echo ucfirst(htmlspecialchars($room['room_type'])); ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-users"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Capacity</span>
                                        <span class="spec-value"><?php echo $room['capacity']; ?> Person<?php echo $room['capacity'] > 1 ? 's' : ''; ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-rupee-sign"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Monthly Fee</span>
                                        <span class="spec-value">₹<?php echo number_format($room['fee'], 2); ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-check-circle"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Status</span>
                                        <span class="spec-value">
                                            <?php if ($room['availability']): ?>
                                                <span class="badge badge-success">Available</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Not Available</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-user-friends"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Current Occupants</span>
                                        <span class="spec-value"><?php echo $occupants->num_rows; ?> / <?php echo $room['capacity']; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if(!empty($room['description'])): ?>
                            <div class="room-description-section">
                                <h4><i class="fas fa-align-left"></i> Description</h4>
                                <div class="description-content">
                                    <?php echo nl2br(htmlspecialchars($room['description'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(!empty($room['amenities'])): ?>
                            <div class="room-amenities-section">
                                <h4><i class="fas fa-list-ul"></i> Amenities</h4>
                                <ul class="amenities-list">
                                    <?php 
                                    $amenities = explode("\n", $room['amenities']);
                                    foreach($amenities as $amenity):
                                        if(trim($amenity)):
                                    ?>
                                    <li><i class="fas fa-check"></i> <?php echo htmlspecialchars(trim($amenity)); ?></li>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Maintenance History -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-tools"></i> Maintenance History</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($maintenance_history->num_rows > 0): ?>
                            <div class="table-container" style="max-height: 300px; overflow-y: auto;">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-user"></i> Student</th>
                                            <th><i class="fas fa-exclamation-triangle"></i> Issue</th>
                                            <th><i class="far fa-calendar-alt"></i> Date</th>
                                            <th><i class="fas fa-info-circle"></i> Status</th>
                                            <th><i class="fas fa-check-circle"></i> Completed</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($maintenance = $maintenance_history->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($maintenance['student_name']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($maintenance['issue_description'], 0, 50)) . (strlen($maintenance['issue_description']) > 50 ? '...' : ''); ?></td>
                                                <td><?php echo date('d M Y', strtotime($maintenance['request_date'])); ?></td>
                                                <td>
                                                    <?php if ($maintenance['status'] == 'pending'): ?>
                                                        <span class="badge badge-warning">Pending</span>
                                                    <?php elseif ($maintenance['status'] == 'in_progress'): ?>
                                                        <span class="badge badge-primary">In Progress</span>
                                                    <?php elseif ($maintenance['status'] == 'completed'): ?>
                                                        <span class="badge badge-success">Completed</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Rejected</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $maintenance['completed_date'] ? date('d M Y', strtotime($maintenance['completed_date'])) : '-'; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-tools empty-icon"></i>
                                <p>No maintenance history found for this room.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Occupants and History -->
            <div class="room-sidebar">
                <!-- Current Occupants -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-users"></i> Current Occupants</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($occupants->num_rows > 0): ?>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-user"></i> Student</th>
                                            <th><i class="fas fa-phone"></i> Contact</th>
                                            <th><i class="far fa-calendar"></i> Since</th>
                                            <th><i class="fas fa-cog"></i> Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($occupant = $occupants->fetch_assoc()): ?>
                                            <tr>
                                                <td><a href="student_details.php?id=<?php echo $occupant['student_id']; ?>"><?php echo htmlspecialchars($occupant['full_name']); ?></a></td>
                                                <td><?php echo htmlspecialchars($occupant['contact_number']); ?></td>
                                                <td><?php echo date('d M Y', strtotime($occupant['allocation_date'])); ?></td>
                                                <td>
                                                    <a href="allocations.php?end_id=<?php echo $occupant['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Are you sure you want to end this allocation?">
                                                        <i class="fas fa-times"></i> End
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <?php if ($occupants->num_rows < $room['capacity']): ?>
                                <div class="action-buttons">
                                    <a href="allocations.php?room_id=<?php echo $room['id']; ?>" class="btn btn-primary">
                                        <i class="fas fa-user-plus"></i> Allocate Student
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-user-slash empty-icon"></i>
                                <p>No students currently occupying this room.</p>
                                <div class="action-buttons">
                                    <a href="allocations.php?room_id=<?php echo $room['id']; ?>" class="btn btn-primary">
                                        <i class="fas fa-user-plus"></i> Allocate Student
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Allocation History -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Allocation History</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($allocation_history->num_rows > 0): ?>
                            <div class="table-container" style="max-height: 300px; overflow-y: auto;">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-user"></i> Student</th>
                                            <th><i class="far fa-calendar-plus"></i> From</th>
                                            <th><i class="far fa-calendar-minus"></i> To</th>
                                            <th><i class="fas fa-info-circle"></i> Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($history = $allocation_history->fetch_assoc()): ?>
                                            <tr>
                                                <td><a href="student_details.php?id=<?php echo $history['student_id']; ?>"><?php echo htmlspecialchars($history['full_name']); ?></a></td>
                                                <td><?php echo date('d M Y', strtotime($history['allocation_date'])); ?></td>
                                                <td><?php echo $history['end_date'] ? date('d M Y', strtotime($history['end_date'])) : '-'; ?></td>
                                                <td>
                                                    <?php if ($history['status'] == 'expired'): ?>
                                                        <span class="badge badge-warning">Expired</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Cancelled</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-history empty-icon"></i>
                                <p>No allocation history found for this room.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Room Actions -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-cogs"></i> Room Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="action-buttons">
                            <a href="rooms.php?edit_id=<?php echo $room['id']; ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-edit"></i> Edit Room Details
                            </a>
                            
                            <?php if ($occupants->num_rows == 0): ?>
                                <a href="rooms.php?delete_id=<?php echo $room['id']; ?>" class="btn btn-danger btn-block" data-confirm="Are you sure you want to delete this room?">
                                    <i class="fas fa-trash"></i> Delete Room
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($occupants->num_rows < $room['capacity']): ?>
                                <a href="allocations.php?room_id=<?php echo $room['id']; ?>" class="btn btn-success btn-block">
                                    <i class="fas fa-user-plus"></i> Allocate Student
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
    <script src="../js/modern.js"></script>
</body>
</html> 