<?php
session_start();
require_once "db.php";
require_once "auth.php";

if (isset($_SESSION['mindcareLoggedIn']) && $_SESSION['mindcareLoggedIn'] === true && isset($_SESSION['role'])) {
    redirectByRole($_SESSION['role']);
}

$error = "";
$fullName = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim(strtolower($_POST["email"] ?? ""));
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($fullName === "" || $email === "" || $password === "") {
        $error = "Please fill in all required fields.";
    } elseif (($emailErr = validateOfficialEmail($email, 'student')) !== "") {
        $error = $emailErr;
    } elseif (($passErr = validateStrongPassword($password)) !== "") {
        $error = $passErr;
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "An account with this email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $role = "student";
            $status = "Active";

            $insert = $conn->prepare("INSERT INTO users (full_name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
            $insert->bind_param("ssssss", $fullName, $email, $phone, $hashed, $role, $status);

            if ($insert->execute()) {
                session_regenerate_id(true);
                $_SESSION['mindcareLoggedIn'] = true;
                $_SESSION['user_id'] = (int)$insert->insert_id;
                $_SESSION['mindcareName'] = $fullName;
                $_SESSION['mindcareEmail'] = $email;
                $_SESSION['role'] = $role;

                $insert->close();
                $check->close();
                $conn->close();
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
            $insert->close();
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
    <title>MindCare | Student Sign Up</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { min-height: 100vh; color: #263d50; background: linear-gradient(rgba(231, 243, 252, 0.52), rgba(231, 243, 252, 0.65)),
                url("gambar/login.png") center / cover no-repeat fixed; }
        header {
            min-height: 85px; padding: 14px 7%; display: flex; align-items: center; justify-content: space-between;
            gap: 20px; background: white; box-shadow: 0 3px 15px rgba(30, 70, 100, .07);
        }
        .logo-link { display: inline-flex; align-items: center; text-decoration: none; }
        .logo-link img { width: 170px; height: auto; max-height: 58px; object-fit: contain; display: block; }
        nav { display: flex; align-items: center; gap: 22px; }
        nav a { color: #38566c; text-decoration: none; font-size: 14px; font-weight: 600; }
        nav a:hover { color: #17547f; }
        nav .signup-link { background: #285d82; color: white; padding: 10px 22px; border-radius: 25px; }
        .container { min-height: calc(100vh - 85px); display: flex; justify-content: center; align-items: center; padding: 40px 20px; }
        .signup-box {
            width: 100%; max-width: 470px; background: white; border: 2px solid #dce8f1;
            border-radius: 18px; padding: 32px; box-shadow: 0 10px 30px rgba(40, 80, 110, .08);
        }
        .signup-box h1 { color: #234e6e; font-size: 27px; margin-bottom: 8px; }
        .subtitle { font-size: 14px; color: #526c80; margin-bottom: 22px; line-height: 1.6; }
        .error-box {
            background: #fff0f0; color: #c0392b; border: 1px solid #f1caca;
            padding: 11px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px;
        }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 7px; color: #263d50; }
        input {
            width: 100%; height: 43px; padding: 10px 13px; border: 1px solid #b9ccda;
            border-radius: 8px; font-size: 14px; color: #263d50; background: #fbfdff;
        }
        input:focus { outline: none; border-color: #285d82; box-shadow: 0 0 0 3px rgba(40, 93, 130, 0.12); }
        .hint-text { font-size: 12px; color: #678094; margin-top: 5px; }
        .hint-text.invalid { color: #c0392b; font-weight: 600; }
        .hint-text.valid { color: #1e7e34; font-weight: 600; }
        .strength-meter { height: 6px; background: #e3eef6; border-radius: 6px; overflow: hidden; margin-top: 8px; }
        .strength-bar { height: 100%; width: 0%; transition: width .25s ease, background .25s ease; }
        .strength-label { font-size: 12px; font-weight: 700; margin-top: 5px; }
        .req-list { list-style: none; margin-top: 8px; font-size: 12px; color: #6c8294; display: grid; grid-template-columns: 1fr 1fr; gap: 4px 10px; }
        .req-list li.met { color: #1e7e34; font-weight: 600; }
        .req-list li.unmet { color: #8c9fad; }
        .submit-btn {
            width: 100%; height: 45px; background: linear-gradient(135deg, #285d82, #5596bd);
            color: white; border: none; border-radius: 9px; cursor: pointer; font-weight: 700; font-size: 14px; margin-top: 8px; transition: .25s;
        }
        .submit-btn:hover { background: #173e5c; }
        .login-text { margin-top: 22px; font-size: 13px; text-align: center; color: #38566c; }
        .login-text a { color: #20577e; font-weight: 700; text-decoration: none; }
        .login-text a:hover { text-decoration: underline; }
        @media (max-width: 550px) { header { flex-wrap: wrap; justify-content: center; } .signup-box { padding: 25px 20px; } .req-list { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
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

<main class="container">
    <div class="signup-box">
        <h1>Create your account</h1>
        <p class="subtitle">A little support for your university journey.</p>

        <?php if ($error !== ""): ?>
            <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="signup.php" id="signupForm">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($fullName); ?>" placeholder="Your full name" required>
            </div>
            <div class="form-group">
                <label for="email">Official Student Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>"
                       pattern="^[a-zA-Z0-9._%+-]+@student\.mindcare\.edu\.my$"
                       title="Please use your official student email ending with @student.mindcare.edu.my"
                       placeholder="e.g. aisyah@student.mindcare.edu.my" required>
                <div class="hint-text" id="emailHint">Must end with <strong>@student.mindcare.edu.my</strong></div>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number (Optional)</label>
                <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" placeholder="e.g. 012-3456789">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Create a strong password" minlength="8" required>
                <div class="strength-meter"><div class="strength-bar" id="strengthBar"></div></div>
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

        <p class="login-text">
            Already have an account? <a href="login.php">Sign In</a>
        </p>
    </div>
</main>

<script>
const emailInput = document.getElementById("email");
const emailHint = document.getElementById("emailHint");
const studentDomainRegex = /^[a-zA-Z0-9._%+-]+@student\.mindcare\.edu\.my$/i;

emailInput.addEventListener("input", function() {
    const val = emailInput.value.trim();
    if (!val) {
        emailHint.className = "hint-text";
        emailHint.innerHTML = 'Must end with <strong>@student.mindcare.edu.my</strong>';
    } else if (studentDomainRegex.test(val)) {
        emailHint.className = "hint-text valid";
        emailHint.textContent = "✓ Valid official student email format.";
    } else {
        emailHint.className = "hint-text invalid";
        emailHint.textContent = "✗ Invalid domain. Use @student.mindcare.edu.my";
    }
});

const passInput = document.getElementById("password");
const confirmInput = document.getElementById("confirm_password");
const strengthBar = document.getElementById("strengthBar");
const strengthLabel = document.getElementById("strengthLabel");
const matchHint = document.getElementById("matchHint");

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

passInput.addEventListener("input", checkStrength);
confirmInput.addEventListener("input", checkMatch);
</script>
</body>
</html>
