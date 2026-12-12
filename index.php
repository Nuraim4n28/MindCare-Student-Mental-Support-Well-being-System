<?php
session_start();
$isLoggedIn = isset($_SESSION['mindcareLoggedIn']) && $_SESSION['mindcareLoggedIn'] === true;
$userName = $_SESSION['mindcareName'] ?? 'User';
$role = $_SESSION['role'] ?? 'student';

$portalUrl = "dashboard.php";
if ($role === 'admin') {
    $portalUrl = "admin/dashboard.php";
} elseif ($role === 'counsellor') {
    $portalUrl = "counsellor/dashboard.php";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Your Wellbeing Matters</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        html { scroll-behavior: smooth; }
        body {
            color: #263d50;
            background: radial-gradient(circle at 10% 15%, rgba(191, 224, 244, .35), transparent 30%),
                        radial-gradient(circle at 90% 80%, rgba(191, 224, 244, .3), transparent 30%),
                        linear-gradient(135deg, #fff, #f0f7fc, #e8f2fa);
            min-height: 100vh;
        }
        header {
            width: 100%; min-height: 85px; padding: 12px 4%;
            display: flex; align-items: center; justify-content: space-between; gap: 20px;
            background-color: #96aac5; position: sticky; top: 0; z-index: 100;
        }
        header::before {
            content: ""; position: absolute; inset: 0;
            background: linear-gradient(120deg, rgba(255, 255, 255, 0.35), rgba(255, 255, 255, 0.05), rgba(85, 150, 189, 0.08));
            pointer-events: none;
        }
        header > * { position: relative; z-index: 1; }
        .brand { display: flex; align-items: center; flex-shrink: 0; }
        .brand img { width: 190px; height: auto; max-height: 75px; object-fit: contain; display: block; transition: transform .3s ease; }
        .brand img:hover { transform: scale(1.03); }
        nav {
            display: flex; align-items: center; justify-content: center; gap: 18px; padding: 7px 12px;
            border-radius: 50px; background: rgba(255, 255, 255, 0.42);
            backdrop-filter: blur(25px) saturate(180%); -webkit-backdrop-filter: blur(25px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.65);
            box-shadow: 0 8px 25px rgba(40, 80, 110, 0.08), inset 0 1px 1px rgba(255, 255, 255, 0.8);
        }
        nav a {
            text-decoration: none; color: #263d50; font-size: 13px; font-weight: 600;
            padding: 10px 18px; border-radius: 50px; border: 1px solid transparent; transition: all 0.3s ease;
        }
        nav a:hover { background: rgba(255, 255, 255, 0.65); color: #285d82; }
        nav a.active { background: rgba(207, 229, 243, 0.85); color: #245779; border: 1px solid rgba(255, 255, 255, 0.85); }
        .auth { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        .login-link { text-decoration: none; color: #234e6e; font-size: 14px; font-weight: 700; padding: 8px 12px; }
        .signup {
            background: linear-gradient(135deg, rgba(40, 93, 130, 0.95), rgba(85, 150, 189, 0.95));
            color: white; text-decoration: none; padding: 11px 22px; border-radius: 25px;
            font-size: 13px; font-weight: 600; box-shadow: 0 5px 15px rgba(40, 93, 130, 0.18); transition: .3s;
        }
        .signup:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(40, 93, 130, 0.25); }
        .user-profile {
            display: flex; align-items: center; gap: 10px; text-decoration: none; color: #234e6e;
            padding: 6px 14px; border-radius: 30px; background: rgba(255, 255, 255, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.85); font-weight: 700; font-size: 13px;
        }
        .profile-avatar {
            width: 34px; height: 34px; border-radius: 50%; background: #dceefa; color: #285d82;
            display: flex; align-items: center; justify-content: center; font-weight: bold;
        }
        .hero { min-height: 580px; padding: 70px 9%; display: flex; align-items: center; justify-content: space-between; gap: 50px; overflow: hidden; }
        .hero-text { flex: 1; min-width: 0; }
        .tagline { display: inline-block; background: #dceefa; color: #245779; padding: 10px 18px; border-radius: 30px; font-size: 13px; font-weight: bold; margin-bottom: 22px; }
        .hero h1 { font-size: clamp(36px, 5vw, 54px); line-height: 1.18; color: #234e6e; margin-bottom: 20px; }
        .hero h1 .typewriter-blue { color: #5596bd; }
        .typewriter-cursor { display: inline-block; color: #285d82; font-weight: 400; animation: blinkCursor 0.7s infinite; }
        @keyframes blinkCursor { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }
        .hero p { color: #526c80; font-size: 16px; line-height: 1.9; max-width: 520px; margin-bottom: 28px; }
        .hero-actions { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; }
        .support-btn {
            display: inline-block; background: #285d82; color: white; text-decoration: none;
            padding: 15px 28px; border-radius: 30px; font-weight: bold; font-size: 14px; transition: .3s;
        }
        .support-btn:hover { background: #173e5c; transform: translateY(-3px); box-shadow: 0 8px 18px rgba(30, 70, 100, .2); }
        .secondary-btn {
            display: inline-block; background: white; color: #285d82; border: 1px solid #b9d9ed;
            text-decoration: none; padding: 14px 24px; border-radius: 30px; font-weight: 700; font-size: 14px; transition: .3s;
        }
        .secondary-btn:hover { background: #edf6fc; }
        .hero-image { flex: 1; min-height: 420px; display: flex; justify-content: center; align-items: center; position: relative; min-width: 0; }
        .illustration {
            width: min(100%, 480px); height: 410px; background: linear-gradient(145deg, #d9effb, #b9d9ed);
            border-radius: 50%; display: flex; justify-content: center; align-items: center; position: relative;
            animation: softPulse 5s ease-in-out infinite;
        }
        .brain-circle { width: 240px; height: 240px; background: rgba(255, 255, 255, .65); border-radius: 50%; display: flex; justify-content: center; align-items: center; }
        .brain { font-size: 112px; display: inline-block; animation: brainFloat 3s ease-in-out infinite; }
        .float-card {
            position: absolute; background: white; color: #30475a; padding: 15px 20px; border-radius: 22px;
            box-shadow: 0 10px 30px rgba(50, 90, 120, .12); font-size: 14px; font-weight: 700; white-space: nowrap;
        }
        .float-one { top: 20px; right: -5px; animation: floatOne 4s ease-in-out infinite; }
        .float-two { bottom: 24px; left: -10px; animation: floatTwo 4.5s ease-in-out infinite; }
        @keyframes brainFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-16px); } }
        @keyframes floatOne { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        @keyframes floatTwo { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(10px); } }
        @keyframes softPulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.02); } }
        .intro { margin: 0 7%; padding: 42px 30px; text-align: center; background: linear-gradient(120deg, #d7eafa, #edf6fc); border-radius: 25px; }
        .intro h2 { color: #285d82; font-size: 28px; margin-bottom: 12px; }
        .intro p { color: #526c80; line-height: 1.8; max-width: 760px; margin: 0 auto; }
        .features { padding: 75px 8%; text-align: center; }
        .section-title { color: #234e6e; font-size: 32px; margin-bottom: 12px; }
        .section-description { color: #61798b; margin-bottom: 42px; line-height: 1.7; }
        .card-container { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; }
        .card {
            background: rgba(255, 255, 255, .95); padding: 28px 22px; border-radius: 22px;
            border: 2px solid #e1edf5; box-shadow: 0 8px 22px rgba(40, 80, 110, .06); transition: .3s;
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .card:hover { transform: translateY(-6px); border-color: #285d82; }
        .card-icon {
            width: 70px; height: 70px; border-radius: 20px; background: #e7f3fb;
            display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 18px;
        }
        .card h3 { color: #285d82; margin-bottom: 12px; font-size: 19px; }
        .card p { color: #526c80; font-size: 14px; line-height: 1.7; margin-bottom: 20px; }
        .card a { display: inline-block; color: #20577e; font-weight: bold; text-decoration: none; border-bottom: 2px solid #20577e; padding-bottom: 3px; margin: 0 auto; }
        .support-section {
            margin: 10px 7% 65px; padding: 50px 25px; text-align: center;
            background: linear-gradient(120deg, #285d82, #5596bd); border-radius: 25px; color: white;
        }
        .support-section h2 { font-size: 30px; margin-bottom: 14px; }
        .support-section p { line-height: 1.8; margin-bottom: 24px; }
        .support-section a { display: inline-block; background: white; color: #285d82; padding: 13px 27px; border-radius: 25px; font-weight: bold; text-decoration: none; }
        footer { background: #1f4059; color: white; padding: 32px 7%; text-align: center; font-size: 13px; line-height: 1.8; }
        @media (max-width: 1050px) { header { flex-wrap: wrap; } .card-container { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 700px) {
            nav { width: 100%; flex-wrap: wrap; gap: 8px; }
            .hero { flex-direction: column; text-align: center; padding: 50px 7%; }
            .hero-actions { justify-content: center; }
            .card-container { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header>
    <a href="index.php" class="brand">
        <img src="gambar/logo.png" alt="MindCare Wellbeing System">
    </a>
    <nav>
        <a href="#home" class="active">Home</a>
        <a href="<?php echo $isLoggedIn ? htmlspecialchars($portalUrl) : 'login.php'; ?>">Portal</a>
        <a href="<?php echo $isLoggedIn ? 'assessment.php' : 'login.php'; ?>">Self-Assessment</a>
        <a href="<?php echo $isLoggedIn ? 'resources.php' : 'login.php'; ?>">Resources</a>
        <a href="<?php echo $isLoggedIn ? 'counselling.php' : 'login.php'; ?>">Counselling</a>
    </nav>
    <div class="auth">
        <?php if ($isLoggedIn): ?>
            <a href="<?php echo htmlspecialchars($portalUrl); ?>" class="user-profile">
                <div class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($userName, 0, 1))); ?></div>
                <span><?php echo htmlspecialchars($userName); ?></span>
            </a>
            <a href="logout.php" class="login-link">Sign Out</a>
        <?php else: ?>
            <a href="login.php" class="login-link">Sign In</a>
            <a href="signup.php" class="signup">Student Sign Up</a>
        <?php endif; ?>
    </div>
</header>

<section class="hero" id="home">
    <div class="hero-text">
        <span class="tagline">YOUR MENTAL WELLNESS MATTERS</span>
        <h1>
            <span id="headingDark" class="typewriter-dark"></span><br>
            <span id="headingBlue" class="typewriter-blue"></span><span class="typewriter-cursor">|</span>
        </h1>
        <p id="paragraphText"></p>
        <div class="hero-actions">
            <?php if ($isLoggedIn): ?>
                <a href="<?php echo htmlspecialchars($portalUrl); ?>" class="support-btn">Open My Dashboard →</a>
            <?php else: ?>
                <a href="signup.php" class="support-btn">Get Started as Student →</a>
                <a href="login.php" class="secondary-btn">Staff / Counsellor / Admin Login</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-image">
        <div class="illustration">
            <div class="brain-circle"><div class="brain">🧠</div></div>
            <div class="float-card float-one">💙 Take Care of Yourself</div>
            <div class="float-card float-two">🌱 One Step at a Time</div>
        </div>
    </div>
</section>

<section class="intro">
    <h2>Three Integrated Portals for Campus Wellbeing</h2>
    <p>
        MindCare supports <strong>Students</strong> with 20-item stress check-ins, progress tracking, wellness resources, and private session booking; equips <strong>Counsellors</strong> with session queues and notes; and empowers <strong>Admins</strong> with campus oversight.
    </p>
</section>

<section class="features" id="features">
    <h2 class="section-title">Explore MindCare</h2>
    <p class="section-description">Tools and confidential support designed for university wellbeing.</p>
    <div class="card-container">
        <div class="card">
            <div>
                <div class="card-icon">📝</div>
                <h3>Self-Assessment</h3>
                <p>Complete a 20-item stress reflection scored out of 80 with instant tier feedback (Lower, Moderate, Higher).</p>
            </div>
            <a href="<?php echo $isLoggedIn ? 'assessment.php' : 'login.php'; ?>">Explore More →</a>
        </div>
        <div class="card">
            <div>
                <div class="card-icon">📚</div>
                <h3>Wellness Resources</h3>
                <p>Access curated articles and guides on stress management, sleep hygiene, and daily balance.</p>
            </div>
            <a href="<?php echo $isLoggedIn ? 'resources.php' : 'login.php'; ?>">Explore More →</a>
        </div>
        <div class="card">
            <div>
                <div class="card-icon">💬</div>
                <h3>Counselling</h3>
                <p>Book private one-on-one sessions with campus counsellors and track confirmation updates.</p>
            </div>
            <a href="<?php echo $isLoggedIn ? 'counselling.php' : 'login.php'; ?>">Get Support →</a>
        </div>
        <div class="card">
            <div>
                <div class="card-icon">📊</div>
                <h3>My Progress</h3>
                <p>Review your assessment history, score indicators, and wellbeing reflections over time.</p>
            </div>
            <a href="<?php echo $isLoggedIn ? 'progress.php' : 'login.php'; ?>">View Progress →</a>
        </div>
    </div>
</section>

<section class="support-section" id="support">
    <h2>You Don't Have to Face It Alone.</h2>
    <p>Asking for help is a sign of strength. Take the first step towards a healthier mind.</p>
    <a href="<?php echo $isLoggedIn ? 'counselling.php' : 'login.php'; ?>">Find Support →</a>
</section>

<footer>
    <h3>MindCare 💙</h3>
    <p>Your wellbeing matters. Take care of your mind.</p>
    <p>© 2026 MindCare. All Rights Reserved.</p>
</footer>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const headingDark = document.getElementById("headingDark");
    const headingBlue = document.getElementById("headingBlue");
    const paragraph = document.getElementById("paragraphText");
    const cursor = document.querySelector(".typewriter-cursor");

    const firstHeading = "Your Mind Matters.";
    const secondHeading = "Your Wellbeing Comes First.";
    const paragraphContent = "Welcome to MindCare, a safe space to check in with your stress levels, explore trusted wellness resources, and schedule confidential counselling support.";

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        headingDark.textContent = firstHeading;
        headingBlue.textContent = secondHeading;
        paragraph.textContent = paragraphContent;
        cursor.style.display = "none";
        return;
    }

    let i = 0, j = 0, k = 0;
    function typeFirst() {
        if (i < firstHeading.length) { headingDark.textContent += firstHeading.charAt(i++); setTimeout(typeFirst, 60); }
        else { setTimeout(typeSecond, 250); }
    }
    function typeSecond() {
        if (j < secondHeading.length) { headingBlue.textContent += secondHeading.charAt(j++); setTimeout(typeSecond, 60); }
        else { setTimeout(typePara, 300); }
    }
    function typePara() {
        if (k < paragraphContent.length) { paragraph.textContent += paragraphContent.charAt(k++); setTimeout(typePara, 20); }
        else { cursor.style.display = "none"; }
    }
    typeFirst();
});
</script>
</body>
</html>
