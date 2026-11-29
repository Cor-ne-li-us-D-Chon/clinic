<?php
/**
 * Medical Record Model
 */
class MedicalRecordModel extends BaseModel
{
    protected string $table      = 'medical_records';
    protected bool   $softDeletes = true;
    protected array  $fillable   = [
        'record_no','patient_id','doctor_id','appointment_id','visit_date',
        'chief_complaint','symptoms','diagnosis','diagnosis_code','treatment',
        'clinical_notes','vital_signs','follow_up_date','follow_up_notes',
        'is_confidential','created_by',
    ];

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['mr.deleted_at IS NULL'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $t = '%' . $filters['search'] . '%';
            $conditions[] = '(p.name LIKE ? OR mr.record_no LIKE ? OR mr.diagnosis LIKE ?)';
            array_push($bindings, $t, $t, $t);
        }
        if (!empty($filters['patient_id'])) {
            $conditions[] = 'mr.patient_id = ?';
            $bindings[]   = $filters['patient_id'];
        }
        if (!empty($filters['doctor_id'])) {
            $conditions[] = 'mr.doctor_id = ?';
            $bindings[]   = $filters['doctor_id'];
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT mr.*, p.name AS patient_name, p.patient_id AS patient_code,
                    d.name AS doctor_name
             FROM medical_records mr
             LEFT JOIN patients p ON mr.patient_id = p.id
             LEFT JOIN doctors d ON mr.doctor_id = d.id
             {$where} ORDER BY mr.visit_date DESC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM medical_records mr
             LEFT JOIN patients p ON mr.patient_id = p.id
             {$where}", $bindings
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
            "SELECT mr.*, p.name AS patient_name, p.patient_id AS patient_code,
                    p.date_of_birth AS patient_dob, p.gender AS patient_gender,
                    p.blood_group, p.allergies,
                    d.name AS doctor_name, d.specialization
             FROM medical_records mr
             LEFT JOIN patients p ON mr.patient_id = p.id
             LEFT JOIN doctors d ON mr.doctor_id = d.id
             WHERE mr.id = ? AND mr.deleted_at IS NULL",
            [$id]
        );
    }

    public function generateRecordNo(): string
    {
        $prefix = 'REC-' . date('Ymd') . '-';
        $last   = Database::selectOne(
            "SELECT record_no FROM medical_records WHERE record_no LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        $seq = $last ? ((int)substr($last['record_no'], -4) + 1) : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function getPrescriptions(int $recordId): array
    {
        return Database::select(
            "SELECT pr.*, GROUP_CONCAT(m.name SEPARATOR ', ') AS medicines
             FROM prescriptions pr
             LEFT JOIN prescription_items pi ON pi.prescription_id = pr.id
             LEFT JOIN medicines m ON pi.medicine_id = m.id
             WHERE pr.record_id = ?
             GROUP BY pr.id",
            [$recordId]
        );
    }

    public function byPatient(int $patientId): array
    {
        return Database::select(
            "SELECT mr.*, d.name AS doctor_name FROM medical_records mr
             LEFT JOIN doctors d ON mr.doctor_id = d.id
             WHERE mr.patient_id = ? AND mr.deleted_at IS NULL
             ORDER BY mr.visit_date DESC",
            [$patientId]
        );
    }

    public function getDoctors(): array
    {
        return Database::select(
            "SELECT id, name, specialization FROM doctors WHERE status='active' AND deleted_at IS NULL ORDER BY name"
        );
    }
}
