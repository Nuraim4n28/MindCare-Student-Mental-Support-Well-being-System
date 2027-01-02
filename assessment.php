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

// Initialize assessment state variables
$error = "";
$submitted = false;
$totalScore = 0;
$assessmentLevel = "";

// Handle assessment form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validate all 20 answers (0 to 4) and calculate total score
    for ($i = 1; $i <= 20; $i++) {
        $answer = $_POST["q" . $i] ?? null;
        if ($answer === null || !in_array((string)$answer, ["0", "1", "2", "3", "4"], true)) {
            $error = "Please answer all 20 questions before submitting.";
            break;
        }
        $totalScore += (int)$answer;
    }

    // Proceed if all questions were answered validly
    if ($error === "") {
        // Categorize stress level based on total score
        if ($totalScore <= 26) {
            $assessmentLevel = "Lower";
        } elseif ($totalScore <= 53) {
            $assessmentLevel = "Moderate";
        } else {
            $assessmentLevel = "Higher";
        }

        // Save assessment result into database using a prepared statement
        try {
            $assessmentDate = date("Y-m-d");
            $stmt = $conn->prepare("INSERT INTO assessments (user_id, assessment_date, score, result) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isis", $userId, $assessmentDate, $totalScore, $assessmentLevel);

            if ($stmt->execute()) {
                // Store result in session for Post-Redirect-Get (PRG) pattern
                $_SESSION['assessmentSuccess'] = [
                    'score' => $totalScore,
                    'level' => $assessmentLevel
                ];
                $stmt->close();
                $conn->close();
                header("Location: assessment.php");
                exit();
            } else {
                $error = "Unable to save your assessment. Please try again.";
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            error_log("Assessment Error: " . $e->getMessage());
            $error = "Something went wrong while saving your assessment.";
        }
    }
}

// Retrieve and clear flash result after successful submission redirect
if (isset($_SESSION['assessmentSuccess'])) {
    $submitted = true;
    $totalScore = $_SESSION['assessmentSuccess']['score'];
    $assessmentLevel = $_SESSION['assessmentSuccess']['level'];
    unset($_SESSION['assessmentSuccess']);
}

// Close database connection
$conn->close();

// Define the 20 self-assessment questions
$questions = [
    1 => "I felt overwhelmed by my academic workload.",
    2 => "I found it difficult to relax or switch off.",
    3 => "Worry affected my ability to concentrate.",
    4 => "Stress disrupted my sleep.",
    5 => "I felt unable to manage everyday tasks.",
    6 => "I felt anxious about my academic performance.",
    7 => "I felt frustrated when facing difficult assignments.",
    8 => "I found it difficult to control my emotions.",
    9 => "I felt mentally exhausted.",
    10 => "I worried about my future.",
    11 => "I had difficulty falling asleep.",
    12 => "I felt tired even after getting enough sleep.",
    13 => "I experienced headaches or body tension when stressed.",
    14 => "I found it difficult to maintain a healthy daily routine.",
    15 => "I had difficulty finding time to rest.",
    16 => "I felt pressured by expectations from others.",
    17 => "I found it difficult to balance studies and personal life.",
    18 => "I felt lonely even when surrounded by people.",
    19 => "I avoided social activities because I felt overwhelmed.",
    20 => "I found it difficult to ask others for help when needed."
];

// Scale labels mapped to numeric values (0-4)
$labels = [0 => "Not at all", 1 => "Rarely", 2 => "Sometimes", 3 => "Often", 4 => "Very often"];

// Section headings keyed by the starting question number of each part
$parts = [
    1  => "Part 1: Academic Stress",
    6  => "Part 2: Emotional Wellbeing",
    11 => "Part 3: Sleep and Physical Wellbeing",
    16 => "Part 4: Social and Daily Life"
];

