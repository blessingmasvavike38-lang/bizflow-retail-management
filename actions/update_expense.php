
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Redirect back to expenses page
    function redirectExpense($status) {
        header("Location: ../index.php?page=expenses&status=" . urlencode($status));
        exit();
    }

    // Confirm user is logged in
    if (!isset($_SESSION["user_id"]) || !isset($_SESSION["shop_id"])) {
        header("Location: ../auth/login.php");
        exit();
    }

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        redirectExpense("invalid");
    }

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Get authenticated shop ID
    $shopId = (int) $_SESSION["shop_id"];

    // Get submitted values
    $expenseId = filter_var(
        $_POST["expense_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $amount = trim($_POST["amount"] ?? "");
    $paymentMethod = $_POST["payment_method"] ?? "";
    $expenseDate = $_POST["expense_date"] ?? "";

    // Allowed values
    $allowedCategories = [
        "Rent",
        "Utilities",
        "Transport",
        "Salaries",
        "Repairs",
        "Supplies",
        "Other"
    ];

    $allowedPayments = [
        "CASH",
        "MOBILE_MONEY",
        "BANK"
    ];

    // Validate expense ID
    if (!$expenseId || $expenseId <= 0) {
        redirectExpense("invalid");
    }

    // Validate description
    if ($description === "" || strlen($description) > 255) {
        redirectExpense("invalid");
    }

    // Validate category
    if (!in_array($category, $allowedCategories, true)) {
        redirectExpense("invalid");
    }

    // Validate amount
    if (
        !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) ||
        (float) $amount <= 0
    ) {
        redirectExpense("invalid");
    }

    // Validate payment method
    if (!in_array($paymentMethod, $allowedPayments, true)) {
        redirectExpense("invalid");
    }

    // Validate date
    $dateObject = DateTime::createFromFormat("!Y-m-d", $expenseDate);

    if (
        !$dateObject ||
        $dateObject->format("Y-m-d") !== $expenseDate
    ) {
        redirectExpense("invalid");
    }

    try {

        // Update only an expense belonging to this shop
        $sql = "UPDATE expenses
                SET
                    description = :description,
                    category = :category,
                    amount = :amount,
                    payment_method = :payment_method,
                    expense_date = :expense_date
                WHERE expense_id = :expense_id
                AND shop_id = :shop_id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "description" => $description,
            "category" => $category,
            "amount" => $amount,
            "payment_method" => $paymentMethod,
            "expense_date" => $expenseDate,
            "expense_id" => $expenseId,
            "shop_id" => $shopId
        ]);

        redirectExpense("updated");

    } catch (Throwable $e) {

        error_log("BizFlow expense update error: " . $e->getMessage());

        redirectExpense("error");
    }
