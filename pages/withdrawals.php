<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    $shopId = $_SESSION["shop_id"];
    $currency = $_SESSION["currency"] ?? "USD";
    $csrfToken = generateCsrfToken();

    // Get withdrawal summary statistics
    $summarySql = "SELECT
                        COALESCE(SUM(amount), 0) AS total_withdrawals,

                        COALESCE(
                            SUM(
                                CASE
                                    WHEN withdrawal_date = CURDATE() THEN amount
                                    ELSE 0
                                END
                            ),
                            0
                        ) AS todays_withdrawals,

                        COUNT(*) AS total_records

                FROM withdrawals
                WHERE shop_id = :shop_id";

    $summaryStmt = $pdo->prepare($summarySql);

    $summaryStmt->execute([
        "shop_id" => $shopId
    ]);

    $withdrawalSummary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    // Fetch withdrawal history
    $withdrawalsSql = "SELECT
                            withdrawal_id,
                            amount,
                            reason,
                            payment_method,
                            withdrawal_date,
                            created_at
                        FROM withdrawals
                        WHERE shop_id = :shop_id
                        ORDER BY withdrawal_date DESC,
                        withdrawal_id DESC";

    $withdrawalsStmt = $pdo->prepare($withdrawalsSql);

    $withdrawalsStmt->execute([
        "shop_id" => $shopId
    ]);

    $withdrawals = $withdrawalsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get withdrawal details when editing
    $editWithdrawal = null;

    if (isset($_GET["edit"])) {

        $withdrawalId = filter_var(
            $_GET["edit"],
            FILTER_VALIDATE_INT
        );

        if ($withdrawalId) {

            $editSql = "SELECT
                            withdrawal_id,
                            amount,
                            reason,
                            payment_method,
                            withdrawal_date
                        FROM withdrawals
                        WHERE withdrawal_id = :withdrawal_id
                        AND shop_id = :shop_id";

            $editStmt = $pdo->prepare($editSql);

            $editStmt->execute([
                "withdrawal_id" => $withdrawalId,
                "shop_id" => $shopId
            ]);

            $editWithdrawal = $editStmt->fetch(PDO::FETCH_ASSOC);
        }
    }

?>

<div class="page-header">
    <div>
        <h2>Owner Withdrawals</h2>
        <p>Track money withdrawn from your business.</p>
    </div>
</div>

<?php

$status = $_GET["status"] ?? "";

if ($status === "added"):
?>

    <div class="sales-feedback success">
        Withdrawal recorded successfully.
    </div>

<?php elseif ($status === "invalid"): ?>

    <div class="sales-feedback error">
        Please check your withdrawal details and try again.
    </div>

<?php elseif ($status === "error"): ?>

    <div class="sales-feedback error">
        Something went wrong while recording the withdrawal.
    </div>

<?php elseif ($status === "updated"): ?>

    <div class="sales-feedback success">
        Withdrawal updated successfully.
    </div>

<?php elseif ($status === "invalid"): ?>

    <div class="sales-feedback error">
        Please check your withdrawal details and try again.
    </div>

<?php elseif ($status === "error"): ?>

    <div class="sales-feedback error">
        Something went wrong while updating the withdrawal.
    </div>

<?php elseif ($status === "deleted"): ?>

    <div class="sales-feedback success">
        Withdrawal deleted successfully.
    </div>

<?php elseif ($status === "not_found"): ?>

    <div class="sales-feedback error">
        Withdrawal not found or you do not have permission to delete it.
    </div>

<?php endif; ?>

<div class="expense-summary-grid">

    <div class="expense-summary-card">
        <h3>Total Withdrawals</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format((float)$withdrawalSummary["total_withdrawals"], 2); ?>
        </p>
    </div>

    <div class="expense-summary-card">
        <h3>Today's Withdrawals</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format((float)$withdrawalSummary["todays_withdrawals"], 2); ?>
        </p>
    </div>

    <div class="expense-summary-card">
        <h3>Total Records</h3>
        <p><?php echo (int)$withdrawalSummary["total_records"]; ?></p>
    </div>

