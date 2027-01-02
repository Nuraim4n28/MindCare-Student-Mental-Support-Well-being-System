<?php
// Start session and load database and email helper dependencies
session_start();
require_once "db.php";
require_once "includes/mail_helper.php";

// Align database session timezone with +08:00 for token expiration checks
if (isset($conn) && $conn instanceof mysqli) {
    $conn->query("SET time_zone = '+08:00'");
}

// Initialize response messages and submitted email state
$message = "";
$error = "";
$email = "";

// Handle password reset request submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid institutional email address.";
    } else {
        // Look up matching user account
        $stmt = $conn->prepare("SELECT user_id, full_name, email, status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Return a generic response to avoid revealing whether an account exists
        $message = "If an active account exists for this email, a password reset link and 6-digit code have been sent. Please check your inbox.";

        if ($user && $user['status'] === 'Active') {
            $userId = (int)$user['user_id'];

            // Expire any previously unused reset records for this user
            $invalidate = $conn->prepare("UPDATE password_resets SET is_used = 1 WHERE user_id = ? AND is_used = 0");
            $invalidate->bind_param("i", $userId);
            $invalidate->execute();
            $invalidate->close();

            // Generate a 6-digit verification code and cryptographic reset token
            $resetCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $token = bin2hex(random_bytes(32));

            // Store the reset request with a 15-minute expiration window
            $ins = $conn->prepare("INSERT INTO password_resets (user_id, email, reset_code, token, expires_at, is_used) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), 0)");
            $ins->bind_param("isss", $userId, $user['email'], $resetCode, $token);
            $ins->execute();
            $ins->close();

            // Build the full reset_password.php URL for the email body
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
            $resetLink = $scheme . "://" . $host . $baseDir . "/reset_password.php?token=" . urlencode($token);

            sendPasswordResetEmail($user['email'], $user['full_name'], $resetCode, $resetLink);
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Forgot Password</title>
    <style>
        - {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            color: #263d50;
            background: linear-gradient(rgba(231, 243, 252, 0.52), rgba(231, 243, 252, 0.65)),
                url("gambar/login.png") center / cover no-repeat fixed;
        }

        header {
            width: 100%;
            min-height: 88px;
            padding: 12px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.85);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .logo-link img {
            width: 175px;
            max-height: 62px;
            object-fit: contain;
            display: block;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        nav a {
            color: #38566c;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        nav .signup-link {
            background: linear-gradient(135deg, #285d82, #5596bd);
            color: white;
            padding: 10px 22px;
            border-radius: 30px;
        }

        .container {
            min-height: calc(100vh - 88px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 45px 20px;
        }

        .box {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.82);
            border: 1px solid rgba(255, 255, 255, 0.92);
            border-radius: 22px;
            padding: 34px 30px;
            box-shadow: 0 15px 40px rgba(40, 80, 110, 0.14);
            backdrop-filter: blur(22px);
        }

        h1 {
            color: #234e6e;
            font-size: 26px;
            margin-bottom: 8px;
        }

        .subtitle {
            font-size: 14px;
            color: #526c80;
            margin-bottom: 22px;
            line-height: 1.6;
        }

        .msg-ok {
            background: #eafaf1;
            color: #1e7e34;
            border: 1px solid #c3e6cb;
            padding: 12px 14px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 18px;
            line-height: 1.5;
        }

        .msg-err {
            background: rgba(255, 240, 240, 0.95);
            color: #c0392b;
            border: 1px solid #f1caca;
            padding: 12px 14px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #263d50;
        }

        input {
            width: 100%;
            height: 45px;
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(140, 175, 200, 0.85);
            border-radius: 9px;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #285d82;
            box-shadow: 0 0 0 3px rgba(40, 93, 130, 0.14);
        }

        .submit-btn {
            width: 100%;
            height: 46px;
            background: linear-gradient(135deg, #285d82, #5596bd);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
        }

        .submit-btn:hover {
            background: #173e5c;
        }

        .links {
            margin-top: 20px;
            font-size: 13px;
            text-align: center;
            color: #38566c;
            line-height: 1.8;
        }

        .links a {
            color: #20577e;
            font-weight: 700;
            text-decoration: none;
        }

        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <!-- Top navigation bar -->
    <header>
        <a href="index.php" class="logo-link"><img src="gambar/logo.png" alt="MindCare Wellbeing System"></a>
        <nav>
            <a href="index.php">Home</a>
            <a href="login.php">Sign In</a>
            <a href="signup.php" class="signup-link">Sign Up</a>
        </nav>
    </header>

    <!-- Password reset request card -->
    <main class="container">
        <div class="box">
            <h1>Forgot password?</h1>
            <p class="subtitle">Enter your UTeM email address and we'll send you a reset link and 6-digit code.</p>

            <!-- Status feedback alerts -->
            <?php if ($error !== ""): ?>
                <div class="msg-err"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($message !== ""): ?>
                <div class="msg-ok"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- Email submission form -->
            <form method="POST" action="forgot_password.php">
                <div class="form-group">
                    <label for="email">Institutional Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Enter your @utem.edu.my email" required>
                </div>
                <button type="submit" class="submit-btn">Send Reset Link →</button>
            </form>

            <!-- Secondary navigation links -->
            <div class="links">
                Already have a 6-digit code? <a href="reset_password.php">Reset Password</a><br>
                Back to <a href="login.php">Sign In</a>
            </div>
        </div>
    </main>
</body>

</html>