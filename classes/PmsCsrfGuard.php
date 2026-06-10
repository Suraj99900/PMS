<?php
require_once __DIR__ . '/PmsSession.php';

/**
 * CSRF Guard for PMS AJAX endpoints
 * Usage: PmsCsrfGuard::guard();
 */
class PmsCsrfGuard {
    public static function guard(): void {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!PmsSession::validateCsrf($token)) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'CSRF validation failed.']);
            exit;
        }
    }
}
