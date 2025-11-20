<?php
session_start();
require_once 'db_connection.php';

// FAQ categories and items
$faq_categories = [
    [
        'id' => 'general',
        'name' => 'General Information',
        'icon' => 'fa-info-circle',
        'items' => [
            [
                'question' => 'What is SP Hostel?',
                'answer' => 'SP Hostel is a premium student accommodation facility designed to provide a comfortable, safe, and conducive environment for students during their academic journey. We offer various room types, excellent amenities, and a supportive community atmosphere.'
            ],
            [
                'question' => 'Who can stay at SP Hostel?',
                'answer' => 'SP Hostel primarily caters to college and university students. Both undergraduate and postgraduate students are eligible to apply for accommodation.'
            ],
            [
                'question' => 'Where is SP Hostel located?',
                'answer' => 'SP Hostel is strategically located at 123 University Avenue, easily accessible from major educational institutions in the city. The hostel is well-connected by public transportation.'
            ],
            [
                'question' => 'How can I contact the hostel administration?',
                'answer' => 'You can reach our administration team through various channels: <br>
                - Phone: +977 9841235670 <br>
                - Email: info@SPhostel.com <br>
                - Visit our office during working hours (9:00 AM - 5:00 PM, Monday to Friday) <br>
                - Use the contact form on our website'
            ]
        ]
    ],
    [
        'id' => 'application',
        'name' => 'Application & Admission',
        'icon' => 'fa-file-alt',
        'items' => [
            [
                'question' => 'How do I apply for accommodation at SP Hostel?',
                'answer' => 'To apply for accommodation, follow these steps: <br>
                1. Register on our website by creating an account <br>
                2. Complete your profile with all required information <br>
                3. Submit an accommodation request through your dashboard <br>
                4. Wait for approval from the administration <br>
                5. Once approved, make the necessary payments to confirm your booking'
            ],
            [
                'question' => 'What documents are required for hostel admission?',
                'answer' => 'The following documents are required for hostel admission: <br>
                - College/University ID card or admission letter <br>
                - Government-issued ID proof (Aadhar card, passport, etc.) <br>
                - Recent passport-sized photographs <br>
                - Address proof <br>
                - Parent/Guardian contact details <br>
                - Medical fitness certificate (if applicable)'
            ],
            [
                'question' => 'Can I apply for accommodation mid-semester?',
                'answer' => 'Yes, you can apply for accommodation at any time during the academic year, subject to room availability. However, we recommend applying well in advance, especially before the beginning of each semester, to secure your preferred room type.'
            ],
            [
                'question' => 'Is there a waiting list for room allocation?',
                'answer' => 'Yes, if all rooms are occupied, we maintain a waiting list. When vacancies arise, we allocate rooms based on the order of applications on the waiting list. You will be notified when a room becomes available for you.'
            ]
        ]
    ],
    [
        'id' => 'rooms',
        'name' => 'Rooms & Facilities',
        'icon' => 'fa-bed',
        'items' => [
            [
                'question' => 'What types of rooms do you offer?',
                'answer' => 'We offer various room types to suit different preferences and budgets: <br>
                - Single occupancy rooms <br>
                - Double occupancy rooms <br>
                - Triple occupancy rooms <br>
                - Dormitory rooms <br>
                Each room type comes with different amenities and pricing.'
            ],
            [
                'question' => 'What amenities are provided in the rooms?',
                'answer' => 'All rooms are furnished with: <br>
                - Bed with mattress <br>
                - Study table and chair <br>
                - Wardrobe/cupboard <br>
                - Bookshelf <br>
                - Ceiling fan <br>
                Premium rooms also include additional amenities like air conditioning, attached bathroom, mini-refrigerator, etc.'
            ],
            [
                'question' => 'Are the rooms air-conditioned?',
                'answer' => 'Air conditioning is available in our Dormitory rooms and can be opted for in other room types at an additional cost, subject to availability and technical feasibility.'
            ],
            [
                'question' => 'Do you provide bedding and linen?',
                'answer' => 'Basic bedding including a mattress is provided. However, students are required to bring their own bed sheets, pillow covers, blankets, and towels. We also have partnerships with local vendors who can provide these items at discounted rates if needed.'
            ]
        ]
    ],
    [
        'id' => 'fees',
        'name' => 'Fees & Payments',
        'icon' => 'fa-money-bill-wave',
        'items' => [
            [
                'question' => 'What are the hostel fees?',
                'answer' => 'Hostel fees vary based on the room type: <br>
                - Single Room: ₹8,000 per month <br>
                - Double Room: ₹6,000 per month (per person) <br>
                - Triple Room: ₹5,000 per month (per person) <br>
                - Dormitory Room: ₹12,000 per month <br>
                These rates are inclusive of basic utilities like water and electricity (up to a reasonable limit).'
            ],
            [
                'question' => 'What payment methods do you accept?',
                'answer' => 'We accept various payment methods including: <br>
                - Online bank transfers <br>
                - Credit/debit cards <br>
                - UPI payments <br>
                - Demand drafts <br>
                All payments should be made to the official hostel account. We do not accept cash payments for security reasons.'
            ],
            [
                'question' => 'Is there a security deposit?',
                'answer' => 'Yes, a refundable security deposit of ₹5,000 is required at the time of admission. This deposit is refundable when you vacate the hostel, subject to deductions for any damages or outstanding dues.'
            ],
            [
                'question' => 'What is the fee payment schedule?',
                'answer' => 'Hostel fees can be paid in the following ways: <br>
                - Monthly basis: Due by the 5th of each month <br>
                - Quarterly basis: 3 months in advance (5% discount) <br>
                - Half-yearly basis: 6 months in advance (7.5% discount) <br>
                - Yearly basis: 12 months in advance (10% discount)'
            ]
        ]
    ],
    [
        'id' => 'rules',
        'name' => 'Rules & Regulations',
        'icon' => 'fa-gavel',
        'items' => [
            [
                'question' => 'What are the hostel visiting hours?',
                'answer' => 'Visitors are allowed between 9:00 AM and 8:00 PM. All visitors must register at the reception and are not permitted to stay overnight without prior permission from the hostel management.'
            ],
            [
                'question' => 'What is the hostel curfew time?',
                'answer' => 'The hostel gate closes at 10:30 PM on weekdays and 11:30 PM on weekends. If you need to return later for academic or other important reasons, prior permission must be obtained from the hostel warden.'
            ],
            [
                'question' => 'Are there any restrictions on electrical appliances?',
                'answer' => 'For safety reasons, high-power consumption appliances like electric heaters, irons, and cooking appliances are not permitted in the rooms. However, laptops, mobile chargers, and low-wattage study lamps are allowed.'
            ],
            [
                'question' => 'What are the consequences of breaking hostel rules?',
                'answer' => 'Depending on the severity of the violation, consequences may include: <br>
                - Verbal warning <br>
                - Written warning <br>
                - Fine <br>
                - Parent/guardian notification <br>
                - Temporary suspension <br>
                - Permanent expulsion from the hostel <br>
                We follow a fair disciplinary process that includes giving students an opportunity to explain their side.'
            ]
        ]
    ],
    [
        'id' => 'food',
        'name' => 'Food & Dining',
        'icon' => 'fa-utensils',
        'items' => [
            [
                'question' => 'Do you provide meals?',
                'answer' => 'Yes, we provide three meals a day (breakfast, lunch, and dinner) as well as evening tea/snacks. All meals are served in our dining hall according to the scheduled timings.'
            ],
            [
                'question' => 'What type of food is served?',
                'answer' => 'We serve a balanced, nutritious menu of vegetarian and non-vegetarian options. Our menu is diverse and changes daily to provide variety. Special meals are arranged during festivals and celebrations.'
            ],
            [
                'question' => 'What are the dining hall hours?',
                'answer' => 'Our dining hall operates during the following hours: <br>
                - Breakfast: 7:00 AM - 9:00 AM <br>
                - Lunch: 12:00 PM - 2:00 PM <br>
                - Evening Snacks: 5:00 PM - 6:00 PM <br>
                - Dinner: 7:30 PM - 9:30 PM <br>
                These timings may be adjusted during holidays or special occasions.'
            ],
            [
                'question' => 'Can you accommodate dietary restrictions or allergies?',
                'answer' => 'Yes, we can accommodate special dietary requirements including vegetarian, vegan, or specific food allergies. Please inform the administration at the time of admission or approach the hostel warden with your specific requirements.'
            ]
        ]
    ],
    [
        'id' => 'other',
        'name' => 'Other Questions',
        'icon' => 'fa-question-circle',
        'items' => [
            [
                'question' => 'Is WiFi available in the hostel?',
                'answer' => 'Yes, high-speed WiFi is available throughout the hostel premises. The service is included in the hostel fees with a fair usage policy. Additional bandwidth can be purchased if required.'
            ],
            [
                'question' => 'Are laundry facilities available?',
                'answer' => 'Yes, we provide both self-service laundry facilities with washing machines and dryers, and a paid laundry service for those who prefer it. Ironing facilities are also available in designated areas.'
            ],
            [
                'question' => 'How is security managed at the hostel?',
                'answer' => 'Security is our top priority. We maintain 24/7 security personnel, CCTV surveillance, biometric access control for entry, and regular security patrols. All visitors must register at the reception before entering.'
            ],
            [
                'question' => 'What recreational facilities are available?',
                'answer' => 'We offer various recreational facilities including: <br>
                - Indoor game room (table tennis, carrom, chess) <br>
                - Fitness center/gym <br>
                - TV room with streaming services <br>
                - Reading room/library <br>
                - Outdoor sports area (badminton, volleyball) <br>
                - Regular cultural and recreational events'
            ]
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQs - SP Hostel Management</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/modern.css">
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/faq.css">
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
                <li><a href="faq.php" class="active"><i class="fas fa-question-circle"></i> FAQs</a></li>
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
    <section class="faq-hero">
        <div class="faq-hero-content">
            <h1>Frequently Asked Questions</h1>
            <p>Find answers to commonly asked questions about our hostel</p>
        </div>
    </section>

    <!-- Search Section -->
    <section class="faq-search-section">
        <div class="container">
            <div class="search-container">
                <h2>How can we help you?</h2>
                <div class="search-box">
                    <input type="text" id="faq-search" placeholder="Search for answers...">
                    <button type="button" id="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <p class="search-note">Or browse through our categories below</p>
            </div>
        </div>
    </section>

    <!-- FAQ Categories -->
    <section class="faq-categories-section">
        <div class="container">
            <div class="categories-container">
                <ul class="categories-list">
                    <li class="category-item active" data-target="all">
                        <i class="fas fa-th"></i>
                        <span>All Categories</span>
                    </li>
                    <?php foreach ($faq_categories as $category): ?>
                        <li class="category-item" data-target="<?php echo $category['id']; ?>">
                            <i class="fas <?php echo $category['icon']; ?>"></i>
                            <span><?php echo $category['name']; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>

    <!-- FAQ Content -->
    <section class="faq-content-section">
        <div class="container">
            <!-- All Categories Section -->
            <div class="faq-category-content active" id="all">
                <?php foreach ($faq_categories as $category): ?>
                    <div class="category-header">
                        <h2><i class="fas <?php echo $category['icon']; ?>"></i> <?php echo $category['name']; ?></h2>
                    </div>
                    <div class="faq-items">
                        <?php foreach ($category['items'] as $item): ?>
                            <div class="faq-item">
                                <div class="faq-question">
                                    <h3><?php echo $item['question']; ?></h3>
                                    <span class="faq-toggle"><i class="fas fa-plus"></i></span>
                                </div>
                                <div class="faq-answer">
                                    <p><?php echo $item['answer']; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Individual Category Sections -->
            <?php foreach ($faq_categories as $category): ?>
                <div class="faq-category-content" id="<?php echo $category['id']; ?>">
                    <div class="category-header">
                        <h2><i class="fas <?php echo $category['icon']; ?>"></i> <?php echo $category['name']; ?></h2>
                    </div>
                    <div class="faq-items">
                        <?php foreach ($category['items'] as $item): ?>
                            <div class="faq-item">
                                <div class="faq-question">
                                    <h3><?php echo $item['question']; ?></h3>
                                    <span class="faq-toggle"><i class="fas fa-plus"></i></span>
                                </div>
                                <div class="faq-answer">
                                    <p><?php echo $item['answer']; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- No Results Section -->
            <div class="no-results" style="display: none;">
                <i class="fas fa-search"></i>
                <h3>No matching questions found</h3>
                <p>Try different keywords or browse through the categories</p>
                <button type="button" class="btn btn-primary reset-search">Reset Search</button>
            </div>
        </div>
    </section>

    <!-- Still Have Questions Section -->
    <section class="question-cta-section">
        <div class="container">
            <div class="question-cta">
                <h2>Still Have Questions?</h2>
                <p>If you couldn't find the answer you were looking for, please feel free to contact us directly.</p>
                <div class="cta-buttons">
                    <a href="contact.php" class="btn btn-primary">Contact Us</a>
                    <a href="tel:+1234567890" class="btn btn-secondary"><i class="fas fa-phone-alt"></i> Call Us</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Related Information Section -->
    <section class="related-info-section">
        <div class="container">
            <div class="section-title">
                <h2>Useful Resources</h2>
                <p class="section-subtitle">Check out these related pages for more information</p>
            </div>

            <div class="resources-grid">
                <a href="facilities.php" class="resource-card">
                    <div class="resource-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <h3>Hostel Facilities</h3>
                    <p>Explore our accommodation options and amenities</p>
                </a>

                <a href="rules.php" class="resource-card">
                    <div class="resource-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <h3>Hostel Rules</h3>
                    <p>Learn about our policies and regulations</p>
                </a>

                <a href="#" class="resource-card">
                    <div class="resource-icon">
                        <i class="fas fa-download"></i>
                    </div>
                    <h3>Hostel Handbook</h3>
                    <p>Download our complete hostel guide</p>
                </a>

                <a href="contact.php" class="resource-card">
                    <div class="resource-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3>Get In Touch</h3>
                    <p>Contact our team for personalized assistance</p>
                </a>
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

    <script src="js/faq.js"></script>
</body>
</html> 