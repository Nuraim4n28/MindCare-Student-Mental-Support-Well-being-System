<?php
// Start session and load database and authentication helpers
session_start();
require_once "db.php";
require_once "auth.php";

// Read incoming reset token from query string or form submission
$token = trim($_GET["token"] ?? $_POST["token"] ?? "");
$email = trim($_POST["email"] ?? "");
$code = trim($_POST["reset_code"] ?? "");
$error = "";
$success = "";
$validToken = false;

// Validate active, unused, non-expired token if supplied
if ($token !== "") {
    $tStmt = $conn->prepare("SELECT id FROM password_resets WHERE token = ? AND is_used = 0 AND expires_at > NOW() LIMIT 1");
    $tStmt->bind_param("s", $token);
    $tStmt->execute();
    if ($tStmt->get_result()->fetch_assoc()) {
        $validToken = true;
    } else {
        $error = "This reset link is invalid or has expired. Please request a new one.";
        $token = "";
    }
    $tStmt->close();
}

// Process password reset submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $newPass = $_POST["new_password"] ?? "";
    $confirmPass = $_POST["confirm_password"] ?? "";

    $resetRow = null;

    // Resolve reset record either by token or by email + 6-digit code
    if ($token !== "") {
        $stmt = $conn->prepare("SELECT id, user_id FROM password_resets WHERE token = ? AND is_used = 0 AND expires_at > NOW() LIMIT 1");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $resetRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else {
        if ($email === "" || $code === "") {
            $error = "Please enter your email address and the 6-digit reset code.";
        } else {
            $stmt = $conn->prepare("SELECT id, user_id FROM password_resets WHERE email = ? AND reset_code = ? AND is_used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
            $stmt->bind_param("ss", $email, $code);
            $stmt->execute();
            $resetRow = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    }

    // Validate credentials and update user password
    if ($error === "") {
        if (!$resetRow) {
            $error = "Invalid or expired reset link/code. Please request a new password reset.";
        } elseif (($pErr = validateStrongPassword($newPass)) !== "") {
            $error = $pErr;
        } elseif ($newPass !== $confirmPass) {
            $error = "Passwords do not match.";
        } else {
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $userId = (int)$resetRow['user_id'];
            $resetId = (int)$resetRow['id'];

            // Persist new hashed password
            $uStmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $uStmt->bind_param("si", $hashed, $userId);
            $uStmt->execute();
            $uStmt->close();

            // Mark current and any remaining reset records for this user as used
            $mStmt = $conn->prepare("UPDATE password_resets SET is_used = 1 WHERE id = ? OR user_id = ?");
            $mStmt->bind_param("ii", $resetId, $userId);
            $mStmt->execute();
            $mStmt->close();

            $success = "Your password has been reset successfully. You can now sign in with your new password.";
            $validToken = false;
            $token = "";
        }
    }
}

// Close database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Reset Password</title>
    <style>
        /* =========================================
           BASE STYLES & BACKGROUND
        ========================================= */
        * {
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

        /* =========================================
           HEADER & NAVIGATION
        ========================================= */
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

        /* =========================================
           RESET CARD LAYOUT
        ========================================= */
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

        /* Status alert banners */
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

        /* =========================================
           FORM CONTROLS & FOOTER LINKS
        ========================================= */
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
    <!-- Top navigation header -->
    <header>
        <a href="index.php" class="logo-link"><img src="gambar/logo.png" alt="MindCare Wellbeing System"></a>
        <nav>
            <a href="index.php">Home</a>
            <a href="login.php">Sign In</a>
            <a href="signup.php" class="signup-link">Sign Up</a>
        </nav>
    </header>

    <!-- Password reset form card -->
    <main class="container">
        <div class="box">
            <h1>Reset Password</h1>
            <p class="subtitle">
                <?php echo $validToken ? "Create a strong new password for your account." : "Enter your email, 6-digit code, and your new password."; ?>
            </p>

            <!-- Error and confirmation messages -->
            <?php if ($error !== ""): ?>
                <div class="msg-err"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success !== ""): ?>
                <div class="msg-ok"><?php echo htmlspecialchars($success); ?></div>
                <p class="links"><a href="login.php">Go to Sign In →</a></p>
            <?php else: ?>
                <!-- Token or 6-digit code reset form -->
                <form method="POST" action="reset_password.php">
                    <?php if ($validToken): ?>
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <?php else: ?>
                        <div class="form-group">
                            <label for="email">Institutional Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Enter your @utem.edu.my email" required>
                        </div>
                        <div class="form-group">
                            <label for="reset_code">6-Digit Reset Code</label>
                            <input type="text" id="reset_code" name="reset_code" value="<?php echo htmlspecialchars($code); ?>" placeholder="e.g. 123456" maxlength="6" required>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Min. 8 chars (A-Z, a-z, 0-9, symbol)" minlength="8" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your new password" minlength="8" required>
                    </div>
                    <button type="submit" class="submit-btn">Update Password →</button>
                </form>

                <!-- Link back to request another code -->
                <div class="links">
                    Need a new code? <a href="forgot_password.php">Forgot Password</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>

</html>