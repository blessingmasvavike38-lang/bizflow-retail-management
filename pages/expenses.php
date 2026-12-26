<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Get the logged-in shop ID
    $shopId = $_SESSION["shop_id"];

    // Get shop currency
    $currency = $_SESSION["currency"] ?? "USD";

    // Generate CSRF token
    $csrfToken = generateCsrfToken();

    //Get expense summary statistics
    $summarySql = "SELECT
                        COALESCE(SUM(amount), 0) AS total_expenses,
                        
                        COALESCE(
                            SUM(
                                CASE
                                    WHEN expense_date = CURDATE() THEN amount
                                    ELSE 0
                                END
                            ),
                            0
                        ) AS todays_expenses,
                        
                        COUNT(*) AS total_records
                        
                        FROM expenses
                        WHERE shop_id = :shop_id";

    $summaryStmt = $pdo->prepare($summarySql);

    $summaryStmt->execute([
        "shop_id" => $shopId
    ]);

    $expenseSummary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    //Fetch expenses belonging to the  logged-in shop
    $expensesSql = "SELECT
                        expense_id,
                        description,
                        category, 
                        amount,
                        payment_method,
                        expense_date,
                        created_at
                    FROM expenses
                    WHERE shop_id = :shop_id
                    ORDER BY expense_date DESC,
                    expense_id DESC";

    $expensesStmt = $pdo->prepare($expensesSql);

    $expensesStmt->execute([
        "shop_id" => $shopId
    ]);

    $expenses = $expensesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get expense details when editing
    $editExpense = null;

    if (isset($_GET["edit"])) {

        $expenseId = filter_var(
            $_GET["edit"],
            FILTER_VALIDATE_INT
        );

        if ($expenseId) {

            $editSql = "SELECT
                            expense_id,
                            description,
                            category,
                            amount,
                            payment_method,
                            expense_date
                        FROM expenses
                        WHERE expense_id = :expense_id
                        AND shop_id = :shop_id";

            $editStmt = $pdo->prepare($editSql);

            $editStmt->execute([
                "expense_id" => $expenseId,
                "shop_id" => $shopId
            ]);

            $editExpense = $editStmt->fetch(PDO::FETCH_ASSOC);
        }
    }

?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div>
        <h2>Expense Management</h2>
        <p>Record and manage your business expenses.</p>
    </div>
</div>


<?php

    $status = $_GET["status"] ?? "";

    $messages = [
        "added" => [
            "type" => "success",
            "text" => "Expense recorded successfully."
        ],
        "invalid" => [
            "type" => "error",
            "text" => "Invalid expense information. Please check your entries."
        ],
        "error" => [
            "type" => "error",
            "text" => "Something went wrong while saving the expense."
        ]
    ];

    if (isset($messages[$status])):

?>

    <div class="sales-feedback sales-feedback-<?php echo htmlspecialchars($messages[$status]["type"]); ?>"
         role="alert">

        <strong>
            <?php echo $messages[$status]["type"] === "success" ? "✓ " : "⚠ "; ?>
            <?php echo htmlspecialchars($messages[$status]["text"]); ?>
        </strong>

    </div>

    <?php elseif ($status === "updated"): ?>
        <div class="sales-feedback success">
            Expense updated successfully.
        </div>

        <?php elseif ($status === "deleted"): ?>
            <div class="sales-feedback success">
                Expense deleted successfully.
            </div>

        <?php elseif ($status === "not_found"): ?>
            <div class="sales-feedback error">
                Expense not found or you do not have permission to delete it.
            </div>

<?php endif; ?>


<!-- EXPENSE SUMMARY -->
<div class="expense-summary-grid">

    <div class="panel expense-summary-card">
        <div>
            <p>Total Expenses</p>
            <h3>
                <?php echo htmlspecialchars($currency); ?>
                <?php echo number_format(
                        (float)$expenseSummary["total_expenses"],
                        2
                ); ?>
            </h3>
        </div>
    </div>

    <div class="panel expense-summary-card">
        <div>
            <p>Today's Expenses</p>
            <h3>
                <?php echo htmlspecialchars($currency); ?>
                <?php echo number_format(
                        (float)$expenseSummary["todays_expenses"],
                        2
                ); ?>
            </h3>
        </div>
    </div>

    <div class="panel expense-summary-card">
        <div>
            <p>Total Records</p>
            <h3>
                <?php echo (int)$expenseSummary["total_records"]; ?>
            </h3>
        </div>
    </div>

</div>


