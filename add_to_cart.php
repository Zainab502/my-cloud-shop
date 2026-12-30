
<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once 'auth.php';
require_once 'db.php';

// Customers must be logged in.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in before adding products to your cart.');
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
    redirect('shop.php', 'Unable to access your cart. Please try again.');
}

// Start a transaction so stock and cart quantities
// are checked and updated together.
if (!sqlsrv_begin_transaction($conn)) {
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to update your cart.');
}

// Retrieve the active product and existing cart quantity.
// Locks help prevent simultaneous updates exceeding stock.
$sql = "
    SELECT
        p.stock,
        c.quantity AS cart_quantity
    FROM products p WITH (UPDLOCK, HOLDLOCK)
    LEFT JOIN cart_items c WITH (UPDLOCK, HOLDLOCK)
        ON c.product_id = p.id
        AND c.user_id = ?
    WHERE p.id = ?
      AND p.is_active = 1
";

$stmt = db_query($conn, $sql, [$userId, $productId]);

if ($stmt === false) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to check product availability.');
}

$product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$product) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('shop.php', 'This product is unavailable.');
}

$stock = (int)$product['stock'];
$currentQuantity = $product['cart_quantity'] === null
    ? 0
    : (int)$product['cart_quantity'];

$newQuantity = $currentQuantity + 1;

// Check stock before adding the item.
if ($stock < 1 || $newQuantity > $stock) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('shop.php', 'There is not enough stock available.');
}

if ($currentQuantity > 0) {

    // Product already exists in the customer's cart.
    $sql = "
        UPDATE cart_items
        SET quantity = ?,
            updated_at = SYSUTCDATETIME()
        WHERE user_id = ?
          AND product_id = ?
    ";

    $stmt = db_query(
        $conn,
        $sql,
        [$newQuantity, $userId, $productId]
    );

} else {

    // First time this customer has added this product.
    $sql = "
        INSERT INTO cart_items
            (user_id, product_id, quantity)
        VALUES (?, ?, 1)
    ";

    $stmt = db_query(
        $conn,
        $sql,
        [$userId, $productId]
    );
}

if ($stmt === false) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to add this product to your cart.');
}

sqlsrv_free_stmt($stmt);

// Commit the successful cart update.
if (!sqlsrv_commit($conn)) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to save your cart.');
}

sqlsrv_close($conn);

redirect('cart.php', 'Product added to your cart.');
