
<?php

    require_once __DIR__ . "/../config/database.php";

    // Get the logged-in shop ID
    $shopId = $_SESSION["shop_id"];

    // Get search, category and stock filters
    $search = trim($_GET["search"] ?? "");
    $categoryFilter = trim($_GET["category"] ?? "");
    $stockFilter = trim($_GET["stock"] ?? "");

    // Get available categories belonging to this shop
    $categorySql = "SELECT DISTINCT category
                    FROM products
                    WHERE shop_id = :shop_id
                    ORDER BY category ASC";

    $categoryStmt = $pdo->prepare($categorySql);
    $categoryStmt->execute(["shop_id" => $shopId]);

    $categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

    // Build products query
    $sql = "SELECT
                product_id,
                product_name,
                category,
                description,
                cost_price,
                selling_price,
                quantity,
                low_stock_level
            FROM products
            WHERE shop_id = :shop_id";

    $params = [
        "shop_id" => $shopId
    ];

    // Apply name search
    if ($search !== "") {
        $sql .= " AND product_name LIKE :search";
        $params["search"] = "%" . $search . "%";
    }

    // Apply category filter
    if ($categoryFilter !== "" && in_array($categoryFilter, $categories, true)) {
        $sql .= " AND category = :category";
        $params["category"] = $categoryFilter;
    }

    // Apply stock status filter
    if ($stockFilter === "in_stock") {

        $sql .= " AND quantity > low_stock_level";

    } elseif ($stockFilter === "low_stock") {

        $sql .= " AND quantity > 0 AND quantity <= low_stock_level";

    } elseif ($stockFilter === "out_of_stock") {

        $sql .= " AND quantity = 0";

    }


    $sql .= " ORDER BY product_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $products = $stmt->fetchAll();



    // Calculate inventory statistics using ALL products
    // belonging to the logged-in shop.

    $statsSql = "SELECT
                    COUNT(*) AS total_products,

                    COALESCE(SUM(
                        CASE
                            WHEN quantity > 0
                            AND quantity <= low_stock_level
                            THEN 1 ELSE 0
                        END
                    ), 0) AS low_stock_count,

                    COALESCE(SUM(
                        CASE
                            WHEN quantity = 0
                            THEN 1 ELSE 0
                        END
                    ), 0) AS out_of_stock_count,

                    COALESCE(SUM(
                        cost_price * quantity
                    ), 0) AS inventory_value

                FROM products
                WHERE shop_id = :shop_id";

    $statsStmt = $pdo->prepare($statsSql);

    $statsStmt->execute([
        "shop_id" => $shopId
    ]);

    $stats = $statsStmt->fetch();

    // Store the statistics in variables
    $totalProducts = (int)$stats["total_products"];
    $lowStockCount = (int)$stats["low_stock_count"];
    $outOfStockCount = (int)$stats["out_of_stock_count"];
    $inventoryValue = (float)$stats["inventory_value"];


    // Currency selected by the shop
    $currency = $_SESSION["currency"] ?? "USD";

?>


    <div class="page-heading">

        <div>
            <h2>Inventory Management</h2>
            <p>Manage your shop products and stock levels.</p>
        </div>

        <a href="#add-product-form" class="btn btn-primary">
            + Add Product
        </a>

    </div>

<!-- Feedback messages -->

<?php if (isset($_GET["status"])): ?>

    <?php if ($_GET["status"] === "added"): ?>

        <div class="success-message">
            Product successfully added to your inventory.
        </div>

    <?php elseif ($_GET["status"] === "updated"): ?>

        <div class="success-message">
            Product details successfully updated.
        </div>

    <?php elseif ($_GET["status"] === "deleted"): ?>

        <div class="success-message">
            Product successfully deleted.
        </div>

    <?php elseif ($_GET["status"] === "has_sales"): ?>

        <div class="error-message">
            This product cannot be deleted because it has existing sales records.
        </div>

    <?php elseif ($_GET["status"] === "not_found"): ?>

        <div class="error-message">
            Product not found or you do not have permission to delete it.
        </div>

    <?php elseif ($_GET["status"] === "invalid"): ?>

        <div class="error-message">
            Invalid product information. Please try again.
        </div>

    <?php elseif ($_GET["status"] === "error"): ?>

        <div class="error-message">
            Something went wrong while processing your request.
        </div>

    <?php endif; ?>

