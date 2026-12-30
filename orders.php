<?php
require_once 'partials.php';
require_once 'db.php';

// Customers must be logged in.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to view your orders.');
}

$userId = (int)$_SESSION['user']['id'];

$conn = db_connect();

if (!$conn) {
    redirect('account.php', 'Unable to retrieve your orders.');
}

// Retrieve the customer's orders and their associated products.
$sql = "
    SELECT
        o.id AS order_id,
        o.total,
        o.order_status,
        o.payment_status,
        o.created_at,
        i.product_name,
        i.quantity,
        i.unit_price
    FROM customer_orders o
    LEFT JOIN order_items i ON o.id = i.order_id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC, o.id DESC, i.id
";

$stmt = db_query($conn, $sql, [$userId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('account.php', 'Unable to retrieve your orders.');
}

$orders = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {

    $orderId = (int)$row['order_id'];

    // Create the order entry the first time it appears.
    if (!isset($orders[$orderId])) {
        $createdAt = $row['created_at'];

        $orders[$orderId] = [
            'id' => $orderId,
            'total' => (float)$row['total'],
            'order_status' => $row['order_status'],
            'payment_status' => $row['payment_status'],
            'created_at' => $createdAt instanceof DateTimeInterface
                ? $createdAt->format('d/m/Y H:i')
                : '',
            'items' => []
        ];
    }

    // Add the product to its order.
    if ($row['product_name'] !== null) {
        $orders[$orderId]['items'][] = [
            'name' => $row['product_name'],
            'quantity' => (int)$row['quantity'],
            'price' => (float)$row['unit_price']
        ];
    }
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);

page_start('My orders');
?>

<h1>My Orders</h1>

<p>View your previous purchases and track their order status.</p>

<?php if (empty($orders)): ?>

    <section class="card">
        <h2>No orders yet</h2>
        <p>You haven't placed any orders.</p>
        <a href="shop.php">Start shopping</a>
    </section>

<?php else: ?>

    <?php foreach ($orders as $order): ?>

        <section class="card">

            <h2>Order #<?= $order['id'] ?></h2>

            <p>
                <strong>Order date:</strong>
                <?= htmlspecialchars($order['created_at']) ?>
            </p>

            <p>
                <strong>Order status:</strong>
                <?= htmlspecialchars($order['order_status']) ?>
            </p>

            <p>
                <strong>Payment status:</strong>
                <?= htmlspecialchars($order['payment_status']) ?>
            </p>

            <h3>Products ordered</h3>

            <?php foreach ($order['items'] as $item): ?>

                <article>
                    <p>
                        <strong><?= htmlspecialchars($item['name']) ?></strong>
                    </p>

                    <p>Quantity: <?= $item['quantity'] ?></p>

                    <p>
                        Unit price:
                        &pound;<?= number_format($item['price'], 2) ?>
                    </p>

                    <p>
                        Subtotal:
                        &pound;<?= number_format(
                            $item['quantity'] * $item['price'],
                            2
                        ) ?>
                    </p>
                </article>

            <?php endforeach; ?>

            <h3>
                Order total: &pound;<?= number_format($order['total'], 2) ?>
            </h3>

            <a href="order_confirmation.php?id=<?= $order['id'] ?>">
                View order confirmation
            </a>

        </section>

    <?php endforeach; ?>

<?php endif; ?>

<p><a href="shop.php">Continue shopping</a></p>

<?php page_end(); ?>
