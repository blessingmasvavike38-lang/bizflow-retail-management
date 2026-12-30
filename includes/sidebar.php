<?php

    //Set default page 
    if (!isset($currentPage)){
        $currentPage = "dashboard";
    }

    // Navigation links for BizFlow
    $navigation = [
        "dashboard" => [
            "label" => "Dashboard",
            "icon" => "▦"
        ],

        "inventory" => [
            "label" => "Inventory",
            "icon" => "▣"
        ],

        "sales" => [
            "label" => "Sales",
            "icon" => "🛒"
        ],

        "expenses" => [
            "label" => "Expenses",
            "icon" => "▤"
        ],

        "withdrawals" => [
            "label" => "Withdrawals",
            "icon" => "↗"
        ],

        "reports" => [
            "label" => "Reports",
            "icon" => "▥"
        ],

        "reconciliation" => [
            "label" => "Cash Reconciliation",
            "icon" => "💵"
        ],

        "settings" => [
            "label" => "Settings",
            "icon" => "⚙"
        ]
    ];
?>

<aside class="sidebar">

    <!-- BizFlow brand -->
     <div class="brand">
        <div class="brand-logo">B</div>

        <div>
            <h2>BizFlow</h2>
            <p>Business Management</p>
        </div>
     </div>

     <!-- Navigation -->
      <p class="nav-heading">Main Menu</p>

      <nav class="sidebar-nav">

        <?php foreach ($navigation as $key => $item): ?>

        <a href="index.php?page=<?php echo $key; ?>"
         class="nav-link <?php echo ($currentPage === $key) ? 'active' : ''; ?>"
        >

            <span class="nav-icon">
                <?php echo htmlspecialchars($item["icon"]); ?>
            </span>

            <span>
                <?php echo htmlspecialchars($item["label"]); ?>
            </span>
        </a>

        <?php endforeach; ?>
      </nav>

      <!-- Sidebar footer -->
    <div class="sidebar-footer">

        <strong>
            <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
        </strong>

        <p>
            <?php echo htmlspecialchars($_SESSION["shop_name"]); ?>
        </p>

        <p>
            <?php echo htmlspecialchars($_SESSION["currency"]); ?>
        </p>

        <a href="auth/logout.php" class="nav-link">
            Logout
        </a>

    </div>

</aside>