<?php
    
    // 1. Check whether the user is logged in
    require_once __DIR__ . "/includes/require_login.php";

    // Availaible Application Pages
    $pages = [
        "dashboard" => "Dashboard",
        "inventory" => "Inventory",
        "sales" => "Sales",
        "expenses" => "Expenses",
        "withdrawals" => "Withdrawals",
        "reports" => "Reports",
        "settings" => "Settings"
    ];

    //Get the requested page
    $currentPage = $_GET["page"] ?? "dashboard";

    //Only allow recognised pages
    if (!array_key_exists($currentPage, $pages))
        {
            $currentPage = "dashboard";
        }

        $pageTitle = $pages[$currentPage];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?> | BizFlow</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    
    <div class="app-shell">

        <!-- Sidebar -->
         <?php include "includes/sidebar.php"; ?>

         <div class="sidebar-overlay" onclick="closeSidebar()"></div>

         <!-- Main application area -->
          <div class="main-area">

            <!-- Top Navigation -->
             <header class="topbar">

                <div class="topbar-left">

                    <button class="menu-toggle" onclick="toggleSidebar()">≡</button>

                    <div>
                        <h3><?php echo htmlspecialchars($pageTitle); ?></h3>
                        <p>Business Management System</p>
                    </div>
                </div>

                <div class="topbar-right">

                    <span>My Shop</span>

                    <div class="owner-avatar">
                        0
                    </div>

                </div>

             </header>

             <!-- Page content -->
            <main class="page-content">

                <?php if ($currentPage === "dashboard"): ?>

                    <div class="page-heading">
                        <h1>Business Overview</h1>
                        <p>Welcome to your BizFlow dashboard.</p>
                    </div>

                    <!-- Dashboard cards -->
                    <div class="summary-grid">

                        <div class="summary-card">
                            <div class="card-icon">$</div>
                            <p class="card-label">Today's Sales</p>
                            <h2 class="card-value">$0.00</h2>
                            <p class="card-note">Total sales recorded today</p>
                        </div>

                        <div class="summary-card">
                            <div class="card-icon">↗</div>
                            <p class="card-label">Gross Profit</p>
                            <h2 class="card-value">$0.00</h2>
                            <p class="card-note">Sales less cost of goods sold</p>
                        </div>

                        <div class="summary-card">
                            <div class="card-icon">▣</div>
                            <p class="card-label">Total Products</p>
                            <h2 class="card-value">0</h2>
                            <p class="card-note">Products in your stock</p>
                        </div>

                        <div class="summary-card">
                            <div class="card-icon">!</div>
                            <p class="card-label">Low Stock Items</p>
                            <h2 class="card-value">0</h2>
                            <p class="card-note">Products requiring attention</p>
                        </div>

                    </div>

                    <!-- Recent sales panel -->
                    <div class="content-panel">

                        <h3 class="panel-heading">Recent Sales</h3>

                        <p class="empty-message">
                            No sales have been recorded yet.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="page-heading">
                        <h1><?php echo htmlspecialchars($pageTitle); ?></h1>

                        <p>
                            Welcome to the
                            <?php echo htmlspecialchars($pageTitle); ?>
                            section.
                        </p>
                    </div>

                    <div class="content-panel">

                        <h3 class="panel-heading">
                            <?php echo htmlspecialchars($pageTitle); ?>
                        </h3>

                        <p class="empty-message">
                            This section is under development.
                            We will implement it in the next stages.
                        </p>

                    </div>

                <?php endif; ?>

            </main>

          </div>

    </div>

<script src="assets/js/main.js"></script>

</body>
</html>