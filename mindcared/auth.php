<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

function requireRole(array $allowedRoles, string $loginPath = "login.php"): void {
    if (
        !isset($_SESSION['mindcareLoggedIn']) ||
        $_SESSION['mindcareLoggedIn'] !== true ||
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role'])
    ) {
        header("Location: " . $loginPath);
        exit();
    }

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
