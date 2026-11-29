<?php
/**
 * Patient Appointment Controller
 * Portal-side appointment booking, listing, detail view, and cancellation.
 */
class PatientAppointmentController extends BaseController
{
    private PatientAccountModel $accountModel;
    private AppointmentModel    $apptModel;

    public function __construct()
    {
        parent::__construct();
        $this->accountModel = new PatientAccountModel();
        $this->apptModel    = new AppointmentModel();
    }

    private function account(): array  { return Session::get('portal_patient'); }
    private function patientId(): int  { return (int) $this->account()['patient_record_id']; }
    private function accountId(): int  { return (int) $this->account()['id']; }

    // ─── List ──────────────────────────────────────────────────────────────

    public function index(): void
    {
        $status = $this->get('status', '');
        $page   = $this->currentPage();

        $conditions = ['a.patient_id = ?', 'a.deleted_at IS NULL'];
        $bindings   = [$this->patientId()];

        if ($status) {
            $conditions[] = 'a.status = ?';
            $bindings[]   = $status;
        }

        $where  = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * 10;

        $rows = Database::select(
            "SELECT a.*, 
                    COALESCE(d.name, '(Doctor removed)') AS doctor_name,
                    d.photo AS doctor_photo,
                    d.specialization,
                    dep.name AS department_name
             FROM appointments a
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             {$where}
             ORDER BY a.appointment_date DESC, a.appointment_time DESC
             LIMIT 10 OFFSET ?",
            array_merge($bindings, [$offset])
        );

        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM appointments a {$where}", $bindings
        )['cnt'] ?? 0);

        $paginator = [
            'data' => $rows, 'total' => $total, 'per_page' => 10,
            'current_page' => $page,
            'last_page' => max(1, (int)ceil($total / 10)),
            'from' => $total > 0 ? $offset + 1 : 0,
            'to'   => min($offset + 10, $total),
        ];

        $this->view('portal.appointments.index', [
            'pageTitle' => 'My Appointments',
            'paginator' => $paginator,
            'status'    => $status,
            'account'   => $this->account(),
        ], 'portal');
    }

    // ─── Show ──────────────────────────────────────────────────────────────

    public function show(string $id): void
    {
        $appt = $this->findOwnOrAbort((int)$id);

        $this->view('portal.appointments.show', [
            'pageTitle'   => 'Appointment — ' . $appt['reference_no'],
            'appointment' => $appt,
            'account'     => $this->account(),
        ], 'portal');
    }

    // ─── Book — step 1: choose department & doctor ─────────────────────────

    public function create(): void
    {
        $departments = Database::select(
            "SELECT d.*, COUNT(doc.id) AS doctor_count
             FROM departments d
             LEFT JOIN doctors doc ON doc.department_id = d.id
               AND doc.status = 'active' AND doc.deleted_at IS NULL
             WHERE d.status = 'active' AND d.deleted_at IS NULL
             GROUP BY d.id
             ORDER BY d.name"
        );

        $preDoctor = null;
        if ($did = $this->get('doctor_id')) {
            $preDoctor = Database::selectOne(
                "SELECT d.*, dep.name AS department_name
                 FROM doctors d LEFT JOIN departments dep ON d.department_id = dep.id
                 WHERE d.id = ? AND d.status = 'active' AND d.deleted_at IS NULL",
                [(int)$did]
            );
        }

        $this->view('portal.appointments.book', [
            'pageTitle'   => 'Book an Appointment',
            'departments' => $departments,
            'preDoctor'   => $preDoctor,
            'account'     => $this->account(),
        ], 'portal');
    }

    // ─── AJAX: doctors by department ──────────────────────────────────────

    public function doctorsByDepartment(): void
    {
        $deptId = (int)$this->get('department_id', 0);
        if (!$deptId) { $this->json([]); return; }

        $doctors = Database::select(
            "SELECT d.id, d.name, d.photo, d.specialization,
                    d.consultation_fee, d.experience_years, d.bio,
                    dep.name AS department_name,
                    (SELECT COUNT(*) FROM doctor_schedules ds
                     WHERE ds.doctor_id = d.id AND ds.is_available = 1) AS schedule_days
             FROM doctors d
             LEFT JOIN departments dep ON d.department_id = dep.id
             WHERE d.department_id = ? AND d.status = 'active' AND d.deleted_at IS NULL
             ORDER BY d.name",
            [$deptId]
        );
        $this->json($doctors);
    }

    // ─── AJAX: doctor weekly schedule (working days + hours) ──────────────

    public function scheduleInfo(): void
    {
        $doctorId = (int)$this->get('doctor_id', 0);
        if (!$doctorId) {
            $this->json(['schedule' => [], 'working_days' => []]);
            return;
        }

        $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

        $rows = Database::select(
            "SELECT ds.*,
                    COALESCE(
                        (SELECT COUNT(*) FROM appointments a
                         WHERE a.doctor_id = ds.doctor_id
                           AND DAYOFWEEK(a.appointment_date) - 1 = ds.day_of_week
                           AND a.appointment_date >= CURDATE()
                           AND a.status NOT IN ('cancelled','rejected')
                           AND a.deleted_at IS NULL), 0
                    ) AS upcoming_bookings
             FROM doctor_schedules ds
             WHERE ds.doctor_id = ? AND ds.is_available = 1
             ORDER BY ds.day_of_week",
            [$doctorId]
        );

        $schedule     = [];
        $workingDays  = [];   // numeric day-of-week values (0=Sun … 6=Sat)

        foreach ($rows as $row) {
            $dow          = (int)$row['day_of_week'];
            $slotMins     = max(1, (int)$row['slot_minutes']);
            $startTs      = strtotime('2000-01-01 ' . $row['start_time']);
            $endTs        = strtotime('2000-01-01 ' . $row['end_time']);
            $totalSlots   = (int)(($endTs - $startTs) / ($slotMins * 60));

            $schedule[]   = [
                'day_of_week'  => $dow,
                'day_name'     => $days[$dow],
                'start_time'   => date('h:i A', $startTs),
                'end_time'     => date('h:i A', $endTs),
                'slot_minutes' => $slotMins,
                'total_slots'  => $totalSlots,
                'max_patients' => (int)$row['max_patients'],
            ];
            $workingDays[] = $dow;
        }

        // Next 30 available dates with slot counts
        $availability = [];
        $today        = new DateTime('today');
        $checked      = 0;
        $found        = 0;

        while ($found < 30 && $checked < 90) {
            $dateStr = $today->format('Y-m-d');
            $dow     = (int)$today->format('w');

            if (in_array($dow, $workingDays)) {
                $booked = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS cnt FROM appointments
                     WHERE doctor_id = ? AND appointment_date = ?
                       AND status NOT IN ('cancelled','rejected')
                       AND deleted_at IS NULL",
                    [$doctorId, $dateStr]
                )['cnt'] ?? 0);

                foreach ($rows as $r) {
                    if ((int)$r['day_of_week'] !== $dow) continue;
                    $slotMins   = max(1, (int)$r['slot_minutes']);
                    $startTs    = strtotime('2000-01-01 ' . $r['start_time']);
                    $endTs      = strtotime('2000-01-01 ' . $r['end_time']);
                    $totalSlots = (int)(($endTs - $startTs) / ($slotMins * 60));
                    $available  = max(0, $totalSlots - $booked);

                    $availability[] = [
                        'date'      => $dateStr,
                        'available' => $available,
                        'total'     => $totalSlots,
                        'full'      => $available === 0,
                    ];
                    $found++;
                    break;
                }
            }

            $today->modify('+1 day');
            $checked++;
        }

        $this->json([
            'schedule'     => $schedule,
            'working_days' => $workingDays,
            'availability' => $availability,
        ]);
    }

    // ─── AJAX: available slots for a doctor on a date ────────────────────

    public function slots(): void
    {
        $doctorId = (int)$this->get('doctor_id', 0);
        $date     = $this->get('date', '');

        if (!$doctorId || !$date || !strtotime($date)) {
            $this->json(['slots' => [], 'schedule' => null]);
            return;
        }

        // Reject past dates
        if ($date < date('Y-m-d')) {
            $this->json(['slots' => [], 'message' => 'Cannot book past dates.']);
            return;
        }

        $dayOfWeek = (int)date('w', strtotime($date));
        $schedule  = Database::selectOne(
            "SELECT * FROM doctor_schedules
             WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1",
            [$doctorId, $dayOfWeek]
        );

        if (!$schedule) {
            $this->json(['slots' => [], 'message' => 'Doctor is not available on this day.']);
            return;
        }

        // Booked times — normalise all to H:i:s for reliable comparison
        $booked      = Database::select(
            "SELECT appointment_time FROM appointments
             WHERE doctor_id = ? AND appointment_date = ?
               AND status NOT IN ('cancelled','rejected')
               AND deleted_at IS NULL",
            [$doctorId, $date]
        );
        $bookedTimes = array_map(
            fn($r) => date('H:i:s', strtotime($r['appointment_time'])),
            $booked
        );

        // Generate time slots
        $slots      = [];
        $slotMins   = (int)$schedule['slot_minutes'];
        $current    = strtotime($date . ' ' . $schedule['start_time']);
        $endTime    = strtotime($date . ' ' . $schedule['end_time']);
        $now        = time();

        while ($current + ($slotMins * 60) <= $endTime) {
            $timeStr  = date('H:i:s', $current);
            $label    = date('h:i A', $current);
            $available = !in_array($timeStr, $bookedTimes) && $current > $now;

            $slots[] = [
                'time'      => $timeStr,
                'label'     => $label,
                'available' => $available,
            ];
            $current += $slotMins * 60;
        }

        $this->json(['slots' => $slots, 'schedule' => $schedule]);
    }

    // ─── Store (submit booking) ────────────────────────────────────────────

    public function store(): void
    {
        Csrf::validate();

        $data = $this->validate([
            'doctor_id'        => 'required|exists:doctors,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required',
            'type'             => 'required|in:consultation,follow_up,emergency,routine_checkup,specialist',
        ], [
            'doctor_id.required'        => 'Please select a doctor.',
            'appointment_date.required' => 'Please choose an appointment date.',
            'appointment_time.required' => 'Please select a time slot.',
        ]);

        // Date must be today or future
        if ($data['appointment_date'] < date('Y-m-d')) {
            Flash::error('Appointment date must be today or a future date.');
            $this->redirect(BASE_URL . '/portal/appointments/book');
            return;
        }

        // Slot conflict check — normalise time format first
        $normalizedTime = date('H:i:s', strtotime($data['appointment_time']));
        if ($this->apptModel->hasConflict(
            (int)$data['doctor_id'],
            $data['appointment_date'],
            $normalizedTime
        )) {
            Flash::error('That time slot is no longer available. Please choose another time.');
            $this->redirect(BASE_URL . '/portal/appointments/book?doctor_id=' . (int)$data['doctor_id']);
            return;
        }

        // Prevent patient double-booking same date/time
        $clash = Database::selectOne(
            "SELECT id FROM appointments
             WHERE patient_id = ? AND appointment_date = ?
               AND appointment_time = ?
               AND status NOT IN ('cancelled','rejected') AND deleted_at IS NULL",
            [$this->patientId(), $data['appointment_date'], $normalizedTime]
        );
        if ($clash) {
            Flash::error('You already have an appointment booked at that date and time.');
            $this->redirect(BASE_URL . '/portal/appointments/book?doctor_id=' . (int)$data['doctor_id']);
            return;
        }

        $deptId = $this->post('department_id') ?: null;
        if (!$deptId) {
            $doc = Database::selectOne("SELECT department_id FROM doctors WHERE id = ?", [$data['doctor_id']]);
            $deptId = $doc['department_id'] ?? null;
        }

        $apptId = $this->apptModel->create([
            'reference_no'     => $this->apptModel->generateReference(),
            'patient_id'       => $this->patientId(),
            'doctor_id'        => (int)$data['doctor_id'],
            'department_id'    => $deptId,
            'appointment_date' => $data['appointment_date'],
            'appointment_time' => $normalizedTime,
            'duration_minutes' => 30,
            'type'             => $data['type'],
            'reason'           => $this->post('reason'),
            'notes'            => null,
            'booked_by'        => null,
            'status'           => 'pending',
        ]);

        $appt = $this->apptModel->find($apptId);

        // Notify the patient
        $this->accountModel->notify(
            $this->accountId(),
            'appointment_booked',
            'Appointment Booked',
            'Your appointment (' . ($appt['reference_no'] ?? '') . ') has been submitted and is pending approval.',
            'calendar-check',
            BASE_URL . '/portal/appointments/' . $apptId
        );

        // Notify the doctor's linked staff user (if any)
        $doctor = Database::selectOne(
            "SELECT d.user_id, d.name FROM doctors d WHERE d.id = ?",
            [$data['doctor_id']]
        );
        if ($doctor && $doctor['user_id']) {
            Database::insert(
                "INSERT INTO notifications
                    (user_id, type, title, message, icon, link, created_at)
                 VALUES (?, 'new_appointment', 'New Appointment Request', ?, 'calendar-plus', ?, NOW())",
                [
                    $doctor['user_id'],
                    $this->account()['name'] . ' has booked an appointment with Dr. ' . $doctor['name'] . '.',
                    BASE_URL . '/appointments/' . $apptId,
                ]
            );
        }

        Audit::log('portal_appointment_booked', 'appointments', $apptId, [
            'patient_id' => $this->patientId(),
            'reference'  => $appt['reference_no'] ?? '',
        ]);

        Flash::success('Appointment booked successfully! Reference: ' . ($appt['reference_no'] ?? ''));
        $this->redirect(BASE_URL . '/portal/appointments/' . $apptId);
    }

    // ─── Cancel ────────────────────────────────────────────────────────────

    public function cancel(string $id): void
    {
        Csrf::validate();
        $appt = $this->findOwnOrAbort((int)$id);

        if (!in_array($appt['status'], ['pending', 'approved'])) {
            Flash::error('Only pending or approved appointments can be cancelled.');
            $this->redirect(BASE_URL . '/portal/appointments/' . $id);
            return;
        }

        $reason = trim($this->post('cancellation_reason', 'Cancelled by patient'));

        Database::update(
            "UPDATE appointments
             SET status = 'cancelled', cancellation_reason = ?, updated_at = NOW()
             WHERE id = ?",
            [$reason, (int)$id]
        );

        $this->accountModel->notify(
            $this->accountId(),
            'appointment_cancelled',
            'Appointment Cancelled',
            'Your appointment ' . $appt['reference_no'] . ' has been cancelled.',
            'x-circle',
            BASE_URL . '/portal/appointments/' . $id
        );

        Audit::log('portal_appointment_cancelled', 'appointments', (int)$id, [
            'reference' => $appt['reference_no'],
            'reason'    => $reason,
        ]);

        Flash::success('Appointment cancelled.');
        $this->redirect(BASE_URL . '/portal/appointments');
    }

    // ─── Private helper ────────────────────────────────────────────────────

    private function findOwnOrAbort(int $id): array
    {
        $appt = Database::selectOne(
            "SELECT a.*,
                    COALESCE(d.name, '(Doctor removed)') AS doctor_name,
                    d.photo AS doctor_photo,
                    d.specialization, d.consultation_fee,
                    dep.name AS department_name
             FROM appointments a
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             WHERE a.id = ? AND a.patient_id = ? AND a.deleted_at IS NULL",
            [$id, $this->patientId()]
        );

        if (!$appt) {
            Flash::error('Appointment not found.');
            $this->redirect(BASE_URL . '/portal/appointments');
            exit;
        }

        return $appt;
    }
}
