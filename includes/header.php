<?php
// Ensure session is started (optional if already started in the including file)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determine the current page for active link highlighting
$currentPage = basename($_SERVER['PHP_SELF']);

// Check if the user is logged in
$loggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Title will be set by individual pages -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            padding: 15px 20px;
            backdrop-filter: blur(10px);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a2526;
            transition: transform 0.3s ease;
        }
        .navbar-brand:hover {
            transform: scale(1.05);
        }
        .navbar-brand span {
            color: #ff4d94;
        }
        .nav-link {
            color: #6c757d;
            font-weight: 500;
            margin-left: 25px;
            position: relative;
            transition: all 0.3s ease;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            background: #ff4d94;
            bottom: -5px;
            left: 0;
            transition: width 0.3s ease;
        }
        .nav-link:hover::after,
        .nav-link.active::after {
            width: 100%;
        }
        .nav-link:hover,
        .nav-link.active {
            color: #ff4d94;
            transform: translateY(-2px);
        }
        .btn-login, .btn-register, .btn-logout {
            color: #1a2526;
            border: 2px solid #ff4d94;
            border-radius: 30px;
            padding: 8px 25px;
            margin-left: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .btn-login:hover, .btn-register:hover, .btn-logout:hover {
            background: linear-gradient(90deg, #ff4d94, #ff6f91);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 77, 148, 0.3);
        }
        .btn-book-now {
            background: linear-gradient(90deg, #ff4d94, #ff6f91);
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(255, 77, 148, 0.3);
        }
        .btn-book-now:hover {
            background: linear-gradient(90deg, #ff6f91, #ff4d94);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(255, 77, 148, 0.5);
        }
        .user-icon {
            font-size: 1.5rem;
            color: #1a2526;
            margin-left: 15px;
            transition: all 0.3s ease;
        }
        .user-icon:hover {
            color: #ff4d94;
            transform: rotate(360deg);
        }
        @media (max-width: 768px) {
            .nav-link {
                margin-left: 0;
                padding: 10px 20px;
            }
            .navbar-collapse {
                background: rgba(255, 255, 255, 0.95);
                border-radius: 10px;
                margin-top: 10px;
            }
            .btn-login, .btn-register, .btn-logout, .btn-book-now {
                margin: 10px 0;
                width: 100%;
                text-align: center;
            }
            .user-icon {
                margin: 10px 0;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-wrench"></i> fix<span>O</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'services.php' ? 'active' : ''; ?>" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="testimonials.php">Testimonials</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center">
                    <?php if ($loggedIn): ?>
                        <a href="logout.php" class="btn btn-logout me-2"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        <?php
                        $dashboardUrl = ($_SESSION['role'] === 'customer') ? 'customer_dashboard.php' : 'provider_panel.php';
                        ?>
                        <a href="<?php echo htmlspecialchars($dashboardUrl); ?>" class="user-icon"><i class="fas fa-user"></i></a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-login me-2"><i class="fas fa-sign-in-alt"></i> Login</a>
                        <a href="register.php" class="btn btn-register me-2"><i class="fas fa-user-plus"></i> Register</a>
                        <a href="services.php" class="btn btn-book-now">Book Now</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Inactivity Tracking Script -->
    <?php if ($loggedIn): ?>
        <div class="modal fade" id="inactivityModal" tabindex="-1" aria-labelledby="inactivityModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="inactivityModalLabel">Inactivity Warning</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        You will be logged out in <span id="countdown">10</span> seconds due to inactivity. Do you want to stay logged in?
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="stayLoggedIn">Stay Logged In</button>
                        <button type="button" class="btn btn-primary" onclick="logoutUser()">Log Out Now</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Inactivity timeout in milliseconds (1.5 minutes = 90 seconds = 90,000 milliseconds)
            const INACTIVITY_TIMEOUT = 9 * 1000;
            const WARNING_TIMEOUT = 1 * 1000; // Show warning 10 seconds before logout

            let inactivityTimer;
            let warningTimer;
            let countdownInterval;
            let remainingTime = WARNING_TIMEOUT / 1000;

            // Function to reset the inactivity timer
            function resetInactivityTimer() {
                clearTimeout(inactivityTimer);
                clearTimeout(warningTimer);
                clearInterval(countdownInterval);
                const modal = bootstrap.Modal.getInstance(document.getElementById('inactivityModal'));
                if (modal) {
                    modal.hide();
                }
                remainingTime = WARNING_TIMEOUT / 1000;
                inactivityTimer = setTimeout(showWarning, INACTIVITY_TIMEOUT - WARNING_TIMEOUT);
            }

            // Function to show the warning modal
            function showWarning() {
                const modal = new bootstrap.Modal(document.getElementById('inactivityModal'));
                modal.show();
                const countdownElement = document.getElementById('countdown');
                countdownInterval = setInterval(() => {
                    remainingTime--;
                    countdownElement.textContent = remainingTime;
                    if (remainingTime <= 0) {
                        clearInterval(countdownInterval);
                        modal.hide();
                        logoutUser();
                    }
                }, 1000);
                warningTimer = setTimeout(logoutUser, WARNING_TIMEOUT);
            }

            // Function to log out the user and redirect to login page
            function logoutUser() {
                fetch('logout.php')
                    .then(() => {
                        window.location.href = 'login.php';
                    })
                    .catch(error => {
                        console.error('Error during logout:', error);
                        window.location.href = 'login.php';
                    });
            }

            // Events to monitor for user activity
            const activityEvents = [
                'mousemove',
                'mousedown',
                'keypress',
                'scroll',
                'touchstart'
            ];

            // Add event listeners for user activity
            activityEvents.forEach(event => {
                document.addEventListener(event, resetInactivityTimer, { passive: true });
            });

            // Reset timer when the user clicks "Stay Logged In"
            document.getElementById('stayLoggedIn')?.addEventListener('click', resetInactivityTimer);

            // Start the timer when the page loads
            window.addEventListener('load', resetInactivityTimer);
        </script>
    <?php endif; ?>