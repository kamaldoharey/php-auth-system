<?php

/**
 * Registration page.
 *
 * Validates the submitted details, hashes the password, and inserts a new
 * row into `q4t`. On success it redirects to the login page with a message
 * (Post/Redirect/Get, so refreshing the page can't submit the form twice).
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Logged-in users have no reason to register again.
if (is_logged_in()) {
    redirect('login.php');
}

$errors = [];

// Submitted values (minus passwords) are kept to refill the form on error.
$old = ['username' => '', 'fullname' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $_) {
        $old[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    // ---- Server-side validation (never rely on browser checks alone) ----
    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $old['username'])) {
        $errors[] = 'Username must be 3–30 characters: letters, numbers or underscores.';
    }
    if ($old['fullname'] === '' || mb_strlen($old['fullname']) > 100) {
        $errors[] = 'Please enter your full name (up to 100 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid e-mail address.';
    }
    if (!preg_match('/^\+?[0-9 \-]{7,20}$/', $old['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if (!hash_equals($password, $passwordConfirm)) {
        $errors[] = 'Passwords do not match.';
    }

    // ---- Make sure the username and e-mail aren't taken ----
    if (!$errors) {
        $stmt = $conn->prepare('SELECT 1 FROM q4t WHERE username = ? OR email = ? LIMIT 1');
        $stmt->bind_param('ss', $old['username'], $old['email']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'That username or e-mail is already registered.';
        }
        $stmt->close();
    }

    // ---- Create the account ----
    if (!$errors) {
        // Never store plain-text passwords. password_hash() salts automatically and
        // PASSWORD_DEFAULT tracks PHP's current recommended algorithm (bcrypt today).
        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            // Prepared statement: input is bound as data, never pasted into SQL.
            $stmt = $conn->prepare(
                'INSERT INTO q4t (username, fullname, email, phone, passwo) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sssss', $old['username'], $old['fullname'], $old['email'], $old['phone'], $hash);
            $stmt->execute();
            $stmt->close();

            flash('Registration successful. You can now log in.');
            redirect('index.php');
        } catch (mysqli_sql_exception $ex) {
            // 1062 = duplicate key: someone else registered the same name/e-mail
            // between our check and the insert (needs the UNIQUE keys in schema.sql).
            if ($ex->getCode() === 1062) {
                $errors[] = 'That username or e-mail is already registered.';
            } else {
                error_log('Registration failed: ' . $ex->getMessage());
                $errors[] = 'Something went wrong. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="style.css">
    <!-- defer: run after the HTML is parsed, without blocking rendering -->
    <script src="script.js" defer></script>
</head>

<body>
    <main class="card">
        <h1>Register</h1>

        <?php if ($errors): ?>
            <ul class="alert alert-error" role="alert">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" class="form" id="register-form">
            <?= csrf_field() ?>

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($old['username']) ?>"
                autocomplete="username" pattern="[A-Za-z0-9_]{3,30}" required>

            <label for="fullname">Full name</label>
            <input type="text" id="fullname" name="fullname" value="<?= e($old['fullname']) ?>"
                autocomplete="name" maxlength="100" required>

            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>"
                autocomplete="email" required>

            <label for="phone">Phone no.</label>
            <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>"
                autocomplete="tel" required>

            <!-- type="password" hides what is typed (was type="text" before) -->
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                autocomplete="new-password" minlength="8" required>

            <label for="password_confirm">Confirm password</label>
            <input type="password" id="password_confirm" name="password_confirm"
                autocomplete="new-password" minlength="8" required>

            <button type="submit">Create account</button>
        </form>

        <p class="switch">Already registered? <a href="index.php">Log in</a></p>
    </main>
</body>

</html>
