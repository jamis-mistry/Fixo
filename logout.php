<?php
session_start();

// Debugging: Log session before destroying
file_put_contents('debug_log.txt', "Before Destroy: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Set a message to display on the login page
$_SESSION['logout_message'] = "You were logged out due to inactivity.";

// Destroy the session
$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Debugging: Log after destroying
file_put_contents('debug_log.txt', "After Destroy: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Redirect to login.php
header("Location: login.php");
exit();
?>