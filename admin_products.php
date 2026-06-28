<?php
require 'config.php';
require_admin();

$conn = db_connect();
$action = $_GET['action'] ?? 'list';
$message = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('CSRF token validation failed');
    }

    if ($action === 'add' || $action === 'edit') {
        $product_name = sanitize($_POST['product_name'] ?? '');
        $brand = sanitize($_POST['brand'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
        $description = sanitize($_POST['description'] ?? '');
        $image = sanitize($_POST['image'] ?? '');

        if (!$product_name || !$brand || !$category_id || $price <= 0) {
            $message = 'All fields are required and price must be positive';
        } else {
            if ($action === 'add') {
                $stmt = $conn->prepare('INSERT INTO products (product_name, brand, category_id, price, stock_quantity, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('ssiidss', $product_name, $brand, $category_id, $price, $stock_quantity, $description, $image);
                if ($stmt->execute()) {
                    $message = 'Product added successfully';
                    $action = 'list';
                } else {
                    $message = 'Error adding product: ' . $conn->error;
                }
            } else {
                $product_id = (int)($_GET['id'] ?? 0);
                $stmt = $conn->prepare('UPDATE products SET product_name=?, brand=?, category_id=?, price=?, stock_quantity=?, description=?, image=? WHERE product_id=?');
                $stmt->bind_param('ssiidssi', $product_name, $brand, $category_id, $price, $stock_quantity, $description, $image, $product_id);
                if ($stmt->execute()) {
                    $message = 'Product updated successfully';
                    $action = 'list';
                } else {
                    $message = 'Error updating product: ' . $conn->error;
                }
            }
        }
    } elseif ($action === 'delete') {
        $product_id = (int)($_GET['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM products WHERE product_id=?');
        $stmt->bind_param('i', $product_id);
        if ($stmt->execute()) {
            $message = 'Product deleted successfully';
        } else {
            $message = 'Error deleting product: ' . $conn->error;
        }
        $action = 'list';
    }
}

// Get categories for dropdown
$categories = [];
$result = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name');
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Get product for edit
$product = null;
if ($action === 'edit') {
    $product_id = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare('SELECT * FROM products WHERE product_id=?');
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    if (!$product) {
        $action = 'list';
        $message = 'Product not found';
    }
}

// Get all products for list view
$products = [];
if ($action === 'list') {
    $result = $conn->query('SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.category_id ORDER BY p.product_name');
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $action === 'list' ? 'Manage Products' : ($action === 'add' ? 'Add Product' : 'Edit Product'); ?> - Smart GameZone Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #f4f7ff; color: #1f2937; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; color: #2563eb; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-primary { background: #2563eb; color: white; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary { background: #6b7280; color: white; }
        .btn-secondary:hover { background: #4b5563; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .message { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; }
        .message.success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .message.error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .form-actions { display: flex; gap: 10px; }
        .table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .table th { background: #f3f4f6; padding: 12px; text-align: left; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
        .table td { padding: 12px; border-bottom: 1px solid #e5e7eb; }
        .table tr:hover { background: #f9fafb; }
        .action-buttons { display: flex; gap: 8px; }
        .action-buttons .btn { padding: 6px 12px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo $action === 'list' ? 'Manage Products' : ($action === 'add' ? 'Add Product' : 'Edit Product'); ?></h1>
            <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'Error') === false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <div style="margin-bottom: 20px;">
                <a href="admin_products.php?action=add" class="btn btn-primary">+ Add New Product</a>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Brand</th>
                        <th>Category</th>
                        <th>Price (KSh)</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?php echo sanitize($p['product_name']); ?></td>
                            <td><?php echo sanitize($p['brand']); ?></td>
                            <td><?php echo sanitize($p['category_name']); ?></td>
                            <td><?php echo number_format($p['price'], 2); ?></td>
                            <td><?php echo $p['stock_quantity']; ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="admin_products.php?action=edit&id=<?php echo $p['product_id']; ?>" class="btn btn-primary">Edit</a>
                                    <a href="admin_products.php?action=delete&id=<?php echo $p['product_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure?');">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <form method="POST" style="max-width: 600px; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="product_name" value="<?php echo $product ? sanitize($product['product_name']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Brand *</label>
                    <input type="text" name="brand" value="<?php echo $product ? sanitize($product['brand']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $product && $product['category_id'] == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Price (KSh) *</label>
                    <input type="number" name="price" step="0.01" value="<?php echo $product ? $product['price'] : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Stock Quantity *</label>
                    <input type="number" name="stock_quantity" value="<?php echo $product ? $product['stock_quantity'] : '0'; ?>" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"><?php echo $product ? sanitize($product['description']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label>Image Path (e.g., images/pc.svg)</label>
                    <input type="text" name="image" value="<?php echo $product ? sanitize($product['image']) : ''; ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $action === 'add' ? 'Add Product' : 'Update Product'; ?>
                    </button>
                    <a href="admin_products.php?action=list" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
