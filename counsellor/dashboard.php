<?php
// Start session and enforce counsellor-only access
session_start();
require_once "../auth.php";
requireRole(['counsellor'], "../login.php");

// Load database connection and shared staff layout helper
require_once "../db.php";
require_once "../includes/staff_layout.php";

// Retrieve logged-in counsellor identity from session
$userName = $_SESSION['mindcareName'] ?? 'Counsellor';
$userId = (int) $_SESSION['user_id'];
$email = $_SESSION['mindcareEmail'] ?? '';

// Fetch counsellor profile details linked to this account
$cStmt = $conn->prepare("SELECT counsellor_id, specialty, room_location FROM counsellors WHERE user_id = ? OR email = ? LIMIT 1");
$cStmt->bind_param("is", $userId, $email);
$cStmt->execute();
$counsellor = $cStmt->get_result()->fetch_assoc();
$cStmt->close();

$counsellorId = (int)($counsellor['counsellor_id'] ?? 0);

// Aggregate appointment counts by status for this counsellor
$counts = ['Pending' => 0, 'Confirmed' => 0, 'Completed' => 0, 'Total' => 0];
if ($counsellorId > 0) {
    $q = $conn->prepare("SELECT status, COUNT(*) AS cnt FROM appointments WHERE counsellor_id = ? GROUP BY status");
    $q->bind_param("i", $counsellorId);
    $q->execute();
    $res = $q->get_result();
    while ($r = $res->fetch_assoc()) {
        $counts[$r['status']] = (int)$r['cnt'];
        $counts['Total'] += (int)$r['cnt'];
    }
    $q->close();
}

// Fetch upcoming pending and confirmed appointments
$upcoming = [];
if ($counsellorId > 0) {
    $uStmt = $conn->prepare(
        "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status, a.reason, u.full_name AS student_name, u.email AS student_email
         FROM appointments a
         JOIN users u ON a.user_id = u.user_id
         WHERE a.counsellor_id = ? AND a.status IN ('Pending', 'Confirmed')
         ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 8"
    );
    $uStmt->bind_param("i", $counsellorId);
    $uStmt->execute();
    $uRes = $uStmt->get_result();
    while ($row = $uRes->fetch_assoc()) {
        $upcoming[] = $row;
    }
    $uStmt->close();
}

// Close database connection
$conn->close();

// Counsellor portal sidebar navigation items
$cNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'appointments.php' => ['label' => 'Appointments', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 11h8M8 15h5"/>'],
    'students.php' => ['label' => 'Student Assessments', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];

// Render staff header and active navigation state
renderStaffHeader("Counsellor Portal", "Counsellor Dashboard", "dashboard.php", $userName, $cNav, "01");
?>
<!-- Greeting heading, specialty, and room location -->
<h1 class="page-title">Welcome, <?php echo htmlspecialchars($userName); ?></h1>
<p class="page-description">
    <?php echo htmlspecialchars(($counsellor['specialty'] ?? 'Campus Counselling') . " • " . ($counsellor['room_location'] ?? 'Student Wellness Centre')); ?>
</p>

<!-- Appointment summary metric cards -->
<div class="stat-grid">
    <div class="stat-card"><div class="lbl">Pending Requests</div><div class="num"><?php echo $counts['Pending']; ?></div></div>
    <div class="stat-card"><div class="lbl">Confirmed Sessions</div><div class="num"><?php echo $counts['Confirmed']; ?></div></div>
    <div class="stat-card"><div class="lbl">Completed Sessions</div><div class="num"><?php echo $counts['Completed']; ?></div></div>
    <div class="stat-card"><div class="lbl">Total Assigned</div><div class="num"><?php echo $counts['Total']; ?></div></div>
</div>

<!-- Upcoming and pending sessions table card -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h2 style="margin-bottom:0;">Upcoming & Pending Sessions</h2>
        <a href="appointments.php" style="font-size:13px; color:#285d82; font-weight:700; text-decoration:none;">Manage All Sessions →</a>
    </div>
    <?php if (empty($upcoming)): ?>
        <p style="font-size:13px; color:#7e95a8;">No upcoming or pending sessions at the moment.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Student</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($upcoming as $ap): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ap['appointment_date']); ?></td>
                            <td><?php echo date("h:i A", strtotime($ap['appointment_time'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($ap['student_name']); ?></strong><br><span style="font-size:11px;color:#7e95a8;"><?php echo htmlspecialchars($ap['student_email']); ?></span></td>
                            <td><?php echo htmlspecialchars($ap['reason'] ?: 'General consultation'); ?></td>
                            <td><span class="badge badge-<?php echo htmlspecialchars($ap['status']); ?>"><?php echo htmlspecialchars($ap['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
// Render staff footer and close layout tags
renderStaffFooter();
?>