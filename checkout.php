
<?php
require_once 'partials.php';
require_once 'db.php';

if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to continue.');
}

$userId = (int)$_SESSION['user']['id'];
$conn = db_connect();

if (!$conn) {
    redirect('cart.php', 'Unable to load checkout.');
}

$sql = "
    SELECT
        c.product_id,
        c.quantity,
        p.name,
        p.category,
        p.price,
        p.stock
    FROM cart_items c
    INNER JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
      AND p.is_active = 1
    ORDER BY p.name
";

$stmt = db_query($conn, $sql, [$userId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('cart.php', 'Unable to load your checkout.');
}

$items = [];
$total = 0;

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $row['quantity'] = (int)$row['quantity'];
    $row['price'] = (float)$row['price'];
    $row['stock'] = (int)$row['stock'];

    $row['subtotal'] = $row['quantity'] * $row['price'];
    $total += $row['subtotal'];

    $items[] = $row;
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);

if (empty($items)) {
    redirect('cart.php', 'Your cart is empty.');
}

page_start('Checkout');
?>

<h1>Checkout</h1>

<p>Review your order before confirming.</p>

<div class="grid">
    <?php foreach ($items as $item): ?>
        <article class="card">
            <h3><?= htmlspecialchars($item['name']) ?></h3>

            <p>
                <?= htmlspecialchars($item['category']) ?>
            </p>

            <p>
                Quantity: <?= $item['quantity'] ?>
            </p>

            <p>
                Unit price:
                &pound;<?= number_format($item['price'], 2) ?>
            </p>

            <p>
                Subtotal:
                &pound;<?= number_format($item['subtotal'], 2) ?>
            </p>
        </article>
    <?php endforeach; ?>
</div>

<section class="card">
    <h2>Order total</h2>

    <p>
        <strong>
            &pound;<?= number_format($total, 2) ?>
        </strong>
    </p>

    <p>
        This is a student demonstration.
        Payment is simulated and no real payment will be taken.
    </p>

    <form action="process_checkout.php" method="POST">
        <?= csrf_field() ?>

        <button type="submit">
            Confirm order and simulate payment
        </button>
    </form>

    <p>
        <a href="cart.php">Return to cart</a>
    </p>
</section>

<?php page_end(); ?>
