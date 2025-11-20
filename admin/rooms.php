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

// Handle Add Room form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_room'])) {
    $room_number = trim($_POST['room_number']);
    $room_type = $_POST['room_type'];
    $floor = $_POST['floor'];
    $capacity = (int)$_POST['capacity'];
    $fee = (float)$_POST['fee'];
    $description = trim($_POST['description']);
    $amenities = trim($_POST['amenities']);
    
    // Validate input
    $errors = [];
    
    if (empty($room_number)) {
        $errors[] = "Room number is required";
    }
    
    if (empty($room_type)) {
        $errors[] = "Room type is required";
    }
    
    if ($capacity <= 0) {
        $errors[] = "Capacity must be greater than 0";
    }
    
    if ($fee <= 0) {
        $errors[] = "Fee must be greater than 0";
    }
    
    // Check if room number already exists
    $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_number = ?");
    $stmt->bind_param("s", $room_number);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors[] = "Room number already exists";
    }
    $stmt->close();
    
    // Handle image upload
    $image_path = '';
    if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['room_image']['type'], $allowed_types)) {
            $errors[] = "Only JPG, JPEG, and PNG files are allowed";
        } elseif ($_FILES['room_image']['size'] > $max_size) {
            $errors[] = "Image size should be less than 5MB";
        } else {
            // Create directory if it doesn't exist
            if (!file_exists('../uploads/rooms')) {
                mkdir('../uploads/rooms', 0777, true);
            }
            
            // Generate unique filename
            $file_extension = pathinfo($_FILES['room_image']['name'], PATHINFO_EXTENSION);
            $filename = 'room_' . $room_number . '_' . time() . '.' . $file_extension;
            $target_path = '../uploads/rooms/' . $filename;
            
            if (move_uploaded_file($_FILES['room_image']['tmp_name'], $target_path)) {
                $image_path = $filename;
            } else {
                $errors[] = "Failed to upload image";
            }
        }
    }
    
    if (empty($errors)) {
        $availability = 1; // Available by default
        
        $stmt = $conn->prepare("INSERT INTO rooms (room_number, room_type, floor, capacity, availability, fee, description, amenities, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiidsss", $room_number, $room_type, $floor, $capacity, $availability, $fee, $description, $amenities, $image_path);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Room added successfully";
            $_SESSION['message_type'] = "success";
            header("Location: rooms.php");
            exit();
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
        
        $stmt->close();
    } else {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}

// Handle Edit Room form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_room'])) {
    $room_id = (int)$_POST['room_id'];
    $room_number = trim($_POST['room_number']);
    $room_type = $_POST['room_type'];
    $floor = $_POST['floor'];
    $capacity = (int)$_POST['capacity'];
    $fee = (float)$_POST['fee'];
    $availability = isset($_POST['availability']) ? 1 : 0;
    $description = trim($_POST['description']);
    $amenities = trim($_POST['amenities']);
    
    // Validate input
    $errors = [];
    
    if (empty($room_number)) {
        $errors[] = "Room number is required";
    }
    
    if (empty($room_type)) {
        $errors[] = "Room type is required";
    }
    
    if ($capacity <= 0) {
        $errors[] = "Capacity must be greater than 0";
    }
    
    if ($fee <= 0) {
        $errors[] = "Fee must be greater than 0";
    }
    
    // Check if room number already exists (exclude current room)
    $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_number = ? AND id != ?");
    $stmt->bind_param("si", $room_number, $room_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors[] = "Room number already exists";
    }
    $stmt->close();
    
    // Get existing room data for image
    $stmt = $conn->prepare("SELECT image_path FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $current_room = $result->fetch_assoc();
    $image_path = $current_room['image_path'];
    
    // Handle image upload
    if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['room_image']['type'], $allowed_types)) {
            $errors[] = "Only JPG, JPEG, and PNG files are allowed";
        } elseif ($_FILES['room_image']['size'] > $max_size) {
            $errors[] = "Image size should be less than 5MB";
        } else {
            // Create directory if it doesn't exist
            if (!file_exists('../uploads/rooms')) {
                mkdir('../uploads/rooms', 0777, true);
            }
            
            // Delete previous image if exists
            if (!empty($image_path) && file_exists('../uploads/rooms/' . $image_path)) {
                unlink('../uploads/rooms/' . $image_path);
            }
            
            // Generate unique filename
            $file_extension = pathinfo($_FILES['room_image']['name'], PATHINFO_EXTENSION);
            $filename = 'room_' . $room_number . '_' . time() . '.' . $file_extension;
            $target_path = '../uploads/rooms/' . $filename;
            
            if (move_uploaded_file($_FILES['room_image']['tmp_name'], $target_path)) {
                $image_path = $filename;
            } else {
                $errors[] = "Failed to upload image";
            }
        }
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE rooms SET room_number = ?, room_type = ?, floor = ?, capacity = ?, availability = ?, fee = ?, description = ?, amenities = ?, image_path = ? WHERE id = ?");
        $stmt->bind_param("sssiidsssi", $room_number, $room_type, $floor, $capacity, $availability, $fee, $description, $amenities, $image_path, $room_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Room updated successfully";
            $_SESSION['message_type'] = "success";
            header("Location: rooms.php");
            exit();
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
        
        $stmt->close();
    } else {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}

