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
    SELECT s.full_name, s.gender, s.contact_number
    FROM students s
    WHERE s.id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get room allocation details
$stmt = $conn->prepare("
    SELECT ra.id as allocation_id, ra.allocation_date, ra.status,
           r.id as room_id, r.room_number, r.room_type, r.capacity, r.fee,
           r.description, r.amenities, r.image_path
    FROM room_allocations ra
    JOIN rooms r ON ra.room_id = r.id
    WHERE ra.student_id = ? AND ra.status = 'active'
    LIMIT 1
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$room_allocation = $result->fetch_assoc();

// Get roommates if room is allocated
$roommates = [];
if ($room_allocation) {
    $stmt = $conn->prepare("
        SELECT s.full_name, s.gender, s.contact_number, ra.allocation_date
        FROM room_allocations ra
        JOIN students s ON ra.student_id = s.id
        WHERE ra.room_id = ? AND ra.status = 'active' AND ra.student_id != ?
        ORDER BY ra.allocation_date
    ");
    $stmt->bind_param("ii", $room_allocation['room_id'], $student_id);
    $stmt->execute();
    $roommates_result = $stmt->get_result();
    
    while ($roommate = $roommates_result->fetch_assoc()) {
        $roommates[] = $roommate;
    }
}

// Get allocation history for this student
$stmt = $conn->prepare("
    SELECT ra.allocation_date, ra.end_date, ra.status, r.room_number, r.room_type
    FROM room_allocations ra
    JOIN rooms r ON ra.room_id = r.id
    WHERE ra.student_id = ? AND ra.status != 'active'
    ORDER BY ra.allocation_date DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$allocation_history = $stmt->get_result();

// Calculate duration of stay
$stay_duration = 'N/A';
if ($room_allocation) {
    $allocation_date = new DateTime($room_allocation['allocation_date']);
    $today = new DateTime();
    $interval = $allocation_date->diff($today);
    
    $duration_parts = [];
    if ($interval->y > 0) {
        $duration_parts[] = $interval->y . ' year' . ($interval->y > 1 ? 's' : '');
    }
    if ($interval->m > 0) {
        $duration_parts[] = $interval->m . ' month' . ($interval->m > 1 ? 's' : '');
    }
    if ($interval->d > 0) {
        $duration_parts[] = $interval->d . ' day' . ($interval->d > 1 ? 's' : '');
    }
    
    $stay_duration = implode(', ', $duration_parts);
    if (empty($stay_duration)) {
        $stay_duration = 'Less than a day';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Status - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="../css/room-details.css">
    <link rel="stylesheet" href="../css/student.css">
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
                <li><a href="room_status.php" class="active"><i class="fas fa-bed"></i> Room Status</a></li>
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
                <i class="fas fa-<?php echo $_SESSION['message_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>

        <div class="page-header" style="margin: 20px 0;">
            <h2>Room Status</h2>
        </div>

        <?php if($room_allocation): ?>
            <div class="room-detail-container">
                <!-- Current Room Information -->
                <div class="room-info-section">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-info-circle"></i> Your Room Information</h3>
                        </div>
                        <div class="card-body">
                            <div class="room-summary">
                                <?php if(!empty($room_allocation['image_path']) && file_exists('../uploads/rooms/' . $room_allocation['image_path'])): ?>
                                    <div class="room-image-container">
                                        <img src="../uploads/rooms/<?php echo htmlspecialchars($room_allocation['image_path']); ?>" alt="Room <?php echo htmlspecialchars($room_allocation['room_number']); ?>" class="room-image">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="room-number-badge">
                                <span class="room-number"><?php echo htmlspecialchars($room_allocation['room_number']); ?></span>
                                <span class="room-type"><?php echo ucfirst(htmlspecialchars($room_allocation['room_type'])); ?> Room</span>
                            </div>
                            
                            <div class="room-specs-grid">
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-door-open"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Room Type</span>
                                        <span class="spec-value"><?php echo ucfirst(htmlspecialchars($room_allocation['room_type'])); ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-users"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Capacity</span>
                                        <span class="spec-value"><?php echo $room_allocation['capacity']; ?> Person<?php echo $room_allocation['capacity'] > 1 ? 's' : ''; ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-rupee-sign"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Monthly Fee</span>
                                        <span class="spec-value">₹<?php echo number_format($room_allocation['fee'], 2); ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="far fa-calendar-alt"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Allocation Date</span>
                                        <span class="spec-value"><?php echo date('d M Y', strtotime($room_allocation['allocation_date'])); ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-clock"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Duration of Stay</span>
                                        <span class="spec-value"><?php echo $stay_duration; ?></span>
                                    </div>
                                </div>
                                <div class="room-spec-card">
                                    <div class="spec-icon"><i class="fas fa-check-circle"></i></div>
                                    <div class="spec-detail">
                                        <span class="spec-label">Status</span>
                                        <span class="spec-value"><span class="badge badge-success">Active</span></span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if(!empty($room_allocation['description'])): ?>
                                <div class="room-description-section">
                                    <h4><i class="fas fa-align-left"></i> Room Description</h4>
                                    <div class="description-content">
                                        <?php echo nl2br(htmlspecialchars($room_allocation['description'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if(!empty($room_allocation['amenities'])): ?>
                                <div class="room-amenities-section">
                                    <h4><i class="fas fa-list-ul"></i> Room Amenities</h4>
                                    <ul class="amenities-list">
                                        <?php 
                                        $amenities = explode("\n", $room_allocation['amenities']);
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
                            
                            <div class="action-buttons">
                                <a href="maintenance.php?new_request=1&room_id=<?php echo $room_allocation['room_id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-tools"></i> Report Maintenance Issue
                                </a>
                                <a href="available_rooms.php" class="btn btn-outline">
                                    <i class="fas fa-exchange-alt"></i> Change Room
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Roommates Information -->
                <div class="room-sidebar">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-user-friends"></i> Your Roommates</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($roommates)): ?>
                                <div class="table-container">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th><i class="fas fa-user"></i> Name</th>
                                                <th><i class="fas fa-venus-mars"></i> Gender</th>
                                                <th><i class="fas fa-phone"></i> Contact</th>
                                                <th><i class="far fa-calendar"></i> Since</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($roommates as $roommate): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($roommate['full_name']); ?></td>
                                                    <td><?php echo ucfirst(htmlspecialchars($roommate['gender'])); ?></td>
                                                    <td><?php echo htmlspecialchars($roommate['contact_number']); ?></td>
                                                    <td><?php echo date('d M Y', strtotime($roommate['allocation_date'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-user-slash empty-icon"></i>
                                    <?php if ($room_allocation['capacity'] > 1): ?>
                                        <p>You currently have no roommates.</p>
                                    <?php else: ?>
                                        <p>This is a single occupancy room.</p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($room_allocation['capacity'] > 1): ?>
                                <div class="information-box">
                                    <div class="info-header">
                                        <i class="fas fa-info-circle"></i> Room Sharing Information
                                    </div>
                                    <div class="info-content">
                                        <p>This is a <?php echo $room_allocation['capacity']; ?>-person room. You currently have <?php echo count($roommates); ?> roommate(s).</p>
                                        <p>Please be considerate of your roommates and follow hostel guidelines for shared spaces.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Room Guidelines -->
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-clipboard-list"></i> Room Guidelines</h3>
                        </div>
                        <div class="card-body">
                            <ul class="guidelines-list">
                                <li><i class="fas fa-broom"></i> Keep your room clean and tidy at all times.</li>
                                <li><i class="fas fa-user-shield"></i> Respect the privacy and property of your roommates.</li>
                                <li><i class="fas fa-moon"></i> Maintain quiet hours from 10 PM to 6 AM.</li>
                                <li><i class="fas fa-hammer"></i> Do not make any structural changes to the room without permission.</li>
                                <li><i class="fas fa-exclamation-triangle"></i> Report maintenance issues promptly through the maintenance request system.</li>
                                <li><i class="fas fa-smoking-ban"></i> No smoking, alcohol, or prohibited substances allowed in the rooms.</li>
                                <li><i class="fas fa-user-friends"></i> Guests are allowed only in common areas and must leave by 8 PM.</li>
                                <li><i class="fas fa-lightbulb"></i> Conserve energy by turning off lights and electrical appliances when not in use.</li>
                                <li><i class="fas fa-lock"></i> Lock your room when you leave to secure your belongings.</li>
                                <li><i class="fas fa-phone-alt"></i> For room changes or any issues, please contact the hostel administration.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Room Allocation History -->
            <?php if ($allocation_history->num_rows > 0): ?>
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Room Allocation History</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-door-open"></i> Room Number</th>
                                        <th><i class="fas fa-home"></i> Room Type</th>
                                        <th><i class="far fa-calendar-plus"></i> From</th>
                                        <th><i class="far fa-calendar-minus"></i> To</th>
                                        <th><i class="fas fa-info-circle"></i> Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($history = $allocation_history->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($history['room_number']); ?></td>
                                            <td><?php echo ucfirst(htmlspecialchars($history['room_type'])); ?></td>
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
                    </div>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-circle"></i> No Room Allocated</h3>
                </div>
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fas fa-bed empty-icon"></i>
                        <h3>You currently don't have a room allocated</h3>
                        <p>Please contact the hostel administration for room allocation.</p>
                        <div class="action-buttons">
                            <a href="../index.php#contact" class="btn btn-primary">
                                <i class="fas fa-phone-alt"></i> Contact Administration
                            </a>
                            <a href="available_rooms.php" class="btn btn-success">
                                <i class="fas fa-search"></i> Browse Available Rooms
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Room Allocation History -->
            <?php if ($allocation_history->num_rows > 0): ?>
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Previous Room Allocations</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-door-open"></i> Room Number</th>
                                        <th><i class="fas fa-home"></i> Room Type</th>
                                        <th><i class="far fa-calendar-plus"></i> From</th>
                                        <th><i class="far fa-calendar-minus"></i> To</th>
                                        <th><i class="fas fa-info-circle"></i> Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($history = $allocation_history->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($history['room_number']); ?></td>
                                            <td><?php echo ucfirst(htmlspecialchars($history['room_type'])); ?></td>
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
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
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