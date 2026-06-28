<?php
require_once 'config.php';

$conn = db_connect();
$products = [];
$categories = [];

$categoryFilter = trim($_GET['category'] ?? '');
$searchTerm = trim($_GET['search'] ?? '');

$categoryStmt = $conn->prepare('SELECT category_id, category_name FROM categories ORDER BY category_name');
$categoryStmt->execute();
$categoryStmt->bind_result($catId, $catName);
while ($categoryStmt->fetch()) {
    $categories[] = ['category_id' => $catId, 'category_name' => $catName];
}
$categoryStmt->close();

$query = 'SELECT p.product_id, p.product_name, p.brand, p.description, p.price, p.stock_quantity, p.image, c.category_name FROM products p JOIN categories c ON p.category_id = c.category_id';
$clauses = [];
$params = [];
$types = '';

if ($categoryFilter !== '') {
    $clauses[] = 'p.category_id = ?';
    $params[] = $categoryFilter;
    $types .= 'i';
}

if ($searchTerm !== '') {
    $clauses[] = '(p.product_name LIKE ? OR p.brand LIKE ? OR p.description LIKE ?)';
    $searchWild = '%' . $searchTerm . '%';
    $params[] = $searchWild;
    $params[] = $searchWild;
    $params[] = $searchWild;
    $types .= 'sss';
}

if (!empty($clauses)) {
    $query .= ' WHERE ' . implode(' AND ', $clauses);
}
$query .= ' ORDER BY p.product_name LIMIT 36';

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($productId, $productName, $brand, $description, $price, $stock, $image, $categoryName);
while ($stmt->fetch()) {
    $products[] = [
        'product_id' => $productId,
        'product_name' => $productName,
        'brand' => $brand,
        'description' => $description,
        'price' => $price,
        'stock_quantity' => $stock,
        'image' => $image,
        'category_name' => $categoryName,
    ];
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart GameZone</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7ff;
            color: #0f172a;
        }

        .page-shell {
            max-width: 1240px;
            margin: 0 auto;
            padding: 24px 20px 40px;
        }

        .page-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding: 18px 0;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 28px;
            font-weight: 800;
            color: #1f2937;
        }

        .logo-block {
            width: 52px;
            height: 52px;
            background: #2563eb;
            border-radius: 16px;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            color: #ffffff;
            font-weight: 700;
            font-size: 18px;
            letter-spacing: 0.08em;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .button,
        .link-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            border-radius: 14px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            background: #ffffff;
            color: #1f2937;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
            font-weight: 700;
        }

        .button:hover,
        .link-button:hover {
            background: #eff6ff;
        }

        .search-panel,
        .product-grid {
            margin-top: 22px;
        }

        .search-panel {
            display: grid;
            grid-template-columns: 1fr minmax(200px, 280px) auto;
            gap: 12px;
            align-items: stretch;
        }

        .search-panel input,
        .search-panel select {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #d1d5db;
            border-radius: 14px;
            background: #ffffff;
            color: #0f172a;
            font-size: 15px;
        }

        .search-panel button {
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 14px;
            min-width: 120px;
        }

        .product-grid {
            display: grid;
            gap: 18px;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }

        .card {
            border-radius: 24px;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
            border: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
        }

        .card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            background: #e2e8f0;
        }

        .card-body {
            padding: 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .card-title {
            font-size: 16px;
            margin: 0 0 10px;
            color: #111827;
        }

        .card-meta {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 10px;
        }

        .card-description {
            font-size: 14px;
            color: #4b5563;
            margin-bottom: 14px;
            min-height: 48px;
        }

        .card-footer {
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .price {
            font-weight: 700;
            color: #1d4ed8;
        }

        .buy-button {
            padding: 10px 18px;
            border-radius: 14px;
            background: #2563eb;
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            flex-shrink: 0;
        }

        .buy-button:hover {
            background: #1d4ed8;
        }

        .stock {
            font-size: 13px;
            color: #6b7280;
        }

        .status {
            font-size: 14px;
            color: #6b7280;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    <div class="page-shell">
        <div class="page-header">
            <div class="brand"><span class="logo-block">GZ</span> Smart GameZone</div>
            <div class="actions">
                <?php if (is_logged_in()): ?>
                    <span>Welcome, <?php echo sanitize($_SESSION['fullname']); ?></span>
                    <a class="button" href="dashboard.php">My Account</a>
                    <a class="button" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="button" href="login.php">Login</a>
                    <a class="button" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>

        <form class="search-panel" action="index.php" method="get">
            <input type="text" name="search" placeholder="Search for products, brands, features..." value="<?php echo sanitize($searchTerm); ?>">
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['category_id']; ?>" <?php if ($categoryFilter == $category['category_id']) echo 'selected'; ?>>
                        <?php echo sanitize($category['category_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="button" type="submit">Filter</button>
        </form>

        <div class="product-grid">
            <?php if (empty($products)): ?>
                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title">No products found</h2>
                        <p class="card-description">Try a different search term or category.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="card">
                        <img src="<?php echo sanitize($product['image']); ?>" alt="<?php echo sanitize($product['product_name']); ?>">
                        <div class="card-body">
                            <h2 class="card-title"><?php echo sanitize($product['product_name']); ?></h2>
                            <div class="card-meta"><?php echo sanitize($product['brand']); ?> · <?php echo sanitize($product['category_name']); ?></div>
                            <p class="card-description"><?php echo sanitize(substr($product['description'], 0, 100)); ?><?php if (strlen($product['description']) > 100) echo '...'; ?></p>
                            <div class="card-footer">
                                <div>
                                    <span class="price">KSh <?php echo number_format($product['price'], 2); ?></span>
                                    <div class="stock"><?php echo $product['stock_quantity'] > 0 ? 'In stock' : 'Out of stock'; ?></div>
                                </div>
                                <a class="buy-button" href="product_details.php?id=<?php echo $product['product_id']; ?>">BUY</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
