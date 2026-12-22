<?php
session_start();
require_once "../auth.php";
requireRole(['counsellor'], "../login.php");
require_once "../db.php";
require_once "../includes/staff_layout.php";

$userName = $_SESSION['mindcareName'] ?? 'Counsellor';

$rows = [];
$q = $conn->query(
    "SELECT a.assessment_id, a.assessment_date, a.score, a.result, u.full_name, u.email
     FROM assessments a
     JOIN users u ON a.user_id = u.user_id
     ORDER BY a.assessment_date DESC, a.assessment_id DESC"
);
while ($r = $q->fetch_assoc()) {
    $rows[] = $r;
}
$conn->close();

$cNav = [
    'dashboard.php' => ['label' => 'Dashboard', 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'appointments.php' => ['label' => 'Appointments', 'svg' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 11h8M8 15h5"/>'],
    'students.php' => ['label' => 'Student Assessments', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
    'profile.php' => ['label' => 'Account & Password', 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>'],
];
renderStaffHeader("Counsellor Portal", "Student Assessments", "students.php", $userName, $cNav, "03");
?>
<h1 class="page-title">Student Wellbeing Check-Ins</h1>
<p class="page-description">Monitor student self-assessment scores to identify students who may benefit from outreach.</p>

<div class="card">
    <?php if (empty($rows)): ?>
        <p style="font-size:13px;color:#7e95a8;">No student assessments recorded yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Score (/80)</th>
                        <th>Stress Tier</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['assessment_date']); ?></td>
                            <td><strong><?php echo htmlspecialchars($r['full_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['email']); ?></td>
                            <td><strong><?php echo (int)$r['score']; ?></strong> / 80</td>
                            <td><span class="badge badge-<?php echo htmlspecialchars($r['result']); ?>"><?php echo htmlspecialchars($r['result']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php renderStaffFooter(); ?>
