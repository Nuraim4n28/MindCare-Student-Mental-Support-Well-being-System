<?php
session_start();

if (isset($_SESSION["mindcareLoggedIn"]) && $_SESSION["mindcareLoggedIn"] === true) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    require_once "db.php";

    $name = trim($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirmPassword"] ?? "";

    if ($name === "" || $email === "" || $password === "" || $confirmPassword === "") {

        $error = "Please complete all fields.";

    } elseif (strlen($name) > 100) {

        $error = "Name must not exceed 100 characters.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($email) > 100) {

        $error = "Email address is too long.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match. Please try again.";

    } else {

        try {

            $check = $conn->prepare(
                "SELECT user_id FROM users WHERE email = ?"
            );

            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $error = "This email is already registered.";

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO users (full_name, email, password)
                     VALUES (?, ?, ?)"
                );

                $stmt->bind_param(
                    "sss",
                    $name,
                    $email,
                    $hashedPassword
                );

                if ($stmt->execute()) {

                    $newUserId = (int)$conn->insert_id;

                    session_regenerate_id(true);

                    $_SESSION["mindcareLoggedIn"] = true;
                    $_SESSION["user_id"] = $newUserId;
                    $_SESSION["mindcareName"] = $name;
                    $_SESSION["user_name"] = $name;
                    $_SESSION["user_email"] = $email;

                    $stmt->close();
                    $check->close();
                    $conn->close();

                    header("Location: dashboard.php");
                    exit();

                } else {

                    $error = "Registration failed. Please try again.";

                }

                $stmt->close();
            }

            $check->close();

        } catch (mysqli_sql_exception $e) {

            error_log("MindCare Signup Error: " . $e->getMessage());

            if ($e->getCode() == 1062) {
                $error = "This email is already registered.";
            } else {
                $error = "Unable to create your account. Please try again.";
            }
        }
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare | Sign Up</title>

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
            text-decoration: none;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand img {
            width: 45px;
            height: 45px;
            object-fit: contain;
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

        .signup-box {
            width: 100%;
            max-width: 430px;
            background: white;
            border: 2px solid #dce8f1;
            border-radius: 18px;
            padding: 32px;
            box-shadow: 0 10px 30px rgba(40, 80, 110, .08);
        }

        .signup-box h1 {
            color: #234e6e;
            font-size: 27px;
            margin-bottom: 10px;
        }

        .subtitle {
            font-size: 14px;
            color: #526c80;
            margin-bottom: 27px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 18px;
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
            margin-top: 10px;
            transition: .3s;
        }

        .submit-btn:hover {
            background: #173e5c;
        }

        .login-text {
            margin-top: 25px;
            font-size: 13px;
            text-align: center;
        }

        .login-text a {
            color: #20577e;
            font-weight: bold;
            text-decoration: none;
        }

        .login-text a:hover {
            text-decoration: underline;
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

            .signup-box {
                padding: 25px 22px;
            }

            .brand img {
                width: 35px;
                height: 35px;
            }
        }
    </style>

</head>

<body>

    <header>

        <a href="index.html" class="brand logo">
            <img src="gambar/logo.png" alt="MindCare Logo">
            <span>MindCare</span>
        </a>

        <nav>
            <a href="index.html">Home</a>
            <a href="login.php">Sign In</a>
            <a href="signup.php" class="signup-link">Sign Up</a>
        </nav>

    </header>

    <main class="container">

        <div class="signup-box">

            <h1>Create your account</h1>

            <p class="subtitle">
                A little support for your university journey.
            </p>

            <?php if (!empty($error)): ?>

                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>

            <form id="signupForm" method="POST" action="signup.php">

                <div class="form-group">

                    <label for="name">Name</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Your full name"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="email">Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        maxlength="100"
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
                        placeholder="Create a password"
                        minlength="8"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirmPassword">Confirm Password</label>

                    <input
                        type="password"
                        id="confirmPassword"
                        name="confirmPassword"
                        placeholder="Re-enter your password"
                        minlength="8"
                        required
                    >

                </div>

                <button type="submit" class="submit-btn">
                    Create Account
                </button>

            </form>

            <p class="login-text">
                Already have an account?
                <a href="login.php">Sign In</a>
            </p>

        </div>

    </main>

</body>

</html>