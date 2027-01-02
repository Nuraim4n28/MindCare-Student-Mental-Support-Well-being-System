<?php
// Start session to access or store login state
session_start();

// Load database connection and authentication helper functions
require_once "db.php";
require_once "auth.php";

// Redirect already logged-in users to their role-specific dashboard
if (isset($_SESSION['mindcareLoggedIn']) && $_SESSION['mindcareLoggedIn'] === true && isset($_SESSION['role'])) {
    redirectByRole($_SESSION['role']);
}

// Initialize form state variables
$error = "";
$email = "";

// Handle login form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validate required fields
    if ($email === "" || $password === "") {
        $error = "Please enter both your email address and password.";
    } else {
        // Fetch user record by email using a prepared statement
        $stmt = $conn->prepare("SELECT user_id, full_name, email, password, role, status, email_verified, avatar_path FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // Check account status before verifying credentials
            if ($user['status'] !== 'Active') {
                $error = "Your account is currently inactive. Please contact the administrator.";
            } elseif (password_verify($password, $user['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                // Populate session variables for the authenticated user
                $_SESSION['mindcareLoggedIn'] = true;
                $_SESSION['user_id'] = (int)$user['user_id'];
                $_SESSION['mindcareName'] = $user['full_name'];
                $_SESSION['mindcareEmail'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['avatar_path'] = $user['avatar_path'] ?? '';

                // Store counsellor_id in session when logging in as a counsellor
                if ($user['role'] === 'counsellor') {
                    $cStmt = $conn->prepare("SELECT counsellor_id FROM counsellors WHERE user_id = ? OR email = ? LIMIT 1");
                    $cStmt->bind_param("is", $user['user_id'], $user['email']);
                    $cStmt->execute();
                    $cRes = $cStmt->get_result();
                    if ($cRow = $cRes->fetch_assoc()) {
                        $_SESSION['counsellor_id'] = (int)$cRow['counsellor_id'];
                    }
                    $cStmt->close();
                }

                // Clean up resources and redirect to the user's dashboard
                $stmt->close();
                $conn->close();
                redirectByRole($user['role']);
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Invalid email or password.";
        }
        $stmt->close();
    }
}

// Close database connection at the end of the request
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Sign In</title>
    <style>
        /* =========================================
           BASIC SETTINGS & BACKGROUND
        ========================================= */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            color: #263d50;
            background: linear-gradient(rgba(231, 243, 252, 0.52), rgba(231, 243, 252, 0.65)),
                url("gambar/login.png") center / cover no-repeat fixed;
        }

        /* =========================================
           HEADER & NAVIGATION
        ========================================= */
        header {
            width: 100%;
            min-height: 88px;
            padding: 12px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.85);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .logo-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            flex-shrink: 0;
        }

        .logo-link img {
            width: 175px;
            height: auto;
            max-height: 62px;
            object-fit: contain;
            display: block;
            transition: 0.3s ease;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        nav a {
            color: #38566c;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.25s;
        }

        nav a:hover {
            color: #17547f;
        }

        /* Sign-up CTA styling inside navigation */
        nav .signup-link {
            background: linear-gradient(135deg, #285d82, #5596bd);
            color: white;
            padding: 10px 22px;
            border-radius: 30px;
            box-shadow: 0 4px 12px rgba(40, 93, 130, 0.18);
        }

        /* =========================================
           LOGIN CARD LAYOUT
        ========================================= */
        .container {
            min-height: calc(100vh - 88px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 45px 20px;
        }

        .login-box {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.78);
            border: 1px solid rgba(255, 255, 255, 0.92);
            border-radius: 22px;
            padding: 34px 30px;
            box-shadow: 0 15px 40px rgba(40, 80, 110, 0.14), inset 0 1px 2px rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(22px) saturate(160%);
            -webkit-backdrop-filter: blur(22px) saturate(160%);
        }

        .login-box h1 {
            color: #234e6e;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .subtitle {
            font-size: 14px;
            color: #526c80;
            margin-bottom: 24px;
            line-height: 1.6;
        }

        /* Error alert banner */
        .error-box {
            background: rgba(255, 240, 240, 0.95);
            color: #c0392b;
            border: 1px solid #f1caca;
            padding: 12px 14px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        /* =========================================
           FORM CONTROLS & BUTTONS
        ========================================= */
        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #263d50;
        }

        input {
            width: 100%;
            height: 45px;
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(140, 175, 200, 0.85);
            border-radius: 9px;
            font-size: 14px;
            color: #263d50;
            transition: 0.25s;
        }

        input:focus {
            outline: none;
            border-color: #285d82;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(40, 93, 130, 0.14);
        }

        .forgot-row {
            text-align: right;
            margin: -6px 0 14px;
        }

        .forgot-row a {
            font-size: 12px;
            font-weight: 700;
            color: #20577e;
            text-decoration: none;
        }

        .forgot-row a:hover {
            text-decoration: underline;
        }

        .submit-btn {
            width: 100%;
            height: 46px;
            background: linear-gradient(135deg, #285d82, #5596bd);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            margin-top: 4px;
            transition: 0.25s;
        }

        .submit-btn:hover {
            background: #173e5c;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(40, 93, 130, 0.2);
        }

        /* =========================================
           FOOTER NOTES & DEMO CREDENTIALS
        ========================================= */
        .register-text {
            margin-top: 22px;
            font-size: 13px;
            text-align: center;
            color: #38566c;
        }

        .register-text a {
            color: #20577e;
            font-weight: 700;
            text-decoration: none;
        }

        .register-text a:hover {
            text-decoration: underline;
        }

        .demo-box {
            margin-top: 20px;
            background: rgba(244, 249, 253, 0.92);
            border: 1px solid #d5e6f2;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 12px;
            color: #45627a;
            line-height: 1.65;
        }

        .privacy {
            margin-top: 16px;
            font-size: 12px;
            color: #61798b;
            text-align: center;
        }

        /* =========================================
           RESPONSIVE ADJUSTMENTS
        ========================================= */
        @media (max-width: 650px) {
            header {
                padding: 14px 5%;
                flex-wrap: wrap;
                justify-content: center;
            }

            nav {
                gap: 14px;
                flex-wrap: wrap;
                justify-content: center;
            }

            .login-box {
                padding: 28px 22px;
            }
        }
    </style>
</head>

<body>
    <!-- Top navigation bar -->
    <header>
        <a href="index.php" class="logo-link">
            <img src="gambar/logo.png" alt="MindCare Wellbeing System">
        </a>
        <nav>
            <a href="index.php">Home</a>
            <a href="login.php">Sign In</a>
            <a href="signup.php" class="signup-link">Sign Up</a>
        </nav>
    </header>

    <!-- Main sign-in card -->
    <main class="container">
        <div class="login-box">
            <h1>Welcome back</h1>
            <p class="subtitle">Sign in with your official UTeM email address.</p>

            <!-- Display validation or authentication errors -->
            <?php if ($error !== ""): ?>
                <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Login form -->
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="email">Institutional Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Enter your @utem.edu.my email" autocomplete="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                </div>
                <div class="forgot-row">
                    <a href="forgot_password.php">Forgot password?</a>
                </div>
                <button type="submit" class="submit-btn">Sign In →</button>
            </form>

            <!-- Account registration prompt -->
            <p class="register-text">
                New to MindCare? <a href="signup.php">Create a student account</a>
            </p>

            <!-- Demo login credentials -->
            <div class="demo-box">
                <strong>Demo Accounts (Password: <code>MindCare123!</code>)</strong><br>
                Student: <code>aisyah@student.utem.edu.my</code><br>
                Counsellor: <code>hazrul.esa@utem.edu.my</code><br>
                Admin: <code>admin@utem.edu.my</code>
            </div>

            <!-- Privacy notice -->
            <p class="privacy">Your wellbeing information deserves privacy.</p>
        </div>
    </main>
</body>

</html>