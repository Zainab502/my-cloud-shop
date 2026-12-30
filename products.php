<?php
// Retrieve products from the Azure SQL database.
require_once 'db.php';
require_once 'auth.php';

$products = [];
$categories = [];

$conn = db_connect();

if ($conn) {
    $sql = "SELECT
                id,
                name,
                category,
                price,
                colour,
                stock
            FROM products
            WHERE is_active = 1
            ORDER BY id";

    $stmt = db_query($conn, $sql, []);

    if ($stmt !== false) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Convert database values into consistent PHP types.
            $row['id'] = (int)$row['id'];
            $row['price'] = (float)$row['price'];
            $row['stock'] = (int)$row['stock'];

            $row['type'] = $row['category'];

            $products[] = $row;

            if (!in_array($row['category'], $categories, true)) {
                $categories[] = $row['category'];
            }
        }

        sqlsrv_free_stmt($stmt);
    }

    sqlsrv_close($conn);
}

// Display an individual product.
function product_card(array $p): void {
    // Validate colour before using it in inline CSS.
    $colour = preg_match('/^#[0-9a-fA-F]{6}$/', $p['colour'])
        ? $p['colour']
        : '#cccccc';
    ?>

    <article class="card">

        <div
            class="swatch"
            style="--c: <?= htmlspecialchars($colour) ?>"
            role="img"
            aria-label="Fabric colour sample">
        </div>

        <h3><?= htmlspecialchars($p['name']) ?></h3>

        <p>
            <?= htmlspecialchars($p['category']) ?>
            &middot;
            &pound;<?= number_format($p['price'], 2) ?>
        </p>

        <p class="stock<?= $p['stock'] <= 3 ? ' low' : '' ?>">
            <?= $p['stock'] === 0
                ? 'Sold out'
                : ($p['stock'] <= 3
                    ? "Only {$p['stock']} left"
                    : 'In stock') ?>
        </p>

        <form action="/add_to_cart.php" method="POST">
            <?= csrf_field() ?>

            <input
                type="hidden"
                name="product_id"
                value="<?= (int)$p['id'] ?>">

            <button
                type="submit"
                <?= $p['stock'] === 0 ? 'disabled' : '' ?>>
                Add to Cart
            </button>
       <form action="/add_to_wishlist.php" method="POST">
          <?= csrf_field() ?>
           <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <button type="submit">♡ Add to Wishlist</button>
        </form>

    </article>

    <?php
}
