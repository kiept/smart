<?php
require 'config.php';
require_customer();

$conn = db_connect();
$user_id = $_SESSION['user_id'];
$message = '';

// Handle add to wishlist (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('CSRF token validation failed');
    }

    $product_id = (int)($_POST['product_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        // Check if already in wishlist
        $stmt = $conn->prepare('SELECT wishlist_id FROM wishlist WHERE user_id=? AND product_id=?');
        $stmt->bind_param('ii', $user_id, $product_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $stmt = $conn->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)');
            $stmt->bind_param('ii', $user_id, $product_id);
            if ($stmt->execute()) {
                $message = 'Added to wishlist';
            }
        } else {
            $message = 'Already in your wishlist';
        }
    } elseif ($action === 'remove') {
        $stmt = $conn->prepare('DELETE FROM wishlist WHERE user_id=? AND product_id=?');
        $stmt->bind_param('ii', $user_id, $product_id);
        if ($stmt->execute()) {
            $message = 'Removed from wishlist';
        }
    }
}

// Get wishlist items
$wishlist = [];
$result = $conn->query("
    SELECT w.wishlist_id, p.product_id, p.product_name, p.brand, p.price, p.image, p.stock_quantity, c.category_name
    FROM wishlist w
    JOIN products p ON w.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE w.user_id = $user_id
    ORDER BY w.added_at DESC
");
while ($row = $result->fetch_assoc()) {
    $wishlist[] = $row;
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - Smart GameZone</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #f4f7ff; color: #1f2937; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; color: #2563eb; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; background: #2563eb; color: white; }
        .btn:hover { background: #1d4ed8; }
        .btn-danger { background: #ef4444; }
        .btn-danger:hover { background: #dc2626; }
        .message { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; }
        .message.success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .card { background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); transition: transform 0.2s, box-shadow 0.2s; }
        .card:hover { transform: translateY(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .card-image { width: 100%; height: 180px; object-fit: cover; background: #e5e7eb; }
        .card-body { padding: 16px; }
        .card-title { font-size: 14px; font-weight: 700; margin-bottom: 6px; color: #1f2937; }
        .card-meta { font-size: 12px; color: #6b7280; margin-bottom: 8px; }
        .card-price { font-size: 16px; font-weight: 700; color: #2563eb; margin-bottom: 12px; }
        .card-footer { display: flex; gap: 8px; }
        .card-footer a { flex: 1; padding: 8px; border-radius: 6px; border: none; cursor: pointer; font-size: 12px; font-weight: 600; text-align: center; text-decoration: none; }
        .btn-add-cart { background: #2563eb; color: white; }
        .btn-add-cart:hover { background: #1d4ed8; }
        .btn-remove { background: #ef4444; color: white; }
        .btn-remove:hover { background: #dc2626; }
        .empty-message { text-align: center; padding: 60px 20px; background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .empty-message p { color: #6b7280; margin-bottom: 20px; font-size: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>❤️ My Wishlist</h1>
            <a href="dashboard.php" class="btn">Back</a>
        </div>

        <?php if ($message): ?>
            <div class="message success">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($wishlist)): ?>
            <div class="empty-message">
                <p>Your wishlist is empty</p>
                <a href="index.php" class="btn">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($wishlist as $product): ?>
                    <div class="card">
                        <img src="<?php echo sanitize($product['image']); ?>" alt="<?php echo sanitize($product['product_name']); ?>" class="card-image">
                        <div class="card-body">
                            <h3 class="card-title"><?php echo sanitize(substr($product['product_name'], 0, 30)); ?></h3>
                            <div class="card-meta"><?php echo sanitize($product['brand']); ?> · <?php echo sanitize($product['category_name']); ?></div>
                            <div class="card-price">KSh <?php echo number_format($product['price'], 2); ?></div>
                            <div class="card-footer">
                                <a href="product_details.php?id=<?php echo $product['product_id']; ?>" class="btn-add-cart">View Details</a>
                                <form method="POST" style="flex: 1;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <button type="submit" class="btn-remove" style="width: 100%; margin: 0;">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
