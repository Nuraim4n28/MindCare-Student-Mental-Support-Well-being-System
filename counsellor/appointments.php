<?php
// Start session and enforce counsellor-only access
session_start();
require_once "../auth.php";
requireRole(['counsellor'], "../login.php");

// Load database connection and shared staff layout helper
require_once "../db.php";
require_once "../includes/staff_layout.php";

// Resolve logged-in counsellor identity from session
$userName = $_SESSION['mindcareName'] ?? 'Counsellor';
$userId = (int) $_SESSION['user_id'];
$email = $_SESSION['mindcareEmail'] ?? '';

// Look up the counsellor_id linked to this user account
$cStmt = $conn->prepare("SELECT counsellor_id FROM counsellors WHERE user_id = ? OR email = ? LIMIT 1");
$cStmt->bind_param("is", $userId, $email);
$cStmt->execute();
$counsellorId = (int)($cStmt->get_result()->fetch_assoc()['counsellor_id'] ?? 0);
$cStmt->close();

// Handle appointment status and session note updates
$msg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && $counsellorId > 0) {
    $apptId = (int)($_POST['appointment_id'] ?? 0);
    $status = $_POST['status'] ?? 'Pending';
    $notes = trim($_POST['counsellor_notes'] ?? '');
    if (in_array($status, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true) && $apptId > 0) {
        $upd = $conn->prepare("UPDATE appointments SET status = ?, counsellor_notes = ? WHERE appointment_id = ? AND counsellor_id = ?");
        $upd->bind_param("ssii", $status, $notes, $apptId, $counsellorId);
        if ($upd->execute()) {
            $msg = "Appointment updated successfully.";
        }
        $upd->close();
    }
}

// Fetch appointments assigned to this counsellor along with student contact info
$appointments = [];
if ($counsellorId > 0) {
    $stmt = $conn->prepare(
        "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status, a.reason, a.counsellor_notes,
                u.full_name AS student_name, u.email AS student_email, u.phone AS student_phone
         FROM appointments a
         JOIN users u ON a.user_id = u.user_id
         WHERE a.counsellor_id = ?
         ORDER BY a.appointment_date DESC, a.appointment_time DESC"
    );
    $stmt->bind_param("i", $counsellorId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $appointments[] = $r;
    }
    $stmt->close();
}

// Close database connection
$conn->close();

// Sidebar navigation items for the counsellor portal
$cNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'appointments.php' => ['label' => 'Appointments', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 11h8M8 15h5"/>'],
    'students.php' => ['label' => 'Student Assessments', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];

// Render staff header and active navigation highlight
renderStaffHeader("Counsellor Portal", "Manage Appointments", "appointments.php", $userName, $cNav, "02");
?>
<style>
    /* Inline status and notes update controls */
    .inline-form { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .inline-form select, .inline-form input[type="text"] {
        padding: 7px 10px; border: 1px solid #c6d9e7; border-radius: 8px; font-size: 12px; color: #294c68;
    }
    .btn-upd {
        background: #285d82; color: white; border: none; padding: 7px 13px; border-radius: 8px;
        font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .btn-upd:hover { background: #173e5c; }
</style>

<!-- Page heading and description -->
<h1 class="page-title">Manage Appointments</h1>
<p class="page-description">Confirm requests, record private session notes, and mark sessions completed.</p>

<!-- Update confirmation banner -->
<?php if ($msg !== ""): ?><div class="msg-ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

<!-- Assigned appointments table card -->
<div class="card">
    <?php if (empty($appointments)): ?>
        <p style="font-size:13px;color:#7e95a8;">No appointments assigned yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Student</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Update Status & Session Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $ap): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($ap['appointment_date']); ?></strong><br><?php echo date("h:i A", strtotime($ap['appointment_time'])); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($ap['student_name']); ?></strong><br>
                                <span style="font-size:11px;color:#7e95a8;"><?php echo htmlspecialchars($ap['student_email']); ?><?php echo $ap['student_phone'] ? ' • ' . htmlspecialchars($ap['student_phone']) : ''; ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($ap['reason'] ?: '—'); ?></td>
                            <td><span class="badge badge-<?php echo htmlspecialchars($ap['status']); ?>"><?php echo htmlspecialchars($ap['status']); ?></span></td>
                            <td>
                                <!-- Per-row form to update status and counsellor notes -->
                                <form method="POST" action="appointments.php" class="inline-form">
                                    <input type="hidden" name="appointment_id" value="<?php echo (int)$ap['appointment_id']; ?>">
                                    <select name="status">
                                        <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo $ap['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="counsellor_notes" value="<?php echo htmlspecialchars($ap['counsellor_notes'] ?? ''); ?>" placeholder="Add session notes...">
                                    <button type="submit" class="btn-upd">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
// Render staff layout footer and closing tags
renderStaffFooter();
?>