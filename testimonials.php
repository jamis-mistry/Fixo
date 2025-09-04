<?php
session_start();

// Check if user is logged in (optional, for navigation consistency)
$loggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixO - Testimonials</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: rgb(245, 247, 250); /* Consistent background color */
            color: #1a2526;
            overflow-x: hidden;
        }

        /* Testimonials Section Styles */
        .testimonials-section {
            padding: 80px 0;
            background: rgb(245, 247, 250); /* Solid background matching body */
            position: relative;
            overflow: hidden;
        }
        .testimonials-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: none; /* Removed gradient overlay */
            z-index: 0;
        }
        .testimonials-section h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
            text-align: center;
            color: #1a2526;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }
        .testimonials-section h1 span {
            background: linear-gradient(90deg, #e83e8c, #ff6f91); /* Keep gradient text */
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .testimonials-section p.subtitle {
            color: #6c757d;
            font-size: 1.2rem;
            text-align: center;
            margin-bottom: 50px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
            z-index: 1;
            font-style: italic;
        }
        .testimonial-card {
            background: rgba(255, 255, 255, 0.3); /* Glassmorphism effect */
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            gap: 25px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            z-index: 1;
        }
        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        .testimonial-card img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e83e8c;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .testimonial-card img:hover {
            transform: scale(1.1);
            box-shadow: 0 0 15px rgba(232, 62, 140, 0.5);
        }
        .testimonial-content {
            flex: 1;
            opacity: 0;
            transform: translateX(20px);
            animation: slideIn 0.5s forwards;
        }
        @keyframes slideIn {
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        .rating {
            color: #f5c518; /* Yellow stars */
            font-size: 1.2rem;
            margin-bottom: 15px;
            display: flex;
            gap: 5px;
        }
        .rating .star {
            animation: shimmer 1s infinite;
            animation-delay: calc(var(--i) * 0.1s);
        }
        .rating .star::after {
            content: '★';
        }
        @keyframes shimmer {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .testimonial-content .quote {
            font-size: 1.15rem;
            color: #1a2526;
            line-height: 1.6;
            margin-bottom: 15px;
            font-style: italic;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .testimonial-content h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1a2526;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .testimonial-content .role {
            color: #6c757d;
            font-size: 0.95rem;
            font-style: italic;
        }
        .carousel-indicators {
            bottom: -60px;
        }
        .carousel-indicators [data-bs-target] {
            background: linear-gradient(90deg, #e83e8c, #ff6f91); /* Keep gradient dots */
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin: 0 8px;
            opacity: 0.3;
            transition: transform 0.3s ease, opacity 0.3s ease;
            animation: fadeInDot 0.5s forwards;
            animation-delay: calc(var(--i) * 0.1s);
        }
        .carousel-indicators [data-bs-target]:hover {
            transform: scale(1.3);
            opacity: 0.7;
        }
        .carousel-indicators .active {
            opacity: 1;
            transform: scale(1.3);
        }
        @keyframes fadeInDot {
            from { opacity: 0; }
            to { opacity: 0.3; }
        }
        .carousel-control-prev, .carousel-control-next {
            display: none; /* Hide arrows */
        }
        @media (max-width: 768px) {
            .testimonials-section h1 {
                font-size: 2.2rem;
            }
            .testimonials-section p.subtitle {
                font-size: 1rem;
            }
            .testimonial-card {
                padding: 20px;
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            .testimonial-card img {
                width: 60px;
                height: 60px;
            }
            .testimonial-content {
                transform: translateY(20px);
                animation: slideInMobile 0.5s forwards;
            }
            @keyframes slideInMobile {
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            .testimonial-content .quote {
                font-size: 1rem;
            }
            .carousel-indicators {
                bottom: -50px;
            }
            .carousel-indicators [data-bs-target] {
                width: 10px;
                height: 10px;
                margin: 0 6px;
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
    <!-- Testimonials Section -->
    <section class="testimonials-section">
        <div class="container">
            <h1>What Our <span>Customers</span> Say</h1>
            <p class="subtitle">Hear from real people who have experienced our top-notch home services.</p>
            <div id="testimonialCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php
                    $testimonials = [
                        [
                            'name' => 'Sarah Johnson',
                            'role' => 'Homeowner',
                            'image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80',
                            'quote' => "fixO made finding a plumber so easy! The service was exceptional and completed within hours of my request. I’m impressed with the quality and professionalism.",
                            'rating' => 5
                        ],
                        [
                            'name' => 'Mark Thompson',
                            'role' => 'Business Owner',
                            'image' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80',
                            'quote' => "We use fixO for all our office maintenance needs. Their electricians are professional, efficient, and always deliver high-quality work. Highly recommended!",
                            'rating' => 5
                        ],
                        [
                            'name' => 'Emily Rodriguez',
                            'role' => 'Apartment Resident',
                            'image' => 'https://images.unsplash.com/photo-1567532939604-b6b5b0db2604?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80',
                            'quote' => "As someone who knows nothing about HVAC systems, I was relieved to find fixO. They matched me with a great technician who fixed my AC and explained everything clearly.",
                            'rating' => 4
                        ],
                        [
                            'name' => 'David Chen',
                            'role' => 'Real Estate Agent',
                            'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1pYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80',
                            'quote' => "I regularly recommend fixO to my clients who need home services. The platform is reliable, the professionals are vetted, and the results are consistently excellent.",
                            'rating' => 5
                        ],
                        [
                            'name' => 'Lisa Williams',
                            'role' => 'Interior Designer',
                            'image' => 'https://images.unsplash.com/photo-1534751516642-a1af1ef26a56?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=689&q=80',
                            'quote' => "The furniture assembly service from fixO was perfect for my client project. The technician was punctual, neat, and assembled everything perfectly. Will definitely use again.",
                            'rating' => 5
                        ]
                    ];

                    $active = 'active';
                    foreach ($testimonials as $index => $testimonial) {
                        echo '<div class="carousel-item ' . $active . '">';
                        echo '<div class="testimonial-card">';
                        echo '<img src="' . htmlspecialchars($testimonial['image']) . '" alt="' . htmlspecialchars($testimonial['name']) . '" class="img-fluid">';
                        echo '<div class="testimonial-content">';
                        echo '<div class="rating">';
                        for ($i = 0; $i < 5; $i++) {
                            echo '<span class="star" style="color: ' . ($i < $testimonial['rating'] ? '#f5c518' : '#e9ecef') . '; --i: ' . $i . ';"></span>';
                        }
                        echo '</div>';
                        echo '<p class="quote">"'. htmlspecialchars($testimonial['quote']) . '"</p>';
                        echo '<h3>' . htmlspecialchars($testimonial['name']) . '</h3>';
                        echo '<div class="role">' . htmlspecialchars($testimonial['role']) . '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        $active = ''; // Only the first item is active
                    }
                    ?>
                </div>
                <!-- Carousel Indicators (Dots) -->
                <div class="carousel-indicators">
                    <?php
                    foreach ($testimonials as $index => $testimonial) {
                        echo '<button type="button" data-bs-target="#testimonialCarousel" data-bs-slide-to="' . $index . '" class="' . ($index === 0 ? 'active' : '') . '" aria-current="' . ($index === 0 ? 'true' : 'false') . '" aria-label="Slide ' . ($index + 1) . '" style="--i: ' . $index . ';"></button>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php require 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add fade-in animation for testimonials on slide
        document.addEventListener('DOMContentLoaded', () => {
            const testimonialCards = document.querySelectorAll('.testimonial-card');
            testimonialCards.forEach(card => {
                card.style.opacity = '0';
                card.style.transition = 'opacity 0.5s ease';
            });

            const carousel = new bootstrap.Carousel(document.getElementById('testimonialCarousel'), {
                interval: 5000,
                ride: 'carousel'
            });

            carousel._element.addEventListener('slid.bs.carousel', (event) => {
                const activeCard = event.relatedTarget.querySelector('.testimonial-card');
                activeCard.style.opacity = '1';
            });

            // Trigger initial fade-in
            testimonialCards[0].style.opacity = '1';
        });
    </script>
</body>
</html>