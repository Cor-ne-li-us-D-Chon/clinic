<?php
/**
 * Patient Account Model
 * Handles the patient_accounts table — portal login credentials & lifecycle.
 */
class PatientAccountModel extends BaseModel
{
    protected string $table      = 'patient_accounts';
    protected bool   $softDeletes = false;   // hard rows, status field controls access
    protected bool   $timestamps  = true;
    protected array  $fillable    = [
        'patient_id', 'email', 'password', 'status',
        'email_verified_at', 'remember_token',
        'reset_token', 'reset_token_expires_at',
        'approved_by', 'approved_at',
        'last_login_at', 'last_login_ip',
        'login_attempts', 'locked_until',
    ];
    protected array $hidden = ['password', 'remember_token', 'reset_token'];

    // ─── Finders ──────────────────────────────────────────────────────────

    public function findByEmail(string $email): ?array
    {
        return Database::selectOne(
            "SELECT pa.*, p.name, p.phone, p.photo, p.gender, p.date_of_birth,
                    p.blood_group, p.patient_id AS patient_code, p.id AS patient_record_id,
                    p.address, p.city, p.province, p.nationality,
                    p.allergies, p.chronic_diseases,
                    p.emergency_contact_name, p.emergency_contact_phone,
                    p.emergency_contact_relation, p.insurance_provider, p.insurance_number
             FROM patient_accounts pa
             JOIN patients p ON pa.patient_id = p.id
             WHERE pa.email = ?",
            [$email]
        );
    }

    public function findWithPatient(int $accountId): ?array
    {
        return Database::selectOne(
            "SELECT pa.*, p.name, p.phone, p.photo, p.gender, p.date_of_birth,
                    p.blood_group, p.patient_id AS patient_code, p.id AS patient_record_id,
                    p.address, p.city, p.province, p.nationality,
                    p.allergies, p.chronic_diseases,
                    p.emergency_contact_name, p.emergency_contact_phone,
                    p.emergency_contact_relation, p.insurance_provider, p.insurance_number
             FROM patient_accounts pa
             JOIN patients p ON pa.patient_id = p.id
             WHERE pa.id = ?",
            [$accountId]
        );
    }

    public function findByPatientId(int $patientId): ?array
    {
        return Database::selectOne(
            "SELECT * FROM patient_accounts WHERE patient_id = ?",
            [$patientId]
        );
    }

    public function findByResetToken(string $token): ?array
    {
        return Database::selectOne(
            "SELECT pa.*, p.name
             FROM patient_accounts pa
             JOIN patients p ON pa.patient_id = p.id
             WHERE pa.reset_token = ?
               AND pa.reset_token_expires_at > NOW()",
            [$token]
        );
    }

    public function findByRememberToken(string $token): ?array
    {
        $hashedToken = hash('sha256', $token);
        return Database::selectOne(
            "SELECT pa.*, p.name, p.phone, p.photo, p.gender, p.date_of_birth,
                    p.blood_group, p.patient_id AS patient_code, p.id AS patient_record_id
             FROM patient_accounts pa
             JOIN patients p ON pa.patient_id = p.id
             WHERE pa.remember_token IN (?, ?) AND pa.status = 'active'",
            [$hashedToken, $token]
        );
    }

    // ─── Status helpers ────────────────────────────────────────────────────

    public function emailExists(string $email, int $ignoreId = 0): bool
    {
        $sql  = "SELECT COUNT(*) AS cnt FROM patient_accounts WHERE email = ?";
        $args = [$email];
        if ($ignoreId > 0) { $sql .= " AND id != ?"; $args[] = $ignoreId; }
        return (int)(Database::selectOne($sql, $args)['cnt'] ?? 0) > 0;
    }

    public function approve(int $accountId, int $adminUserId): void
    {
        Database::update(
            "UPDATE patient_accounts
             SET status = 'active', approved_by = ?, approved_at = NOW(), updated_at = NOW()
             WHERE id = ?",
            [$adminUserId, $accountId]
        );
    }

    public function suspend(int $accountId): void
    {
        Database::update(
            "UPDATE patient_accounts SET status = 'suspended', updated_at = NOW() WHERE id = ?",
            [$accountId]
        );
    }

    public function activate(int $accountId): void
    {
        Database::update(
            "UPDATE patient_accounts SET status = 'active', updated_at = NOW() WHERE id = ?",
            [$accountId]
        );
    }

    // ─── Login / lockout ───────────────────────────────────────────────────

