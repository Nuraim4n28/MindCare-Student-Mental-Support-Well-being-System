<?php
// Ensure a PHP session is active before checking auth state
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect the authenticated user to the dashboard matching their role
function redirectByRole(string $role): void {
    if ($role === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($role === 'counsellor') {
        header("Location: counsellor/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

// Enforce login and role-based access control for protected pages
function requireRole(array $allowedRoles, string $loginPath = "login.php"): void {
    // Reject unauthenticated requests and send them to the login page
    if (
        !isset($_SESSION['mindcareLoggedIn']) ||
        $_SESSION['mindcareLoggedIn'] !== true ||
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role'])
    ) {
        header("Location: " . $loginPath);
        exit();
    }

    // Redirect users whose role is outside the allowed list to their own dashboard
    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        $basePrefix = (strpos($loginPath, "../") === 0) ? "../" : "";
        if ($_SESSION['role'] === 'admin') {
            header("Location: " . $basePrefix . "admin/dashboard.php");
        } elseif ($_SESSION['role'] === 'counsellor') {
            header("Location: " . $basePrefix . "counsellor/dashboard.php");
        } else {
            header("Location: " . $basePrefix . "dashboard.php");
        }
        exit();
    }
}

// Validate password complexity rules; returns empty string when valid
function validateStrongPassword(string $password): string {
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters long.";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return "Password must include at least one uppercase letter (A-Z).";
    }
    if (!preg_match('/[a-z]/', $password)) {
        return "Password must include at least one lowercase letter (a-z).";
    }
    if (!preg_match('/[0-9]/', $password)) {
        return "Password must include at least one number (0-9).";
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return "Password must include at least one special character (e.g. @, #, $, !).";
    }
    return "";
}

// Validate email format and enforce role-specific UTeM domain rules
function validateOfficialEmail(string $email, string $role = 'student'): string {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email address.";
    }
    $emailLower = strtolower($email);
    if ($role === 'student') {
        if (!preg_match('/^[a-z0-9._%+-]+@student\.utem\.edu\.my$/', $emailLower)) {
            return "Student email must use the official UTeM student domain: @student.utem.edu.my";
        }
    } else {
        if (!preg_match('/^[a-z0-9._%+-]+@utem\.edu\.my$/', $emailLower)) {
            return "Staff email (Admin / Counsellor) must use the official UTeM domain: @utem.edu.my";
        }
    }
    return "";
}
?>