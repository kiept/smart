<?php
require_once 'config.php';

$productId = intval($_GET['id'] ?? 0);
if ($productId <= 0) {
    redirect('index.php');
}

$conn = db_connect();
$stmt = $conn->prepare('SELECT p.product_id, p.product_name, p.brand, p.description, p.price, p.stock_quantity, p.image, c.category_name FROM products p JOIN categories c ON p.category_id = c.category_id WHERE p.product_id = ? LIMIT 1');
$stmt->bind_param('i', $productId);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($productId, $productName, $brand, $description, $price, $stockQuantity, $image, $categoryName);

if (!$stmt->fetch()) {
    $stmt->close();
    $conn->close();
    redirect('index.php');
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitize($productName); ?> | Smart GameZone</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #060b16; color: #e2e8f0; }
        .page { max-width: 1040px; margin: 0 auto; padding: 24px; }
        .breadcrumb { margin-bottom: 18px; }
        .breadcrumb a { color: #38bdf8; text-decoration: none; }
        .layout { display: grid; grid-template-columns: minmax(280px, 1.1fr) minmax(280px, 0.9fr); gap: 24px; }
        .card { border-radius: 24px; background: rgba(15, 23, 42, 0.95); padding: 24px; border: 1px solid rgba(56, 189, 248, 0.12); }
        .product-image { width: 100%; border-radius: 18px; object-fit: cover; background: #111827; }
        .product-meta { color: #94a3b8; margin-top: 10px; font-size: 14px; }
        .product-title { margin: 14px 0 8px; font-size: 32px; color: #f8fafc; }
        .product-price { font-size: 28px; font-weight: 700; color: #38bdf8; margin: 0; }
        .stock { margin-top: 8px; color: #cbd5e1; }
        .description { margin-top: 20px; line-height: 1.75; color: #cbd5e1; }
        .actions { margin-top: 24px; display: grid; gap: 14px; }
        .actions button, .actions a { padding: 14px 18px; border-radius: 14px; border: none; cursor: pointer; text-decoration: none; font-weight: 700; }
        .primary { background: #38bdf8; color: #0f172a; }
        .secondary { background: #334155; color: #e2e8f0; }
        .secondary:hover { background: #1d2939; }
        .notes { margin-top: 16px; color: #94a3b8; font-size: 13px; }
    </style>
</head>
<body>
    <div class="page">
        <div class="breadcrumb"><a href="index.php">Home</a> &rsaquo; <?php echo sanitize($categoryName); ?> &rsaquo; <?php echo sanitize($productName); ?></div>
        <div class="layout">
            <div class="card">
                <img class="product-image" src="<?php echo sanitize($image ?: 'https://via.placeholder.com/840x520?text=Smart+GameZone'); ?>" alt="<?php echo sanitize($productName); ?>">
                <h1 class="product-title"><?php echo sanitize($productName); ?></h1>
                <p class="product-meta">Brand: <?php echo sanitize($brand); ?> | Category: <?php echo sanitize($categoryName); ?></p>
                <p class="product-price">KSh <?php echo number_format($price, 2); ?></p>
                <p class="stock"><?php echo $stockQuantity > 0 ? 'In stock: ' . $stockQuantity : 'Out of stock'; ?></p>
                <p class="description"><?php echo nl2br(sanitize($description)); ?></p>
            </div>
            <div class="card">
                <h2>Purchase</h2>
                <p class="notes">This product can be added to your cart. Customers must be signed in to buy.</p>
                <?php if ($stockQuantity > 0): ?>
                    <?php if (is_logged_in()): ?>
                        <form action="add_to_cart.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                            <label for="quantity">Quantity</label>
                            <input id="quantity" name="quantity" type="number" min="1" max="<?php echo $stockQuantity; ?>" value="1" style="width:100%;padding:12px 14px;margin:10px 0;border-radius:12px;border:1px solid #334155;background:#020617;color:#e2e8f0;">
                            <button class="primary" type="submit">Add to Cart</button>
                        </form>
                    <?php else: ?>
                        <a class="primary" href="login.php">Sign in to add to cart</a>
                    <?php endif; ?>
                <?php else: ?>
                    <button class="secondary" disabled>Out of stock</button>
                <?php endif; ?>
                <a class="secondary" href="index.php">Continue shopping</a>
                <?php if (is_logged_in()): ?>
                    <form action="wishlist.php" method="post" style="margin-top: 10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                        <input type="hidden" name="action" value="add">
                        <button class="secondary" type="submit">❤️ Add to Wishlist</button>
                    </form>
                <?php endif; ?>
                <a class="secondary" href="reviews.php?product_id=<?php echo $productId; ?>" style="display: inline-block; margin-top: 10px;">⭐ View Reviews</a>
            </div>
        </div>
    </div>
</body>
</html>
