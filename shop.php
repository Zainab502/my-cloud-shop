<?php
require 'partials.php';
require 'products.php';
$type = $_GET['type'] ?? '';
if (!in_array($type, $categories, true)) $type = '';
$shown = $type ? array_filter($products, fn($p) => $p['type'] === $type) : $products;
page_start('Shop');
?>
<h1>The collection</h1>
<div class="chips">
    <a href="shop.php" class="<?= $type === '' ? 'active' : '' ?>">All</a>
    <?php foreach ($categories as $c): ?>
        <a href="shop.php?type=<?= $c ?>" class="<?= $type === $c ? 'active' : '' ?>"><?= $c ?></a>
    <?php endforeach; ?>
</div>
<div class="grid">
    <?php foreach ($shown as $p) product_card($p); ?>
</div>
<?php page_end(); ?>
