<?php
require_once 'config.php';
require_customer();

$orderId = intval($_GET['id'] ?? 0);
if ($orderId <= 0) {
    redirect('index.php');
}

$conn = db_connect();
$stmt = $conn->prepare('SELECT order_id, total_amount, order_status, created_at FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $orderId, $_SESSION['user_id']);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($orderId, $totalAmount, $orderStatus, $createdAt);

if (!$st->fetch()) {
    $st->close();
    $conn->close();
    redirect('index.php');
}
$st->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation | Smart GameZone</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #020617; color: #e2e8f0; }
        .shell { max-width: 720px; margin: 0 auto; padding: 24px; }
        .card { border-radius: 24px; background: rgba(15, 23, 42, 0.95); padding: 28px; border: 1px solid rgba(56, 189, 248, 0.12); }
        .card h1 { margin: 0 0 12px; color: #38bdf8; }
        .card p { margin: 10px 0; line-height: 1.7; }
        .button { display: inline-flex; padding: 14px 18px; border-radius: 14px; background: #38bdf8; color: #0f172a; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <div class="shell">
        <div class="card">
            <h1>Thank you for your order!</h1>
            <p>Your order has been received and is now being processed.</p>
            <p><strong>Order Number:</strong> <?php echo $orderId; ?></p>
            <p><strong>Total Amount:</strong> KSh <?php echo number_format($totalAmount, 2); ?></p>
            <p><strong>Status:</strong> <?php echo sanitize($orderStatus); ?></p>
            <p><strong>Placed on:</strong> <?php echo sanitize($createdAt); ?></p>
            <a class="button" href="index.php">Continue Shopping</a>
        </div>
    </div>
</body>
</html>
