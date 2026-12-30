<?php
require_once 'partials.php';
require_once 'db.php';

// Only logged-in customers can view their cart.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to view your cart.');
}

$userId = (int)$_SESSION['user']['id'];

$conn = db_connect();
$cartItems = [];

if ($conn) {
    $sql = "
        SELECT
            c.id AS cart_id,
            c.quantity,
            p.id AS product_id,
            p.name,
            p.category,
            p.colour,
            p.price,
            p.stock
        FROM cart_items c
        INNER JOIN products p
            ON c.product_id = p.id
        WHERE c.user_id = ?
          AND p.is_active = 1
        ORDER BY c.created_at DESC
    ";

    $stmt = db_query($conn, $sql, [$userId]);

    if ($stmt !== false) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $row['quantity'] = (int)$row['quantity'];
            $row['stock'] = (int)$row['stock'];
            $row['price'] = (float)$row['price'];

            $cartItems[] = $row;
        }

        sqlsrv_free_stmt($stmt);
    }

    sqlsrv_close($conn);
}

$total = 0;

foreach ($cartItems as $item) {
    $total += $item['price'] * $item['quantity'];
}

page_start('Your Shopping Cart');
?>

<h1>Your shopping cart</h1>

<?php if ($error = take_error()): ?>
    <p class="message">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<?php if (empty($cartItems)): ?>

    <p>Your shopping cart is currently empty.</p>
    <a href="shop.php">Continue shopping</a>

<?php else: ?>

    <div class="cart-items">

        <?php foreach ($cartItems as $item): ?>

            <article class="card">

                <div
                    class="swatch"
                    style="--c: <?= htmlspecialchars($item['colour']) ?>">
                </div>

                <h3>
                    <?= htmlspecialchars($item['name']) ?>
                </h3>

                <p>
                    <?= htmlspecialchars($item['category']) ?>
                </p>

                <p>
                    Price: &pound;<?= number_format($item['price'], 2) ?>
                </p>

                <p>
                    Quantity: <?= $item['quantity'] ?>
                </p>

                <p>
                    Subtotal:
                    &pound;<?= number_format(
                        $item['price'] * $item['quantity'],
                        2
                    ) ?>
                </p>

            </article>

        <?php endforeach; ?>

    </div>

    <h2>
        Total: &pound;<?= number_format($total, 2) ?>
    </h2>
    <a href="checkout.php" class="button">
    Proceed to checkout
</a>

    <a href="shop.php">Continue shopping</a>

<?php endif; ?>

<?php page_end(); ?>
