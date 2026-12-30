<?php
require_once 'auth.php';

// Change the shop name here
const SHOP_NAME = 'Zainab the label';

function page_start(string $title): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - <?= SHOP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="index.php"><?= SHOP_NAME ?></a>
    <nav>
        <a href="index.php">Home</a>
        <a href="shop.php">Shop</a>
        <?php if (isset($_SESSION['user']['id'])): ?>
    <a href="cart.php">Cart</a>
        <?php endif; ?>
        <?php if (isset($_SESSION['user'])): ?>
            <a href="account.php">My account</a>
            <a href="orders.php">My Orders</a>
        <?php else: ?>
            <a href="login.php">Log in</a>
            <a href="register.php">Register</a>
            <a href="wishlist.php">My Wishlist</a>
        <?php endif; ?>
    </nav>
</header>
<main>
<?php }

function page_end(): void { ?>
</main>
<footer>&copy; <?= date('Y') ?> <?= SHOP_NAME ?> &middot; Student project: no real orders or payments</footer>
</body>
</html>
<?php }
