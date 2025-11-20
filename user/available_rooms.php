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

// Check if this student already has a room
$stmt = $conn->prepare("
    SELECT ra.id 
    FROM room_allocations ra 
    WHERE ra.student_id = ? AND ra.status = 'active'
    LIMIT 1
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$has_room = $stmt->get_result()->num_rows > 0;

// Handle cancel booking request
if (isset($_POST['cancel_request'])) {
    $room_id = $_POST['room_id'];
    
    // Delete the pending request
    $stmt = $conn->prepare("
        DELETE FROM room_requests 
        WHERE student_id = ? AND room_id = ? AND status = 'pending'
    ");
    $stmt->bind_param("ii", $student_id, $room_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Room request cancelled successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Failed to cancel room request. Please try again.";
        $_SESSION['message_type'] = "danger";
    }
    
    // Redirect to avoid form resubmission
    header("Location: available_rooms.php");
    exit();
}

// Handle room request submission
if (isset($_POST['request_room'])) {
    $room_id = $_POST['room_id'];
    
    // Check if request already exists
    $stmt = $conn->prepare("
        SELECT id FROM room_requests 
        WHERE student_id = ? AND room_id = ? AND status = 'pending'
    ");
    $stmt->bind_param("ii", $student_id, $room_id);
    $stmt->execute();
    $existing_request = $stmt->get_result()->num_rows > 0;
    
    if ($existing_request) {
        $_SESSION['message'] = "You already have a pending request for this room.";
        $_SESSION['message_type'] = "warning";
    } else {
        // Insert new request
        $stmt = $conn->prepare("
            INSERT INTO room_requests (student_id, room_id, request_date, message, status)
            VALUES (?, ?, NOW(), ?, 'pending')
        ");
        $message = isset($_POST['message']) ? $_POST['message'] : "Room requested by student";
        $stmt->bind_param("iis", $student_id, $room_id, $message);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Room request submitted successfully! Administration will review your request.";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Failed to submit room request. Please try again.";
            $_SESSION['message_type'] = "danger";
        }
    }
    
    // Redirect to avoid form resubmission
    header("Location: available_rooms.php");
    exit();
}

// Get all available rooms with request date information
$stmt = $conn->prepare("
    SELECT r.id, r.room_number, r.room_type, r.capacity, r.fee, 
           r.description, r.amenities, r.image_path, 
           IFNULL(r.floor, '1') as floor,
           (SELECT COUNT(*) FROM room_allocations ra WHERE ra.room_id = r.id AND ra.status = 'active') as current_occupants,
           (SELECT COUNT(*) FROM room_requests rq WHERE rq.room_id = r.id AND rq.student_id = ? AND rq.status = 'pending') as has_pending_request,
           (SELECT request_date FROM room_requests rq WHERE rq.room_id = r.id AND rq.student_id = ? AND rq.status = 'pending' LIMIT 1) as request_date
    FROM rooms r
    WHERE r.availability = 1
    ORDER BY r.room_type, r.room_number
");
$stmt->bind_param("ii", $student_id, $student_id);
$stmt->execute();
$available_rooms = $stmt->get_result();

// Get room types for filtering
$room_types = [];
$stmt = $conn->prepare("SELECT DISTINCT room_type FROM rooms WHERE availability = 1 ORDER BY room_type");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $room_types[] = $row['room_type'];
}

// Get floors for filtering - use a different approach to avoid errors
$floors = [];
try {
    $stmt = $conn->prepare("SELECT DISTINCT IFNULL(floor, '1') as floor FROM rooms WHERE availability = 1 ORDER BY floor");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $floors[] = $row['floor'];
    }
} catch (Exception $e) {
    // If floor column doesn't exist, just use default values
    $floors = ['1', '2', '3'];
}

// Process filters if set
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_floor = isset($_GET['floor']) ? $_GET['floor'] : '';
$filter_capacity = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 0;

// Apply filters if any are set
$filtered_rooms = [];
while ($room = $available_rooms->fetch_assoc()) {
    $include = true;
    
    if (!empty($filter_type) && $room['room_type'] != $filter_type) {
        $include = false;
    }
    
    if (!empty($filter_floor) && $room['floor'] != $filter_floor) {
        $include = false;
    }
    
    if (!empty($filter_capacity) && $room['capacity'] != $filter_capacity) {
        $include = false;
    }
    
    if ($include) {
        $filtered_rooms[] = $room;
    }
}

// Reset the result set if filters were applied
$available_rooms = $filtered_rooms;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Rooms - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="../css/room-details.css">
    <link rel="stylesheet" href="../css/student.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .room-card {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .room-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            border-bottom: 1px solid var(--border-color);
        }
        
        .room-image-placeholder {
            height: 200px;
            background-color: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aaa;
            font-size: 3em;
        }
        
        .room-header {
            background-color: var(--primary-color);
            color: white;
            padding: 10px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .room-number {
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .room-content {
            padding: 15px;
        }
        
        .room-specs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .room-spec {
            display: flex;
            align-items: center;
        }
        
        .room-spec i {
            margin-right: 8px;
            color: var(--primary-color);
        }
        
        .room-actions {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
        }
        
        .filters-container {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filters-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
        }
        
        .room-badge {
            font-size: 0.85em;
            padding: 3px 8px;
            border-radius: 4px;
            margin-right: 5px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 50%;
            max-width: 500px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .close-modal {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close-modal:hover {
            color: black;
        }
        
        .pending-request {
            background: #ffedd1;
            border: 1px solid #ffcb7d;
        }
        
        .occupancy-info {
            margin-top: 10px;
            font-size: 0.9em;
            color: #666;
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
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="room_status.php"><i class="fas fa-bed"></i> Room Status</a></li>
                <li><a href="available_rooms.php" class="active"><i class="fas fa-search"></i> Available Rooms</a></li>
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
                <?php if($_SESSION['role'] === 'admin'): ?>
                    <a href="../add_floor_column.php?run=1" class="btn btn-primary btn-sm" style="margin-left: 10px;">Update Database Now</a>
                <?php else: ?>
                    Please contact the administrator to update the database.
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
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
            <h2><i class="fas fa-search"></i> Available Rooms</h2>
            <p>Browse and request rooms that are currently available in the hostel.</p>
        </div>

        <?php if ($has_room): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Note:</strong> You already have an active room allocation. If you request a new room, it will be considered as a room change request.
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="filters-container">
            <h3><i class="fas fa-filter"></i> Filter Rooms</h3>
            <form class="filters-form" method="GET" action="">
                <div class="filter-group">
                    <label for="type">Room Type:</label>
                    <select name="type" id="type" class="form-control">
                        <option value="">All Types</option>
                        <?php foreach ($room_types as $type): ?>
                            <option value="<?php echo $type; ?>" <?php echo $filter_type == $type ? 'selected' : ''; ?>>
                                <?php echo ucfirst($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="floor">Floor:</label>
                    <select name="floor" id="floor" class="form-control">
                        <option value="">All Floors</option>
                        <?php foreach ($floors as $floor): ?>
                            <option value="<?php echo $floor; ?>" <?php echo $filter_floor == $floor ? 'selected' : ''; ?>>
                                <?php echo $floor; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="capacity">Capacity:</label>
                    <select name="capacity" id="capacity" class="form-control">
                        <option value="">Any Capacity</option>
                        <option value="1" <?php echo $filter_capacity == 1 ? 'selected' : ''; ?>>1 Person</option>
                        <option value="2" <?php echo $filter_capacity == 2 ? 'selected' : ''; ?>>2 Persons</option>
                        <option value="3" <?php echo $filter_capacity == 3 ? 'selected' : ''; ?>>3 Persons</option>
                        <option value="4" <?php echo $filter_capacity == 4 ? 'selected' : ''; ?>>4 Persons</option>
                    </select>
                </div>
                
                <div class="filter-buttons">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="available_rooms.php" class="btn btn-outline">Clear Filters</a>
                </div>
            </form>
        </div>

        <!-- Rooms Grid -->
        <?php if (empty($available_rooms)): ?>
            <div class="empty-state">
                <i class="fas fa-bed empty-icon"></i>
                <h3>No available rooms found</h3>
                <p>There are no rooms available matching your filter criteria. Please try different filters.</p>
            </div>
        <?php else: ?>
            <div class="room-grid">
                <?php foreach ($available_rooms as $room): ?>
                    <div class="room-card <?php echo $room['has_pending_request'] > 0 ? 'pending-request' : ''; ?>">
                        <div class="room-header">
                            <span class="room-number"><?php echo htmlspecialchars($room['room_number']); ?></span>
                            <span class="room-type"><?php echo ucfirst(htmlspecialchars($room['room_type'])); ?></span>
                        </div>
                        
                        <?php if(!empty($room['image_path']) && file_exists('../uploads/rooms/' . $room['image_path'])): ?>
                            <img src="../uploads/rooms/<?php echo htmlspecialchars($room['image_path']); ?>" alt="Room <?php echo htmlspecialchars($room['room_number']); ?>" class="room-image">
                        <?php else: ?>
                            <div class="room-image-placeholder">
                                <i class="fas fa-bed"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="room-content">
                            <div class="room-specs">
                                <div class="room-spec">
                                    <i class="fas fa-users"></i>
                                    <span><?php echo htmlspecialchars($room['capacity']); ?> Person<?php echo $room['capacity'] > 1 ? 's' : ''; ?></span>
                                </div>
                                <div class="room-spec">
                                    <i class="fas fa-building"></i>
                                    <span>Floor <?php echo htmlspecialchars($room['floor']); ?></span>
                                </div>
                                <div class="room-spec">
                                    <i class="fas fa-rupee-sign"></i>
                                    <span>₹<?php echo number_format($room['fee'], 2); ?>/month</span>
                                </div>
                                <div class="room-spec">
                                    <i class="fas fa-user-check"></i>
                                    <span>
                                        <?php echo $room['current_occupants']; ?>/<?php echo $room['capacity']; ?> Occupied
                                    </span>
                                </div>
                            </div>
                            
                            <?php if ($room['has_pending_request'] > 0): ?>
                                <div class="badge badge-warning">
                                    <i class="fas fa-clock"></i> Request Pending
                                </div>
                                <?php if (!empty($room['request_date'])): ?>
                                    <div class="booking-date" style="margin-top: 8px; font-size: 0.9em; color: #666;">
                                        <i class="fas fa-calendar-alt"></i> 
                                        Requested on: <?php echo date('M d, Y', strtotime($room['request_date'])); ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if ($room['current_occupants'] > 0 && $room['current_occupants'] < $room['capacity']): ?>
                                <div class="occupancy-info">
                                    <i class="fas fa-info-circle"></i> This room is partially occupied. You would have roommates.
                                </div>
                            <?php endif; ?>
                            
                            <div class="room-actions">
                                <button class="btn btn-outline view-details-btn" data-room-id="<?php echo $room['id']; ?>" onclick="viewRoomDetails(this)">
                                    <i class="fas fa-info-circle"></i> Details
                                </button>
                                
                                <?php if ($room['has_pending_request'] == 0): ?>
                                    <button class="btn btn-primary request-room-btn" data-room-id="<?php echo $room['id']; ?>" onclick="openRequestModal(this)">
                                        <i class="fas fa-paper-plane"></i> Request Room
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-secondary" disabled>
                                        <i class="fas fa-clock"></i>  Pending
                                    </button>
                                    <button class="btn btn-danger cancel-request-btn" data-room-id="<?php echo $room['id']; ?>" onclick="cancelRequest(this)" style="margin-left: 5px;">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Room Request Modal -->
    <div id="requestModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3><i class="fas fa-paper-plane"></i> Request Room</h3>
            
            <form id="requestForm" method="POST" action="">
                <input type="hidden" name="room_id" id="request_room_id" value="">
                
                <div class="form-group">
                    <label for="message">Message (Optional):</label>
                    <textarea name="message" id="message" class="form-control" rows="3" placeholder="Any specific requirements or preferences..."></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="request_room" class="btn btn-success">
                        <i class="fas fa-paper-plane"></i> Submit Request
                    </button>
                    <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Room Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content" style="width: 70%; max-width: 800px;">
            <span class="close-modal" onclick="closeDetailsModal()">&times;</span>
            <h3><i class="fas fa-info-circle"></i> Room Details</h3>
            
            <div id="roomDetailsContent">
                <!-- This will be populated with AJAX -->
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i> Loading room details...
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Request Modal -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeCancelModal()">&times;</span>
            <h3><i class="fas fa-exclamation-triangle"></i> Cancel Room Request</h3>
            
            <p>Are you sure you want to cancel your room request? This action cannot be undone.</p>
            
            <form id="cancelForm" method="POST" action="">
                <input type="hidden" name="room_id" id="cancel_room_id" value="">
                
                <div class="form-group">
                    <button type="submit" name="cancel_request" class="btn btn-danger">
                        <i class="fas fa-times"></i> Yes, Cancel Request
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeCancelModal()">No, Keep Request</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
    <script src="../js/modern.js"></script>
    <script>
        // Open request modal
        function openRequestModal(btn) {
            const roomId = btn.getAttribute('data-room-id');
            document.getElementById('request_room_id').value = roomId;
            document.getElementById('requestModal').style.display = 'block';
        }
        
        // Close modal
        function closeModal() {
            document.getElementById('requestModal').style.display = 'none';
        }
        
        // View room details
        function viewRoomDetails(btn) {
            const roomId = btn.getAttribute('data-room-id');
            document.getElementById('detailsModal').style.display = 'block';
            document.getElementById('roomDetailsContent').innerHTML = `
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i> Loading room details...
                </div>
            `;
            
            // In a real implementation, this would fetch details via AJAX
            // For now, we'll just show the details we already have
            const roomCard = btn.closest('.room-card');
            const roomNumber = roomCard.querySelector('.room-number').textContent;
            const roomType = roomCard.querySelector('.room-type').textContent;
            const roomImage = roomCard.querySelector('.room-image');
            const roomSpecs = roomCard.querySelectorAll('.room-spec');
            
            let imageHtml = '';
            if (roomImage) {
                imageHtml = `<img src="${roomImage.src}" alt="${roomNumber}" style="max-width: 100%; border-radius: 8px;">`;
            } else {
                imageHtml = `
                    <div style="height: 200px; background-color: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #aaa; font-size: 3em; border-radius: 8px;">
                        <i class="fas fa-bed"></i>
                    </div>
                `;
            }
            
            let specsHtml = '<div class="room-details-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px;">';
            roomSpecs.forEach(spec => {
                specsHtml += `
                    <div class="room-detail-item" style="display: flex; align-items: center;">
                        ${spec.innerHTML}
                    </div>
                `;
            });
            specsHtml += '</div>';
            
            document.getElementById('roomDetailsContent').innerHTML = `
                <h2>${roomNumber} - ${roomType}</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                    <div>${imageHtml}</div>
                    <div>
                        <h4>Room Specifications</h4>
                        ${specsHtml}
                        
                        <div style="margin-top: 20px;">
                            <button class="btn btn-primary" onclick="openRequestModal(document.querySelector('[data-room-id=\\'${roomId}\\']'))">
                                <i class="fas fa-paper-plane"></i> Request This Room
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }
        
        // Close details modal
        function closeDetailsModal() {
            document.getElementById('detailsModal').style.display = 'none';
        }
        
        // Cancel request functions
        function cancelRequest(btn) {
            const roomId = btn.getAttribute('data-room-id');
            document.getElementById('cancel_room_id').value = roomId;
            document.getElementById('cancelModal').style.display = 'block';
        }
        
        function closeCancelModal() {
            document.getElementById('cancelModal').style.display = 'none';
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const requestModal = document.getElementById('requestModal');
            const detailsModal = document.getElementById('detailsModal');
            const cancelModal = document.getElementById('cancelModal');
            
            if (event.target == requestModal) {
                requestModal.style.display = 'none';
            }
            
            if (event.target == detailsModal) {
                detailsModal.style.display = 'none';
            }
            
            if (event.target == cancelModal) {
                cancelModal.style.display = 'none';
            }
        }
    </script>
</body>
</html> 