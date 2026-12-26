
<?php

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";

// Redirect back to expenses
function redirectExpense($status) {
    header("Location: ../index.php?page=expenses&status=" . urlencode($status));
    exit();
}

// Check authentication
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["shop_id"])) {
    header("Location: ../auth/login.php");
    exit();
}

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirectExpense("invalid");
}

// Verify CSRF token
if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
    exit("Invalid request. Please refresh the page and try again.");
}

// Get expense ID
$expenseId = filter_var(
    $_POST["expense_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$expenseId || $expenseId <= 0) {
    redirectExpense("invalid");
}

// Get authenticated shop ID
$shopId = (int) $_SESSION["shop_id"];

try {

    // Delete only an expense belonging to this shop
    $sql = "DELETE FROM expenses
            WHERE expense_id = :expense_id
            AND shop_id = :shop_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        "expense_id" => $expenseId,
        "shop_id" => $shopId
    ]);

    if ($stmt->rowCount() > 0) {
        redirectExpense("deleted");
    }

    redirectExpense("not_found");

} catch (Throwable $e) {

    error_log("BizFlow expense deletion error: " . $e->getMessage());

    redirectExpense("error");
}
