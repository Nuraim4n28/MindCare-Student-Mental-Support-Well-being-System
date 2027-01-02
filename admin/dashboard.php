<?php
// Start session and enforce admin-only access
session_start();
require_once "../auth.php";
requireRole(['admin'], "../login.php");

// Load database connection and shared staff layout helper
require_once "../db.php";
require_once "../includes/staff_layout.php";

// Retrieve logged-in admin name from session
$userName = $_SESSION['mindcareName'] ?? 'Admin';

// Query summary metric counts across users, counsellors, appointments, and assessments
$totalStudents = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'student'")->fetch_assoc()['c'];
$totalCounsellors = (int)$conn->query("SELECT COUNT(*) AS c FROM counsellors")->fetch_assoc()['c'];
$totalAppts = (int)$conn->query("SELECT COUNT(*) AS c FROM appointments")->fetch_assoc()['c'];
$totalAssessments = (int)$conn->query("SELECT COUNT(*) AS c FROM assessments")->fetch_assoc()['c'];

// Fetch the 6 most recently registered user accounts
$recentUsers = [];
$uQ = $conn->query("SELECT full_name, email, role, status, created_at FROM users ORDER BY user_id DESC LIMIT 6");
while ($r = $uQ->fetch_assoc()) {
    $recentUsers[] = $r;
}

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
renderStaffHeader("Admin Portal", "Admin Dashboard", "dashboard.php", $userName, $aNav, "01");
?>
<!-- Page title and overview subtitle -->
<h1 class="page-title">System Overview</h1>
<p class="page-description">Monitor users, counsellors, wellbeing assessments, and appointment activity across MindCare.</p>

<!-- System-wide summary metric cards -->
<div class="stat-grid">
    <div class="stat-card"><div class="lbl">Registered Students</div><div class="num"><?php echo $totalStudents; ?></div></div>
    <div class="stat-card"><div class="lbl">Active Counsellors</div><div class="num"><?php echo $totalCounsellors; ?></div></div>
    <div class="stat-card"><div class="lbl">Total Appointments</div><div class="num"><?php echo $totalAppts; ?></div></div>
    <div class="stat-card"><div class="lbl">Assessments Taken</div><div class="num"><?php echo $totalAssessments; ?></div></div>
</div>

<!-- Recently registered accounts table card -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h2 style="margin-bottom:0;">Recently Registered Accounts</h2>
        <a href="users.php" style="font-size:13px; color:#285d82; font-weight:700; text-decoration:none;">Manage All Users →</a>
    </div>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentUsers as $u): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td style="text-transform:capitalize;"><?php echo htmlspecialchars($u['role']); ?></td>
                        <td><span class="badge badge-<?php echo htmlspecialchars($u['status']); ?>"><?php echo htmlspecialchars($u['status']); ?></span></td>
                        <td><?php echo htmlspecialchars(date("Y-m-d", strtotime($u['created_at']))); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
// Render staff layout footer and closing tags
renderStaffFooter();
?>