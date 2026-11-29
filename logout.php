<?php
require 'auth.php';
require_valid_post('account.php');
$_SESSION = [];
$c = session_get_cookie_params();
setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $c['path'], 'secure' => $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
session_destroy();
header('Location: index.php');
exit();
