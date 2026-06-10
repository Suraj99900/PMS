<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/PmsSession.php';

/**
 * PMS Authentication Service
 */
class PmsAuth {

    /**
     * Attempt login. Returns user array on success, null on failure.
     */
    public static function login(string $username, string $password): ?array {
        $username = PmsDB::escape(trim($username));
        $sql = "SELECT id, name, email, username, password_hash, role, is_active
                FROM pms_users
                WHERE (username = '{$username}' OR email = '{$username}')
                LIMIT 1";
        $user = PmsDB::fetchOne($sql);

        if (!$user) return null;
        if (!$user['is_active']) return null;
        if (!password_verify($password, $user['password_hash'])) return null;

        // Update last login
        $id = (int)$user['id'];
        PmsDB::query("UPDATE pms_users SET last_login = NOW() WHERE id = {$id}");

        // Audit
        self::audit($user['id'], 'LOGIN', 'auth', $user['id'], 'User logged in');

        return $user;
    }

    /**
     * Log an audit trail entry
     */
    public static function audit(int $userId, string $action, string $module, ?int $recordId = null, string $details = ''): void {
        $ip = PmsDB::escape($_SERVER['REMOTE_ADDR'] ?? '');
        $details = PmsDB::escape($details);
        $action = PmsDB::escape($action);
        $module = PmsDB::escape($module);
        PmsDB::query("INSERT INTO pms_audit_log (user_id, action, module, record_id, details, ip_address)
                      VALUES ({$userId}, '{$action}', '{$module}', " . ($recordId ?? 'NULL') . ", '{$details}', '{$ip}')");
    }

    /**
     * Change user password
     */
    public static function changePassword(int $userId, string $newPassword): bool {
        $hash = PmsDB::escape(password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]));
        PmsDB::query("UPDATE pms_users SET password_hash = '{$hash}' WHERE id = {$userId}");
        return PmsDB::affectedRows() > 0;
    }

    /**
     * Get user by ID
     */
    public static function getUserById(int $id): ?array {
        return PmsDB::fetchOne("SELECT id, name, email, username, role, is_active, last_login FROM pms_users WHERE id = {$id}");
    }

    /**
     * Verify role access
     */
    public static function requireRole(array $allowedRoles): void {
        PmsSession::requireLogin();
        $user = PmsSession::currentUser();
        if (!in_array($user['role'], $allowedRoles)) {
            http_response_code(403);
            echo '<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>';
            exit;
        }
    }
}
