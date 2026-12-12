<?php
session_start();
require_once "db.php";

if (
    !isset($_SESSION["mindcareLoggedIn"]) ||
    $_SESSION["mindcareLoggedIn"] !== true ||
    !isset($_SESSION["user_id"])
) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];

$userName = $_SESSION["mindcareName"]
    ?? $_SESSION["user_name"]
    ?? "Student";

$userInitial = strtoupper(substr($userName, 0, 1));

// Retrieve assessment history
$stmt = $conn->prepare(
    "SELECT assessment_date, score, result
     FROM assessments
     WHERE user_id = ?
     ORDER BY assessment_date DESC, assessment_id DESC"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

$history = [];

while ($row = $result->fetch_assoc()) {
    $history[] = $row;
}

$stmt->close();

$totalCheckins = count($history);

$latestScore = $totalCheckins > 0
    ? $history[0]["score"]
    : "--";

$latestLevel = $totalCheckins > 0
    ? $history[0]["result"]
    : "Not Available";

// Determine level badge colour
function getLevelClass($level) {

    $level = strtolower($level);

    if (strpos($level, "low") !== false) {
        return "low";
    }

    if (strpos($level, "high") !== false) {
        return "high";
    }

    return "moderate";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | My Progress</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #eff6fb;
            color: #294b65;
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
        }

        .logo {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 35px;
        }

        .logo a {
            display: block;
        }

        .logo img {
            width: 145px;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .sidebar-title {
            font-size: 11px;
            letter-spacing: 1.5px;
            color: #7590a5;
            font-weight: bold;
            margin: 0 5px 20px;
        }

        .sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            text-decoration: none;
            color: #47647c;
            font-size: 13px;
            font-weight: 600;
            border-radius: 10px;
            transition: .3s;
        }

        .sidebar nav a:hover {
            background: #e9f3fa;
            color: #286487;
        }

        .sidebar nav a.active {
            background: linear-gradient(135deg, #286487, #559cc0);
            color: white;
            box-shadow: 0 4px 10px rgba(40, 100, 135, .15);
        }

        .nav-icon {
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .help-box {
            border-top: 1px solid #dce8f1;
            padding: 18px 5px;
            font-size: 11px;
            line-height: 1.6;
            color: #698399;
        }

        .help-box strong {
            color: #286487;
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
        }

        .logout {
            display: block;
            padding: 10px 5px;
            color: #54718a;
            text-decoration: none;
            font-size: 12px;
        }

        .logout:hover {
            color: #d9534f;
        }

        .main-content {
            margin-left: 225px;
            width: calc(100% - 225px);
            min-height: 100vh;
        }

        .topbar {
            height: 70px;
            background: rgba(255, 255, 255, .9);
            border-bottom: 1px solid #dce8f1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
        }

        .breadcrumb {
            font-size: 12px;
            color: #7790a4;
        }

        .breadcrumb strong {
            color: #286487;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            font-weight: bold;
        }

        .user-circle {
            width: 35px;
            height: 35px;
            background: #dceefa;
            color: #286487;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 14px;
        }

        .content {
            padding: 35px 32px;
            max-width: 1250px;
            margin: auto;
        }

        .page-label {
            font-size: 12px;
            font-weight: bold;
            color: #7893a8;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .page-title {
            font-size: 30px;
            color: #285775;
            margin-bottom: 8px;
        }

        .page-description {
            color: #71899d;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .summary-card {
            background: white;
            border: 1px solid #dce8f1;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(40, 80, 110, .03);
        }

        .card-title {
            color: #71899d;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .card-value {
            color: #285775;
            font-size: 26px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .card-description {
            color: #8299aa;
            font-size: 11px;
        }

        .history-section {
            background: white;
            border: 1px solid #dce8f1;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            gap: 10px;
        }

        .section-header h2 {
            color: #285775;
            font-size: 19px;
        }

        .section-header span {
            font-size: 12px;
            color: #8299aa;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        thead {
            background: #edf5fa;
        }

        th {
            color: #496a82;
            font-size: 12px;
            text-align: left;
            padding: 15px;
        }

        td {
            padding: 17px 15px;
            border-bottom: 1px solid #e5edf3;
            color: #526e83;
            font-size: 13px;
        }

        tbody tr:hover {
            background: #f8fbfd;
        }

        .level {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .low {
            background: #e2f5eb;
            color: #267a4c;
        }

        .moderate {
            background: #fff2d9;
            color: #986719;
        }

        .high {
            background: #fde6e6;
            color: #b63c3c;
        }

        .note {
            background: #e5f2fa;
            border: 1px solid #d2e7f5;
            padding: 17px;
            border-radius: 12px;
            color: #52748c;
            font-size: 12px;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .button {
            display: inline-block;
            background: #286487;
            color: white;
            text-decoration: none;
            border: none;
            padding: 13px 25px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .button:hover {
            background: #194966;
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 35px 15px;
            color: #8299aa;
            font-size: 13px;
        }

        .empty-state div {
            font-size: 35px;
            margin-bottom: 12px;
        }

        footer {
            text-align: center;
            color: #8aa0b1;
            font-size: 11px;
            padding: 30px 10px;
            line-height: 1.7;
        }

        @media(max-width: 850px) {
            .sidebar {
                width: 190px;
            }

            .main-content {
                margin-left: 190px;
                width: calc(100% - 190px);
            }

            .summary-cards {
                grid-template-columns: 1fr;
            }

            .content {
                padding: 25px 20px;
            }
        }

        @media(max-width: 600px) {
            .sidebar {
                width: 65px;
                padding: 20px 8px;
            }

            .logo img {
                width: 45px;
            }

            .sidebar-title,
            .sidebar nav a span:not(.nav-icon),
            .help-box,
            .logout {
                display: none;
            }

            .sidebar nav a {
                justify-content: center;
                padding: 12px 5px;
            }

            .main-content {
                margin-left: 65px;
                width: calc(100% - 65px);
            }

            .topbar {
                padding: 0 15px;
            }

            .content {
                padding: 22px 14px;
            }

            .page-title {
                font-size: 25px;
            }

            .history-section {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">
            <a href="index.html">
                <img src="gambar/logo.png" alt="MindCare Wellbeing System">
            </a>
        </div>

        <p class="sidebar-title">STUDENT WELLBEING</p>

        <nav>
            <a href="dashboard.php">
                <span class="nav-icon">▦</span>
                <span>Dashboard</span>
            </a>

            <a href="assessment.php">
                <span class="nav-icon">▤</span>
                <span>Self-Assessment</span>
            </a>

            <a href="resources.php">
                <span class="nav-icon">▯</span>
                <span>Resources</span>
            </a>

            <a href="counselling.php">
                <span class="nav-icon">☏</span>
                <span>Counselling</span>
            </a>

            <a href="progress.php" class="active" aria-current="page">
                <span class="nav-icon">♧</span>
                <span>My Progress</span>
            </a>

            <a href="profile.php">
                <span class="nav-icon">♙</span>
                <span>My Profile</span>
            </a>
        </nav>

        <div class="sidebar-bottom">

            <div class="help-box">
                <strong>Need urgent help?</strong>
                Contact campus support or local emergency services if you need immediate assistance.
            </div>

            <a href="logout.php" class="logout">↪ Sign Out</a>

        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div class="breadcrumb">
                MindCare / <strong>Student Portal</strong>
            </div>

            <div class="user-info">
                <div class="user-circle">
                    <?= htmlspecialchars($userInitial) ?>
                </div>

                <span>
                    <?= htmlspecialchars($userName) ?>
                </span>
            </div>

        </header>

        <section class="content">

            <p class="page-label">11 / MINDCARE</p>

            <h1 class="page-title">My Progress</h1>

            <p class="page-description">
                Look back at your recent wellbeing check-ins.
            </p>

            <div class="summary-cards">

                <div class="summary-card">

    <p class="card-title">Latest Assessment</p>

    <h2 class="card-value">
        <?= $totalCheckins > 0
            ? htmlspecialchars($latestScore) . "/80"
            : "--/80" ?>
    </h2>

    <p class="card-description">
        Your latest assessment score.
    </p>

</div>

                <div class="summary-card">
                    <p class="card-title">Assessment Level</p>

                    <h2 class="card-value">
                        <?= htmlspecialchars($latestLevel) ?>
                    </h2>

                    <p class="card-description">
                        Based on your latest check-in.
                    </p>
                </div>

                <div class="summary-card">
                    <p class="card-title">Total Check-ins</p>

                    <h2 class="card-value">
                        <?= $totalCheckins ?>
                    </h2>

                    <p class="card-description">
                        Your completed assessments.
                    </p>
                </div>

            </div>

            <div class="history-section">

                <div class="section-header">
                    <h2>Assessment History</h2>

                    <span>
                        <?= $totalCheckins ?>
                        <?= $totalCheckins === 1 ? "assessment" : "assessments" ?>
                    </span>
                </div>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Score</th>
                                <th>Level</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($totalCheckins > 0): ?>

                                <?php foreach ($history as $item): ?>

                                    <tr>
                                        <td>
                                            <?= htmlspecialchars(
                                                date("d M Y", strtotime($item["assessment_date"]))
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($item["score"]) ?>/80
                                        </td>

                                        <td>
                                            <span class="level <?= getLevelClass($item["result"]) ?>">
                                                <?= htmlspecialchars($item["result"]) ?> reported stress
                                            </span>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <?php if ($totalCheckins === 0): ?>

                    <div class="empty-state">
                        <div>📊</div>
                        <p>No assessment history yet.</p>
                        <p>Complete your first self-assessment to track your progress.</p>
                    </div>

                <?php endif; ?>

            </div>

            <div class="note">
                <strong>💙 Remember</strong><br>
                Your assessment scores are a reflection of how you felt at the time.
                They are not a medical diagnosis. Small steps towards better wellbeing matter.
            </div>

            <a href="assessment.php" class="button">
                📝 Take Assessment
            </a>

        </section>

        <footer>
            © 2026 MindCare. All Rights Reserved.<br>
            Your wellbeing matters. Take care of your mind.
        </footer>

    </main>

</div>

</body>
</html>