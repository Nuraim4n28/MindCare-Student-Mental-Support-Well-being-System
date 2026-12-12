<?php
session_start();
require_once "../auth.php";
requireRole(['admin'], "../login.php");
require_once "../db.php";
require_once "../includes/staff_layout.php";

$userId = (int) $_SESSION['user_id'];
$success = "";
$error = "";
$passSuccess = "";
$passError = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "profile";

    if ($action === "profile") {
        $fullName = trim($_POST["full_name"] ?? "");
        $phone = trim($_POST["phone"] ?? "");

        if ($fullName === "") {
            $error = "Full name cannot be empty.";
        } else {
            $upd = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
            $upd->bind_param("ssi", $fullName, $phone, $userId);
            if ($upd->execute()) {
                $_SESSION['mindcareName'] = $fullName;
                $success = "Admin profile updated successfully.";
            } else {
                $error = "Unable to update profile.";
            }
            $upd->close();
        }
    } elseif ($action === "password") {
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

$stmt = $conn->prepare("SELECT full_name, email, phone, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

$userName = $user['full_name'] ?? 'Admin';
$initial = strtoupper(substr(trim($userName) !== '' ? $userName : 'A', 0, 1));

$aNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'users.php' => ['label' => 'Manage Users', 'svg' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 20a5 5 0 0 1 6 0"/>'],
    'counsellors.php' => ['label' => 'Counsellors', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/>'],
    'resources.php' => ['label' => 'Wellness Resources', 'svg' => '<path d="M12 7v14"/><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];
renderStaffHeader("Admin Portal", "Account & Password", "profile.php", $userName, $aNav, "05");
?>
<style>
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
    .photo-btns { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
    .btn-photo {
        background: #edf6fc; color: #285d82; border: none; padding: 9px 14px;
        border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .btn-photo:hover { background: #285d82; color: white; }
    .btn-remove { background: #fff0f0; color: #b45d65; }
    .btn-remove:hover { background: #b45d65; color: white; }
    .form-group { margin-bottom: 18px; }
    label { display: block; font-size: 13px; font-weight: 700; color: #294c68; margin-bottom: 8px; }
    input[type="text"], input[type="email"], input[type="password"] {
        width: 100%; height: 44px; padding: 10px 14px; border: 1px solid #c6d9e7;
        border-radius: 10px; font-size: 14px; color: #294c68; background: #fbfdff;
    }
    input[readonly] { background: #f1f6fa; color: #7c92a4; cursor: not-allowed; }
    .btn-save {
        background: linear-gradient(120deg, #285d82, #5596bd); color: white; border: none;
        padding: 13px 26px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;
    }
    .btn-save:hover { background: #173e5c; }
    .strength-meter { height: 6px; background: #e3eef6; border-radius: 6px; overflow: hidden; margin-top: 8px; }
    .strength-bar { height: 100%; width: 0%; transition: width .25s ease, background .25s ease; }
    .strength-label { font-size: 12px; font-weight: 700; margin-top: 5px; }
    .req-list { list-style: none; margin-top: 8px; font-size: 12px; color: #6c8294; display: grid; grid-template-columns: 1fr 1fr; gap: 4px 10px; }
    .req-list li.met { color: #1e7e34; font-weight: 600; }
    .req-list li.unmet { color: #8c9fad; }
    @media (max-width: 850px) { .profile-layout { grid-template-columns: 1fr; } .req-list { grid-template-columns: 1fr; } }
</style>

<h1 class="page-title">Account & Password</h1>
<p class="page-description">Manage your administrator profile photo, contact details, and password.</p>

<div class="profile-layout">
    <div class="card avatar-card">
        <div class="big-avatar" id="bigAvatar"><?php echo htmlspecialchars($initial); ?></div>
        <h3><?php echo htmlspecialchars($userName); ?></h3>
        <p>Administrator • Since <?php echo htmlspecialchars(date("M Y", strtotime($user['created_at'] ?? 'now'))); ?></p>
        <input type="file" id="avatarInput" accept="image/*" style="display:none;">
        <div class="photo-btns">
            <button type="button" class="btn-photo" onclick="document.getElementById('avatarInput').click()">Change Photo</button>
            <button type="button" class="btn-photo btn-remove" onclick="removeAvatar()">Remove</button>
        </div>
    </div>

    <div>
        <div class="card">
            <h2>Profile Information</h2>
            <?php if ($success !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <form method="POST" action="profile.php">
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
                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g. 010-1000001">
                </div>
                <button type="submit" class="btn-save">Save Changes</button>
            </form>
        </div>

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
const bigAvatar = document.getElementById("bigAvatar");
const defaultInitial = <?php echo json_encode($initial); ?>;
const storageKey = "mindcareProfileImage_" + <?php echo json_encode((string)$userId); ?>;

function renderBigAvatar() {
    const saved = localStorage.getItem(storageKey);
    if (saved) {
        bigAvatar.innerHTML = "";
        const img = document.createElement("img");
        img.src = saved;
        img.alt = "Profile";
        bigAvatar.appendChild(img);
    } else {
        bigAvatar.textContent = defaultInitial;
    }
}
renderBigAvatar();

document.getElementById("avatarInput").addEventListener("change", function(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        const img = new Image();
        img.onload = function() {
            const canvas = document.createElement("canvas");
            const size = 240;
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext("2d");
            const minSide = Math.min(img.width, img.height);
            const sx = (img.width - minSide) / 2;
            const sy = (img.height - minSide) / 2;
            ctx.drawImage(img, sx, sy, minSide, minSide, 0, 0, size, size);
            const compressed = canvas.toDataURL("image/jpeg", 0.82);
            localStorage.setItem(storageKey, compressed);
            renderBigAvatar();
            const headerAv = document.getElementById("headerAvatar");
            if (headerAv) headerAv.innerHTML = '<img src="' + compressed + '" alt="Profile">';
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
});

function removeAvatar() {
    localStorage.removeItem(storageKey);
    renderBigAvatar();
    const headerAv = document.getElementById("headerAvatar");
    if (headerAv) headerAv.textContent = defaultInitial;
}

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
<?php renderStaffFooter(); ?>
