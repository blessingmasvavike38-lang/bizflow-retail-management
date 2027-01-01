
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

    // Get submitted passwords
    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    // Validate empty fields
    if (
        $currentPassword === "" ||
        $newPassword === "" ||
        $confirmPassword === ""
    ) {
        header("Location: ../index.php?page=settings&status=password_empty");
        exit;
    }

    // Validate new password length
    if (strlen($newPassword) < 8) {
        header("Location: ../index.php?page=settings&status=password_short");
        exit;
    }

    // Check password confirmation
    if ($newPassword !== $confirmPassword) {
        header("Location: ../index.php?page=settings&status=password_mismatch");
        exit;
    }

    try {

        // Retrieve current password hash
        $sql = "
            SELECT password_hash
            FROM users
            WHERE user_id = :user_id
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "user_id" => $userId
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($currentPassword, $user["password_hash"])) {
            header("Location: ../index.php?page=settings&status=wrong_password");
            exit;
        }

        // Hash the new password
        $newPasswordHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        // Update password in database
        $updateSql = "
            UPDATE users
            SET password_hash = :password_hash
            WHERE user_id = :user_id
        ";

        $updateStmt = $pdo->prepare($updateSql);

        $updateStmt->execute([
            "password_hash" => $newPasswordHash,
            "user_id" => $userId
        ]);

        header("Location: ../index.php?page=settings&status=password_updated");
        exit;

    } catch (PDOException $e) {

        error_log("Password update error: " . $e->getMessage());

        header("Location: ../index.php?page=settings&status=password_error");
        exit;

    }

?>