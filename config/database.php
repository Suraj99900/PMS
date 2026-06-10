<?php
require_once __DIR__ . '/config.php';

/**
 * PMS Database — singleton MySQLi wrapper
 */
class PmsDB {
    private static ?mysqli $conn = null;

    public static function getConnection(): mysqli {
        if (self::$conn === null) {
            self::$conn = new mysqli(PMS_DB_HOST, PMS_DB_USER, PMS_DB_PASS, PMS_DB_NAME);
            if (self::$conn->connect_error) {
                error_log('[PMS] DB connect error: ' . self::$conn->connect_error);
                die(json_encode(['status' => false, 'message' => 'Database connection failed.']));
            }
            self::$conn->set_charset('utf8mb4');
        }
        return self::$conn;
    }

    /** Safely escape a value */
    public static function escape(string $value): string {
        return self::getConnection()->real_escape_string($value);
    }

    /** Run a query and return the result */
    public static function query(string $sql): mysqli_result|bool {
        $conn = self::getConnection();
        $result = $conn->query($sql);
        if ($result === false) {
            error_log('[PMS] Query error: ' . $conn->error . ' | SQL: ' . $sql);
        }
        return $result;
    }

    /** Fetch all rows as associative array */
    public static function fetchAll(string $sql): array {
        $result = self::query($sql);
        if (!$result || !($result instanceof mysqli_result)) return [];
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    /** Fetch single row */
    public static function fetchOne(string $sql): ?array {
        $result = self::query($sql);
        if (!$result || !($result instanceof mysqli_result)) return null;
        return $result->fetch_assoc() ?: null;
    }

    /** Get last insert id */
    public static function lastInsertId(): int {
        return self::getConnection()->insert_id;
    }

    /** Get affected rows */
    public static function affectedRows(): int {
        return self::getConnection()->affected_rows;
    }
}
