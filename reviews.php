<?php
require 'config.php';

$conn = db_connect();
$product_id = (int)($_GET['product_id'] ?? 0);

if (!$product_id) {
    redirect('index.php');
}

// Get product details
$stmt = $conn->prepare('SELECT product_id, product_name, brand, price, image FROM products WHERE product_id=?');
$stmt->bind_param('i', $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    redirect('index.php');
}

$message = '';
$user_id = $_SESSION['user_id'] ?? null;

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('CSRF token validation failed');
    }

    $rating = (int)($_POST['rating'] ?? 0);
    $review_text = sanitize($_POST['review_text'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $message = 'Please select a valid rating (1-5)';
    } elseif (!$review_text) {
        $message = 'Review text is required';
    } else {
        // Check if user already reviewed this product
        $stmt = $conn->prepare('SELECT review_id FROM reviews WHERE user_id=? AND product_id=?');
        $stmt->bind_param('ii', $user_id, $product_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Update existing review
            $stmt = $conn->prepare('UPDATE reviews SET rating=?, review_text=?, created_at=NOW() WHERE user_id=? AND product_id=?');
            $stmt->bind_param('isii', $rating, $review_text, $user_id, $product_id);
            if ($stmt->execute()) {
                $message = 'Review updated successfully';
            } else {
                $message = 'Error updating review';
            }
        } else {
            // Insert new review
            $stmt = $conn->prepare('INSERT INTO reviews (user_id, product_id, rating, review_text) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('iiis', $user_id, $product_id, $rating, $review_text);
            if ($stmt->execute()) {
                $message = 'Review added successfully';
            } else {
                $message = 'Error adding review';
            }
        }
    }
}

// Get average rating
$result = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE product_id = $product_id");
$rating_info = $result->fetch_assoc();
$avg_rating = round($rating_info['avg_rating'] ?? 0, 1);
$total_reviews = $rating_info['total_reviews'] ?? 0;

// Get all reviews
$reviews = [];
$result = $conn->query("
    SELECT r.review_id, r.rating, r.review_text, r.created_at, u.fullname
    FROM reviews r
    JOIN users u ON r.user_id = u.user_id
    WHERE r.product_id = $product_id
    ORDER BY r.created_at DESC
");
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}

// Check if current user already reviewed
$user_review = null;
if (is_logged_in()) {
    $stmt = $conn->prepare('SELECT rating, review_text FROM reviews WHERE user_id=? AND product_id=?');
    $stmt->bind_param('ii', $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_review = $result->fetch_assoc();
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews - <?php echo sanitize($product['product_name']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #f4f7ff; color: #1f2937; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 24px; color: #2563eb; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; background: #2563eb; color: white; }
        .btn:hover { background: #1d4ed8; }
        .product-header { background: white; border-radius: 8px; padding: 20px; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: flex; gap: 20px; }
        .product-image { width: 100px; height: 100px; object-fit: cover; border-radius: 6px; background: #e5e7eb; }
        .product-info { flex: 1; }
        .product-name { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
        .product-brand { color: #6b7280; font-size: 14px; margin-bottom: 8px; }
        .product-price { font-size: 20px; font-weight: 700; color: #2563eb; }
        .rating-summary { background: white; border-radius: 8px; padding: 20px; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .rating-summary h2 { font-size: 20px; margin-bottom: 15px; }
        .stars { display: flex; gap: 4px; margin-bottom: 10px; }
        .star { font-size: 24px; }
        .star.filled { color: #fbbf24; }
        .star.empty { color: #d1d5db; }
        .rating-text { font-size: 16px; font-weight: 700; color: #1f2937; }
        .rating-count { color: #6b7280; font-size: 14px; }
        .review-form { background: white; border-radius: 8px; padding: 20px; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .review-form h2 { font-size: 20px; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; font-family: inherit; }
        .form-group textarea { resize: vertical; min-height: 120px; }
        .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        .form-actions { display: flex; gap: 10px; }
        .message { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; }
        .message.success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .message.error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .reviews-list { margin-bottom: 30px; }
        .review-item { background: white; border-radius: 8px; padding: 20px; margin-bottom: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .review-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px; }
        .review-author { font-weight: 700; }
        .review-date { color: #6b7280; font-size: 12px; }
        .review-rating { display: flex; gap: 2px; margin-bottom: 8px; }
        .review-rating .star { font-size: 16px; }
        .review-text { color: #374151; line-height: 1.6; }
        .login-prompt { background: white; border-radius: 8px; padding: 30px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .login-prompt p { margin-bottom: 20px; color: #6b7280; }
        .login-prompt a { display: inline-block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Product Reviews</h1>
            <a href="product_details.php?id=<?php echo $product_id; ?>" class="btn">Back to Product</a>
        </div>

        <!-- Product Header -->
        <div class="product-header">
            <img src="<?php echo sanitize($product['image']); ?>" alt="<?php echo sanitize($product['product_name']); ?>" class="product-image">
            <div class="product-info">
                <div class="product-name"><?php echo sanitize($product['product_name']); ?></div>
                <div class="product-brand"><?php echo sanitize($product['brand']); ?></div>
                <div class="product-price">KSh <?php echo number_format($product['price'], 2); ?></div>
            </div>
        </div>

        <!-- Rating Summary -->
        <div class="rating-summary">
            <h2>Customer Reviews</h2>
            <div style="display: flex; align-items: center; gap: 20px;">
                <div>
                    <div style="display: flex; align-items: baseline; gap: 10px; margin-bottom: 5px;">
                        <div class="rating-text"><?php echo $avg_rating; ?></div>
                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star <?php echo $i <= round($avg_rating) ? 'filled' : 'empty'; ?>">★</span>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="rating-count"><?php echo $total_reviews; ?> review<?php echo $total_reviews !== 1 ? 's' : ''; ?></div>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'Error') === false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Review Form -->
        <?php if (is_logged_in()): ?>
            <div class="review-form">
                <h2><?php echo $user_review ? 'Update Your Review' : 'Write a Review'; ?></h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label>Rating *</label>
                        <select name="rating" required>
                            <option value="">Select a rating</option>
                            <option value="5" <?php echo $user_review && $user_review['rating'] == 5 ? 'selected' : ''; ?>>5 Stars - Excellent</option>
                            <option value="4" <?php echo $user_review && $user_review['rating'] == 4 ? 'selected' : ''; ?>>4 Stars - Good</option>
                            <option value="3" <?php echo $user_review && $user_review['rating'] == 3 ? 'selected' : ''; ?>>3 Stars - Average</option>
                            <option value="2" <?php echo $user_review && $user_review['rating'] == 2 ? 'selected' : ''; ?>>2 Stars - Fair</option>
                            <option value="1" <?php echo $user_review && $user_review['rating'] == 1 ? 'selected' : ''; ?>>1 Star - Poor</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Your Review *</label>
                        <textarea name="review_text" required><?php echo $user_review ? sanitize($user_review['review_text']) : ''; ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn">Submit Review</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="login-prompt">
                <p>Please log in to write a review</p>
                <a href="login.php" class="btn">Log In</a>
            </div>
        <?php endif; ?>

        <!-- Reviews List -->
        <div class="reviews-list">
            <h2 style="margin-bottom: 20px; font-size: 20px;">All Reviews</h2>
            <?php if (empty($reviews)): ?>
                <div style="text-align: center; padding: 40px; background: white; border-radius: 8px; color: #6b7280;">
                    No reviews yet. Be the first to review this product!
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div>
                                <div class="review-author"><?php echo sanitize($review['fullname']); ?></div>
                                <div class="review-date"><?php echo date('F d, Y', strtotime($review['created_at'])); ?></div>
                            </div>
                        </div>
                        <div class="review-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star <?php echo $i <= $review['rating'] ? 'filled' : 'empty'; ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <div class="review-text"><?php echo nl2br(sanitize($review['review_text'])); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