<?php endif; ?>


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

    <div class="summary-card">
        <p>Out of Stock</p>
        <h2><?php echo $outOfStockCount; ?></h2>
    </div>

    <div class="summary-card">
        <p>Inventory Cost Value</p>
        <h2>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format($inventoryValue, 2); ?>
        </h2>
    </div>

</div>


<!-- Add product form -->

<div class="panel" id="add-product-form">

    <div class="panel-header">
        <h3>Add New Product</h3>
    </div>

    <form action="actions/add_product.php" method="POST"
          class="product-form">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars(generateCsrfToken()); ?>"
        >

        <div class="form-grid">

            <div class="form-group">

                <label for="product_name">Product Name</label>

                <input
                    type="text"
                    id="product_name"
                    name="product_name"
                    placeholder="e.g. Samsung Television"
                    maxlength="150"
                    required
                >

            </div>


            <div class="form-group">

                <label for="category">Category</label>

                <select id="category" name="category" required>

                    <option value="">Select category</option>
                    <option value="Electronics">Electronics</option>
                    <option value="Shoes">Shoes</option>
                    <option value="Clothing">Clothing</option>
                    <option value="Groceries">Groceries</option>
                    <option value="Household">Household</option>
                    <option value="Other">Other</option>

                </select>

            </div>


            <div class="form-group">

                <label for="cost_price">Cost Price</label>

                <input
                    type="number"
                    id="cost_price"
                    name="cost_price"
                    min="0"
                    step="0.01"
                    placeholder="0.00"
                    required
                >

            </div>


            <div class="form-group">

                <label for="selling_price">Selling Price</label>

                <input
                    type="number"
                    id="selling_price"
                    name="selling_price"
                    min="0.01"
                    step="0.01"
                    placeholder="0.00"
                    required
                >

            </div>


            <div class="form-group">

                <label for="quantity">Quantity</label>

                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    min="0"
                    step="1"
                    value="0"
                    required
                >

            </div>


            <div class="form-group">

                <label for="low_stock_level">Low Stock Alert Level</label>

                <input
                    type="number"
                    id="low_stock_level"
                    name="low_stock_level"
                    min="0"
                    step="1"
                    value="5"
                    required
                >

            </div>

        </div>


        <div class="form-group">

            <label for="description">Product Description (Optional)</label>

            <textarea
                id="description"
                name="description"
                rows="3"
                placeholder="Enter additional product information..."
            ></textarea>

        </div>


        <button type="submit" class="btn btn-primary">
            Save Product
        </button>

    </form>

</div>


<!-- Product Search and Filters -->

<form action="index.php" method="GET"
      class="search-form" id="inventory-filter-form">

    <input type="hidden" name="page" value="inventory">

    <!-- Search by product name -->
    <input
        type="text"
        name="search"
        id="inventory-search"
        placeholder="Search products by name..."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <!-- Filter by category -->
    <select name="category" id="inventory-category">

        <option value="">All Categories</option>

        <?php foreach ($categories as $category): ?>

            <option
                value="<?php echo htmlspecialchars($category); ?>"
                <?php echo ($categoryFilter === $category) ? "selected" : ""; ?>
            >
                <?php echo htmlspecialchars($category); ?>
            </option>

        <?php endforeach; ?>

    </select>

    <!-- Filter by stock status -->
    <select name="stock" id="inventory-stock">

        <option value="">All Stock</option>

        <option value="in_stock"
            <?php echo ($stockFilter === "in_stock") ? "selected" : ""; ?>>
            In Stock
        </option>

        <option value="low_stock"
            <?php echo ($stockFilter === "low_stock") ? "selected" : ""; ?>>
            Low Stock
        </option>

        <option value="out_of_stock"
            <?php echo ($stockFilter === "out_of_stock") ? "selected" : ""; ?>>
            Out of Stock
        </option>

    </select>

    <button type="submit" class="btn btn-primary">
        Search
    </button>

    <button type="button" class="btn btn-secondary"
            id="clear-inventory-filters">
        Clear
    </button>

