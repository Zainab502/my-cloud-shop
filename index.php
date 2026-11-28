<?php
require 'partials.php';
require 'products.php';
page_start('Welcome');
?>
<section class="hero">
    <h1>Hijabs for every day and every occasion</h1>
    <p>Soft fabrics and easy-to-wear colours.</p>
    <a class="btn" href="shop.php">Shop the collection</a>
    <a class="btn outline" href="register.php">Create an account</a>
</section>

<h2>Shop by fabric</h2>
<div class="chips">
    <?php foreach ($categories as $c): ?>
        <a href="shop.php?type=<?= $c ?>"><?= $c ?></a>
    <?php endforeach; ?>
</div>

<h2>Featured</h2>
<div class="grid">
    <?php foreach ([0, 2, 4, 6] as $i) product_card($products[$i]); ?>
</div>
<?php page_end(); ?>


</body>
</html>
