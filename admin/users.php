<?php
// Start session and enforce admin-only access
session_start();
require_once "../auth.php";
requireRole(['admin'], "../login.php");

// Load database connection and shared staff layout helper
require_once "../db.php";
require_once "../includes/staff_layout.php";

// Initialize admin identity and status feedback variables
$userName = $_SESSION['mindcareName'] ?? 'Admin';
$msg = "";
$err = "";

// Handle account activation/deactivation requests while preventing self-lockout
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $targetId = (int)($_POST['user_id'] ?? 0);
    $newStatus = $_POST['status'] ?? 'Active';
    if ($targetId > 0 && $targetId !== (int)$_SESSION['user_id'] && in_array($newStatus, ['Active', 'Inactive'], true)) {
        $upd = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $upd->bind_param("si", $newStatus, $targetId);
        if ($upd->execute()) {
            $msg = "User status updated.";
        } else {
            $err = "Unable to update user status.";
        }
        $upd->close();
    }
}

// Parse and validate search query and role filter parameters
$search = trim($_GET['q'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$allowedRoles = ['student', 'counsellor', 'admin'];
if (!in_array($roleFilter, $allowedRoles, true)) {
    $roleFilter = '';
}

// Build parameterized query for filtered user accounts
$sql = "SELECT user_id, full_name, email, phone, role, status, created_at FROM users";
$where = [];
$types = "";
$params = [];

if ($search !== '') {
    $where[] = "(full_name LIKE ? OR email LIKE ?)";
    $like = '%' . $search . '%';
    $types .= "ss";
    $params[] = $like;
    $params[] = $like;
}
if ($roleFilter !== '') {
    $where[] = "role = ?";
    $types .= "s";
    $params[] = $roleFilter;
}
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY user_id ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Close database connection
$conn->close();

// Admin portal sidebar navigation items
$aNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'users.php' => ['label' => 'Manage Users', 'svg' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 20a5 5 0 0 1 6 0"/>'],
    'counsellors.php' => ['label' => 'Counsellors', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/>'],
    'resources.php' => ['label' => 'Wellness Resources', 'svg' => '<path d="M12 7v14"/><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];

// Render staff layout header with active navigation state
renderStaffHeader("Admin Portal", "Manage Users", "users.php", $userName, $aNav, "02");
?>
<style>
    /* Search filter toolbar and action controls */
    .filter-bar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 18px; }
    .filter-bar input, .filter-bar select {
        padding: 10px 13px; border: 1px solid #c6d9e7; border-radius: 9px;
        font-size: 13px; color: #294c68; background: #fbfdff;
    }
    .filter-bar input { min-width: 240px; flex: 1; }
    .btn-filter { background: #285d82; color: white; border: none; padding: 10px 18px; border-radius: 9px; font-size: 13px; font-weight: 700; cursor: pointer; }
    .btn-reset { background: #edf6fc; color: #285d82; text-decoration: none; padding: 10px 14px; border-radius: 9px; font-size: 13px; font-weight: 700; }
</style>

<!-- Page title and description -->
<h1 class="page-title">Manage Users</h1>
<p class="page-description">Search, filter, and manage student, counsellor, and administrator account statuses.</p>

<!-- Status update alerts -->
<?php if ($msg !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<?php if ($err !== ""): ?><div class="msg-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

<!-- Filter bar and user directory table card -->
<div class="card">
    <form method="GET" action="users.php" class="filter-bar">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name or email...">
        <select name="role">
            <option value="">All Roles</option>
            <option value="student" <?php echo $roleFilter === 'student' ? 'selected' : ''; ?>>Student</option>
            <option value="counsellor" <?php echo $roleFilter === 'counsellor' ? 'selected' : ''; ?>>Counsellor</option>
            <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
        </select>
        <button type="submit" class="btn-filter">Filter</button>
        <?php if ($search !== '' || $roleFilter !== ''): ?>
            <a href="users.php" class="btn-reset">Reset</a>
        <?php endif; ?>
    </form>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" style="text-align:center;color:#7e95a8;">No matching users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?php echo (int)$u['user_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo htmlspecialchars($u['phone'] ?: '—'); ?></td>
                            <td style="text-transform:capitalize;"><?php echo htmlspecialchars($u['role']); ?></td>
                            <td><span class="badge badge-<?php echo htmlspecialchars($u['status']); ?>"><?php echo htmlspecialchars($u['status']); ?></span></td>
                            <td>
                                <?php if ((int)$u['user_id'] !== (int)$_SESSION['user_id']): ?>
                                    <!-- Toggle user active/inactive status while preserving active filters -->
                                    <form method="POST" action="users.php<?php echo ($search !== '' || $roleFilter !== '') ? '?' . http_build_query(['q' => $search, 'role' => $roleFilter]) : ''; ?>" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['user_id']; ?>">
                                        <input type="hidden" name="status" value="<?php echo $u['status'] === 'Active' ? 'Inactive' : 'Active'; ?>">
                                        <button type="submit" style="background:#edf6fc;color:#285d82;border:none;padding:6px 12px;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;">
                                            Set <?php echo $u['status'] === 'Active' ? 'Inactive' : 'Active'; ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:12px;color:#8fa3b4;">Current Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
// Render staff layout footer and closing tags
renderStaffFooter();
?>