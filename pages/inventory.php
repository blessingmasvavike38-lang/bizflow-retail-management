<?php 

    // Connect to datbase
    require_once __DIR__ . "/../config/database.php";

    // Get the logged-in shop ID
    $shopId = $_SESSION["shop_id"];

    // Fetch products belonging to this shop
    $sql = "SELECT
                product_id,
                product_name,
                category,
                cost_price,
                selling_price,
                quantity,
                low_stock_level
            FROM products
            WHERE shop_id = :shop_id
            ORDER BY product_name ASC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        "shop_id" => $shopId
    ]);

    $products = $stmt->fetchAll();

    // Calculate total products and low-stock products
    $totalProducts = count($products);

    $lowStockCount = 0;

    foreach ($products as $product) {
        if ($product["quantity"] <= $product["low_stock_level"]) {
            $lowStockCount++;
        }
    }

?>

<div class="page-content">

    <div class="page-heading">
        <div>
            <h2>Inventory Management</h2>
            <p>Manage your shop products and stock levels.</p>
        </div>

        <button class="btn btn-primary" type="button">
            + Add Product
        </button>
    </div>

    <!-- Inventory summary -->
    <div class="summary-grid">

        <div class="summary-card">
            <p>Total Products</p>
            <h2><?php echo $totalProducts; ?></h2>
        </div>

        <div class="summary-card">
            <p>Low Stock Products</p>
            <h2><?php echo $lowStockCount; ?></h2>
        </div>

    </div>

    <!-- Products table -->
     <div class="panel">

        <div class="panel-header">
            <h3>All Products</h3>
        </div>

        <?php if (empty($products)): ?>

            <div class="empty-state">
                <h3>No products yet</h3>
                <p>Your inventory is currently empty.</p>
                <p>Add your first product to get started.</p>
            </div>
        
        <?php else: ?>
            
            <div class="table-container">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Quantity</th>
                            <th>Stock Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <?php 
                                $isLowStock = 
                                    $product["quantity"] <= 
                                    $product["low_stock_level"];
                            ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars(
                                        $product["product_name"]
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars(
                                        $product["category"]
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo number_format(
                                        (float)$product["cost_price"], 2
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo number_format(
                                        (float)$product["selling_price"], 2
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo (int)$product["quantity"]; ?>
                                </td>

                                <td>

                                    <?php if ($isLowStock): ?>

                                        <span class="stock-low">
                                            Low Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="stock-good">
                                            In Stock
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                            <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

     </div>

</div>