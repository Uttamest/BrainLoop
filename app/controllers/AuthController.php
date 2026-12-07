<?php
declare(strict_types=1);
namespace App\Controllers;

use PDOException;

/** Registration, login, logout and the account settings page. */
final class AuthController
{
    public static function register(): void
    {
        // Someone who is already signed in does not need to register again.
        if (current_user()) { redirect('/dashboard'); }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Keep what the user typed so the form can be filled in again if there are errors.
            // Emails are compared and saved in lower case.
            $old = [
                'full_name' => input_text('full_name'),
                'email' => strtolower(input_text('email'))
            ];
            // Passwords are read without trimming, so spaces count as part of the password.
            $password = input_password('password');
            if (!valid_text($old['full_name'], 1, 80)) {
                $errors['full_name'] = 'Enter your name using 1–80 characters.';
            }
            // 254 is the maximum email length and matches the size of the database column.
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 254) {
                $errors['email'] = 'Enter a valid email address.';
            } elseif (store()->userByEmail($old['email'])) {
                $errors['email'] = 'An account already uses this email. Please log in.';
            }
            $errors += self::passwordErrors($password, input_password('password_confirmation'));
            if (!$errors) {
                // createUser() saves only a password hash, never the plain password.
                try {
                    $id = store()->createUser($old['full_name'], $old['email'], $password);
                } catch (PDOException $e) {
                    // SQLSTATE 23000 means the unique email rule failed,
                    // for example when two people register the same email at the same moment.
                    if ((string) $e->getCode() !== '23000') { throw $e; }
                    $errors['email'] = 'An account already uses this email.';
                }
                // $id is only set when the new account was saved.
                if (isset($id)) {
                    self::signIn($id);
                    flash('Your next chapter starts here. Create your first deck!');
                    redirect('/dashboard');
                }
            }
        }
        render('register', compact('errors', 'old') + ['title' => 'Create your account']);
    }

    public static function login(): void
    {
        if (current_user()) { redirect('/dashboard'); }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = ['email' => strtolower(input_text('email'))];
            $password = input_password('password');
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            // Login throttling: stop here if this email or this IP address
            // has 10 or more failed attempts in the last 15 minutes.
            if (store()->throttled($old['email'], $ip)) {
                $errors['email'] = 'Too many login attempts. Try again in 15 minutes.';
                http_response_code(429);
            } else {
                // Only look up emails that could be valid (254 characters at most).
                $user = strlen($old['email']) <= 254 ? store()->userByEmail($old['email']) : null;
                // password_verify() always runs. When the email is unknown it checks against a dummy hash,
                // so the response takes about the same time and does not reveal which emails exist.
                $valid = password_verify(
                    $password,
                    $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.'
                );
                // bcrypt only reads the first 72 bytes, so longer passwords are rejected.
                // The same message is shown for a wrong email or a wrong password.
                if (!$user || !$valid || strlen($password) > 72) {
                    store()->loginFailure($old['email'], $ip);
                    $errors['email'] = 'Email or password is incorrect.';
                } else {
                    // A successful login resets the failed attempts for this email.
                    store()->clearLoginFailures($old['email']);
                    self::signIn((int) $user['id']);
                    flash('Welcome back. Let’s make a little progress.');
                    redirect('/dashboard');
                }
            }
        }
        // Send status 429 (Too Many Requests) when the attempt was blocked by throttling.
        render(
            'login',
            compact('errors', 'old') + ['title' => 'Welcome back'],
            isset($ip) && str_contains($errors['email'] ?? '', 'Too many') ? 429 : 200
        );
    }

    /** Start a fresh session for the user who just registered or logged in. */
    private static function signIn(int $id): void
    {
        // A new session ID stops session fixation. The old session data is replaced
        // with only the user ID and a new CSRF token.
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $id, 'csrf_token' => bin2hex(random_bytes(32))];
    }

    // Called only for a POST to /logout, after the router has checked the CSRF token.
    public static function logout(): never
    {
        // Empty the session, expire the session cookie in the browser, then destroy the session on the server.
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );
        session_destroy();
        redirect('/login');
    }

    /** Shared password rules for registration and password change. */
    private static function passwordErrors(string $password, string $confirm): array
    {
        $errors = [];
        // At least 10 characters, and at most 72 bytes because bcrypt ignores anything longer.
        if (!valid_text($password, 10, 72) || strlen($password) > 72) {
            $errors['password'] = 'Use at least 10 characters and at most 72 bytes.';
        }
        if ($password !== $confirm) {
            $errors['password_confirmation'] = 'Passwords must match.';
        }
        return $errors;
    }

    public static function settings(): void
    {
        // Only a signed-in user can open settings.
        $user = require_user();
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // The settings page has two forms; the hidden "action" field says which one was sent.
            $action = input_text('action');
            if ($action === 'profile') {
                $old = [
                    'full_name' => input_text('full_name'),
                    'email' => strtolower(input_text('email'))
                ];
                if (!valid_text($old['full_name'], 1, 80)) {
                    $errors['full_name'] = 'Use 1–80 characters for your name.';
                }
                if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 254) {
                    $errors['email'] = 'Enter a valid email address.';
                }
                // The new email must not belong to a different account.
                $other = store()->userByEmail($old['email']);
                if ($other && (int) $other['id'] !== (int) $user['id']) {
                    $errors['email'] = 'This email is already registered.';
                }
                // Changing the email address needs the current password as an extra check.
                if (
                    strcasecmp($old['email'], $user['email']) !== 0
                    && !password_verify(input_password('current_password'), $user['password_hash'])
                ) {
                    $errors['current_password'] = 'Enter your current password to change your email.';
                }
                if (!$errors) {
                    try {
                        store()->updateProfile((int) $user['id'], $old['full_name'], $old['email']);
                        flash('Your profile is up to date.');
                        redirect('/settings');
                    } catch (PDOException $e) {
                        // 23000: another account saved this email first (unique email rule).
                        if ((string) $e->getCode() !== '23000') { throw $e; }
                        $errors['email'] = 'This email is already registered.';
                    }
                }
            } elseif ($action === 'password') {
                // The current password must be correct before a new one is accepted.
                if (!password_verify(input_password('current_password'), $user['password_hash'])) {
                    $errors['current_password'] = 'Your current password is incorrect.';
                }
                $errors += self::passwordErrors(input_password('password'), input_password('password_confirmation'));
                if (!$errors) {
                    store()->updatePassword((int) $user['id'], input_password('password'));
                    // After a password change: new session ID, drop any study session
                    // in progress and create a new CSRF token.
                    session_regenerate_id(true);
                    unset($_SESSION['study']);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    flash('Your password has been changed.');
                    redirect('/settings');
                }
            } else {
                abort_request(422, 'Choose a valid account action.');
            }
        }
        render('settings', compact('user', 'errors', 'old') + ['title' => 'Account settings']);
    }
}
