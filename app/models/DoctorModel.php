<?php
/**
 * Doctor Model
 */
class DoctorModel extends BaseModel
{
    protected string $table      = 'doctors';
    protected bool   $softDeletes = true;
    protected array  $fillable   = [
        'user_id','department_id','doctor_id','name','email','phone','gender',
        'date_of_birth','photo','specialization','qualification','experience_years',
        'bio','consultation_fee','address','status',
    ];

    public function paginate(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $conditions = ['d.deleted_at IS NULL'];
        $bindings   = [];

        if (!empty($filters['search'])) {
            $t = '%' . $filters['search'] . '%';
            $conditions[] = '(d.name LIKE ? OR d.email LIKE ? OR d.doctor_id LIKE ? OR d.specialization LIKE ?)';
            array_push($bindings, $t, $t, $t, $t);
        }
        if (!empty($filters['department_id'])) {
            $conditions[] = 'd.department_id = ?';
            $bindings[]   = $filters['department_id'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'd.status = ?';
            $bindings[]   = $filters['status'];
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            "SELECT d.*, dep.name AS department_name
             FROM doctors d
             LEFT JOIN departments dep ON d.department_id = dep.id
             {$where} ORDER BY d.created_at DESC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM doctors d {$where}", $bindings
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

    public function findWithDepartment(int $id): ?array
    {
        return Database::selectOne(
            "SELECT d.*, dep.name AS department_name
             FROM doctors d LEFT JOIN departments dep ON d.department_id = dep.id
             WHERE d.id = ? AND d.deleted_at IS NULL",
            [$id]
        );
    }

    public function generateDoctorId(): string
    {
        $last = Database::selectOne("SELECT doctor_id FROM doctors ORDER BY id DESC LIMIT 1");
        $seq  = $last ? ((int)substr($last['doctor_id'], 4) + 1) : 1;
        return 'DOC-' . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }

    public function getDepartments(): array
    {
        return Database::select("SELECT * FROM departments WHERE status='active' ORDER BY name");
    }

    public function getSchedule(int $doctorId): array
    {
        return Database::select(
            "SELECT * FROM doctor_schedules WHERE doctor_id = ? ORDER BY day_of_week",
            [$doctorId]
        );
    }

    public function saveSchedule(int $doctorId, array $schedules): void
    {
        Database::delete("DELETE FROM doctor_schedules WHERE doctor_id = ?", [$doctorId]);
        foreach ($schedules as $s) {
            if (empty($s['start_time']) || empty($s['end_time'])) continue;
            Database::insert(
                "INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes, max_patients, is_available)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$doctorId, $s['day_of_week'], $s['start_time'], $s['end_time'],
                 $s['slot_minutes'] ?? 30, $s['max_patients'] ?? 10, $s['is_available'] ?? 1]
            );
        }
    }

    public function getAvailableSlots(int $doctorId, string $date): array
    {
        $ts = strtotime($date);
        if (!$ts) return [];

        $dayOfWeek = (int)date('w', $ts);
        $schedule  = Database::selectOne(
            "SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1",
            [$doctorId, $dayOfWeek]
        );
        if (!$schedule) return [];

        $bookedRows = Database::select(
            "SELECT appointment_time FROM appointments
             WHERE doctor_id = ? AND appointment_date = ?
             AND status NOT IN ('cancelled','rejected') AND deleted_at IS NULL",
            [$doctorId, $date]
        );

        // Normalise booked times to H:i:s for reliable comparison
        $booked = array_map(function($row) {
            return date('H:i:s', strtotime($row['appointment_time']));
        }, $bookedRows);

        $slots = [];
        $start = strtotime($schedule['start_time'], $ts);
        $end   = strtotime($schedule['end_time'],   $ts);
        $step  = max(1, (int)$schedule['slot_minutes']) * 60;

        for ($t = $start; $t < $end; $t += $step) {
            $time    = date('H:i:s', $t);
            $slots[] = [
                'time'      => $time,
                'label'     => date('h:i A', $t),
                'available' => !in_array($time, $booked),
            ];
        }
        return $slots;
    }

    public function getAppointmentCount(int $doctorId): int
    {
        return (int)(Database::selectOne(
            "SELECT COUNT(*) AS c FROM appointments WHERE doctor_id = ? AND deleted_at IS NULL",
            [$doctorId]
        )['c'] ?? 0);
    }
}
