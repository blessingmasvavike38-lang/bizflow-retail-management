
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    $shopId = $_SESSION["shop_id"];
    $currency = $_SESSION["currency"] ?? "USD";

    // Default reporting period
    $defaultStartDate = date("Y-m-01");
    $defaultEndDate = date("Y-m-d");

    // Get selected dates
    $startDate = $_GET["start_date"] ?? $defaultStartDate;
    $endDate = $_GET["end_date"] ?? $defaultEndDate;

    // Validate dates
    $startObject = DateTime::createFromFormat("!Y-m-d", $startDate);
    $endObject = DateTime::createFromFormat("!Y-m-d", $endDate);

    $validStartDate = $startObject &&
        $startObject->format("Y-m-d") === $startDate;

    $validEndDate = $endObject &&
        $endObject->format("Y-m-d") === $endDate;

    $dateError = false;

    if (
        !$validStartDate ||
        !$validEndDate ||
        $startDate > $endDate
    ) {
        $startDate = $defaultStartDate;
        $endDate = $defaultEndDate;
        $dateError = true;
    }

    // Get total revenue
    $revenueSql = "SELECT
                        COALESCE(SUM(total_amount), 0) AS total_revenue
                FROM sales
                WHERE shop_id = :shop_id
                AND sale_date >= :start_date
                AND sale_date < DATE_ADD(:end_date, INTERVAL 1 DAY)";

    $revenueStmt = $pdo->prepare($revenueSql);

    $revenueStmt->execute([
        "shop_id" => $shopId,
        "start_date" => $startDate,
        "end_date" => $endDate
    ]);

    $revenue = (float) $revenueStmt->fetchColumn();


    // Get Cost of Goods Sold
    $cogsSql = "SELECT
                    COALESCE(SUM(si.cost_price * si.quantity), 0)
                    AS total_cogs
                FROM sale_items si
                INNER JOIN sales s
                    ON si.sale_id = s.sale_id
                WHERE s.shop_id = :shop_id
                AND s.sale_date >= :start_date
                AND s.sale_date < DATE_ADD(:end_date, INTERVAL 1 DAY)";

    $cogsStmt = $pdo->prepare($cogsSql);

    $cogsStmt->execute([
        "shop_id" => $shopId,
        "start_date" => $startDate,
        "end_date" => $endDate
    ]);

    $cogs = (float) $cogsStmt->fetchColumn();


    // Get operating expenses
    $expensesSql = "SELECT
                        COALESCE(SUM(amount), 0)
                    FROM expenses
                    WHERE shop_id = :shop_id
                    AND expense_date >= :start_date
                    AND expense_date <= :end_date";

    $expensesStmt = $pdo->prepare($expensesSql);

    $expensesStmt->execute([
        "shop_id" => $shopId,
        "start_date" => $startDate,
        "end_date" => $endDate
    ]);

    $operatingExpenses = (float) $expensesStmt->fetchColumn();


    // Get owner withdrawals
    $withdrawalsSql = "SELECT
                        COALESCE(SUM(amount), 0)
                    FROM withdrawals
                    WHERE shop_id = :shop_id
                    AND withdrawal_date >= :start_date
                    AND withdrawal_date <= :end_date";

    $withdrawalsStmt = $pdo->prepare($withdrawalsSql);

    $withdrawalsStmt->execute([
        "shop_id" => $shopId,
        "start_date" => $startDate,
        "end_date" => $endDate
    ]);

    $ownerWithdrawals = (float) $withdrawalsStmt->fetchColumn();


    // Calculate financial results
    $grossProfit = $revenue - $cogs;

    $operatingProfit = $grossProfit - $operatingExpenses;

    // Get daily financial breakdown
    $dailySql = "
        SELECT
            report_date,
            SUM(revenue) AS revenue,
            SUM(cogs) AS cogs,
            SUM(expenses) AS expenses,
            SUM(withdrawals) AS withdrawals
        FROM (
            SELECT
                DATE(s.sale_date) AS report_date,
                SUM(s.total_amount) AS revenue,
                0 AS cogs,
                0 AS expenses,
                0 AS withdrawals
            FROM sales s
            WHERE s.shop_id = :sales_shop
            AND s.sale_date >= :sales_start
            AND s.sale_date < DATE_ADD(:sales_end, INTERVAL 1 DAY)
            GROUP BY DATE(s.sale_date)

            UNION ALL

            SELECT
                DATE(s.sale_date) AS report_date,
                0 AS revenue,
                SUM(si.cost_price * si.quantity) AS cogs,
                0 AS expenses,
                0 AS withdrawals
            FROM sale_items si
            INNER JOIN sales s ON si.sale_id = s.sale_id
            WHERE s.shop_id = :cogs_shop
            AND s.sale_date >= :cogs_start
            AND s.sale_date < DATE_ADD(:cogs_end, INTERVAL 1 DAY)
            GROUP BY DATE(s.sale_date)

            UNION ALL

            SELECT
                DATE(expense_date) AS report_date,
                0 AS revenue,
                0 AS cogs,
                SUM(amount) AS expenses,
                0 AS withdrawals
            FROM expenses
            WHERE shop_id = :expense_shop
            AND expense_date >= :expense_start
            AND expense_date < DATE_ADD(:expense_end, INTERVAL 1 DAY)
            GROUP BY DATE(expense_date)

            UNION ALL

            SELECT
                DATE(withdrawal_date) AS report_date,
                0 AS revenue,
                0 AS cogs,
                0 AS expenses,
                SUM(amount) AS withdrawals
            FROM withdrawals
            WHERE shop_id = :withdrawal_shop
            AND withdrawal_date >= :withdrawal_start
            AND withdrawal_date < DATE_ADD(:withdrawal_end, INTERVAL 1 DAY)
            GROUP BY DATE(withdrawal_date)
        ) AS daily_data
        GROUP BY report_date
        ORDER BY report_date DESC
    ";

    $dailyStmt = $pdo->prepare($dailySql);

    $dailyStmt->execute([
        ":sales_shop" => $shopId,
        ":sales_start" => $startDate,
        ":sales_end" => $endDate,

        ":cogs_shop" => $shopId,
        ":cogs_start" => $startDate,
        ":cogs_end" => $endDate,

        ":expense_shop" => $shopId,
        ":expense_start" => $startDate,
        ":expense_end" => $endDate,

        ":withdrawal_shop" => $shopId,
        ":withdrawal_start" => $startDate,
        ":withdrawal_end" => $endDate
    ]);

    $dailyReports = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);


    // Get monthly financial breakdown
    $monthlySql = "
        SELECT
            DATE_FORMAT(report_date, '%Y-%m') AS report_month,
            SUM(revenue) AS revenue,
            SUM(cogs) AS cogs,
            SUM(expenses) AS expenses,
            SUM(withdrawals) AS withdrawals
        FROM (
            SELECT
                DATE(s.sale_date) AS report_date,
                SUM(s.total_amount) AS revenue,
                0 AS cogs,
                0 AS expenses,
                0 AS withdrawals
            FROM sales s
            WHERE s.shop_id = :sales_shop
            AND s.sale_date >= :sales_start
            AND s.sale_date < DATE_ADD(:sales_end, INTERVAL 1 DAY)
            GROUP BY DATE(s.sale_date)

            UNION ALL

            SELECT
                DATE(s.sale_date) AS report_date,
                0 AS revenue,
                SUM(si.cost_price * si.quantity) AS cogs,
                0 AS expenses,
                0 AS withdrawals
            FROM sale_items si
            INNER JOIN sales s ON si.sale_id = s.sale_id
            WHERE s.shop_id = :cogs_shop
            AND s.sale_date >= :cogs_start
            AND s.sale_date < DATE_ADD(:cogs_end, INTERVAL 1 DAY)
            GROUP BY DATE(s.sale_date)

            UNION ALL

            SELECT
                DATE(expense_date) AS report_date,
                0 AS revenue,
                0 AS cogs,
                SUM(amount) AS expenses,
                0 AS withdrawals
            FROM expenses
            WHERE shop_id = :expense_shop
            AND expense_date >= :expense_start
            AND expense_date < DATE_ADD(:expense_end, INTERVAL 1 DAY)
            GROUP BY DATE(expense_date)

            UNION ALL

            SELECT
                DATE(withdrawal_date) AS report_date,
                0 AS revenue,
                0 AS cogs,
                0 AS expenses,
                SUM(amount) AS withdrawals
            FROM withdrawals
            WHERE shop_id = :withdrawal_shop
            AND withdrawal_date >= :withdrawal_start
            AND withdrawal_date < DATE_ADD(:withdrawal_end, INTERVAL 1 DAY)
            GROUP BY DATE(withdrawal_date)
        ) AS monthly_data
        GROUP BY YEAR(report_date), MONTH(report_date)
        ORDER BY report_month DESC
    ";

    $monthlyStmt = $pdo->prepare($monthlySql);

    $monthlyStmt->execute([
        ":sales_shop" => $shopId,
        ":sales_start" => $startDate,
        ":sales_end" => $endDate,

        ":cogs_shop" => $shopId,
        ":cogs_start" => $startDate,
        ":cogs_end" => $endDate,

        ":expense_shop" => $shopId,
        ":expense_start" => $startDate,
        ":expense_end" => $endDate,

        ":withdrawal_shop" => $shopId,
        ":withdrawal_start" => $startDate,
        ":withdrawal_end" => $endDate
    ]);

    $monthlyReports = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

