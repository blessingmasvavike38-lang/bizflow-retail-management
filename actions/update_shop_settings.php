
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php?page=settings");
        exit;
    }

    // Check authentication
    if (empty($_SESSION["user_id"]) || empty($_SESSION["shop_id"])) {
        header("Location: ../auth/login.php");
        exit;
    }

    $userId = $_SESSION["user_id"];
    $shopId = $_SESSION["shop_id"];

    // Verify CSRF token
    if (
        !isset($_POST["csrf_token"]) ||
        !verifyCsrfToken($_POST["csrf_token"])
    ) {
        die("Invalid security token.");
    }

    // Get form data
    $shopName = trim($_POST["shop_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $currency = $_POST["currency"] ?? "";

    // Validate input
    if ($shopName === "") {
        die("Shop name is required.");
    }

    if (!in_array($currency, ["USD", "ZiG"], true)) {
        die("Invalid currency selected.");
    }

    if (strlen($shopName) > 150) {
        die("Shop name is too long.");
    }

    if (strlen($phone) > 30) {
        die("Phone number is too long.");
    }

    try {

        // Update shop information
        $updateSql = "
            UPDATE shops
            SET
                shop_name = :shop_name,
                phone = :phone,
                address = :address,
                currency = :currency
            WHERE shop_id = :shop_id
            AND owner_id = :owner_id
        ";

        $updateStmt = $pdo->prepare($updateSql);

        $updateStmt->execute([
            "shop_name" => $shopName,
            "phone" => $phone,
            "address" => $address,
            "currency" => $currency,
            "shop_id" => $shopId,
            "owner_id" => $userId
        ]);

        // Update session currency
        $_SESSION["currency"] = $currency;

        header("Location: ../index.php?page=settings&status=updated");
        exit;

    } catch (PDOException $e) {

        error_log("Shop settings update error: " . $e->getMessage());

        die("Unable to update shop settings. Please try again.");

    }

?>
