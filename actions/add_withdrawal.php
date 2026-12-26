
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

    // Get authenticated shop ID
    $shopId = (int) $_SESSION["shop_id"];

    // Get submitted values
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

    // Validate withdrawal date
    $dateObject = DateTime::createFromFormat("!Y-m-d", $withdrawalDate);

    if (
        !$dateObject ||
        $dateObject->format("Y-m-d") !== $withdrawalDate
    ) {
        redirectWithdrawal("invalid");
    }

    try {

        // Save withdrawal to database
        $sql = "INSERT INTO withdrawals (
                    shop_id,
                    amount,
                    reason,
                    payment_method,
                    withdrawal_date
                )
                VALUES (
                    :shop_id,
                    :amount,
                    :reason,
                    :payment_method,
                    :withdrawal_date
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "shop_id" => $shopId,
            "amount" => $amount,
            "reason" => $description,
            "payment_method" => $paymentMethod,
            "withdrawal_date" => $withdrawalDate
        ]);

        redirectWithdrawal("added");

    } catch (Throwable $e) {

        error_log("BizFlow withdrawal error: " . $e->getMessage());

        redirectWithdrawal("error");
    }
