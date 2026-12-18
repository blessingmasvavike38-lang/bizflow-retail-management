
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Check login
    if (!isset($_SESSION["user_id"]) || !isset($_SESSION["shop_id"])) {
        header("Location: ../auth/login.php");
        exit();
    }

    // Only allow form submissions
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php?page=inventory");
        exit();
    }

    // Check CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Get submitted information
    $productId = $_POST["product_id"] ?? "";
    $productName = trim($_POST["product_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $costPrice = $_POST["cost_price"] ?? "";
    $sellingPrice = $_POST["selling_price"] ?? "";
    $quantity = $_POST["quantity"] ?? "";
    $lowStockLevel = $_POST["low_stock_level"] ?? "";

    // Validate input
    if (
        !ctype_digit((string)$productId) ||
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

        // Update only a product belonging to this shop
        $sql = "UPDATE products
                SET product_name = :product_name,
                    category = :category,
                    description = :description,
                    cost_price = :cost_price,
                    selling_price = :selling_price,
                    quantity = :quantity,
                    low_stock_level = :low_stock_level
                WHERE product_id = :product_id
                AND shop_id = :shop_id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "product_name" => $productName,
            "category" => $category,
            "description" => $description,
            "cost_price" => $costPrice,
            "selling_price" => $sellingPrice,
            "quantity" => $quantity,
            "low_stock_level" => $lowStockLevel,
            "product_id" => (int)$productId,
            "shop_id" => $_SESSION["shop_id"]
        ]);

        header("Location: ../index.php?page=inventory&status=updated");
        exit();

    } catch (PDOException $e) {

        error_log("BizFlow product update error: " . $e->getMessage());

        header("Location: ../index.php?page=inventory&status=error");
        exit();
    }
