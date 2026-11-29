<?php
/**
 * Appointment Controller
 */
class AppointmentController extends BaseController
{
    private AppointmentModel $model;
    private DoctorModel      $doctorModel;

    public function __construct()
    {
        parent::__construct();
        $this->model       = new AppointmentModel();
        $this->doctorModel = new DoctorModel();
    }

    public function index(): void
    {
        $filters = [
            'search'    => $this->get('search', ''),
            'status'    => $this->get('status', ''),
            'doctor_id' => $this->get('doctor_id', ''),
            'date_from' => $this->get('date_from', ''),
            'date_to'   => $this->get('date_to', ''),
            'type'      => $this->get('type', ''),
        ];

        // Doctors see only their own appointments
        if ($this->authRole() === 'doctor') {
            $doc = Database::selectOne("SELECT id FROM doctors WHERE user_id = ?", [$this->authId()]);
            if ($doc) $filters['doctor_id'] = $doc['id'];
        }

        $paginator = $this->model->paginate($this->currentPage(), $this->perPage(), $filters);
        $doctors   = $this->model->getDoctors();

        $this->view('appointments.index', [
            'pageTitle'  => 'Appointments',
            'breadcrumb' => ['Appointments' => false],
            'paginator'  => $paginator,
            'filters'    => $filters,
            'doctors'    => $doctors,
        ]);
    }

    public function create(): void
    {
        $patientModel = new PatientModel();
        $prePatient   = null;
        $preDoctor    = null;

        if ($pid = $this->get('patient_id')) {
            $prePatient = $patientModel->find((int)$pid);
        }
        if ($did = $this->get('doctor_id')) {
            $preDoctor = $this->doctorModel->findWithDepartment((int)$did);
        }

        $this->view('appointments.create', [
            'pageTitle'   => 'Book Appointment',
            'breadcrumb'  => ['Appointments' => url('appointments'), 'Book' => false],
            'doctors'     => $this->model->getDoctors(),
            'departments' => $this->model->getDepartments(),
            'prePatient'  => $prePatient,
            'preDoctor'   => $preDoctor,
        ]);
    }

    public function store(): void
    {
        Csrf::validate();

        $data = $this->validate([
            'patient_id'       => 'required|exists:patients,id',
            'doctor_id'        => 'required|exists:doctors,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required',
            'type'             => 'required|in:consultation,follow_up,emergency,routine_checkup,specialist',
        ]);

        // Conflict check
        if ($this->model->hasConflict($data['doctor_id'], $data['appointment_date'], $data['appointment_time'])) {
            Flash::error('This time slot is already booked for the selected doctor. Please choose another time.');
            $this->back();
            return;
        }

        $id = $this->model->create([
            'reference_no'     => $this->model->generateReference(),
            'patient_id'       => $data['patient_id'],
            'doctor_id'        => $data['doctor_id'],
            'department_id'    => $this->post('department_id') ?: null,
            'appointment_date' => $data['appointment_date'],
            'appointment_time' => $data['appointment_time'],
            'duration_minutes' => $this->post('duration_minutes', 30),
            'type'             => $data['type'],
            'reason'           => $this->post('reason'),
            'notes'            => $this->post('notes'),
            'booked_by'        => $this->authId(),
            'status'           => 'pending',
        ]);

        Audit::created('appointments', $id, ['reference_no' => $this->model->find($id)['reference_no'] ?? '']);
        Flash::success('Appointment booked successfully.');
        $this->redirect(url('appointments/' . $id));
    }

    public function show(string $id): void
    {
        $appt = $this->findOrAbort((int)$id);
        $this->view('appointments.show', [
            'pageTitle'   => 'Appointment — ' . $appt['reference_no'],
            'breadcrumb'  => ['Appointments' => url('appointments'), $appt['reference_no'] => false],
            'appointment' => $appt,
        ]);
    }

    public function edit(string $id): void
    {
        $appt = $this->findOrAbort((int)$id);
        $this->view('appointments.edit', [
            'pageTitle'   => 'Edit Appointment',
            'breadcrumb'  => ['Appointments' => url('appointments'), $appt['reference_no'] => url('appointments/'.$id), 'Edit' => false],
            'appointment' => $appt,
            'doctors'     => $this->model->getDoctors(),
            'departments' => $this->model->getDepartments(),
        ]);
    }

