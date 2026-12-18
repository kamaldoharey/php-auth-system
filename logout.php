<?php

/**
 * Logs the user out: clears the session data, deletes the session cookie,
 * and destroys the session on the server.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Only accept a POST carrying a valid CSRF token, so another site can't log
// users out just by embedding a link or image pointing here.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect(is_logged_in() ? 'login.php' : 'index.php');
}

// 1. Empty the session data.
$_SESSION = [];

// 2. Expire the session cookie in the browser.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
    ]);
}

// 3. Remove the session from the server.
session_destroy();

// Relative path instead of the hard-coded "/clg/q4", so the app works
// wherever it is deployed.
redirect('index.php');
