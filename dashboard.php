<?php
require_once 'config.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Smart GameZone</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e2e8f0;
        }

        .container {
            max-width: 960px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        .panel {
            background: rgba(15, 23, 42, 0.90);
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 24px 80px rgba(15, 23, 42, 0.25);
        }

        .panel h1 {
            margin: 0 0 12px;
            font-size: 34px;
            color: #f8fafc;
        }

        .panel p {
            margin: 0 0 28px;
            color: #94a3b8;
            line-height: 1.7;
        }

        .actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 14px;
            margin-top: 28px;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 14px 18px;
            border-radius: 14px;
            border: none;
            background: #38bdf8;
            color: #0f172a;
            text-decoration: none;
            font-weight: 700;
            transition: transform 0.2s ease, background 0.2s ease;
            text-align: center;
        }

        .button:hover {
            background: #22c55e;
            transform: translateY(-1px);
        }

        .button.secondary {
            background: #1e293b;
            color: #38bdf8;
            border: 1px solid #38bdf8;
        }

        .button.secondary:hover {
            background: #38bdf8;
            color: #0f172a;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="panel">
            <h1>Welcome back, <?php echo sanitize($_SESSION['fullname']); ?>!</h1>
            <p>This is your Smart GameZone dashboard. From here, you can continue browsing products, manage your orders, and access your account tools.</p>

            <div class="actions">
                <a class="button secondary" href="index.php">🛍️ Browse Products</a>
                <a class="button secondary" href="my_orders.php">📦 My Orders</a>
                <a class="button secondary" href="profile.php">👤 My Profile</a>
                <a class="button secondary" href="wishlist.php">❤️ My Wishlist</a>
                <a class="button secondary" href="cart.php">🛒 My Cart</a>
                <a class="button" href="logout.php">Sign Out</a>
            </div>
        </div>
    </div>
</body>
</html>
