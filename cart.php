<?php
require_once 'config.php';
require_customer();

$conn = db_connect();
$stmt = $conn->prepare('SELECT c.cart_id, p.product_name, p.price, p.stock_quantity, p.image, c.quantity FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.user_id = ? ORDER BY p.product_name');
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($cartId, $productName, $price, $stockQuantity, $image, $quantity);
$items = [];
$total = 0;
while ($stmt->fetch()) {
    $itemTotal = $price * $quantity;
    $items[] = [
        'cart_id' => $cartId,
        'product_name' => $productName,
        'price' => $price,
        'stock_quantity' => $stockQuantity,
        'image' => $image,
        'quantity' => $quantity,
        'item_total' => $itemTotal,
    ];
    $total += $itemTotal;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart | Smart GameZone</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #0b1220; color: #e2e8f0; }
        .shell { max-width: 1120px; margin: 0 auto; padding: 24px; }
        .header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .header h1 { margin: 0; color: #38bdf8; }
        .cart-grid { display: grid; gap: 18px; margin-top: 24px; }
        .item-card { display: grid; grid-template-columns: 120px 1fr auto; gap: 18px; padding: 20px; border-radius: 22px; background: rgba(15, 23, 42, 0.96); border: 1px solid rgba(56, 189, 248, 0.12); }
        .item-card img { width: 120px; height: 120px; object-fit: cover; border-radius: 18px; background: #111827; }
        .item-details { display: grid; gap: 8px; }
        .item-title { margin: 0; font-size: 20px; color: #f8fafc; }
        .item-meta { font-size: 14px; color: #94a3b8; }
        .item-price { font-weight: 700; color: #38bdf8; }
        .cart-summary { margin-top: 24px; padding: 24px; border-radius: 24px; background: rgba(15, 23, 42, 0.96); border: 1px solid rgba(56, 189, 248, 0.12); }
        .checkout-button { display: inline-flex; padding: 14px 18px; border-radius: 14px; background: #38bdf8; color: #0f172a; text-decoration: none; font-weight: 700; }
        .empty { padding: 32px; border-radius: 22px; background: rgba(15, 23, 42, 0.96); text-align: center; }
        .cart-actions { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
        .button { padding: 12px 16px; border-radius: 14px; background: #334155; color: #e2e8f0; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <div class="shell">
        <div class="header">
            <div>
                <h1>Your Cart</h1>
                <p>Review items before checkout.</p>
            </div>
            <div class="cart-actions">
                <a class="button" href="index.php">Continue Shopping</a>
                <a class="button" href="dashboard.php">My Account</a>
            </div>
        </div>

        <?php if (empty($items)): ?>
            <div class="empty">
                <h2>Your cart is empty.</h2>
                <p>Add some products to get started.</p>
            </div>
        <?php else: ?>
            <div class="cart-grid">
                <?php foreach ($items as $item): ?>
                    <div class="item-card">
                        <img src="<?php echo sanitize($item['image'] ?: 'https://via.placeholder.com/260x260?text=Game+Gear'); ?>" alt="<?php echo sanitize($item['product_name']); ?>">
                        <div class="item-details">
                            <h2 class="item-title"><?php echo sanitize($item['product_name']); ?></h2>
                            <div class="item-meta">Price: KSh <?php echo number_format($item['price'], 2); ?></div>
                            <div class="item-meta">Quantity: <?php echo $item['quantity']; ?></div>
                            <div class="item-meta">Subtotal: KSh <?php echo number_format($item['item_total'], 2); ?></div>
                        </div>
                        <div class="item-price">Total: KSh <?php echo number_format($item['item_total'], 2); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <h2>Order Summary</h2>
                <p>Total amount: <strong>KSh <?php echo number_format($total, 2); ?></strong></p>
                <a class="checkout-button" href="checkout.php">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
