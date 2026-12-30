<?php
require_once 'partials.php';
require_once 'db.php';

// Customers must be logged in.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to view your order.');
}

$userId = (int)$_SESSION['user']['id'];

$orderId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$orderId || $orderId < 1) {
    redirect('account.php', 'Invalid order number.');
}

$conn = db_connect();

if (!$conn) {
    redirect('account.php', 'Unable to retrieve your order.');
}

// Only retrieve orders belonging to the logged-in customer.
$sql = "
    SELECT id, total, order_status, payment_status, created_at
    FROM customer_orders
    WHERE id = ? AND user_id = ?
";

$stmt = db_query($conn, $sql, [$orderId, $userId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('account.php', 'Unable to retrieve your order.');
}

$order = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$order) {
    sqlsrv_close($conn);
    redirect('account.php', 'Order not found.');
}

// Retrieve the products belonging to this order.
$sql = "
    SELECT product_name, quantity, unit_price
    FROM order_items
    WHERE order_id = ?
    ORDER BY id
";

$stmt = db_query($conn, $sql, [$orderId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('account.php', 'Unable to retrieve your order items.');
}

$items = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $items[] = $row;
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);

page_start('Order confirmation');

$orderDate = $order['created_at'] instanceof DateTimeInterface
    ? $order['created_at']->format('d/m/Y H:i')
    : '';

?>

<section class="card">
    <h1>Thank you for your order!</h1>

    <p>Your order has been successfully placed.</p>

    <h2>Order #<?= (int)$order['id'] ?></h2>

    <p>
        <strong>Order date:</strong>
        <?= htmlspecialchars($orderDate) ?>
    </p>

    <p>
        <strong>Order status:</strong>
        <?= htmlspecialchars($order['order_status']) ?>
    </p>

    <p>
        <strong>Payment status:</strong>
        <?= htmlspecialchars($order['payment_status']) ?>
    </p>

    <h2>Order summary</h2>

    <?php foreach ($items as $item): ?>
        <article>
            <h3><?= htmlspecialchars($item['product_name']) ?></h3>

            <p>Quantity: <?= (int)$item['quantity'] ?></p>

            <p>
                Unit price:
                &pound;<?= number_format((float)$item['unit_price'], 2) ?>
            </p>

            <p>
                Subtotal:
                &pound;<?= number_format(
                    (int)$item['quantity'] * (float)$item['unit_price'],
                    2
                ) ?>
            </p>
        </article>
    <?php endforeach; ?>

    <h2>
        Total paid: &pound;<?= number_format((float)$order['total'], 2) ?>
    </h2>

    <p>
        This is a simulated payment. No real money has been taken.
    </p>

    <a href="shop.php">Continue shopping</a>
</section>

<?php page_end(); ?>
