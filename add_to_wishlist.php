<?php
require_once 'auth.php';
require_once 'db.php';

// Customers must be logged in.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to save products to your wishlist.');
}

// Only accept POST requests with a valid CSRF token.
require_valid_post('shop.php');

$productId = filter_var(
    $_POST['product_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$productId || $productId < 1) {
    redirect('shop.php', 'Invalid product selected.');
}

$userId = (int)$_SESSION['user']['id'];

$conn = db_connect();

if (!$conn) {
    redirect('shop.php', 'Unable to access your wishlist.');
}

// Check that the product exists and is available.
$sql = "
    SELECT id
    FROM products
    WHERE id = ?
      AND is_active = 1
";

$stmt = db_query($conn, $sql, [$productId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to check product availability.');
}

$product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$product) {
    sqlsrv_close($conn);
    redirect('shop.php', 'This product is unavailable.');
}

// Check whether the product is already saved.
$sql = "
    SELECT id
    FROM wishlist
    WHERE user_id = ?
      AND product_id = ?
";

$stmt = db_query($conn, $sql, [$userId, $productId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to check your wishlist.');
}

$existing = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if ($existing) {
    sqlsrv_close($conn);
    redirect('shop.php', 'This product is already in your wishlist.');
}

// Save the product.
$sql = "
    INSERT INTO wishlist (user_id, product_id)
    VALUES (?, ?)
";

$stmt = db_query($conn, $sql, [$userId, $productId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to save this product.');
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);

redirect('shop.php', 'Product added to your wishlist.');
