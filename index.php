<?php
require 'partials.php';
if (!isset($_SESSION['user'])) redirect('login.php', 'Please log in to see your account.');
page_start('My account');
?>
<div class="panel">
    <h1>Hello, <?= htmlspecialchars($_SESSION['user']['name']) ?></h1>
    <p>You are logged in as <?= htmlspecialchars($_SESSION['user']['email']) ?>.</p>
    <a class="btn" href="shop.php">Browse the shop</a>
    <form method="post" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit" class="btn">Log out</button>
    </form>
</div>
<?php page_end(); ?>
