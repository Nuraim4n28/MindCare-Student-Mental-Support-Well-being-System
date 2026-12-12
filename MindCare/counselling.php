<?php
session_start();

require_once __DIR__ . "/db.php";

if (
    !isset($_SESSION["mindcareLoggedIn"]) ||
    $_SESSION["mindcareLoggedIn"] !== true
) {
    header("Location: login.php");
    exit();
}

$studentName = $_SESSION["mindcareName"]
    ?? $_SESSION["user_name"]
    ?? "Student";

$studentId = $_SESSION["user_id"] ?? "";

$error = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $counsellor = trim($_POST["counsellor"] ?? "");
    $date = $_POST["date"] ?? "";
    $time = $_POST["time"] ?? "";
    $reason = trim($_POST["reason"] ?? "");

    $allowedCounsellors = [
        "Mr. MUHAMAD HAZRUL BIN MD ESA",
        "Mr. MUHAMMAD AZRI NAZMI BIN ILIES",
        "Ms. MUSLIHA BINTI YUSOFF",
        "Ms. EZA NUR FASYA BT KALIL",
        "Ms. MARSITAH BINTI ABU BAKAR"
    ];

    $allowedTimes = [
        "09:00 AM",
        "10:00 AM",
        "11:00 AM",
        "12:00 PM",
        "02:00 PM",
        "03:00 PM",
        "04:00 PM"
    ];

    if (!filter_var($studentId, FILTER_VALIDATE_INT)) {

        $error = "Student ID not found. Please login again.";

    } elseif (
        !in_array($counsellor, $allowedCounsellors, true) ||
        !in_array($time, $allowedTimes, true) ||
        $date === ""
    ) {

        $error = "Please complete all required fields.";

    } elseif (
        !DateTime::createFromFormat('!Y-m-d', $date) ||
        DateTime::createFromFormat('!Y-m-d', $date)->format('Y-m-d') !== $date ||
        $date < date("Y-m-d")
    ) {

        $error = "Please select a valid date.";

    } else {

        // Find counsellor ID
        $findCounsellor = $conn->prepare(
            "SELECT counsellor_id FROM counsellors WHERE full_name = ?"
        );

        $findCounsellor->bind_param("s", $counsellor);
        $findCounsellor->execute();

        $result = $findCounsellor->get_result();

        if ($result->num_rows === 0) {

            $error = "Counsellor not found in database.";

        } else {

            $counsellorData = $result->fetch_assoc();
            $counsellorId = (int)$counsellorData["counsellor_id"];

            // Convert time to MySQL TIME format
            $timeObject = DateTime::createFromFormat('h:i A', $time);
            $mysqlTime = $timeObject->format('H:i:s');

            $status = "Pending";

            // Insert booking into database
            $insert = $conn->prepare(
                "INSERT INTO appointments
                (user_id, counsellor_id, appointment_date,
                appointment_time, status, reason)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $insert->bind_param(
                "iissss",
                $studentId,
                $counsellorId,
                $date,
                $mysqlTime,
                $status,
                $reason
            );

            if ($insert->execute()) {

                $success = true;

                $_SESSION["mindcareCounsellingBooking"] = [
                    "user_id" => $studentId,
                    "student_name" => $studentName,
                    "counsellor" => $counsellor,
                    "date" => $date,
                    "time" => $time,
                    "reason" => $reason,
                    "status" => $status
                ];

            } else {

                error_log("Booking insert error: " . $insert->error);

                $error = "Booking failed. Please try again.";
            }

            $insert->close();
        }

        $findCounsellor->close();
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Counselling</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #eff6fb;
            color: #294b66;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 225px;
            background: #ffffff;
            border-right: 1px solid #dce8f1;
            padding: 25px 15px;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 20;
        }

        .logo {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 25px;
        }

        .logo a {
            display: block;
        }

        .logo img {
            width: 115px;
            height: auto;
            object-fit: contain;
            transition: .3s;
        }

        .logo img:hover {
            transform: scale(1.05);
        }

        .sidebar-title {
            font-size: 11px;
            letter-spacing: 1.5px;
            color: #7790a5;
            font-weight: bold;
            padding: 12px 5px 20px;
            border-bottom: 1px solid #dce8f1;
            margin-bottom: 20px;
        }

        .nav-links {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .nav-links a {
            text-decoration: none;
            color: #496780;
            padding: 12px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            font-weight: 600;
            transition: .3s;
        }

        .nav-links a:hover {
            background: #e7f2fa;
            color: #285d82;
        }

        .nav-links a.active {
            background: linear-gradient(135deg, #285d82, #5599bf);
            color: white;
            box-shadow: 0 4px 10px rgba(40, 93, 130, .18);
        }

        .nav-icon {
            width: 20px;
            text-align: center;
            font-size: 17px;
        }

        .sidebar-bottom {
            margin-top: auto;
            border-top: 1px solid #dce8f1;
            padding-top: 18px;
        }

        .sidebar-bottom h4 {
            font-size: 12px;
            margin-bottom: 8px;
            color: #285d82;
        }

        .sidebar-bottom p {
            font-size: 11px;
            line-height: 1.6;
            color: #71899c;
            margin-bottom: 25px;
        }

        .logout {
            display: inline-block;
            color: #496780;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
        }

        .main {
            margin-left: 225px;
            width: calc(100% - 225px);
            min-height: 100vh;
        }

        .topbar {
            height: 70px;
            background: rgba(255, 255, 255, .88);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-bottom: 1px solid #dce8f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 32px;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .breadcrumb {
            font-size: 12px;
            color: #7790a5;
        }

        .breadcrumb strong {
            color: #285d82;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 12px;
            font-weight: bold;
        }

        .user-circle {
            width: 34px;
            height: 34px;
            background: #dceefa;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #285d82;
            font-size: 14px;
        }

        .content {
            padding: 35px 32px;
            max-width: 1500px;
            margin: auto;
        }

        .page-label {
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #7891a5;
            margin-bottom: 8px;
        }

        .page-title {
            font-size: 32px;
            color: #285d82;
            margin-bottom: 8px;
        }

        .page-description {
            font-size: 14px;
            color: #71899c;
            margin-bottom: 30px;
        }

        .booking-layout {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(240px, .9fr);
            gap: 25px;
            align-items: start;
        }

        .booking-card {
            background: white;
            border: 1px solid #dce8f1;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 5px 18px rgba(40, 80, 110, .04);
        }

        .booking-card h2 {
            font-size: 21px;
            color: #285d82;
            margin-bottom: 8px;
        }

        .card-description {
            font-size: 13px;
            color: #8298a9;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #38566c;
            margin-bottom: 9px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #cbdce8;
            border-radius: 8px;
            background: #fbfdff;
            color: #294b66;
            font-size: 13px;
            outline: none;
            transition: .3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #5599bf;
            box-shadow: 0 0 0 3px rgba(85, 153, 191, .13);
        }

        .form-group textarea {
            min-height: 115px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .book-btn {
            background: linear-gradient(135deg, #285d82, #5599bf);
            color: white;
            border: none;
            border-radius: 9px;
            padding: 14px 25px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
            width: 100%;
        }

        .book-btn:hover {
            background: #173f5d;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 93, 130, .2);
        }

        .privacy-note {
            margin-top: 18px;
            font-size: 11px;
            color: #8298a9;
            line-height: 1.6;
        }

        .right-column {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .info-card {
            background: white;
            border: 1px solid #dce8f1;
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 5px 18px rgba(40, 80, 110, .04);
        }

        .info-card h3 {
            font-size: 17px;
            color: #285d82;
            margin-bottom: 18px;
        }

        .info-item {
            display: flex;
            gap: 12px;
            margin-bottom: 18px;
            align-items: flex-start;
        }

        .info-item:last-child {
            margin-bottom: 0;
        }

        .info-icon {
            background: #e8f3fb;
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
        }

        .info-item h4 {
            font-size: 12px;
            color: #38566c;
            margin-bottom: 5px;
        }

        .info-item p {
            font-size: 11px;
            line-height: 1.5;
            color: #8298a9;
        }

        .privacy-card {
            background: #e5f2fa;
            border: 1px solid #cfe5f3;
            padding: 20px;
            border-radius: 14px;
        }

        .privacy-card h3 {
            font-size: 14px;
            color: #285d82;
            margin-bottom: 8px;
        }

        .privacy-card p {
            font-size: 11px;
            color: #58768e;
            line-height: 1.7;
        }

        .message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .error-message {
            background: #fff0f0;
            color: #c0392b;
            border: 1px solid #f1caca;
        }

        .success-message {
            background: #e7f6ed;
            color: #236b40;
            border: 1px solid #b8dfc5;
        }

        .booking-result {
            background: #f5faff;
            border: 1px solid #dce8f1;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            line-height: 2;
            font-size: 13px;
        }

        footer {
            text-align: center;
            padding: 35px 15px;
            color: #8ba0b1;
            font-size: 10px;
            line-height: 1.6;
        }

        @media(max-width: 900px) {
            .booking-layout {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width: 650px) {
            .sidebar {
                width: 75px;
                padding: 20px 8px;
            }

            .logo img {
                width: 55px;
            }

            .sidebar-title {
                font-size: 8px;
                text-align: center;
                letter-spacing: 0;
            }

            .nav-links a {
                justify-content: center;
                padding: 13px 5px;
            }

            .nav-links a span:last-child {
                display: none;
            }

            .sidebar-bottom {
                display: none;
            }

            .main {
                margin-left: 75px;
                width: calc(100% - 75px);
            }

            .topbar {
                padding: 0 15px;
            }

            .content {
                padding: 25px 15px;
            }

            .page-title {
                font-size: 26px;
            }

            .booking-card {
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">
            <a href="index.html" title="Go to Home">
                <img src="gambar/logo.png" alt="MindCare Logo">
            </a>
        </div>

        <div class="sidebar-title">
            STUDENT WELLBEING
        </div>

        <nav class="nav-links">

            <a href="dashboard.php">
                <span class="nav-icon">▦</span>
                <span>Dashboard</span>
            </a>

            <a href="assessment.php">
                <span class="nav-icon">▤</span>
                <span>Self-Assessment</span>
            </a>

            <a href="resources.php">
                <span class="nav-icon">▣</span>
                <span>Resources</span>
            </a>

            <a href="counselling.php" class="active">
                <span class="nav-icon">☏</span>
                <span>Counselling</span>
            </a>

            <a href="progress.php">
                <span class="nav-icon">⌁</span>
                <span>My Progress</span>
            </a>

            <a href="profile.php">
                <span class="nav-icon">♙</span>
                <span>My Profile</span>
            </a>

        </nav>

        <div class="sidebar-bottom">
            <h4>Need urgent help?</h4>

            <p>
                Contact campus support or local emergency services if you need immediate assistance.
            </p>

            <a href="logout.php" class="logout">
                ↪ Sign Out
            </a>
        </div>

    </aside>

    <main class="main">

        <header class="topbar">

            <div class="breadcrumb">
                MindCare / <strong>Student Portal</strong>
            </div>

            <div class="user-info">
                <div class="user-circle">
                    <?php echo htmlspecialchars(strtoupper(substr($studentName, 0, 1))); ?>
                </div>

                <span><?php echo htmlspecialchars($studentName); ?></span>
            </div>

        </header>

        <section class="content">

            <p class="page-label">09 / MINDCARE</p>

            <h1 class="page-title">Counselling</h1>

            <p class="page-description">
                Choose a time to talk with a university counsellor.
            </p>

            <div class="booking-layout">

                <div class="booking-card">

                    <h2>Book a private session</h2>

                    <p class="card-description">
                        Your mental wellbeing matters. Schedule a private session with our university counsellors.
                    </p>

                    <?php if ($error !== ""): ?>

                        <div class="message error-message">
                            <?php echo htmlspecialchars($error); ?>
                        </div>

                    <?php endif; ?>

                    <?php if ($success): ?>

                        <div class="message success-message">
                            Your counselling request has been submitted successfully!
                        </div>

                        <div class="booking-result">

                            <strong>Booking Details</strong><br>

                            Student:
                            <?php echo htmlspecialchars($studentName); ?><br>

                            Counsellor:
                            <?php echo htmlspecialchars($counsellor); ?><br>

                            Date:
                            <?php echo htmlspecialchars($date); ?><br>

                            Time:
                            <?php echo htmlspecialchars($time); ?><br>

                            Reason:
                            <?php echo htmlspecialchars($reason ?: "Not specified"); ?><br>

                            Status:
                            <strong>Pending</strong>

                        </div>

                        <p class="privacy-note">
                            Your booking request has been saved for this session.
                        </p>

                        <a href="dashboard.php" class="logout">
                            Back to Dashboard
                        </a>

                    <?php else: ?>

                        <form id="bookingForm" method="POST" action="counselling.php">

                            <div class="form-group">

                                <label for="counsellor">Counsellor</label>

                                <select id="counsellor" name="counsellor" required>

                                    <option value="">Select a counsellor</option>

                                    <option value="Mr. MUHAMAD HAZRUL BIN MD ESA">
                                        Mr. MUHAMAD HAZRUL BIN MD ESA
                                    </option>

                                    <option value="Mr. MUHAMMAD AZRI NAZMI BIN ILIES">
                                        Mr. MUHAMMAD AZRI NAZMI BIN ILIES
                                    </option>

                                    <option value="Ms. MUSLIHA BINTI YUSOFF">
                                        Ms. MUSLIHA BINTI YUSOFF
                                    </option>

                                    <option value="Ms. EZA NUR FASYA BT KALIL">
                                        Ms. EZA NUR FASYA BT KALIL
                                    </option>

                                    <option value="Ms. MARSITAH BINTI ABU BAKAR">
                                        Ms. MARSITAH BINTI ABU BAKAR
                                    </option>

                                </select>

                            </div>

                            <div class="form-row">

                                <div class="form-group">

                                    <label for="date">Date</label>

                                    <input
                                        type="date"
                                        id="date"
                                        name="date"
                                        min="<?php echo date('Y-m-d'); ?>"
                                        required
                                    >

                                </div>

                                <div class="form-group">

                                    <label for="time">Time</label>

                                    <select id="time" name="time" required>

                                        <option value="">Select a time</option>
                                        <option value="09:00 AM">09:00 AM</option>
                                        <option value="10:00 AM">10:00 AM</option>
                                        <option value="11:00 AM">11:00 AM</option>
                                        <option value="12:00 PM">12:00 PM</option>
                                        <option value="02:00 PM">02:00 PM</option>
                                        <option value="03:00 PM">03:00 PM</option>
                                        <option value="04:00 PM">04:00 PM</option>

                                    </select>

                                </div>

                            </div>

                            <div class="form-group">

                                <label for="reason">
                                    Reason (Optional)
                                </label>

                                <textarea
                                    id="reason"
                                    name="reason"
                                    placeholder="Tell us what you would like support with..."
                                ></textarea>

                            </div>

                            <button type="submit" class="book-btn">
                                Book Session →
                            </button>

                            <p class="privacy-note">
                                🔒 Your booking details will only be shared with the counselling team.
                            </p>

                        </form>

                    <?php endif; ?>

                </div>

                <div class="right-column">

                    <div class="info-card">

                        <h3>Before your session</h3>

                        <div class="info-item">

                            <div class="info-icon">📅</div>

                            <div>
                                <h4>Choose your date</h4>
                                <p>
                                    Select a suitable date for your counselling session.
                                </p>
                            </div>

                        </div>

                        <div class="info-item">

                            <div class="info-icon">💬</div>

                            <div>
                                <h4>Share your thoughts</h4>
                                <p>
                                    Let your counsellor know how they can support you.
                                </p>
                            </div>

                        </div>

                        <div class="info-item">

                            <div class="info-icon">🤝</div>

                            <div>
                                <h4>Private conversation</h4>
                                <p>
                                    Your session is designed to provide a safe and supportive environment.
                                </p>
                            </div>

                        </div>

                    </div>

                    <div class="privacy-card">

                        <h3>💙 Your wellbeing matters</h3>

                        <p>
                            Asking for help is a sign of strength. You do not have to face everything alone. Take your first step towards better wellbeing today.
                        </p>

                    </div>

                    <div class="info-card">

                        <h3>Session information</h3>

                        <div class="info-item">

                            <div class="info-icon">⏱️</div>

                            <div>
                                <h4>Session duration</h4>
                                <p>Approximately 30–45 minutes.</p>
                            </div>

                        </div>

                        <div class="info-item">

                            <div class="info-icon">🔐</div>

                            <div>
                                <h4>Confidentiality</h4>
                                <p>Your information is treated privately.</p>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <footer>
                © 2026 MindCare. All Rights Reserved.
                <br>
                Your wellbeing matters. Take care of your mind.
            </footer>

        </section>

    </main>

</div>

</body>
</html>