
<?php
session_start();

if (
    !isset($_SESSION['mindcareLoggedIn']) ||
    $_SESSION['mindcareLoggedIn'] !== true ||
    !isset($_SESSION['user_id'])
) {
    header("Location: login.php");
    exit();
}

require_once "db.php";

$studentName = $_SESSION['mindcareName'] ?? 'Student';
$userId = (int) $_SESSION['user_id'];

$error = "";
$submitted = false;
$totalScore = 0;
$assessmentLevel = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    for ($i = 1; $i <= 20; $i++) {

        $answer = $_POST["q" . $i] ?? null;

        if (
            $answer === null ||
            !in_array((string)$answer, ["0", "1", "2", "3", "4"], true)
        ) {
            $error = "Please answer all 20 questions before submitting.";
            break;
        }

        $totalScore += (int)$answer;
    }

    if ($error === "") {

        if ($totalScore <= 26) {
            $assessmentLevel = "Lower";
        } elseif ($totalScore <= 53) {
            $assessmentLevel = "Moderate";
        } else {
            $assessmentLevel = "Higher";
        }

        try {

            $assessmentDate = date("Y-m-d");

            $stmt = $conn->prepare(
                "INSERT INTO assessments
                (user_id, assessment_date, score, result)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isis",
                $userId,
                $assessmentDate,
                $totalScore,
                $assessmentLevel
            );

            if ($stmt->execute()) {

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

if (isset($_SESSION['assessmentSuccess'])) {

    $submitted = true;

    $totalScore = $_SESSION['assessmentSuccess']['score'];
    $assessmentLevel = $_SESSION['assessmentSuccess']['level'];

    unset($_SESSION['assessmentSuccess']);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Self-Assessment</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #ffffff;
            color: #292929;
        }

        header {
            min-height: 92px;
            background: #ffffff;
            border-bottom: 1px solid #d6d6d6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 4%;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            flex-shrink: 0;
        }

        .logo img {
            width: 190px;
            height: auto;
            max-height: 65px;
            object-fit: contain;
            display: block;
            transition: 0.3s ease;
        }

        .logo:hover img {
            transform: scale(1.03);
        }

        .top-nav {
            display: flex;
            align-items: center;
            gap: 35px;
        }

        .top-nav a {
            text-decoration: none;
            color: #333333;
            font-size: 16px;
            font-weight: 500;
            transition: 0.3s;
        }

        .top-nav a:hover {
            color: #285d82;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .profile-icon {
            width: 40px;
            height: 40px;
            background: #eeeeee;
            border: 1px solid #bbbbbb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .layout {
            display: flex;
            min-height: calc(100vh - 92px);
        }

        .sidebar {
            width: 245px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            padding: 25px 18px;
            display: flex;
            flex-direction: column;
            border-right: 1px solid #e1ebf2;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 100;
        }

        .sidebar-title {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1.2px;
            color: #777777;
            margin-bottom: 25px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            color: #333333;
            padding: 15px 13px;
            margin-bottom: 7px;
            border-radius: 4px;
            font-size: 15px;
            transition: 0.25s;
        }

        .sidebar a svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        .sidebar a:hover {
            background: #e9e9e9;
        }

        .sidebar a.active {
            background: #e8e8e8;
            border: 1px solid #bdbdbd;
            font-weight: 700;
        }

        .sidebar-bottom {
            margin-top: auto;
            border-top: 1px solid #c5c5c5;
            padding-top: 20px;
            color: #777777;
            font-size: 13px;
            line-height: 1.7;
        }

        .main-content {
            flex: 1;
            padding: 35px 46px;
            min-width: 0;
            margin-left: 245px;
        }

        .breadcrumb {
            font-size: 13px;
            font-weight: 700;
            color: #777777;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .page-title {
            font-size: 38px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .page-description {
            color: #777777;
            font-size: 16px;
            margin-bottom: 28px;
        }

        .assessment-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 27px;
            align-items: start;
        }

        .assessment-card {
            background: #ffffff;
            border: 1px solid #c9c9c9;
            border-radius: 28px;
            padding: 25px 27px;
        }

        .card-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding-bottom: 22px;
            border-bottom: 1px solid #c9c9c9;
        }

        .card-heading h2 {
            font-size: 23px;
        }

        .progress-text {
            font-size: 13px;
            color: #777777;
            white-space: nowrap;
        }

        .question {
            padding: 21px 0;
            border-bottom: 1px solid #dedede;
        }

        .question h3 {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 15px;
        }

        .options {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
        }

        .options label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            cursor: pointer;
            padding: 3px 0;
        }

        .options input {
            width: 19px;
            height: 19px;
            accent-color: #285d82;
            cursor: pointer;
            flex-shrink: 0;
        }

        .options label:focus-within {
            outline: 2px solid #285d82;
            outline-offset: 4px;
            border-radius: 3px;
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 23px;
        }

        .privacy-text {
            color: #777777;
            font-size: 14px;
        }

        .submit-btn {
            background: #333333;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 4px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .submit-btn:hover {
            background: #285d82;
        }

        .right-column {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .info-card {
            border: 1px solid #c9c9c9;
            border-radius: 3px;
            padding: 25px 27px;
            background: #ffffff;
        }

        .info-card h2 {
            font-size: 23px;
            margin-bottom: 18px;
        }

        .info-card p {
            color: #444444;
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 18px;
        }

        .info-card .muted {
            color: #777777;
        }

        .info-card .small-text {
            font-size: 13px;
            color: #777777;
            margin-bottom: 0;
        }

        .notice {
            background: #f3f3f3;
            border: 1px solid #e2e2e2;
            padding: 20px;
            display: flex;
            align-items: flex-start;
            gap: 13px;
        }

        .notice svg {
            width: 21px;
            height: 21px;
            flex-shrink: 0;
        }

        .notice p {
            font-size: 14px;
            line-height: 1.6;
            color: #777777;
        }

        #resultMessage {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: #f1f5f7;
            border: 1px solid #b9ccda;
            line-height: 1.6;
        }

        #resultMessage h3 {
            color: #285d82;
            margin-bottom: 8px;
        }

        .error-message {
            background: #fff0f0;
            color: #c0392b;
            border: 1px solid #f1caca;
            padding: 12px;
            border-radius: 6px;
            margin: 18px 0;
        }

        .result-link {
            display: inline-block;
            margin-top: 15px;
            text-decoration: none;
            text-align: center;
        }

        .sidebar-bottom a {
            display: block;
            margin-top: 12px;
            color: #285d82;
            text-decoration: none;
        }

        @media(max-width: 1100px) {
            .assessment-layout {
                grid-template-columns: 1fr;
            }

            .right-column {
                display: grid;
                grid-template-columns: 1fr 1fr;
            }
        }

        @media(max-width: 800px) {
            header {
                padding: 15px 5%;
                flex-wrap: wrap;
                gap: 18px;
            }

            .logo img {
                width: 165px;
            }

            .top-nav {
                gap: 15px;
                flex-wrap: wrap;
            }

            .top-nav a {
                font-size: 13px;
            }

            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 15px;
                flex-direction: row;
                flex-wrap: wrap;
                gap: 5px;
                position: relative;
                height: auto;
            }

            .sidebar-title,
            .sidebar-bottom {
                display: none;
            }

            .sidebar a {
                margin: 0;
                padding: 10px;
                font-size: 13px;
            }

            .main-content {
                padding: 25px 20px;
                margin-left: 0;
            }

            .page-title {
                font-size: 30px;
            }
        }

        @media(max-width: 550px) {
            .logo img {
                width: 145px;
            }

            .profile {
                display: none;
            }

            .options {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .right-column {
                display: flex;
            }

            .card-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .card-footer {
                align-items: stretch;
                flex-direction: column;
            }

            .submit-btn {
                width: 100%;
            }

            .assessment-card {
                padding: 20px 15px;
            }
        }
    </style>
</head>

<body>

<header>

    <a href="index.php" class="logo">
        <img src="gambar/logo.png" alt="MindCare Wellbeing System">
    </a>

    <nav class="top-nav">
        <a href="index.php">Home</a>
        <a href="assessment.php">Self-Assessment</a>
        <a href="resources.php">Resources</a>
        <a href="counselling.php">Counselling</a>
    </nav>

    <div class="profile">
        <div class="profile-icon">
            <?php echo htmlspecialchars(strtoupper(substr($studentName, 0, 1))); ?>
        </div>
        <span><?php echo htmlspecialchars($studentName); ?></span>
        <span>⌄</span>
    </div>

</header>

<div class="layout">

    <aside class="sidebar">

        <p class="sidebar-title">STUDENT WORKSPACE</p>

        <a href="dashboard.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7"/>
                <rect x="14" y="3" width="7" height="7"/>
                <rect x="3" y="14" width="7" height="7"/>
                <rect x="14" y="14" width="7" height="7"/>
            </svg>
            Dashboard
        </a>

        <a href="assessment.php" class="active">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="5" y="3" width="14" height="18" rx="2"/>
                <path d="M9 3V1h6v2M9 9h6M9 13h6M9 17h4"/>
            </svg>
            Self-Assessment
        </a>

        <a href="resources.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 5.5A3.5 3.5 0 0 1 6.5 4H12v16H6.5A3.5 3.5 0 0 0 3 21V5.5Z"/>
                <path d="M21 5.5A3.5 3.5 0 0 0 17.5 4H12v16h5.5A3.5 3.5 0 0 1 21 21V5.5Z"/>
            </svg>
            Wellness Resources
        </a>

        <a href="counselling.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="16" rx="2"/>
                <path d="M8 10h8M8 14h5M8 20v2"/>
            </svg>
            Counselling
        </a>

        <a href="progress.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 3v18h18"/>
                <path d="m7 14 4-4 4 3 6-8"/>
            </svg>
            My Progress
        </a>

        <a href="profile.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 21a8 8 0 0 1 16 0"/>
            </svg>
            My Profile
        </a>

        <div class="sidebar-bottom">
            <p><?php echo htmlspecialchars($studentName); ?></p>
            <p>MindCare Student Portal</p>
            <a href="logout.php">Sign Out</a>
        </div>

    </aside>

    <main class="main-content">

        <p class="breadcrumb">05 / MINDCARE</p>

        <h1 class="page-title">Self-Assessment</h1>

        <p class="page-description">
            Take a moment to check in with how you have been feeling.
        </p>

        <div class="assessment-layout">

            <section class="assessment-card">

                <div class="card-heading">
                    <h2>Student stress check-in</h2>
                    <span class="progress-text" id="progressText">
                        0 of 20 answered
                    </span>
                </div>

                <?php if ($error !== ""): ?>
                    <div class="error-message">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

               <?php if ($submitted): ?>

<div id="resultMessage" style="display:block;">
    <h2>Assessment Completed!</h2>

    <p>Your total score:</p>

    <h1><?php echo $totalScore; ?>/80</h1>

    <p>
        Assessment Level:
        <?php echo htmlspecialchars($assessmentLevel); ?>
    </p>
</div>

<?php else: ?>

                        <div class="card-footer">

                            <p class="privacy-text">
                                Your responses are private.
                            </p>

                            <button type="submit" class="submit-btn">
                                Submit
                            </button>

                        </div>

                    </form>
<form id="assessmentForm" method="POST" action="assessment.php">

    <div class="question">
        <h3>1. I felt overwhelmed by my academic workload.</h3>
        <div class="options">
            <label><input type="radio" name="q1" value="0" required> Not at all</label>
            <label><input type="radio" name="q1" value="1"> Rarely</label>
            <label><input type="radio" name="q1" value="2"> Sometimes</label>
            <label><input type="radio" name="q1" value="3"> Often</label>
            <label><input type="radio" name="q1" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>2. I found it difficult to relax or switch off.</h3>
        <div class="options">
            <label><input type="radio" name="q2" value="0" required> Not at all</label>
            <label><input type="radio" name="q2" value="1"> Rarely</label>
            <label><input type="radio" name="q2" value="2"> Sometimes</label>
            <label><input type="radio" name="q2" value="3"> Often</label>
            <label><input type="radio" name="q2" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>3. Worry affected my ability to concentrate.</h3>
        <div class="options">
            <label><input type="radio" name="q3" value="0" required> Not at all</label>
            <label><input type="radio" name="q3" value="1"> Rarely</label>
            <label><input type="radio" name="q3" value="2"> Sometimes</label>
            <label><input type="radio" name="q3" value="3"> Often</label>
            <label><input type="radio" name="q3" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>4. Stress disrupted my sleep.</h3>
        <div class="options">
            <label><input type="radio" name="q4" value="0" required> Not at all</label>
            <label><input type="radio" name="q4" value="1"> Rarely</label>
            <label><input type="radio" name="q4" value="2"> Sometimes</label>
            <label><input type="radio" name="q4" value="3"> Often</label>
            <label><input type="radio" name="q4" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>5. I felt unable to manage everyday tasks.</h3>
        <div class="options">
            <label><input type="radio" name="q5" value="0" required> Not at all</label>
            <label><input type="radio" name="q5" value="1"> Rarely</label>
            <label><input type="radio" name="q5" value="2"> Sometimes</label>
            <label><input type="radio" name="q5" value="3"> Often</label>
            <label><input type="radio" name="q5" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>6. I felt anxious about my academic performance.</h3>
        <div class="options">
            <label><input type="radio" name="q6" value="0" required> Not at all</label>
            <label><input type="radio" name="q6" value="1"> Rarely</label>
            <label><input type="radio" name="q6" value="2"> Sometimes</label>
            <label><input type="radio" name="q6" value="3"> Often</label>
            <label><input type="radio" name="q6" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>7. I felt frustrated when facing difficult assignments.</h3>
        <div class="options">
            <label><input type="radio" name="q7" value="0" required> Not at all</label>
            <label><input type="radio" name="q7" value="1"> Rarely</label>
            <label><input type="radio" name="q7" value="2"> Sometimes</label>
            <label><input type="radio" name="q7" value="3"> Often</label>
            <label><input type="radio" name="q7" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>8. I found it difficult to control my emotions.</h3>
        <div class="options">
            <label><input type="radio" name="q8" value="0" required> Not at all</label>
            <label><input type="radio" name="q8" value="1"> Rarely</label>
            <label><input type="radio" name="q8" value="2"> Sometimes</label>
            <label><input type="radio" name="q8" value="3"> Often</label>
            <label><input type="radio" name="q8" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>9. I felt mentally exhausted.</h3>
        <div class="options">
            <label><input type="radio" name="q9" value="0" required> Not at all</label>
            <label><input type="radio" name="q9" value="1"> Rarely</label>
            <label><input type="radio" name="q9" value="2"> Sometimes</label>
            <label><input type="radio" name="q9" value="3"> Often</label>
            <label><input type="radio" name="q9" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>10. I worried about my future.</h3>
        <div class="options">
            <label><input type="radio" name="q10" value="0" required> Not at all</label>
            <label><input type="radio" name="q10" value="1"> Rarely</label>
            <label><input type="radio" name="q10" value="2"> Sometimes</label>
            <label><input type="radio" name="q10" value="3"> Often</label>
            <label><input type="radio" name="q10" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>11. I had difficulty falling asleep.</h3>
        <div class="options">
            <label><input type="radio" name="q11" value="0" required> Not at all</label>
            <label><input type="radio" name="q11" value="1"> Rarely</label>
            <label><input type="radio" name="q11" value="2"> Sometimes</label>
            <label><input type="radio" name="q11" value="3"> Often</label>
            <label><input type="radio" name="q11" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>12. I felt tired even after getting enough sleep.</h3>
        <div class="options">
            <label><input type="radio" name="q12" value="0" required> Not at all</label>
            <label><input type="radio" name="q12" value="1"> Rarely</label>
            <label><input type="radio" name="q12" value="2"> Sometimes</label>
            <label><input type="radio" name="q12" value="3"> Often</label>
            <label><input type="radio" name="q12" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>13. I experienced headaches or body tension when stressed.</h3>
        <div class="options">
            <label><input type="radio" name="q13" value="0" required> Not at all</label>
            <label><input type="radio" name="q13" value="1"> Rarely</label>
            <label><input type="radio" name="q13" value="2"> Sometimes</label>
            <label><input type="radio" name="q13" value="3"> Often</label>
            <label><input type="radio" name="q13" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>14. I found it difficult to maintain a healthy daily routine.</h3>
        <div class="options">
            <label><input type="radio" name="q14" value="0" required> Not at all</label>
            <label><input type="radio" name="q14" value="1"> Rarely</label>
            <label><input type="radio" name="q14" value="2"> Sometimes</label>
            <label><input type="radio" name="q14" value="3"> Often</label>
            <label><input type="radio" name="q14" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>15. I had difficulty finding time to rest.</h3>
        <div class="options">
            <label><input type="radio" name="q15" value="0" required> Not at all</label>
            <label><input type="radio" name="q15" value="1"> Rarely</label>
            <label><input type="radio" name="q15" value="2"> Sometimes</label>
            <label><input type="radio" name="q15" value="3"> Often</label>
            <label><input type="radio" name="q15" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>16. I felt pressured by expectations from others.</h3>
        <div class="options">
            <label><input type="radio" name="q16" value="0" required> Not at all</label>
            <label><input type="radio" name="q16" value="1"> Rarely</label>
            <label><input type="radio" name="q16" value="2"> Sometimes</label>
            <label><input type="radio" name="q16" value="3"> Often</label>
            <label><input type="radio" name="q16" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>17. I found it difficult to balance studies and personal life.</h3>
        <div class="options">
            <label><input type="radio" name="q17" value="0" required> Not at all</label>
            <label><input type="radio" name="q17" value="1"> Rarely</label>
            <label><input type="radio" name="q17" value="2"> Sometimes</label>
            <label><input type="radio" name="q17" value="3"> Often</label>
            <label><input type="radio" name="q17" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>18. I felt lonely even when surrounded by people.</h3>
        <div class="options">
            <label><input type="radio" name="q18" value="0" required> Not at all</label>
            <label><input type="radio" name="q18" value="1"> Rarely</label>
            <label><input type="radio" name="q18" value="2"> Sometimes</label>
            <label><input type="radio" name="q18" value="3"> Often</label>
            <label><input type="radio" name="q18" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>19. I avoided social activities because I felt overwhelmed.</h3>
        <div class="options">
            <label><input type="radio" name="q19" value="0" required> Not at all</label>
            <label><input type="radio" name="q19" value="1"> Rarely</label>
            <label><input type="radio" name="q19" value="2"> Sometimes</label>
            <label><input type="radio" name="q19" value="3"> Often</label>
            <label><input type="radio" name="q19" value="4"> Very often</label>
        </div>
    </div>

    <div class="question">
        <h3>20. I found it difficult to ask others for help when needed.</h3>
        <div class="options">
            <label><input type="radio" name="q20" value="0" required> Not at all</label>
            <label><input type="radio" name="q20" value="1"> Rarely</label>
            <label><input type="radio" name="q20" value="2"> Sometimes</label>
            <label><input type="radio" name="q20" value="3"> Often</label>
            <label><input type="radio" name="q20" value="4"> Very often</label>
        </div>
    </div>

    <div class="card-footer">
        <p class="privacy-text">Your responses are private.</p>

        <button type="submit" class="submit-btn">
            Submit Assessment
        </button>
    </div>

</form>

                <?php endif; ?>

            </section>

            <aside class="right-column">

                <div class="info-card">

                    <h2>Instructions</h2>

                    <p>
                        Think about the past two weeks. Select one response for each statement.
                    </p>

                    <p class="muted">
                        There are no right or wrong answers. Choose what best reflects your experience.
                    </p>

                    <p class="small-text">
                        6 questions · About 2 minutes
                    </p>

                </div>

                <div class="notice">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5M12 7h.01"/>
                    </svg>

                    <p>
                        This check-in is a reflection tool, not a clinical diagnosis.
                    </p>

                </div>

            </aside>

        </div>

    </main>

</div>

<script>

const form = document.getElementById("assessmentForm");
const progressText = document.getElementById("progressText");

if (form && progressText) {

    function updateProgress() {

        let answered = 0;

        for (let i = 1; i <= 20; i++) {

            const answer = form.querySelector(
                'input[name="q' + i + '"]:checked'
            );

            if (answer) {
                answered++;
            }
        }

        progressText.textContent = answered + " of 20 answered";
    }

    form.addEventListener("change", updateProgress);

    updateProgress();
}

 </script>

</body>

</html>