<?php
require 'partials.php';
page_start('Registration successful');
?>
<div class="panel">
    <div class="tick" aria-hidden="true">&#10003;</div>
    <h1>Registration successful</h1>
    <p>Your account has been created. Welcome to <?= SHOP_NAME ?>.</p>
    <a class="btn" href="shop.php">Start browsing</a>
    <p><a href="index.php">Back to home</a></p>
</div>
<?php page_end(); ?>
