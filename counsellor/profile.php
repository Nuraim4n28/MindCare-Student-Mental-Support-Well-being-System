<?php
// Start session and enforce counsellor-only access
session_start();
require_once "../auth.php";
requireRole(['counsellor'], "../login.php");

// Load database connection, shared staff layout, and avatar upload helper
require_once "../db.php";
require_once "../includes/staff_layout.php";
require_once "../includes/upload_helper.php";

// Initialize session user ID and feedback message variables
$userId = (int) $_SESSION['user_id'];
$success = "";
$error = "";
$passSuccess = "";
$passError = "";

// Fetch current counsellor account details from users table
$stmt = $conn->prepare("SELECT full_name, email, phone, avatar_path, created_at FROM users WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle profile update, avatar removal, and password change submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "profile";

    if ($action === "profile") {
        // Update personal details and optional profile photo
        $fullName = trim($_POST["full_name"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $avatarPath = $user['avatar_path'] ?? null;

        if ($fullName === "") {
            $error = "Full name cannot be empty.";
        } else {
            // Process uploaded avatar file if provided
            if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = uploadUserAvatar($_FILES['avatar'], $userId, $avatarPath);
                if (!$up['ok']) {
                    $error = $up['error'];
                } else {
                    $avatarPath = $up['path'];
                }
            }

            if ($error === "") {
                // Save changes in users table and sync full name to counsellors table
                $upd = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, avatar_path = ? WHERE user_id = ?");
                $upd->bind_param("sssi", $fullName, $phone, $avatarPath, $userId);
                if ($upd->execute()) {
                    $cUpd = $conn->prepare("UPDATE counsellors SET full_name = ? WHERE user_id = ?");
                    $cUpd->bind_param("si", $fullName, $userId);
                    $cUpd->execute();
                    $cUpd->close();

                    $_SESSION['mindcareName'] = $fullName;
                    $success = "Profile updated successfully.";
                    $user['full_name'] = $fullName;
                    $user['phone'] = $phone;
                    $user['avatar_path'] = $avatarPath;
                } else {
                    $error = "Unable to update profile.";
                }
                $upd->close();
            }
        }
    } elseif ($action === "remove_avatar") {
        // Delete existing avatar file from disk if stored under uploads/avatars/
        $oldPath = $user['avatar_path'] ?? null;
        if ($oldPath && strpos($oldPath, 'uploads/avatars/') === 0) {
            $oldAbs = __DIR__ . '/../' . $oldPath;
            if (is_file($oldAbs)) {
                @unlink($oldAbs);
            }
        }

        // Clear avatar_path in the database
        $clr = $conn->prepare("UPDATE users SET avatar_path = NULL WHERE user_id = ?");
        $clr->bind_param("i", $userId);
        if ($clr->execute()) {
            $success = "Profile photo removed.";
            $user['avatar_path'] = null;
        } else {
            $error = "Unable to remove profile photo.";
        }
        $clr->close();
    } elseif ($action === "password") {
        // Validate current password and enforce strength rules for the new password
        $currentPass = $_POST["current_password"] ?? "";
        $newPass = $_POST["new_password"] ?? "";
        $confirmPass = $_POST["confirm_password"] ?? "";

        $pStmt = $conn->prepare("SELECT password FROM users WHERE user_id = ? LIMIT 1");
        $pStmt->bind_param("i", $userId);
        $pStmt->execute();
        $row = $pStmt->get_result()->fetch_assoc();
        $pStmt->close();

        if (!$row || !password_verify($currentPass, $row['password'])) {
            $passError = "Current password is incorrect.";
        } elseif (($pErr = validateStrongPassword($newPass)) !== "") {
            $passError = $pErr;
        } elseif ($newPass !== $confirmPass) {
            $passError = "New passwords do not match.";
        } elseif (password_verify($newPass, $row['password'])) {
            $passError = "New password must be different from your current password.";
        } else {
            // Hash and persist the updated password
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $uPass = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $uPass->bind_param("si", $hashed, $userId);
            if ($uPass->execute()) {
                $passSuccess = "Password changed successfully.";
            } else {
                $passError = "Unable to change password.";
            }
            $uPass->close();
        }
    }
}

// Close database connection
$conn->close();

// Prepare display name, fallback initial, and relative avatar URL
$userName = $user['full_name'] ?? 'Counsellor';
$initial = strtoupper(substr(trim($userName) !== '' ? $userName : 'C', 0, 1));
$avatarUrl = (!empty($user['avatar_path']) && strpos($user['avatar_path'], 'uploads/avatars/') === 0)
    ? '../' . $user['avatar_path']
    : '';

// Counsellor portal sidebar navigation items
$cNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'appointments.php' => ['label' => 'Appointments', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 11h8M8 15h5"/>'],
    'students.php' => ['label' => 'Student Assessments', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];

// Render staff header with active navigation and avatar
renderStaffHeader("Counsellor Portal", "Account & Password", "profile.php", $userName, $cNav, "04", $avatarUrl);
?>
<style>
    /* Profile layout grid and avatar preview card */
    .profile-layout { display: grid; grid-template-columns: 300px 1fr; gap: 25px; align-items: start; }
    .avatar-card { text-align: center; }
    .big-avatar {
        width: 110px; height: 110px; border-radius: 50%; margin: 0 auto 16px;
        background: linear-gradient(135deg, #285d82, #73afd0); color: white;
        display: flex; align-items: center; justify-content: center;
        font-size: 40px; font-weight: 700; overflow: hidden;
        box-shadow: 0 8px 20px rgba(40, 93, 130, 0.18);
    }
    .big-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .avatar-card h3 { color: #285d82; font-size: 18px; margin-bottom: 5px; }
    .avatar-card p { font-size: 12px; color: #7e95a8; margin-bottom: 16px; }
    .btn-remove { background: #fff0f0; color: #b45d65; border: none; padding: 9px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; }
    .btn-remove:hover { background: #b45d65; color: white; }

    /* Form controls and save button */
    .form-group { margin-bottom: 18px; }
    label { display: block; font-size: 13px; font-weight: 700; color: #294c68; margin-bottom: 8px; }
    input[type="text"], input[type="email"], input[type="password"], input[type="file"] {
        width: 100%; padding: 10px 14px; border: 1px solid #c6d9e7;
        border-radius: 10px; font-size: 14px; color: #294c68; background: #fbfdff;
    }
    input[type="text"], input[type="email"], input[type="password"] { height: 44px; }
    input[readonly] { background: #f1f6fa; color: #7c92a4; cursor: not-allowed; }
    .btn-save {
        background: linear-gradient(120deg, #285d82, #5596bd); color: white; border: none;
        padding: 13px 26px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;
    }
    .btn-save:hover { background: #173e5c; }

    /* Password strength meter and criteria checklist */
    .strength-meter { height: 6px; background: #e3eef6; border-radius: 6px; overflow: hidden; margin-top: 8px; }
    .strength-bar { height: 100%; width: 0%; transition: width .25s ease, background .25s ease; }
    .strength-label { font-size: 12px; font-weight: 700; margin-top: 5px; }
    .req-list { list-style: none; margin-top: 8px; font-size: 12px; color: #6c8294; display: grid; grid-template-columns: 1fr 1fr; gap: 4px 10px; }
    .req-list li.met { color: #1e7e34; font-weight: 600; }
    .req-list li.unmet { color: #8c9fad; }

    /* Responsive single-column layout */
    @media (max-width: 850px) { .profile-layout { grid-template-columns: 1fr; } .req-list { grid-template-columns: 1fr; } }
</style>

<!-- Page title and description -->
<h1 class="page-title">Account & Password</h1>
<p class="page-description">Update your profile photo, contact details, or set your own preferred password.</p>

<div class="profile-layout">
    <!-- Left column: avatar display and remove photo action -->
    <div class="card avatar-card">
        <div class="big-avatar">
            <?php if ($avatarUrl !== ''): ?>
                <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Profile">
            <?php else: ?>
                <?php echo htmlspecialchars($initial); ?>
            <?php endif; ?>
        </div>
        <h3><?php echo htmlspecialchars($userName); ?></h3>
        <p>Counsellor • Since <?php echo htmlspecialchars(date("M Y", strtotime($user['created_at'] ?? 'now'))); ?></p>
        <?php if ($avatarUrl !== ''): ?>
            <form method="POST" action="profile.php">
                <input type="hidden" name="action" value="remove_avatar">
                <button type="submit" class="btn-remove">Remove Photo</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Right column: profile details and password change cards -->
    <div>
        <!-- Profile information form card -->
        <div class="card">
            <h2>Profile Information</h2>
            <?php if ($success !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <form method="POST" action="profile.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="profile">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Official Email (Read-only)</label>
                    <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g. 012-3001001">
                </div>
                <div class="form-group">
                    <label for="avatar">Profile Photo (JPG, PNG, WEBP — max 2MB)</label>
                    <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
                </div>
                <button type="submit" class="btn-save">Save Changes</button>
            </form>
        </div>

        <!-- Change password form card -->
        <div class="card">
            <h2>Change Password</h2>
            <?php if ($passSuccess !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($passSuccess); ?></div><?php endif; ?>
            <?php if ($passError !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($passError); ?></div><?php endif; ?>

            <form method="POST" action="profile.php">
                <input type="hidden" name="action" value="password">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Enter your current password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Create a strong new password" minlength="8" required>
                    <div class="strength-meter"><div class="strength-bar" id="strengthBar"></div></div>
                    <div class="strength-label" id="strengthLabel" style="color:#6c8294;">Password strength: Not entered</div>
                    <ul class="req-list">
                        <li id="req-len" class="unmet">• Min. 8 characters</li>
                        <li id="req-up" class="unmet">• 1 uppercase (A-Z)</li>
                        <li id="req-low" class="unmet">• 1 lowercase (a-z)</li>
                        <li id="req-num" class="unmet">• 1 number (0-9)</li>
                        <li id="req-sym" class="unmet">• 1 special (@#$!%)</li>
                    </ul>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your new password" minlength="8" required>
                </div>
                <button type="submit" class="btn-save">Update Password</button>
            </form>
        </div>
    </div>
</div>

<script>
// Live password strength indicator and requirement checker
const passInput = document.getElementById("new_password");
const strengthBar = document.getElementById("strengthBar");
const strengthLabel = document.getElementById("strengthLabel");

passInput.addEventListener("input", function() {
    const p = passInput.value;
    const checks = {
        len: p.length >= 8,
        up: /[A-Z]/.test(p),
        low: /[a-z]/.test(p),
        num: /[0-9]/.test(p),
        sym: /[^A-Za-z0-9]/.test(p)
    };
    document.getElementById("req-len").className = checks.len ? "met" : "unmet";
    document.getElementById("req-up").className = checks.up ? "met" : "unmet";
    document.getElementById("req-low").className = checks.low ? "met" : "unmet";
    document.getElementById("req-num").className = checks.num ? "met" : "unmet";
    document.getElementById("req-sym").className = checks.sym ? "met" : "unmet";

    const score = Object.values(checks).filter(Boolean).length;
    if (!p) {
        strengthBar.style.width = "0%";
        strengthLabel.textContent = "Password strength: Not entered";
        strengthLabel.style.color = "#6c8294";
    } else if (score <= 2) {
        strengthBar.style.width = "30%";
        strengthBar.style.background = "#c0392b";
        strengthLabel.textContent = "Weak password — less secure, please add missing criteria.";
        strengthLabel.style.color = "#c0392b";
    } else if (score <= 4) {
        strengthBar.style.width = "68%";
        strengthBar.style.background = "#d68910";
        strengthLabel.textContent = "Moderate password — almost there, complete all criteria.";
        strengthLabel.style.color = "#b26a00";
    } else {
        strengthBar.style.width = "100%";
        strengthBar.style.background = "#1e7e34";
        strengthLabel.textContent = "Strong & secure password ✓";
        strengthLabel.style.color = "#1e7e34";
    }
});
</script>
<?php
// Render staff layout footer and closing tags
renderStaffFooter();
?>