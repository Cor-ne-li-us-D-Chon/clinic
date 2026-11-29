<?php
/**
 * Pharmacy Model
 */
class PharmacyModel extends BaseModel
{
    protected string $table      = 'medicines';
    protected bool   $softDeletes = true;
    protected array  $fillable   = [
        'category_id','medicine_code','name','generic_name','brand_name','dosage_form',
        'strength','unit','manufacturer','description','price_per_unit','quantity_in_stock',
        'reorder_level','expiry_date','batch_number','requires_prescription','status',
    ];

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['m.deleted_at IS NULL'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $t = '%' . $filters['search'] . '%';
            $conditions[] = '(m.name LIKE ? OR m.generic_name LIKE ? OR m.medicine_code LIKE ?)';
            array_push($bindings, $t, $t, $t);
        }
        if (!empty($filters['category_id'])) {
            $conditions[] = 'm.category_id = ?';
            $bindings[]   = $filters['category_id'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'm.status = ?';
            $bindings[]   = $filters['status'];
        }
        if (isset($filters['low_stock']) && $filters['low_stock']) {
            $conditions[] = 'm.quantity_in_stock <= m.reorder_level';
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT m.*, mc.name AS category_name
             FROM medicines m
             LEFT JOIN medicine_categories mc ON m.category_id = mc.id
             {$where} ORDER BY m.name ASC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM medicines m {$where}", $bindings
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

    public function getCategories(): array
    {
        return Database::select("SELECT * FROM medicine_categories WHERE status='active' ORDER BY name");
    }

    public function generateCode(): string
    {
        $last = Database::selectOne("SELECT medicine_code FROM medicines ORDER BY id DESC LIMIT 1");
        $seq  = $last ? ((int)substr($last['medicine_code'], 4) + 1) : 1;
        return 'MED-' . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }

    public function getLowStock(): array
    {
        return Database::select(
            "SELECT m.*, mc.name AS category_name
             FROM medicines m LEFT JOIN medicine_categories mc ON m.category_id = mc.id
             WHERE m.quantity_in_stock <= m.reorder_level AND m.deleted_at IS NULL
             ORDER BY m.quantity_in_stock ASC"
        );
    }

    public function getExpiring(int $days = 30): array
    {
        return Database::select(
            "SELECT m.*, mc.name AS category_name
             FROM medicines m LEFT JOIN medicine_categories mc ON m.category_id = mc.id
             WHERE m.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
             AND m.deleted_at IS NULL ORDER BY m.expiry_date ASC",
            [$days]
        );
    }

    public function adjustStock(int $medicineId, int $qty, string $type, string $reference, int $userId): void
    {
        $medicine = $this->find($medicineId);
        if (!$medicine) return;

        $newQty = $type === 'in'
            ? $medicine['quantity_in_stock'] + $qty
            : max(0, $medicine['quantity_in_stock'] - $qty);

        Database::update(
            "UPDATE medicines SET quantity_in_stock = ?, updated_at = NOW() WHERE id = ?",
            [$newQty, $medicineId]
        );

        Database::insert(
            "INSERT INTO inventory_movements (medicine_id, type, quantity, balance_after, reference, performed_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$medicineId, $type, $type === 'in' ? $qty : -$qty, $newQty, $reference, $userId]
        );
    }

    public function getDispenseHistory(int $limit = 50): array
    {
        return Database::select(
            "SELECT im.*, m.name AS medicine_name, u.name AS performed_by_name
             FROM inventory_movements im
             LEFT JOIN medicines m ON im.medicine_id = m.id
             LEFT JOIN users u ON im.performed_by = u.id
             WHERE im.type = 'out'
             ORDER BY im.created_at DESC LIMIT ?",
            [$limit]
        );
    }

    public function getMovements(int $medicineId): array
    {
        return Database::select(
            "SELECT im.*, u.name AS performed_by_name
             FROM inventory_movements im
             LEFT JOIN users u ON im.performed_by = u.id
             WHERE im.medicine_id = ?
             ORDER BY im.created_at DESC LIMIT 50",
            [$medicineId]
        );
    }

    public function getStats(): array
    {
        return [
            'total'       => (int)(Database::selectOne("SELECT COUNT(*) AS c FROM medicines WHERE deleted_at IS NULL")['c'] ?? 0),
            'low_stock'   => (int)(Database::selectOne("SELECT COUNT(*) AS c FROM medicines WHERE quantity_in_stock <= reorder_level AND deleted_at IS NULL")['c'] ?? 0),
            'out_of_stock'=> (int)(Database::selectOne("SELECT COUNT(*) AS c FROM medicines WHERE quantity_in_stock = 0 AND deleted_at IS NULL")['c'] ?? 0),
            'expiring'    => (int)(Database::selectOne("SELECT COUNT(*) AS c FROM medicines WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND deleted_at IS NULL")['c'] ?? 0),
        ];
    }
}
