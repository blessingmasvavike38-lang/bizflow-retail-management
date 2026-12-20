
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Redirect helper
    function redirectSale($status) {
        header("Location: ../index.php?page=sales&status=" . urlencode($status));
        exit();
    }

    // Check authentication
    if (
        !isset($_SESSION["user_id"]) ||
        !isset($_SESSION["shop_id"])
    ) {
        header("Location: ../auth/login.php");
        exit();
    }

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        redirectSale("invalid");
    }

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Get logged-in shop
    $shopId = (int)$_SESSION["shop_id"];

    // Validate payment method
    $paymentMethod = $_POST["payment_method"] ?? "";

    $allowedPayments = [
        "CASH",
        "MOBILE_MONEY",
        "BANK"
    ];

    if (!in_array($paymentMethod, $allowedPayments, true)) {
        redirectSale("invalid");
    }

    // Decode cart information
    $cartData = json_decode($_POST["cart"] ?? "", true);

    // Validate cart
    if (
        !is_array($cartData) ||
        empty($cartData) ||
        count($cartData) > 100
    ) {
        redirectSale("invalid");
    }

    // Validate and combine submitted cart items
    $cartItems = [];

    foreach ($cartData as $item) {

        if (
            !is_array($item) ||
            !isset($item["product_id"]) ||
            !isset($item["quantity"]) ||
            !is_int($item["product_id"]) ||
            !is_int($item["quantity"]) ||
            $item["product_id"] <= 0 ||
            $item["quantity"] <= 0
        ) {
            redirectSale("invalid");
        }

        $productId = $item["product_id"];
        $quantity = $item["quantity"];

        if (!isset($cartItems[$productId])) {
            $cartItems[$productId] = 0;
        }

        $cartItems[$productId] += $quantity;

        // Prevent unreasonable quantities
        if ($cartItems[$productId] > 1000000) {
            redirectSale("invalid");
        }
    }

    // Convert database decimal prices to cents.
    // This avoids using floating-point arithmetic for money.
    function decimalToCents($value) {

        $value = (string)$value;

        if (!preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
            throw new RuntimeException("Invalid product price.");
        }

        $parts = explode(".", $value);

        $whole = (int)$parts[0];
        $fraction = str_pad($parts[1] ?? "0", 2, "0");

        return ($whole * 100) + (int)$fraction;
    }

    try {

        // Start database transaction
        $pdo->beginTransaction();

        $validatedItems = [];
        $totalCents = 0;

        // Retrieve and lock each product
        $productSql = "SELECT
                            product_id,
                            product_name,
                            cost_price,
                            selling_price,
                            quantity
                        FROM products
                        WHERE product_id = :product_id
                        AND shop_id = :shop_id
                        FOR UPDATE";

        $productStmt = $pdo->prepare($productSql);

        foreach ($cartItems as $productId => $requestedQuantity) {

            $productStmt->execute([
                "product_id" => $productId,
                "shop_id" => $shopId
            ]);

            $product = $productStmt->fetch(PDO::FETCH_ASSOC);

            // Product does not belong to this shop or no longer exists
            if (!$product) {
                throw new DomainException("Product unavailable.");
            }

            // Check available stock
            if ((int)$product["quantity"] < $requestedQuantity) {
                throw new DomainException("Insufficient stock.");
            }

            // Use actual database prices
            $sellingPriceCents = decimalToCents($product["selling_price"]);

            $costPrice = $product["cost_price"];
            $sellingPrice = $product["selling_price"];

            // Calculate subtotal
            $subtotalCents = $sellingPriceCents * $requestedQuantity;

            $totalCents += $subtotalCents;

            $validatedItems[] = [
                "product_id" => (int)$product["product_id"],
                "product_name" => $product["product_name"],
                "cost_price" => $costPrice,
                "selling_price" => $sellingPrice,
                "quantity" => $requestedQuantity
            ];
        }

        // Generate a unique human-readable sale number
        $saleNumber = "BF-" . date("YmdHis") . "-" .
                    strtoupper(bin2hex(random_bytes(3)));

        // Convert total cents to a decimal string
        $totalAmount = intdiv($totalCents, 100) . "." .
                    str_pad((string)($totalCents % 100), 2, "0", STR_PAD_LEFT);

        // Create main sale record
        $saleSql = "INSERT INTO sales (
                        shop_id,
                        sale_number,
                        total_amount,
                        payment_method
                    ) VALUES (
                        :shop_id,
                        :sale_number,
                        :total_amount,
                        :payment_method
                    )";

        $saleStmt = $pdo->prepare($saleSql);

        $saleStmt->execute([
            "shop_id" => $shopId,
            "sale_number" => $saleNumber,
            "total_amount" => $totalAmount,
            "payment_method" => $paymentMethod
        ]);

        $saleId = $pdo->lastInsertId();

        // Prepare sale item insertion
        $itemSql = "INSERT INTO sale_items (
                        sale_id,
                        product_id,
                        product_name,
                        cost_price,
                        selling_price,
                        quantity
                    ) VALUES (
                        :sale_id,
                        :product_id,
                        :product_name,
                        :cost_price,
                        :selling_price,
                        :quantity
                    )";

        $itemStmt = $pdo->prepare($itemSql);

        // Prepare stock deduction
        $stockSql = "UPDATE products
                    SET quantity = quantity - :deduct_quantity
                    WHERE product_id = :product_id
                    AND shop_id = :shop_id
                    AND quantity >= :required_quantity";

        $stockStmt = $pdo->prepare($stockSql);

        foreach ($validatedItems as $item) {

            // Save historical sale item
            $itemStmt->execute([
                "sale_id" => $saleId,
                "product_id" => $item["product_id"],
                "product_name" => $item["product_name"],
                "cost_price" => $item["cost_price"],
                "selling_price" => $item["selling_price"],
                "quantity" => $item["quantity"]
            ]);

            // Deduct stock
            $stockStmt->execute([
                "deduct_quantity" => $item["quantity"],
                "product_id" => $item["product_id"],
                "shop_id" => $shopId,
                "required_quantity" => $item["quantity"]
            ]);

            if ($stockStmt->rowCount() !== 1) {
                throw new DomainException("Stock update failed.");
            }
        }

        // Commit sale and stock changes together
        $pdo->commit();

        // Redirect after successful sale
        redirectSale("completed");

    } catch (DomainException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log("BizFlow sale validation error: " . $e->getMessage());

        redirectSale("stock_error");

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log("BizFlow sale processing error: " . $e->getMessage());

        redirectSale("error");
    }