// Handle Delete Room
if (isset($_GET['delete_id'])) {
    $room_id = (int)$_GET['delete_id'];
    
    // Check if room is allocated to any student
    $stmt = $conn->prepare("SELECT id FROM room_allocations WHERE room_id = ? AND status = 'active'");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $_SESSION['message'] = "Cannot delete room. It is currently allocated to students.";
        $_SESSION['message_type'] = "danger";
    } else {
        $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
        $stmt->bind_param("i", $room_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Room deleted successfully";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
            $_SESSION['message_type'] = "danger";
        }
    }
    
    $stmt->close();
    header("Location: rooms.php");
    exit();
}

// Get room data for editing if edit_id is provided
$edit_room = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $edit_room = $result->fetch_assoc();
    }
    
    $stmt->close();
}

// Get all rooms
$stmt = $conn->prepare("SELECT * FROM rooms ORDER BY room_number");
$stmt->execute();
$rooms = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms - Hostel Management System</title>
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
                <i class="fas fa-<?php echo $_SESSION['message_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0;">
            <h2><?php echo $edit_room ? 'Edit Room' : 'Manage Rooms'; ?></h2>
            <?php if(!$edit_room): ?>
                <button class="btn btn-primary" id="add-room-btn" onclick="toggleAddRoomForm()">
                    <i class="fas fa-plus"></i> Add New Room
                </button>
            <?php endif; ?>
        </div>

        <!-- Add/Edit Room Form -->
        <div class="form-container" id="room-form" style="<?php echo $edit_room ? 'display: block;' : 'display: none;'; ?>">
            <h3 class="form-title"><?php echo $edit_room ? 'Edit Room' : 'Add New Room'; ?></h3>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                <?php if($edit_room): ?>
                    <input type="hidden" name="room_id" value="<?php echo $edit_room['id']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="room_number">Room Number</label>
                    <input type="text" id="room_number" name="room_number" class="form-control" required
                           value="<?php echo $edit_room ? htmlspecialchars($edit_room['room_number']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="room_type">Room Type</label>
                    <select id="room_type" name="room_type" class="form-control" required>
                        <option value="">Select Room Type</option>
                        <option value="single" <?php echo ($edit_room && $edit_room['room_type'] == 'single') ? 'selected' : ''; ?>>Single</option>
                        <option value="double" <?php echo ($edit_room && $edit_room['room_type'] == 'double') ? 'selected' : ''; ?>>Double</option>
                        <option value="triple" <?php echo ($edit_room && $edit_room['room_type'] == 'triple') ? 'selected' : ''; ?>>Triple</option>
                        <option value="dormitory" <?php echo ($edit_room && $edit_room['room_type'] == 'dormitory') ? 'selected' : ''; ?>>Dormitory</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="floor">Floor</label>
                    <select id="floor" name="floor" class="form-control" required>
                        <option value="1" <?php echo ($edit_room && $edit_room['floor'] == '1') ? 'selected' : ''; ?>>1st Floor</option>
                        <option value="2" <?php echo ($edit_room && $edit_room['floor'] == '2') ? 'selected' : ''; ?>>2nd Floor</option>
                        <option value="3" <?php echo ($edit_room && $edit_room['floor'] == '3') ? 'selected' : ''; ?>>3rd Floor</option>
                        <option value="4" <?php echo ($edit_room && $edit_room['floor'] == '4') ? 'selected' : ''; ?>>4th Floor</option>
                        <option value="G" <?php echo ($edit_room && $edit_room['floor'] == 'G') ? 'selected' : ''; ?>>Ground Floor</option>
                        <option value="B" <?php echo ($edit_room && $edit_room['floor'] == 'B') ? 'selected' : ''; ?>>Basement</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="capacity">Capacity</label>
                    <input type="number" id="capacity" name="capacity" class="form-control" min="1" required
                           value="<?php echo $edit_room ? $edit_room['capacity'] : '1'; ?>">
                </div>
                <div class="form-group">
                    <label for="fee">Monthly Fee (₹)</label>
                    <input type="number" id="fee" name="fee" class="form-control" min="0.01" step="0.01" required
                           value="<?php echo $edit_room ? $edit_room['fee'] : ''; ?>">
                </div>
                <?php if($edit_room): ?>
                    <div class="form-group">
                        <label for="availability">Availability</label>
                        <div>
                            <input type="checkbox" id="availability" name="availability" <?php echo $edit_room['availability'] ? 'checked' : ''; ?>>
                            <label for="availability">Available for allocation</label>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="description">Room Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4"><?php echo $edit_room ? htmlspecialchars($edit_room['description']) : ''; ?></textarea>
                    <small class="form-text text-muted">Provide a detailed description of the room including features and facilities.</small>
                </div>
                
                <div class="form-group">
                    <label for="amenities">Amenities</label>
                    <textarea id="amenities" name="amenities" class="form-control" rows="3"><?php echo $edit_room ? htmlspecialchars($edit_room['amenities']) : ''; ?></textarea>
                    <small class="form-text text-muted">List the amenities provided with the room (e.g., fan, AC, attached bathroom, etc.)</small>
                </div>
                
                <div class="form-group">
                    <label for="room_image">Room Image</label>
                    <input type="file" id="room_image" name="room_image" class="form-control" accept="image/jpeg, image/png, image/jpg">
                    <small class="form-text text-muted">Upload a high-quality image of the room. Max size: 5MB. Supported formats: JPG, JPEG, PNG.</small>
                    
                    <?php if($edit_room && !empty($edit_room['image_path'])): ?>
                        <div style="margin-top: 10px;">
                            <p>Current Image:</p>
                            <img src="../uploads/rooms/<?php echo htmlspecialchars($edit_room['image_path']); ?>" alt="Room Image" style="max-width: 200px; max-height: 150px; border-radius: 5px;">
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group" style="display: flex; justify-content: space-between;">
                    <button type="submit" name="<?php echo $edit_room ? 'edit_room' : 'add_room'; ?>" class="btn btn-success">
                        <i class="fas fa-<?php echo $edit_room ? 'save' : 'plus-circle'; ?>"></i> 
                        <?php echo $edit_room ? 'Update Room' : 'Add Room'; ?>
                    </button>
                    <a href="rooms.php" class="btn btn-danger">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Rooms List -->
        <div class="table-container" style="<?php echo $edit_room ? 'display: none;' : ''; ?>">
            <!-- Room Filter -->
            <div style="margin-bottom: 20px;">
                <label for="room-filter"><i class="fas fa-filter"></i> Filter by availability:</label>
                <select id="room-filter" class="form-control" style="width: auto; display: inline-block; margin-left: 10px;">
                    <option value="all">All Rooms</option>
                    <option value="1">Available</option>
                    <option value="0">Not Available</option>
                </select>
            </div>
            
            <!-- Rooms Grid Display -->
            <div class="rooms-grid">
                <?php if ($rooms->num_rows > 0): ?>
                    <?php while ($room = $rooms->fetch_assoc()): ?>
                        <div class="room-item" data-availability="<?php echo $room['availability']; ?>">
                            <div class="card">
                                <div class="card-header" style="background-color: <?php echo $room['availability'] ? 'var(--success-color)' : 'var(--danger-color)'; ?>; color: white;">
                                    <h3><?php echo htmlspecialchars($room['room_number']); ?></h3>
                                </div>
                                <div class="card-body">
                                    <?php if(!empty($room['image_path']) && file_exists('../uploads/rooms/' . $room['image_path'])): ?>
                                        <img src="../uploads/rooms/<?php echo htmlspecialchars($room['image_path']); ?>" alt="Room <?php echo htmlspecialchars($room['room_number']); ?>" class="room-image">
                                    <?php else: ?>
                                        <div class="room-image-placeholder">
                                            <i class="fas fa-bed"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="room-details">
                                        <div class="room-specs">
                                            <div class="room-spec">
                                                <i class="fas fa-door-open"></i>
                                                <span><?php echo ucfirst(htmlspecialchars($room['room_type'])); ?></span>
                                            </div>
                                            <div class="room-spec">
                                                <i class="fas fa-users"></i>
                                                <span><?php echo $room['capacity']; ?> Person<?php echo $room['capacity'] > 1 ? 's' : ''; ?></span>
                                            </div>
                                            <div class="room-spec">
                                                <i class="fas fa-rupee-sign"></i>
                                                <span><?php echo number_format($room['fee'], 2); ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="room-status">
                                            <?php if ($room['availability']): ?>
                                                <span class="badge badge-success"><i class="fas fa-check-circle"></i> Available</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Room is full</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if(!empty($room['description'])): ?>
                                            <div class="room-description">
                                                <p><?php echo htmlspecialchars(substr($room['description'], 0, 100)) . (strlen($room['description']) > 100 ? '...' : ''); ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="room-actions">
                                            <a href="rooms.php?edit_id=<?php echo $room['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="room_details.php?id=<?php echo $room['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-info-circle"></i> Details
                                            </a>
                                            <a href="rooms.php?delete_id=<?php echo $room['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Are you sure you want to delete this room?">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 20px;">
                        <p>No rooms found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SP Hostel Management System. All rights reserved.</p>
        </div>
    </footer>

    
    <script src="../js/script.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/modern.js"></script>
</body>
</html> 