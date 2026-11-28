<?php
// Sample data for the design. Later this should come from a database table.
$products = [
    ['name' => 'Everyday Jersey',  'type' => 'Jersey',  'price' => 8.99,  'colour' => '#b9867f', 'stock' => 14],
    ['name' => 'Ribbed Jersey',    'type' => 'Jersey',  'price' => 9.99,  'colour' => '#6f5a4d', 'stock' => 3],
    ['name' => 'Classic Chiffon',  'type' => 'Chiffon', 'price' => 7.99,  'colour' => '#d9b8ae', 'stock' => 20],
    ['name' => 'Evening Chiffon',  'type' => 'Chiffon', 'price' => 10.99, 'colour' => '#3f3a45', 'stock' => 0],
    ['name' => 'Soft Modal',       'type' => 'Modal',   'price' => 11.99, 'colour' => '#a8a28f', 'stock' => 9],
    ['name' => 'Textured Modal',   'type' => 'Modal',   'price' => 12.99, 'colour' => '#c5a98b', 'stock' => 6],
    ['name' => 'Satin Silk Blend', 'type' => 'Silk',    'price' => 14.99, 'colour' => '#7d4f57', 'stock' => 5],
    ['name' => 'Pearl Silk Blend', 'type' => 'Silk',    'price' => 15.99, 'colour' => '#ddd0c0', 'stock' => 11],
];
$categories = ['Jersey', 'Chiffon', 'Modal', 'Silk'];

function product_card(array $p): void { ?>
    <article class="card">
        <div class="swatch" style="--c: <?= $p['colour'] ?>" role="img" aria-label="Fabric colour sample"></div>
        <h3><?= htmlspecialchars($p['name']) ?></h3>
        <p><?= $p['type'] ?> &middot; &pound;<?= number_format($p['price'], 2) ?></p>
        <p class="stock<?= $p['stock'] <= 3 ? ' low' : '' ?>">
            <?= $p['stock'] === 0 ? 'Sold out' : ($p['stock'] <= 3 ? "Only {$p['stock']} left" : 'In stock') ?>
        </p>
    </article>
<?php }
