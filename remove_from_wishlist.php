<?php
require_once 'auth.php';
require_once 'db.php';

// Customers must be logged in.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to manage your wishlist.');
}

// Only accept POST requests with a valid CSRF token.
require_valid_post('wishlist.php');

$wishlistId = filter_var(
    $_POST['wishlist_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$wishlistId || $wishlistId < 1) {
    redirect('wishlist.php', 'Invalid wishlist item.');
}

$userId = (int)$_SESSION['user']['id'];

$conn = db_connect();

if (!$conn) {
    redirect('wishlist.php', 'Unable to update your wishlist.');
}

// Only remove items belonging to the logged-in customer.
$sql = "
    DELETE FROM wishlist
    WHERE id = ?
      AND user_id = ?
";

$stmt = db_query($conn, $sql, [$wishlistId, $userId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('wishlist.php', 'Unable to remove this product.');
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);

redirect('wishlist.php', 'Product removed from your wishlist.');
