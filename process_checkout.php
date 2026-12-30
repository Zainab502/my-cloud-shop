<?php
require_once 'auth.php';
require_once 'db.php';

// Customers must be logged in.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to continue.');
}

// Only accept POST requests with a valid CSRF token.
require_valid_post('checkout.php');

$userId = (int)$_SESSION['user']['id'];

$conn = db_connect();

if (!$conn) {
    redirect('cart.php', 'Unable to process your order. Please try again.');
}

// Start a database transaction so all order changes succeed together.
if (!sqlsrv_begin_transaction($conn)) {
    sqlsrv_close($conn);
    redirect('cart.php', 'Unable to start checkout. Please try again.');
}

// Retrieve the customer's cart and lock the relevant rows.
// This prevents stock being changed by another checkout at the same time.
$sql = "
    SELECT
        c.product_id,
        c.quantity,
        p.name,
        p.price,
        p.stock,
        p.is_active
    FROM cart_items c WITH (UPDLOCK, HOLDLOCK)
    INNER JOIN products p WITH (UPDLOCK, HOLDLOCK)
        ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.product_id
";

$stmt = db_query($conn, $sql, [$userId]);

if ($stmt === false) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('cart.php', 'Unable to retrieve your cart.');
}

$items = [];
$total = 0;

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $quantity = (int)$row['quantity'];
    $price = (float)$row['price'];
    $stock = (int)$row['stock'];

    // Check that the product is still available.
    if (!(bool)$row['is_active'] || $stock < $quantity || $quantity < 1) {
        sqlsrv_free_stmt($stmt);
        sqlsrv_rollback($conn);
        sqlsrv_close($conn);
        redirect('cart.php', 'A product in your cart is unavailable or has insufficient stock.');
    }

    $subtotal = round($quantity * $price, 2);
    $total += $subtotal;

    $items[] = [
        'product_id' => (int)$row['product_id'],
        'product_name' => $row['name'],
        'quantity' => $quantity,
        'unit_price' => $price
    ];
}

sqlsrv_free_stmt($stmt);

$total = round($total, 2);

// Prevent customers from submitting an empty cart.
if (empty($items)) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('cart.php', 'Your cart is empty.');
}

// Create the order and retrieve its new ID.
$sql = "
    INSERT INTO customer_orders
        (user_id, total, order_status, payment_status)
    OUTPUT INSERTED.id
    VALUES (?, ?, 'Confirmed', 'Simulated - Confirmed')
";

$stmt = db_query($conn, $sql, [$userId, $total]);

if ($stmt === false) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('cart.php', 'Unable to create your order.');
}

$order = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$order) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('cart.php', 'Unable to retrieve your order number.');
}

$orderId = (int)$order['id'];

// Save each product in the order and deduct its stock.
foreach ($items as $item) {

    $sql = "
        INSERT INTO order_items
            (order_id, product_id, product_name, quantity, unit_price)
        VALUES (?, ?, ?, ?, ?)
    ";

    $stmt = db_query($conn, $sql, [
        $orderId,
        $item['product_id'],
        $item['product_name'],
        $item['quantity'],
        $item['unit_price']
    ]);

    if ($stmt === false) {
        sqlsrv_rollback($conn);
        sqlsrv_close($conn);
        redirect('cart.php', 'Unable to save your order items.');
    }

    sqlsrv_free_stmt($stmt);

    // Deduct the purchased quantity from available stock.
    $sql = "
        UPDATE products
        SET stock = stock - ?
        WHERE id = ?
          AND stock >= ?
          AND is_active = 1
    ";

    $stmt = db_query($conn, $sql, [
        $item['quantity'],
        $item['product_id'],
        $item['quantity']
    ]);

    if ($stmt === false || sqlsrv_rows_affected($stmt) !== 1) {
        if ($stmt !== false) {
            sqlsrv_free_stmt($stmt);
        }

        sqlsrv_rollback($conn);
        sqlsrv_close($conn);
        redirect('cart.php', 'Stock could not be updated. Please try again.');
    }

    sqlsrv_free_stmt($stmt);
}

// Empty the customer's cart after a successful order.
$stmt = db_query(
    $conn,
    'DELETE FROM cart_items WHERE user_id = ?',
    [$userId]
);

if ($stmt === false) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('cart.php', 'Unable to clear your cart.');
}

sqlsrv_free_stmt($stmt);

// Commit all changes together.
if (!sqlsrv_commit($conn)) {
    sqlsrv_rollback($conn);
    sqlsrv_close($conn);
    redirect('cart.php', 'Unable to complete your order.');
}

sqlsrv_close($conn);

// Send the customer to their confirmation page.
redirect('order_confirmation.php?id=' . $orderId);
