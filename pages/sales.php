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

    // Check whether the user is viewing a particular sale
    $isViewingSale = isset($_GET["view"]);

    $selectedSale = null;
    $saleItems = [];

    if ($isViewingSale) {

        $viewSaleId = filter_var(
            $_GET["view"],
            FILTER_VALIDATE_INT
        );

        if ($viewSaleId && $viewSaleId > 0) {

            // Get the selected sale belonging to this shop
            $saleSql = "SELECT
                            sale_id,
                            sale_number,
                            total_amount,
                            payment_method,
                            sale_date
                        FROM sales
                        WHERE sale_id = :sale_id
                        AND shop_id = :shop_id";

            $saleStmt = $pdo->prepare($saleSql);

            $saleStmt->execute([
                "sale_id" => $viewSaleId,
                "shop_id" => $shopId
            ]);

            $selectedSale = $saleStmt->fetch(PDO::FETCH_ASSOC);

            // Get products belonging to this sale
            if ($selectedSale) {

                $itemsSql = "SELECT
                                product_name,
                                selling_price,
                                quantity
                            FROM sale_items
                            WHERE sale_id = :sale_id
                            ORDER BY sale_item_id ASC";

                $itemsStmt = $pdo->prepare($itemsSql);

                $itemsStmt->execute([
                    "sale_id" => $selectedSale["sale_id"]
                ]);

                $saleItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }

    // Get the latest 20 sales for this shop
    $salesSql = "SELECT
                    sale_id,
                    sale_number,
                    total_amount,
                    payment_method,
                    sale_date
                FROM sales
                WHERE shop_id = :shop_id
                ORDER BY sale_date DESC, sale_id DESC
                LIMIT 20";

    $salesStmt = $pdo->prepare($salesSql);
    $salesStmt->execute(["shop_id" => $shopId]);

    $salesHistory = $salesStmt->fetchAll(PDO::FETCH_ASSOC);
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

    <div
        class="sales-feedback sales-feedback-<?php echo htmlspecialchars($messages[$status]["type"]); ?>"
        role="alert"
        id="sales-feedback"
    >
        <strong>
            <?php echo $messages[$status]["type"] === "success" ? "✓ " : "⚠ "; ?>
            <?php echo htmlspecialchars($messages[$status]["text"]); ?>
        </strong>
    </div>

<?php endif; ?>


<?php if ($isViewingSale): ?>

    <?php if ($selectedSale): ?>

        <!-- SELECTED SALE DETAILS -->
        <div class="panel sale-details-panel">

            <div class="panel-header">
                <div>
                    <h3>Sale Details</h3>
                    <p>
                        <?php echo htmlspecialchars($selectedSale["sale_number"]); ?>
                    </p>
                </div>

                <div class="sale-details-actions no-print">

                    <button
                        type="button"
                        class="btn btn-primary"
                        onclick="window.print()"
                    >
                        Print Receipt
                    </button>

                    <a href="index.php?page=sales" class="btn btn-secondary">
                        Back to Sales
                    </a>

                </div>

            </div>


            <div class="receipt-shop-header">

                <h2>
                    <?php echo htmlspecialchars($_SESSION["shop_name"] ?? "BizFlow Shop"); ?>
                </h2>

                <p>Sales Receipt</p>

            </div>
            

            <div class="sale-details-info">

                <div>
                    <small>Sale Date</small>
                    <strong>
                        <?php echo date(
                            "d M Y, H:i",
                            strtotime($selectedSale["sale_date"])
                        ); ?>
                    </strong>
                </div>

                <div>
                    <small>Payment Method</small>
                    <strong>
                        <?php echo htmlspecialchars(
                            str_replace("_", " ", $selectedSale["payment_method"])
                        ); ?>
                    </strong>
                </div>

            </div>

            <h4>Products Sold</h4>

            <div class="table-responsive">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($saleItems as $item): ?>

                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($item["product_name"]); ?>
                                </td>

                                <td>
                                    <?php echo (int)$item["quantity"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($currency); ?>
                                    <?php echo number_format((float)$item["selling_price"], 2); ?>
                                </td>

                                <td>
                                    <?php
                                        $subtotal = (float)$item["selling_price"]
                                                  * (int)$item["quantity"];
                                    ?>

                                    <?php echo htmlspecialchars($currency); ?>
                                    <?php echo number_format($subtotal, 2); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="sale-details-total">

                <span>Total Sale Amount</span>

                <strong>
                    <?php echo htmlspecialchars($currency); ?>
                    <?php echo number_format(
                        (float)$selectedSale["total_amount"],
                        2
                    ); ?>
                </strong>

            </div>

        </div>

    <?php else: ?>

        <div class="panel">
            <div class="empty-state">
                <h3>Sale Not Found</h3>
                <p>This sale does not exist or you do not have permission to view it.</p>

                <a href="index.php?page=sales" class="btn btn-primary">
                    Back to Sales
                </a>
            </div>
        </div>

    <?php endif; ?>

<?php else: ?>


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

<?php endif; ?>

<!-- SALES HISTORY -->
<div class="panel sales-history-panel">

    <div class="panel-header">
        <h3>Recent Sales</h3>
        <span>Latest 20 transactions</span>
    </div>

    <?php if (empty($salesHistory)): ?>

        <div class="empty-state">
            <p>No sales have been recorded yet.</p>
        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Sale Number</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($salesHistory as $sale): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($sale["sale_number"]); ?>
                            </td>

                            <td>
                                <?php echo date("d M Y, H:i", strtotime($sale["sale_date"])); ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($currency); ?>
                                    <?php echo number_format((float)$sale["total_amount"], 2); ?>
                                </strong>
                            </td>

                            <td>
                                <?php
                                    echo htmlspecialchars(
                                        str_replace("_", " ", $sale["payment_method"])
                                    );
                                ?>
                            </td>

                            <td>
                                <a
                                    href="index.php?page=sales&view=<?php echo (int)$sale["sale_id"]; ?>"
                                    class="btn btn-secondary btn-sm"
                                >
                                    View
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

