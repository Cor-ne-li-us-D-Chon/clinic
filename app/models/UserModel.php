<?php
/**
 * User Model
 */
class UserModel extends BaseModel
{
    protected string $table      = 'users';
    protected array  $fillable   = [
        'role_id', 'name', 'email', 'phone', 'password',
        'photo', 'gender', 'status',
    ];
    protected array  $hidden     = ['password', 'remember_token', 'reset_token'];
    protected bool   $softDeletes = true;

    // ─── Finders ──────────────────────────────────────────────────────────

    public function findByEmail(string $email): ?array
    {
        return Database::selectOne(
            "SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u JOIN roles r ON u.role_id = r.id
             WHERE u.email = ? AND u.deleted_at IS NULL",
            [$email]
        );
    }

    public function findWithRole(int $id): ?array
    {
        return Database::selectOne(
            "SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u JOIN roles r ON u.role_id = r.id
             WHERE u.id = ? AND u.deleted_at IS NULL",
            [$id]
        );
    }

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['u.deleted_at IS NULL'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $conditions[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
            $term         = '%' . $filters['search'] . '%';
            $bindings[]   = $term;
            $bindings[]   = $term;
            $bindings[]   = $term;
        }
        if (!empty($filters['role_id'])) {
            $conditions[] = 'u.role_id = ?';
            $bindings[]   = $filters['role_id'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'u.status = ?';
            $bindings[]   = $filters['status'];
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT u.*, r.name AS role_name, r.slug AS role_slug
             FROM users u JOIN roles r ON u.role_id = r.id
             {$where} ORDER BY u.created_at DESC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );

        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM users u {$where}",
            $bindings
        )['cnt'] ?? 0);

        return [
            'data'         => $rows,
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => max(1, (int) ceil($total / $perPage)),
            'from'         => $total > 0 ? $offset + 1 : 0,
            'to'           => min($offset + $perPage, $total),
        ];
    }

    public function updateLastLogin(int $id, string $ip): void
    {
        Database::update(
            "UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?",
            [$ip, $id]
        );
    }

    public function updatePassword(int $id, string $hashedPassword): void
    {
        Database::update(
            "UPDATE users SET password = ?, reset_token = NULL,
             reset_token_expires_at = NULL, updated_at = NOW() WHERE id = ?",
            [$hashedPassword, $id]
        );
    }

    public function setResetToken(int $id, string $token, string $expires): void
    {
        Database::update(
            "UPDATE users SET reset_token = ?, reset_token_expires_at = ?, updated_at = NOW() WHERE id = ?",
            [$token, $expires, $id]
        );
    }

    public function findByResetToken(string $token): ?array
    {
        return Database::selectOne(
            "SELECT * FROM users WHERE reset_token = ?
             AND reset_token_expires_at > NOW() AND deleted_at IS NULL",
            [$token]
        );
    }

    public function toggle(int $id): string
    {
        $user = $this->find($id);
        if (!$user) return 'inactive';
        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
        Database::update("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?", [$newStatus, $id]);
        return $newStatus;
    }

    public function getRoles(): array
    {
        return Database::select("SELECT * FROM roles ORDER BY id");
    }

    public function countByRole(): array
    {
        return Database::select(
            "SELECT r.name AS role_name, r.slug, COUNT(u.id) AS total
             FROM roles r LEFT JOIN users u ON r.id = u.role_id AND u.deleted_at IS NULL
             GROUP BY r.id ORDER BY r.id"
        );
    }
}
