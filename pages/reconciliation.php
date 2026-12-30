
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Get logged-in shop
    $shopId = $_SESSION["shop_id"];
    $currency = $_SESSION["currency"] ?? "USD";

    // Generate CSRF token
    $csrfToken = generateCsrfToken();

    // Get selected reconciliation date
    $dateInput = $_GET["date"] ?? date("Y-m-d");

    $dateObject = DateTime::createFromFormat("!Y-m-d", $dateInput);

    if (
        $dateObject &&
        $dateObject->format("Y-m-d") === $dateInput
    ) {
        $reconciliationDate = $dateInput;
    } else {
        $reconciliationDate = date("Y-m-d");
    }

    // Get cash sales
    $cashSalesSql = "
        SELECT COALESCE(SUM(total_amount), 0)
        FROM sales
        WHERE shop_id = :shop_id
        AND payment_method = 'CASH'
        AND sale_date >= :start_date
        AND sale_date < DATE_ADD(:end_date, INTERVAL 1 DAY)
    ";

    $cashSalesStmt = $pdo->prepare($cashSalesSql);
    $cashSalesStmt->execute([
        "shop_id" => $shopId,
        "start_date" => $reconciliationDate,
        "end_date" => $reconciliationDate
    ]);

    $cashSales = (float) $cashSalesStmt->fetchColumn();

    // Get cash expenses
    $cashExpensesSql = "
        SELECT COALESCE(SUM(amount), 0)
        FROM expenses
        WHERE shop_id = :shop_id
        AND payment_method = 'CASH'
        AND expense_date = :expense_date
    ";

    $cashExpensesStmt = $pdo->prepare($cashExpensesSql);
    $cashExpensesStmt->execute([
        "shop_id" => $shopId,
        "expense_date" => $reconciliationDate
    ]);

    $cashExpenses = (float) $cashExpensesStmt->fetchColumn();

    // Get cash withdrawals
    $cashWithdrawalsSql = "
        SELECT COALESCE(SUM(amount), 0)
        FROM withdrawals
        WHERE shop_id = :shop_id
        AND payment_method = 'CASH'
        AND withdrawal_date = :withdrawal_date
    ";

    $cashWithdrawalsStmt = $pdo->prepare($cashWithdrawalsSql);
    $cashWithdrawalsStmt->execute([
        "shop_id" => $shopId,
        "withdrawal_date" => $reconciliationDate
    ]);

    $cashWithdrawals = (float) $cashWithdrawalsStmt->fetchColumn();

    // Retrieve previously saved reconciliation for this date
    $reconciliationSql = "
        SELECT opening_cash, actual_cash, notes
        FROM daily_reconciliations
        WHERE shop_id = :shop_id
        AND reconciliation_date = :reconciliation_date
        LIMIT 1
    ";

    $reconciliationStmt = $pdo->prepare($reconciliationSql);

    $reconciliationStmt->execute([
        "shop_id" => $shopId,
        "reconciliation_date" => $reconciliationDate
    ]);

    $savedReconciliation = $reconciliationStmt->fetch(PDO::FETCH_ASSOC);

    // Use saved values when available; otherwise use defaults
    $openingCash = $savedReconciliation
        ? $savedReconciliation["opening_cash"]
        : "0.00";

    $actualCash = $savedReconciliation
        ? $savedReconciliation["actual_cash"]
        : "";

    $notes = $savedReconciliation
        ? ($savedReconciliation["notes"] ?? "")
        : "";

?>

<div class="page-heading">
    <h1>Daily Cash Reconciliation</h1>
    <p>Compare your recorded cash transactions with the physical cash in your shop.</p>
</div>


<div class="content-panel">

    <h3 class="panel-heading">Select Reconciliation Date</h3>

    <form method="GET" action="index.php">

        <input type="hidden" name="page" value="reconciliation">

        <div class="form-group">

            <label for="date">Reconciliation Date</label>

            <input
                type="date"
                id="date"
                name="date"
                value="<?= htmlspecialchars($reconciliationDate) ?>"
                required
            >

        </div>

        <button type="submit" class="btn-primary">
            Load Date
        </button>

    </form>

</div>


<div class="content-panel">

    <h3 class="panel-heading">Cash Reconciliation Summary</h3>

    <p><strong>Date:</strong> <?= htmlspecialchars($reconciliationDate) ?></p>

    <p>
        <strong>Cash Sales:</strong>
        <?= htmlspecialchars($currency) ?>
        <?= number_format($cashSales, 2) ?>
    </p>

    <p>
        <strong>Cash Expenses:</strong>
        <?= htmlspecialchars($currency) ?>
        <?= number_format($cashExpenses, 2) ?>
    </p>

    <p>
        <strong>Cash Withdrawals:</strong>
        <?= htmlspecialchars($currency) ?>
        <?= number_format($cashWithdrawals, 2) ?>
    </p>

</div>


<div class="content-panel">

    <h3 class="panel-heading">Complete Cash Reconciliation</h3>

    <form method="POST" action="actions/save_reconciliation.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken) ?>"
        >

        <input
            type="hidden"
            name="reconciliation_date"
            value="<?= htmlspecialchars($reconciliationDate) ?>"
        >

        <div class="form-group">

            <label for="opening_cash">
                Opening Cash Balance (<?= htmlspecialchars($currency) ?>)
            </label>

            <input
                type="number"
                id="opening_cash"
                name="opening_cash"
                min="0"
                step="0.01"
                value="<?= htmlspecialchars((string) $openingCash) ?>"
                required
            >

        </div>

        <div class="form-group">

            <label for="actual_cash">
                Actual Cash Counted (<?= htmlspecialchars($currency) ?>)
            </label>

            <input
                type="number"
                id="actual_cash"
                name="actual_cash"
                min="0"
                step="0.01"
                value="<?= htmlspecialchars((string) $actualCash) ?>"
                required
            >

        </div>

        <div class="form-group">

            <label for="notes">Notes (Optional)</label>

            <textarea
                id="notes"
                name="notes"
                rows="3"
                placeholder="Enter any observations about the cash count..."
            ><?= htmlspecialchars($notes) ?></textarea>

        </div>

        <button type="submit" class="btn-primary">
            Save Reconciliation
        </button>

    </form>

</div>
