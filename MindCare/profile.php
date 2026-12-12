<?php
session_start();

if (
    !isset($_SESSION["mindcareLoggedIn"]) ||
    $_SESSION["mindcareLoggedIn"] !== true ||
    !isset($_SESSION["user_id"])
) {
    header("Location: login.php");
    exit();
}

require_once "db.php";

$userId = $_SESSION["user_id"];
$studentName = $_SESSION["mindcareName"] ?? "Student";
$studentEmail = $_SESSION["user_email"] ?? "";
$phone = "";
$error = "";
$success = "";

$stmt = $conn->prepare(
    "SELECT full_name, email, phone FROM users WHERE user_id = ?"
);

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    $studentName = $user["full_name"];
    $studentEmail = $user["email"];
    $phone = $user["phone"] ?? "";
}

$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($name === "" || $email === "") {

        $error = "Please complete your name and email.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ? AND user_id != ?"
        );

        $check->bind_param("si", $email, $userId);
        $check->execute();
        $checkResult = $check->get_result();

        if ($checkResult->num_rows > 0) {

            $error = "This email is already registered.";

        } else {

            $update = $conn->prepare(
                "UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?"
            );

            $update->bind_param("sssi", $name, $email, $phone, $userId);

            if ($update->execute()) {

                $_SESSION["mindcareName"] = $name;
                $_SESSION["user_name"] = $name;
                $_SESSION["user_email"] = $email;

                $studentName = $name;
                $studentEmail = $email;

                $success = "Your profile has been updated successfully!";

            } else {

                $error = "Unable to update your profile. Please try again.";

            }

            $update->close();
        }

        $check->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | My Profile</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #eff6fb;
            color: #294d68;
        }

        .sidebar {
            width: 225px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: white;
            border-right: 1px solid #dce8f1;
            padding: 25px 14px;
            display: flex;
            flex-direction: column;
        }

        .logo {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 1px solid #e0eaf2;
        }

        .logo img {
            width: 115px;
            height: auto;
            object-fit: contain;
        }

        .logo p {
            font-size: 9px;
            letter-spacing: 2px;
            color: #63849c;
            margin-top: 12px;
            font-weight: 600;
        }

        .sidebar nav {
            margin-top: 20px;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #45627a;
            padding: 13px 12px;
            margin-bottom: 5px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            transition: .3s;
        }

        .sidebar nav a:hover {
            background: #e8f2fa;
            color: #245f83;
        }

        .sidebar nav a.active {
            background: linear-gradient(135deg, #286789, #579bc0);
            color: white;
            box-shadow: 0 4px 10px rgba(40, 100, 140, .18);
        }

        .sidebar nav a span {
            font-size: 18px;
        }

        .help {
            margin-top: auto;
            border-top: 1px solid #dce8f1;
            padding-top: 15px;
            font-size: 11px;
            line-height: 1.6;
            color: #58748a;
        }

        .help strong {
            color: #285d82;
            font-size: 12px;
        }

        .logout {
            display: block;
            margin-top: 25px;
            text-decoration: none;
            color: #45627a;
            font-size: 12px;
            cursor: pointer;
        }

        .main {
            margin-left: 225px;
            min-height: 100vh;
        }

        .topbar {
            height: 70px;
            background: rgba(255, 255, 255, .9);
            border-bottom: 1px solid #dce8f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 32px;
        }

        .breadcrumb {
            font-size: 12px;
            color: #69839a;
        }

        .breadcrumb strong {
            color: #285d82;
        }

        .user {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #dceefa;
            color: #285d82;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 15px;
        }

        .content {
            padding: 35px 32px;
        }

        .page-label {
            font-size: 12px;
            letter-spacing: 1.5px;
            color: #7c93a6;
            font-weight: bold;
            margin-bottom: 7px;
        }

        .content h1 {
            font-size: 30px;
            color: #285675;
            margin-bottom: 7px;
        }

        .description {
            color: #71899d;
            font-size: 14px;
            margin-bottom: 28px;
        }

        .profile-card {
            background: white;
            border: 1px solid #dce8f1;
            border-radius: 15px;
            padding: 30px;
            max-width: 1500px;
            box-shadow: 0 5px 20px rgba(50, 90, 120, .05);
        }

        .profile-card h2 {
            font-size: 19px;
            color: #285675;
            margin-bottom: 25px;
        }

        .profile-icon {
            width: 65px;
            height: 65px;
            background: #e5f2fb;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #36566f;
            margin-bottom: 9px;
        }

        .form-group input {
            width: 100%;
            height: 45px;
            padding: 12px;
            border: 1px solid #b9ccda;
            border-radius: 7px;
            outline: none;
            font-size: 13px;
            color: #294d68;
            background: #fbfdff;
            transition: .3s;
        }

        .form-group input:focus {
            border-color: #347fa5;
            box-shadow: 0 0 0 3px rgba(52, 127, 165, .12);
        }

        .update-btn {
            background: #285f82;
            color: white;
            border: none;
            padding: 13px 30px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .update-btn:hover {
            background: #19435f;
            transform: translateY(-2px);
        }

        .note {
            margin-top: 20px;
            font-size: 11px;
            color: #7c91a2;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .success-message {
            background: #e7f6ed;
            color: #236b40;
            border: 1px solid #b8dfc5;
        }

        .error-message {
            background: #fff0f0;
            color: #c0392b;
            border: 1px solid #f1caca;
        }

        footer {
            text-align: center;
            padding: 35px 10px;
            color: #8ba0b1;
            font-size: 10px;
            line-height: 1.6;
        }

        @media(max-width: 750px) {
            .sidebar {
                width: 75px;
                padding: 20px 8px;
            }

            .logo img {
                width: 48px;
            }

            .logo p,
            .sidebar nav a .nav-text,
            .help,
            .logout {
                display: none;
            }

            .sidebar nav a {
                justify-content: center;
                padding: 13px 5px;
            }

            .main {
                margin-left: 75px;
            }

            .content {
                padding: 25px 18px;
            }

            .topbar {
                padding: 0 18px;
            }

            .profile-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

    <aside class="sidebar">

        <div class="logo">
            <a href="index.html">
                <img src="gambar/logo.png" alt="MindCare Logo">
            </a>
            <p>STUDENT WELLBEING</p>
        </div>

        <nav>

            <a href="dashboard.php">
                <span>▦</span>
                <span class="nav-text">Dashboard</span>
            </a>

            <a href="assessment.php">
                <span>▤</span>
                <span class="nav-text">Self-Assessment</span>
            </a>

            <a href="resources.php">
                <span>♧</span>
                <span class="nav-text">Resources</span>
            </a>

            <a href="counselling.php">
                <span>☏</span>
                <span class="nav-text">Counselling</span>
            </a>

            <a href="progress.php">
                <span>♧</span>
                <span class="nav-text">My Progress</span>
            </a>

            <a href="profile.php" class="active">
                <span>♙</span>
                <span class="nav-text">My Profile</span>
            </a>

        </nav>

        <div class="help">
            <strong>Need urgent help?</strong>
            <p>
                Contact campus support or local emergency services if you need immediate assistance.
            </p>
        </div>

        <a class="logout" href="logout.php">↪ Sign Out</a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div class="breadcrumb">
                MindCare / <strong>Student Portal</strong>
            </div>

            <div class="user">

                <div class="avatar">
                    <?php echo htmlspecialchars(strtoupper(substr($studentName, 0, 1))); ?>
                </div>

                <span><?php echo htmlspecialchars($studentName); ?></span>

            </div>

        </header>

        <section class="content">

            <p class="page-label">12 / MINDCARE</p>

            <h1>My Profile</h1>

            <p class="description">
                Keep your contact details up to date.
            </p>

            <div class="profile-card">

                <div class="profile-icon">👤</div>

                <h2>Personal Details</h2>

                <?php if ($success !== ""): ?>
                    <div class="message success-message">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ""): ?>
                    <div class="message error-message">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="profile.php">

                    <div class="form-group">

                        <label for="name">Name</label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="<?php echo htmlspecialchars($studentName); ?>"
                            placeholder="Enter your name"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="email">Email</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?php echo htmlspecialchars($studentEmail); ?>"
                            placeholder="Enter your email"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="phone">Phone</label>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="<?php echo htmlspecialchars($phone); ?>"
                            placeholder="Enter your phone number"
                        >

                    </div>

                    <button type="submit" class="update-btn">
                        Update Profile
                    </button>

                </form>

                <p class="note">
                    Your details are used to manage your account and counselling bookings.
                </p>

            </div>

        </section>

        <footer>
            © 2026 MindCare. All Rights Reserved.
            <br>
            Your wellbeing matters. Take care of your mind.
        </footer>

    </main>

</body>

</html>
