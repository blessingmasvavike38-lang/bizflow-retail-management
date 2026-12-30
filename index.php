<?php
    
    // 1. Check whether the user is logged in
    require_once __DIR__ . "/includes/require_login.php";
    require_once __DIR__ . "/config/database.php";

    // Availaible Application Pages
    $pages = [
        "dashboard" => "Dashboard",
        "inventory" => "Inventory",
        "sales" => "Sales",
        "expenses" => "Expenses",
        "withdrawals" => "Withdrawals",
        "reports" => "Reports",
        "reconciliation" => "Cash Reconciliation",
        "settings" => "Settings"
    ];

    //Get the requested page
    $currentPage = $_GET["page"] ?? "dashboard";

    //Only allow recognised pages
    if (!array_key_exists($currentPage, $pages))
        {
            $currentPage = "dashboard";
        }

        $pageTitle = $pages[$currentPage];

            // Dashboard calculations
    $shopId = $_SESSION["shop_id"];
    $currency = $_SESSION["currency"] ?? "USD";

    // Default dashboard values
    $todaySales = 0;
    $todayGrossProfit = 0;
    $totalProducts = 0;
    $lowStockItems = 0;
    $recentSales = [];

    if ($currentPage === "dashboard") {

        // Get today's sales
        $salesSql = "
            SELECT COALESCE(SUM(total_amount), 0)
            FROM sales
            WHERE shop_id = :shop_id
            AND sale_date >= CURDATE()
            AND sale_date < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        ";

        $salesStmt = $pdo->prepare($salesSql);
        $salesStmt->execute(["shop_id" => $shopId]);

        $todaySales = (float) $salesStmt->fetchColumn();


        // Get today's cost of goods sold
        $cogsSql = "
            SELECT COALESCE(SUM(si.cost_price * si.quantity), 0)
            FROM sale_items si
            INNER JOIN sales s ON si.sale_id = s.sale_id
            WHERE s.shop_id = :shop_id
            AND s.sale_date >= CURDATE()
            AND s.sale_date < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        ";

        $cogsStmt = $pdo->prepare($cogsSql);
        $cogsStmt->execute(["shop_id" => $shopId]);

        $todayCogs = (float) $cogsStmt->fetchColumn();

        // Calculate today's gross profit
        $todayGrossProfit = $todaySales - $todayCogs;


        // Get total products
        $productsSql = "
            SELECT COUNT(*)
            FROM products
            WHERE shop_id = :shop_id
        ";

        $productsStmt = $pdo->prepare($productsSql);
        $productsStmt->execute(["shop_id" => $shopId]);

        $totalProducts = (int) $productsStmt->fetchColumn();

        // Get low-stock products
        $lowStockSql = "
            SELECT COUNT(*)
            FROM products
            WHERE shop_id = :shop_id
            AND quantity > 0
            AND quantity <= low_stock_level
        ";

        $lowStockStmt = $pdo->prepare($lowStockSql);
        $lowStockStmt->execute(["shop_id" => $shopId]);

        $lowStockItems = (int) $lowStockStmt->fetchColumn();


        // Get low-stock product details
        $lowStockProductsSql = "
            SELECT
                product_id,
                product_name,
                quantity,
                low_stock_level
            FROM products
            WHERE shop_id = :shop_id
            AND quantity > 0
            AND quantity <= low_stock_level
            ORDER BY quantity ASC
            LIMIT 5
        ";

        $lowStockProductsStmt = $pdo->prepare($lowStockProductsSql);

        $lowStockProductsStmt->execute([
            "shop_id" => $shopId
        ]);

        $lowStockProducts = $lowStockProductsStmt->fetchAll(PDO::FETCH_ASSOC);


            // Get the latest 5 sales
    $recentSalesSql = "
        SELECT
            sale_number,
            sale_date,
            payment_method,
            total_amount
        FROM sales
        WHERE shop_id = :shop_id
        ORDER BY sale_date DESC
        LIMIT 5
    ";

    $recentSalesStmt = $pdo->prepare($recentSalesSql);

    $recentSalesStmt->execute([
        "shop_id" => $shopId
    ]);

    $recentSales = $recentSalesStmt->fetchAll(PDO::FETCH_ASSOC);
    }
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?> | BizFlow</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="page-<?php echo htmlspecialchars($currentPage); ?>">
    
    <div class="app-shell">

        <!-- Sidebar -->
         <?php include "includes/sidebar.php"; ?>

         <div class="sidebar-overlay" onclick="closeSidebar()"></div>

         <!-- Main application area -->
          <div class="main-area">

            <!-- Top Navigation -->
             <header class="topbar">

                <div class="topbar-left">

                    <button class="menu-toggle" onclick="toggleSidebar()">≡</button>

                    <div>
                        <h3><?php echo htmlspecialchars($pageTitle); ?></h3>
                        <p>Business Management System</p>
                    </div>
                </div>

                <div class="topbar-right">

                    <span>My Shop</span>

                    <div class="owner-avatar">
                        0
                    </div>

                </div>

             </header>

             <!-- Page content -->
            <main class="page-content">

                <?php if ($currentPage === "dashboard"): ?>

                    <div class="page-heading">
                        <h1>Business Overview</h1>
                        <p>Welcome to your BizFlow dashboard.</p>
                    </div>

                    <!-- Dashboard cards -->
                    <div class="summary-grid">

                        <div class="summary-card">
                            <div class="card-icon">$</div>
                            <p class="card-label">Today's Sales</p>
                            <h2 class="card-value">
                                <?= htmlspecialchars($currency) ?>
                                <?= number_format($todaySales, 2) ?>
                            </h2>
                            <p class="card-note">Total sales recorded today</p>
                        </div>

                        <div class="summary-card">
                            <div class="card-icon">↗</div>
                            <p class="card-label">Gross Profit</p>
                            <h2 class="card-value">
                                <?= htmlspecialchars($currency) ?>
                                <?= number_format($todayGrossProfit, 2) ?>
                            </h2>
                            <p class="card-note">Sales less cost of goods sold</p>
                        </div>

                        <div class="summary-card">
                            <div class="card-icon">▣</div>
                            <p class="card-label">Total Products</p>
                            <h2 class="card-value">
                                <?= number_format($totalProducts) ?>
                            </h2>
                            <p class="card-note">Products in your stock</p>
                        </div>

                        <div class="summary-card">
                            <div class="card-icon">!</div>
                            <p class="card-label">Low Stock Items</p>
                            <h2 class="card-value">
                                <?= number_format($lowStockItems) ?>
                            </h2>
                            <p class="card-note">Products requiring attention</p>
                        </div>

                    </div>

                    <!-- Recent sales panel -->
                    <div class="content-panel">

                        <h3 class="panel-heading">Recent Sales</h3>

                        <?php if (empty($recentSales)): ?>

                            <p class="empty-message">
                                No sales have been recorded yet.
                            </p>

                        <?php else: ?>

                            <div class="table-container">

                                <table class="data-table">

                                    <thead>
                                        <tr>
                                            <th>Sale Number</th>
                                            <th>Date</th>
                                            <th>Payment Method</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($recentSales as $sale): ?>

                                            <tr>

                                                <td>
                                                    <?= htmlspecialchars($sale["sale_number"]) ?>
                                                </td>

                                                <td>
                                                    <?= date(
                                                        "d M Y, H:i",
                                                        strtotime($sale["sale_date"])
                                                    ) ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($sale["payment_method"]) ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($currency) ?>
                                                    <?= number_format($sale["total_amount"], 2) ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- Low Stock Alerts Panel -->
                    <div class="content-panel">

                        <h3 class="panel-heading">Low Stock Alerts</h3>

                        <?php if (empty($lowStockProducts)): ?>

                            <p class="empty-message">
                                Great! No products are currently running low on stock.
                            </p>

                        <?php else: ?>

                            <div class="table-container">

                                <table class="data-table">

                                    <thead>
                                        <tr>
                                            <th>Product Name</th>
                                            <th>Current Stock</th>
                                            <th>Low Stock Level</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($lowStockProducts as $product): ?>

                                            <tr>

                                                <td>
                                                    <?= htmlspecialchars($product["product_name"]) ?>
                                                </td>

                                                <td>
                                                    <?= (int) $product["quantity"] ?>
                                                </td>

                                                <td>
                                                    <?= (int) $product["low_stock_level"] ?>
                                                </td>

                                                <td>
                                                    Low Stock
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- Quick Actions Panel -->
                    <div class="content-panel">

                        <h3 class="panel-heading">Quick Actions</h3>

                        <div class="quick-actions">

                            <a href="index.php?page=sales" class="quick-action-btn">
                                + Record a Sale
                            </a>

                            <a href="index.php?page=inventory" class="quick-action-btn">
                                + Manage Inventory
                            </a>

                            <a href="index.php?page=expenses" class="quick-action-btn">
                                + Record an Expense
                            </a>

                            <a href="index.php?page=reports" class="quick-action-btn">
                                View Reports
                            </a>

                        </div>

                    </div>


                <?php else: ?>

                    <?php

                        $pageFile = __DIR__ . "/pages/" . $currentPage . ".php";

                        if (file_exists($pageFile)) {
                            include $pageFile;
                        } else {
                            echo "<div class='content-panel'>";
                            echo "<p class='empty-message'>This page is not available yet.</p>";
                            echo "</div>";
                        }

                    ?>

                <?php endif; ?>

            </main>

          </div>

    </div>

<script src="assets/js/main.js"></script>

</body>
</html>