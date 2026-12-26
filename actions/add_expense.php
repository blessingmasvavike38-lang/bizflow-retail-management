
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Redirect back to the Expenses page
    function redirectExpense($status) {
        header("Location: ../index.php?page=expenses&status=" . urlencode($status));
        exit();
    }

    // Check authentication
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

    // Get and validate form information
    $shopId = (int) $_SESSION["shop_id"];

    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $amount = trim($_POST["amount"] ?? "");
    $paymentMethod = $_POST["payment_method"] ?? "";
    $expenseDate = $_POST["expense_date"] ?? "";

    // Allowed categories
    $allowedCategories = [
        "Rent",
        "Utilities",
        "Transport",
        "Salaries",
        "Repairs",
        "Supplies",
        "Other"
    ];

    // Allowed payment methods
    $allowedPayments = [
        "CASH",
        "MOBILE_MONEY",
        "BANK"
    ];

    // Validate description
    if (
        $description === "" ||
        strlen($description) > 255
    ) {
        redirectExpense("invalid");
    }

    // Validate category
    if (!in_array($category, $allowedCategories, true)) {
        redirectExpense("invalid");
    }

    // Validate amount (up to 10 digits and 2 decimal places)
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

    // Validate expense date
    $dateObject = DateTime::createFromFormat("!Y-m-d", $expenseDate);

    if (
        !$dateObject ||
        $dateObject->format("Y-m-d") !== $expenseDate
    ) {
        redirectExpense("invalid");
    }

    try {

        // Save expense for the authenticated shop
        $sql = "INSERT INTO expenses (
                    shop_id,
                    description,
                    category,
                    amount,
                    payment_method,
                    expense_date
                )
                VALUES (
                    :shop_id,
                    :description,
                    :category,
                    :amount,
                    :payment_method,
                    :expense_date
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "shop_id" => $shopId,
            "description" => $description,
            "category" => $category,
            "amount" => $amount,
            "payment_method" => $paymentMethod,
            "expense_date" => $expenseDate
        ]);

        // Expense saved successfully
        redirectExpense("added");

    } catch (Throwable $e) {

        error_log("BizFlow expense error: " . $e->getMessage());

        redirectExpense("error");
    }

