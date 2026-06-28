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
        $code = sanitize($_POST['code'] ?? '');
        $discount_percentage = (float)($_POST['discount_percentage'] ?? 0);
        $discount_amount = (float)($_POST['discount_amount'] ?? 0);
        $usage_limit = (int)($_POST['usage_limit'] ?? 0);
        $expires_at = sanitize($_POST['expires_at'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (!$code || (!$discount_percentage && !$discount_amount) || !$expires_at) {
            $message = 'All required fields must be filled';
        } else {
            if ($action === 'add') {
                $stmt = $conn->prepare('INSERT INTO coupons (code, discount_percentage, discount_amount, usage_limit, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('sddiss', $code, $discount_percentage, $discount_amount, $usage_limit, $expires_at, $is_active);
                if ($stmt->execute()) {
                    $message = 'Coupon created successfully';
                    $action = 'list';
                } else {
                    $message = 'Error creating coupon: ' . $conn->error;
                }
            } else {
                $coupon_id = (int)($_GET['id'] ?? 0);
                $stmt = $conn->prepare('UPDATE coupons SET code=?, discount_percentage=?, discount_amount=?, usage_limit=?, expires_at=?, is_active=? WHERE coupon_id=?');
                $stmt->bind_param('sddissi', $code, $discount_percentage, $discount_amount, $usage_limit, $expires_at, $is_active, $coupon_id);
                if ($stmt->execute()) {
                    $message = 'Coupon updated successfully';
                    $action = 'list';
                } else {
                    $message = 'Error updating coupon: ' . $conn->error;
                }
            }
        }
    } elseif ($action === 'delete') {
        $coupon_id = (int)($_GET['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM coupons WHERE coupon_id=?');
        $stmt->bind_param('i', $coupon_id);
        if ($stmt->execute()) {
            $message = 'Coupon deleted successfully';
        } else {
            $message = 'Error deleting coupon: ' . $conn->error;
        }
        $action = 'list';
    }
}

// Get coupon for edit
$coupon = null;
if ($action === 'edit') {
    $coupon_id = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare('SELECT * FROM coupons WHERE coupon_id=?');
    $stmt->bind_param('i', $coupon_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $coupon = $result->fetch_assoc();
    if (!$coupon) {
        $action = 'list';
        $message = 'Coupon not found';
    }
}

// Get all coupons for list view
$coupons = [];
if ($action === 'list') {
    $result = $conn->query('SELECT * FROM coupons ORDER BY created_at DESC');
    while ($row = $result->fetch_assoc()) {
        $coupons[] = $row;
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $action === 'list' ? 'Manage Coupons' : ($action === 'add' ? 'Add Coupon' : 'Edit Coupon'); ?> - Smart GameZone Admin</title>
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
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        .form-actions { display: flex; gap: 10px; }
        .table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .table th { background: #f3f4f6; padding: 12px; text-align: left; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
        .table td { padding: 12px; border-bottom: 1px solid #e5e7eb; }
        .table tr:hover { background: #f9fafb; }
        .action-buttons { display: flex; gap: 8px; }
        .action-buttons .btn { padding: 6px 12px; font-size: 12px; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .badge-active { background: #d1fae5; color: #065f46; }
        .badge-inactive { background: #fee2e2; color: #991b1b; }
        .checkbox-group { display: flex; align-items: center; gap: 8px; }
        .checkbox-group input { width: auto; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo $action === 'list' ? 'Manage Coupons' : ($action === 'add' ? 'Add Coupon' : 'Edit Coupon'); ?></h1>
            <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'Error') === false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <div style="margin-bottom: 20px;">
                <a href="admin_coupons.php?action=add" class="btn btn-primary">+ Add New Coupon</a>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Discount</th>
                        <th>Usage Limit</th>
                        <th>Uses</th>
                        <th>Expires At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $c): ?>
                        <tr>
                            <td><strong><?php echo sanitize($c['code']); ?></strong></td>
                            <td>
                                <?php if ($c['discount_percentage'] > 0): ?>
                                    <?php echo $c['discount_percentage']; ?>% off
                                <?php else: ?>
                                    KSh <?php echo number_format($c['discount_amount'], 2); ?> off
                                <?php endif; ?>
                            </td>
                            <td><?php echo $c['usage_limit'] ?: 'Unlimited'; ?></td>
                            <td><?php echo $c['uses']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($c['expires_at'])); ?></td>
                            <td>
                                <span class="badge <?php echo $c['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                    <?php echo $c['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="admin_coupons.php?action=edit&id=<?php echo $c['coupon_id']; ?>" class="btn btn-primary">Edit</a>
                                    <a href="admin_coupons.php?action=delete&id=<?php echo $c['coupon_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure?');">Delete</a>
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
                    <label>Coupon Code *</label>
                    <input type="text" name="code" value="<?php echo $coupon ? sanitize($coupon['code']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Discount Percentage (%)</label>
                    <input type="number" name="discount_percentage" step="0.01" min="0" max="100" value="<?php echo $coupon ? $coupon['discount_percentage'] : ''; ?>">
                </div>

                <div class="form-group">
                    <label>Discount Amount (KSh)</label>
                    <input type="number" name="discount_amount" step="0.01" min="0" value="<?php echo $coupon ? $coupon['discount_amount'] : ''; ?>">
                </div>

                <div class="form-group">
                    <label>Usage Limit (0 = unlimited)</label>
                    <input type="number" name="usage_limit" min="0" value="<?php echo $coupon ? $coupon['usage_limit'] : '0'; ?>">
                </div>

                <div class="form-group">
                    <label>Expires At *</label>
                    <input type="datetime-local" name="expires_at" value="<?php echo $coupon ? date('Y-m-d\TH:i', strtotime($coupon['expires_at'])) : ''; ?>" required>
                </div>

                <div class="form-group checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" <?php echo $coupon && $coupon['is_active'] ? 'checked' : ''; ?>>
                    <label for="is_active" style="margin-bottom: 0;">Active</label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $action === 'add' ? 'Add Coupon' : 'Update Coupon'; ?>
                    </button>
                    <a href="admin_coupons.php?action=list" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
