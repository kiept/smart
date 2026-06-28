<?php
require_once 'config.php';
require_customer();

$conn = db_connect();
$stmt = $conn->prepare('SELECT c.product_id, p.product_name, p.price, p.stock_quantity, c.quantity FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.user_id = ?');
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($productId, $productName, $price, $stockQuantity, $quantity);
$items = [];
$total = 0;
while ($stmt->fetch()) {
    $itemTotal = $price * $quantity;
    $items[] = [
        'product_id' => $productId,
        'product_name' => $productName,
        'price' => $price,
        'quantity' => $quantity,
        'item_total' => $itemTotal,
        'stock_quantity' => $stockQuantity,
    ];
    $total += $itemTotal;
}
$stmt->close();

if (empty($items)) {
    redirect('cart.php');
}

// Handle coupon code
$coupon_discount = 0;
$coupon_code = '';
$coupon_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    $coupon_code = sanitize($_POST['coupon_code'] ?? '');
    
    if ($coupon_code) {
        $stmt = $conn->prepare('SELECT coupon_id, discount_percentage, discount_amount, usage_limit, uses FROM coupons WHERE code = ? AND is_active = 1 AND expires_at > NOW()');
        $stmt->bind_param('s', $coupon_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $coupon = $result->fetch_assoc();
        
        if ($coupon) {
            if ($coupon['usage_limit'] && $coupon['uses'] >= $coupon['usage_limit']) {
                $coupon_message = 'This coupon has reached its usage limit';
            } else {
                if ($coupon['discount_percentage'] > 0) {
                    $coupon_discount = ($total * $coupon['discount_percentage']) / 100;
                } else {
                    $coupon_discount = $coupon['discount_amount'];
                }
                $coupon_message = 'Coupon applied successfully! You save KSh ' . number_format($coupon_discount, 2);
            }
        } else {
            $coupon_message = 'Invalid or expired coupon code';
        }
    }
}

$final_total = $total - $coupon_discount;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid submission. Please try again.';
    } else {
        $conn->begin_transaction();
        try {
            $orderStmt = $conn->prepare('INSERT INTO orders (user_id, total_amount) VALUES (?, ?)');
            $orderStmt->bind_param('id', $_SESSION['user_id'], $final_total);
            $orderStmt->execute();
            $orderId = $orderStmt->insert_id;
            $orderStmt->close();

            $itemStmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
            $updateStock = $conn->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?');

            foreach ($items as $item) {
                $itemStmt->bind_param('iiid', $orderId, $item['product_id'], $item['quantity'], $item['price']);
                $itemStmt->execute();
                $updateStock->bind_param('ii', $item['quantity'], $item['product_id']);
                $updateStock->execute();
            }

            // Update coupon usage if used
            if ($coupon_discount > 0) {
                $stmt = $conn->prepare('UPDATE coupons SET uses = uses + 1 WHERE code = ?');
                $stmt->bind_param('s', $_POST['coupon_code']);
                $stmt->execute();
            }

            $itemStmt->close();
            $updateStock->close();
            $conn->query('DELETE FROM cart WHERE user_id = ' . intval($_SESSION['user_id']));
            $conn->commit();
            $conn->close();
            redirect('order_confirmation.php?id=' . $orderId);
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Checkout failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Smart GameZone</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #020617; color: #e2e8f0; }
        .shell { max-width: 1040px; margin: 0 auto; padding: 24px; }
        .panel { border-radius: 24px; background: rgba(15, 23, 42, 0.95); padding: 28px; border: 1px solid rgba(56, 189, 248, 0.12); }
        .panel h1 { margin: 0 0 16px; color: #38bdf8; }
        .summary { display: grid; gap: 18px; margin-top: 18px; }
        .summary-row { display: flex; justify-content: space-between; align-items: center; }
        .summary-row strong { font-size: 16px; }
        .total { font-size: 26px; font-weight: 700; color: #38bdf8; }
        .actions { margin-top: 22px; display: flex; flex-wrap: wrap; gap: 12px; }
        .button, .secondary { padding: 14px 18px; border-radius: 14px; text-decoration: none; font-weight: 700; border: none; cursor: pointer; }
        .button { background: #38bdf8; color: #0f172a; }
        .secondary { background: #334155; color: #e2e8f0; }
        .error { margin-top: 18px; color: #f87171; }
        .success { margin-top: 18px; color: #4ade80; }
        .coupon-section { margin-top: 20px; padding: 16px; background: rgba(56, 189, 248, 0.1); border-radius: 12px; }
        .coupon-input { display: flex; gap: 8px; }
        .coupon-input input { flex: 1; padding: 10px; border-radius: 8px; border: 1px solid #334155; background: #020617; color: #e2e8f0; }
        .coupon-input button { padding: 10px 16px; background: #334155; color: #e2e8f0; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; }
        .coupon-input button:hover { background: #475569; }
        .discount-row { color: #4ade80; }
    </style>
</head>
<body>
    <div class="shell">
        <div class="panel">
            <h1>Checkout</h1>
            <?php if (!empty($error)): ?>
                <div class="error"><?php echo sanitize($error); ?></div>
            <?php endif; ?>

            <div class="summary">
                <?php foreach ($items as $item): ?>
                    <div class="summary-row">
                        <span><?php echo sanitize($item['product_name']); ?> x <?php echo $item['quantity']; ?></span>
                        <strong>KSh <?php echo number_format($item['item_total'], 2); ?></strong>
                    </div>
                <?php endforeach; ?>
                
                <div class="coupon-section">
                    <h3 style="margin: 0 0 10px; color: #e2e8f0;">Have a coupon code?</h3>
                    <form method="post" class="coupon-input">
                        <input type="text" name="coupon_code" placeholder="Enter coupon code" value="<?php echo sanitize($coupon_code); ?>">
                        <button type="submit" name="apply_coupon">Apply</button>
                    </form>
                    <?php if ($coupon_message): ?>
                        <div style="margin-top: 8px; font-size: 12px; color: <?php echo strpos($coupon_message, 'successfully') !== false ? '#4ade80' : '#f87171'; ?>;">
                            <?php echo htmlspecialchars($coupon_message); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($coupon_discount > 0): ?>
                    <div class="summary-row discount-row">
                        <span>Discount</span>
                        <strong>-KSh <?php echo number_format($coupon_discount, 2); ?></strong>
                    </div>
                <?php endif; ?>
                
                <div class="summary-row total">
                    <span>Order Total</span>
                    <span>KSh <?php echo number_format($final_total, 2); ?></span>
                </div>
            </div>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="coupon_code" value="<?php echo sanitize($coupon_code); ?>">
                <div class="actions">
                    <button class="button" type="submit" name="place_order">Place Order</button>
                    <a class="secondary" href="cart.php">Back to Cart</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
