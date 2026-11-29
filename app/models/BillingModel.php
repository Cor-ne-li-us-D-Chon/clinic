<?php
/**
 * Billing Model
 */
class BillingModel extends BaseModel
{
    protected string $table      = 'invoices';
    protected bool   $softDeletes = true;
    protected array  $fillable   = [
        'invoice_no','patient_id','appointment_id','subtotal','discount_type',
        'discount_value','discount_amount','tax_rate','tax_amount','total_amount',
        'amount_paid','balance_due','payment_status','due_date','notes','created_by',
    ];

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['i.deleted_at IS NULL'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $t = '%' . $filters['search'] . '%';
            $conditions[] = '(p.name LIKE ? OR i.invoice_no LIKE ?)';
            array_push($bindings, $t, $t);
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'i.payment_status = ?';
            $bindings[]   = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'DATE(i.created_at) >= ?';
            $bindings[]   = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'DATE(i.created_at) <= ?';
            $bindings[]   = $filters['date_to'];
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT i.*, p.name AS patient_name, p.phone AS patient_phone
             FROM invoices i
             LEFT JOIN patients p ON i.patient_id = p.id
             {$where} ORDER BY i.created_at DESC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM invoices i LEFT JOIN patients p ON i.patient_id = p.id {$where}",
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

    public function findFull(int $id): ?array
    {
        return Database::selectOne(
            "SELECT i.*, p.name AS patient_name, p.phone AS patient_phone,
                    p.patient_id AS patient_code, p.address AS patient_address
             FROM invoices i
             LEFT JOIN patients p ON i.patient_id = p.id
             WHERE i.id = ? AND i.deleted_at IS NULL",
            [$id]
        );
    }

    public function getItems(int $invoiceId): array
    {
        return Database::select(
            "SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id",
            [$invoiceId]
        );
    }

    public function getPayments(int $invoiceId): array
    {
        return Database::select(
            "SELECT pay.*, u.name AS received_by_name
             FROM payments pay
             LEFT JOIN users u ON pay.received_by = u.id
             WHERE pay.invoice_id = ? ORDER BY pay.created_at DESC",
            [$invoiceId]
        );
    }

    public function generateInvoiceNo(): string
    {
        $prefix = 'INV-' . date('Ymd') . '-';
        $last   = Database::selectOne(
            "SELECT invoice_no FROM invoices WHERE invoice_no LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        $seq = $last ? ((int)substr($last['invoice_no'], -4) + 1) : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function generatePaymentNo(): string
    {
        $prefix = 'PAY-' . date('Ymd') . '-';
        $last   = Database::selectOne(
            "SELECT payment_no FROM payments WHERE payment_no LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        $seq = $last ? ((int)substr($last['payment_no'], -4) + 1) : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function addPayment(int $invoiceId, float $amount, string $method, string $ref, int $userId): void
    {
        $invoice = $this->find($invoiceId);
        if (!$invoice) return;

        Database::insert(
            "INSERT INTO payments (payment_no, invoice_id, patient_id, amount_paid, payment_method, transaction_ref, payment_date, received_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?, NOW(), NOW())",
            [$this->generatePaymentNo(), $invoiceId, $invoice['patient_id'], $amount, $method, $ref, $userId]
        );

        $newPaid    = $invoice['amount_paid'] + $amount;
        $newBalance = max(0, $invoice['total_amount'] - $newPaid);
        $status     = $newBalance <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'pending');

        Database::update(
            "UPDATE invoices SET amount_paid = ?, balance_due = ?, payment_status = ?, updated_at = NOW() WHERE id = ?",
            [$newPaid, $newBalance, $status, $invoiceId]
        );
    }

    public function calculateTotals(float $subtotal, string $discountType, float $discountValue, float $taxRate): array
    {
        $discountAmount = $discountType === 'percent'
            ? round($subtotal * $discountValue / 100, 2)
            : $discountValue;

        $afterDiscount = $subtotal - $discountAmount;
        $taxAmount     = round($afterDiscount * $taxRate / 100, 2);
        $total         = $afterDiscount + $taxAmount;

        return [
            'discount_amount' => $discountAmount,
            'tax_amount'      => $taxAmount,
            'total_amount'    => $total,
        ];
    }
}