    public function update(string $id): void
    {
        Csrf::validate();
        $apptId = (int)$id;
        $appt   = $this->findOrAbort($apptId);

        $data = $this->validate([
            'patient_id'       => 'required|exists:patients,id',
            'doctor_id'        => 'required|exists:doctors,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required',
            'type'             => 'required|in:consultation,follow_up,emergency,routine_checkup,specialist',
        ]);

        if ($this->model->hasConflict($data['doctor_id'], $data['appointment_date'], $data['appointment_time'], $apptId)) {
            Flash::error('This time slot is already booked. Please choose another time.');
            $this->back();
            return;
        }

        $this->model->update($apptId, [
            'patient_id'       => $data['patient_id'],
            'doctor_id'        => $data['doctor_id'],
            'department_id'    => $this->post('department_id') ?: null,
            'appointment_date' => $data['appointment_date'],
            'appointment_time' => $data['appointment_time'],
            'duration_minutes' => $this->post('duration_minutes', 30),
            'type'             => $data['type'],
            'reason'           => $this->post('reason'),
            'notes'            => $this->post('notes'),
        ]);

        Audit::updated('appointments', $apptId);
        Flash::success('Appointment updated.');
        $this->redirect(url('appointments/' . $apptId));
    }

    public function approve(string $id): void
    {
        Csrf::validate();
        $appt = $this->findOrAbort((int)$id);
        if ($appt['status'] !== 'pending') {
            Flash::error('Only pending appointments can be approved.');
            $this->back(); return;
        }
        Database::update(
            "UPDATE appointments SET status='approved', approved_by=?, approved_at=NOW(), updated_at=NOW() WHERE id=?",
            [$this->authId(), (int)$id]
        );
        Audit::log('approved', 'appointments', (int)$id);
        Flash::success('Appointment approved.');
        $this->redirect(url('appointments/' . $id));
    }

    public function reject(string $id): void
    {
        Csrf::validate();
        $reason = $this->post('rejection_reason', '');
        Database::update(
            "UPDATE appointments SET status='rejected', rejection_reason=?, updated_at=NOW() WHERE id=?",
            [$reason, (int)$id]
        );
        Audit::log('rejected', 'appointments', (int)$id);
        Flash::success('Appointment rejected.');
        $this->redirect(url('appointments/' . $id));
    }

    public function cancel(string $id): void
    {
        Csrf::validate();
        $reason = $this->post('cancellation_reason', '');
        Database::update(
            "UPDATE appointments SET status='cancelled', cancellation_reason=?, updated_at=NOW() WHERE id=?",
            [$reason, (int)$id]
        );
        Audit::log('cancelled', 'appointments', (int)$id);
        Flash::success('Appointment cancelled.');
        $this->redirect(url('appointments/' . $id));
    }

    public function complete(string $id): void
    {
        Csrf::validate();
        Database::update(
            "UPDATE appointments SET status='completed', completed_at=NOW(), updated_at=NOW() WHERE id=?",
            [(int)$id]
        );
        Audit::log('completed', 'appointments', (int)$id);
        Flash::success('Appointment marked as completed.');
        $this->redirect(url('appointments/' . $id));
    }

    public function destroy(string $id): void
    {
        if (!$this->hasRole('admin', 'receptionist')) {
            Flash::error('You do not have permission to delete appointments.');
            $this->redirect(url('appointments'));
            return;
        }

        Csrf::validate();

        $appt = $this->findOrAbort((int)$id);

        $this->model->delete((int)$id);
        Audit::deleted('appointments', (int)$id, ['reference_no' => $appt['reference_no']]);
        Flash::success('Appointment ' . $appt['reference_no'] . ' has been deleted.');
        $this->redirect(url('appointments'));
    }

    public function calendar(): void
    {
        $this->view('appointments.calendar', [
            'pageTitle'  => 'Appointment Calendar',
            'breadcrumb' => ['Appointments' => url('appointments'), 'Calendar' => false],
        ]);
    }

    public function queue(): void
    {
        $queue = $this->model->getTodayQueue();
        $this->view('appointments.queue', [
            'pageTitle'  => 'Today\'s Queue',
            'breadcrumb' => ['Appointments' => url('appointments'), 'Queue' => false],
            'queue'      => $queue,
        ]);
    }

    public function slots(): void
    {
        $doctorId = (int)$this->get('doctor_id', 0);
        $date     = $this->get('date', date('Y-m-d'));

        if (!$doctorId || !$date || !strtotime($date)) {
            $this->json([]);
            return;
        }

        $slots = $this->doctorModel->getAvailableSlots($doctorId, $date);
        $this->json($slots);
    }

    private function findOrAbort(int $id): array
    {
        $appt = $this->model->findFull($id);
        if (!$appt) {
            Flash::error('Appointment not found.');
            $this->redirect(url('appointments'));
            exit;
        }
        return $appt;
    }
}
