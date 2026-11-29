<?php
/**
 * Appointment Model
 */
class AppointmentModel extends BaseModel
{
    protected string $table      = 'appointments';
    protected bool   $softDeletes = true;
    protected array  $fillable   = [
        'reference_no','patient_id','doctor_id','department_id','appointment_date',
        'appointment_time','duration_minutes','type','status','reason','notes',
        'rejection_reason','cancellation_reason','booked_by','approved_by','approved_at',
        'completed_at','is_paid','reminder_sent',
    ];

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['a.deleted_at IS NULL'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $t = '%' . $filters['search'] . '%';
            $conditions[] = '(p.name LIKE ? OR a.reference_no LIKE ? OR d.name LIKE ?)';
            array_push($bindings, $t, $t, $t);
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'a.status = ?';
            $bindings[]   = $filters['status'];
        }
        if (!empty($filters['doctor_id'])) {
            $conditions[] = 'a.doctor_id = ?';
            $bindings[]   = $filters['doctor_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'a.appointment_date >= ?';
            $bindings[]   = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'a.appointment_date <= ?';
            $bindings[]   = $filters['date_to'];
        }
        if (!empty($filters['type'])) {
            $conditions[] = 'a.type = ?';
            $bindings[]   = $filters['type'];
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT a.*, p.name AS patient_name, p.phone AS patient_phone, p.patient_id AS patient_code,
                    d.name AS doctor_name, dep.name AS department_name
             FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             {$where} ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN doctors d ON a.doctor_id = d.id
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
            "SELECT a.*, p.name AS patient_name, p.phone AS patient_phone, p.patient_id AS patient_code,
                    p.date_of_birth AS patient_dob, p.gender AS patient_gender,
                    d.name AS doctor_name, d.specialization, d.consultation_fee,
                    dep.name AS department_name,
                    u.name AS booked_by_name
             FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             LEFT JOIN users u ON a.booked_by = u.id
             WHERE a.id = ? AND a.deleted_at IS NULL",
            [$id]
        );
    }

    public function generateReference(): string
    {
        $prefix = 'APT-' . date('Ymd') . '-';
        $last   = Database::selectOne(
            "SELECT reference_no FROM appointments WHERE reference_no LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        $seq = $last ? ((int)substr($last['reference_no'], -4) + 1) : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function hasConflict(int $doctorId, string $date, string $time, int $ignoreId = 0): bool
    {
        // Normalise to H:i:s so "08:00" and "08:00:00" both match
        $normalised = date('H:i:s', strtotime($time));
        $sql  = "SELECT COUNT(*) AS c FROM appointments
                 WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
                 AND status NOT IN ('cancelled','rejected') AND deleted_at IS NULL";
        $args = [$doctorId, $date, $normalised];
        if ($ignoreId > 0) { $sql .= " AND id != ?"; $args[] = $ignoreId; }
        return (int)(Database::selectOne($sql, $args)['c'] ?? 0) > 0;
    }

    public function getCalendarEvents(string $start, string $end): array
    {
        return Database::select(
            "SELECT a.id, a.reference_no, a.appointment_date, a.appointment_time,
                    a.status, a.type, p.name AS patient_name, d.name AS doctor_name
             FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             WHERE a.appointment_date BETWEEN ? AND ? AND a.deleted_at IS NULL
             ORDER BY a.appointment_date, a.appointment_time",
            [$start, $end]
        );
    }

    public function getTodayQueue(): array
    {
        return Database::select(
            "SELECT a.*, p.name AS patient_name, p.phone AS patient_phone,
                    d.name AS doctor_name, dep.name AS department_name
             FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             WHERE DATE(a.appointment_date) = CURDATE()
             AND a.status IN ('approved','pending') AND a.deleted_at IS NULL
             ORDER BY a.appointment_time",
            []
        );
    }

    public function getDoctors(): array
    {
        return Database::select(
            "SELECT id, name, specialization, consultation_fee FROM doctors
             WHERE status = 'active' AND deleted_at IS NULL ORDER BY name"
        );
    }

    public function getDepartments(): array
    {
        return Database::select("SELECT * FROM departments WHERE status='active' ORDER BY name");
    }
}
