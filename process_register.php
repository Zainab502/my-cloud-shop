<?php
<?php
require 'auth.php';
require 'db.php';
require_valid_post('register.php');

$name     = trim(post_value('name'));
$email    = strtolower(trim(post_value('email')));
$password = post_value('password');

if ($name === '' || strlen($name) > 100) redirect('register.php', 'Please enter your name (up to 100 characters).');
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) redirect('register.php', 'Please enter a valid email address.');
// 72 is the most that the bcrypt hashing method reads
if (strlen($password) < 8 || strlen($password) > 72) redirect('register.php', 'Your password must be 8 to 72 characters.');

$problem = 'Sorry, we could not create your account. Please try again later.';
$conn = db_connect();
if (!$conn) redirect('register.php', $problem);

$check = db_query($conn, 'SELECT 1 FROM shopusers WHERE email = ?', [$email]);
if ($check === false) redirect('register.php', $problem);
if (sqlsrv_fetch_array($check)) redirect('register.php', 'That email is already registered. Try logging in.');

$stmt = db_query($conn, 'INSERT INTO shopusers (name, email, password) VALUES (?, ?, ?)',
    [$name, $email, password_hash($password, PASSWORD_BCRYPT)]);
if ($stmt === false) redirect('register.php', $problem);

redirect('success.php');

