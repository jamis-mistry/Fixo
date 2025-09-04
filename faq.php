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
    <title>FixO - Frequently Asked Questions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #1a2526;
            overflow-x: hidden;
        }

        /* Hero Section Styles (Merged with Category Bar) */
        .hero-section {
            padding: 80px 0 20px 0; /* Reduced bottom padding to blend with category bar */
            background: white;
            position: relative;
            overflow: hidden;
        }
        .hero-section h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
            text-align: center;
            color: #1a2526;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }
        .hero-section h1 span {
            color: #e83e8c;
        }
        .hero-section p.subtitle {
            color: #6c757d;
            font-size: 1.2rem;
            text-align: center;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
            z-index: 1;
            font-style: italic;
        }

        /* Category Bar Styles (Merged with Hero Section) */
        .category-bar {
            background: none; /* Removed distinct background */
            padding: 15px 0;
            border-bottom: none; /* Removed border */
            box-shadow: none; /* Removed shadow */
            position: sticky;
            top: 0;
            z-index: 100;
            margin-bottom: 30px;
        }
        .category-bar .nav-link {
            color: #6c757d;
            font-weight: 600;
            margin: 0 15px;
            padding: 10px 20px;
            border-radius: 20px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .category-bar .nav-link.active {
            background: linear-gradient(90deg, #e83e8c, #ff6f91);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 2px 10px rgba(232, 62, 140, 0.3);
        }
        .category-bar .nav-link:hover {
            color: #e83e8c;
            transform: translateY(-2px);
        }

        /* FAQ Accordion Styles */
        .faq-section {
            padding: 0 0 80px 0;
            background: white;
            position: relative;
            overflow: hidden;
        }
        .accordion-item {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(5px);
            border: 1px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .accordion-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        .accordion-button {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1a2526;
            background-color: transparent;
            padding: 15px 20px;
            border: none;
            text-align: left;
            position: relative;
        }
        .accordion-button:focus {
            box-shadow: none;
            border: none;
        }
        .accordion-button::after {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23e83e8c'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e");
            transition: transform 0.3s ease;
        }
        .accordion-button:not(.collapsed)::after {
            transform: rotate(180deg);
        }
        .accordion-button:hover {
            color: #e83e8c;
        }
        .accordion-body {
            padding: 20px;
            color: #4a5d62;
            font-size: 1rem;
            line-height: 1.6;
            border-top: 1px solid #e9ecef;
        }

        /* Contact Us Section */
        .contact-us {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }
        .contact-us p {
            font-size: 1.1rem;
            color: #6c757d;
            margin-bottom: 15px;
        }
        .contact-us a {
            color: #e83e8c;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .contact-us a:hover {
            color: #d81b60;
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2.2rem;
            }
            .hero-section p.subtitle {
                font-size: 1rem;
            }
            .category-bar {
                padding: 10px 0;
            }
            .category-bar .nav-link {
                margin: 0 10px;
                padding: 8px 15px;
                font-size: 0.9rem;
            }
            .accordion-button {
                font-size: 1rem;
                padding: 12px 15px;
            }
            .accordion-body {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<?php require 'includes/header.php'; ?>

    <!-- Hero Section (Merged with Category Bar) -->
    <section class="hero-section">
        <div class="container">
            <h1>Frequently Asked <span>Questions</span></h1>
            <p class="subtitle">Find answers to the most common questions about our services</p>
            <!-- Category Bar -->
            <nav class="category-bar">
                <ul class="nav justify-content-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-bs-toggle="pill" data-bs-target="#general">General</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-bs-toggle="pill" data-bs-target="#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-bs-toggle="pill" data-bs-target="#booking">Booking</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-bs-toggle="pill" data-bs-target="#pricing">Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-bs-toggle="pill" data-bs-target="#account">Account</a>
                    </li>
                </ul>
            </nav>
        </div>
    </section>

    <!-- FAQ Section with Accordion -->
    <section class="faq-section">
        <div class="container">
            <div class="tab-content">
                <!-- General Category -->
                <div class="tab-pane fade show active" id="general">
                    <div class="accordion" id="generalAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingWhatIsFixO">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseWhatIsFixO" aria-expanded="false" aria-controls="collapseWhatIsFixO">
                                    What is fixO?
                                </button>
                            </h2>
                            <div id="collapseWhatIsFixO" class="accordion-collapse collapse" aria-labelledby="headingWhatIsFixO" data-bs-parent="#generalAccordion">
                                <div class="accordion-body">
                                    fixO is a platform that connects homeowners with qualified professionals for a variety of home services, including plumbing, electrical, HVAC, and more.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingHowDoesFixOWork">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHowDoesFixOWork" aria-expanded="false" aria-controls="collapseHowDoesFixOWork">
                                    How does fixO work?
                                </button>
                            </h2>
                            <div id="collapseHowDoesFixOWork" class="accordion-collapse collapse" aria-labelledby="headingHowDoesFixOWork" data-bs-parent="#generalAccordion">
                                <div class="accordion-body">
                                    Simply visit our website, select the service you need, book an appointment, and a certified expert will assist you at your convenience.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Services Category -->
                <div class="tab-pane fade" id="services">
                    <div class="accordion" id="servicesAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingWhatServices">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseWhatServices" aria-expanded="false" aria-controls="collapseWhatServices">
                                    What services do you offer?
                                </button>
                            </h2>
                            <div id="collapseWhatServices" class="accordion-collapse collapse" aria-labelledby="headingWhatServices" data-bs-parent="#servicesAccordion">
                                <div class="accordion-body">
                                    We offer services such as appliance repair, carpentry, HVAC, plumbing, electrical repairs, and home maintenance.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingAreProvidersQualified">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAreProvidersQualified" aria-expanded="false" aria-controls="collapseAreProvidersQualified">
                                    Are your service providers qualified?
                                </button>
                            </h2>
                            <div id="collapseAreProvidersQualified" class="accordion-collapse collapse" aria-labelledby="headingAreProvidersQualified" data-bs-parent="#servicesAccordion">
                                <div class="accordion-body">
                                    Yes, all our service providers are thoroughly vetted, licensed, and experienced professionals.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Booking Category -->
                <div class="tab-pane fade" id="booking">
                    <div class="accordion" id="bookingAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingHowToBook">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHowToBook" aria-expanded="false" aria-controls="collapseHowToBook">
                                    How do I book a service?
                                </button>
                            </h2>
                            <div id="collapseHowToBook" class="accordion-collapse collapse" aria-labelledby="headingHowToBook" data-bs-parent="#bookingAccordion">
                                <div class="accordion-body">
                                    Visit our services page, select your desired service, choose a date and time, and confirm your booking online.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingRescheduleCancel">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRescheduleCancel" aria-expanded="false" aria-controls="collapseRescheduleCancel">
                                    Can I reschedule or cancel my booking?
                                </button>
                            </h2>
                            <div id="collapseRescheduleCancel" class="accordion-collapse collapse" aria-labelledby="headingRescheduleCancel" data-bs-parent="#bookingAccordion">
                                <div class="accordion-body">
                                    Yes, you can reschedule or cancel your booking through your account dashboard up to 24 hours before the appointment.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pricing Category -->
                <div class="tab-pane fade" id="pricing">
                    <div class="accordion" id="pricingAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingCost">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCost" aria-expanded="false" aria-controls="collapseCost">
                                    How much do your services cost?
                                </button>
                            </h2>
                            <div id="collapseCost" class="accordion-collapse collapse" aria-labelledby="headingCost" data-bs-parent="#pricingAccordion">
                                <div class="accordion-body">
                                    Pricing varies by service and location. Check our pricing page or contact us for a detailed quote.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingGuarantees">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGuarantees" aria-expanded="false" aria-controls="collapseGuarantees">
                                    Do you offer any guarantees?
                                </button>
                            </h2>
                            <div id="collapseGuarantees" class="accordion-collapse collapse" aria-labelledby="headingGuarantees" data-bs-parent="#pricingAccordion">
                                <div class="accordion-body">
                                    Yes, we offer a satisfaction guarantee and will address any issues within 30 days of service.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Category -->
                <div class="tab-pane fade" id="account">
                    <div class="accordion" id="accountAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingCreateAccount">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCreateAccount" aria-expanded="false" aria-controls="collapseCreateAccount">
                                    How do I create an account?
                                </button>
                            </h2>
                            <div id="collapseCreateAccount" class="accordion-collapse collapse" aria-labelledby="headingCreateAccount" data-bs-parent="#accountAccordion">
                                <div class="accordion-body">
                                    Visit the sign-up page, fill in your details, and verify your email to create an account.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingForgotPassword">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseForgotPassword" aria-expanded="false" aria-controls="collapseForgotPassword">
                                    I forgot my password. How do I reset it?
                                </button>
                            </h2>
                            <div id="collapseForgotPassword" class="accordion-collapse collapse" aria-labelledby="headingForgotPassword" data-bs-parent="#accountAccordion">
                                <div class="accordion-body">
                                    Click 'Forgot Password' on the login page, enter your email, and follow the reset instructions sent to you.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Us Section -->
            <div class="contact-us">
                <p>Still have questions?</p>
                <p>Our customer support team is here to help. <a href="contact.php">Contact Us</a></p>
            </div>
        </div>
    </section>

    <?php require 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add fade-in animation for FAQ section
        document.addEventListener('DOMContentLoaded', () => {
            const accordionItems = document.querySelectorAll('.accordion-item');
            accordionItems.forEach(item => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                item.style.transition = 'all 0.5s ease';
            });

            setTimeout(() => {
                accordionItems.forEach((item, index) => {
                    setTimeout(() => {
                        item.style.opacity = '1';
                        item.style.transform = 'translateY(0)';
                    }, index * 100); // Staggered animation
                });
            }, 200);

            // Activate tab content on category click
            const categoryLinks = document.querySelectorAll('.category-bar .nav-link');
            categoryLinks.forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    categoryLinks.forEach(l => l.classList.remove('active'));
                    link.classList.add('active');
                    const target = link.getAttribute('data-bs-target');
                    document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('show', 'active'));
                    document.querySelector(target).classList.add('show', 'active');
                });
            });
        });
    </script>
</body>
</html>