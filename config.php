<?php

/**
 * Shared bootstrap, included at the top of every page.
 *
 * Sets up:
 *   - the MySQL connection ($conn)
 *   - a hardened PHP session
 *   - small helpers for escaping output, CSRF protection, redirects,
 *     login checks and one-time "flash" messages
 *
 * Requires PHP 8.1+ (for the `never` return type) and the mysqlnd driver
 * (standard in XAMPP/WAMP) for mysqli_stmt::get_result().
 */

declare(strict_types=1);

/* -------------------------------------------------------------------------
 * Database
 * ---------------------------------------------------------------------- */

// Make mysqli throw exceptions on errors instead of quietly returning false,
// so a failed query can never go unnoticed.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Read credentials from environment variables so real passwords never have to
// be committed. The fallbacks match a default local XAMPP/WAMP install.
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'q4';

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    // utf8mb4 is MySQL's full Unicode charset (plain "utf8" cannot store emoji etc.).
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    // Log the real reason for the developer, but never show it to visitors:
    // it can leak host names, user names or schema details.
    error_log('Database connection failed: ' . $ex->getMessage());
    http_response_code(500);
    exit('Service temporarily unavailable. Please try again later.');
}

/* -------------------------------------------------------------------------
 * Session
 * ---------------------------------------------------------------------- */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,   // JavaScript cannot read the session cookie
        'cookie_samesite' => 'Lax',  // cookie not sent on cross-site POSTs
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', // HTTPS-only when served over HTTPS
        'use_strict_mode' => true,   // reject session IDs the server did not create
    ]);
}

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */

/**
 * Escape a value for safe output inside HTML (prevents XSS).
 * Use it on every piece of user-supplied data you echo.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Return this session's CSRF token, creating it on first use.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Hidden <input> carrying the CSRF token. Put it inside every POST form.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Check that the submitted CSRF token matches the session's token.
 * hash_equals() compares in constant time so the token can't be guessed
 * by measuring response times.
 */
function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    return is_string($submitted) && hash_equals(csrf_token(), $submitted);
}

/**
 * Send a redirect and stop the script. Always exit after a Location header,
 * otherwise the rest of the page still runs.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Is a user logged in for this session?
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Guard for pages that only logged-in users may see.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect('index.php');
    }
}

/**
 * Store a one-time message to show on the next page (e.g. after a redirect).
 *
 * @param string $type "success" or "error"; used as a CSS class.
 */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/**
 * Return the pending flash message, if any, and clear it.
 *
 * @return array{message: string, type: string}|null
 */
function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
