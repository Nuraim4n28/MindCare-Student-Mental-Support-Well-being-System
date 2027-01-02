<?php
// Start the existing session so it can be cleared and destroyed
session_start();

// Clear all session variables
$_SESSION = [];

// Remove the session cookie from the browser if cookie-based sessions are enabled
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the server-side session data
session_destroy();

// Redirect the user back to the login page and stop script execution
header("Location: login.php");
exit();
?>