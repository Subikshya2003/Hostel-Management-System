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

// Get student ID and details
$stmt = $conn->prepare("
    SELECT s.*, u.username, u.email 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result(); 

if ($result->num_rows == 0) {
    // No student profile found, redirect to complete profile page
    header("Location: complete_profile.php");
    exit();
}

$student = $result->fetch_assoc();
$student_id = $student['id'];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $contact_number = trim($_POST['contact_number']);
    $address = trim($_POST['address']);
    $guardian_name = trim($_POST['guardian_name']);
    $guardian_contact = trim($_POST['guardian_contact']);
    
    // Validate input
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($contact_number)) {
        $errors[] = "Contact number is required";
    }
    
    if (empty($address)) {
        $errors[] = "Address is required";
    }
    
    if (empty($guardian_name)) {
        $errors[] = "Guardian name is required";
    }
    
    if (empty($guardian_contact)) {
        $errors[] = "Guardian contact is required";
    }
    
    if (empty($errors)) {
        // Update student profile
        $stmt = $conn->prepare("
            UPDATE students 
            SET full_name = ?, contact_number = ?, address = ?, guardian_name = ?, guardian_contact = ? 
            WHERE id = ?
        ");
        $stmt->bind_param("sssssi", $full_name, $contact_number, $address, $guardian_name, $guardian_contact, $student_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Profile updated successfully!";
            $_SESSION['message_type'] = "success";
            
            // Refresh student data
            $stmt = $conn->prepare("
                SELECT s.*, u.username, u.email 
                FROM students s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.user_id = ?
            ");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $student = $result->fetch_assoc();
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
    } else {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate input
    $errors = [];
    
    if (empty($current_password)) {
        $errors[] = "Current password is required";
    }
    
    if (empty($new_password)) {
        $errors[] = "New password is required";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters long";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match";
    }
    
    if (empty($errors)) {
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!password_verify($current_password, $user['password'])) {
            $_SESSION['message'] = "Current password is incorrect";
            $_SESSION['message_type'] = "danger";
        } else {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "Password updated successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error: " . $stmt->error;
                $_SESSION['message_type'] = "danger";
            }
        }
    } else {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Profile - Hostel Management System</title>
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
        <!-- <div class="navbar">
            <a href="../index.php" class="logo">SP Hostel</a> -->
            <ul class="nav-links">
                <li><a href="../index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="profile.php" class="active"><i class="fas fa-user"></i> Profile</a></li>
                <li><a href="room_status.php"><i class="fas fa-bed"></i> Room Status</a></li>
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
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>
        <div class="page-header" style="margin: 20px 0;">
            <h2>Manage Your Profile</h2>
        </div>
        
        <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -15px;">
            <!-- Profile Information -->
            <div class="col" style="flex: 0 0 65%; max-width: 65%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Personal Information</h3>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" id="username" class="form-control" value="<?php echo htmlspecialchars($student['username']); ?>" readonly>
                                <small class="form-text text-muted">Username cannot be changed</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($student['email']); ?>" readonly>
                                <small class="form-text text-muted">Contact administration to change email</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="full_name">Full Name</label>
                                <input type="text" id="full_name" name="full_name" class="form-control" required
                                       value="<?php echo htmlspecialchars($student['full_name']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="gender">Gender</label>
                                <input type="text" id="gender" class="form-control" value="<?php echo ucfirst(htmlspecialchars($student['gender'])); ?>" readonly>
                                <small class="form-text text-muted">Contact administration to change gender</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="contact_number">Contact Number</label>
                                <input type="text" id="contact_number" name="contact_number" class="form-control" required
                                       pattern="[0-9]+" title="Please enter a valid phone number"
                                       value="<?php echo htmlspecialchars($student['contact_number']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($student['address']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="guardian_name">Guardian Name</label>
                                <input type="text" id="guardian_name" name="guardian_name" class="form-control" required
                                       value="<?php echo htmlspecialchars($student['guardian_name']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="guardian_contact">Guardian Contact Number</label>
                                <input type="text" id="guardian_contact" name="guardian_contact" class="form-control" required
                                       pattern="[0-9]+" title="Please enter a valid phone number"
                                       value="<?php echo htmlspecialchars($student['guardian_contact']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="update_profile" class="btn btn-success">Update Profile</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Profile Actions -->
            <div class="col" style="flex: 0 0 35%; max-width: 35%; padding: 0 15px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Account Security</h3>
                    </div>
                    <div class="card-body">
                        <div style="text-align: center; margin-bottom: 20px;">
                            <div style="width: 100px; height: 100px; margin: 0 auto; border-radius: 50%; background-color: var(--primary-light); display: flex; justify-content: center; align-items: center;">
                                <i class="fas fa-user" style="font-size: 40px; color: var(--primary-color);"></i>
                            </div>
                            <h3 style="margin-top: 10px;"><?php echo htmlspecialchars($student['full_name']); ?></h3>
                            <p style="color: var(--gray-color);"><?php echo htmlspecialchars($student['username']); ?></p>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <h4>Change Password</h4>
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <div style="position: relative;">
                                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                                        <button type="button" class="toggle-password" data-target="#current_password" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <div style="position: relative;">
                                        <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                                        <button type="button" class="toggle-password" data-target="#new_password" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <small class="form-text text-muted">Minimum 6 characters</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <div style="position: relative;">
                                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6">
                                        <button type="button" class="toggle-password" data-target="#confirm_password" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" name="change_password" class="btn btn-warning">Change Password</button>
                                </div>
                            </form>
                        </div>
                        
                        <div style="margin-top: 30px;">
                            <a href="dashboard.php" class="btn btn-primary" style="width: 100%;">Return to Dashboard</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 30px;">
            <div class="card-header">
                <h3>Account Information</h3>
            </div>
            <div class="card-body">
                <div style="background-color: #f8f9fa; padding: 15px; border-radius: 5px;">
                    <h4><i class="fas fa-info-circle"></i> Need Help?</h4>
                    <p>If you need assistance with your account or have any questions, please contact the hostel administration.</p>
                    <p>For security reasons, some information can only be changed by administrators.</p>
                </div>
            </div>
        </div>
    </div>
    

    <footer style="background-color: #343a40; color: #fff; text-align: center; padding: 20px 0; margin-top: 40px;">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
</body>
</html> 