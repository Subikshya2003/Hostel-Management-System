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

// Handle room deallocation
if (isset($_GET['deallocate']) && !empty($_GET['deallocate'])) {
    $allocation_id = (int)$_GET['deallocate'];
    
    // Get room_id to update room availability
    $stmt = $conn->prepare("SELECT room_id FROM room_allocations WHERE id = ?");
    $stmt->bind_param("i", $allocation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $room_id = $result->fetch_assoc()['room_id'];
        
        // Update allocation status
        $stmt = $conn->prepare("UPDATE room_allocations SET status = 'expired', end_date = CURDATE() WHERE id = ?");
        $stmt->bind_param("i", $allocation_id);
        
        if ($stmt->execute()) {
            // Update room availability
            $stmt = $conn->prepare("UPDATE rooms SET availability = 1 WHERE id = ?");
            $stmt->bind_param("i", $room_id);
            $stmt->execute();
            
            $_SESSION['message'] = "Room deallocated successfully";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
    } else {
        $_SESSION['message'] = "Allocation not found";
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: allocations.php");
    exit();
}

// Handle allocation form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['allocate_room'])) {
    $student_id = (int)$_POST['student_id'];
    $room_id = (int)$_POST['room_id'];
    $allocation_date = $_POST['allocation_date'];
    
    // Validate input
    $errors = [];
    
    if (empty($student_id)) {
        $errors[] = "Student is required";
    }
    
    if (empty($room_id)) {
        $errors[] = "Room is required";
    }
    
    if (empty($allocation_date)) {
        $errors[] = "Allocation date is required";
    }
    
    // Check if student already has an active allocation
    $stmt = $conn->prepare("SELECT id FROM room_allocations WHERE student_id = ? AND status = 'active'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $errors[] = "Student already has an active room allocation";
    }
    
    // Check if room is available
    $stmt = $conn->prepare("SELECT availability FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $room = $result->fetch_assoc();
        if (!$room['availability']) {
            $errors[] = "Selected room is not available";
        }
    } else {
        $errors[] = "Room not found";
    }
    
    if (empty($errors)) {
        // Insert allocation
        $stmt = $conn->prepare("INSERT INTO room_allocations (student_id, room_id, allocation_date, status) VALUES (?, ?, ?, 'active')");
        $stmt->bind_param("iis", $student_id, $room_id, $allocation_date);
        
        if ($stmt->execute()) {
            // Update room availability
            $stmt = $conn->prepare("UPDATE rooms SET availability = 0 WHERE id = ?");
            $stmt->bind_param("i", $room_id);
            $stmt->execute();
            
            $_SESSION['message'] = "Room allocated successfully";
            $_SESSION['message_type'] = "success";
            header("Location: allocations.php");
            exit();
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
    } else {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}

// Get allocation history with filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$query = "
    SELECT ra.id, ra.allocation_date, ra.end_date, ra.status, 
           s.id as student_id, s.full_name as student_name, 
           r.id as room_id, r.room_number, r.room_type, r.fee
    FROM room_allocations ra
    JOIN students s ON ra.student_id = s.id
    JOIN rooms r ON ra.room_id = r.id
";

$params = [];
$types = "";

// Apply status filter
if ($status_filter !== 'all') {
    $query .= " WHERE ra.status = ?";
    $params[] = $status_filter;
    $types .= "s";
    
    // Apply search filter if provided
    if (!empty($search)) {
        $query .= " AND (s.full_name LIKE ? OR r.room_number LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "ss";
    }
} else if (!empty($search)) {
    // Only apply search filter
    $query .= " WHERE s.full_name LIKE ? OR r.room_number LIKE ?";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

$query .= " ORDER BY ra.allocation_date DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$allocations = $stmt->get_result();

// Get available rooms for allocation
$stmt = $conn->prepare("SELECT id, room_number, room_type, capacity, fee FROM rooms WHERE availability = 1 ORDER BY room_number");
$stmt->execute();
$available_rooms = $stmt->get_result();

// Get students without active allocations
$stmt = $conn->prepare("
    SELECT s.id, s.full_name
    FROM students s
    LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.status = 'active'
    WHERE ra.id IS NULL
    ORDER BY s.full_name
");
$stmt->execute();
$available_students = $stmt->get_result();

// Check if specific student is selected
$selected_student = null;
if (isset($_GET['student_id']) && !empty($_GET['student_id'])) {
    $student_id = (int)$_GET['student_id'];
    $stmt = $conn->prepare("SELECT id, full_name FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $selected_student = $result->fetch_assoc();
    }
}

// Check if changing room for an allocation
$change_allocation = null;
if (isset($_GET['change']) && !empty($_GET['change'])) {
    $allocation_id = (int)$_GET['change'];
    $stmt = $conn->prepare("
        SELECT ra.id, ra.student_id, s.full_name as student_name, ra.room_id, r.room_number
        FROM room_allocations ra
        JOIN students s ON ra.student_id = s.id
        JOIN rooms r ON ra.room_id = r.id
        WHERE ra.id = ? AND ra.status = 'active'
    ");
    $stmt->bind_param("i", $allocation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $change_allocation = $result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Allocations - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
         <div class="navbar">
            <a href="../index.php" class="logo" style="font-family: 'Arial', sans-serif; font-weight: bold; font-size: 1.5rem;" ><i class="fas fa-building"></i> SP Hostel</a>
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
            <h2><?php echo $change_allocation ? 'Change Room Allocation' : 'Room Allocations'; ?></h2>
            <?php if(!$change_allocation && !$selected_student): ?>
                <button class="btn btn-primary" id="allocate-btn" onclick="toggleAllocationForm()">Allocate New Room</button>
            <?php endif; ?>
        </div>

        <!-- Room Allocation Form -->
        <?php if($change_allocation || $selected_student || isset($_GET['allocate_new'])): ?>
            <div class="form-container" id="allocation-form">
                <h3 class="form-title">
                    <?php if($change_allocation): ?>
                        Change Room for <?php echo htmlspecialchars($change_allocation['student_name']); ?>
                    <?php elseif($selected_student): ?>
                        Allocate Room to <?php echo htmlspecialchars($selected_student['full_name']); ?>
                    <?php else: ?>
                        Allocate New Room
                    <?php endif; ?>
                </h3>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <?php if($change_allocation): ?>
                        <input type="hidden" name="allocation_id" value="<?php echo $change_allocation['id']; ?>">
                        <input type="hidden" name="student_id" value="<?php echo $change_allocation['student_id']; ?>">
                        
                        <div class="form-group">
                            <label for="current_room">Current Room</label>
                            <input type="text" id="current_room" class="form-control" value="<?php echo htmlspecialchars($change_allocation['room_number']); ?>" readonly>
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <label for="student_id">Student</label>
                            <?php if($selected_student): ?>
                                <input type="hidden" name="student_id" value="<?php echo $selected_student['id']; ?>">
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($selected_student['full_name']); ?>" readonly>
                            <?php else: ?>
                                <select id="student_id" name="student_id" class="form-control" required>
                                    <option value="">Select Student</option>
                                    <?php while ($student = $available_students->fetch_assoc()): ?>
                                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['full_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="room_id">Room</label>
                        <select id="room_id" name="room_id" class="form-control" required>
                            <option value="">Select Room</option>
                            <?php while ($room = $available_rooms->fetch_assoc()): ?>
                                <option value="<?php echo $room['id']; ?>">
                                    <?php echo htmlspecialchars($room['room_number']); ?> 
                                    (<?php echo ucfirst($room['room_type']); ?> - 
                                    Capacity: <?php echo $room['capacity']; ?> - 
                                    Fee: ₹<?php echo number_format($room['fee'], 2); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="allocation_date">Allocation Date</label>
                        <input type="date" id="allocation_date" name="allocation_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group" style="display: flex; justify-content: space-between;">
                        <button type="submit" name="allocate_room" class="btn btn-success">
                            <?php echo $change_allocation ? 'Change Room' : 'Allocate Room'; ?>
                        </button>
                        <a href="allocations.php" class="btn btn-danger">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Filter and Search Section -->
        <div class="filter-section" style="margin: 20px 0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <label for="status-filter">Filter by status:</label>
                <select id="status-filter" class="form-control" style="width: auto; display: inline-block; margin-left: 10px;" onchange="filterAllocations()">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Allocations</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="expired" <?php echo $status_filter === 'expired' ? 'selected' : ''; ?>>Expired</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            
            <div>
                <form action="allocations.php" method="get" style="display: flex; gap: 10px;">
                    <?php if($status_filter !== 'all'): ?>
                        <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                    <?php endif; ?>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Search by student name or room number" value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if(!empty($search)): ?>
                        <a href="allocations.php<?php echo $status_filter !== 'all' ? '?status=' . $status_filter : ''; ?>" class="btn btn-danger">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Allocations List -->
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Room</th>
                        <th>Room Type</th>
                        <th>Fee</th>
                        <th>Allocation Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($allocations->num_rows > 0): ?>
                        <?php while ($allocation = $allocations->fetch_assoc()): ?>
                            <tr>
                                <td><a href="student_details.php?id=<?php echo $allocation['student_id']; ?>"><?php echo htmlspecialchars($allocation['student_name']); ?></a></td>
                                <td><?php echo htmlspecialchars($allocation['room_number']); ?></td>
                                <td><?php echo ucfirst(htmlspecialchars($allocation['room_type'])); ?></td>
                                <td>₹<?php echo number_format($allocation['fee'], 2); ?></td>
                                <td><?php echo date('d M Y', strtotime($allocation['allocation_date'])); ?></td>
                                <td><?php echo $allocation['end_date'] ? date('d M Y', strtotime($allocation['end_date'])) : '-'; ?></td>
                                <td>
                                    <?php if ($allocation['status'] == 'active'): ?>
                                        <span style="color: var(--success-color);">Active</span>
                                    <?php elseif ($allocation['status'] == 'expired'): ?>
                                        <span style="color: var(--warning-color);">Expired</span>
                                    <?php else: ?>
                                        <span style="color: var(--danger-color);">Cancelled</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($allocation['status'] == 'active'): ?>
                                        <a href="allocations.php?change=<?php echo $allocation['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">Change Room</a>
                                        <a href="allocations.php?deallocate=<?php echo $allocation['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;" data-confirm="Are you sure you want to deallocate this room?">Deallocate</a>
                                    <?php else: ?>
                                        <span style="color: var(--gray-color);">No actions available</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">No room allocations found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer style="background-color: #343a40; color: #fff; text-align: center; padding: 20px 0; margin-top: 40px;">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function toggleAllocationForm() {
            window.location.href = 'allocations.php?allocate_new=1';
        }
        
        function filterAllocations() {
            const status = document.getElementById('status-filter').value;
            window.location.href = 'allocations.php?status=' + status;
        }
    </script>
    
    <!-- <script src="../js/script.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/modern.js"></script> -->
</body>
</html> 