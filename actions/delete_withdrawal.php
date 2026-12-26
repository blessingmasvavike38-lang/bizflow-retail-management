
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Redirect back to withdrawals page
    function redirectWithdrawal($status) {
        header("Location: ../index.php?page=withdrawals&status=" . urlencode($status));
        exit();
    }

    // Check authentication
    if (!isset($_SESSION["user_id"]) || !isset($_SESSION["shop_id"])) {
        header("Location: ../auth/login.php");
        exit();
    }

    // Accept POST requests only
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        redirectWithdrawal("invalid");
    }

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Get withdrawal ID
    $withdrawalId = filter_var(
        $_POST["withdrawal_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$withdrawalId || $withdrawalId <= 0) {
        redirectWithdrawal("invalid");
    }

    // Get authenticated shop ID
    $shopId = (int) $_SESSION["shop_id"];

    try {

        // Delete only a withdrawal belonging to this shop
        $sql = "DELETE FROM withdrawals
                WHERE withdrawal_id = :withdrawal_id
                AND shop_id = :shop_id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "withdrawal_id" => $withdrawalId,
            "shop_id" => $shopId
        ]);

        if ($stmt->rowCount() > 0) {
            redirectWithdrawal("deleted");
        }

        redirectWithdrawal("not_found");

    } catch (Throwable $e) {

        error_log("BizFlow withdrawal deletion error: " . $e->getMessage());

        redirectWithdrawal("error");
    }
