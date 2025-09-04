<?php
session_start();

// Check if user is logged in
$loggedIn = isset($_SESSION['user_id']);

// Include database connection
require 'includes/db.php';

// Fetch services dynamically from the database, including the icon
$services = [];
try {
    $stmt = $conn->prepare("SELECT id, name, description, icon FROM services ORDER BY name ASC");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log the error and set a message for display
    error_log("Error fetching services: " . $e->getMessage());
    $servicesError = "Unable to load services at this time. Please try again later.";
}

// Define the color palette
$colorPalette = ['#261FB3', '#E52020', '#118B50', '#E53888', '#EB5B00','#410445','#C62300'];

// Function to randomly select a color from the palette
function getRandomColorFromPalette($palette) {
    return $palette[array_rand($palette)];
}

// Function to generate a white-to-color gradient
function generateWhiteToColorGradient($endColor) {
    $startColor = '#FFFFFF'; // Start with white
    return "linear-gradient(90deg, $startColor, $endColor)";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixO - Home Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
        }

        /* Navbar Styles */
        .navbar {
            background: linear-gradient(90deg, #ffffff, #f8f9fa);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 15px 20px;
            border-bottom: 1px solid #e9ecef;
        }
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a2526;
        }
        .navbar-brand span {
            color: #e83e8c;
        }
        .nav-link {
            color: #6c757d;
            font-weight: 600;
            margin-left: 20px;
            transition: color 0.3s ease, transform 0.3s ease;
        }
        .nav-link:hover {
            color: #e83e8c;
            transform: translateY(-2px);
        }
        .btn-login, .btn-register, .btn-logout {
            color: #1a2526;
            border: 2px solid #e83e8c;
            border-radius: 25px;
            padding: 8px 20px;
            margin-left: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-login:hover, .btn-register:hover, .btn-logout:hover {
            background-color: #e83e8c;
            color: white;
            transform: translateY(-2px);
        }
        .btn-book-now {
            background: linear-gradient(90deg, #e83e8c, #ff6f91);
            color: white;
            border: none;
            padding: 8px 25px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-book-now:hover {
            background: linear-gradient(90deg, #ff6f91, #e83e8c);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(232, 62, 140, 0.3);
        }
        .user-icon {
            font-size: 1.5rem;
            color: #1a2526;
            margin-left: 15px;
            cursor: pointer;
            transition: color 0.3s ease, transform 0.3s ease;
        }
        .user-icon:hover {
            color: #e83e8c;
            transform: translateY(-2px);
        }

        /* Hero Section Styles */
        .hero-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #ffffff 0%, #f5f7fa 100%);
            position: relative;
            overflow: hidden;
        }
        .hero-content h1 {
            font-size: 3rem;
            font-weight: 800;
            color: #1a2526;
            line-height: 1.2;
        }
        .hero-content h1 span {
            color: #e83e8c;
            background: linear-gradient(90deg, #e83e8c, #ff6f91);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-content p {
            color: #6c757d;
            font-size: 1.2rem;
            margin: 25px 0;
            line-height: 1.6;
        }
        .badge-pink {
            background: linear-gradient(90deg, #e83e8c, #ff6f91);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            margin-bottom: 25px;
            display: inline-block;
            font-weight: 600;
            font-size: 0.9rem;
            box-shadow: 0 2px 10px rgba(232, 62, 140, 0.2);
        }
        .btn-book-service {
            background: linear-gradient(90deg, #1a2526, #2c3738);
            color: white !important;
            border: none;
            padding: 12px 35px;
            border-radius: 25px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(26, 37, 38, 0.2);
        }
        .btn-book-service:hover {
            background: linear-gradient(90deg, #2c3738, #1a2526);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(26, 37, 38, 0.3);
            color: white !important;
        }
        .btn-view-services {
            background-color: transparent;
            color: #1a2526;
            border: 2px solid #e83e8c;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-left: 15px;
        }
        .btn-view-services:hover {
            background-color: #e83e8c;
            color: white;
            border-color: #e83e8c;
            transform: translateY(-3px);
        }
        .stats {
            margin-top: 40px;
            display: flex;
            gap: 30px;
        }
        .stats div {
            text-align: center;
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }
        .stats div:hover {
            transform: translateY(-5px);
        }
        .stats .number {
            font-size: 1.8rem;
            font-weight: 800;
            color: #e83e8c;
        }
        .stats .label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .hero-image {
            max-width: 50%;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-left: 80px;
            transition: transform 0.5s ease;
        }
        .hero-image:hover {
            transform: scale(1.05);
        }
        @media (max-width: 768px) {
            .hero-section {
                flex-direction: column;
                text-align: center;
            }
            .hero-content h1 {
                font-size: 2.2rem;
            }
            .hero-image {
                max-width: 80%;
                margin-top: 30px;
                margin-left: 0;
            }
            .stats {
                flex-direction: column;
                gap: 15px;
            }
            .btn-view-services {
                margin-left: 0;
                margin-top: 10px;
            }
        }

        /* How It Works Section Styles */
        .how-it-works-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #ffffff 0%, #f5f7fa 100%);
            text-align: center;
        }
        .how-it-works-section h2 {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1a2526;
            margin-bottom: 15px;
            text-transform: uppercase;
        }
        .how-it-works-section .subheading {
            font-size: 1.5rem;
            font-weight: 600;
            color: #e83e8c;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .how-it-works-section p {
            color: #6c757d;
            font-size: 1.1rem;
            margin-bottom: 50px;
            font-weight: 500;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .how-it-works-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 30px;
            border: 1px solid #e9ecef;
            text-align: left;
            position: relative;
        }
        .how-it-works-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        .how-it-works-card .step-number {
            font-size: 2rem;
            font-weight: 800;
            color: #e83e8c;
            margin-bottom: 15px;
        }
        .how-it-works-card h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1a2526;
            margin-bottom: 15px;
        }
        .how-it-works-card p {
            color: #6c757d;
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 0;
        }
        .dots-horizontal, .dots-vertical {
            position: absolute;
            display: flex;
            gap: 10px;
        }
        .dots-horizontal {
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
        }
        .dots-vertical {
            right: -20px;
            top: 50%;
            transform: translateY(-50%);
            flex-direction: column;
        }
        .dot {
            width: 8px;
            height: 8px;
            background: linear-gradient(90deg, #e83e8c, #ff6f91);
            border-radius: 50%;
        }
        @media (max-width: 768px) {
            .how-it-works-section {
                padding: 60px 0;
            }
            .how-it-works-section h2 {
                font-size: 2rem;
            }
            .how-it-works-section .subheading {
                font-size: 1.2rem;
            }
            .how-it-works-card {
                padding: 20px;
            }
            .dots-horizontal, .dots-vertical {
                display: none;
            }
        }

        /* Services Section Styles */
        .services-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            text-align: center;
        }
        .services-section h2 {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1a2526;
            margin-bottom: 15px;
        }
        .services-section p {
            color: #6c757d;
            font-size: 1.1rem;
            margin-bottom: 50px;
            font-weight: 500;
        }
        .service-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 30px;
            border: 1px solid #e9ecef;
        }
        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        .service-card .icon-bar {
            height: 6px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .service-card i {
            font-size: 2rem;
            margin-bottom: 15px;
            transition: transform 0.3s ease;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }
        .service-card:hover i {
            transform: rotate(15deg);
        }
        .service-card h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1a2526;
            margin-bottom: 15px;
        }
        .service-card p {
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        .service-card a {
            color: #e83e8c;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .service-card a:hover {
            color: #d81b60;
            text-decoration: underline;
        }

        /* Splash Screen Styles */
        .splash-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: white;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            z-index: 2000;
            transition: opacity 0.5s ease;
        }
        .splash-screen.hidden {
            opacity: 0;
            visibility: hidden;
        }
        .splash-logo {
            font-size: 4rem;
            color: #1a2526;
            margin-bottom: 20px;
            animation: pulse 1.5s infinite;
        }
        .splash-logo span {
            color: #e83e8c;
            display: inline-block;
            animation: rotate 2s linear infinite;
        }
        .splash-logo i {
            margin-right: 10px;
        }
        .loader {
            width: 200px;
            height: 4px;
            background: #f5f7fa;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
        }
        .loader-bar {
            width: 0;
            height: 100%;
            background: #e83e8c;
            border-radius: 4px;
            animation: load 1.5s linear infinite;
        }
        @keyframes load {
            0% { width: 0; }
            100% { width: 100%; }
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Splash Screen -->
    <div class="splash-screen" id="splash-screen">
        <div class="splash-logo">
            <i class="fas fa-wrench"></i> fix<span>O</span>
        </div>
        <div class="loader"></div>
    </div>

    <?php require 'includes/header.php'; ?>

    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 hero-content">
                    <span class="badge badge-pink">Professional Home Services</span>
                    <h1>Fix your home with <span>experts who care</span></h1>
                    <p>Experienced professionals ready to tackle any home repair or improvement project with precision and care.</p>
                    <div>
                        <a href="<?php echo $loggedIn ? 'services.php' : 'login.php'; ?>" class="btn btn-book-service">Book a Service <i class="fas fa-arrow-right"></i></a>
                        <a href="services.php" class="btn btn-view-services">View All Services</a>
                    </div>
                    <div class="stats">
                        <div><span class="number">50+</span><br><span class="label">Home Services</span></div>
                        <div><span class="number">2,500+</span><br><span class="label">Happy Clients</span></div>
                        <div><span class="number">100%</span><br><span class="label">Satisfaction</span></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <img src="https://i.ibb.co/4wPfyXLN/A-delicate-watercolor-painting-depicting-a-modern-home-service-Three-professionals-a-handyman-cleani.jpg" alt="Home Service Professionals" class="img-fluid hero-image">
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works-section">
        <div class="container">
            <h2 class="subheading">How It Works</h2>
            <h2>Simple process, exceptional results</h2>
            <p>Our streamlined approach ensures a seamless experience from booking to completion, saving you time and hassle.</p>
            <div class="row">
                <div class="col-md-6 position-relative">
                    <div class="how-it-works-card">
                        <div class="step-number">01</div>
                        <h3>Book a Service</h3>
                        <p>Choose the service you need and select a convenient date and time for your appointment.</p>
                        <div class="dots-horizontal">
                            <div class="dot"></div>
                            <div class="dot"></div>
                        </div>
                        <div class="dots-vertical">
                            <div class="dot"></div>
                            <div class="dot"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 position-relative">
                    <div class="how-it-works-card">
                        <div class="step-number">02</div>
                        <h3>Meet Your Expert</h3>
                        <p>A qualified professional will arrive at your home to assess and discuss your specific needs.</p>
                        <div class="dots-horizontal">
                            <div class="dot"></div>
                            <div class="dot"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 position-relative">
                    <div class="how-it-works-card">
                        <div class="step-number">03</div>
                        <h3>Get It Fixed</h3>
                        <p>Your FixO expert will complete the service with attention to detail and quality craftsmanship.</p>
                        <div class="dots-vertical">
                            <div class="dot"></div>
                            <div class="dot"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 position-relative">
                    <div class="how-it-works-card">
                        <div class="step-number">04</div>
                        <h3>Satisfaction Guaranteed</h3>
                        <p>We ensure your complete satisfaction with our work and offer follow-up support if needed.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services-section">
        <div class="container">
            <h2>Professional solutions for your home</h2>
            <p>We offer a wide range of home services delivered by experienced professionals committed to excellence and customer satisfaction.</p>
            <?php if (isset($servicesError)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($servicesError); ?></div>
            <?php elseif (empty($services)): ?>
                <p>No services available at the moment.</p>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($services as $service): ?>
                        <?php
                        $sharedColor = getRandomColorFromPalette($colorPalette);
                        $iconBarGradient = generateWhiteToColorGradient($sharedColor);
                        $icon = $service['icon'] ?? 'fas fa-tools';
                        ?>
                        <div class="col-md-4">
                            <div class="service-card">
                                <div class="icon-bar" style="background: <?php echo htmlspecialchars($iconBarGradient); ?>;"></div>
                                <i class="<?php echo htmlspecialchars($icon); ?>" style="color: <?php echo htmlspecialchars($sharedColor); ?>;"></i>
                                <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                                <p><?php echo htmlspecialchars($service['description'] ?? 'No description available.'); ?></p>
                                <a href="services.php?service_id=<?php echo htmlspecialchars($service['id']); ?>">Learn more <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php require 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.addEventListener('load', () => {
            const splashScreen = document.getElementById('splash-screen');
            const heroSection = document.getElementById('hero-section');

            setTimeout(() => {
                splashScreen.classList.add('hidden');
                heroSection?.classList.add('active');

                // Only redirect if the user just logged in
                <?php if (isset($_SESSION['just_logged_in']) && $_SESSION['just_logged_in'] === true): ?>
                    setTimeout(() => {
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin'): ?>
                            window.location.href = 'admin.php';
                            <?php unset($_SESSION['just_logged_in']); // Unset the flag after redirect ?>
                        <?php elseif (isset($_SESSION['user_id']) && $_SESSION['role'] === 'provider'): ?>
                            window.location.href = 'provider_panel.php';
                            <?php unset($_SESSION['just_logged_in']); // Unset the flag after redirect ?>
                        <?php endif; ?>
                    }, 750);
                <?php endif; ?>
            }, 1250);
        });
    </script>
</body>
</html>