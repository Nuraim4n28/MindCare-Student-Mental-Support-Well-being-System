<?php
// Start session and enforce student-only access
session_start();
require_once "auth.php";
requireRole(['student'], "login.php");

// Load database connection and shared student layout components
require_once "db.php";
require_once "includes/student_layout.php";

// Retrieve logged-in student details from session
$studentName = $_SESSION["mindcareName"] ?? "Student";
$studentId = (int) $_SESSION["user_id"];

// Initialize feedback state variables
$error = "";
$success = false;

// Fetch all currently available counsellors for the booking dropdown
$counsellors = [];
$cQuery = $conn->query("SELECT counsellor_id, full_name, specialty, room_location FROM counsellors WHERE is_available = 1 ORDER BY counsellor_id ASC");
while ($cRow = $cQuery->fetch_assoc()) {
    $counsellors[] = $cRow;
}

// Whitelist of allowed counselling time slots
$allowedTimes = [
    "09:00 AM", "10:00 AM", "11:00 AM", "12:00 PM",
    "02:00 PM", "03:00 PM", "04:00 PM"
];

// Handle counselling booking form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $counsellorId = (int) ($_POST["counsellor_id"] ?? 0);
    $date = $_POST["date"] ?? "";
    $time = $_POST["time"] ?? "";
    $reason = trim($_POST["reason"] ?? "");

    // Validate required fields and allowed time slot
    if ($counsellorId <= 0 || !in_array($time, $allowedTimes, true) || $date === "") {
        $error = "Please complete all required fields.";
    // Ensure the selected date is a valid Y-m-d date and not in the past
    } elseif (
        !DateTime::createFromFormat('!Y-m-d', $date) ||
        DateTime::createFromFormat('!Y-m-d', $date)->format('Y-m-d') !== $date ||
        $date < date("Y-m-d")
    ) {
        $error = "Please select a valid upcoming date.";
    } else {
        // Verify that the selected counsellor exists and is available
        $findCounsellor = $conn->prepare("SELECT full_name FROM counsellors WHERE counsellor_id = ? AND is_available = 1");
        $findCounsellor->bind_param("i", $counsellorId);
        $findCounsellor->execute();
        $res = $findCounsellor->get_result();

        if ($res->num_rows === 0) {
            $error = "Selected counsellor is not available.";
        } else {
            // Convert 12-hour display time to MySQL TIME format (HH:MM:SS)
            $timeObject = DateTime::createFromFormat('h:i A', $time);
            $mysqlTime = $timeObject->format('H:i:s');

            // Prevent double-booking the same counsellor, date, and time slot
            $dupCheck = $conn->prepare("SELECT appointment_id FROM appointments WHERE counsellor_id = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('Pending', 'Confirmed')");
            $dupCheck->bind_param("iss", $counsellorId, $date, $mysqlTime);
            $dupCheck->execute();
            $dupCheck->store_result();

            if ($dupCheck->num_rows > 0) {
                $error = "That time slot is already booked with this counsellor. Please choose another time.";
            } else {
                // Insert new appointment request with default Pending status
                $status = "Pending";
                $insert = $conn->prepare(
                    "INSERT INTO appointments (user_id, counsellor_id, appointment_date, appointment_time, status, reason)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $insert->bind_param("iissss", $studentId, $counsellorId, $date, $mysqlTime, $status, $reason);
                if ($insert->execute()) {
                    $success = true;
                } else {
                    $error = "Unable to submit your booking. Please try again.";
                }
                $insert->close();
            }
            $dupCheck->close();
        }
        $findCounsellor->close();
    }
}

// Fetch the student's appointment history joined with counsellor details
$myAppointments = [];
$apStmt = $conn->prepare(
    "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status, a.reason, a.counsellor_notes,
            c.full_name AS counsellor_name, c.room_location
     FROM appointments a
     JOIN counsellors c ON a.counsellor_id = c.counsellor_id
     WHERE a.user_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);
$apStmt->bind_param("i", $studentId);
$apStmt->execute();
$apRes = $apStmt->get_result();
while ($r = $apRes->fetch_assoc()) {
    $myAppointments[] = $r;
}
$apStmt->close();

// Close database connection
$conn->close();

