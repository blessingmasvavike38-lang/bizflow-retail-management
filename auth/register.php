<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    $error = "";

    if (isset($_SESSION["user_id"])) {
        header("Location: ../index.php");
        exit();
    }

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = strtolower(trim($_POST["email"] ?? ""));
        $shopName = trim($_POST["shop_name"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";
        $currency = $_POST["currency"] ?? "";

        // Check CSRF token
        if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {

            $error = "Invalid form submission. Please try again.";

        } elseif (
            $fullName === "" ||
            $email === "" ||
            $shopName === "" ||
            $password === ""
        ) {

            $error = "Please complete all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } elseif (strlen($password) < 8) {

            $error = "Password must contain at least 8 characters.";

        } elseif ($password !== $confirmPassword) {

            $error = "Passwords do not match.";

        } elseif (!in_array($currency, ["USD", "ZiG"], true)) {

            $error = "Please select a valid currency.";

        } else {

            try {

                // Hash the password
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Start database transaction
                $pdo->beginTransaction();

                // Create owner account
                $sql = "INSERT INTO users
                        (full_name, email, password_hash)
                        VALUES (?, ?, ?)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $fullName,
                    $email,
                    $passwordHash
                ]);

                $userId = $pdo->lastInsertId();

                // Create the owner's shop
                $sql = "INSERT INTO shops
                        (owner_id, shop_name, currency)
                        VALUES (?, ?, ?)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $userId,
                    $shopName,
                    $currency
                ]);

                // Both records created successfully
                $pdo->commit();

                // Redirect to login
                header("Location: login.php?registered=1");
                exit();

            } catch (PDOException $e) {

                // Undo incomplete database changes
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                // Duplicate email
                if ($e->getCode() === "23000") {
                    $error = "This email address may already be registered.";
                } else {
                    error_log("Registration error: " . $e->getMessage());
                    $error = "Unable to create your account. Please try again.";
                }
            }
        }
    }

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | BizFlow</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/auth.css">

</head>

<body class="auth-body">

    <div class="auth-container">

        <div class="auth-card">

            <h1>BizFlow</h1>

            <h2>Create your account</h2>

            <p class="auth-description">
                Register your business to get started.
            </p>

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

                <label>Full Name</label>

                <input
                    type="text"
                    name="full_name"
                    required
                    maxlength="100"
                    value="<?php echo htmlspecialchars($fullName ?? ''); ?>"
                >

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    required
                    maxlength="150"
                    value="<?php echo htmlspecialchars($email ?? ''); ?>"
                >

                <label>Shop Name</label>

                <input
                    type="text"
                    name="shop_name"
                    required
                    maxlength="150"
                    value="<?php echo htmlspecialchars($shopName ?? ''); ?>"
                >

                <label>Business Currency</label>

                <select name="currency" required>

                    <option value="">Select currency</option>

                    <option value="USD"
                        <?php echo (($currency ?? '') === 'USD') ? 'selected' : ''; ?>>
                        USD
                    </option>

                    <option value="ZiG"
                        <?php echo (($currency ?? '') === 'ZiG') ? 'selected' : ''; ?>>
                        ZiG
                    </option>

                </select>

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    required
                    minlength="8"
                >

                <label>Confirm Password</label>

                <input
                    type="password"
                    name="confirm_password"
                    required
                    minlength="8"
                >

                <button type="submit" class="auth-button">
                    Create Account
                </button>

            </form>

            <p class="auth-switch">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>

        </div>

    </div>

</body>
</html>
