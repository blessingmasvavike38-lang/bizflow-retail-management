<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Get the logged-in shop ID
    $shopId = $_SESSION["shop_id"];

    // Get the shop's available products
    $sql = "SELECT
                product_id,
                product_name,
                category,
                selling_price,
                quantity
            FROM products
            WHERE shop_id = :shop_id
            AND quantity > 0
            ORDER BY product_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(["shop_id" => $shopId]);

    $products = $stmt->fetchAll();

    // Get currency
    $currency = $_SESSION["currency"] ?? "USD";

    // Generate CSRF token
    $csrfToken = generateCsrfToken();

?>

<div class="page-header">
    <div>
        <h2>Sales Management</h2>
        <p>Record sales and manage customer purchases.</p>
    </div>
</div>


<?php

    $status = $_GET["status"] ?? "";

    $messages = [
        "completed" => [
            "type" => "success",
            "text" => "Sale completed successfully."
        ],
        "invalid" => [
            "type" => "error",
            "text" => "Invalid sale information. Please try again."
        ],
        "stock_error" => [
            "type" => "error",
            "text" => "One or more products are unavailable or have insufficient stock."
        ],
        "error" => [
            "type" => "error",
            "text" => "Something went wrong while processing the sale."
        ]
    ];

    if (isset($messages[$status])):
?>

    <div class="alert alert-<?php echo $messages[$status]["type"]; ?>">
        <?php echo htmlspecialchars($messages[$status]["text"]); ?>
    </div>

<?php endif; ?>


<div class="sales-layout">

    <!-- LEFT: Product Selection -->
    <div class="panel sales-products-panel">

        <div class="panel-header">
            <h3>Available Products</h3>
            <span><?php echo count($products); ?> products</span>
        </div>

        <div class="sales-search">
            <input
                type="text"
                id="sales-product-search"
                placeholder="Search products..."
            >
        </div>

        <div class="sales-product-grid" id="sales-product-grid">

            <?php if (empty($products)): ?>

                <div class="empty-state">
                    <h3>No Products Available</h3>
                    <p>Add products with available stock before recording sales.</p>
                </div>

            <?php else: ?>

                <?php foreach ($products as $product): ?>

                    <div class="sales-product-card"
                         data-name="<?php echo htmlspecialchars(strtolower($product["product_name"])); ?>">

                        <div class="sales-product-info">

                            <h4>
                                <?php echo htmlspecialchars($product["product_name"]); ?>
                            </h4>

                            <p>
                                <?php echo htmlspecialchars($product["category"] ?? "Uncategorized"); ?>
                            </p>

                            <strong>
                                <?php echo htmlspecialchars($currency); ?>
                                <?php echo number_format((float)$product["selling_price"], 2); ?>
                            </strong>

                            <small>
                                Stock: <?php echo (int)$product["quantity"]; ?>
                            </small>

                        </div>

                        <button
                            type="button"
                            class="btn btn-primary add-to-cart"
                            data-product-id="<?php echo (int)$product["product_id"]; ?>"
                            data-product-name="<?php echo htmlspecialchars($product["product_name"], ENT_QUOTES); ?>"
                            data-price="<?php echo htmlspecialchars($product["selling_price"]); ?>"
                            data-stock="<?php echo (int)$product["quantity"]; ?>"
                        >
                            Add to Sale
                        </button>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>


    <!-- RIGHT: Shopping Cart -->
    <div class="panel sales-cart-panel">

        <div class="panel-header">
            <h3>Current Sale</h3>
        </div>

        <div id="sales-cart-items">

            <div class="empty-state">
                <p>No products added yet.</p>
            </div>

        </div>

        <div class="sales-cart-summary">

            <div class="sales-total">
                <span>Total Amount</span>

                <strong id="sales-total">
                    <?php echo htmlspecialchars($currency); ?> 0.00
                </strong>
            </div>

            <div class="sales-payment">

                <label for="sales-payment-method">
                    Payment Method
                </label>

                <select id="sales-payment-method">
                    <option value="CASH">Cash</option>
                    <option value="MOBILE_MONEY">Mobile Money</option>
                    <option value="BANK">Bank</option>
                </select>

            </div>

            <button
                type="button"
                class="btn btn-primary complete-sale-btn"
                id="complete-sale"
                data-csrf-token="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>"
                disabled
            >
                Complete Sale
            </button>

        </div>

    </div>

</div>
