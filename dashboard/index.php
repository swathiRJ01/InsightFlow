
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect dashboard
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Get logged-in user
$userName = $_SESSION['user_name'];
$userRole = $_SESSION['user_role'];

// Fetch total products
$productQuery = $pdo->query(
    "SELECT COUNT(*) AS total FROM products"
);
$totalProducts = $productQuery->fetch()['total'];

// Fetch total stock units
$stockQuery = $pdo->query(
    "SELECT COALESCE(SUM(stock_quantity), 0) AS total
     FROM products"
);
$totalStock = $stockQuery->fetch()['total'];

// Fetch low-stock products
$lowStockQuery = $pdo->query(
    "SELECT COUNT(*) AS total
     FROM products
     WHERE stock_quantity <= reorder_level"
);
$lowStock = $lowStockQuery->fetch()['total'];

// Fetch today's completed sales
$salesQuery = $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM sales
     WHERE DATE(sale_date) = CURDATE()
     AND status = 'completed'"
);
$todaySales = $salesQuery->fetch()['total'];

// Fetch sales for the last 7 days
$chartQuery = $pdo->query(
    "SELECT DATE(sale_date) AS sale_day,
            SUM(total_amount) AS daily_total
     FROM sales
     WHERE sale_date >= CURDATE() - INTERVAL 6 DAY
     AND status = 'completed'
     GROUP BY DATE(sale_date)
     ORDER BY sale_day"
);

$salesResults = $chartQuery->fetchAll();

// Prepare chart data
$salesMap = [];

foreach ($salesResults as $sale) {
    $salesMap[$sale['sale_day']] = (float) $sale['daily_total'];
}

$chartLabels = [];
$chartValues = [];

for ($i = 6; $i >= 0; $i--) {

    $date = date('Y-m-d', strtotime("-$i days"));

    $chartLabels[] = date('D', strtotime($date));

    $chartValues[] = $salesMap[$date] ?? 0;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>InsightFlow | Dashboard</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fb;
            color: #1e293b;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 245px;
            height: 100vh;
            background: #172554;
            color: white;
            padding: 30px 20px;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 45px;
        }

        .menu-title {
            color: #94a3b8;
            font-size: 12px;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }

        .menu-item {
            display: block;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 7px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 15px;
        }

        .menu-item.active {
            background: #2563eb;
            color: white;
        }

        .menu-item.upcoming {
            opacity: 0.55;
            cursor: default;
        }

        .main-content {
            margin-left: 245px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 35px;
        }

        .topbar h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }

        .topbar p {
            color: #64748b;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-name {
            font-weight: bold;
        }

        .logout {
            background: #ef4444;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .stat-card p {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .stat-card h2 {
            font-size: 27px;
        }

        .blue {
            border-top: 4px solid #2563eb;
        }

        .green {
            border-top: 4px solid #16a34a;
        }

        .orange {
            border-top: 4px solid #f59e0b;
        }

        .purple {
            border-top: 4px solid #8b5cf6;
        }

        .content-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
            margin-bottom: 25px;
        }

        .content-card h3 {
            margin-bottom: 20px;
        }

        .chart-container {
            height: 300px;
        }

        .empty-message {
            color: #64748b;
            font-size: 14px;
            margin-top: 15px;
        }

        @media (max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {

            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .logo {
                margin-bottom: 20px;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

    <!-- Sidebar -->

    <aside class="sidebar">

        <div class="logo">
            InsightFlow
        </div>

        <p class="menu-title">MAIN MENU</p>

        <a href="index.php" class="menu-item active">
            Dashboard
        </a>

        <a href="../products/index.php" class="menu-item">
    Products
</a>

        <a href="../categories/index.php" class="menu-item">
    Categories
</a>

        <span class="menu-item upcoming">Suppliers</span>

        <span class="menu-item upcoming">Customers</span>

        <span class="menu-item upcoming">Purchases</span>

        <span class="menu-item upcoming">Sales</span>

        <span class="menu-item upcoming">Reports</span>

    </aside>


    <!-- Main Dashboard -->

    <main class="main-content">

        <div class="topbar">

            <div>

                <h1>Dashboard</h1>

                <p>
                    Welcome back,
                    <?php echo htmlspecialchars($userName); ?>!
                </p>

            </div>

            <div class="user-info">

                <span class="user-name">
                    <?php echo htmlspecialchars($userRole); ?>
                </span>

                <form action="../auth/logout.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                    >

                    <button type="submit" class="logout">
                        Logout
                    </button>

                </form>

            </div>

        </div>


        <!-- Statistics Cards -->

        <div class="stats-grid">

            <div class="stat-card blue">

                <p>Total Products</p>

                <h2>
                    <?php echo number_format($totalProducts); ?>
                </h2>

            </div>


            <div class="stat-card green">

                <p>Total Stock Units</p>

                <h2>
                    <?php echo number_format($totalStock); ?>
                </h2>

            </div>


            <div class="stat-card orange">

                <p>Low Stock Products</p>

                <h2>
                    <?php echo number_format($lowStock); ?>
                </h2>

            </div>


            <div class="stat-card purple">

                <p>Today's Sales</p>

                <h2>
                    ₹<?php echo number_format((float)$todaySales, 2); ?>
                </h2>

            </div>

        </div>


        <!-- Sales Chart -->

        <div class="content-card">

            <h3>Sales Overview – Last 7 Days</h3>

            <div class="chart-container">

                <canvas id="salesChart"></canvas>

            </div>

            <?php if (empty($salesResults)): ?>

                <p class="empty-message">
                    No sales recorded yet. Your sales analytics
                    will appear here when transactions are added.
                </p>

            <?php endif; ?>

        </div>


        <!-- Activity Section -->

        <div class="content-card">

            <h3>Recent Activity</h3>

            <p class="empty-message">
                Your recent business activities will appear here
                once activity tracking is connected.
            </p>

        </div>

    </main>


    <!-- Chart.js -->

    <script>

        const chartLabels = <?php echo json_encode($chartLabels); ?>;
        const chartValues = <?php echo json_encode($chartValues); ?>;

        const ctx = document.getElementById('salesChart');

        new Chart(ctx, {

            type: 'line',

            data: {

                labels: chartLabels,

                datasets: [{

                    label: 'Sales Revenue (₹)',

                    data: chartValues,

                    borderColor: '#2563eb',

                    backgroundColor: 'rgba(37, 99, 235, 0.12)',

                    fill: true,

                    tension: 0.4,

                    borderWidth: 3,

                    pointRadius: 4

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: true
                    }

                },

                scales: {

                    y: {
                        beginAtZero: true
                    }

                }

            }

        });

    </script>

</body>

</html>