<!-- ADD EXPENSE FORM -->
<div class="panel expense-form-panel">

        <h3>
            <?php echo $editExpense ? "Edit Expense" : "Record New Expense"; ?>
        </h3>

    <form action="<?php echo $editExpense
    ? 'actions/update_expense.php'
    : 'actions/add_expense.php'; ?>"
    method="POST">

        <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars($csrfToken); ?>"
    >

    <?php if ($editExpense): ?>
        <input
            type="hidden"
            name="expense_id"
            value="<?php echo (int)$editExpense['expense_id']; ?>"
        >
    <?php endif; ?>

        <div class="expense-form-grid">

            <div class="form-group">
                <label for="description">Description</label>

                <input
                    type="text"
                    id="description"
                    name="description"
                    placeholder="e.g. Shop electricity bill"
                    maxlength="255"
                    required
                    value="<?php echo htmlspecialchars($editExpense['description'] ?? ''); ?>"
                >
            </div>


            <div class="form-group">
                <label for="category">Expense Category</label>

                <select id="category" name="category" required>
                    <option value="">Select category</option>
                    <option value="Rent"
                        <?php echo (($editExpense['category'] ?? '') === 'Rent') ? 'selected' : ''; ?>>
                        Rent
                    </option>
                    <option value="Utilities"
                        <?php echo (($editExpense['category'] ?? '') === 'Utilities') ? 'selected' : ''; ?>>
                        Utilities
                    </option>
                    <option value="Transport"
                        <?php echo (($editExpense['category'] ?? '') === 'Transport') ? 'selected' : ''; ?>>
                        Transport
                    </option>
                    <option value="Salaries"
                        <?php echo (($editExpense['category'] ?? '') === 'Salaries') ? 'selected' : ''; ?>>
                        Salaries
                    </option>
                    <option value="Repairs"
                        <?php echo (($editExpense['category'] ?? '') === 'Repairs') ? 'selected' : ''; ?>>
                        Repairs
                    </option>
                    <option value="Supplies"
                        <?php echo (($editExpense['category'] ?? '') === 'Supplies') ? 'selected' : ''; ?>>
                        Supplies
                    </option>
                    <option value="Other"
                        <?php echo (($editExpense['category'] ?? '') === 'Other') ? 'selected' : ''; ?>>
                        Other
                    </option>
                </select>
            </div>


            <div class="form-group">
                <label for="amount">Amount</label>

                <input
                    type="number"
                    id="amount"
                    name="amount"
                    placeholder="Enter amount"
                    min="0.01"
                    step="0.01"
                    required
                    value="<?php echo htmlspecialchars($editExpense['amount'] ?? ''); ?>"
                >
            </div>


            <div class="form-group">
                <label for="payment_method">Payment Method</label>

                <select
                    id="payment_method"
                    name="payment_method"
                    required
                >
                    <option value="CASH"
                        <?php echo (($editExpense['payment_method'] ?? '') === 'CASH') ? 'selected' : ''; ?>>
                        Cash
                    </option>
                    <option value="MOBILE_MONEY"
                        <?php echo (($editExpense['payment_method'] ?? '') === 'MOBILE_MONEY') ? 'selected' : ''; ?>>
                        Mobile Money
                    </option>
                    <option value="BANK"
                        <?php echo (($editExpense['payment_method'] ?? '') === 'BANK') ? 'selected' : ''; ?>>
                        Bank
                    </option>
                </select>
            </div>


            <div class="form-group">
                <label for="expense_date">Expense Date</label>

                <input
                    type="date"
                    id="expense_date"
                    name="expense_date"
                    value="<?php echo htmlspecialchars($editExpense['expense_date'] ?? date('Y-m-d')); ?>"
                    required
                >
            </div>

        </div>

        <button type="submit">
            <?php echo $editExpense ? "Update Expense" : "Save Expense"; ?>
        </button>

        <?php if ($editExpense): ?>
            <a href="index.php?page=expenses">Cancel</a>
        <?php endif; ?>

    </form>

</div>


<!-- EXPENSE HISTORY -->
<div class="panel expense-history-panel">

    <div class="panel-header">
        <h3>Expense History</h3>
        <span><?php echo count($expenses); ?> records</span>
    </div>

    <?php if (empty($expenses)): ?>

        <div class="empty-state">
            <p>No expenses reorded yet.</p>
        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Expense Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($expenses as $expense): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($expense["description"]); ?>
                            </td>

                            
                            <td>
                                <?php echo htmlspecialchars($expense["category"]); ?>
                            </td>

                            
                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($currency); ?>
                                    <?php echo number_format((float)$expense["amount"], 2); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                        str_replace("_", " ", $expense["payment_method"])
                                    ); 
                                ?>
                            </td>

                            <td>
                                <?php echo date(
                                     "d M Y",
                                     strtotime($expense["expense_date"])
                                  ); 
                                ?>
                            </td>

                            <td>
                                <a href="index.php?page=expenses&edit=<?php echo (int)$expense['expense_id']; ?>">
                                    Edit
                                </a>

                                <form action="actions/delete_expense.php" method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this expense?');"
                                    style="display: inline;">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($csrfToken); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="expense_id"
                                        value="<?php echo (int)$expense['expense_id']; ?>"
                                    >

                                    <button type="submit">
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