</div>

<div class="expense-form-panel">

    <h3>
        <?php echo $editWithdrawal ? "Edit Withdrawal" : "Record New Withdrawal"; ?>
    </h3>

    <form action="<?php echo $editWithdrawal
    ? 'actions/update_withdrawal.php'
    : 'actions/add_withdrawal.php'; ?>"
    method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($csrfToken); ?>"
        >

    <?php if ($editWithdrawal): ?>

        <input
            type="hidden"
            name="withdrawal_id"
            value="<?php echo (int)$editWithdrawal['withdrawal_id']; ?>"
        >

    <?php endif; ?>

        <div class="expense-form-grid">

            <div class="form-group">
                <label for="description">Description</label>

                <input
                    type="text"
                    id="description"
                    name="description"
                    placeholder="e.g. Personal use"
                    maxlength="255"
                    required
                    value="<?php echo htmlspecialchars($editWithdrawal['reason'] ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <label for="amount">Amount</label>

                <input
                    type="number"
                    id="amount"
                    name="amount"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter amount"
                    required
                    value="<?php echo htmlspecialchars($editWithdrawal['amount'] ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <label for="payment_method">Payment Method</label>

                <select id="payment_method" name="payment_method" required>
                    <option value="">Select payment method</option>
                    <option value="CASH"
                        <?php echo (($editWithdrawal['payment_method'] ?? '') === 'CASH') ? 'selected' : ''; ?>>
                        Cash
                    </option>
                    <option value="MOBILE_MONEY">
                            <?php echo (($editWithdrawal['payment_method'] ?? '') === 'MOBILE_MONEY') ? 'selected' : ''; ?>>
                        Mobile Money
                    </option>
                    <option value="BANK">
                        <?php echo (($editWithdrawal['payment_method'] ?? '') === 'BANK') ? 'selected' : ''; ?>>
                        Bank
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label for="withdrawal_date">Withdrawal Date</label>

                <input
                    type="date"
                    id="withdrawal_date"
                    name="withdrawal_date"
                    value="<?php echo date('Y-m-d'); ?>"
                    required
                    value="<?php echo htmlspecialchars($editWithdrawal['withdrawal_date'] ?? date('Y-m-d')); ?>"
                >
            </div>

        </div>

        <button type="submit">
            <?php echo $editWithdrawal ? "Update Withdrawal" : "Record Withdrawal"; ?>
        </button>

        <?php if ($editWithdrawal): ?>

            <a href="index.php?page=withdrawals">
                Cancel
            </a>

        <?php endif; ?>

    </form>

</div>

<div class="expense-history-panel">

    <h3>Withdrawal History</h3>

    <div class="table-responsive">

        <table>

            <thead>
                <tr>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Withdrawal Date</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($withdrawals) > 0): ?>

                    <?php foreach ($withdrawals as $withdrawal): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($withdrawal["reason"]); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars($currency) . " ";
                                echo number_format((float)$withdrawal["amount"], 2);
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    ucwords(strtolower(str_replace("_", " ", $withdrawal["payment_method"])))
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date("d M Y", strtotime($withdrawal["withdrawal_date"]))
                                );
                                ?>
                            </td>

                            <td>
                                <a href="index.php?page=withdrawals&edit=<?php echo (int)$withdrawal['withdrawal_id']; ?>">
                                    Edit
                                </a>

                                <form action="actions/delete_withdrawal.php"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this withdrawal?');"
                                    style="display: inline;">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($csrfToken); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="withdrawal_id"
                                        value="<?php echo (int)$withdrawal['withdrawal_id']; ?>"
                                    >

                                    <button type="submit">Delete</button>

                                </form>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">
                            No withdrawals recorded yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>