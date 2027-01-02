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

// Fetch the student's most recent assessment record
$latestAssessment = null;
$stmt = $conn->prepare("SELECT score, result, assessment_date FROM assessments WHERE user_id = ? ORDER BY assessment_date DESC, assessment_id DESC LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$latestAssessment = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Count the total number of assessments completed by the student
$cntStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM assessments WHERE user_id = ?");
$cntStmt->bind_param("i", $userId);
$cntStmt->execute();
$totalAssessments = (int) $cntStmt->get_result()->fetch_assoc()['cnt'];
$cntStmt->close();

// Fetch the student's next upcoming Pending or Confirmed counselling appointment
$nextAppt = null;
$apStmt = $conn->prepare(
    "SELECT a.appointment_date, a.appointment_time, a.status, c.full_name AS counsellor_name, c.room_location
     FROM appointments a
     JOIN counsellors c ON a.counsellor_id = c.counsellor_id
     WHERE a.user_id = ? AND a.status IN ('Pending', 'Confirmed')
     ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 1"
);
$apStmt->bind_param("i", $userId);
$apStmt->execute();
$nextAppt = $apStmt->get_result()->fetch_assoc();
$apStmt->close();

// Close database connection after fetching all dashboard data
$conn->close();

// Render the shared student header and sidebar/navigation
renderStudentHeader("Dashboard", "dashboard.php", $studentName, "04");
?>
<style>
    /* =========================================
       HERO BANNER & SUMMARY STATS
    ========================================= */
    .hero-banner {
        background: linear-gradient(120deg, #285d82, #5596bd);
        color: white; border-radius: 20px; padding: 34px; margin-bottom: 30px;
        display: flex; justify-content: space-between; align-items: center; gap: 25px;
        box-shadow: 0 10px 25px rgba(40, 93, 130, 0.14);
    }
    .hero-banner h1 { font-size: 28px; margin-bottom: 10px; }
    .hero-banner p { font-size: 14px; line-height: 1.7; max-width: 580px; color: rgba(255,255,255,0.92); margin-bottom: 20px; }
    .hero-btn {
        display: inline-block; background: white; color: #285d82; text-decoration: none;
        padding: 12px 22px; border-radius: 10px; font-weight: 700; font-size: 13px; transition: .25s;
    }
    .hero-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(0,0,0,0.12); }
    .hero-stats { display: flex; gap: 14px; flex-wrap: wrap; }
    .hero-stat-card {
        background: rgba(255, 255, 255, 0.16); border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 15px; padding: 18px 22px; min-width: 145px; backdrop-filter: blur(8px);
    }
    .hero-stat-card .label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85; margin-bottom: 6px; }
    .hero-stat-card .val { font-size: 24px; font-weight: 700; }
    .hero-stat-card .sub { font-size: 12px; opacity: 0.9; margin-top: 4px; }

    /* =========================================
       QUICK ACTIONS GRID
    ========================================= */
    .section-heading { font-size: 20px; color: #285d82; margin-bottom: 16px; }
    .quick-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; margin-bottom: 30px; }
    .quick-card {
        background: white; border: 1px solid #e5eef5; border-radius: 16px; padding: 24px;
        text-decoration: none; color: inherit; box-shadow: 0 5px 18px rgba(40, 93, 130, 0.05);
        transition: .25s ease; display: flex; flex-direction: column; justify-content: space-between;
    }
    .quick-card:hover { transform: translateY(-4px); border-color: #285d82; box-shadow: 0 10px 24px rgba(40, 93, 130, 0.1); }
    .q-icon {
        width: 46px; height: 46px; border-radius: 12px; background: #edf6fc;
        display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 14px;
    }
    .quick-card h3 { font-size: 16px; color: #285d82; margin-bottom: 8px; }
    .quick-card p { font-size: 13px; color: #7c92a4; line-height: 1.6; margin-bottom: 14px; }
    .quick-card span { font-size: 12px; font-weight: 700; color: #285d82; }

    /* =========================================
       UPCOMING APPOINTMENT & REMINDER PANELS
    ========================================= */
    .info-row { display: grid; grid-template-columns: 1.2fr 1fr; gap: 22px; }
    .panel {
        background: white; border: 1px solid #e5eef5; border-radius: 16px; padding: 24px;
        box-shadow: 0 5px 18px rgba(40, 93, 130, 0.05);
    }
    .panel h3 { font-size: 17px; color: #285d82; margin-bottom: 10px; }
    .panel p { font-size: 13px; color: #71899c; line-height: 1.7; }
    .appt-pill {
        display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;
        background: #e6f4ea; color: #1e7e34; margin-bottom: 10px;
    }
    .appt-pill.Pending { background: #fff4e5; color: #b26a00; }

    /* =========================================
       RESPONSIVE BREAKPOINTS
    ========================================= */
    @media (max-width: 1100px) { .quick-grid { grid-template-columns: repeat(2, 1fr); } .hero-banner { flex-direction: column; align-items: flex-start; } }
    @media (max-width: 750px) { .quick-grid, .info-row { grid-template-columns: 1fr; } }
</style>

<!-- Welcome banner with latest score and total check-ins -->
<div class="hero-banner">
    <div>
        <h1>Welcome back, <?php echo htmlspecialchars($studentName); ?> 👋</h1>
        <p>Your wellbeing matters. Take a quiet moment to check in with how you are feeling today, explore self-care resources, or connect privately with a campus counsellor.</p>
        <a href="assessment.php" class="hero-btn">Start Stress Check-In →</a>
    </div>
    <div class="hero-stats">
        <div class="hero-stat-card">
            <div class="label">Latest Score</div>
            <div class="val"><?php echo $latestAssessment ? (int)$latestAssessment['score'] . '/80' : '--/80'; ?></div>
            <div class="sub"><?php echo $latestAssessment ? htmlspecialchars($latestAssessment['result'] . ' Stress') : 'No check-in yet'; ?></div>
        </div>
        <div class="hero-stat-card">
            <div class="label">Total Check-Ins</div>
            <div class="val"><?php echo $totalAssessments; ?></div>
            <div class="sub">Recorded sessions</div>
        </div>
    </div>
</div>

<!-- Quick navigation cards to core student features -->
<h2 class="section-heading">Quick Actions</h2>
<div class="quick-grid">
    <a href="assessment.php" class="quick-card">
        <div>
            <div class="q-icon">📝</div>
            <h3>Self-Assessment</h3>
            <p>Answer 20 quick questions to reflect on your current stress level.</p>
        </div>
        <span>Take Assessment →</span>
    </a>
    <a href="resources.php" class="quick-card">
        <div>
            <div class="q-icon">📚</div>
            <h3>Wellness Resources</h3>
            <p>Read practical guides on sleep, focus, and managing university stress.</p>
        </div>
        <span>Explore Guides →</span>
    </a>
    <a href="counselling.php" class="quick-card">
        <div>
            <div class="q-icon">💬</div>
            <h3>Book Counselling</h3>
            <p>Schedule a confidential 1-on-1 appointment with a campus counsellor.</p>
        </div>
        <span>Schedule Session →</span>
    </a>
    <a href="progress.php" class="quick-card">
        <div>
            <div class="q-icon">📊</div>
            <h3>My Progress</h3>
            <p>Review your assessment timeline and track your emotional wellbeing.</p>
        </div>
        <span>View Timeline →</span>
    </a>
</div>

<!-- Next counselling appointment and daily reminder panels -->
<div class="info-row">
    <div class="panel">
        <h3>Upcoming Counselling Session</h3>
        <?php if ($nextAppt): ?>
            <span class="appt-pill <?php echo htmlspecialchars($nextAppt['status']); ?>"><?php echo htmlspecialchars($nextAppt['status']); ?></span>
            <p><strong>Counsellor:</strong> <?php echo htmlspecialchars($nextAppt['counsellor_name']); ?></p>
            <p><strong>Date & Time:</strong> <?php echo htmlspecialchars($nextAppt['appointment_date']); ?> at <?php echo date("h:i A", strtotime($nextAppt['appointment_time'])); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($nextAppt['room_location']); ?></p>
        <?php else: ?>
            <p>You currently have no upcoming counselling appointments scheduled. Whenever you feel ready to talk, our counsellors are here to support you.</p>
        <?php endif; ?>
    </div>
    <div class="panel">
        <h3>Daily Wellbeing Reminder 💙</h3>
        <p>Progress is not always linear. Taking short breaks between study sessions, staying hydrated, and reaching out early when overwhelmed are healthy steps toward balance.</p>
    </div>
</div>
<?php
// Render the shared student footer and close layout tags
renderStudentFooter();
?>