?>


<!-- Page heading -->
<div class="page-header">
    <div>
        <h2>Financial Reports</h2>
        <p>Track your shop's financial performance and profitability.</p>
    </div>
</div>

<button type="button" class="btn btn-primary no-print"
        onclick="window.print()">
    Print Report
</button>

<?php if ($dateError): ?>
    <div class="sales-feedback error">
        Invalid reporting dates. The default reporting period has been selected.
    </div>
<?php endif; ?>

<!-- Date filter section -->
<div class="expense-form-panel">

    <h3>Report Period</h3>

    <form method="GET" action="index.php">

        <input type="hidden" name="page" value="reports">

        <div class="expense-form-grid">

            <div class="form-group">
                <label for="start_date">Start Date</label>

                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="<?php echo htmlspecialchars($_GET['start_date'] ?? date('Y-m-01')); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="end_date">End Date</label>

                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="<?php echo htmlspecialchars($_GET['end_date'] ?? date('Y-m-d')); ?>"
                    required
                >
            </div>

        </div>

        <button type="submit">Generate Report</button>

        <a href="index.php?page=reports">Reset</a>

    </form>

</div>

<!-- Financial summary cards -->
<div class="expense-summary-grid">

    <div class="expense-summary-card">
        <h3>Total Revenue</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format($revenue, 2); ?>
        </p>
    </div>

    <div class="expense-summary-card">
        <h3>Cost of Goods Sold</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format($cogs, 2); ?>
        </p>
    </div>

    <div class="expense-summary-card">
        <h3>Gross Profit</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format($grossProfit, 2); ?>
        </p>
    </div>

    <div class="expense-summary-card">
        <h3>Operating Expenses</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format($operatingExpenses, 2); ?>
        </p>
    </div>

    <div class="expense-summary-card">
        <h3>Operating Profit</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format($operatingProfit, 2); ?>
        </p>
    </div>

    <div class="expense-summary-card">
        <h3>Owner Withdrawals</h3>
        <p>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo number_format($ownerWithdrawals, 2); ?>
        </p>
    </div>