    public function recordLogin(int $accountId, string $ip): void
    {
        Database::update(
            "UPDATE patient_accounts
             SET last_login_at = NOW(), last_login_ip = ?,
                 login_attempts = 0, locked_until = NULL, updated_at = NOW()
             WHERE id = ?",
            [$ip, $accountId]
        );
    }

    public function incrementLoginAttempts(int $accountId): void
    {
        Database::update(
            "UPDATE patient_accounts
             SET login_attempts = login_attempts + 1, updated_at = NOW()
             WHERE id = ?",
            [$accountId]
        );
        // Lock after 5 consecutive failures for 15 minutes
        Database::update(
            "UPDATE patient_accounts
             SET locked_until = IF(login_attempts >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until),
                 updated_at = NOW()
             WHERE id = ?",
            [$accountId]
        );
    }

    public function isLockedOut(array $account): bool
    {
        if (empty($account['locked_until'])) return false;
        return strtotime($account['locked_until']) > time();
    }

    // ─── Password / Token ──────────────────────────────────────────────────

    public function updatePassword(int $accountId, string $hashedPassword): void
    {
        Database::update(
            "UPDATE patient_accounts
             SET password = ?, reset_token = NULL, reset_token_expires_at = NULL, updated_at = NOW()
             WHERE id = ?",
            [$hashedPassword, $accountId]
        );
    }

    public function setResetToken(int $accountId, string $token): void
    {
        $expires = date(DB_DATETIME_FORMAT, time() + 3600);
        Database::update(
            "UPDATE patient_accounts
             SET reset_token = ?, reset_token_expires_at = ?, updated_at = NOW()
             WHERE id = ?",
            [$token, $expires, $accountId]
        );
    }

    public function setRememberToken(int $accountId, string $token): void
    {
        $hashedToken = hash('sha256', $token);
        Database::update(
            "UPDATE patient_accounts SET remember_token = ?, updated_at = NOW() WHERE id = ?",
            [$hashedToken, $accountId]
        );
    }

    public function clearRememberToken(int $accountId): void
    {
        Database::update(
            "UPDATE patient_accounts SET remember_token = NULL, updated_at = NOW() WHERE id = ?",
            [$accountId]
        );
    }

    // ─── Admin paginated list ──────────────────────────────────────────────

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['1=1'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $t = '%' . $filters['search'] . '%';
            $conditions[] = '(p.name LIKE ? OR pa.email LIKE ? OR p.phone LIKE ? OR p.patient_id LIKE ?)';
            array_push($bindings, $t, $t, $t, $t);
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'pa.status = ?';
            $bindings[]   = $filters['status'];
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT pa.*, p.name AS patient_name, p.phone, p.gender,
                    p.patient_id AS patient_code, p.date_of_birth,
                    u.name AS approved_by_name
             FROM patient_accounts pa
             JOIN patients p ON pa.patient_id = p.id
             LEFT JOIN users u ON pa.approved_by = u.id
             {$where}
             ORDER BY pa.created_at DESC
             LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );

        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM patient_accounts pa
             JOIN patients p ON pa.patient_id = p.id
             {$where}",
            $bindings
        )['cnt'] ?? 0);

        return [
            'data'         => $rows,
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => max(1, (int)ceil($total / $perPage)),
            'from'         => $total > 0 ? $offset + 1 : 0,
            'to'           => min($offset + $perPage, $total),
        ];
    }

    // ─── Notifications ─────────────────────────────────────────────────────

    public function notify(int $accountId, string $type, string $title, string $message,
                           string $icon = 'bell', string $link = ''): void
    {
        Database::insert(
            "INSERT INTO patient_notifications
                (account_id, type, title, message, icon, link, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$accountId, $type, $title, $message, $icon, $link]
        );
    }

    public function getNotifications(int $accountId, int $limit = 20): array
    {
        return Database::select(
            "SELECT * FROM patient_notifications
             WHERE account_id = ?
             ORDER BY created_at DESC
             LIMIT ?",
            [$accountId, $limit]
        );
    }

    public function countUnreadNotifications(int $accountId): int
    {
        return (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM patient_notifications
             WHERE account_id = ? AND is_read = 0",
            [$accountId]
        )['cnt'] ?? 0);
    }

    public function markAllNotificationsRead(int $accountId): void
    {
        Database::update(
            "UPDATE patient_notifications
             SET is_read = 1, read_at = NOW()
             WHERE account_id = ? AND is_read = 0",
            [$accountId]
        );
    }

    public function markNotificationRead(int $notifId, int $accountId): void
    {
        Database::update(
            "UPDATE patient_notifications
             SET is_read = 1, read_at = NOW()
             WHERE id = ? AND account_id = ?",
            [$notifId, $accountId]
        );
    }
}
