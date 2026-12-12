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

// Get latest assessment
$stmt = $conn->prepare(
    "SELECT score, result
     FROM assessments
     WHERE user_id = ?
     ORDER BY assessment_id DESC
     LIMIT 1"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

$latestScore = null;
$latestResult = "";

if ($row = $result->fetch_assoc()) {
    $latestScore = $row['score'];
    $latestResult = $row['result'];
}

$stmt->close();

// Count total assessments
$countStmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM assessments
     WHERE user_id = ?"
);

$countStmt->bind_param("i", $userId);
$countStmt->execute();

$countResult = $countStmt->get_result();
$countRow = $countResult->fetch_assoc();

$totalCheckins = (int) $countRow['total'];

$countStmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Student Dashboard</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #f0f6fb;
            color: #263d50;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .dashboard-layout {
            display: flex;
            min-height: 100vh;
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

        .sidebar-logo {
            padding: 0 5px 25px;
            border-bottom: 1px solid #dce7ef;
            margin-bottom: 25px;
        }

        .sidebar-logo a {
            display: inline-block;
        }

        .sidebar-logo img {
            width: 175px;
            max-height: 60px;
            object-fit: contain;
            display: block;
        }

        .sidebar-logo p {
            font-size: 10px;
            color: #6b899d;
            letter-spacing: 1.5px;
            margin-top: 7px;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 12px;
            border-radius: 10px;
            color: #526b7e;
            font-size: 14px;
            font-weight: 500;
            transition: .3s;
        }

        .sidebar-menu a:hover {
            background: #edf6fc;
            color: #285d82;
        }

        .sidebar-menu a.active {
            background: linear-gradient(120deg, #285d82, #5596bd);
            color: white;
            box-shadow: 0 5px 12px rgba(40, 93, 130, .15);
        }

        .menu-icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .help-box {
            border-top: 1px solid #dce7ef;
            padding: 20px 5px;
            margin-bottom: 10px;
        }

        .help-box h4 {
            font-size: 13px;
            color: #285d82;
            margin-bottom: 8px;
        }

        .help-box p {
            font-size: 11px;
            line-height: 1.7;
            color: #718697;
        }

        .signout {
            display: block;
            padding: 12px 5px;
            font-size: 13px;
            color: #60788a;
            transition: .3s;
        }

        .signout:hover {
            color: #d9534f;
        }

        .main-content {
            margin-left: 245px;
            width: calc(100% - 245px);
            min-height: 100vh;
        }

        .topbar {
            height: 75px;
            background: rgba(255, 255, 255, 0.72);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 5px 20px rgba(40, 80, 110, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 40px;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .breadcrumb {
            font-size: 13px;
            color: #8195a5;
        }

        .breadcrumb span {
            color: #285d82;
            font-weight: 600;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #dceefa;
            color: #285d82;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
        }

        .user-name {
            font-size: 13px;
            font-weight: 600;
            color: #38566c;
        }

        .page-content {
            padding: 35px 40px;
            max-width: 1450px;
            margin: auto;
        }

        .welcome-section {
            margin-bottom: 30px;
        }

        .welcome-section h1 {
            color: #234e6e;
            font-size: 30px;
            margin-bottom: 10px;
        }

        .welcome-section h3 {
            font-size: 17px;
            color: #38566c;
            margin-bottom: 7px;
        }

        .welcome-section p {
            color: #718697;
            font-size: 14px;
            line-height: 1.7;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            border: 1px solid #e1ebf2;
            border-radius: 16px;
            padding: 23px;
            box-shadow: 0 5px 18px rgba(40, 80, 110, .04);
            transition: .3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(40, 80, 110, .09);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
        }

        .stat-title {
            color: #62798b;
            font-size: 13px;
            font-weight: 600;
        }

        .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 18px;
        }

        .icon-blue {
            background: #e3f1fb;
        }

        .icon-green {
            background: #e3f6f0;
        }

        .icon-purple {
            background: #f0eafa;
        }

        .stat-card h2 {
            font-size: 25px;
            color: #234e6e;
            margin-bottom: 10px;
        }

        .stat-card p {
            color: #8396a5;
            font-size: 12px;
            line-height: 1.6;
        }

        .section-heading {
            font-size: 20px;
            color: #234e6e;
            margin-bottom: 17px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 35px;
        }

        .action-btn {
            padding: 15px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            transition: .3s;
            border: 1px solid #285d82;
        }

        .action-primary {
            background: #285d82;
            color: white;
        }

        .action-primary:hover {
            background: #173e5c;
            transform: translateY(-3px);
        }

        .action-secondary {
            background: white;
            color: #285d82;
        }

        .action-secondary:hover {
            background: #e9f4fb;
            transform: translateY(-3px);
        }

        .wellbeing-box {
            background: linear-gradient(120deg, #e4f2fb, #f4f9fd);
            border: 1px solid #d4e8f5;
            border-radius: 16px;
            padding: 25px;
            display: flex;
            align-items: flex-start;
            gap: 18px;
        }

        .wellbeing-icon {
            width: 45px;
            height: 45px;
            background: white;
            border-radius: 13px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 23px;
            flex-shrink: 0;
        }

        .wellbeing-box h3 {
            color: #285d82;
            font-size: 17px;
            margin-bottom: 10px;
        }

        .wellbeing-box p {
            font-size: 13px;
            line-height: 1.8;
            color: #60788a;
        }

        .motivation {
            margin-top: 25px;
            padding: 22px;
            background: white;
            border-radius: 15px;
            border: 1px solid #e1ebf2;
        }

        .motivation h3 {
            font-size: 15px;
            color: #285d82;
            margin-bottom: 8px;
        }

        .motivation p {
            color: #718697;
            font-size: 13px;
            line-height: 1.7;
        }

        .dashboard-footer {
            padding: 25px 40px;
            color: #91a2af;
            font-size: 11px;
            text-align: center;
        }

        .mobile-menu {
            display: none;
            background: #285d82;
            color: white;
            border: none;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
        }

        @media (max-width: 1050px) {
            .sidebar {
                width: 220px;
            }

            .main-content {
                margin-left: 220px;
                width: calc(100% - 220px);
            }

            .page-content {
                padding: 30px 25px;
            }

            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .stats-container .stat-card:last-child {
                grid-column: span 2;
            }

            .topbar {
                padding: 0 25px;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                transform: translateX(-100%);
                transition: .3s ease;
                width: 245px;
                box-shadow: none;
            }

            .sidebar.show {
                transform: translateX(0);
                box-shadow: 5px 0 25px rgba(0, 0, 0, .12);
            }

            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .topbar {
                height: 65px;
                padding: 0 17px;
                gap: 12px;
            }

            .mobile-menu {
                display: block;
            }

            .breadcrumb {
                flex: 1;
                font-size: 11px;
            }

            .user-name {
                display: none;
            }

            .page-content {
                padding: 25px 18px;
            }

            .welcome-section h1 {
                font-size: 25px;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .stats-container .stat-card:last-child {
                grid-column: auto;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .wellbeing-box {
                padding: 18px;
            }

            .dashboard-footer {
                padding: 20px;
            }
        }

        a:focus-visible,
        button:focus-visible {
            outline: 3px solid #111;
            outline-offset: 4px;
        }

        .menu-icon {
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .menu-icon svg {
            width: 19px;
            height: 19px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
            transition: .3s ease;
        }

        .sidebar-menu a:hover .menu-icon svg {
            transform: scale(1.1);
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar" id="sidebar">

        <div class="sidebar-logo">
            <a href="index.php">
                <img src="gambar/logo.png" alt="MindCare Logo">
            </a>
            <p>STUDENT WELLBEING</p>
        </div>

        <nav class="sidebar-menu">

            <a href="dashboard.php" class="active">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                </span>
                Dashboard
            </a>

            <a href="assessment.php">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="5" y="4" width="14" height="17" rx="2"/>
                        <path d="M9 4V2h6v2"/>
                        <path d="M9 10h6M9 14h6M9 18h3"/>
                    </svg>
                </span>
                Self-Assessment
            </a>

            <a href="resources.php">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 7v14"/>
                        <path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"/>
                        <path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"/>
                    </svg>
                </span>
                Resources
            </a>

            <a href="counselling.php">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-6.5A8.5 8.5 0 1 1 21 11.5Z"/>
                        <path d="M8 11h8M8 15h5"/>
                    </svg>
                </span>
                Counselling
            </a>

            <a href="progress.php">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 3v18h18"/>
                        <path d="m7 14 4-4 4 3 6-7"/>
                    </svg>
                </span>
                My Progress
            </a>

            <a href="profile.php">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M5 21a7 7 0 0 1 14 0"/>
                    </svg>
                </span>
                My Profile
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="help-box">
                <h4>Need urgent help?</h4>
                <p>
                    Contact campus support or local emergency services if you need immediate assistance.
                </p>
            </div>

            <a href="logout.php" class="signout">
                ↪ Sign Out
            </a>

        </div>

    </aside>

    <main class="main-content">

        <div class="topbar">

            <button class="mobile-menu" id="mobileMenu"
                aria-label="Toggle navigation" aria-expanded="false">
                ☰
            </button>

            <div class="breadcrumb">
                MindCare / <span>Student Portal</span>
            </div>

            <div class="user-info">

                <div class="user-avatar">
                    <?php echo strtoupper(substr($studentName, 0, 1)); ?>
                </div>

                <span class="user-name">
                    <?php echo htmlspecialchars($studentName); ?>
                </span>

            </div>

        </div>

        <div class="page-content">

            <section class="welcome-section">

                <h1>Dashboard</h1>

                <h3>
                    Welcome back,
                    <?php echo htmlspecialchars($studentName); ?>.
                </h3>

                <p>
                    Take a small step towards feeling better today.
                </p>

            </section>

            <section class="stats-container">

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-title">Latest Assessment</span>
                        <span class="stat-icon icon-blue">📝</span>
                    </div>

                    <h2>
    <?php
    echo $latestScore !== null
        ? htmlspecialchars((string)$latestScore) . "/80"
        : "--/80";
    ?>
</h2>

<p>
    <?php
    if ($latestScore !== null) {
        echo "Latest result: " . htmlspecialchars($latestResult);
    } else {
        echo "Complete your self-assessment to view your score.";
    }
    ?>
</p>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-title">Next Counselling Session</span>
                        <span class="stat-icon icon-green">💬</span>
                    </div>

                    <h2>Not Scheduled</h2>

                    <p>
                        Book a counselling session whenever you need support.
                    </p>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-title">Your Check-ins</span>
                        <span class="stat-icon icon-purple">💙</span>
                    </div>

                    <h2>
    <?php echo $totalCheckins; ?> completed
</h2>

                    <p>
                        Start checking in with yourself and track your journey.
                    </p>

                </div>

            </section>

            <section>

                <h2 class="section-heading">Quick Actions</h2>

                <div class="quick-actions">

                    <a href="assessment.php" class="action-btn action-primary">
                        📝 Take Assessment
                    </a>

                    <a href="resources.php" class="action-btn action-secondary">
                        📚 Browse Resources
                    </a>

                    <a href="counselling.php" class="action-btn action-secondary">
                        💬 Book Counselling
                    </a>

                </div>

            </section>

            <section class="wellbeing-box">

                <div class="wellbeing-icon">🌱</div>

                <div>

                    <h3>Your wellbeing matters</h3>

                    <p>
                        You do not have to manage everything on your own.
                        Start with a check-in or reach out to a university
                        counsellor when you need someone to talk to.
                    </p>

                </div>

            </section>

            <section class="motivation">

                <h3>💙 A Little Reminder</h3>

                <p>
                    Every small step counts. Give yourself time,
                    celebrate your progress and remember that asking
                    for help is a sign of strength.
                </p>

            </section>

        </div>

        <footer class="dashboard-footer">
            © 2026 MindCare. All Rights Reserved.
            <br>
            Your wellbeing matters. Take care of your mind.
        </footer>

    </main>

</div>

<script>
document.addEventListener("DOMContentLoaded", function() {

    const sidebar = document.getElementById("sidebar");
    const menuButton = document.getElementById("mobileMenu");

    function closeSidebar() {

        sidebar.classList.remove("show");

        menuButton.setAttribute("aria-expanded", "false");

    }

    if (sidebar && menuButton) {

        menuButton.addEventListener("click", function(event) {

            event.stopPropagation();

            sidebar.classList.toggle("show");

            menuButton.setAttribute(
                "aria-expanded",
                sidebar.classList.contains("show") ? "true" : "false"
            );

        });

        document.addEventListener("click", function(event) {

            if (
                window.innerWidth <= 700 &&
                !sidebar.contains(event.target) &&
                !menuButton.contains(event.target)
            ) {
                closeSidebar();
            }

        });

    }

    const currentPage =
        window.location.pathname.split("/").pop() ||
        "dashboard.php";

    document.querySelectorAll(".sidebar-menu a").forEach(link => {

        const linkPage =
            link.getAttribute("href").split("/").pop();

        link.classList.remove("active");

        if (linkPage === currentPage) {
            link.classList.add("active");
        }

    });

   
});
</script>

</body>
</html>
