<?php
session_start();
require_once 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $studentId = $_SESSION['user_id'];
    $roomId = filter_input(INPUT_POST, 'roomId', FILTER_VALIDATE_INT);
    $checkInDate = $_POST['checkInDate'];
    $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT, 
        ['options' => ['min_range' => 1, 'max_range' => 12]]);
    
    // Validate dates
    $today = date('Y-m-d');
    $bookingDate = $today;
    
    // Calculate check-out date
    $checkOutDate = date('Y-m-d', strtotime("$checkInDate + $duration months"));
    
    // Check if room is available for the selected period
    $stmt = $conn->prepare("SELECT id FROM room_requests 
                           WHERE room_id = ? 
                           AND (
                               (check_in_date <= ? AND check_out_date >= ?) OR
                               (check_in_date <= ? AND check_out_date >= ?) OR
                               (check_in_date >= ? AND check_out_date <= ?)
                           )");
    $stmt->bind_param("issssss", $roomId, $checkInDate, $checkInDate, 
                      $checkOutDate, $checkOutDate, $checkInDate, $checkOutDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['message'] = "The room is not available for the selected dates.";
        $_SESSION['message_type'] = "error";
        header("Location: available_rooms.php");
        exit();
    }
    
    // Insert booking
    $stmt = $conn->prepare("INSERT INTO bookings 
                           (student_id, room_id, request_date, check_in_date, check_out_date, duration_days, status) 
                           VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("iissii", $studentId, $roomId, $requestDate, $checkInDate, $checkOutDate, $duration);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Booking request submitted successfully!";
        $_SESSION['message_type'] = "success";
        header("Location:../admin/dashboard.php");
    } else {
        $_SESSION['message'] = "Error submitting booking: " . $conn->error;
        $_SESSION['message_type'] = "error";
        header("Location: available_rooms.php");
    }
    
    $stmt->close();
    $conn->close();
} else {
    header("Location: available_rooms.php");
}
?>