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

// Handle Delete Student
if (isset($_GET['delete_id'])) {
    $student_id = (int)$_GET['delete_id'];
    
    // Check if student has active room allocation
    $stmt = $conn->prepare("SELECT id FROM room_allocations WHERE student_id = ? AND status = 'active'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $_SESSION['message'] = "Cannot delete student. They have an active room allocation.";
        $_SESSION['message_type'] = "danger";
    } else {
        // Get user_id to delete user account as well
        $stmt = $conn->prepare("SELECT user_id FROM students WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_id = null;
        
        if ($result->num_rows > 0) {
            $user_id = $result->fetch_assoc()['user_id'];
        }
        
        // Delete student record
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        
        if ($stmt->execute()) {
            // If user_id is available, delete user account too
            if ($user_id) {
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
            }
            
            $_SESSION['message'] = "Student deleted successfully";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
    }
    
    $stmt->close();
    header("Location: students.php");
    exit();
}

// Get student information
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    $searchTerm = "%$search%";
    $stmt = $conn->prepare("
        SELECT s.*, u.username, u.email, 
            (SELECT COUNT(*) FROM room_allocations ra WHERE ra.student_id = s.id AND ra.status = 'active') as has_room
        FROM students s
        LEFT JOIN users u ON s.user_id = u.id
        WHERE s.full_name LIKE ? OR u.username LIKE ? OR s.contact_number LIKE ?
        ORDER BY s.full_name
    ");
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
} else {
    $stmt = $conn->prepare("
        SELECT s.*, u.username, u.email, 
            (SELECT COUNT(*) FROM room_allocations ra WHERE ra.student_id = s.id AND ra.status = 'active') as has_room
        FROM students s
        LEFT JOIN users u ON s.user_id = u.id
        ORDER BY s.full_name
    ");
}

$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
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
            <h2>Manage Students</h2>
            <div>
                <a href="allocations.php" class="btn btn-primary">Allocate Room</a>
            </div>
        </div>

        <!-- Search Form -->
        <div class="search-section" style="margin-bottom: 20px;">
            <form action="students.php" method="get" style="display: flex; gap: 10px;">
                <input type="text" name="search" id="search" class="form-control" placeholder="Search by name, username or contact" style="flex: 1;" value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if(!empty($search)): ?>
                    <a href="students.php" class="btn btn-danger">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Students List -->
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Gender</th>
                        <th>Contact</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Room Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students->num_rows > 0): ?>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo ucfirst(htmlspecialchars($student['gender'])); ?></td>
                                <td><?php echo htmlspecialchars($student['contact_number']); ?></td>
                                <td><?php echo htmlspecialchars($student['username'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if ($student['has_room'] > 0): ?>
                                        <span style="color: var(--success-color);">Allocated</span>
                                    <?php else: ?>
                                        <span style="color: var(--danger-color);">Not Allocated</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="student_details.php?id=<?php echo $student['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View</a>
                                    <?php if ($student['has_room'] == 0): ?>
                                        <a href="allocations.php?student_id=<?php echo $student['id']; ?>" class="btn btn-success" style="padding: 5px 10px; font-size: 12px;">Allocate</a>
                                    <?php endif; ?>
                                    <a href="students.php?delete_id=<?php echo $student['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;" data-confirm="Are you sure you want to delete this student?">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">No students found</td>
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

    <script src="../js/script.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/modern.js"></script>
</body>
</html> 