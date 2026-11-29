<?php
require 'partials.php';
$error = take_error();
page_start('Register');
?>
<div class="panel">
    <h1>Create your account</h1>

    <?php if ($error): ?><div class="error" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post" action="process_register.php">
        <?= csrf_field() ?>
        <label for="name">Full name</label>
        <input id="name" type="text" name="name" autocomplete="name" required>

        <label for="email">Email</label>
        <input id="email" type="email" name="email" autocomplete="email" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>

        <button type="submit" class="btn">Register</button>
    </form>
    <p>Already registered? <a href="login.php">Log in</a></p>
    <p><a href="index.php">Back to home</a></p>
</div>
<?php page_end(); ?>
