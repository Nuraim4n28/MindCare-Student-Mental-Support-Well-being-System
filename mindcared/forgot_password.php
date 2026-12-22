<?php
session_start();
require_once "db.php";
require_once "includes/mailer.php";

$msg = "";
$err = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim(strtolower($_POST['email'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = "Please enter a valid UTeM email address.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, full_name FROM users WHERE email = ? AND status = 'Active' LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $userId = (int)$user['user_id'];
            // Invalidate previous reset tokens
            $inv = $conn->prepare("UPDATE password_resets SET is_used = 1 WHERE user_id = ?");
            $inv->bind_param("i", $userId);
            $inv->execute();
            $inv->close();

            $resetCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $token = bin2hex(random_bytes(24));
            $expiresAt = date('Y-m-d H:i:s', time() + (15 * 60));

            $ins = $conn->prepare("INSERT INTO password_resets (user_id, email, reset_code, token, expires_at) VALUES (?, ?, ?, ?, ?)");
            $ins->bind_param("issss", $userId, $email, $resetCode, $token, $expiresAt);
            $ins->execute();
            $ins->close();

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $dir = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
            $resetUrl = $scheme . "://" . $host . $dir . "/reset_password.php?token=" . urlencode($token);

            $subject = "MindCare | Reset Your Password";
            $body = "
                <div style='font-family:Segoe UI,Arial,sans-serif;max-width:520px;margin:auto;padding:24px;border:1px solid #dce8f1;border-radius:12px;'>
                    <h2 style='color:#285d82;'>Password Reset Request</h2>
                    <p style='color:#4a657a;'>Hi " . htmlspecialchars($user['full_name']) . ", click the button below to reset your MindCare password:</p>
                    <p style='text-align:center;margin:22px 0;'>
                        <a href='$resetUrl' style='background:#285d82;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:700;'>Reset Password →</a>
                    </p>
                    <p style='color:#4a657a;font-size:13px;'>Or use this 6-digit reset code on the reset page: <strong>$resetCode</strong></p>
                    <p style='color:#6c8294;font-size:12px;'>This link and code expire in <strong>15 minutes</strong>. If you did not request a reset, ignore this email.</p>
                </div>
            ";
            sendMindCareEmail($email, $subject, $body);
        }

        // Standard security practice: show generic message so attackers can't enumerate emails
        $msg = "If an account exists for $email, a password reset link and 6-digit code have been sent. Please check your Inbox or Spam.";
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
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { min-height: 100vh; color: #263d50; background: linear-gradient(rgba(231, 243, 252, 0.55), rgba(231, 243, 252, 0.7)), url("gambar/login.png") center / cover no-repeat fixed; display:flex; align-items:center; justify-content:center; padding:20px; }
        .box { width:100%; max-width:440px; background:rgba(255,255,255,0.9); border:1px solid #fff; border-radius:20px; padding:34px 30px; box-shadow:0 15px 40px rgba(40,80,110,0.14); backdrop-filter:blur(20px); }
        h1 { color:#234e6e; font-size:25px; margin-bottom:8px; }
        p.sub { font-size:13px; color:#526c80; margin-bottom:20px; line-height:1.6; }
        .msg-ok { background:#eafaf1; color:#1e7e34; border:1px solid #c3e6cb; padding:11px 13px; border-radius:9px; font-size:13px; margin-bottom:16px; line-height:1.5; }
        .msg-err { background:#fff0f0; color:#c0392b; border:1px solid #f1caca; padding:11px 13px; border-radius:9px; font-size:13px; margin-bottom:16px; }
        label { display:block; font-size:13px; font-weight:700; margin-bottom:7px; color:#263d50; }
        input { width:100%; height:45px; padding:10px 14px; border:1px solid #b9ccda; border-radius:9px; font-size:14px; margin-bottom:16px; }
        .btn { width:100%; height:46px; background:linear-gradient(135deg,#285d82,#5596bd); color:#fff; border:none; border-radius:10px; font-weight:700; font-size:14px; cursor:pointer; }
        .links { text-align:center; margin-top:18px; font-size:13px; }
        .links a { color:#285d82; text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
<div class="box">
    <h1>Forgot Password?</h1>
    <p class="sub">Enter your registered UTeM email address and we will send you a link and 6-digit code to reset your password.</p>

    <?php if ($msg !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <form method="POST" action="forgot_password.php">
        <label for="email">Registered UTeM Email</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="e.g. aisyah@student.utem.edu.my" required>
        <button type="submit" class="btn">Send Reset Link →</button>
    </form>

    <div class="links">
        <a href="reset_password.php">Already have a 6-digit code?</a><br><br>
        <a href="login.php">← Back to Sign In</a>
    </div>
</div>
</body>
</html>