</form>



<!-- Products table -->

<div class="panel" id="products-table">

    <div class="panel-header">
        <h3 id="inventory-results">All Products</h3>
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
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($products as $product): ?>

                        <?php

                        $quantity = (int)$product["quantity"];
                        $lowLevel = (int)$product["low_stock_level"];

                        ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($product["product_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($product["category"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($currency); ?>
                                <?php echo number_format((float)$product["cost_price"], 2); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($currency); ?>
                                <?php echo number_format((float)$product["selling_price"], 2); ?>
                            </td>

                            <td>
                                <?php echo $quantity; ?>
                            </td>


                            <td>

                                <?php if ($quantity == 0): ?>

                                    <span class="stock-low">Out of Stock</span>

                                <?php elseif ($quantity <= $lowLevel): ?>

                                    <span class="stock-low">Low Stock</span>

                                <?php else: ?>

                                    <span class="stock-good">In Stock</span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <details class="edit-product">

                                <button
                                    type="button"
                                    class="close-edit"
                                    onclick="this.closest('details').open = false;"
                                    aria-label="Close edit form"
                                >
                                    &times;
                                </button>

                                    <summary class="btn btn-primary">
                                        Edit
                                    </summary>

                                    <form action="actions/update_product.php" method="POST"
                                        class="edit-product-form">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo htmlspecialchars(generateCsrfToken()); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?php echo (int)$product["product_id"]; ?>"
                                        >

                                        <div class="form-group">
                                            <label>Product Name</label>
                                            <input
                                                type="text"
                                                name="product_name"
                                                maxlength="150"
                                                value="<?php echo htmlspecialchars($product["product_name"]); ?>"
                                                required
                                            >
                                        </div>

                                        <div class="form-group">
                                            <label>Category</label>
                                            <input
                                                type="text"
                                                name="category"
                                                maxlength="100"
                                                value="<?php echo htmlspecialchars($product["category"]); ?>"
                                                required
                                            >
                                        </div>

                                        <div class="form-group">
                                            <label>Cost Price</label>
                                            <input
                                                type="number"
                                                name="cost_price"
                                                min="0"
                                                step="0.01"
                                                value="<?php echo htmlspecialchars($product["cost_price"]); ?>"
                                                required
                                            >
                                        </div>

                                        <div class="form-group">
                                            <label>Selling Price</label>
                                            <input
                                                type="number"
                                                name="selling_price"
                                                min="0.01"
                                                step="0.01"
                                                value="<?php echo htmlspecialchars($product["selling_price"]); ?>"
                                                required
                                            >
                                        </div>

                                        <div class="form-group">
                                            <label>Quantity</label>
                                            <input
                                                type="number"
                                                name="quantity"
                                                min="0"
                                                step="1"
                                                value="<?php echo (int)$product["quantity"]; ?>"
                                                required
                                            >
                                        </div>

                                        <div class="form-group">
                                            <label>Low Stock Alert Level</label>
                                            <input
                                                type="number"
                                                name="low_stock_level"
                                                min="0"
                                                step="1"
                                                value="<?php echo (int)$product["low_stock_level"]; ?>"
                                                required
                                            >
                                        </div>

                                        <div class="form-group">
                                            <label>Description</label>
                                            <textarea name="description" rows="3"><?php
                                                echo htmlspecialchars($product["description"] ?? "");
                                            ?></textarea>
                                        </div>

                                        <button type="submit" class="btn btn-primary">
                                            Save Changes
                                        </button>

                                    </form>

                                </details>


                                <form action="actions/delete_product.php" 
                                      method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this product?');">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars(generateCsrfToken()); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?php echo (int)$product["product_id"]; ?>"
                                    >

                                    <button type="submit" class="btn btn-danger">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>
