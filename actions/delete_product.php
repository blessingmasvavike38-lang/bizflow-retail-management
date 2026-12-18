
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Check that the user is logged in
    if (!isset($_SESSION["user_id"]) || !isset($_SESSION["shop_id"])) {
        header("Location: ../auth/login.php");
        exit();
    }

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php?page=inventory");
        exit();
    }

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Validate product ID
    $productId = $_POST["product_id"] ?? "";

    if (!ctype_digit((string)$productId) || (int)$productId <= 0) {
        header("Location: ../index.php?page=inventory&status=invalid");
        exit();
    }

    try {

        $pdo->beginTransaction();

        // Lock the product and verify that it belongs to this shop
        $sql = "SELECT product_id
                FROM products
                WHERE product_id = :product_id
                AND shop_id = :shop_id
                FOR UPDATE";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "product_id" => (int)$productId,
            "shop_id" => $_SESSION["shop_id"]
        ]);

        $product = $stmt->fetch();

        if (!$product) {
            $pdo->rollBack();

            header("Location: ../index.php?page=inventory&status=not_found");
            exit();
        }

        // Check whether this product has appeared in a sale
        $sql = "SELECT COUNT(*)
                FROM sale_items
                WHERE product_id = :product_id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "product_id" => (int)$productId
        ]);

        $salesCount = (int)$stmt->fetchColumn();

        if ($salesCount > 0) {

            $pdo->rollBack();

            header("Location: ../index.php?page=inventory&status=has_sales");
            exit();
        }

        // Delete the product
        $sql = "DELETE FROM products
                WHERE product_id = :product_id
                AND shop_id = :shop_id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "product_id" => (int)$productId,
            "shop_id" => $_SESSION["shop_id"]
        ]);

        $pdo->commit();

        header("Location: ../index.php?page=inventory&status=deleted");
        exit();

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log("BizFlow product deletion error: " . $e->getMessage());

        header("Location: ../index.php?page=inventory&status=error");
        exit();
    }
