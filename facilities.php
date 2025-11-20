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
    <title>Facilities - SP Hostel Management</title>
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
                <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="facilities.php" class="active"><i class="fas fa-hotel"></i> Facilities</a></li>
                <li><a href="faq.php"><i class="fas fa-question-circle"></i> FAQs</a></li>
                <li><a href="rules.php"><i class="fas fa-clipboard-list"></i> Rules</a></li>
                <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if($_SESSION['role'] === 'admin'): ?>
                        <li><a href="admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="user/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <?php endif; ?>
                    <!-- <li><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li> -->
                <?php else: ?>
                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <!-- Hero Banner -->
    <section class="facilities-hero">
        <div class="facilities-hero-content">
            <h1>Our Hostel Facilities</h1>
            <p>Explore the comfortable accommodations and amenities we offer at SP Hostel</p>
        </div>
    </section>

    <!-- Introduction Section -->
    <section class="intro-section">
        <div class="container">
            <div class="section-title">
                <h2>Modern Facilities for Comfortable Living</h2>
                <p class="section-subtitle">We provide a range of facilities to ensure that your stay at SP Hostel is comfortable, productive, and enjoyable.</p>
            </div>
        </div>
    </section>

    <!-- Primary Facilities -->
    <section class="primary-facilities">
        <div class="container">
            <div class="facilities-grid">
                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-wifi"></i>
                    </div>
                    <h3>High-Speed WiFi</h3>
                    <p>Stay connected with our high-speed internet access available throughout the hostel premises.</p>
                </div>

                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3>Study Rooms</h3>
                    <p>Dedicated quiet spaces for focused study and academic work with proper lighting and furniture.</p>
                </div>

                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h3>Dining Hall</h3>
                    <p>Spacious dining area serving nutritious meals three times a day with various menu options.</p>
                </div>

                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-dumbbell"></i>
                    </div>
                    <h3>Fitness Center</h3>
                    <p>Well-equipped gym facility to help you stay fit and maintain an active lifestyle.</p>
                </div>

                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-couch"></i>
                    </div>
                    <h3>Common Rooms</h3>
                    <p>Comfortable lounges for relaxation, social gatherings, and recreational activities.</p>
                </div>

                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-tv"></i>
                    </div>
                    <h3>Entertainment</h3>
                    <p>TV rooms, indoor games, and recreational facilities for leisure time and entertainment.</p>
                </div>

                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-washer"></i>
                    </div>
                    <h3>Laundry Services</h3>
                    <p>Modern washing machines and dryers available for self-service or opt for our laundry service.</p>
                </div>

                <div class="facility-card">
                    <div class="facility-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>24/7 Security</h3>
                    <p>Round-the-clock security with CCTV surveillance and controlled access for your safety.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Room Types Section -->
    <!-- <section class="room-types-section">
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
                                    <a href="?php echo isset($_SESSION['user_id']) ? 'user/room_status.php' : 'register.php'; ?>" class="btn btn-primary">Book Now</a>
                                    <a href="#" class="btn btn-outline view-details-btn">View Details</a>
                                </div>
                            </div>
                            <div class="room-image">
                                <img src="images/single-room.jpg" alt="Single Room" onerror="this.src='https://images.unsplash.com/photo-1513694203232-719a280e022f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                            </div>
                        </div>

                        ?php if(!empty($roomsByType['Single'])): ?>
                        <div class="available-rooms">
                            <h4>Available Single Rooms</h4>
                            <div class="room-cards">
                                ?php foreach($roomsByType['Single'] as $room): ?>
                                <div class="room-card">
                                    <div class="room-number">?php echo $room['room_number']; ?></div>
                                    <div class="room-status ?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                        ?php echo $room['status']; ?>
                                    </div>
                                    <div class="room-capacity">
                                        <i class="fas fa-user"></i> 1 Person
                                    </div>
                                    <div class="room-floor">
                                        <i class="fas fa-building"></i> Floor ?php echo $room['floor']; ?>
                                    </div>
                                </div>
                                ?php endforeach; ?>
                            </div>
                        </div>
                        ?php endif; ?>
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
                                    <a href="?php echo isset($_SESSION['user_id']) ? 'user/room_status.php' : 'register.php'; ?>" class="btn btn-primary">Book Now</a>
                                    <a href="#" class="btn btn-outline view-details-btn">View Details</a>
                                </div>
                            </div>
                            <div class="room-image">
                                <img src="images/double-room.jpg" alt="Double Room" onerror="this.src='https://images.unsplash.com/photo-1555854877-bab0e564b8d5?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                            </div>
                        </div>

                        ?php if(!empty($roomsByType['Double'])): ?>
                        <div class="available-rooms">
                            <h4>Available Double Rooms</h4>
                            <div class="room-cards">
                                ?php foreach($roomsByType['Double'] as $room): ?>
                                <div class="room-card">
                                    <div class="room-number">?php echo $room['room_number']; ?></div>
                                    <div class="room-status ?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                        ?php echo $room['status']; ?>
                                    </div>
                                    <div class="room-capacity">
                                        <i class="fas fa-user"></i> 2 Persons
                                    </div>
                                    <div class="room-floor">
                                        <i class="fas fa-building"></i> Floor ?php echo $room['floor']; ?>
                                    </div>
                                </div>
                                ?php endforeach; ?>
                            </div>
                        </div>
                        ?php endif; ?>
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
                                    <a href="?php echo isset($_SESSION['user_id']) ? 'user/room_status.php' : 'register.php'; ?>" class="btn btn-primary">Book Now</a>
                                    <a href="#" class="btn btn-outline view-details-btn">View Details</a>
                                </div>
                            </div>
                            <div class="room-image">
                                <img src="images/triple-room.jpg" alt="Triple Room" onerror="this.src='https://images.unsplash.com/photo-1493809842364-78817add7ffb?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                            </div>
                        </div>

                        ?php if(!empty($roomsByType['Triple'])): ?>
                        <div class="available-rooms">
                            <h4>Available Triple Rooms</h4>
                            <div class="room-cards">
                                ?php foreach($roomsByType['Triple'] as $room): ?>
                                <div class="room-card">
                                    <div class="room-number">?php echo $room['room_number']; ?></div>
                                    <div class="room-status ?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                        ?php echo $room['status']; ?>
                                    </div>
                                    <div class="room-capacity">
                                        <i class="fas fa-user"></i> 3 Persons
                                    </div>
                                    <div class="room-floor">
                                        <i class="fas fa-building"></i> Floor ?php echo $room['floor']; ?>
                                    </div>
                                </div>
                                ?php endforeach; ?>
                            </div>
                        </div>
                        ?php endif; ?>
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
                                    <a href="?php echo isset($_SESSION['user_id']) ? 'user/room_status.php' : 'register.php'; ?>" class="btn btn-primary">Book Now</a>
                                    <a href="#" class="btn btn-outline view-details-btn">View Details</a>
                                </div>
                            </div>
                            <div class="room-image">
                                <img src="images/Dormitory-room.jpg" alt="Dormitory Room" onerror="this.src='https://images.unsplash.com/photo-1560185893-a55cbc8c57e8?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';this.onerror=null;">
                            </div>
                        </div>

                        ?php if(!empty($roomsByType['Dormitory'])): ?>
                        <div class="available-rooms">
                            <h4>Available Dormitory Rooms</h4>
                            <div class="room-cards">
                                ?php foreach($roomsByType['Dormitory'] as $room): ?>
                                <div class="room-card">
                                    <div class="room-number">?php echo $room['room_number']; ?></div>
                                    <div class="room-status ?php echo $room['status'] == 'Available' ? 'available' : 'occupied'; ?>">
                                        ?php echo $room['status']; ?>
                                    </div>
                                    <div class="room-capacity">
                                        <i class="fas fa-user"></i> 1-2 Persons
                                    </div>
                                    <div class="room-floor">
                                        <i class="fas fa-building"></i> Floor ?php echo $room['floor']; ?>
                                    </div>
                                </div>
                                ?php endforeach; ?>
                            </div>
                        </div>
                        ?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section> !-->

    <!-- Virtual Tour Section -->
    <section class="virtual-tour-section">
        <div class="container">
            <div class="section-title">
                <h2>Virtual Tour</h2>
                <p class="section-subtitle">Take a virtual tour of our hostel facilities and get a feel for your future home.</p>
            </div>
            
            <div class="tour-content">
                <div class="tour-video">
                    <iframe src="https://www.youtube.com/embed/bUU4QQFo38o?si=BNXqg5BF52LhRg9z" title="Virtual Tour of SP Hostel" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
                <div class="tour-gallery">
                    <div class="gallery-item">
                        <img src alt="Hostel Facility" onerror="this.src='https://thumbs.dreamstime.com/z/hostel-sign-brick-wall-background-41601796.jpg?ct=jpeg';this.onerror=null;">
                    </div>
                    <div class="gallery-item">
                        <img src alt="Hostel Facility" onerror="this.src='https://static.vecteezy.com/system/resources/thumbnails/044/826/885/small/eco-city-with-modern-exterior-design-of-apartment-building-and-landscaping-garden-yard-by-residential-buildings-contemporary-eco-friendly-residential-architecture-eco-friendly-living-in-a-city-photo.JPG';this.onerror=null;">
                    </div>
                    <div class="gallery-item">
                        <img src alt="Hostel Facility" onerror="this.src='https://thumbs.dreamstime.com/b/breakfast-buffet-modern-hotel-motel-hostel-self-service-103086820.jpg?w=768';this.onerror=null;">
                    </div>
                    <div class="gallery-item">
                        <img src alt="Hostel Facility" onerror="this.src='https://thumbs.dreamstime.com/b/simple-student-style-dorm-bedroom-hostel-dormitory-room-ai-generated-358208552.jpg?w=992';this.onerror=null;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-container">
            <h2 class="cta-title">Ready to Make SP Your Home?</h2>
            <p class="cta-subtitle">Join our community of students and experience comfortable, affordable living with top-notch facilities.</p>
            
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

    <script src="js/facilities.js"></script>
</body>
</html> 