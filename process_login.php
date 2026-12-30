<?php
require 'auth.php';
require 'db.php';
require_valid_post('login.php');

$email    = strtolower(trim(post_value('email')));
$password = post_value('password');
$invalid  = 'Incorrect email or password.';
$problem  = 'Sorry, login is unavailable. Please try again later.';

if ($email === '' || strlen($email) > 254 || $password === '' || strlen($password) > 72) redirect('login.php', $invalid);

$conn = db_connect();
if (!$conn) redirect('login.php', $problem);

// Limit: 5 failed attempts per email in 15 minutes. Stored in the database
// so that the limit is shared if the app runs on several instances.
$stmt = db_query($conn, 'SELECT COUNT(*) AS n FROM login_attempts WHERE email = ? AND attempted_at > DATEADD(minute, -15, SYSUTCDATETIME())', [$email]);
if ($stmt === false) redirect('login.php', $problem);
if (sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)['n'] >= 5) redirect('login.php', 'Too many attempts. Please wait 15 minutes.');

$stmt = db_query($conn, 'SELECT id, name, email, password FROM shopusers WHERE email = ?', [$email]);
if ($stmt === false) redirect('login.php', $problem);

$user = null;
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    if (password_verify($password, $row['password'])) { $user = $row; break; }
}

if (!$user) {
    db_query($conn, 'INSERT INTO login_attempts (email) VALUES (?)', [$email]);
    redirect('login.php', $invalid);
}

db_query($conn, 'DELETE FROM login_attempts WHERE email = ?', [$email]);
session_regenerate_id(true);               // stops session fixation
unset($_SESSION['csrf']);
$_SESSION['user'] = [
    'id' => (int)$user['id'],
    'name' => $user['name'],
    'email' => $user['email']
];
redirect('account.php');