</div>

<!-- Report breakdown placeholder -->
<div class="expense-history-panel">

    <h3>Financial Performance</h3>

    <section class="report-section">

        <h2>Daily Financial Breakdown</h2>

        <p>Financial performance for each day in the selected period.</p>

        <?php if (empty($dailyReports)): ?>

            <p>No financial transactions found for this period.</p>

        <?php else: ?>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Revenue</th>
                            <th>COGS</th>
                            <th>Gross Profit</th>
                            <th>Expenses</th>
                            <th>Operating Profit</th>
                            <th>Withdrawals</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($dailyReports as $day): ?>

                            <?php
                                $dailyGrossProfit =
                                    $day["revenue"] - $day["cogs"];

                                $dailyOperatingProfit =
                                    $dailyGrossProfit - $day["expenses"];
                            ?>

                            <tr>

                                <td>
                                    <?= date(
                                        "d M Y",
                                        strtotime($day["report_date"])
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($currency) ?>
                                    <?= number_format($day["revenue"], 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($currency) ?>
                                    <?= number_format($day["cogs"], 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($currency) ?>
                                    <?= number_format($dailyGrossProfit, 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($currency) ?>
                                    <?= number_format($day["expenses"], 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($currency) ?>
                                    <?= number_format($dailyOperatingProfit, 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($currency) ?>
                                    <?= number_format($day["withdrawals"], 2) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

    <section class="report-section">

        <h2>Monthly Financial Breakdown</h2>

        <p>Monthly financial performance within the selected reporting period.</p>

        <?php if (empty($monthlyReports)): ?>

            <p>No monthly financial records found for this period.</p>

        <?php else: ?>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Revenue</th>
                            <th>COGS</th>
                            <th>Gross Profit</th>
                            <th>Expenses</th>
                            <th>Operating Profit</th>
                            <th>Withdrawals</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($monthlyReports as $month): ?>

                            <?php
                                $monthlyGrossProfit =
                                    $month["revenue"] - $month["cogs"];

                                $monthlyOperatingProfit =
                                    $monthlyGrossProfit - $month["expenses"];

                                $formattedMonth = date(
                                    "F Y",
                                    strtotime($month["report_month"] . "-01")
                                );
                            ?>

                            <tr>

                                <td><?= htmlspecialchars($formattedMonth) ?></td>

                                <td><?= htmlspecialchars($currency) ?>
                                    <?= number_format($month["revenue"], 2) ?></td>

                                <td><?= htmlspecialchars($currency) ?>
                                    <?= number_format($month["cogs"], 2) ?></td>

                                <td><?= htmlspecialchars($currency) ?>
                                    <?= number_format($monthlyGrossProfit, 2) ?></td>

                                <td><?= htmlspecialchars($currency) ?>
                                    <?= number_format($month["expenses"], 2) ?></td>

                                <td><?= htmlspecialchars($currency) ?>
                                    <?= number_format($monthlyOperatingProfit, 2) ?></td>

                                <td><?= htmlspecialchars($currency) ?>
                                    <?= number_format($month["withdrawals"], 2) ?></td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</div>