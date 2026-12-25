<?php
/**
 * new_opac/db.php — PDO database connection singleton.
 *
 * Security:
 * - Uses PDO with EMULATE_PREPARES=false for real prepared statements
 * - ERRMODE_EXCEPTION for safe error handling
 * - Single connection per request
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

class OpacDB
{
    private static ?PDO $instance = null;

    /**
     * Get the PDO connection. Creates it on first call.
     */
    public static function get(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                OPAC_DB_HOST,
                OPAC_DB_NAME,
                OPAC_DB_CHARSET
            );

            self::$instance = new PDO($dsn, OPAC_DB_USER, OPAC_DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . OPAC_DB_CHARSET,
            ]);
        }

        return self::$instance;
    }

    /** Prevent cloning */
    private function __clone() {}

    /** Prevent unserialization */
    public function __wakeup()
    {
        throw new \RuntimeException('Cannot unserialize singleton');
    }

    /**
     * Execute a prepared query and return the statement.
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch all rows from a prepared query.
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Fetch a single row from a prepared query.
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $result = self::query($sql, $params)->fetch();
        return $result ?: null;
    }

    /**
     * Fetch a single value from a prepared query.
     */
    public static function fetchValue(string $sql, array $params = []): mixed
    {
        $stmt = self::query($sql, $params);
        $row = $stmt->fetch(PDO::FETCH_NUM);
        return $row ? $row[0] : null;
    }
}
