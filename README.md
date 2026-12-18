# PHP Auth System

A small login and registration system in plain PHP and MySQL, with no framework. It uses prepared statements, hashed passwords, CSRF tokens and hardened sessions.

## Features

- **Registration** ([reg.php](reg.php)): username, full name, e-mail, phone and password, all checked on the server. Usernames and e-mails must be unique.
- **Login** ([index.php](index.php)): sign in with a username or an e-mail address.
- **Members-only page** ([login.php](login.php)): shown after login. Visitors who are not logged in are sent back to the login form.
- **Logout** ([logout.php](logout.php)): clears the session data, deletes the session cookie and destroys the session.

### Security

- Passwords are stored with `password_hash()` (bcrypt by default). Old hashes are upgraded when the user next logs in.
- Every query is a prepared statement, which blocks SQL injection.
- All user data is escaped with `e()` when it is printed, which blocks XSS.
- Every form that changes something, logout included, carries a CSRF token that is checked with `hash_equals()`.
- The session ID changes on login, and the session cookie is `HttpOnly` and `SameSite=Lax` (and `Secure` over HTTPS), with strict mode on.
- A failed login shows the same message whether the account exists or not, and takes about the same time either way, so the form can't be used to find out which accounts exist.
- `UNIQUE` keys in the database stop duplicate accounts, even when two sign-ups happen at the same moment.
- Database errors are written to the log. Visitors only see a generic message.

## Requirements

- PHP 8.1 or newer, with `mysqli` and the `mysqlnd` driver (XAMPP and WAMP include both)
- MySQL 5.7+ or MariaDB 10.3+

## Setup

1. Copy the project into your web root (for example `htdocs/php-auth-system` in XAMPP).
2. Create the database and table:

   ```bash
   mysql -u root -p < schema.sql
   ```

   Or open phpMyAdmin and run the contents of [schema.sql](schema.sql).
3. Set the database credentials (optional). [config.php](config.php) reads them from environment variables. If a variable is not set, it uses the default for a local XAMPP or WAMP install:

   | Variable  | Default     |
   |-----------|-------------|
   | `DB_HOST` | `localhost` |
   | `DB_USER` | `root`      |
   | `DB_PASS` | *(empty)*   |
   | `DB_NAME` | `q4`        |

4. Open `http://localhost/php-auth-system/` in your browser and register an account.

### Upgrading an existing `q4t` table

If you already had the table from an earlier version, run the `ALTER TABLE` statements at the bottom of [schema.sql](schema.sql) instead of the whole file. Earlier versions stored passwords as plain text, and those accounts can no longer log in. Delete them, using the query in that file, and register again.

## Project structure

| File | Purpose |
|------|---------|
| [config.php](config.php) | Database connection, session setup and helpers (`e()`, `csrf_field()`, `verify_csrf()`, `redirect()`, `require_login()`, `flash()`) |
| [index.php](index.php) | Login form |
| [reg.php](reg.php) | Registration form |
| [login.php](login.php) | Members-only page shown after login |
| [logout.php](logout.php) | Ends the session (POST only) |
| [schema.sql](schema.sql) | Database and table definition |
| [script.js](script.js) | Checks in the browser that the two passwords match |
| [style.scss](style.scss) / [style.css](style.css) | Styles. Edit the SCSS file, then compile it to CSS. |

To rebuild the stylesheet after you edit the SCSS:

```bash
sass style.scss style.css
```

## License

Licensed under the GNU General Public License v3.0. See [LICENSE](LICENSE).
