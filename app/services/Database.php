<?php
/**
 * Database Service – PDO Wrapper
 * Provides prepared statement helpers, transactions, and query logging
 */
class Database
{
    /** @var PDO|null */
    private static ?PDO $pdo = null;

    /** @var array */
    private static array $config = [];

    /** @var array Query log for debugging */
    private static array $queryLog = [];

    /**
     * Initialize with config array
     */
    public static function init(array $config): void
    {
        self::$config = $config;
    }

    /**
     * Get PDO connection (lazy singleton)
     */
    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $cfg = self::resolveConfig();

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['database'],
            $cfg['charset']
        );

        try {
            self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $cfg['options']);
        } catch (PDOException $e) {
            Logger::critical('Database connection failed: ' . $e->getMessage());
            die('Database connection failed. Please contact the system administrator.');
        }

        return self::$pdo;
    }

    /**
     * Execute a SELECT query and return all rows
     */
    public static function select(string $sql, array $bindings = []): array
    {
        $stmt = self::run($sql, $bindings);
        return $stmt->fetchAll();
    }

    /**
     * Execute a SELECT and return a single row
     */
    public static function selectOne(string $sql, array $bindings = []): ?array
    {
        $stmt = self::run($sql, $bindings);
        $row  = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Execute an INSERT and return last insert ID
     */
    public static function insert(string $sql, array $bindings = []): int
    {
        self::run($sql, $bindings);
        return (int) self::getConnection()->lastInsertId();
    }

    /**
     * Execute UPDATE/DELETE and return affected rows
     */
    public static function statement(string $sql, array $bindings = []): int
    {
        $stmt = self::run($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * Alias for statement
     */
    public static function update(string $sql, array $bindings = []): int
    {
        return self::statement($sql, $bindings);
    }

    /**
     * Alias for statement
     */
    public static function delete(string $sql, array $bindings = []): int
    {
        return self::statement($sql, $bindings);
    }

    /**
     * Run a raw prepared statement
     */
    public static function run(string $sql, array $bindings = []): PDOStatement
    {
        $pdo  = self::getConnection();
        $stmt = $pdo->prepare($sql);

        $start = microtime(true);
        $stmt->execute($bindings);
        $elapsed = round((microtime(true) - $start) * 1000, 2);

        // Log queries in debug mode
        if (env('APP_DEBUG', false)) {
            self::$queryLog[] = [
                'sql'      => $sql,
                'bindings' => $bindings,
                'time_ms'  => $elapsed,
            ];
        }

        return $stmt;
    }

    // ─── Transactions ─────────────────────────────────────────────────────────

    public static function beginTransaction(): void
    {
        self::getConnection()->beginTransaction();
    }

    public static function commit(): void
    {
        self::getConnection()->commit();
    }

    public static function rollBack(): void
    {
        self::getConnection()->rollBack();
    }

    /**
     * Execute a callback inside a transaction
     */
    public static function transaction(callable $callback): mixed
    {
        self::beginTransaction();
        try {
            $result = $callback();
            self::commit();
            return $result;
        } catch (Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public static function tableExists(string $table): bool
    {
        $row = self::selectOne(
            "SELECT COUNT(*) AS cnt FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?",
            [$table]
        );
        return (int) ($row['cnt'] ?? 0) > 0;
    }

    public static function getQueryLog(): array
    {
        return self::$queryLog;
    }

    public static function lastInsertId(): int
    {
        return (int) self::getConnection()->lastInsertId();
    }

    // ─── Private ──────────────────────────────────────────────────────────────

    private static function resolveConfig(): array
    {
        if (!empty(self::$config)) {
            return self::$config;
        }

        return [
            'host'      => env('DB_HOST',      'localhost'),
            'port'      => env('DB_PORT',      '3306'),
            'database'  => env('DB_DATABASE',  'clinic_db'),
            'username'  => env('DB_USERNAME',  'root'),
            'password'  => env('DB_PASSWORD',  ''),
            'charset'   => env('DB_CHARSET',   'utf8mb4'),
            'options'   => [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ],
        ];
    }
}
