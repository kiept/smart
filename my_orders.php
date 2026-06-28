<?php
require 'config.php';
require_customer();

$conn = db_connect();
$user_id = $_SESSION['user_id'];

// Get all orders for the customer
$orders = [];
$result = $conn->query("
    SELECT order_id, total_amount, order_status, created_at
    FROM orders
    WHERE user_id = $user_id
    ORDER BY created_at DESC
");
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

// Get order items for each order
$order_details = [];
foreach ($orders as $order) {
    $result = $conn->query("
        SELECT oi.order_item_id, oi.product_id, oi.quantity, oi.price, p.product_name, p.image
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = {$order['order_id']}
    ");
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    $order_details[$order['order_id']] = $items;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Smart GameZone</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #f4f7ff; color: #1f2937; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; color: #2563eb; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; background: #2563eb; color: white; }
        .btn:hover { background: #1d4ed8; }
        .order-card { background: white; border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #e5e7eb; padding-bottom: 15px; }
        .order-header h3 { font-size: 16px; color: #1f2937; }
        .order-info { display: flex; gap: 30px; margin-bottom: 15px; }
        .order-info-item { display: flex; flex-direction: column; }
        .order-info-item label { font-size: 12px; color: #6b7280; font-weight: 600; margin-bottom: 4px; }
        .order-info-item value { font-size: 14px; color: #1f2937; font-weight: 600; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #0c4a6e; }
        .status-shipped { background: #e0e7ff; color: #3730a3; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .order-items { margin-bottom: 15px; }
        .order-item { display: flex; gap: 15px; padding: 10px; background: #f9fafb; border-radius: 6px; margin-bottom: 10px; align-items: center; }
        .order-item img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; background: #e5e7eb; }
        .order-item-details { flex: 1; }
        .order-item-name { font-weight: 600; margin-bottom: 4px; }
        .order-item-qty { font-size: 12px; color: #6b7280; }
        .order-item-price { text-align: right; font-weight: 600; color: #2563eb; }
        .order-total { text-align: right; font-size: 16px; font-weight: 700; color: #2563eb; margin-top: 10px; padding-top: 10px; border-top: 1px solid #e5e7eb; }
        .empty-message { text-align: center; padding: 40px; background: white; border-radius: 8px; }
        .empty-message p { color: #6b7280; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>My Orders</h1>
            <a href="dashboard.php" class="btn">Back</a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-message">
                <p>You haven't placed any orders yet.</p>
                <a href="index.php" class="btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?php echo $order['order_id']; ?></h3>
                            <small style="color: #6b7280;"><?php echo date('F d, Y', strtotime($order['created_at'])); ?></small>
                        </div>
                        <span class="status-badge status-<?php echo $order['order_status']; ?>">
                            <?php echo ucfirst($order['order_status']); ?>
                        </span>
                    </div>

                    <div class="order-items">
                        <?php foreach ($order_details[$order['order_id']] as $item): ?>
                            <div class="order-item">
                                <img src="<?php echo sanitize($item['image']); ?>" alt="<?php echo sanitize($item['product_name']); ?>">
                                <div class="order-item-details">
                                    <div class="order-item-name"><?php echo sanitize($item['product_name']); ?></div>
                                    <div class="order-item-qty">Quantity: <?php echo $item['quantity']; ?></div>
                                </div>
                                <div class="order-item-price">KSh <?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="order-total">
                        Total: KSh <?php echo number_format($order['total_amount'], 2); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
