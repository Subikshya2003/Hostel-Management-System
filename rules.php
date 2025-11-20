<?php
session_start();
require_once 'db_connection.php';

// Rules categories and items
$rules_categories = [
    [
        'id' => 'general',
        'name' => 'General Rules',
        'icon' => 'fa-book',
        'description' => 'Basic guidelines for all residents to ensure a peaceful and harmonious living environment.',
        'rules' => [
            'All students must maintain discipline and decorum in the hostel premises.',
            'Residents must carry their ID cards at all times and present them when requested by hostel staff.',
            'Smoking, alcohol consumption, and use of narcotic substances are strictly prohibited in and around the hostel premises.',
            'Ragging in any form is strictly prohibited and will result in immediate expulsion.',
            'Residents should be dressed appropriately in common areas of the hostel.',
            'Playing loud music or making noise that disturbs others is prohibited, especially during study hours and after 10:00 PM.',
            'Residents are responsible for keeping their rooms and common areas clean and tidy.',
            'Damage to hostel property will result in fines and disciplinary action.'
        ]
    ],
    [
        'id' => 'timing',
        'name' => 'Timings & Attendance',
        'icon' => 'fa-clock',
        'description' => 'Rules regarding hostel timings, attendance, and night-out procedures.',
        'rules' => [
            'Hostel main gate closes at 10:30 PM on weekdays and 11:30 PM on weekends.',
            'All residents must be present in their rooms during night attendance at 11:00 PM.',
            'Late entries require prior permission from the hostel warden.',
            'For staying out overnight, residents must obtain written permission from the warden at least 24 hours in advance.',
            'Parents/guardians will be contacted for verification for night-out permissions.',
            'Attendance is mandatory and will be taken daily by the hostel staff.',
            'Residents planning to leave for vacation or holidays must inform the warden in advance.',
            'Continuous absence from the hostel without prior permission may result in disciplinary action.'
        ]
    ],
    [
        'id' => 'rooms',
        'name' => 'Room Rules',
        'icon' => 'fa-home',
        'description' => 'Guidelines for room maintenance, allocation, and restrictions.',
        'rules' => [
            'Room allocation is done by the hostel administration and no changes are allowed without permission.',
            'Residents are responsible for the safety of their belongings. The hostel will not be responsible for any loss or damage.',
            'Residents must not damage walls by pasting posters or driving nails.',
            'No electrical appliances except laptops, mobile chargers, and low-wattage study lamps are allowed in rooms.',
            'Cooking in rooms is strictly prohibited.',
            'Room keys must be deposited at the office when leaving for vacations.',
            'Rooms are subject to inspection by hostel authorities at any time.',
            'Residents must switch off lights, fans, and other electrical appliances when leaving their rooms.'
        ]
    ],
    [
        'id' => 'visitors',
        'name' => 'Visitors & Guests',
        'icon' => 'fa-users',
        'description' => 'Rules regarding visitors, guests, and their permitted hours.',
        'rules' => [
            'Visitors are allowed only between 9:00 AM and 8:00 PM.',
            'All visitors must register at the reception desk and provide valid identification.',
            'Visitors are restricted to the visitor\'s lounge area only and are not allowed in student rooms.',
            'Overnight stay of guests is not permitted without prior written permission from the warden.',
            'Male visitors are not allowed in female hostels and vice versa.',
            'Parents and guardians can visit resident rooms only with prior permission from the warden.',
            'The hostel administration reserves the right to deny entry to any visitor.',
            'Residents are responsible for the conduct of their visitors.'
        ]
    ],
    [
        'id' => 'dining',
        'name' => 'Dining Rules',
        'icon' => 'fa-utensils',
        'description' => 'Guidelines for dining hall etiquette and meal timings.',
        'rules' => [
            'Residents must follow the dining hall timings strictly.',
            'Food will not be served outside scheduled meal timings except in cases of illness (with proper authorization).',
            'Residents must maintain queue discipline in the dining hall.',
            'Wasting food is discouraged. Take only what you can consume.',
            'Utensils, cutlery, and food items must not be taken out of the dining hall.',
            'Residents must be properly dressed while visiting the dining hall.',
            'Maintain cleanliness and silence in the dining area.',
            'Complaints regarding food quality or service should be entered in the complaint register or reported to the mess committee.'
        ]
    ],
    [
        'id' => 'facilities',
        'name' => 'Facilities Usage',
        'icon' => 'fa-dumbbell',
        'description' => 'Rules for using common facilities like gym, recreation room, etc.',
        'rules' => [
            'Common facilities are available for all residents during designated hours only.',
            'Gym equipment must be used properly and returned to its place after use.',
            'Recreation room should be kept clean and orderly.',
            'Library books and reading materials should be handled with care and returned on time.',
            'Computer lab facilities are for academic purposes only.',
            'Sports equipment must be returned in good condition after use.',
            'Laundry facilities should be used according to the schedule posted.',
            'Any damage to facilities must be reported immediately to the hostel office.'
        ]
    ],
    [
        'id' => 'discipline',
        'name' => 'Disciplinary Actions',
        'icon' => 'fa-gavel',
        'description' => 'Consequences for rule violations and disciplinary procedures.',
        'rules' => [
            'Violation of hostel rules may result in verbal warning, written warning, fine, suspension, or expulsion depending on the severity.',
            'Three written warnings may lead to expulsion from the hostel.',
            'Involvement in activities like ragging, substance abuse, or violence will lead to immediate expulsion.',
            'Fines must be paid within the stipulated time frame.',
            'Appeals against disciplinary actions can be made to the hostel committee within 7 days.',
            'Students with outstanding fines will not receive clearance for examinations or graduation.',
            'Disciplinary actions will be communicated to parents/guardians and academic departments.',
            'The decision of the Hostel Director/Chief Warden in disciplinary matters shall be final.'
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Rules - SP Hostel Management</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/modern.css">
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/rules.css">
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
                <li><a href="facilities.php"><i class="fas fa-hotel"></i> Facilities</a></li>
                <li><a href="faq.php"><i class="fas fa-question-circle"></i> FAQs</a></li>
                <li><a href="rules.php" class="active"><i class="fas fa-clipboard-list"></i> Rules</a></li>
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
    <section class="rules-hero">
        <div class="rules-hero-content">
            <h1>Hostel Rules & Regulations</h1>
            <p>Guidelines for a harmonious and productive living environment</p>
        </div>
    </section>

    <!-- Introduction Section -->
    <section class="rules-intro-section">
        <div class="container">
            <div class="rules-intro">
                <div class="intro-content">
                    <h2>A Guide to Hostel Living</h2>
                    <p>The rules and regulations outlined here are designed to ensure that all residents can enjoy a safe, comfortable, and conducive living environment. These guidelines promote mutual respect, responsibility, and community spirit among all hostel residents.</p>
                    <p>Compliance with these rules is mandatory for all residents. Violations may result in disciplinary action as deemed appropriate by the hostel administration.</p>
                </div>
                <div class="intro-image">
                    <img src="images/rules-illustration.svg" alt="Rules Illustration" onerror="this.src='https://cdn.jsdelivr.net/gh/igmoweb/blocks-dashboard@master/app/static/img/calendar.svg'; this.onerror=null;">
                </div>
            </div>
        </div>
    </section>

    <!-- Rules Navigation -->
    <section class="rules-nav-section">
        <div class="container">
            <div class="rules-nav">
                <ul class="rules-nav-list">
                    <?php foreach ($rules_categories as $index => $category): ?>
                        <li class="rules-nav-item <?php echo $index === 0 ? 'active' : ''; ?>" data-target="<?php echo $category['id']; ?>">
                            <i class="fas <?php echo $category['icon']; ?>"></i>
                            <span><?php echo $category['name']; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>

    <!-- Rules Content -->
    <section class="rules-content-section">
        <div class="container">
            <?php foreach ($rules_categories as $index => $category): ?>
                <div class="rules-category <?php echo $index === 0 ? 'active' : ''; ?>" id="<?php echo $category['id']; ?>">
                    <div class="category-header">
                        <div class="category-icon">
                            <i class="fas <?php echo $category['icon']; ?>"></i>
                        </div>
                        <div class="category-title">
                            <h2><?php echo $category['name']; ?></h2>
                            <p><?php echo $category['description']; ?></p>
                        </div>
                    </div>
                    
                    <div class="rules-list">
                        <?php foreach ($category['rules'] as $index => $rule): ?>
                            <div class="rule-item">
                                <div class="rule-number"><?php echo $index + 1; ?></div>
                                <div class="rule-text"><?php echo $rule; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Rules PDF Section -->
    <section class="rules-pdf-section">
        <div class="container">
            <div class="pdf-container">
                <div class="pdf-content">
                    <h2>Download Complete Rules</h2>
                    <p>Access the comprehensive hostel rulebook with detailed guidelines, procedures, and policies.</p>
                    <a href="#" class="btn btn-primary">Download PDF <i class="fas fa-download"></i></a>
                </div>
                <div class="pdf-image">
                    <img src alt="PDF Download" onerror="this.src='https://cdn.jsdelivr.net/gh/igmoweb/blocks-dashboard@master/app/static/img/document.svg'; this.onerror=null;">
                </div>
            </div>
        </div>
    </section>

    <!-- Acknowledgement Section -->
    <section class="acknowledgement-section">
        <div class="container">
            <div class="acknowledgement-container">
                <h2>Acknowledgement of Rules</h2>
                <p>All residents are required to read and acknowledge these rules upon admission. By accepting accommodation at SP Hostel, you agree to abide by these rules and regulations.</p>
                
                <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] !== 'admin'): ?>
                    <button type="button" class="btn btn-primary" id="acknowledge-btn">I Acknowledge These Rules</button>
                    <div class="acknowledgement-success" style="display: none;">
                        <i class="fas fa-check-circle"></i>
                        <p>Thank you for acknowledging the hostel rules.</p>
                    </div>
                <?php elseif(!isset($_SESSION['user_id'])): ?>
                    <p class="login-prompt">Please <a href="login.php">login</a> to acknowledge these rules.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Questions Section -->
    <section class="questions-section">
        <div class="container">
            <div class="questions-container">
                <h2>Have Questions?</h2>
                <p>If you have any questions or need clarification about these rules, feel free to contact the hostel administration or check our FAQs section.</p>
                <div class="questions-buttons">
                    <a href="contact.php" class="btn btn-primary">Contact Administration</a>
                    <a href="faq.php" class="btn btn-secondary">View FAQs</a>
                </div>
            </div>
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

    <script src="js/rules.js"></script>
</body>
</html> 