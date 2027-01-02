    <?php
    // Start session to access or store registration/login state
    session_start();

    // Load database connection and authentication helper functions
    require_once "db.php";
    require_once "auth.php";

    // Redirect already logged-in users to their role-specific dashboard
    if (isset($_SESSION['mindcareLoggedIn']) && $_SESSION['mindcareLoggedIn'] === true && isset($_SESSION['role'])) {
        redirectByRole($_SESSION['role']);
    }

    // Initialize form fields and error message state
    $error = "";
    $fullName = "";
    $email = "";
    $phone = "";

    // Handle student registration form submission
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim(strtolower($_POST["email"] ?? ""));
        $phone = trim($_POST["phone"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        // Validate required fields, email domain, password strength, and confirmation match
        if ($fullName === "" || $email === "" || $password === "") {
            $error = "Please fill in all required fields.";
        } elseif (($emailErr = validateOfficialEmail($email, 'student')) !== "") {
            $error = $emailErr;
        } elseif (($passErr = validateStrongPassword($password)) !== "") {
            $error = $passErr;
        } elseif ($password !== $confirmPassword) {
            $error = "Passwords do not match.";
        } else {
            // Check whether an account with this email already exists
            $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
            $check->bind_param("s", $email);
            $check->execute();
            $existing = $check->get_result()->fetch_assoc();
            $check->close();

            if ($existing) {
                $error = "An account with this email already exists.";
            } else {
                // Hash password and set default student account attributes
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $role = "student";
                $status = "Active";
                $verified = 1; // Terus aktif/verified tanpa OTP

                // Insert new student record into users table
                $insert = $conn->prepare("INSERT INTO users (full_name, email, phone, password, role, status, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insert->bind_param("ssssssi", $fullName, $email, $phone, $hashed, $role, $status, $verified);
                if ($insert->execute()) {
                    $insert->close();
                    $conn->close();
                    // Simpan mesej berjaya (pilihan, jika login.php anda ada paparkan session ini)
                    $_SESSION['signup_success'] = "Akaun berjaya didaftarkan! Sila log masuk.";
                    header("Location: login.php");
                    exit();
                } else {
                    $error = "Registration failed. Please try again.";
                    $insert->close();
                }
            }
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
        <title>MindCare | Student Sign Up</title>
        <style>
            /* =========================================
            BASIC RESET & BACKGROUND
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
                min-height: 85px;
                padding: 14px 7%;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 20px;
                background: white;
                box-shadow: 0 3px 15px rgba(30, 70, 100, .07);
            }

            .logo-link {
                display: inline-flex;
                align-items: center;
                text-decoration: none;
            }

            .logo-link img {
                width: 170px;
                height: auto;
                max-height: 58px;
                object-fit: contain;
                display: block;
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
            }

            nav a:hover {
                color: #17547f;
            }

            nav .signup-link {
                background: #285d82;
                color: white;
                padding: 10px 22px;
                border-radius: 25px;
            }

            /* =========================================
            SIGN-UP CARD LAYOUT
            ========================================= */
            .container {
                min-height: calc(100vh - 85px);
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 40px 20px;
            }

            .signup-box {
                width: 100%;
                max-width: 470px;
                background: white;
                border: 2px solid #dce8f1;
                border-radius: 18px;
                padding: 32px;
                box-shadow: 0 10px 30px rgba(40, 80, 110, .08);
            }

            .signup-box h1 {
                color: #234e6e;
                font-size: 27px;
                margin-bottom: 8px;
            }

            .subtitle {
                font-size: 14px;
                color: #526c80;
                margin-bottom: 22px;
                line-height: 1.6;
            }

            /* Error alert banner */
            .error-box {
                background: #fff0f0;
                color: #c0392b;
                border: 1px solid #f1caca;
                padding: 11px 14px;
                border-radius: 8px;
                font-size: 13px;
                margin-bottom: 16px;
            }

            /* =========================================
            FORM INPUTS & PASSWORD METER
            ========================================= */
            .form-group {
                margin-bottom: 16px;
            }

            label {
                display: block;
                font-size: 13px;
                font-weight: 700;
                margin-bottom: 7px;
                color: #263d50;
            }

            input {
                width: 100%;
                height: 43px;
                padding: 10px 13px;
                border: 1px solid #b9ccda;
                border-radius: 8px;
                font-size: 14px;
                color: #263d50;
                background: #fbfdff;
            }

            input:focus {
                outline: none;
                border-color: #285d82;
                box-shadow: 0 0 0 3px rgba(40, 93, 130, 0.12);
            }

            .hint-text {
                font-size: 12px;
                color: #678094;
                margin-top: 5px;
            }

            .hint-text.invalid {
                color: #c0392b;
                font-weight: 600;
            }

            .hint-text.valid {
                color: #1e7e34;
                font-weight: 600;
            }

            .strength-meter {
                height: 6px;
                background: #e3eef6;
                border-radius: 6px;
                overflow: hidden;
                margin-top: 8px;
            }

            .strength-bar {
                height: 100%;
                width: 0%;
                transition: width .25s ease, background .25s ease;
            }

            .strength-label {
                font-size: 12px;
                font-weight: 700;
                margin-top: 5px;
            }

            .req-list {
                list-style: none;
                margin-top: 8px;
                font-size: 12px;
                color: #6c8294;
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 4px 10px;
            }

            .req-list li.met {
                color: #1e7e34;
                font-weight: 600;
            }

            .req-list li.unmet {
                color: #8c9fad;
            }

            /* =========================================
            SUBMIT BUTTON & FOOTER LINK
            ========================================= */
            .submit-btn {
                width: 100%;
                height: 45px;
                background: linear-gradient(135deg, #285d82, #5596bd);
                color: white;
                border: none;
                border-radius: 9px;
                cursor: pointer;
                font-weight: 700;
                font-size: 14px;
                margin-top: 8px;
                transition: .25s;
            }

            .submit-btn:hover {
                background: #173e5c;
            }

            .login-text {
                margin-top: 22px;
                font-size: 13px;
                text-align: center;
                color: #38566c;
            }

            .login-text a {
                color: #20577e;
                font-weight: 700;
                text-decoration: none;
            }

            .login-text a:hover {
                text-decoration: underline;
            }

            /* =========================================
            RESPONSIVE ADJUSTMENTS
            ========================================= */
            @media (max-width: 550px) {
                header {
                    flex-wrap: wrap;
                    justify-content: center;
                }

                .signup-box {
                    padding: 25px 20px;
                }

                .req-list {
                    grid-template-columns: 1fr;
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

        <!-- Main sign-up card -->
        <main class="container">
            <div class="signup-box">
                <h1>Create your account</h1>
                <p class="subtitle">Register using your official UTeM student email to get started.</p>

                <!-- Display validation or registration errors -->
                <?php if ($error !== ""): ?>
                    <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Student registration form -->
                <form method="POST" action="signup.php" id="signupForm">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($fullName); ?>" placeholder="Your full name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Official UTeM Student Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>"
                            pattern="^[a-zA-Z0-9._%+-]+@student\.utem\.edu\.my$"
                            title="Please use your official UTeM student email ending with @student.utem.edu.my"
                            placeholder="e.g. b032110123@student.utem.edu.my" required>
                        <div class="hint-text" id="emailHint">Must end with <strong>@student.utem.edu.my</strong></div>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number (Optional)</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" placeholder="e.g. 012-3456789">
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Create a strong password" minlength="8" required>
                        <div class="strength-meter">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                        <div class="strength-label" id="strengthLabel" style="color:#6c8294;">Password strength: Not entered</div>
                        <ul class="req-list">
                            <li id="req-len" class="unmet">• Min. 8 characters</li>
                            <li id="req-up" class="unmet">• 1 uppercase (A-Z)</li>
                            <li id="req-low" class="unmet">• 1 lowercase (a-z)</li>
                            <li id="req-num" class="unmet">• 1 number (0-9)</li>
                            <li id="req-sym" class="unmet">• 1 special (@#$!%)</li>
                        </ul>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" minlength="8" required>
                        <div class="hint-text" id="matchHint"></div>
                    </div>
                    <button type="submit" class="submit-btn">Create Account →</button>
                </form>

                <!-- Link back to login page -->
                <p class="login-text">
                    Already have an account? <a href="login.php">Sign In</a>
                </p>
            </div>
        </main>

        <script>
            // Live validation for official UTeM student email format
            const emailInput = document.getElementById("email");
            const emailHint = document.getElementById("emailHint");
            const studentDomainRegex = /^[a-zA-Z0-9._%+-]+@student\.utem\.edu\.my$/i;

            emailInput.addEventListener("input", function() {
                const val = emailInput.value.trim();
                if (!val) {
                    emailHint.className = "hint-text";
                    emailHint.innerHTML = 'Must end with <strong>@student.utem.edu.my</strong>';
                } else if (studentDomainRegex.test(val)) {
                    emailHint.className = "hint-text valid";
                    emailHint.textContent = "✓ Valid official UTeM student email format.";
                } else {
                    emailHint.className = "hint-text invalid";
                    emailHint.textContent = "✗ Invalid domain. Use @student.utem.edu.my";
                }
            });

            // Password strength meter and confirmation checker
            const passInput = document.getElementById("password");
            const confirmInput = document.getElementById("confirm_password");
            const strengthBar = document.getElementById("strengthBar");
            const strengthLabel = document.getElementById("strengthLabel");
            const matchHint = document.getElementById("matchHint");

            // Evaluate password rules and update meter UI
            function checkStrength() {
                const p = passInput.value;
                const checks = {
                    len: p.length >= 8,
                    up: /[A-Z]/.test(p),
                    low: /[a-z]/.test(p),
                    num: /[0-9]/.test(p),
                    sym: /[^A-Za-z0-9]/.test(p)
                };
                document.getElementById("req-len").className = checks.len ? "met" : "unmet";
                document.getElementById("req-up").className = checks.up ? "met" : "unmet";
                document.getElementById("req-low").className = checks.low ? "met" : "unmet";
                document.getElementById("req-num").className = checks.num ? "met" : "unmet";
                document.getElementById("req-sym").className = checks.sym ? "met" : "unmet";

                const score = Object.values(checks).filter(Boolean).length;
                if (!p) {
                    strengthBar.style.width = "0%";
                    strengthLabel.textContent = "Password strength: Not entered";
                    strengthLabel.style.color = "#6c8294";
                } else if (score <= 2) {
                    strengthBar.style.width = "30%";
                    strengthBar.style.background = "#c0392b";
                    strengthLabel.textContent = "Weak password — less secure, please add missing criteria.";
                    strengthLabel.style.color = "#c0392b";
                } else if (score <= 4) {
                    strengthBar.style.width = "68%";
                    strengthBar.style.background = "#d68910";
                    strengthLabel.textContent = "Moderate password — almost there, complete all criteria.";
                    strengthLabel.style.color = "#b26a00";
                } else {
                    strengthBar.style.width = "100%";
                    strengthBar.style.background = "#1e7e34";
                    strengthLabel.textContent = "Strong & secure password ✓";
                    strengthLabel.style.color = "#1e7e34";
                }
                checkMatch();
            }

            // Verify whether password and confirm password match
            function checkMatch() {
                if (!confirmInput.value) {
                    matchHint.textContent = "";
                    return;
                }
                if (passInput.value === confirmInput.value) {
                    matchHint.className = "hint-text valid";
                    matchHint.textContent = "✓ Passwords match.";
                } else {
                    matchHint.className = "hint-text invalid";
                    matchHint.textContent = "✗ Passwords do not match.";
                }
            }

            // Attach input listeners for real-time feedback
            passInput.addEventListener("input", checkStrength);
            confirmInput.addEventListener("input", checkMatch);
        </script>
    </body>

    </html>