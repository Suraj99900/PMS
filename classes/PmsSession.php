<?php
require_once __DIR__ . '/../config/config.php';

/**
 * PMS Session Manager
 * Adapted from Medixcel class.SessionManager.php
 */
class PmsSession {

    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(PMS_SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => PMS_SESSION_TIMEOUT,
                'path'     => '/',
                'secure'   => false,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            session_start();
        }
    }

    public static function set(string $key, mixed $value): void {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function destroy(): void {
        self::start();
        session_unset();
        session_destroy();
    }

    /** Check if a user is logged in */
    public static function isLoggedIn(): bool {
        self::start();
        return !empty($_SESSION['pms_user_id']) && !empty($_SESSION['pms_logged_in']);
    }

    /** Redirect to login if not authenticated */
    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            header('Location: ' . PMS_URL . 'login.php');
            exit;
        }
    }

    /** Store user data after successful login */
    public static function login(array $user): void {
        self::start();
        session_regenerate_id(true);
        $_SESSION['pms_logged_in']    = true;
        $_SESSION['pms_user_id']      = $user['id'];
        $_SESSION['pms_user_name']    = $user['name'];
        $_SESSION['pms_user_email']   = $user['email'];
        $_SESSION['pms_user_role']    = $user['role'];
        $_SESSION['pms_login_time']   = time();
        $_SESSION['pms_csrf_token']   = bin2hex(random_bytes(32));
    }

    /** Get current user info */
    public static function currentUser(): array {
        self::start();
        return [
            'id'    => $_SESSION['pms_user_id']    ?? null,
            'name'  => $_SESSION['pms_user_name']  ?? '',
            'email' => $_SESSION['pms_user_email'] ?? '',
            'role'  => $_SESSION['pms_user_role']  ?? '',
        ];
    }

    /** CSRF protection */
    public static function getCsrfToken(): string {
        self::start();
        if (empty($_SESSION['pms_csrf_token'])) {
            $_SESSION['pms_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['pms_csrf_token'];
    }

    public static function validateCsrf(string $token): bool {
        self::start();
        return hash_equals($_SESSION['pms_csrf_token'] ?? '', $token);
    }

    /** Check session timeout */
    public static function checkTimeout(): bool {
        self::start();
        if (!self::isLoggedIn()) return false;
        $loginTime = $_SESSION['pms_login_time'] ?? 0;
        if ((time() - $loginTime) > PMS_SESSION_TIMEOUT) {
            self::destroy();
            return false;
        }
        return true;
    }
}
