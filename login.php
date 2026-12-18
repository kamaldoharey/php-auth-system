<?php

/**
 * Members-only page shown after a successful login.
 * (The name is kept from the original project; "dashboard" is what it does.)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Send anyone who isn't logged in back to the login form.
require_login();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <main class="card">
        <!-- e() escapes the username so it can't inject HTML or scripts -->
        <h1>Welcome, <?= e($_SESSION['username']) ?></h1>
        <p>You are logged in.</p>

        <!-- Logging out changes state, so it is a POST with a CSRF token rather
             than a plain link another site could trigger. -->
        <form method="post" action="logout.php" class="form">
            <?= csrf_field() ?>
            <button type="submit">Log out</button>
        </form>
    </main>
</body>

</html>
