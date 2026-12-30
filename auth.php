<?php
// Sessions and CSRF protection, shared by every page.
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !$isLocal,      // cookie is only sent over HTTPS
    'httponly' => true,         // JavaScript cannot read it
    'samesite' => 'Lax',
]);
session_start();

// Sign out after 30 minutes of inactivity
if (isset($_SESSION['user'], $_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_seen'] = time();

function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function redirect(string $page, ?string $error = null): never {
    if ($error !== null) {
        $_SESSION['error'] = $error;
    }

    header('Location: /' . ltrim($page, '/'), true, 303);
    exit();
}

// Call at the top of every script that handles a form
function require_valid_post(string $formPage): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect($formPage);
    $sent = post_value('csrf');
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        redirect($formPage, 'Your form expired. Please try again.');
    }
}

function post_value(string $key): string {
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function take_error(): ?string {
    $error = $_SESSION['error'] ?? null;
    unset($_SESSION['error']);
    return $error;
}
