
<?php
session_start();

if (isset($_SESSION["mindcareLoggedIn"]) && $_SESSION["mindcareLoggedIn"] === true) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    require_once "db.php";

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Please enter your email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, full_name, email, password
             FROM users
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["mindcareLoggedIn"] = true;
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["mindcareName"] = $user["full_name"];
                $_SESSION["user_name"] = $user["full_name"];
                $_SESSION["user_email"] = $user["email"];

                $stmt->close();
                $conn->close();

                header("Location: dashboard.php");
                exit();

            } else {
                $error = "Incorrect email or password.";
            }

        } else {
            $error = "Incorrect email or password.";
        }

        $stmt->close();
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Login</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            color: #263d50;
            background: linear-gradient(135deg, #f7fbff, #e8f3fb, #f5f8ff);
        }

        header {
            min-height: 85px;
            padding: 15px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            box-shadow: 0 3px 15px rgba(30, 70, 100, .07);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #285d82;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        nav a {
            color: #38566c;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        nav a:hover {
            color: #17547f;
            text-decoration: underline;
        }

        nav .signup-link {
            background: #285d82;
            color: white;
            padding: 11px 22px;
            border-radius: 25px;
        }

        .container {
            min-height: calc(100vh - 85px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            background: white;
            border: 2px solid #dce8f1;
            border-radius: 18px;
            padding: 35px 30px;
            box-shadow: 0 10px 30px rgba(40, 80, 110, .08);
        }

        .login-box h1 {
            color: #234e6e;
            font-size: 27px;
            margin-bottom: 10px;
        }

        .subtitle {
            font-size: 14px;
            color: #526c80;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 9px;
        }

        input {
            width: 100%;
            height: 43px;
            padding: 10px;
            border: 1px solid #b9ccda;
            border-radius: 6px;
            font-size: 14px;
            color: #263d50;
        }

        input:focus {
            outline: 2px solid #285d82;
            outline-offset: 2px;
        }

        .forgot {
            display: block;
            color: #20577e;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            margin: 0 0 25px;
        }

        .forgot:hover {
            text-decoration: underline;
        }

        .submit-btn {
            width: 100%;
            height: 45px;
            background: #285d82;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            transition: .3s;
        }

        .submit-btn:hover {
            background: #173e5c;
        }

        .register-text {
            margin-top: 25px;
            font-size: 13px;
            text-align: center;
        }

        .register-text a {
            color: #20577e;
            font-weight: bold;
            text-decoration: none;
        }

        .register-text a:hover {
            text-decoration: underline;
        }

        .privacy {
            margin-top: 30px;
            font-size: 12px;
            color: #61798b;
            text-align: center;
        }

        .error-message {
            background: #fff0f0;
            color: #c0392b;
            border: 1px solid #f1caca;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        @media(max-width:550px) {
            header {
                padding: 15px 5%;
            }

            nav {
                gap: 13px;
            }

            nav a {
                font-size: 12px;
            }

            .login-box {
                padding: 28px 22px;
            }
        }
    </style>
</head>

<body>

    <header>

        <div class="logo">MindCare</div>

        <nav>
            <a href="index.html">Home</a>
            <a href="login.php">Sign In</a>
            <a href="signup.php" class="signup-link">Sign Up</a>
        </nav>

    </header>

    <main class="container">

        <div class="login-box">

            <h1>Welcome back</h1>

            <p class="subtitle">
                Sign in to your MindCare account.
            </p>

            <?php if (!empty($error)): ?>

                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="login.php">

                <div class="form-group">

                    <label for="email">Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >

                </div>

                <a href="#" class="forgot" id="forgotPassword">
                    Forgot Password?
                </a>

                <button type="submit" class="submit-btn">
                    Sign In
                </button>

            </form>

            <p class="register-text">
                New to MindCare?
                <a href="signup.php">Sign Up</a>
            </p>

            <p class="privacy">
                Your wellbeing information deserves privacy.
            </p>

        </div>

    </main>

    <script>
        document.getElementById("forgotPassword").addEventListener("click", function(event) {

            event.preventDefault();

            alert("Password reset is not connected yet. Please contact MindCare support.");

        });
    </script>

</body>

</html>
