<?php
session_start();
require_once "../auth.php";
requireRole(['admin'], "../login.php");
require_once "../db.php";
require_once "../includes/staff_layout.php";

$userName = $_SESSION['mindcareName'] ?? 'Admin';
$msg = "";
$generatedPass = "";
$createdEmail = "";
$err = "";

function generateRandomStaffPassword(int $length = 12): string {
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower = 'abcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $symbols = '@#$!%&*';

    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
        $symbols[random_int(0, strlen($symbols) - 1)],
    ];

    $all = $upper . $lower . $digits . $symbols;
    for ($i = count($chars); $i < $length; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    shuffle($chars);
    return implode('', $chars);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $specialty = trim($_POST['specialty'] ?? '');
        $room = trim($_POST['room_location'] ?? '');

        if ($fullName === '' || $email === '' || $specialty === '') {
            $err = "Please fill in full name, email, and specialty.";
        } elseif (($emailErr = validateOfficialEmail($email, 'counsellor')) !== '') {
            $err = $emailErr;
        } else {
            $chk = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
            $chk->bind_param("s", $email);
            $chk->execute();
            $chk->store_result();

            if ($chk->num_rows > 0) {
                $err = "Unable to add counsellor (email already exists).";
            } else {
                $randomPassword = generateRandomStaffPassword(12);
                $hashed = password_hash($randomPassword, PASSWORD_DEFAULT);
                $role = 'counsellor';
                $status = 'Active';
                $uStmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
                $uStmt->bind_param("sssss", $fullName, $email, $hashed, $role, $status);
                if ($uStmt->execute()) {
                    $newUserId = (int)$uStmt->insert_id;
                    $cStmt = $conn->prepare("INSERT INTO counsellors (user_id, full_name, email, specialty, room_location, is_available) VALUES (?, ?, ?, ?, ?, 1)");
                    $cStmt->bind_param("issss", $newUserId, $fullName, $email, $specialty, $room);
                    $cStmt->execute();
                    $cStmt->close();
                    $msg = "Counsellor account created successfully.";
                    $generatedPass = $randomPassword;
                    $createdEmail = $email;
                } else {
                    $err = "Unable to add counsellor.";
                }
                $uStmt->close();
            }
            $chk->close();
        }
    } elseif ($action === 'toggle') {
        $cid = (int)($_POST['counsellor_id'] ?? 0);
        $avail = (int)($_POST['is_available'] ?? 1);
        $tStmt = $conn->prepare("UPDATE counsellors SET is_available = ? WHERE counsellor_id = ?");
        $tStmt->bind_param("ii", $avail, $cid);
        $tStmt->execute();
        $tStmt->close();
        $msg = "Counsellor availability updated.";
    }
}

$counsellors = [];
$res = $conn->query("SELECT counsellor_id, full_name, email, specialty, room_location, is_available FROM counsellors ORDER BY counsellor_id ASC");
while ($r = $res->fetch_assoc()) {
    $counsellors[] = $r;
}
$conn->close();

$aNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'users.php' => ['label' => 'Manage Users', 'svg' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 20a5 5 0 0 1 6 0"/>'],
    'counsellors.php' => ['label' => 'Counsellors', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/>'],
    'resources.php' => ['label' => 'Wellness Resources', 'svg' => '<path d="M12 7v14"/><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];
renderStaffHeader("Admin Portal", "Manage Counsellors", "counsellors.php", $userName, $aNav, "03");
?>
<style>
    .add-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 10px; }
    .add-grid input { padding: 10px 12px; border: 1px solid #c6d9e7; border-radius: 9px; font-size: 13px; }
    .btn-primary { background: #285d82; color: white; border: none; padding: 11px 20px; border-radius: 9px; font-size: 13px; font-weight: 700; cursor: pointer; }
    .cred-box {
        background: #f0f8ff; border: 1px solid #b8d8ee; border-radius: 12px; padding: 14px 18px;
        margin-bottom: 18px; font-size: 13px; color: #214a68; line-height: 1.7;
    }
    .cred-box code {
        background: #ffffff; border: 1px solid #cfe2ef; padding: 3px 8px; border-radius: 6px;
        font-size: 14px; font-weight: 700; color: #163c57;
    }
    @media (max-width: 900px) { .add-grid { grid-template-columns: 1fr; } }
</style>

<h1 class="page-title">Manage Counsellors</h1>
<p class="page-description">Add new campus counsellors with a unique randomly generated password and manage booking availability.</p>

<?php if ($msg !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<?php if ($err !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

<?php if ($generatedPass !== ""): ?>
    <div class="cred-box">
        <strong>Temporary Login Credentials Generated (Share securely with the new counsellor):</strong><br>
        Email: <code><?php echo htmlspecialchars($createdEmail); ?></code> &nbsp;|&nbsp;
        Generated Password: <code id="genPassText"><?php echo htmlspecialchars($generatedPass); ?></code>
        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('genPassText').textContent); this.textContent='Copied!';"
                style="margin-left:8px; background:#285d82; color:white; border:none; padding:4px 10px; border-radius:6px; font-size:12px; cursor:pointer;">Copy</button><br>
        <span style="font-size:12px; color:#557288;">The counsellor can change this password anytime in their <strong>Account & Password</strong> settings.</span>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Add New Counsellor</h2>
    <form method="POST" action="counsellors.php">
        <input type="hidden" name="action" value="add">
        <div class="add-grid">
            <input type="text" name="full_name" placeholder="Full Name (e.g. Dr. Hana)" required>
            <input type="email" name="email"
                   pattern="^[a-zA-Z0-9._%+-]+@mindcare\.edu\.my$"
                   title="Counsellor email must end with @mindcare.edu.my"
                   placeholder="Email (e.g. hana@mindcare.edu.my)" required>
            <input type="text" name="specialty" placeholder="Specialty (e.g. Academic Stress)" required>
            <input type="text" name="room_location" placeholder="Room Location (e.g. Room 204)">
        </div>
        <p style="font-size:12px; color:#6d8497; margin-bottom:12px;">Official domain required: <strong>@mindcare.edu.my</strong> • A unique random strong password will be generated automatically.</p>
        <button type="submit" class="btn-primary">+ Add Counsellor & Generate Random Password</button>
    </form>
</div>

<div class="card">
    <h2>Counsellor Directory</h2>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Specialty</th>
                    <th>Location</th>
                    <th>Availability</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($counsellors as $c): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($c['full_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                        <td><?php echo htmlspecialchars($c['specialty']); ?></td>
                        <td><?php echo htmlspecialchars($c['room_location'] ?: '—'); ?></td>
                        <td><span class="badge <?php echo $c['is_available'] ? 'badge-Active' : 'badge-Inactive'; ?>"><?php echo $c['is_available'] ? 'Available' : 'Unavailable'; ?></span></td>
                        <td>
                            <form method="POST" action="counsellors.php" style="display:inline;">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="counsellor_id" value="<?php echo (int)$c['counsellor_id']; ?>">
                                <input type="hidden" name="is_available" value="<?php echo $c['is_available'] ? 0 : 1; ?>">
                                <button type="submit" style="background:#edf6fc;color:#285d82;border:none;padding:6px 12px;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;">
                                    Toggle Status
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php renderStaffFooter(); ?>
