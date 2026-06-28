<?php
require_once 'config.php';
require_admin();

$conn = db_connect();
$stats = [
    'total_users' => 0,
    'total_products' => 0,
    'total_orders' => 0,
    'revenue' => 0,
];

$result = $conn->query('SELECT COUNT(*) FROM users');
$stats['total_users'] = $result->fetch_row()[0] ?? 0;
$result = $conn->query('SELECT COUNT(*) FROM products');
$stats['total_products'] = $result->fetch_row()[0] ?? 0;
$result = $conn->query('SELECT COUNT(*) FROM orders');
$stats['total_orders'] = $result->fetch_row()[0] ?? 0;
$result = $conn->query('SELECT COALESCE(SUM(total_amount),0) FROM orders');
$stats['revenue'] = $result->fetch_row()[0] ?? 0.00;
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Smart GameZone</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: #020617;
            color: #e2e8f0;
        }

        .shell {
            max-width: 1140px;
            margin: 0 auto;
            padding: 24px;
        }

        .topbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 24px;
        }

        .topbar h1 {
            margin: 0;
            font-size: 30px;
            color: #38bdf8;
        }

        .topbar a {
            display: inline-flex;
            padding: 12px 16px;
            border-radius: 14px;
            background: #334155;
            color: #e2e8f0;
            text-decoration: none;
            font-weight: 700;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .stat-card {
            padding: 24px;
            border-radius: 24px;
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(56, 189, 248, 0.16);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.22);
        }

        .stat-card h2 {
            margin: 0 0 10px;
            font-size: 22px;
            color: #f8fafc;
        }

        .stat-card p {
            margin: 0;
            font-size: 30px;
            font-weight: 700;
            color: #38bdf8;
        }

        .section {
            margin-top: 28px;
        }

        .section h2 {
            margin-bottom: 16px;
            font-size: 24px;
            color: #f8fafc;
        }

        .note {
            color: #94a3b8;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="topbar">
            <div>
                <h1>Admin Dashboard</h1>
                <p class="note">Signed in as <?php echo sanitize($_SESSION['fullname']); ?> (admin)</p>
            </div>
            <div>
                <a href="logout.php">Sign Out</a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h2>Total Users</h2>
                <p><?php echo number_format($stats['total_users']); ?></p>
            </div>
            <div class="stat-card">
                <h2>Total Products</h2>
                <p><?php echo number_format($stats['total_products']); ?></p>
            </div>
            <div class="stat-card">
                <h2>Total Orders</h2>
                <p><?php echo number_format($stats['total_orders']); ?></p>
            </div>
            <div class="stat-card">
                <h2>Revenue</h2>
                <p>KSh <?php echo number_format($stats['revenue'], 2); ?></p>
            </div>
        </div>

        <div class="section">
            <h2>Admin Management</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 16px;">
                <a href="admin_products.php" style="padding: 20px; border-radius: 12px; background: #1e293b; border: 1px solid #334155; text-decoration: none; color: #38bdf8; font-weight: 600; text-align: center; transition: all 0.2s;">
                    📦 Manage Products
                </a>
                <a href="admin_orders.php" style="padding: 20px; border-radius: 12px; background: #1e293b; border: 1px solid #334155; text-decoration: none; color: #38bdf8; font-weight: 600; text-align: center; transition: all 0.2s;">
                    📋 Manage Orders
                </a>
                <a href="admin_coupons.php" style="padding: 20px; border-radius: 12px; background: #1e293b; border: 1px solid #334155; text-decoration: none; color: #38bdf8; font-weight: 600; text-align: center; transition: all 0.2s;">
                    🎟️ Manage Coupons
                </a>
            </div>
        </div>
    </div>
</body>
</html>
