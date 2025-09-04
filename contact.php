<?php
session_start();

// Check if user is logged in (optional, for navigation consistency)
$loggedIn = isset($_SESSION['user_id']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    require 'includes/db.php';

    $name = filter_var(trim($_POST['fullName']), FILTER_SANITIZE_STRING);
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $phone = filter_var(trim($_POST['phone']), FILTER_SANITIZE_STRING);
    $subject = filter_var(trim($_POST['subject']), FILTER_SANITIZE_STRING);
    $message = filter_var(trim($_POST['message']), FILTER_SANITIZE_STRING);

    // Basic validation
    if (empty($name) || empty($email) || empty($phone) || empty($subject) || empty($message)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO messages (name, email, phone, subject, message) VALUES (:name, :email, :phone, :subject, :message)");
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':subject' => $subject,
                ':message' => $message
            ]);
            $success = "Message sent successfully! We will get back to you soon.";
            // Optionally clear form fields after success
            $name = $email = $phone = $subject = $message = '';
        } catch (PDOException $e) {
            $error = "Failed to send message: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixO - Contact Us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #1a2526;
            overflow-x: hidden;
        }

        /* Hero Section Styles */
        .hero-section {
            padding: 100px 0;
            background: white; /* Solid white background */
            position: relative;
            overflow: hidden;
        }
        .hero-section h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            text-align: center;
            color: #1a2526;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }
        .hero-section h1 span {
            color: #e83e8c; /* Solid color instead of gradient */
        }
        .hero-section p.subtitle {
            color: #6c757d;
            font-size: 1.3rem;
            text-align: center;
            margin-bottom: 50px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
            z-index: 1;
            font-style: italic;
        }
        .hero-content {
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            gap: 30px;
            position: relative;
            z-index: 1;
        }

        /* Left Sidebar (Contact Information) */
        .contact-info {
            flex: 0 0 30%;
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            border: 2px solid #e9ecef; /* Solid border */
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .contact-info:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        .contact-info h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a2526; /* Solid color instead of gradient */
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .contact-info p {
            font-size: 1rem;
            color: #4a5d62;
            margin-bottom: 15px;
            line-height: 1.6;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .contact-info i {
            color: #e83e8c;
            transition: transform 0.3s ease;
        }
        .contact-info p:hover i {
            transform: scale(1.2);
        }
        .contact-info .highlight {
            color: #e83e8c;
            font-weight: 600;
        }
        .contact-info .hours {
            margin-top: 20px;
            font-style: none;
        }

        /* Right Section (Form) */
        .contact-form-section {
            flex: 0 0 70%;
        }
        .contact-form {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            border: 2px solid #e9ecef; /* Solid border */
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .contact-form:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        .contact-form label {
            font-size: 1rem;
            color: #1a2526;
            margin-bottom: 5px;
            display: block;
            font-weight: 500;
        }
        .contact-form input,
        .contact-form textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: none;
            border-bottom: 2px solid #e9ecef;
            background: transparent;
            transition: border-color 0.3s ease;
            font-size: 1rem;
            color: #1a2526;
        }
        .contact-form input:focus,
        .contact-form textarea:focus {
            border-bottom: 2px solid #e83e8c;
            outline: none;
        }
        .contact-form input::placeholder,
        .contact-form textarea::placeholder {
            color: #6c757d;
            font-style: none;
        }
        .contact-form .form-group {
            position: relative;
        }
        .contact-form .form-group::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: #e83e8c; /* Solid color for underline animation */
            transition: width 0.3s ease;
        }
        .contact-form input:focus + .form-group::after,
        .contact-form textarea:focus + .form-group::after {
            width: 100%;
        }
        .contact-form button {
            background: linear-gradient(90deg, #e83e8c, #ff6f91); /* Keep gradient on button */
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: block;
            margin: 0 auto;
        }
        .contact-form button:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(232, 62, 140, 0.5);
        }
        .alert {
            margin-top: 10px;
            text-align: center;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2.2rem;
            }
            .hero-section p.subtitle {
                font-size: 1rem;
            }
            .hero-content {
                flex-direction: column;
                gap: 20px;
            }
            .contact-info, .contact-form-section {
                flex: 0 0 100%;
            }
            .contact-form {
                padding: 20px;
            }
        }

        /* Footer Styles */
        .footer-section {
            padding: 50px 0;
            background: linear-gradient(135deg, #1a2526 0%, #2c3738 100%);
            color: #adb5bd;
            text-align: center;
        }
        .footer-section p {
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        .footer-section a {
            color: #e83e8c;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .footer-section a:hover {
            color: #d81b60;
        }
    </style>
</head>
<body>
<?php require 'includes/header.php'; ?>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1>Get In <span>Touch</span></h1>
            <p class="subtitle">Contact Us<br>Have questions or need assistance? Our team is here to help you with all your home service needs.</p>
            <div class="hero-content">
                <!-- Contact Information (Left Sidebar) -->
                <div class="contact-info">
                    <h3>Contact Information</h3>
                    <p><i class="fas fa-phone"></i> Phone: <span class="highlight">+91 98765 43210</span></p>
                    <p><i class="fas fa-envelope"></i> Email: <span class="highlight">support@fixo.com</span></p>
                    <p><i class="fas fa-map-marker-alt"></i> Address: <span class="highlight">123 MG Road, Bangalore, Karnataka, India - 560001</span></p>
                    <div class="hours">
                        <p><strong>Business Hours</strong></p>
                        <p>Monday - Friday: 8:00 AM - 8:00 PM</p>
                        <p>Saturday: 9:00 AM - 6:00 PM</p>
                        <p>Sunday: Closed</p>
                    </div>
                </div>

                <!-- Form (Right Section) -->
                <div class="contact-form-section">
                    <div class="contact-form">
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        <form action="" method="POST">
                            <div class="mb-3 form-group">
                                <label for="fullName">Full Name</label>
                                <input type="text" id="fullName" name="fullName" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" placeholder="Enter your full name" required>
                            </div>
                            <div class="mb-3 form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" placeholder="Enter your email" required>
                            </div>
                            <div class="mb-3 form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" placeholder="Enter your phone number" required>
                            </div>
                            <div class="mb-3 form-group">
                                <label for="subject">Subject</label>
                                <input type="text" id="subject" name="subject" value="<?php echo isset($subject) ? htmlspecialchars($subject) : ''; ?>" placeholder="Enter the subject" required>
                            </div>
                            <div class="mb-3 form-group">
                                <label for="message">Message</label>
                                <textarea id="message" name="message" rows="4" placeholder="Write your message here" required><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
                            </div>
                            <button type="submit" name="contact_submit">Send</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php require 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add fade-in animation for hero content
        document.addEventListener('DOMContentLoaded', () => {
            const contactInfo = document.querySelector('.contact-info');
            const contactForm = document.querySelector('.contact-form');
            contactInfo.style.opacity = '0';
            contactInfo.style.transform = 'translateX(-20px)';
            contactForm.style.opacity = '0';
            contactForm.style.transform = 'translateX(20px)';
            contactInfo.style.transition = 'all 0.5s ease';
            contactForm.style.transition = 'all 0.5s ease';

            setTimeout(() => {
                contactInfo.style.opacity = '1';
                contactInfo.style.transform = 'translateX(0)';
                contactForm.style.opacity = '1';
                contactForm.style.transform = 'translateX(0)';
            }, 200);
        });
    </script>
</body>
</html>