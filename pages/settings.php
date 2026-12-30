
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Get logged-in user and shop
    $userId = $_SESSION["user_id"];
    $shopId = $_SESSION["shop_id"];
    $csrfToken = generateCsrfToken();

    // Get account information
    $userSql = "
        SELECT full_name, email
        FROM users
        WHERE user_id = :user_id
        LIMIT 1
    ";

    $userStmt = $pdo->prepare($userSql);

    $userStmt->execute([
        "user_id" => $userId
    ]);

    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    // Get shop information belonging to the logged-in owner
    $shopSql = "
        SELECT shop_name, phone, address, currency
        FROM shops
        WHERE shop_id = :shop_id
        AND owner_id = :owner_id
        LIMIT 1
    ";

    $shopStmt = $pdo->prepare($shopSql);

    $shopStmt->execute([
        "shop_id" => $shopId,
        "owner_id" => $userId
    ]);

    $shop = $shopStmt->fetch(PDO::FETCH_ASSOC);

    // Check whether records were found
    if (!$user || !$shop) {
        die("Unable to retrieve account or shop information.");
    }

?>

<div class="page-heading">
    <h1>Settings</h1>
    <p>View and manage your shop and account information.</p>
</div>


<?php if (isset($_GET["status"])): ?>

    <div class="content-panel">

        <?php if ($_GET["status"] === "updated"): ?>

            <p style="color: #16A34A; font-weight: bold;">
                Shop information successfully updated!
            </p>

        <?php elseif ($_GET["status"] === "account_updated"): ?>

            <p style="color: #16A34A; font-weight: bold;">
                Account information successfully updated!
            </p>

        <?php endif; ?>

    </div>

<?php endif; ?>

<div class="content-panel">

    <h3 class="panel-heading">Shop Information</h3>

    <p>
        <strong>Shop Name:</strong>
        <?= htmlspecialchars($shop["shop_name"]) ?>
    </p>

    <p>
        <strong>Phone:</strong>
        <?= htmlspecialchars($shop["phone"] ?? "") ?>
    </p>

    <p>
        <strong>Address:</strong>
        <?= htmlspecialchars($shop["address"] ?? "") ?>
    </p>

    <p>
        <strong>Currency:</strong>
        <?= htmlspecialchars($shop["currency"]) ?>
    </p>

</div>

<div class="content-panel">

    <h3 class="panel-heading">Account Information</h3>

    <p>
        <strong>Full Name:</strong>
        <?= htmlspecialchars($user["full_name"]) ?>
    </p>

    <p>
        <strong>Email:</strong>
        <?= htmlspecialchars($user["email"]) ?>
    </p>

</div>



<div class="content-panel">

    <h3 class="panel-heading">Edit Account Information</h3>

    <form method="POST" action="actions/update_account_settings.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken) ?>"
        >

        <div class="form-group">

            <label for="full_name">Full Name</label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                value="<?= htmlspecialchars($user["full_name"]) ?>"
                maxlength="150"
                required
            >

        </div>

        <div class="form-group">

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($user["email"]) ?>"
                required
            >

        </div>

        <button type="submit" class="btn-primary">
            Update Account Information
        </button>

    </form>

</div>



<div class="content-panel">

    <h3 class="panel-heading">Edit Shop Information</h3>

    <form method="POST" action="actions/update_shop_settings.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken) ?>"
        >

        <div class="form-group">

            <label for="shop_name">Shop Name</label>

            <input
                type="text"
                id="shop_name"
                name="shop_name"
                value="<?= htmlspecialchars($shop["shop_name"]) ?>"
                maxlength="150"
                required
            >

        </div>

        <div class="form-group">

            <label for="phone">Phone Number</label>

            <input
                type="text"
                id="phone"
                name="phone"
                value="<?= htmlspecialchars($shop["phone"] ?? "") ?>"
                maxlength="30"
            >

        </div>

        <div class="form-group">

            <label for="address">Shop Address</label>

            <textarea
                id="address"
                name="address"
                rows="3"
            ><?= htmlspecialchars($shop["address"] ?? "") ?></textarea>

        </div>

        <div class="form-group">

            <label for="currency">Shop Currency</label>

            <select id="currency" name="currency" required>

                <option value="USD"
                    <?= $shop["currency"] === "USD" ? "selected" : "" ?>>
                    USD
                </option>

                <option value="ZiG"
                    <?= $shop["currency"] === "ZiG" ? "selected" : "" ?>>
                    ZiG
                </option>

            </select>

        </div>

        <button type="submit" class="btn-primary">
            Update Shop Information
        </button>

    </form>

</div>
