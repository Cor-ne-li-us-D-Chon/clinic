<?php
/**
 * Patient Model
 */
class PatientModel extends BaseModel
{
    protected string $table      = 'patients';
    protected bool   $softDeletes = true;
    protected array  $fillable   = [
        'patient_id','name','email','phone','phone_alt','gender','date_of_birth',
        'blood_group','photo','address','city','province','nationality','national_id',
        'marital_status','occupation','allergies','chronic_diseases',
        'emergency_contact_name','emergency_contact_phone','emergency_contact_relation',
        'insurance_provider','insurance_number','notes','registered_by','status',
    ];

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['deleted_at IS NULL'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $t = '%' . $filters['search'] . '%';
            $conditions[] = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR patient_id LIKE ?)';
            array_push($bindings, $t, $t, $t, $t);
        }
        if (!empty($filters['gender'])) {
            $conditions[] = 'gender = ?';
            $bindings[]   = $filters['gender'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'status = ?';
            $bindings[]   = $filters['status'];
        }
        if (!empty($filters['blood_group'])) {
            $conditions[] = 'blood_group = ?';
            $bindings[]   = $filters['blood_group'];
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT * FROM patients {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM patients {$where}", $bindings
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

    public function generatePatientId(): string
    {
        $prefix = 'PAT-' . date('Ymd') . '-';
        $last   = Database::selectOne(
            "SELECT patient_id FROM patients WHERE patient_id LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        $seq = $last ? ((int)substr($last['patient_id'], -4) + 1) : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function isDuplicate(string $phone, string $name, int $ignoreId = 0): bool
    {
        $sql  = "SELECT COUNT(*) AS cnt FROM patients WHERE (phone = ? OR name = ?) AND deleted_at IS NULL";
        $args = [$phone, $name];
        if ($ignoreId > 0) { $sql .= " AND id != ?"; $args[] = $ignoreId; }
        return (int)(Database::selectOne($sql, $args)['cnt'] ?? 0) > 0;
    }

    public function getAppointments(int $patientId): array
    {
        return Database::select(
            "SELECT a.*, d.name AS doctor_name, dep.name AS department_name
             FROM appointments a
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             WHERE a.patient_id = ? AND a.deleted_at IS NULL
             ORDER BY a.appointment_date DESC, a.appointment_time DESC",
            [$patientId]
        );
    }

    public function getMedicalRecords(int $patientId): array
    {
        return Database::select(
            "SELECT mr.*, d.name AS doctor_name
             FROM medical_records mr
             LEFT JOIN doctors d ON mr.doctor_id = d.id
             WHERE mr.patient_id = ? AND mr.deleted_at IS NULL
             ORDER BY mr.visit_date DESC",
            [$patientId]
        );
    }

    public function getInvoices(int $patientId): array
    {
        return Database::select(
            "SELECT * FROM invoices WHERE patient_id = ? AND deleted_at IS NULL ORDER BY created_at DESC",
            [$patientId]
        );
    }

    public function search(string $term, int $limit = 10): array
    {
        $t = '%' . $term . '%';
        return Database::select(
            "SELECT id, patient_id, name, phone, gender, date_of_birth, blood_group
             FROM patients WHERE deleted_at IS NULL AND status = 'active'
             AND (name LIKE ? OR phone LIKE ? OR patient_id LIKE ?)
             ORDER BY name LIMIT ?",
            [$t, $t, $t, $limit]
        );
    }
}
