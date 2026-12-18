
<?php

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";

// Make sure the user is logged in
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["shop_id"])) {
    header("Location: ../auth/login.php");
    exit();
}

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../index.php?page=inventory");
    exit();
}

// Verify the CSRF token
if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
    exit("Invalid request. Please refresh the page and try again.");
}

// Get and clean form information
$productName = trim($_POST["product_name"] ?? "");
$category = trim($_POST["category"] ?? "");
$description = trim($_POST["description"] ?? "");
$costPrice = $_POST["cost_price"] ?? "";
$sellingPrice = $_POST["selling_price"] ?? "";
$quantity = $_POST["quantity"] ?? "";
$lowStockLevel = $_POST["low_stock_level"] ?? "5";

// Validate required fields
if (
    $productName === "" ||
    $category === "" ||
    !is_numeric($costPrice) ||
    !is_numeric($sellingPrice) ||
    !ctype_digit((string)$quantity) ||
    !ctype_digit((string)$lowStockLevel)
) {
    header("Location: ../index.php?page=inventory&status=invalid");
    exit();
}

$costPrice = (float)$costPrice;
$sellingPrice = (float)$sellingPrice;
$quantity = (int)$quantity;
$lowStockLevel = (int)$lowStockLevel;

// Additional price validation
if (
    $costPrice < 0 ||
    $sellingPrice <= 0 ||
    $quantity < 0 ||
    $lowStockLevel < 0
) {
    header("Location: ../index.php?page=inventory&status=invalid");
    exit();
}

try {

    $sql = "INSERT INTO products (
                shop_id,
                product_name,
                category,
                description,
                cost_price,
                selling_price,
                quantity,
                low_stock_level
            ) VALUES (
                :shop_id,
                :product_name,
                :category,
                :description,
                :cost_price,
                :selling_price,
                :quantity,
                :low_stock_level
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        "shop_id" => $_SESSION["shop_id"],
        "product_name" => $productName,
        "category" => $category,
        "description" => $description,
        "cost_price" => $costPrice,
        "selling_price" => $sellingPrice,
        "quantity" => $quantity,
        "low_stock_level" => $lowStockLevel
    ]);

    header("Location: ../index.php?page=inventory&status=added");
    exit();

} catch (PDOException $e) {

    error_log("BizFlow product creation error: " . $e->getMessage());

    header("Location: ../index.php?page=inventory&status=error");
    exit();
}
