<?php
session_start();
require_once 'db_connection.php';

// Fetch rooms information from database
$sql = "SELECT * FROM rooms ORDER BY room_type";
$result = $conn->query($sql);
$rooms = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $rooms[] = $row;
    }
}

// Group rooms by type
$roomsByType = [];
if (!empty($rooms)) {
    foreach ($rooms as $room) {
        $roomsByType[$room['room_type']][] = $room;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SP Hostel Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/modern.css">
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/facilities.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="navbar">
            <a href="index.php" class="logo" style="font-family: 'Arial', sans-serif; font-weight: bold; font-size: 1.5rem;"><i class="fas fa-building"></i> SP Hostel</a>
            <div class="menu-toggle">
                <i class="fas fa-bars"></i>
            </div>
            <ul class="nav-links">
                <li><a href="index.php" class="active"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="facilities.php"><i class="fas fa-hotel"></i> Facilities</a></li>
                <li><a href="faq.php"><i class="fas fa-question-circle"></i> FAQs</a></li>
                <li><a href="rules.php"><i class="fas fa-clipboard-list"></i> Rules</a></li>
                <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact</a></li> 
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if($_SESSION['role'] === 'admin'): ?>
                        <li><a href="admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                        <!-- <li><a href="admin/rooms.php"><i class="fas fa-bed"></i> Rooms</a></li> -->
                        <!-- <li><a href="admin/students.php"><i class="fas fa-user-graduate"></i> Students</a></li> -->
                        <!-- <li><a href="admin/allocations.php"><i class="fas fa-key"></i> Allocations</a></li> -->
                        <!-- <li><a href="admin/maintenance.php"><i class="fas fa-tools"></i> Maintenance</a></li> -->
                        <!-- <li><a href="admin/payments.php"><i class="fas fa-rupee-sign"></i> Payments</a></li> -->
                    <?php else: ?>
                        <li><a href="user/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                        <!-- <li><a href="user/room_status.php"><i class="fas fa-bed"></i> Room Status</a></li> -->
                        <!-- <li><a href="user/payments.php"><i class="fas fa-rupee-sign"></i> Payments</a></li> -->
                        <!-- <li><a href="user/maintenance.php"><i class="fas fa-tools"></i> Maintenance</a></li> -->
                    <?php endif; ?>
                    <!-- <li><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li> -->
                <?php else: ?> 
                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <?php if(isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
            <i class="fas fa-info-circle"></i>
            <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                unset($_SESSION['message_autohide']);

            ?>
        </div>
    <?php endif; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-container">
            <div class="hero-content">
                <h1 class="hero-title">Welcome To SP Hostel</h1>
                <p class="hero-subtitle">A comfortable and secure place designed to provide a home-like environment for students. Our hostel offers clean and well-maintained rooms and 24/7 security to ensure a safe and pleasant stay. With a focus on discipline and convenience, we aim to support students in both their academic and personal growth. Experience a perfect blend of comfort, care, and community at our hostel..</p>
                <?php if(!isset($_SESSION['user_id'])): ?>
                    <div class="hero-buttons">
                        <a href="login.php" class="btn btn-secondary">Login</a>
                        <a href="register.php" class="btn btn-outline">Register</a>
                    </div>
                <?php else: ?>
                    <div class="hero-buttons">
                        <a href="<?php echo $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn btn-secondary">Go to Dashboard</a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="hero-image">
                <img src="https://img.freepik.com/premium-photo/cozy-comfortable-hostel-dormitory-beds-comfortable-stay-travel_1014870-18674.jpg?semt=ais_hybrid&w=740">
            </div>
        </div>
    </section>

     <!-- Room Types Section -->
    <section class="room-types-section">
        <div class="container">
            <div class="section-title">
                <h2>Room Types & Accommodations</h2>
                <p class="section-subtitle">We offer various types of rooms to cater to different preferences and budgets.</p>
            </div>
            <div class="room-tabs">
            <div class="tab-buttons">
                <button class="tab-btn active" data-target="single-rooms">Single Rooms</button>
                <button class="tab-btn" data-target="double-rooms">Double Rooms</button>
                <button class="tab-btn" data-target="triple-rooms">Triple Rooms</button>
                <button class="tab-btn" data-target="Dormitory-rooms">Dormitory Rooms</button>
            </div>

            <div class="tab-content">
                <div class="tab-pane active" id="single-rooms">
                    <div class="room-info">
                        <div class="room-details">
                            <h3>Single Occupancy Rooms</h3>
                            <p class="room-description">Our single rooms are perfect for students who prefer privacy and their own space. Each room comes fully furnished with everything you need for a comfortable stay.</p>
                            
                            <div class="room-features">
                                <div class="feature">
                                    <i class="fas fa-bed"></i>
                                    <span>Single Bed</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-expand-alt"></i>
                                    <span>120 sq ft</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-desktop"></i>
                                    <span>Study Desk</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-door-closed"></i>
                                    <span>Private Room</span>
                                </div>
                            </div>
                            
                            <div class="room-pricing">
                                <h4>Pricing</h4>
                                <p class="price">₹1,000 <span>/ month</span></p>
                                <p class="price-note">* Prices may vary based on floor and view</p>
                            </div>

                            <div class="room-cta">
                                <a href="<?php echo isset($_SESSION['user_id']) ? ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/available_rooms.php') : 'register.php?redirect=' . urlencode('index.php'); ?>" class="btn btn-primary">Book Now</a>
                                <a href="facilities.php" class="btn btn-secondary">View Details</a>
                            </div>
                        </div>
                        <div class="room-image">
                            <img src alt="Single Room" onerror="this.src='https://images.unsplash.com/photo-1513694203232-719a280e022f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                        </div> 
                    </div>

                    <?php if(!empty($roomsByType['Single'])): ?>
                    <div class="available-rooms">
                        <h4>Available Single Rooms</h4>
                        <div class="room-cards">
                            <?php foreach($roomsByType['Single'] as $room): ?>
                            <div class="room-card">
                                <div class="room-number"><?php echo $room['room_number']; ?></div>
                                <div class="room-status <?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                    <?php echo $room['status']; ?>
                                </div>
                                <div class="room-capacity">
                                    <i class="fas fa-user"></i> 1 Person
                                </div>
                                <div class="room-floor">
                                    <i class="fas fa-building"></i> Floor <?php echo $room['floor']; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane" id="double-rooms">
                    <div class="room-info">
                        <div class="room-details">
                            <h3>Double Occupancy Rooms</h3>
                            <p class="room-description">Our double rooms are ideal for students who prefer a roommate and a more social living experience. These rooms are designed for two occupants with ample space for both.</p>
                            
                            <div class="room-features">
                                <div class="feature">
                                    <i class="fas fa-bed"></i>
                                    <span>2 Beds</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-expand-alt"></i>
                                    <span>200 sq ft</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-desktop"></i>
                                    <span>2 Study Desks</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-users"></i>
                                    <span>Shared Room</span>
                                </div>
                            </div>
                            
                            <div class="room-pricing">
                                <h4>Pricing</h4>
                                <p class="price">₹2,000 <span>/ month</span></p>
                                <p class="price-note">* Per person, may vary based on floor and view</p>
                            </div>

                            <div class="room-cta">
                                <a href="<?php echo isset($_SESSION['user_id']) ? ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/available_rooms.php') : 'register.php?redirect=' . urlencode('index.php'); ?>" class="btn btn-primary">Book Now</a>
                                <a href="facilities.php" class="btn btn-outline view-details-btn">View Details</a>

                            </div>
                        </div>
                        <div class="room-image">
                            <img src alt="Double Room" onerror="this.src='https://images.unsplash.com/photo-1555854877-bab0e564b8d5?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                        </div>
                    </div>

                    <?php if(!empty($roomsByType['Double'])): ?>
                    <div class="available-rooms">
                        <h4>Available Double Rooms</h4>
                        <div class="room-cards">
                            <?php foreach($roomsByType['Double'] as $room): ?>
                            <div class="room-card">
                                <div class="room-number"><?php echo $room['room_number']; ?></div>
                                <div class="room-status <?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                    <?php echo $room['status']; ?>
                                </div>
                                <div class="room-capacity">
                                    <i class="fas fa-user"></i> 2 Persons
                                </div>
                                <div class="room-floor">
                                    <i class="fas fa-building"></i> Floor <?php echo $room['floor']; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane" id="triple-rooms">
                    <div class="room-info">
                        <div class="room-details">
                            <h3>Triple Occupancy Rooms</h3>
                            <p class="room-description">Our triple rooms offer a budget-friendly option for students who enjoy a communal living environment. These spacious rooms accommodate three students comfortably.</p>
                            
                            <div class="room-features">
                                <div class="feature">
                                    <i class="fas fa-bed"></i>
                                    <span>3 Beds</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-expand-alt"></i>
                                    <span>250 sq ft</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-desktop"></i>
                                    <span>3 Study Areas</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-users"></i>
                                    <span>Shared Room</span>
                                </div>
                            </div>
                            
                            <div class="room-pricing">
                                <h4>Pricing</h4>
                                <p class="price">₹3,000 <span>/ month</span></p>
                                <p class="price-note">* Per person, includes all utilities</p>
                            </div>

                            <div class="room-cta">
                                <a href="<?php echo isset($_SESSION['user_id']) ? ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/available_rooms.php') : 'register.php?redirect=' . urlencode('index.php'); ?>" class="btn btn-primary">Book Now</a>
                                <a href="facilities.php" class="btn btn-outline view-details-btn">View Details</a>
                            </div>
                        </div>
                        <div class="room-image">
                            <img src alt="Triple Room" onerror="this.src='https://images.unsplash.com/photo-1493809842364-78817add7ffb?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                        </div>
                    </div>

                    <?php if(!empty($roomsByType['Triple'])): ?>
                    <div class="available-rooms">
                        <h4>Available Triple Rooms</h4>
                        <div class="room-cards">
                            <?php foreach($roomsByType['Triple'] as $room): ?>
                            <div class="room-card">
                                <div class="room-number"><?php echo $room['room_number']; ?></div>
                                <div class="room-status <?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                    <?php echo $room['status']; ?>
                                </div>
                                <div class="room-capacity">
                                    <i class="fas fa-user"></i> 3 Persons
                                </div>
                                <div class="room-floor">
                                    <i class="fas fa-building"></i> Floor <?php echo $room['floor']; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane" id="Dormitory-rooms">
                    <div class="room-info">
                        <div class="room-details">
                            <h3>Dormitory Rooms</h3>
                            <p class="room-description">Our Dormitory rooms offer premium accommodations with enhanced features and amenities for students who want extra comfort and privacy during their stay.</p>
                            
                            <div class="room-features">
                                <div class="feature">
                                    <i class="fas fa-bed"></i>
                                    <span>Queen Bed</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-expand-alt"></i>
                                    <span>300 sq ft</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-bath"></i>
                                    <span>Private Bathroom</span>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-wind"></i>
                                    <span>Air Conditioning</span>
                                </div>
                            </div>
                            
                            <div class="room-pricing">
                                <h4>Pricing</h4>
                                <p class="price">₹6,000 <span>/ month</span></p>
                                <p class="price-note">* All-inclusive package with premium amenities</p>
                            </div>

                            <div class="room-cta">
                                <a href="<?php echo isset($_SESSION['user_id']) ? ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/available_rooms.php') : 'register.php?redirect=' . urlencode('index.php'); ?>" class="btn btn-primary">Book Now</a>
                                <a href="facilities.php" class="btn btn-outline view-details-btn">View Details</a>
                            </div>
                        </div>
                        <div class="room-image">
                            <img src alt="Dormitory Room" onerror="this.src='https://images.unsplash.com/photo-1560185893-a55cbc8c57e8?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                        </div>
                    </div>

                    <?php if(!empty($roomsByType['Dormitory'])): ?>
                    <div class="available-rooms">
                        <h4>Available Dormitory Rooms</h4>
                        <div class="room-cards">
                            <?php foreach($roomsByType['Dormitory'] as $room): ?>
                            <div class="room-card">
                                <div class="room-number"><?php echo $room['room_number']; ?></div>
                                <div class="room-status <?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                    <?php echo $room['status']; ?>
                                </div>
                                <div class="room-capacity">
                                    <i class="fas fa-user"></i> 1-2 Persons
                                </div>
                                <div class="room-floor">
                                    <i class="fas fa-building"></i> Floor <?php echo $room['floor']; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <!--<section class="features-section">
        <div class="container">
            <div class="section-title">
                <h2>Key Features</h2>
                <p class="section-subtitle">Our platform offers a range of powerful features designed to make hostel management easier and more efficient.</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3 class="feature-title">Student Registration</h3>
                    <p class="feature-description">Streamlined student registration process with easy entry and management of student profiles, contact information, and documents.</p>
                    <a href="?php echo isset($_SESSION['user_id']) ? 'admin/students.php' : 'register.php'; ?>" class="feature-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bed"></i>
                    </div>
                    <h3 class="feature-title">Room Allocation</h3>
                    <p class="feature-description">Efficient room allocation system with visual interface, availability tracking, and room type categorization.</p>
                    <a href="?php echo isset($_SESSION['user_id']) ? ($_SESSION['role'] === 'admin' ? 'admin/rooms.php' : 'user/room_status.php') : 'login.php'; ?>" class="feature-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3 class="feature-title">Fee Management</h3>
                    <p class="feature-description">Streamlined fee collection system with payment tracking, invoicing, and receipt generation for hassle-free financial management.</p>
                    <a href="?php echo isset($_SESSION['user_id']) ? ($_SESSION['role'] === 'admin' ? 'admin/payments.php' : 'user/payments.php') : 'login.php'; ?>" class="feature-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h3 class="feature-title">Maintenance Tracking</h3>
                    <p class="feature-description">Track maintenance requests, schedule repairs, and ensure all hostel facilities are always in perfect working condition.</p>
                    <a href="?php echo isset($_SESSION['user_id']) ? ($_SESSION['role'] === 'admin' ? 'admin/maintenance.php' : 'user/maintenance.php') : 'login.php'; ?>" class="feature-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section> !-->

    <!-- About Section -->
    <section class="about-section">
        <div class="about-container">
            <div class="about-image">
                <img src="https://img.freepik.com/free-vector/hostel-building-illustration_23-2148657428.jpg" alt="About SP Hostel">
            </div> 
            <div class="about-content">
                <h2>About SP Hostel</h2>
                <p>Welcome To SP Hostel, where comfortable living meets academic excellence. Our mission is to provide students with a clean, safe, and supportive environment that feels like a home away from home.</p>
                <p>Our management system is designed to modernize hostel operations, making the experience better for both administrators and students.</p>
                
                <div class="about-stats">
                    <div class="stat-item">
                        <span class="stat-number" data-target="500">0</span>
                        <span class="stat-label">Students Housed</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number" data-target="120">0</span>
                        <span class="stat-label">Modern Rooms</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number" data-target="24">0</span>
                        <span class="stat-label">Staff Members</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number" data-target="15">0</span>
                        <span class="stat-label">Years Experience</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section">
        <div class="testimonials-container">
            <div class="section-title">
                <h2>Student Testimonials</h2>
                <p class="section-subtitle">Hear what our students have to say about their experience with SP Hostel.</p>
            </div>
            
            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <div class="testimonial-quote">"</div>
                    <p class="testimonial-text">The online room booking and maintenance request system made my hostel life so much easier. I love how I can report any issues instantly through the app!</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="Ahmed K." class="author-image">
                        <div class="author-details">
                            <h4 class="author-name">Ahmed K.</h4>
                            <p class="author-role">Engineering Student</p>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-quote">"</div>
                    <p class="testimonial-text">As a foreign student, I was worried about accommodation. SP Hostel's online system made the entire process stress-free. The payment system is secure and convenient.</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="Sana M." class="author-image">
                        <div class="author-details">
                            <h4 class="author-name">Sana M.</h4>
                            <p class="author-role">Arts Student</p>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-quote">"</div>
                    <p class="testimonial-text">The room allocation system is transparent and fair. I could see all available options and choose what worked best for me. The staff is responsive and helpful too!</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/men/67.jpg" alt="Rahul P." class="author-image">
                        <div class="author-details">
                            <h4 class="author-name">Rahul P.</h4>
                            <p class="author-role">Medical Student</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-container">
            <h2 class="cta-title">Ready to Get Started?</h2>
            <p class="cta-subtitle">Join our modern hostel management system today and experience the benefits of streamlined operations and enhanced student experience.</p>
            
            <?php if(!isset($_SESSION['user_id'])): ?>
                <div class="cta-buttons">
                    <a href="login.php" class="btn btn-secondary">Login Now</a>
                    <a href="register.php" class="btn btn-accent">Create Account</a>
                </div>
            <?php else: ?>
                <div class="cta-buttons">
                    <a href="<?php echo $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn btn-secondary">Go to Dashboard</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Modern Footer -->
    <footer class="modern-footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-about">
                    <h3><i class="fas fa-building"></i> SP Hostel</h3>
                    <p>Providing quality accommodation and a supportive environment for students to thrive academically and personally.</p>
                    <div class="footer-social">
                        <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-chevron-right"></i> Home</a></li>
                        <li><a href="about.php"><i class="fas fa-chevron-right"></i> About Us</a></li>
                        <li><a href="facilities.php"><i class="fas fa-chevron-right"></i> Facilities</a></li>
                        <li><a href="contact.php"><i class="fas fa-chevron-right"></i> Contact Us</a></li>
                    </ul>
                </div>
                
                <div class="footer-links">
                    <h4>For Students</h4>
                    <ul>
                        <li><a href="login.php"><i class="fas fa-chevron-right"></i> Login</a></li>
                        <li><a href="register.php"><i class="fas fa-chevron-right"></i> Register</a></li>
                        <li><a href="rules.php"><i class="fas fa-chevron-right"></i> Hostel Rules</a></li>
                        <li><a href="faq.php"><i class="fas fa-chevron-right"></i> FAQs</a></li>
                    </ul>
                </div>
                
                <div class="footer-links">
                    <h4>Contact Us</h4>
                    <div class="footer-contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>New Baneshwor, Ktm</span>
                    </div>
                    <div class="footer-contact-item">
                        <i class="fas fa-phone-alt"></i>
                        <span>+977 9841235670</span>
                    </div>
                    <div class="footer-contact-item">
                        <i class="fas fa-envelope"></i>
                        <span>info@SPhostel.com</span>
                    </div>
                    <div class="footer-contact-item">
                        <i class="fas fa-clock"></i>
                        <span>9:00 AM - 5:00 PM</span>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <span class="current-year"><?php echo date('Y'); ?></span> SP Hostel Management System. All rights reserved.</p>
            </div>
        </div>
    </footer>
    <script src="js/script.js"></script>
    <script src="js/modern.js"></script>
    <script src="js/home.js"></script>
    <script src="js/facilities.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>  