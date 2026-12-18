<?php

/**
 * Login page.
 *
 * Accepts a username or e-mail plus a password, checks it against the
 * hashed password stored in `q4t`, and on success starts an authenticated
 * session and sends the user to login.php (the members-only page).
 */

declare(strict_types=1);

// All PHP logic runs before any HTML is sent, so header() redirects work.
require_once __DIR__ . '/config.php';

// Already logged in? Skip the form.
if (is_logged_in()) {
    redirect('login.php');
}

$error = null;
$identifier = ''; // kept so the field can be refilled after a failed attempt

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if (!verify_csrf()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please enter your username or e-mail and your password.';
    } else {
        // Prepared statement: the user's input is sent separately from the SQL,
        // so it can never change the query (prevents SQL injection).
        $stmt = $conn->prepare(
            'SELECT sno, username, passwo FROM q4t WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->bind_param('ss', $identifier, $identifier);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // When no user matches, still verify against a dummy hash so the response
        // takes the same time either way; otherwise timing would reveal which
        // usernames exist.
        $hash = $user['passwo'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $passwordOk = password_verify($password, $hash);

        if ($user !== null && $passwordOk) {
            // Upgrade the stored hash if PHP's default algorithm or cost has changed.
            if (password_needs_rehash($user['passwo'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $conn->prepare('UPDATE q4t SET passwo = ? WHERE sno = ?');
                $upd->bind_param('si', $newHash, $user['sno']);
                $upd->execute();
                $upd->close();
            }

            // New session ID on login prevents session-fixation attacks.
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int) $user['sno'];
            $_SESSION['username'] = $user['username'];

            redirect('login.php');
        }

        // Same message for "no such user" and "wrong password", so attackers
        // can't use the form to find out which accounts exist.
        $error = 'Invalid username/e-mail or password.';
    }
}

$flash = take_flash(); // e.g. "Registration successful" from reg.php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <main class="card">
        <h1>Login</h1>

        <?php if ($flash): ?>
            <p class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="alert alert-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <!-- The <form> wraps the fields directly; a <form> inside a <table>
             (as before) is invalid HTML. -->
        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>

            <label for="identifier">Username or e-mail</label>
            <input type="text" id="identifier" name="identifier"
                value="<?= e($identifier) ?>" autocomplete="username" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                autocomplete="current-password" required>

            <button type="submit">Log in</button>
        </form>

        <p class="switch">No account? <a href="reg.php">Register</a></p>
    </main>
</body>

</html>
