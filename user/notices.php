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

// Get all notices (most recent first)
$stmt = $conn->prepare("
    SELECT id, title, description, created_at, document_path
    FROM notices
    ORDER BY created_at DESC
");
$stmt->execute();
$notices = $stmt->get_result();

// Handle document download
if (isset($_GET['download_id'])) {
    $notice_id = (int)$_GET['download_id'];
    
    // Get document path
    $stmt = $conn->prepare("SELECT document_path, title FROM notices WHERE id = ?");
    $stmt->bind_param("i", $notice_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $notice = $result->fetch_assoc();
        $file_path = '../uploads/notices/' . $notice['document_path'];
        
        if (file_exists($file_path)) {
            // Set headers for download
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($notice['document_path']) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);
            exit;
        } else {
            $_SESSION['message'] = "File not found";
            $_SESSION['message_type'] = "danger";
        }
    } else {
        $_SESSION['message'] = "Notice not found";
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: notices.php");
    exit();
}

// Get notice details if ID is provided
$notice_details = null;
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $notice_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM notices WHERE id = ?");
    $stmt->bind_param("i", $notice_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $notice_details = $result->fetch_assoc();
    } else {
        $_SESSION['message'] = "Notice not found";
        $_SESSION['message_type'] = "danger";
        header("Location: notices.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notices & Announcements - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="navbar">
            <a href="../index.php" class="logo" style="font-family: 'Arial', sans-serif; font-weight: bold; font-size: 1.5rem;">SP Hostel</a>
            <ul class="nav-links">
                <li><a href="../index.php">Home</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="room_status.php">Room Status</a></li>
                <li><a href="payments.php">Payments</a></li>
                <li><a href="maintenance.php">Maintenance</a></li>
                <li><a href="notices.php">Notices</a></li>
                <li><a href="../logout.php">Logout</a></li>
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
                <?php if($notice_details): ?>
                    Notice Details
                <?php else: ?>
                    Notices & Announcements
                <?php endif; ?>
            </h2>
            <?php if($notice_details): ?>
                <a href="notices.php" class="btn btn-primary">Back to Notices</a>
            <?php endif; ?>
        </div>

        <?php if($notice_details): ?>
            <!-- Notice Detail View -->
            <div class="card">
                <div class="card-header">
                    <h3><?php echo htmlspecialchars($notice_details['title']); ?></h3>
                    <small style="color: var(--gray-color);">Posted on: <?php echo date('d M Y', strtotime($notice_details['created_at'])); ?></small>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 20px;">
                        <?php echo nl2br(htmlspecialchars($notice_details['description'])); ?>
                    </div>
                    
                    <?php if($notice_details['document_path']): ?>
                        <div style="margin-top: 30px; padding: 15px; background-color: #f8f9fa; border-radius: 5px; display: flex; align-items: center; justify-content: space-between;">
                            <div>
                                <i class="fas fa-file-alt" style="font-size: 24px; color: var(--primary-color); margin-right: 10px;"></i>
                                <span><?php echo htmlspecialchars($notice_details['document_path']); ?></span>
                            </div>
                            <a href="notices.php?download_id=<?php echo $notice_details['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Notices List -->
            <div class="card">
                <div class="card-header">
                    <h3>Important Notices</h3>
                </div>
                <div class="card-body">
                    <?php if ($notices->num_rows > 0): ?>
                        <div class="list-group">
                            <?php while ($notice = $notices->fetch_assoc()): ?>
                                <div class="list-item" style="padding: 15px; border-bottom: 1px solid #eee; display: flex; align-items: center;">
                                    <div style="flex-grow: 1;">
                                        <h4 style="margin: 0 0 5px 0;">
                                            <a href="notices.php?id=<?php echo $notice['id']; ?>" style="color: var(--primary-color); text-decoration: none;">
                                                <?php echo htmlspecialchars($notice['title']); ?>
                                            </a>
                                        </h4>
                                        <p style="margin: 0 0 5px 0; color: var(--gray-color); font-size: 12px;">
                                            Posted on: <?php echo date('d M Y', strtotime($notice['created_at'])); ?>
                                        </p>
                                        <p style="margin: 0; font-size: 14px;">
                                            <?php echo htmlspecialchars(substr($notice['description'], 0, 150)) . (strlen($notice['description']) > 150 ? '...' : ''); ?>
                                        </p>
                                    </div>
                                    <div style="margin-left: 20px;">
                                        <a href="notices.php?id=<?php echo $notice['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View</a>
                                        <?php if($notice['document_path']): ?>
                                            <a href="notices.php?download_id=<?php echo $notice['id']; ?>" class="btn btn-success" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 30px 0;">
                            <i class="fas fa-clipboard" style="font-size: 48px; color: #6c757d;"></i>
                            <p style="margin-top: 15px;">No notices or announcements available at this time.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3>Hostel Rules & Guidelines</h3>
                </div>
                <div class="card-body">
                    <div style="padding: 15px; background-color: #f8f9fa; border-radius: 5px; margin-bottom: 20px;">
                        <h4 style="margin-top: 0;"><i class="fas fa-info-circle"></i> Stay Updated</h4>
                        <p>This page displays important notices, announcements, and documents from the hostel administration. Check regularly for updates on hostel policies, events, and other important information.</p>
                    </div>
                    
                    <div>
                        <h4>Hostel Rules</h4>
                        <ul>
                            <li>Maintain silence in the hostel premises.</li>
                            <li>Keep your room and surroundings clean.</li>
                            <li>No visitors are allowed in the rooms without permission.</li>
                            <li>Smoking, alcohol, and drugs are strictly prohibited.</li>
                            <li>Electrical appliances should be used responsibly.</li>
                            <li>Report any maintenance issues promptly.</li>
                            <li>Pay hostel fees on time to avoid penalties.</li>
                            <li>Follow the hostel in and out timing strictly.</li>
                            <li>Respect fellow students and staff members.</li>
                            <li>Preserve hostel property. Any damage will be charged.</li>
                        </ul>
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
</body>
</html> 