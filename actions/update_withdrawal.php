
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Redirect back to withdrawals page
    function redirectWithdrawal($status) {
        header("Location: ../index.php?page=withdrawals&status=" . urlencode($status));
        exit();
    }

    // Confirm user is logged in
    if (!isset($_SESSION["user_id"]) || !isset($_SESSION["shop_id"])) {
        header("Location: ../auth/login.php");
        exit();
    }

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        redirectWithdrawal("invalid");
    }

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Get authenticated shop ID
    $shopId = (int) $_SESSION["shop_id"];

    // Get submitted values
    $withdrawalId = filter_var(
        $_POST["withdrawal_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $description = trim($_POST["description"] ?? "");
    $amount = trim($_POST["amount"] ?? "");
    $paymentMethod = $_POST["payment_method"] ?? "";
    $withdrawalDate = $_POST["withdrawal_date"] ?? "";

    // Allowed payment methods
    $allowedPayments = [
        "CASH",
        "MOBILE_MONEY",
        "BANK"
    ];

    // Validate withdrawal ID
    if (!$withdrawalId || $withdrawalId <= 0) {
        redirectWithdrawal("invalid");
    }

    // Validate description
    if ($description === "" || strlen($description) > 255) {
        redirectWithdrawal("invalid");
    }

    // Validate amount
    if (
        !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) ||
        (float) $amount <= 0
    ) {
        redirectWithdrawal("invalid");
    }

    // Validate payment method
    if (!in_array($paymentMethod, $allowedPayments, true)) {
        redirectWithdrawal("invalid");
    }

    // Validate date
    $dateObject = DateTime::createFromFormat("!Y-m-d", $withdrawalDate);

    if (
        !$dateObject ||
        $dateObject->format("Y-m-d") !== $withdrawalDate
    ) {
        redirectWithdrawal("invalid");
    }

    try {

        // Update only a withdrawal belonging to this shop
        $sql = "UPDATE withdrawals
                SET
                    amount = :amount,
                    reason = :reason,
                    payment_method = :payment_method,
                    withdrawal_date = :withdrawal_date
                WHERE withdrawal_id = :withdrawal_id
                AND shop_id = :shop_id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "amount" => $amount,
            "reason" => $description,
            "payment_method" => $paymentMethod,
            "withdrawal_date" => $withdrawalDate,
            "withdrawal_id" => $withdrawalId,
            "shop_id" => $shopId
        ]);

        redirectWithdrawal("updated");

    } catch (Throwable $e) {

        error_log("BizFlow withdrawal update error: " . $e->getMessage());

        redirectWithdrawal("error");
    }