// Render the shared student header and navigation
renderStudentHeader("Counselling", "counselling.php", $studentName, "08");
?>
<style>
    /* =========================================
       BOOKING LAYOUT & CARDS
    ========================================= */
    .booking-layout { display: grid; grid-template-columns: 1.3fr 1fr; gap: 25px; align-items: start; margin-bottom: 32px; }
    .card {
        background: white; border: 1px solid #e5eef5; border-radius: 18px; padding: 28px;
        box-shadow: 0 5px 18px rgba(40, 93, 130, 0.05);
    }
    .card h2 { font-size: 20px; color: #285d82; margin-bottom: 8px; }
    .card-description { font-size: 13px; color: #7e95a8; margin-bottom: 22px; line-height: 1.6; }

    /* Feedback alert banners */
    .message { padding: 12px 15px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; }
    .error-message { background: #fff0f0; color: #c0392b; border: 1px solid #f1caca; }
    .success-message { background: #eafaf1; color: #1e7e34; border: 1px solid #c3e6cb; }

    /* =========================================
       BOOKING FORM CONTROLS
    ========================================= */
    .form-group { margin-bottom: 18px; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
    label { display: block; font-size: 13px; font-weight: 700; color: #294c68; margin-bottom: 8px; }
    select, input, textarea {
        width: 100%; padding: 11px 13px; border: 1px solid #c6d9e7; border-radius: 10px;
        font-size: 14px; color: #294c68; background: #fbfdff;
    }
    textarea { min-height: 100px; resize: vertical; }
    select:focus, input:focus, textarea:focus { outline: none; border-color: #285d82; box-shadow: 0 0 0 3px rgba(40,93,130,0.12); }
    .submit-btn {
        background: linear-gradient(120deg, #285d82, #5596bd); color: white; border: none;
        padding: 13px 24px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; width: 100%;
    }
    .submit-btn:hover { background: #173e5c; }

    /* =========================================
       INFORMATION STEPS LIST
    ========================================= */
    .step-list { list-style: none; display: flex; flex-direction: column; gap: 14px; margin-top: 12px; }
    .step-list li {
        background: #f5faff; border: 1px solid #e1edf5; border-radius: 12px; padding: 14px 16px;
        font-size: 13px; color: #5b758a; line-height: 1.6;
    }
    .step-list strong { color: #285d82; display: block; margin-bottom: 3px; }

    /* =========================================
       APPOINTMENT HISTORY TABLE & STATUS BADGES
    ========================================= */
    .appt-table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    .appt-table th, .appt-table td { text-align: left; padding: 13px 12px; border-bottom: 1px solid #eaf1f7; font-size: 13px; }
    .appt-table th { color: #285d82; background: #f5faff; font-weight: 700; }
    .badge { padding: 4px 11px; border-radius: 20px; font-size: 11px; font-weight: 700; display: inline-block; }
    .badge-Pending { background: #fff4e5; color: #b26a00; }
    .badge-Confirmed { background: #e6f4ea; color: #1e7e34; }
    .badge-Completed { background: #e8f1fb; color: #285d82; }
    .badge-Cancelled { background: #fdecea; color: #c0392b; }

    /* =========================================
       RESPONSIVE BREAKPOINTS
    ========================================= */
    @media (max-width: 950px) { .booking-layout { grid-template-columns: 1fr; } .form-row { grid-template-columns: 1fr; } }
</style>

<!-- Page title and description -->
<h1 class="page-title">Counselling</h1>
<p class="page-description">Schedule a confidential one-on-one session with a university counsellor.</p>

<!-- Booking form and expectations info panel -->
<div class="booking-layout">
    <div class="card">
        <h2>Book a Private Session</h2>
        <p class="card-description">Select your preferred counsellor, date, and available time slot.</p>

        <!-- Display error or success feedback after form submission -->
        <?php if ($error !== ""): ?>
            <div class="message error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="message success-message">
                Your counselling request has been submitted! Your counsellor will review and confirm your slot shortly.
            </div>
        <?php endif; ?>

        <!-- Counselling session request form -->
        <form method="POST" action="counselling.php">
            <div class="form-group">
                <label for="counsellor_id">Counsellor</label>
                <select id="counsellor_id" name="counsellor_id" required>
                    <option value="">Select a counsellor</option>
                    <?php foreach ($counsellors as $c): ?>
                        <option value="<?php echo (int)$c['counsellor_id']; ?>">
                            <?php echo htmlspecialchars($c['full_name'] . " — " . $c['specialty']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="date">Preferred Date</label>
                    <input type="date" id="date" name="date" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="time">Preferred Time</label>
                    <select id="time" name="time" required>
                        <option value="">Select a time slot</option>
                        <?php foreach ($allowedTimes as $t): ?>
                            <option value="<?php echo htmlspecialchars($t); ?>"><?php echo htmlspecialchars($t); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="reason">What would you like to talk about? (Optional)</label>
                <textarea id="reason" name="reason" placeholder="Share any context or topics you would like support with..."></textarea>
            </div>

            <button type="submit" class="submit-btn">Confirm Session Request →</button>
        </form>
    </div>

    <!-- Side panel explaining confidentiality and confirmation process -->
    <div class="card">
        <h2>What to Expect</h2>
        <p class="card-description">Your comfort and confidentiality come first.</p>
        <ul class="step-list">
            <li><strong>1. Confidential Environment</strong>All sessions are held privately with certified campus counsellors.</li>
            <li><strong>2. Slot Confirmation</strong>Once submitted, your status starts as <em>Pending</em> and updates to <em>Confirmed</em> upon counsellor approval.</li>
            <li><strong>3. Supportive Guidance</strong>Discuss academic pressure, stress, sleep, or personal wellbeing at your own pace.</li>
        </ul>
    </div>
</div>

<!-- Student's past and upcoming counselling appointment history -->
<div class="card">
    <h2>My Appointment History</h2>
    <?php if (empty($myAppointments)): ?>
        <p class="card-description" style="margin-bottom:0;">You have not booked any counselling sessions yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="appt-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Counsellor</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Counsellor Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myAppointments as $ap): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ap['appointment_date']); ?></td>
                            <td><?php echo date("h:i A", strtotime($ap['appointment_time'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($ap['counsellor_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($ap['room_location']); ?></td>
                            <td><span class="badge badge-<?php echo htmlspecialchars($ap['status']); ?>"><?php echo htmlspecialchars($ap['status']); ?></span></td>
                            <td><?php echo $ap['counsellor_notes'] ? htmlspecialchars($ap['counsellor_notes']) : '<span style="color:#9aabba;">—</span>'; ?></td>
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