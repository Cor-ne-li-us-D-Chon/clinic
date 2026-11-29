<?php
/**
 * Audit Trail Service
 * Records all critical user actions to the database for compliance and accountability
 */
class Audit
{
    /**
     * Log an action to the activity_logs table
     *
     * @param string $action    e.g. "created", "updated", "deleted", "login"
     * @param string $module    e.g. "patients", "appointments", "billing"
     * @param int|null $recordId  The ID of the affected record
     * @param array $details    Extra context (old values, new values, etc.)
     */
    public static function log(
        string $action,
        string $module,
        ?int $recordId = null,
        array $details = []
    ): void {
        try {
            $userId = Session::getUserId();
            $ip     = self::getIp();
            $ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';

            Database::insert(
                "INSERT INTO activity_logs
                    (user_id, action, module, record_id, details, ip_address, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
                [
                    $userId,
                    $action,
                    $module,
                    $recordId,
                    json_encode($details, JSON_UNESCAPED_UNICODE),
                    $ip,
                    substr($ua, 0, 255),
                ]
            );
        } catch (Throwable $e) {
            // Audit failure must not crash the application
            Logger::error('Audit log failed: ' . $e->getMessage());
        }
    }

    /**
     * Shorthand helpers
     */
    public static function created(string $module, int $recordId, array $details = []): void
    {
        self::log('created', $module, $recordId, $details);
    }

    public static function updated(string $module, int $recordId, array $old, array $new): void
    {
        self::log('updated', $module, $recordId, ['old' => $old, 'new' => $new]);
    }

    public static function deleted(string $module, int $recordId, array $details = []): void
    {
        self::log('deleted', $module, $recordId, $details);
    }

    public static function login(int $userId, string $email): void
    {
        self::log('login', 'auth', $userId, ['email' => $email]);
    }

    public static function logout(int $userId): void
    {
        self::log('logout', 'auth', $userId);
    }

    public static function failedLogin(string $email): void
    {
        try {
            $ip = self::getIp();
            Database::insert(
                "INSERT INTO activity_logs
                    (user_id, action, module, record_id, details, ip_address, user_agent, created_at)
                 VALUES (NULL, 'failed_login', 'auth', NULL, ?, ?, ?, NOW())",
                [
                    json_encode(['email' => $email]),
                    $ip,
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                ]
            );
        } catch (Throwable $e) {
            Logger::error('Audit failedLogin log error: ' . $e->getMessage());
        }
    }

    /**
     * Get paginated activity logs with user info
     */
    public static function getLogs(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset     = ($page - 1) * $perPage;
        $conditions = ['1=1'];
        $bindings   = [];

        if (!empty($filters['user_id'])) {
            $conditions[] = 'al.user_id = ?';
            $bindings[]   = $filters['user_id'];
        }
        if (!empty($filters['module'])) {
            $conditions[] = 'al.module = ?';
            $bindings[]   = $filters['module'];
        }
        if (!empty($filters['action'])) {
            $conditions[] = 'al.action = ?';
            $bindings[]   = $filters['action'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'DATE(al.created_at) >= ?';
            $bindings[]   = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'DATE(al.created_at) <= ?';
            $bindings[]   = $filters['date_to'];
        }

        $where = implode(' AND ', $conditions);
        $sql   = "SELECT al.*, u.name AS user_name, u.email AS user_email
                  FROM activity_logs al
                  LEFT JOIN users u ON al.user_id = u.id
                  WHERE {$where}
                  ORDER BY al.created_at DESC
                  LIMIT ? OFFSET ?";

        $bindings[] = $perPage;
        $bindings[] = $offset;

        $rows = Database::select($sql, $bindings);

        // Count
        $countSql   = "SELECT COUNT(*) AS total FROM activity_logs al WHERE {$where}";
        $countBinds = array_slice($bindings, 0, -2);
        $total      = (int) (Database::selectOne($countSql, $countBinds)['total'] ?? 0);

        return [
            'data'        => $rows,
            'total'       => $total,
            'per_page'    => $perPage,
            'current_page'=> $page,
            'last_page'   => (int) ceil($total / $perPage),
        ];
    }

    private static function getIp(): string
    {
        $keys = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        ];

        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0';
    }
}
