
<?php

declare(strict_types=1);

namespace App\Controllers;

use PDOException;
use RuntimeException;

final class AuthController
{
    private const DUMMY_BCRYPT_HASH =
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    private const MIN_PASSWORD_CHARS = 10;
    private const MAX_BCRYPT_BYTES = 72;
    private const MAX_EMAIL_LENGTH = 254;
    private const MAX_NAME_LENGTH = 80;

    private const LOGIN_ERROR =
        'Email or password is incorrect.';

    private const DUPLICATE_EMAIL_ERROR =
        'An account already uses this email.';

    private const THROTTLE_ERROR =
        'Too many login attempts. Please try again later.';

    private function __construct()
    {
    }

    /*
    |--------------------------------------------------------------------------
    | Registration
    |--------------------------------------------------------------------------
    */

    public static function register(): void
    {
        self::redirectAuthenticatedUser();

        $errors = [];
        $old = [];
        $status = 200;

        if (self::isPost()) {
            self::validateCsrfToken();

            $old = self::profileInput();

            $password = input_password('password');
            $confirm = input_password('password_confirmation');

            $errors = self::validateProfileFields(
                $old['full_name'],
                $old['email']
            );

            $errors += self::validateNewPassword(
                $password,
                $confirm
            );

            if (
                !isset($errors['email'])
                && store()->userByEmail($old['email'])
            ) {
                $errors['email'] = self::DUPLICATE_EMAIL_ERROR;
            }

            if ($errors === []) {
                try {
                    $userId = store()->createUser(
                        $old['full_name'],
                        $old['email'],
                        $password
                    );

                    self::signIn((int) $userId);

                    flash(
                        'Your account is ready. Create your first deck!'
                    );

                    redirect('/dashboard');
                } catch (PDOException $e) {
                    if (!self::isEmailConflict($e, $old['email'])) {
                        throw $e;
                    }

                    $errors['email'] = self::DUPLICATE_EMAIL_ERROR;
                }
            }

            $status = 422;
        }

        render('register', [
            'title' => 'Create your account',
            'errors' => $errors,
            'old' => $old,
        ], $status);
    }

    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */

    public static function login(): void
    {
        self::redirectAuthenticatedUser();

        $errors = [];
        $old = [];
        $status = 200;

        if (self::isPost()) {
            self::validateCsrfToken();

            $email = self::normalizeEmail(input_text('email'));
            $password = input_password('password');
            $ip = self::clientIp();

            $old = [
                'email' => substr($email, 0, self::MAX_EMAIL_LENGTH),
            ];

            $validEmail = self::isValidEmail($email);

            // Keep malformed or oversized identifiers out of storage.
            $throttleEmail = $validEmail
                ? $email
                : 'invalid-email@invalid.invalid';

            if (store()->throttled($throttleEmail, $ip)) {
                $errors['email'] = self::THROTTLE_ERROR;
                $status = 429;
            } else {
                $user = $validEmail
                    ? store()->userByEmail($email)
                    : null;

                $storedHash = $user['password_hash']
                    ?? self::DUMMY_BCRYPT_HASH;

                $validPassword = self::verifyPassword(
                    $password,
                    (string) $storedHash
                );

                if (!$user || !$validPassword) {
                    store()->loginFailure($throttleEmail, $ip);

                    $errors['email'] = self::LOGIN_ERROR;
                    $status = 422;
                } else {
                    self::signIn((int) $user['id']);

                    store()->clearLoginFailures($email);

                    flash('Welcome back. Ready to make progress?');

                    redirect('/dashboard');
                }
            }
        }

        render('login', [
            'title' => 'Welcome back',
            'errors' => $errors,
            'old' => $old,
        ], $status);
    }

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    public static function logout(): never
    {
        self::requirePost();
        self::validateCsrfToken();

        $_SESSION = [];

        if ((bool) ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }

        session_destroy();

        redirect('/login');
    }

    /*
    |--------------------------------------------------------------------------
    | Account Settings
    |--------------------------------------------------------------------------
    */

    public static function settings(): void
    {
        $user = require_user();

        $errors = [];
        $old = [];
        $status = 200;

        if (self::isPost()) {
            self::validateCsrfToken();

            $action = input_text('action');

            switch ($action) {
                case 'profile':
                    [$errors, $old] =
                        self::handleProfileUpdate($user);
                    break;

                case 'password':
                    $errors = self::handlePasswordUpdate($user);
                    break;

                default:
                    abort_request(
                        422,
                        'Choose a valid account action.'
                    );
            }

            $status = 422;
        }

        render('settings', [
            'title' => 'Account settings',
            'user' => $user,
            'errors' => $errors,
            'old' => $old,
        ], $status);
    }

    /*
    |--------------------------------------------------------------------------
    | Profile Management
    |--------------------------------------------------------------------------
    */

    /**
     * @param array<string, mixed> $user
     * @return array{
     *     0: array<string, string>,
     *     1: array<string, string>
     * }
     */
    private static function handleProfileUpdate(array $user): array
    {
        $old = self::profileInput();

        $userId = (int) $user['id'];

        $errors = self::validateProfileFields(
            $old['full_name'],
            $old['email']
        );

        $emailChanged = $old['email'] !== self::normalizeEmail(
            (string) $user['email']
        );

        if ($emailChanged && !isset($errors['email'])) {
            $existing = store()->userByEmail($old['email']);

            if ($existing && (int) $existing['id'] !== $userId) {
                $errors['email'] = self::DUPLICATE_EMAIL_ERROR;
            }

            if (!self::verifyPassword(
                input_password('current_password'),
                (string) $user['password_hash']
            )) {
                $errors['current_password'] =
                    'Enter your current password to change your email.';
            }
        }

        if ($errors === []) {
            try {
                store()->updateProfile(
                    $userId,
                    $old['full_name'],
                    $old['email']
                );

                if ($emailChanged) {
                    self::rotateSession($userId);
                }

                flash('Your profile has been updated.');

                redirect('/settings');
            } catch (PDOException $e) {
                if (!self::isEmailConflict(
                    $e,
                    $old['email'],
                    $userId
                )) {
                    throw $e;
                }

                $errors['email'] = self::DUPLICATE_EMAIL_ERROR;
            }
        }

        return [$errors, $old];
    }

