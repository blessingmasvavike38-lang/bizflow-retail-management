
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php?page=settings");
        exit;
    }

    // Check authentication
    if (empty($_SESSION["user_id"])) {
        header("Location: ../auth/login.php");
        exit;
    }

    $userId = $_SESSION["user_id"];

    // Verify CSRF token
    if (
        !isset($_POST["csrf_token"]) ||
        !verifyCsrfToken($_POST["csrf_token"])
    ) {
        die("Invalid security token.");
    }

    // Get submitted information
    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    // Validate full name
    if ($fullName === "") {
        die("Full name is required.");
    }

    if (strlen($fullName) > 150) {
        die("Full name is too long.");
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Please enter a valid email address.");
    }

    try {

        // Check whether another account uses this email
        $checkSql = "
            SELECT user_id
            FROM users
            WHERE email = :email
            AND user_id != :user_id
            LIMIT 1
        ";

        $checkStmt = $pdo->prepare($checkSql);

        $checkStmt->execute([
            "email" => $email,
            "user_id" => $userId
        ]);

        if ($checkStmt->fetch()) {
            die("This email address is already being used by another account.");
        }

        // Update account information
        $updateSql = "
            UPDATE users
            SET
                full_name = :full_name,
                email = :email
            WHERE user_id = :user_id
        ";

        $updateStmt = $pdo->prepare($updateSql);

        $updateStmt->execute([
            "full_name" => $fullName,
            "email" => $email,
            "user_id" => $userId
        ]);

        // Update session name if it is being used
        $_SESSION["full_name"] = $fullName;

        header("Location: ../index.php?page=settings&status=account_updated");
        exit;

    } catch (PDOException $e) {

        error_log("Account settings update error: " . $e->getMessage());

        die("Unable to update account information. Please try again.");

    }

?>
