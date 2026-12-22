<?php
session_start();
require_once "db.php";
require_once "auth.php";

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$email = trim(strtolower($_POST['email'] ?? ''));
$code = trim($_POST['reset_code'] ?? '');
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (($pErr = validateStrongPassword($newPass)) !== "") {
        $error = $pErr;
    } elseif ($newPass !== $confirmPass) {
        $error = "Passwords do not match.";
    } else {
        $row = null;
        if ($token !== '') {
            $stmt = $conn->prepare("SELECT id, user_id, expires_at FROM password_resets WHERE token = ? AND is_used = 0 LIMIT 1");
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } elseif ($email !== '' && $code !== '') {
            $stmt = $conn->prepare("SELECT id, user_id, expires_at FROM password_resets WHERE email = ? AND reset_code = ? AND is_used = 0 ORDER BY id DESC LIMIT 1");
            $stmt->bind_param("ss", $email, $code);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } else {
            $error = "Missing reset token or email/code.";
        }

        if ($error === "") {
            if (!$row) {
                $error = "Invalid reset link or code.";
            } elseif (strtotime($row['expires_at']) < time()) {
                $error = "This reset link or code has expired. Please request a new one.";
            } else {
                $uid = (int)$row['user_id'];
                $rid = (int)$row['id'];
                $hashed = password_hash($newPass, PASSWORD_DEFAULT);

                $u = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $u->bind_param("si", $hashed, $uid);
                $u->execute();
                $u->close();

                $m = $conn->prepare("UPDATE password_resets SET is_used = 1 WHERE id = ?");
                $m->bind_param("i", $rid);
                $m->execute();
                $m->close();

                $success = "Your password has been reset successfully. You can now sign in with your new password.";
            }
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
    <title>MindCare | Reset Password</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { min-height: 100vh; color: #263d50; background: linear-gradient(rgba(231, 243, 252, 0.55), rgba(231, 243, 252, 0.7)), url("gambar/login.png") center / cover no-repeat fixed; display:flex; align-items:center; justify-content:center; padding:20px; }
        .box { width:100%; max-width:450px; background:rgba(255,255,255,0.9); border:1px solid #fff; border-radius:20px; padding:34px 30px; box-shadow:0 15px 40px rgba(40,80,110,0.14); backdrop-filter:blur(20px); }
        h1 { color:#234e6e; font-size:25px; margin-bottom:8px; }
        p.sub { font-size:13px; color:#526c80; margin-bottom:20px; line-height:1.6; }
        .msg-ok { background:#eafaf1; color:#1e7e34; border:1px solid #c3e6cb; padding:12px 14px; border-radius:9px; font-size:13px; margin-bottom:16px; }
        .msg-err { background:#fff0f0; color:#c0392b; border:1px solid #f1caca; padding:12px 14px; border-radius:9px; font-size:13px; margin-bottom:16px; }
        label { display:block; font-size:13px; font-weight:700; margin-bottom:7px; color:#263d50; }
        input { width:100%; height:44px; padding:10px 14px; border:1px solid #b9ccda; border-radius:9px; font-size:14px; margin-bottom:14px; }
        .btn { width:100%; height:46px; background:linear-gradient(135deg,#285d82,#5596bd); color:#fff; border:none; border-radius:10px; font-weight:700; font-size:14px; cursor:pointer; }
        .back { display:block; text-align:center; margin-top:18px; font-size:13px; color:#285d82; text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
<div class="box">
    <h1>Set New Password</h1>
    <p class="sub">Choose a strong new password for your MindCare account.</p>

    <?php if ($success !== ""): ?>
        <div class="msg-ok"><?php echo htmlspecialchars($success); ?></div>
        <a href="login.php" class="btn" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">Go to Sign In →</a>
    <?php else: ?>
        <?php if ($error !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="POST" action="reset_password.php">
            <?php if ($token !== ''): ?>
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <?php else: ?>
                <label for="email">UTeM Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Your registered UTeM email" required>
                <label for="reset_code">6-Digit Reset Code</label>
                <input type="text" id="reset_code" name="reset_code" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required>
            <?php endif; ?>

            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" minlength="8" placeholder="Min 8 chars, upper, lower, number, symbol" required>

            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="8" placeholder="Re-enter new password" required>

            <button type="submit" class="btn">Update Password →</button>
        </form>
        <a href="login.php" class="back">← Back to Sign In</a>
    <?php endif; ?>
</div>
</body>
</html>