// Render the shared student header and sidebar/navigation
renderStudentHeader("Self-Assessment", "assessment.php", $studentName, "05");
?>
<style>
    /* =========================================
       LAYOUT & MAIN CARDS
    ========================================= */
    .assessment-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; align-items: start; }
    .assessment-card, .info-card {
        background: white; border: 1px solid #e5eef5; border-radius: 18px; padding: 28px;
        box-shadow: 0 5px 18px rgba(40, 93, 130, 0.05);
    }
    .card-heading {
        display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px;
        margin-bottom: 20px; border-bottom: 1px solid #e8f1f8;
    }
    .card-heading h2 { font-size: 20px; color: #285d82; }
    .progress-text {
        background: #edf6fc; color: #285d82; padding: 6px 14px; border-radius: 20px;
        font-size: 12px; font-weight: 700;
    }
    .error-message {
        background: #fff0f0; color: #c0392b; border: 1px solid #f1caca;
        padding: 12px 15px; border-radius: 10px; font-size: 13px; margin-bottom: 18px;
    }

    /* =========================================
       QUESTIONNAIRE SECTIONS & OPTIONS
    ========================================= */
    .part-title {
        font-size: 16px; color: #285d82; margin: 22px 0 12px; padding: 10px 14px;
        background: #edf6fc; border-left: 4px solid #285d82; border-radius: 0 10px 10px 0;
    }
    .part-title:first-of-type { margin-top: 0; }
    .question {
        background: #f8fbfe; border: 1px solid #e5eff7; border-radius: 14px;
        padding: 18px 20px; margin-bottom: 16px; transition: .2s;
    }
    .question:hover { border-color: #b7d7ec; }
    .question h3 { font-size: 15px; color: #294c68; margin-bottom: 13px; line-height: 1.5; }
    .options { display: flex; flex-wrap: wrap; gap: 10px; }
    .options label {
        display: inline-flex; align-items: center; gap: 7px; background: white;
        border: 1px solid #cfe1ee; border-radius: 9px; padding: 8px 13px;
        font-size: 13px; color: #47657d; cursor: pointer; transition: .2s;
    }
    .options label:hover { background: #edf6fc; border-color: #285d82; }
    .options input[type="radio"] { accent-color: #285d82; }
    .card-footer {
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;
        gap: 15px; margin-top: 22px; padding-top: 18px; border-top: 1px solid #e8f1f8;
    }
    .privacy-text { font-size: 12px; color: #7a91a4; }
    .submit-btn {
        background: linear-gradient(120deg, #285d82, #5596bd); color: white; border: none;
        padding: 13px 26px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;
    }
    .submit-btn:hover { background: #173e5c; }

    /* =========================================
       RESULT SUMMARY & ACTION BUTTONS
    ========================================= */
    .result-box {
        text-align: center; background: #f4faff; border: 1px solid #d5e8f6;
        border-radius: 16px; padding: 34px 24px;
    }
    .result-box h2 { color: #285d82; font-size: 24px; margin-bottom: 10px; }
    .result-score { font-size: 46px; font-weight: 800; color: #285d82; margin: 12px 0; }
    .result-actions { display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; margin-top: 22px; }
    .btn-outline {
        display: inline-block; padding: 11px 20px; border-radius: 10px; border: 1px solid #285d82;
        color: #285d82; text-decoration: none; font-size: 13px; font-weight: 700;
    }
    .btn-solid {
        display: inline-block; padding: 11px 20px; border-radius: 10px; background: #285d82;
        color: white; text-decoration: none; font-size: 13px; font-weight: 700;
    }

    /* =========================================
       SIDEBAR INFO CARDS & RESPONSIVE
    ========================================= */
    .right-column { display: flex; flex-direction: column; gap: 20px; position: sticky; top: 95px; }
    .info-card h2 { font-size: 17px; color: #285d82; margin-bottom: 10px; }
    .info-card p, .info-card li { font-size: 13px; color: #71899c; line-height: 1.7; }
    .info-card ul { padding-left: 18px; margin-top: 8px; }
    @media (max-width: 980px) { .assessment-layout { grid-template-columns: 1fr; } .right-column { position: static; } }
</style>

<!-- Page title and intro -->
<h1 class="page-title">Self-Assessment</h1>
<p class="page-description">Take a moment to check in with how you have been feeling over the past two weeks.</p>

<div class="assessment-layout">
    <!-- Main assessment form or result card -->
    <section class="assessment-card">
        <div class="card-heading">
            <h2>Student Stress Check-In</h2>
            <span class="progress-text" id="progressText"><?php echo $submitted ? '20 of 20 answered' : '0 of 20 answered'; ?></span>
        </div>

        <!-- Display validation or database error message -->
        <?php if ($error !== ""): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($submitted): ?>
            <!-- Assessment completion summary -->
            <div class="result-box">
                <h2>Assessment Completed!</h2>
                <p>Your total stress score:</p>
                <div class="result-score"><?php echo (int)$totalScore; ?>/80</div>
                <p>Assessment Level: <strong><?php echo htmlspecialchars($assessmentLevel); ?> Stress</strong></p>
                <p style="margin-top:12px;font-size:13px;color:#526b7e;max-width:480px;margin-left:auto;margin-right:auto;line-height:1.7;">
                    <?php if ($assessmentLevel === "Higher"): ?>
                        Your responses indicate elevated stress. Consider booking a confidential session with a university counsellor.
                    <?php elseif ($assessmentLevel === "Moderate"): ?>
                        You are experiencing moderate stress. Exploring our wellness resources or speaking to a counsellor may help.
                    <?php else: ?>
                        Your stress level appears manageable. Keep maintaining healthy study and rest routines!
                    <?php endif; ?>
                </p>
                <div class="result-actions">
                    <a href="progress.php" class="btn-solid">View My Progress →</a>
                    <a href="counselling.php" class="btn-outline">Book Counselling</a>
                    <a href="assessment.php" class="btn-outline">Retake Check-In</a>
                </div>
            </div>
        <?php else: ?>
            <!-- 20-question stress self-assessment form -->
            <form method="POST" action="assessment.php" id="assessmentForm">
                <?php foreach ($questions as $num => $text): ?>
                    <?php if (isset($parts[$num])): ?>
                        <h3 class="part-title"><?php echo htmlspecialchars($parts[$num]); ?></h3>
                    <?php endif; ?>
                    <div class="question">
                        <h3><?php echo $num . ". " . htmlspecialchars($text); ?></h3>
                        <div class="options">
                            <?php foreach ($labels as $val => $lbl): ?>
                                <label>
                                    <input type="radio" name="q<?php echo $num; ?>" value="<?php echo $val; ?>" <?php echo ($num === 1 && $val === 0) ? 'required' : ''; ?>>
                                    <?php echo htmlspecialchars($lbl); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="card-footer">
                    <p class="privacy-text">🔒 Your responses are strictly private and saved to your progress log.</p>
                    <button type="submit" class="submit-btn">Submit Assessment →</button>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <!-- Sticky sidebar with scoring guide and support notice -->
    <aside class="right-column">
        <div class="info-card">
            <h2>Instructions</h2>
            <p>Think about the past two weeks. Select one response that best reflects your experience for each of the 20 statements.</p>
            <ul>
                <li><strong>0 – 26:</strong> Lower Stress</li>
                <li><strong>27 – 53:</strong> Moderate Stress</li>
                <li><strong>54 – 80:</strong> Higher Stress</li>
            </ul>
        </div>
        <div class="info-card">
            <h2>Need Immediate Support?</h2>
            <p>This check-in is a self-reflection tool, not a clinical diagnosis. If you feel overwhelmed, please schedule a confidential counselling session.</p>
        </div>
    </aside>
</div>

<script>
// Live counter showing how many of the 20 questions have been answered
document.addEventListener("DOMContentLoaded", function() {
    const form = document.getElementById("assessmentForm");
    const progressText = document.getElementById("progressText");
    if (!form || !progressText) return;
    form.addEventListener("change", function() {
        let answered = 0;
        for (let i = 1; i <= 20; i++) {
            if (form.querySelector('input[name="q' + i + '"]:checked')) answered++;
        }
        progressText.textContent = answered + " of 20 answered";
    });
});
</script>
<?php
// Render the shared student footer and close layout tags
renderStudentFooter();
?>