<?php
require 'partials.php';
if (isset($_SESSION['user'])) redirect('account.php');
$error = take_error();
page_start('Log in');
?>
<div class="panel">
    <h1>Log in</h1>
    <?php if ($error): ?><div class="error" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" action="process_login.php">
        <?= csrf_field() ?>
        <label for="email">Email</label>
        <input id="email" type="email" name="email" autocomplete="email" required>
        <label for="password">Password</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>
        <button type="submit" class="btn">Log in</button>
    </form>
    <p>New here? <a href="register.php">Create an account</a></p>
</div>
<?php page_end(); ?>
