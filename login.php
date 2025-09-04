<?php
session_start();
require 'includes/db.php';

// Initialize session variables if not set
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['block_timestamp'])) {
    $_SESSION['block_timestamp'] = 0;
}

// Check if the user is currently blocked
$blockDuration = 3 * 60; // 3 minutes in seconds
$currentTime = time();
$remainingBlockTime = 0;
$isBlocked = false;

// Debug: Log session state
file_put_contents('debug_log.txt', "Session State - Attempts: {$_SESSION['login_attempts']}, Block Timestamp: {$_SESSION['block_timestamp']}, Current Time: $currentTime\n", FILE_APPEND);

if ($_SESSION['login_attempts'] >= 3 && ($currentTime - $_SESSION['block_timestamp']) < $blockDuration) {
    $isBlocked = true;
    $remainingBlockTime = $blockDuration - ($currentTime - $_SESSION['block_timestamp']);
} else if ($_SESSION['login_attempts'] >= 3 && ($currentTime - $_SESSION['block_timestamp']) >= $blockDuration) {
    // Reset the block state if the block period has expired
    $_SESSION['login_attempts'] = 0;
    $_SESSION['block_timestamp'] = 0;
    $isBlocked = false;
    // Debug: Log reset
    file_put_contents('debug_log.txt', "Block Expired - Resetting Attempts and Timestamp\n", FILE_APPEND);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$isBlocked) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Debug: Log the email being checked
    file_put_contents('debug_log.txt', "Login Attempt - Email: $email\n", FILE_APPEND);

    // Fetch the user by email only
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Debug: Log that user was found
            file_put_contents('debug_log.txt', "User Found - Email: $email, Role: {$user['role']}\n", FILE_APPEND);

            // Verify the password
            if (password_verify($password, $user['password'])) {
                // Debug: Log successful password verification
                file_put_contents('debug_log.txt', "Password Verified Successfully for $email\n", FILE_APPEND);

                // Reset login attempts on successful login
                $_SESSION['login_attempts'] = 0;
                $_SESSION['block_timestamp'] = 0;

                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['just_logged_in'] = true;

                // Role-based redirection
                switch (strtolower($user['role'])) {
                    case 'admin':
                        header("Location: admin_panel.php");
                        break;
                    case 'provider':
                        header("Location: provider_panel.php");
                        break;
                    case 'customer':
                        header("Location: index.php");
                        break;
                    default:
                        header("Location: index.php");
                        break;
                }
                exit();
            } else {
                // Debug: Log failed password verification
                file_put_contents('debug_log.txt', "Password Verification Failed for $email\n", FILE_APPEND);
                $_SESSION['login_attempts']++;
                $error = "Invalid email or password! Attempt " . $_SESSION['login_attempts'] . " of 3.";

                // Check if attempts exceed limit
                if ($_SESSION['login_attempts'] >= 3) {
                    $_SESSION['block_timestamp'] = time();
                    $isBlocked = true;
                    $remainingBlockTime = $blockDuration;
                    // Debug: Log block
                    file_put_contents('debug_log.txt', "User Blocked - Attempts: {$_SESSION['login_attempts']}, Block Timestamp: {$_SESSION['block_timestamp']}\n", FILE_APPEND);
                }
            }
        } else {
            // Debug: Log that no user was found
            file_put_contents('debug_log.txt', "No User Found for Email: $email\n", FILE_APPEND);
            $_SESSION['login_attempts']++;
            $error = "Invalid email or password! Attempt " . $_SESSION['login_attempts'] . " of 3.";

            // Check if attempts exceed limit
            if ($_SESSION['login_attempts'] >= 3) {
                $_SESSION['block_timestamp'] = time();
                $isBlocked = true;
                $remainingBlockTime = $blockDuration;
                // Debug: Log block
                file_put_contents('debug_log.txt', "User Blocked - Attempts: {$_SESSION['login_attempts']}, Block Timestamp: {$_SESSION['block_timestamp']}\n", FILE_APPEND);
            }
        }
    } catch (PDOException $e) {
        // Debug: Log database error
        file_put_contents('debug_log.txt', "Login Database Error: " . $e->getMessage() . "\n", FILE_APPEND);
        $error = "An error occurred. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixO - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }
        h3 {
            color: #1a2526;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .text-muted {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .form-label {
            font-weight: 500;
            color: #1a2526;
        }
        .input-group {
            position: relative;
        }
        .input-group-text {
            background: transparent;
            border: none;
            border-right: 1px solid #ced4da;
            color: #6c757d;
        }
        .form-control {
            border-left: none;
            padding-left: 10px;
            border-radius: 0 5px 5px 0;
            transition: border-color 0.3s ease;
        }
        .form-control:focus {
            border-color: #e83e8c;
            box-shadow: none;
        }
        .form-control:disabled {
            background-color: #e9ecef;
            cursor: not-allowed;
        }
        .btn-signin {
            background: linear-gradient(90deg, #e83e8c, #ff6f91);
            color: white;
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 25px;
            transition: background 0.3s ease, transform 0.2s ease;
        }
        .btn-signin:hover {
            background: linear-gradient(90deg, #ff6f91, #e83e8c);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(232, 62, 140, 0.3);
        }
        .btn-signin:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .form-check-label {
            color: #6c757d;
        }
        a {
            color: #e83e8c;
            text-decoration: none;
            font-weight: 600;
        }
        a:hover {
            color: #d81b60;
            text-decoration: underline;
        }
        .text-danger {
            font-size: 0.9rem;
            font-weight: 500;
        }
        .text-info {
            font-size: 0.9rem;
            font-weight: 500;
        }
        .timer-container {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: linear-gradient(135deg, #ff4d94, #ff6f91);
            border-radius: 10px;
            color: white;
            box-shadow: 0 5px 15px rgba(232, 62, 140, 0.3);
            animation: fadeIn 0.5s ease-in-out;
        }
        .timer-container p {
            margin: 0 0 10px 0;
            font-size: 1rem;
            font-weight: 500;
        }
        .timer-wrapper {
            display: inline-block;
            position: relative;
            width: 80px;
            height: 80px;
        }
        .timer-circle svg {
            width: 80px;
            height: 80px;
            transform: rotate(-90deg);
        }
        .timer-circle circle {
            fill: none;
            stroke: #ffffff;
            stroke-width: 6;
            stroke-opacity: 0.3;
        }
        .timer-circle .progress {
            fill: none;
            stroke: #ffffff;
            stroke-width: 6;
            stroke-linecap: round;
            stroke-dasharray: 219.911;
            stroke-dashoffset: 0;
            transition: stroke-dashoffset 1s linear;
        }
        #timer {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.2rem;
            font-weight: 700;
            color: #ffffff;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            z-index: 10;
        }
        .toggle-password:hover {
            color: #e83e8c;
        }
        .password-input {
            padding-right: 40px;
        }
    </style>
</head>
<body>
    
    <div class="login-container">
        <h3 class="text-center">Welcome back</h3>
        <p class="text-center text-muted mb-4">Sign in to your account to continue</p>
        <?php if (isset($_SESSION['logout_message'])): ?>
            <p class="text-info text-center"><?php echo htmlspecialchars($_SESSION['logout_message']); ?></p>
            <?php unset($_SESSION['logout_message']); ?>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <p class="text-danger text-center"><?php echo $error; ?></p>
        <?php endif; ?>
        <?php if ($isBlocked): ?>
            <div class="timer-container">
                <p>Too many failed attempts! Please wait:</p>
                <div class="timer-wrapper">
                    <div class="timer-circle">
                        <svg>
                            <circle cx="40" cy="40" r="35"></circle>
                            <circle class="progress" cx="40" cy="40" r="35"></circle>
                        </svg>
                        <span id="timer"></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3 position-relative">
                <label class="form-label">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="you@example.com" required <?php echo $isBlocked ? 'disabled' : ''; ?>>
                </div>
            </div>
            <div class="mb-3 position-relative">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control password-input" placeholder="••••••••" required <?php echo $isBlocked ? 'disabled' : ''; ?>>
                    <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                </div>
            </div>
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="rememberMe" <?php echo $isBlocked ? 'disabled' : ''; ?>>
                <label class="form-check-label" for="rememberMe">Remember me</label>
            </div>
            <button type="submit" class="btn btn-signin w-100" <?php echo $isBlocked ? 'disabled' : ''; ?>>Sign in</button>
            <p class="text-center mt-3">Don't have an account? <a href="register.php">Sign up now</a></p>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#password');

        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        // Countdown timer for block duration
        <?php if ($isBlocked): ?>
            let remainingTime = <?php echo $remainingBlockTime; ?>; // Time in seconds
            const timerElement = document.getElementById('timer');
            const progressCircle = document.querySelector('.timer-circle .progress');
            const circumference = 219.911; // Circumference of the circle (2 * π * radius)

            function updateTimer() {
                const minutes = Math.floor(remainingTime / 60);
                const seconds = remainingTime % 60;
                timerElement.textContent = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;

                // Update the progress circle
                const progress = (remainingTime / <?php echo $blockDuration; ?>) * circumference;
                progressCircle.style.strokeDashoffset = progress;

                if (remainingTime <= 0) {
                    // Ensure the form is re-enabled by reloading the page
                    window.location.href = 'login.php?reset_block=true';
                } else {
                    remainingTime--;
                    setTimeout(updateTimer, 1000);
                }
            }

            // Start the timer
            updateTimer();
        <?php endif; ?>
    </script>
</body>
</html>