<?php
/**
 * Base Model
 * Provides common CRUD operations, soft deletes, timestamps, and pagination
 */
abstract class BaseModel
{
    /** @var string Table name – must be defined in child class */
    protected string $table = '';

    /** @var string Primary key column */
    protected string $primaryKey = 'id';

    /** @var bool Whether the table uses soft deletes */
    protected bool $softDeletes = true;

    /** @var bool Whether the table has timestamps */
    protected bool $timestamps = true;

    /** @var array Columns that may be mass-assigned */
    protected array $fillable = [];

    /** @var array Columns hidden from toArray() */
    protected array $hidden = ['password'];

    // ─── Finders ──────────────────────────────────────────────────────────────

    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?";

        if ($this->softDeletes) {
            $sql .= ' AND deleted_at IS NULL';
        }

        return Database::selectOne($sql, [$id]);
    }

    public function findOrFail(int $id): array
    {
        $row = $this->find($id);
        if (!$row) {
            throw new RuntimeException("Record #{$id} not found in {$this->table}.");
        }
        return $row;
    }

    public function findBy(string $column, mixed $value): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$column}` = ?";
        if ($this->softDeletes) {
            $sql .= ' AND deleted_at IS NULL';
        }
        return Database::selectOne($sql, [$value]);
    }

    public function all(string $orderBy = '', string $direction = 'ASC'): array
    {
        $order = $orderBy
            ? "ORDER BY `{$orderBy}` {$direction}"
            : "ORDER BY `{$this->primaryKey}` DESC";

        $where = $this->softDeletes ? 'WHERE deleted_at IS NULL' : '';
        return Database::select("SELECT * FROM `{$this->table}` {$where} {$order}");
    }

    public function where(string $column, mixed $value, string $operator = '='): array
    {
        $del = $this->softDeletes ? 'AND deleted_at IS NULL' : '';
        return Database::select(
            "SELECT * FROM `{$this->table}` WHERE `{$column}` {$operator} ? {$del}",
            [$value]
        );
    }

    // ─── Pagination ───────────────────────────────────────────────────────────

    public function paginateRaw(int $page = 1, int $perPage = 15, string $where = '', array $bindings = [], string $orderBy = ''): array
    {
        $offset    = ($page - 1) * $perPage;
        $delWhere  = $this->softDeletes ? ($where ? "{$where} AND deleted_at IS NULL" : 'WHERE deleted_at IS NULL') : $where;
        $order     = $orderBy ?: "ORDER BY `{$this->primaryKey}` DESC";

        $rows  = Database::select("SELECT * FROM `{$this->table}` {$delWhere} {$order} LIMIT ? OFFSET ?", array_merge($bindings, [$perPage, $offset]));
        $total = (int) (Database::selectOne("SELECT COUNT(*) AS cnt FROM `{$this->table}` {$delWhere}", $bindings)['cnt'] ?? 0);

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

    // ─── Write Operations ─────────────────────────────────────────────────────

    public function create(array $data): int
    {
        $data = $this->filterFillable($data);

        if ($this->timestamps) {
            $data['created_at'] = date(DB_DATETIME_FORMAT);
            $data['updated_at'] = date(DB_DATETIME_FORMAT);
        }

        $cols   = implode('`, `', array_keys($data));
        $places = implode(', ', array_fill(0, count($data), '?'));

        return Database::insert(
            "INSERT INTO `{$this->table}` (`{$cols}`) VALUES ({$places})",
            array_values($data)
        );
    }

    public function update(int $id, array $data): int
    {
        $data = $this->filterFillable($data);

        if ($this->timestamps) {
            $data['updated_at'] = date(DB_DATETIME_FORMAT);
        }

        $sets = implode(' = ?, ', array_map(fn($k) => "`{$k}`", array_keys($data))) . ' = ?';

        return Database::update(
            "UPDATE `{$this->table}` SET {$sets} WHERE `{$this->primaryKey}` = ?",
            array_merge(array_values($data), [$id])
        );
    }

    public function delete(int $id): int
    {
        if ($this->softDeletes) {
            return Database::update(
                "UPDATE `{$this->table}` SET deleted_at = NOW(), updated_at = NOW() WHERE `{$this->primaryKey}` = ?",
                [$id]
            );
        }

        return Database::delete(
            "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?",
            [$id]
        );
    }

    public function restore(int $id): int
    {
        if (!$this->softDeletes) {
            return 0;
        }
        return Database::update(
            "UPDATE `{$this->table}` SET deleted_at = NULL, updated_at = NOW() WHERE `{$this->primaryKey}` = ?",
            [$id]
        );
    }

    public function forceDelete(int $id): int
    {
        return Database::delete(
            "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?",
            [$id]
        );
    }

    // ─── Aggregates ───────────────────────────────────────────────────────────

    public function count(string $where = '', array $bindings = []): int
    {
        $del = $this->softDeletes ? ($where ? "{$where} AND deleted_at IS NULL" : 'WHERE deleted_at IS NULL') : $where;
        $row = Database::selectOne("SELECT COUNT(*) AS cnt FROM `{$this->table}` {$del}", $bindings);
        return (int) ($row['cnt'] ?? 0);
    }

    public function exists(string $column, mixed $value, int $ignoreId = 0): bool
    {
        $sql  = "SELECT COUNT(*) AS cnt FROM `{$this->table}` WHERE `{$column}` = ?";
        $args = [$value];

        if ($ignoreId > 0) {
            $sql   .= " AND `{$this->primaryKey}` != ?";
            $args[] = $ignoreId;
        }
        if ($this->softDeletes) {
            $sql .= ' AND deleted_at IS NULL';
        }

        $row = Database::selectOne($sql, $args);
        return (int) ($row['cnt'] ?? 0) > 0;
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function getTable(): string
    {
        return $this->table;
    }

    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }
        return array_intersect_key($data, array_flip($this->fillable));
    }

    protected function hide(array $row): array
    {
        foreach ($this->hidden as $col) {
            unset($row[$col]);
        }
        return $row;
    }
}
