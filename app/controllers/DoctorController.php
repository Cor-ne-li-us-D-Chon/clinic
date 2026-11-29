<?php
/**
 * Doctor Controller
 */
class DoctorController extends BaseController
{
    private DoctorModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new DoctorModel();
    }

    public function index(): void
    {
        $filters = [
            'search'        => $this->get('search', ''),
            'department_id' => $this->get('department_id', ''),
            'status'        => $this->get('status', ''),
        ];
        $paginator   = $this->model->paginate($this->currentPage(), $this->perPage(), $filters);
        $departments = $this->model->getDepartments();

        $this->view('doctors.index', [
            'pageTitle'   => 'Doctors',
            'breadcrumb'  => ['Doctors' => false],
            'paginator'   => $paginator,
            'filters'     => $filters,
            'departments' => $departments,
        ]);
    }

    public function create(): void
    {
        $this->view('doctors.create', [
            'pageTitle'   => 'Add Doctor',
            'breadcrumb'  => ['Doctors' => url('doctors'), 'Add Doctor' => false],
            'departments' => $this->model->getDepartments(),
        ]);
    }

    public function store(): void
    {
        Csrf::validate();
        $this->validate([
            'name'             => 'required|min_length:2|max_length:100',
            'phone'            => 'required|phone',
            'gender'           => 'required|in:male,female,other',
            'specialization'   => 'required|min_length:2',
            'consultation_fee' => 'required|numeric',
            'status'           => 'required|in:active,inactive,on_leave',
        ]);

        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $uploader = new FileUpload(ALLOWED_IMAGES);
            $photo    = $uploader->upload($_FILES['photo'], 'doctors', 'doctor');
            if ($uploader->hasErrors()) {
                Flash::error(implode(' ', $uploader->getErrors()));
                $this->back(); return;
            }
        }

        $id = $this->model->create(array_merge($this->collectFields(), [
            'doctor_id' => $this->model->generateDoctorId(),
            'photo'     => $photo,
        ]));

        Audit::created('doctors', $id, ['name' => $this->post('name')]);
        Flash::success('Doctor added successfully.');
        $this->redirect(url('doctors/' . $id));
    }

    public function show(string $id): void
    {
        $doctor = $this->findOrAbort((int)$id);
        $schedule = $this->model->getSchedule((int)$id);

        $this->view('doctors.show', [
            'pageTitle'  => $doctor['name'],
            'breadcrumb' => ['Doctors' => url('doctors'), $doctor['name'] => false],
            'doctor'     => $doctor,
            'schedule'   => $schedule,
            'apptCount'  => $this->model->getAppointmentCount((int)$id),
        ]);
    }

    public function edit(string $id): void
    {
        $doctor = $this->findOrAbort((int)$id);
        $this->view('doctors.edit', [
            'pageTitle'   => 'Edit Doctor',
            'breadcrumb'  => ['Doctors' => url('doctors'), $doctor['name'] => url('doctors/'.$id), 'Edit' => false],
            'doctor'      => $doctor,
            'departments' => $this->model->getDepartments(),
        ]);
    }

    public function update(string $id): void
    {
        Csrf::validate();
        $doctorId = (int)$id;
        $doctor   = $this->findOrAbort($doctorId);

        $this->validate([
            'name'             => 'required|min_length:2|max_length:100',
            'phone'            => 'required|phone',
            'gender'           => 'required|in:male,female,other',
            'specialization'   => 'required|min_length:2',
            'consultation_fee' => 'required|numeric',
            'status'           => 'required|in:active,inactive,on_leave',
        ]);

        $photo = $doctor['photo'];
        if (!empty($_FILES['photo']['name'])) {
            $uploader = new FileUpload(ALLOWED_IMAGES);
            $newPhoto = $uploader->upload($_FILES['photo'], 'doctors', 'doctor');
            if ($uploader->hasErrors()) {
                Flash::error(implode(' ', $uploader->getErrors()));
                $this->back(); return;
            }
            if ($photo) (new FileUpload())->delete($photo);
            $photo = $newPhoto;
        }

        $this->model->update($doctorId, array_merge($this->collectFields(), ['photo' => $photo]));
        Audit::updated('doctors', $doctorId, ['name' => $doctor['name']], ['name' => $this->post('name')]);
        Flash::success('Doctor updated successfully.');
        $this->redirect(url('doctors/' . $doctorId));
    }

    public function destroy(string $id): void
    {
        Csrf::validate();
        $doctor = $this->findOrAbort((int)$id);
        $this->model->delete((int)$id);
        Audit::deleted('doctors', (int)$id, ['name' => $doctor['name']]);
        Flash::success("Doctor '{$doctor['name']}' deleted.");
        if ($this->isAjax()) { $this->json(['success' => true]); return; }
        $this->redirect(url('doctors'));
    }

    public function schedule(string $id): void
    {
        $doctor   = $this->findOrAbort((int)$id);
        $schedule = $this->model->getSchedule((int)$id);

        $this->view('doctors.schedule', [
            'pageTitle'  => 'Schedule — ' . $doctor['name'],
            'breadcrumb' => ['Doctors' => url('doctors'), $doctor['name'] => url('doctors/'.$id), 'Schedule' => false],
            'doctor'     => $doctor,
            'schedule'   => $schedule,
        ]);
    }

    public function saveSchedule(string $id): void
    {
        Csrf::validate();
        $doctor    = $this->findOrAbort((int)$id);
        $schedules = $this->post('schedules', []);

        $this->model->saveSchedule((int)$id, is_array($schedules) ? $schedules : []);
        Audit::log('schedule_updated', 'doctors', (int)$id);
        Flash::success('Schedule updated successfully.');
        $this->redirect(url('doctors/' . $id . '/schedule'));
    }

    private function findOrAbort(int $id): array
    {
        $doctor = $this->model->findWithDepartment($id);
        if (!$doctor) {
            Flash::error('Doctor not found.');
            $this->redirect(url('doctors'));
            exit;
        }
        return $doctor;
    }

    private function collectFields(): array
    {
        $fields = [
            'user_id','department_id','name','email','phone','gender','date_of_birth',
            'specialization','qualification','experience_years','bio','consultation_fee','address','status',
        ];
        $data = [];
        foreach ($fields as $f) {
            $val = $this->post($f);
            $data[$f] = ($val !== null && $val !== '') ? $val : null;
        }
        return $data;
    }
}
