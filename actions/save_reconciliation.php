
<?php

    require_once __DIR__ . "/../includes/auth.php";
    require_once __DIR__ . "/../config/database.php";

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php?page=reconciliation");
        exit;
    }

    // Check authentication
    if (empty($_SESSION["user_id"]) || empty($_SESSION["shop_id"])) {
        header("Location: ../auth/login.php");
        exit;
    }

    $shopId = (int) $_SESSION["shop_id"];

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        die("Invalid security token. Please refresh the page and try again.");
    }

    // Get submitted values
    $reconciliationDate = $_POST["reconciliation_date"] ?? "";
    $openingCashInput = $_POST["opening_cash"] ?? "";
    $actualCashInput = $_POST["actual_cash"] ?? "";
    $notes = trim($_POST["notes"] ?? "");

    // Validate date
    $dateObject = DateTime::createFromFormat("!Y-m-d", $reconciliationDate);

    if (
        !$dateObject ||
        $dateObject->format("Y-m-d") !== $reconciliationDate
    ) {
        die("Invalid reconciliation date.");
    }

    // Validate monetary values
    if (
        !is_numeric($openingCashInput) ||
        !is_numeric($actualCashInput) ||
        !is_finite((float) $openingCashInput) ||
        !is_finite((float) $actualCashInput) ||
        (float) $openingCashInput < 0 ||
        (float) $actualCashInput < 0
    ) {
        die("Please enter valid cash amounts.");
    }

    $openingCash = round((float) $openingCashInput, 2);
    $actualCash = round((float) $actualCashInput, 2);

    try {

        // Start database transaction
        $pdo->beginTransaction();

        // Get cash sales for the selected date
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

        // Get cash expenses for the selected date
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

        // Get cash withdrawals for the selected date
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

        // Calculate expected cash
        $expectedCash = round(
            $openingCash + $cashSales - $cashExpenses - $cashWithdrawals,
            2
        );

        // Calculate cash difference
        $difference = round($actualCash - $expectedCash, 2);


        // Save or update reconciliation
        $insertSql = "
            INSERT INTO daily_reconciliations (
                shop_id,
                reconciliation_date,
                opening_cash,
                cash_sales,
                cash_expenses,
                cash_withdrawals,
                expected_cash,
                actual_cash,
                difference,
                notes
            )
            VALUES (
                :shop_id,
                :reconciliation_date,
                :opening_cash,
                :cash_sales,
                :cash_expenses,
                :cash_withdrawals,
                :expected_cash,
                :actual_cash,
                :difference,
                :notes
            )
            ON DUPLICATE KEY UPDATE
                opening_cash = :update_opening_cash,
                cash_sales = :update_cash_sales,
                cash_expenses = :update_cash_expenses,
                cash_withdrawals = :update_cash_withdrawals,
                expected_cash = :update_expected_cash,
                actual_cash = :update_actual_cash,
                difference = :update_difference,
                notes = :update_notes
        ";

        $insertStmt = $pdo->prepare($insertSql);

        $insertStmt->execute([
            "shop_id" => $shopId,
            "reconciliation_date" => $reconciliationDate,

            "opening_cash" => $openingCash,
            "cash_sales" => $cashSales,
            "cash_expenses" => $cashExpenses,
            "cash_withdrawals" => $cashWithdrawals,
            "expected_cash" => $expectedCash,
            "actual_cash" => $actualCash,
            "difference" => $difference,
            "notes" => $notes !== "" ? $notes : null,

            "update_opening_cash" => $openingCash,
            "update_cash_sales" => $cashSales,
            "update_cash_expenses" => $cashExpenses,
            "update_cash_withdrawals" => $cashWithdrawals,
            "update_expected_cash" => $expectedCash,
            "update_actual_cash" => $actualCash,
            "update_difference" => $difference,
            "update_notes" => $notes !== "" ? $notes : null
        ]);

        $pdo->commit();

        header("Location: ../index.php?page=reconciliation&status=saved");
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log("Cash reconciliation error: " . $e->getMessage());

        die("Unable to save the cash reconciliation. Please try again.");
    }
