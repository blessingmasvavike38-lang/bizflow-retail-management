<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    $error = "";

    if (isset($_SESSION["user_id"])) {
        header("Location: ../index.php");
        exit();
    }

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $email = strtolower(trim($_POST["email"] ?? ""));
        $password = $_POST["password"] ?? "";

        if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {

            $error = "Invalid form submission. Please try again.";

        } elseif ($email === "" || $password === "") {

            $error = "Please enter your email and password.";

        } else {

            try {

                // Find user and associated shop
                $sql = "SELECT
                            users.user_id,
                            users.full_name,
                            users.email,
                            users.password_hash,
                            shops.shop_id,
                            shops.shop_name,
                            shops.currency
                        FROM users
                        INNER JOIN shops
                            ON users.user_id = shops.owner_id
                        WHERE users.email = ?
                        LIMIT 1";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([$email]);

                $user = $stmt->fetch();

                // Verify password
                if (
                    $user &&
                    password_verify($password, $user["password_hash"])
                ) {

                    // Prevent session fixation
                    session_regenerate_id(true);

                    // Store authenticated user details
                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["shop_id"] = $user["shop_id"];
                    $_SESSION["shop_name"] = $user["shop_name"];
                    $_SESSION["currency"] = $user["currency"];

                    // Redirect to dashboard
                    header("Location: ../index.php");
                    exit();

                } else {

                    $error = "Incorrect email address or password.";
                }

            } catch (PDOException $e) {

                error_log("Login error: " . $e->getMessage());

                $error = "Unable to log in right now. Please try again.";
            }
        }
    }

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | BizFlow</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/auth.css">

</head>

<body class="auth-body">

    <div class="auth-container">

        <div class="auth-card">

            <h1>BizFlow</h1>

            <h2>Welcome back</h2>

            <p class="auth-description">
                Login to manage your business.
            </p>

            <?php if (isset($_GET["registered"])): ?>

                <div class="success-message">
                    Account created successfully.
                    You can now log in.
                </div>

            <?php endif; ?>

            <?php if ($error !== ""): ?>

                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(generateCsrfToken()); ?>"
                >

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    required
                    autocomplete="username"
                    value="<?php echo htmlspecialchars($email ?? ''); ?>"
                >

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >

                <button type="submit" class="auth-button">
                    Login
                </button>

            </form>

            <p class="auth-switch">
                Don't have an account?
                <a href="register.php">Register here</a>
            </p>

        </div>

    </div>

</body>
</html>
