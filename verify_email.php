<?php
// Start session and load database, auth, and email helper dependencies
session_start();
require_once "db.php";
require_once "auth.php";
require_once "includes/mailer.php";

// Resolve pending email from session or query string and read one-time notice
$email = trim(strtolower($_SESSION['pending_verify_email'] ?? ($_GET['email'] ?? '')));
$notice = $_SESSION['verify_notice'] ?? '';
unset($_SESSION['verify_notice']);
$error = "";
$success = "";

// Handle OTP resend and verification requests
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? 'verify';
    $email = trim(strtolower($_POST['email'] ?? $email));

    if ($action === 'resend' && $email !== '') {
        // Look up unverified user account for OTP resend
        $uStmt = $conn->prepare("SELECT user_id, full_name, email_verified FROM users WHERE email = ? LIMIT 1");
        $uStmt->bind_param("s", $email);
        $uStmt->execute();
        $user = $uStmt->get_result()->fetch_assoc();
        $uStmt->close();

        if ($user && (int)$user['email_verified'] === 0) {
            $userId = (int)$user['user_id'];

            // Invalidate previous OTP records before issuing a new code
            $inv = $conn->prepare("UPDATE email_verifications SET is_used = 1 WHERE user_id = ?");
            $inv->bind_param("i", $userId);
            $inv->execute();
            $inv->close();

            // Generate and store a fresh 6-digit OTP valid for 15 minutes
            $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = date('Y-m-d H:i:s', time() + (15 * 60));
            $ev = $conn->prepare("INSERT INTO email_verifications (user_id, email, otp_code, expires_at) VALUES (?, ?, ?, ?)");
            $ev->bind_param("isss", $userId, $email, $otp, $expiresAt);
            $ev->execute();
            $ev->close();

            // Send OTP email and surface delivery status
            $subject = "MindCare | New Verification OTP: $otp";
            $body = "<div style='font-family:Segoe UI,Arial,sans-serif;padding:20px;'><h2 style='color:#285d82;'>Verification Code</h2><p>Your new 6-digit OTP is:</p><h1 style='letter-spacing:6px;color:#285d82;'>$otp</h1><p>Valid for 15 minutes.</p></div>";
            $mailRes = sendMindCareEmail($email, $subject, $body);
            $success = $mailRes['ok'] ? "A new OTP has been sent to $email." : "New OTP generated. " . $mailRes['error'];
        } else {
            $error = "Account not found or already verified.";
        }
    } elseif ($action === 'verify') {
        $otp = trim($_POST['otp_code'] ?? '');
        if ($email === '' || $otp === '') {
            $error = "Please enter your email and 6-digit OTP code.";
        } else {
            // Fetch matching unused OTP record and linked user metadata
            $stmt = $conn->prepare(
                "SELECT ev.id, ev.user_id, ev.expires_at, u.full_name, u.role
                 FROM email_verifications ev
                 JOIN users u ON ev.user_id = u.user_id
                 WHERE ev.email = ? AND ev.otp_code = ? AND ev.is_used = 0
                 ORDER BY ev.id DESC LIMIT 1"
            );
            $stmt->bind_param("ss", $email, $otp);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                $error = "Invalid OTP code. Please check your email and try again.";
            } elseif (strtotime($row['expires_at']) < time()) {
                $error = "This OTP code has expired. Please request a new one.";
            } else {
                $uid = (int)$row['user_id'];
                $evId = (int)$row['id'];

                // Mark user account as verified
                $u1 = $conn->prepare("UPDATE users SET email_verified = 1 WHERE user_id = ?");
                $u1->bind_param("i", $uid);
                $u1->execute();
                $u1->close();

                // Consume the verified OTP record
                $u2 = $conn->prepare("UPDATE email_verifications SET is_used = 1 WHERE id = ?");
                $u2->bind_param("i", $evId);
                $u2->execute();
                $u2->close();

                // Clear pending state, rotate session ID, and log user in
                unset($_SESSION['pending_verify_email']);
                session_regenerate_id(true);
                $_SESSION['mindcareLoggedIn'] = true;
                $_SESSION['user_id'] = $uid;
                $_SESSION['mindcareName'] = $row['full_name'];
                $_SESSION['mindcareEmail'] = $email;
                $_SESSION['role'] = $row['role'];

                $conn->close();
                redirectByRole($row['role']);
            }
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
    <title>MindCare | Verify Email</title>
    <style>
        /* Reset and full-viewport centered background */
        - {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            color: #263d50;
            background: linear-gradient(rgba(231, 243, 252, 0.55), rgba(231, 243, 252, 0.7)), url("gambar/login.png") center / cover no-repeat fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* Verification card container */
        .box {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid #fff;
            border-radius: 20px;
            padding: 34px 30px;
            box-shadow: 0 15px 40px rgba(40, 80, 110, 0.14);
            backdrop-filter: blur(20px);
        }

        h1 {
            color: #234e6e;
            font-size: 25px;
            margin-bottom: 8px;
        }

        p.sub {
            font-size: 13px;
            color: #526c80;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        /* Status alert styling */
        .msg-ok {
            background: #eafaf1;
            color: #1e7e34;
            border: 1px solid #c3e6cb;
            padding: 11px 13px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .msg-err {
            background: #fff0f0;
            color: #c0392b;
            border: 1px solid #f1caca;
            padding: 11px 13px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 16px;
        }

        /* Form fields and OTP input styling */
        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 7px;
            color: #263d50;
        }

        input {
            width: 100%;
            height: 45px;
            padding: 10px 14px;
            border: 1px solid #b9ccda;
            border-radius: 9px;
            font-size: 14px;
            margin-bottom: 16px;
        }

        input.otp {
            text-align: center;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 8px;
            color: #285d82;
        }

        /* Primary, secondary, and back action controls */
        .btn {
            width: 100%;
            height: 46px;
            background: linear-gradient(135deg, #285d82, #5596bd);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-sec {
            width: 100%;
            height: 40px;
            margin-top: 10px;
            background: #edf6fc;
            color: #285d82;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #285d82;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <!-- Email OTP verification card -->
    <div class="box">
        <h1>Verify Your Email</h1>
        <p class="sub">Enter the 6-digit OTP code sent to your official UTeM email address.</p>

        <!-- Notice, success, and error banners -->
        <?php if ($notice !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($notice); ?></div><?php endif; ?>
        <?php if ($success !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        <?php if ($error !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <!-- OTP verification form -->
        <form method="POST" action="verify_email.php">
            <input type="hidden" name="action" value="verify">
            <label for="email">UTeM Email Address</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>

            <label for="otp_code">6-Digit OTP Code</label>
            <input type="text" id="otp_code" name="otp_code" class="otp" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required>

            <button type="submit" class="btn">Verify & Activate Account →</button>
        </form>

        <!-- Resend OTP form -->
        <form method="POST" action="verify_email.php">
            <input type="hidden" name="action" value="resend">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <button type="submit" class="btn-sec">Resend OTP Code</button>
        </form>

        <a href="login.php" class="back">← Back to Sign In</a>
    </div>
</body>

</html>