    /*
    |--------------------------------------------------------------------------
    | Password Management
    |--------------------------------------------------------------------------
    */

    /**
     * @param array<string, mixed> $user
     * @return array<string, string>
     */
    private static function handlePasswordUpdate(array $user): array
    {
        $errors = [];

        $currentPassword = input_password('current_password');
        $newPassword = input_password('password');
        $confirm = input_password('password_confirmation');

        $storedHash = (string) $user['password_hash'];

        if (!self::verifyPassword($currentPassword, $storedHash)) {
            $errors['current_password'] =
                'Your current password is incorrect.';
        }

        $errors += self::validateNewPassword(
            $newPassword,
            $confirm
        );

        if (
            !isset($errors['password'])
            && !isset($errors['current_password'])
            && self::verifyPassword($newPassword, $storedHash)
        ) {
            $errors['password'] =
                'Choose a password different from your current password.';
        }

        if ($errors === []) {
            $userId = (int) $user['id'];

            store()->updatePassword($userId, $newPassword);

            self::rotateSession($userId);

            flash('Your password has been changed successfully.');

            redirect('/settings');
        }

        return $errors;
    }

    /*
    |--------------------------------------------------------------------------
    | Input Validation
    |--------------------------------------------------------------------------
    */

    /**
     * @return array{full_name: string, email: string}
     */
    private static function profileInput(): array
    {
        return [
            'full_name' => trim(input_text('full_name')),
            'email' => self::normalizeEmail(input_text('email')),
        ];
    }

    private static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private static function isValidEmail(string $email): bool
    {
        return $email !== ''
            && strlen($email) <= self::MAX_EMAIL_LENGTH
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * @return array<string, string>
     */
    private static function validateProfileFields(
        string $fullName,
        string $email
    ): array {
        $errors = [];

        if (!valid_text($fullName, 1, self::MAX_NAME_LENGTH)) {
            $errors['full_name'] =
                'Enter your name using 1–80 characters.';
        }

        if (!self::isValidEmail($email)) {
            $errors['email'] =
                'Enter a valid email address.';
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    private static function validateNewPassword(
        string $password,
        string $confirm
    ): array {
        $errors = [];

        if (
            $password === ''
            || strlen($password) > self::MAX_BCRYPT_BYTES
            || str_contains($password, "\0")
            || !valid_text(
                $password,
                self::MIN_PASSWORD_CHARS,
                self::MAX_BCRYPT_BYTES
            )
        ) {
            $errors['password'] =
                'Use at least 10 characters and at most 72 bytes.';
        }

        if ($password !== $confirm) {
            $errors['password_confirmation'] =
                'Passwords must match.';
        }

        return $errors;
    }

    private static function verifyPassword(
        string $candidate,
        string $storedHash
    ): bool {
        $validCandidate = $candidate !== ''
            && strlen($candidate) <= self::MAX_BCRYPT_BYTES
            && !str_contains($candidate, "\0");

        if (!$validCandidate) {
            // Perform dummy verification instead of returning immediately.
            password_verify(
                'invalid-password-placeholder',
                self::DUMMY_BCRYPT_HASH
            );

            return false;
        }

        return password_verify($candidate, $storedHash);
    }

    /*
    |--------------------------------------------------------------------------
    | Session Management
    |--------------------------------------------------------------------------
    */

    private static function signIn(int $userId): void
    {
        self::rotateSession($userId);
    }

    private static function rotateSession(int $userId): void
    {
        if ($userId <= 0) {
            throw new RuntimeException('Invalid user ID.');
        }

        $csrfToken = bin2hex(random_bytes(32));

        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                'Unable to regenerate the session.'
            );
        }

        $_SESSION = [
            'user_id' => $userId,
            'csrf_token' => $csrfToken,
        ];
    }

    private static function redirectAuthenticatedUser(): void
    {
        if (current_user()) {
            redirect('/dashboard');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Request Security
    |--------------------------------------------------------------------------
    */

    private static function validateCsrfToken(): void
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($sessionToken)
            || !is_string($submittedToken)
            || $sessionToken === ''
            || $submittedToken === ''
            || !hash_equals($sessionToken, $submittedToken)
        ) {
            abort_request(
                403,
                'Invalid security token. Refresh the page and try again.'
            );
        }
    }

    private static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($ip)
            && filter_var($ip, FILTER_VALIDATE_IP) !== false
                ? $ip
                : 'unknown';
    }

    private static function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private static function requirePost(): void
    {
        if (!self::isPost()) {
            header('Allow: POST');

            abort_request(405, 'Method not allowed.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Database Exception Handling
    |--------------------------------------------------------------------------
    */

    private static function isEmailConflict(
        PDOException $exception,
        string $email,
        ?int $currentUserId = null
    ): bool {
        if (!in_array(
            (string) $exception->getCode(),
            ['23000', '23505'],
            true
        )) {
            return false;
        }

        $existing = store()->userByEmail($email);

        if (!$existing) {
            return false;
        }

        return $currentUserId === null
            || (int) $existing['id'] !== $currentUserId;
    }
}
