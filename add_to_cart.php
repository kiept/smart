<?php
require_once 'config.php';
require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    redirect('index.php');
}

$productId = intval($_POST['product_id'] ?? 0);
$quantity = max(1, intval($_POST['quantity'] ?? 1));

$conn = db_connect();
$stmt = $conn->prepare('SELECT stock_quantity FROM products WHERE product_id = ? LIMIT 1');
$stmt->bind_param('i', $productId);
$stmt->execute();
$stmt->bind_result($stockQuantity);
if (!$stmt->fetch()) {
    $stmt->close();
    $conn->close();
    redirect('index.php');
}
$stmt->close();

if ($quantity > $stockQuantity) {
    $quantity = $stockQuantity;
}

$stmt = $conn->prepare('SELECT cart_id, quantity FROM cart WHERE user_id = ? AND product_id = ? LIMIT 1');
$stmt->bind_param('ii', $_SESSION['user_id'], $productId);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($cartId, $existingQuantity);

if ($stmt->num_rows === 1 && $stmt->fetch()) {
    $stmt->close();
    $newQuantity = min($stockQuantity, $existingQuantity + $quantity);
    $update = $conn->prepare('UPDATE cart SET quantity = ? WHERE cart_id = ?');
    $update->bind_param('ii', $newQuantity, $cartId);
    $update->execute();
    $update->close();
} else {
    $stmt->close();
    $insert = $conn->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)');
    $insert->bind_param('iii', $_SESSION['user_id'], $productId, $quantity);
    $insert->execute();
    $insert->close();
}

$conn->close();
redirect('cart.php');
