<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "db.php";

$userName = $_SESSION["user_name"] ?? "Student";
$userInitial = strtoupper(substr($userName, 0, 1));

$sql = "SELECT * FROM resources";
$result = $conn->query($sql);

if (!$result) {
    die("Error retrieving resources: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Resources</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #eff6fb;
            color: #294c68;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 195px;
            background: #ffffff;
            border-right: 1px solid #dce8f1;
            padding: 25px 14px;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 10;
        }

        .logo {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 25px;
            min-height: 38px;
        }

        .logo img {
            width: 115px;
            height: auto;
            object-fit: contain;
        }

        .sidebar-label {
            font-size: 9px;
            letter-spacing: 1.5px;
            color: #64829a;
            font-weight: bold;
            margin: 5px 4px 20px;
        }

        .sidebar-line {
            height: 1px;
            background: #e0eaf1;
            margin-bottom: 20px;
        }

        .sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 12px 11px;
            border-radius: 9px;
            text-decoration: none;
            color: #49667e;
            font-size: 12px;
            font-weight: 600;
            transition: 0.3s;
        }

        .sidebar nav a:hover {
            background: #e8f3fa;
            color: #205d85;
        }

        .sidebar nav a.active {
            background: linear-gradient(135deg, #286486, #559fc2);
            color: white;
            box-shadow: 0 4px 10px rgba(40, 100, 140, 0.18);
        }

        .nav-icon {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .help-box {
            border-top: 1px solid #dce8f1;
            padding: 17px 4px;
        }

        .help-box h4 {
            font-size: 10px;
            margin-bottom: 7px;
            color: #286486;
        }

        .help-box p {
            font-size: 9px;
            color: #668098;
            line-height: 1.6;
        }

        .logout {
            display: block;
            color: #52728c;
            text-decoration: none;
            font-size: 11px;
            padding: 10px 4px;
        }

        .logout:hover {
            color: #d9534f;
        }

        .main {
            margin-left: 195px;
            width: calc(100% - 195px);
            min-height: 100vh;
        }

        .top-header {
            height: 70px;
            background: #ffffff;
            border-bottom: 1px solid #e0eaf1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 32px;
        }

        .breadcrumb {
            font-size: 11px;
            color: #7890a4;
        }

        .breadcrumb strong {
            color: #286486;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 11px;
            font-weight: bold;
        }

        .user-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #dceefa;
            color: #286486;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 13px;
        }

        .content {
            padding: 27px 32px;
            max-width: 1250px;
            margin: auto;
        }

        .page-number {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #8199ac;
            margin-bottom: 7px;
        }

        .page-title {
            font-size: 26px;
            color: #285675;
            margin-bottom: 5px;
        }

        .page-description {
            color: #718ba1;
            font-size: 13px;
            margin-bottom: 28px;
        }

        .intro-box {
            background: linear-gradient(120deg, #e4f3fc, #f6fbff);
            border: 1px solid #d5e9f6;
            border-radius: 13px;
            padding: 19px 22px;
            margin-bottom: 25px;
        }

        .intro-box h3 {
            font-size: 15px;
            color: #286486;
            margin-bottom: 7px;
        }

        .intro-box p {
            font-size: 12px;
            color: #627f97;
            line-height: 1.7;
        }

        .section-title {
            font-size: 17px;
            color: #285675;
            margin-bottom: 17px;
        }

        .resource-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 17px;
        }

        .resource-card {
            background: white;
            border: 1px solid #dce8f1;
            border-radius: 13px;
            padding: 21px;
            box-shadow: 0 4px 15px rgba(50, 90, 120, 0.04);
            transition: 0.3s;
            display: flex;
            flex-direction: column;
        }

        .resource-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 9px 22px rgba(50, 90, 120, 0.10);
            border-color: #a9cfe5;
        }

        .resource-icon {
            width: 43px;
            height: 43px;
            background: #e5f3fc;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 17px;
            color: #286486;
        }

        .resource-icon svg {
            width: 23px;
            height: 23px;
        }

        .read-time {
            font-size: 10px;
            color: #8298aa;
            margin-bottom: 8px;
        }

        .resource-card h3 {
            font-size: 16px;
            color: #2b526e;
            margin-bottom: 10px;
        }

        .resource-card p {
            font-size: 12px;
            line-height: 1.7;
            color: #71879a;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .read-btn {
            width: 100%;
            padding: 11px;
            background: white;
            color: #286486;
            border: 1px solid #5795b7;
            border-radius: 7px;
            cursor: pointer;
            font-size: 11px;
            font-weight: bold;
            transition: 0.3s;
        }

        .read-btn:hover {
            background: #286486;
            color: white;
        }

        .reminder {
            margin-top: 27px;
            padding: 19px 21px;
            background: #e5f3fc;
            border: 1px solid #d4e8f5;
            border-radius: 12px;
        }

        .reminder h3 {
            color: #286486;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .reminder p {
            color: #66839b;
            font-size: 11px;
            line-height: 1.7;
        }

        footer {
            text-align: center;
            padding: 45px 15px 20px;
            color: #91a5b5;
            font-size: 9px;
            line-height: 1.6;
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(30, 55, 75, 0.45);
            backdrop-filter: blur(5px);
            z-index: 100;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(18px);
            width: 100%;
            max-width: 550px;
            max-height: 85vh;
            overflow-y: auto;
            padding: 30px;
            border-radius: 17px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 15px 45px rgba(30, 70, 100, 0.18);
            animation: appear 0.3s ease;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(15px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content h2 {
            color: #285675;
            font-size: 22px;
            margin-bottom: 15px;
        }

        .modal-content h3 {
            font-size: 14px;
            color: #286486;
            margin: 18px 0 8px;
        }

        .modal-content p {
            color: #617b90;
            font-size: 13px;
            line-height: 1.8;
            margin-bottom: 10px;
        }

        .modal-content ul {
            padding-left: 20px;
            color: #617b90;
            font-size: 13px;
            line-height: 2;
        }

        .close-btn {
            margin-top: 22px;
            background: #286486;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 11px 23px;
            cursor: pointer;
            font-weight: bold;
        }

        .close-btn:hover {
            background: #194760;
        }

        @media(max-width: 900px) {
            .resource-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 650px) {
            .sidebar {
                width: 68px;
                padding: 20px 8px;
            }

            .logo img {
                width: 48px;
            }

            .sidebar-label,
            .sidebar nav a span,
            .help-box,
            .logout {
                display: none;
            }

            .sidebar-line {
                margin-bottom: 15px;
            }

            .sidebar nav a {
                justify-content: center;
                padding: 13px 5px;
            }

            .main {
                margin-left: 68px;
                width: calc(100% - 68px);
            }

            .top-header {
                padding: 0 15px;
            }

            .content {
                padding: 23px 15px;
            }

            .resource-grid {
                grid-template-columns: 1fr;
            }

            .page-title {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <a href="index.html" class="logo">
            <img src="gambar/logo.png" alt="MindCare Wellbeing System">
        </a>

        <p class="sidebar-label">STUDENT WELLBEING</p>

        <div class="sidebar-line"></div>

        <nav>

            <a href="dashboard.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="assessment.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="5" y="3" width="14" height="18" rx="2"/>
                    <path d="M9 3V2h6v1M9 9h6M9 13h6M9 17h4"/>
                </svg>
                <span>Self-Assessment</span>
            </a>

            <a href="resources.php" class="active" aria-current="page">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22z"/>
                    <path d="M4 5.5V22M8 7h8"/>
                </svg>
                <span>Resources</span>
            </a>

            <a href="counselling.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-2 2v-6.5A8.5 8.5 0 1 1 21 11.5z"/>
                    <path d="M8 10h8M8 14h5"/>
                </svg>
                <span>Counselling</span>
            </a>

            <a href="progress.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M3 3v18h18"/>
                    <path d="m7 14 4-4 4 3 6-7"/>
                </svg>
                <span>My Progress</span>
            </a>

            <a href="profile.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21a8 8 0 0 1 16 0"/>
                </svg>
                <span>My Profile</span>
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="help-box">
                <h4>Need urgent help?</h4>
                <p>
                    Contact campus support or local emergency services if you need immediate assistance.
                </p>
            </div>

            <a href="logout.php" class="logout">
                ↪ Sign Out
            </a>

        </div>

    </aside>

    <main class="main">

        <header class="top-header">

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

            <p class="page-number">07 / MINDCARE</p>

            <h1 class="page-title">Resources</h1>

            <p class="page-description">
                Simple ideas to support your everyday wellbeing.
            </p>

            <div class="intro-box">

                <h3>Your wellbeing journey starts here 🌱</h3>

                <p>
                    Explore helpful tips and simple activities to take care of your mental wellbeing. Remember, small steps can make a meaningful difference.
                </p>

            </div>

            <h2 class="section-title">Explore Wellness Resources</h2>

            <div class="resource-grid">

    <?php while ($row = $result->fetch_assoc()) { ?>

        <article class="resource-card">

            <div class="resource-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 20V10"/>
                    <path d="M12 13C6 13 4 9 4 5c5 0 8 3 8 8z"/>
                    <path d="M12 16c0-5 3-8 8-8 0 5-3 8-8 8z"/>
                </svg>
            </div>

            <span class="read-time">
                MindCare Resource
            </span>

            <h3>
                <?= htmlspecialchars($row['title']) ?>
            </h3>

            <p>
                <?= htmlspecialchars($row['description']) ?>
            </p>

            <button class="read-btn"
                onclick="window.open('<?= htmlspecialchars($row['resource_link'], ENT_QUOTES) ?>', '_blank')">
                Read more →
            </button>

        </article>

    <?php } ?>

</div>


            <div class="reminder">

                <h3>💙 Remember to take care of yourself</h3>

                <p>
                    You do not have to be productive every moment. Taking a break, asking for help and spending time doing things you enjoy are also important.
                </p>

            </div>

            <footer>
                © 2026 MindCare. All Rights Reserved.<br>
                Your wellbeing matters. Take care of your mind.
            </footer>

        </section>

    </main>

</div>

<div class="modal" id="articleModal" onclick="closeOutside(event)">

    <div class="modal-content">

        <h2 id="articleTitle">Resource Article</h2>

        <div id="articleBody"></div>

        <button class="close-btn" onclick="closeArticle()">
            Close
        </button>

    </div>

</div>

<script>
    const articles = {

        stress: {
            title: "Managing Stress",
            body: `
                <p>
                    Stress is a normal part of university life.
                    Assignments, examinations and deadlines can sometimes
                    make students feel overwhelmed.
                </p>

                <h3>1. Break tasks into smaller steps</h3>
                <p>
                    Instead of completing everything at once,
                    divide large assignments into smaller and
                    manageable tasks.
                </p>

                <h3>2. Take short breaks</h3>
                <p>
                    Give yourself time to rest between study sessions.
                    You can stretch, walk or listen to relaxing music.
                </p>

                <h3>3. Practise deep breathing</h3>
                <p>
                    Slowly breathe in and out to help yourself feel
                    calmer when experiencing stressful situations.
                </p>

                <h3>4. Ask for support</h3>
                <p>
                    Talk to a trusted friend, lecturer or university
                    counsellor when you need someone to listen.
                </p>
            `
        },

        sleep: {
            title: "Better Sleep Habits",
            body: `
                <p>
                    Getting enough sleep is important for concentration,
                    memory and emotional wellbeing.
                </p>

                <h3>1. Follow a regular sleep schedule</h3>
                <p>
                    Try to sleep and wake up at approximately the same
                    time every day.
                </p>

                <h3>2. Reduce screen time</h3>
                <p>
                    Avoid using your phone or laptop right before bedtime
                    when possible.
                </p>

                <h3>3. Create a comfortable environment</h3>
                <p>
                    Keep your sleeping area quiet, comfortable and
                    suitable for resting.
                </p>

                <h3>4. Avoid excessive caffeine</h3>
                <p>
                    Limit coffee and other caffeinated drinks,
                    especially later in the day.
                </p>
            `
        },

        balance: {
            title: "Study-Life Balance",
            body: `
                <p>
                    University life is not only about academic achievement.
                    Students also need time for personal activities,
                    relationships and relaxation.
                </p>

                <h3>1. Plan your daily activities</h3>
                <p>
                    Create a realistic timetable for studying,
                    resting and personal activities.
                </p>

                <h3>2. Set priorities</h3>
                <p>
                    Identify the most important tasks and complete
                    them one at a time.
                </p>

                <h3>3. Make time for yourself</h3>
                <p>
                    Enjoy hobbies, exercise or spend time with
                    people who make you feel comfortable.
                </p>

                <h3>4. Learn to say no</h3>
                <p>
                    Understand your limits and avoid taking on
                    too many responsibilities.
                </p>
            `
        }

    };

    function openArticle(type) {
        const article = articles[type];

        if (!article) {
            return;
        }

        document.getElementById("articleTitle").textContent = article.title;
        document.getElementById("articleBody").innerHTML = article.body;
        document.getElementById("articleModal").classList.add("show");

        document.body.style.overflow = "hidden";
    }

    function closeArticle() {
        document.getElementById("articleModal").classList.remove("show");
        document.body.style.overflow = "auto";
    }

    function closeOutside(event) {
        if (event.target.id === "articleModal") {
            closeArticle();
        }
    }

    document.addEventListener("keydown", function(event) {
        if (event.key === "Escape") {
            closeArticle();
        }
    });
</script>

</body>
</html>