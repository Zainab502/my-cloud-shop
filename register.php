<?php
require 'partials.php';
page_start('Register');
?>
<div class="panel">
    <h1>Create your account</h1>

    <?php if (isset($_GET['error']) && is_string($_GET['error'])): ?>
        <div class="error" role="alert"><?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>

    <form method="post" action="process_register.php">
        <label for="name">Full name</label>
        <input id="name" type="text" name="name" autocomplete="name" required>

        <label for="email">Email</label>
        <input id="email" type="email" name="email" autocomplete="email" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" autocomplete="new-password" required>

        <button type="submit" class="btn">Register</button>
    </form>
    <p><a href="index.php">Back to home</a></p>
</div>
<?php page_end(); ?>
