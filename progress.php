<?php
// Start session and enforce student-only access
session_start();
require_once "auth.php";
requireRole(['student'], "login.php");

// Load database connection and shared student layout components
require_once "db.php";
require_once "includes/student_layout.php";

// Retrieve logged-in student details from session
$studentName = $_SESSION['mindcareName'] ?? 'Student';
$userId = (int) $_SESSION['user_id'];

// Fetch the student's self-assessment history ordered from newest to oldest
$history = [];
$stmt = $conn->prepare("SELECT assessment_id, assessment_date, score, result FROM assessments WHERE user_id = ? ORDER BY assessment_date DESC, assessment_id DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $history[] = $row;
}
$stmt->close();

// Close database connection
$conn->close();

// Render the shared student header and navigation
renderStudentHeader("My Progress", "progress.php", $studentName, "09");
?>
<style>
    /* =========================================
       SUMMARY BANNER
    ========================================= */
    .summary-strip {
        background: linear-gradient(120deg, #285d82, #5596bd); color: white;
        border-radius: 18px; padding: 26px 30px; margin-bottom: 26px;
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
    }
    .summary-strip h2 { font-size: 20px; margin-bottom: 6px; }
    .summary-strip p { font-size: 13px; opacity: 0.9; }

    /* =========================================
       HISTORY TABLE & SCORE BARS
    ========================================= */
    .card {
        background: white; border: 1px solid #e5eef5; border-radius: 18px; padding: 28px;
        box-shadow: 0 5px 18px rgba(40, 93, 130, 0.05);
    }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 14px 12px; border-bottom: 1px solid #eaf1f7; font-size: 14px; }
    th { color: #285d82; background: #f5faff; font-weight: 700; }
    .bar-bg { width: 100%; max-width: 220px; height: 10px; background: #e3eef6; border-radius: 20px; overflow: hidden; }
    .bar-fill { height: 100%; background: linear-gradient(90deg, #5596bd, #285d82); border-radius: 20px; }

    /* =========================================
       STRESS LEVEL STATUS PILLS
    ========================================= */
    .pill { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-block; }
    .pill-Lower { background: #e6f4ea; color: #1e7e34; }
    .pill-Moderate { background: #fff4e5; color: #b26a00; }
    .pill-Higher { background: #fdecea; color: #c0392b; }
</style>

<!-- Page title and description -->
<h1 class="page-title">My Progress</h1>
<p class="page-description">Review your self-assessment history and stress trend over time.</p>

<!-- Overview strip displaying total recorded check-ins -->
<div class="summary-strip">
    <div>
        <h2>Wellbeing Check-In Log</h2>
        <p>Each assessment is scored out of 80 across 20 stress and emotional reflection indicators.</p>
    </div>
    <div style="font-size:14px; font-weight:700; background:rgba(255,255,255,0.18); padding:10px 18px; border-radius:12px;">
        Total Entries: <?php echo count($history); ?>
    </div>
</div>

<!-- Assessment history table card -->
<div class="card">
    <?php if (empty($history)): ?>
        <!-- Empty state when no assessments exist yet -->
        <p style="font-size:14px;color:#718697;">No self-assessments recorded yet. <a href="assessment.php" style="color:#285d82;font-weight:700;">Take your first check-in →</a></p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Score (/80)</th>
                        <th>Visual Indicator</th>
                        <th>Stress Level</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item):
                        // Calculate percentage width for the score progress bar
                        $pct = min(100, round(((int)$item['score'] / 80) * 100));
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['assessment_date']); ?></td>
                            <td><strong><?php echo (int)$item['score']; ?></strong> / 80</td>
                            <td><div class="bar-bg"><div class="bar-fill" style="width:<?php echo $pct; ?>%;"></div></div></td>
                            <td><span class="pill pill-<?php echo htmlspecialchars($item['result']); ?>"><?php echo htmlspecialchars($item['result']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
// Render the shared student footer and close layout tags
renderStudentFooter();
?>