
<?php
require_once 'partials.php';
require_once 'db.php';

// Customers must be logged in.
if (!isset($_SESSION['user']['id'])) {
    redirect('login.php', 'Please log in to view your wishlist.');
}

$userId = (int)$_SESSION['user']['id'];

$conn = db_connect();

if (!$conn) {
    redirect('shop.php', 'Unable to load your wishlist.');
}

// Retrieve the customer's saved products.
$sql = "
    SELECT
        w.id AS wishlist_id,
        p.id AS product_id,
        p.name,
        p.category,
        p.price,
        p.colour,
        p.stock
    FROM wishlist w
    INNER JOIN products p ON w.product_id = p.id
    WHERE w.user_id = ?
      AND p.is_active = 1
    ORDER BY w.created_at DESC
";

$stmt = db_query($conn, $sql, [$userId]);

if ($stmt === false) {
    sqlsrv_close($conn);
    redirect('shop.php', 'Unable to retrieve your wishlist.');
}

$products = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $row['wishlist_id'] = (int)$row['wishlist_id'];
    $row['product_id'] = (int)$row['product_id'];
    $row['price'] = (float)$row['price'];
    $row['stock'] = (int)$row['stock'];

    $products[] = $row;
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);

page_start('My Wishlist');
?>

<h1>My Wishlist</h1>

<p>Your saved products, ready for later.</p>

<?php if (empty($products)): ?>

    <section class="card">
        <h2>Your wishlist is empty</h2>
        <p>You haven't saved any products yet.</p>
        <a href="shop.php">Explore the collection</a>
    </section>

<?php else: ?>

    <div class="grid">

        <?php foreach ($products as $p): ?>

            <?php
            $colour = preg_match('/^#[0-9a-fA-F]{6}$/', $p['colour'])
                ? $p['colour'] : '#cccccc';
            ?>

            <article class="card">

                <div
                    class="swatch"
                    style="--c: <?= htmlspecialchars($colour) ?>"
                    role="img"
                    aria-label="Fabric colour sample">
                </div>

                <h3><?= htmlspecialchars($p['name']) ?></h3>

                <p><?= htmlspecialchars($p['category']) ?></p>

                <p>
                    &pound;<?= number_format($p['price'], 2) ?>
                </p>

                <p>
                    <?= $p['stock'] > 0
                        ? 'In stock'
                        : 'Sold out' ?>
                </p>

                <?php if ($p['stock'] > 0): ?>

                    <form action="/add_to_cart.php" method="POST">
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= $p['product_id'] ?>">

                        <button type="submit">
                            Add to Cart
                        </button>
                    </form>

                <?php endif; ?>

                <form action="/remove_from_wishlist.php" method="POST">
                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="wishlist_id"
                        value="<?= $p['wishlist_id'] ?>">

                    <button type="submit">
                        Remove from Wishlist
                    </button>
                </form>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<p><a href="shop.php">Continue shopping</a></p>

<?php page_end(); ?>
