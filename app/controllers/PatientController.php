<?php
/**
 * Patient Controller — Full CRUD, search, export, patient card
 */
class PatientController extends BaseController
{
    private PatientModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new PatientModel();
    }

    // ─── List ──────────────────────────────────────────────────────────────
    public function index(): void
    {
        $filters = [
            'search'      => $this->get('search', ''),
            'gender'      => $this->get('gender', ''),
            'status'      => $this->get('status', ''),
            'blood_group' => $this->get('blood_group', ''),
        ];

        $paginator = $this->model->paginate($this->currentPage(), $this->perPage(), $filters);

        $this->view('patients.index', [
            'pageTitle'  => 'Patients',
            'breadcrumb' => ['Patients' => false],
            'paginator'  => $paginator,
            'filters'    => $filters,
        ]);
    }

    // ─── Create Form ───────────────────────────────────────────────────────
    public function create(): void
    {
        $this->view('patients.create', [
            'pageTitle'  => 'Register Patient',
            'breadcrumb' => ['Patients' => url('patients'), 'Register' => false],
        ]);
    }

    // ─── Store ─────────────────────────────────────────────────────────────
    public function store(): void
    {
        Csrf::validate();

        $data = $this->validate([
            'name'          => 'required|min_length:2|max_length:100',
            'phone'         => 'required|phone',
            'gender'        => 'required|in:male,female,other',
            'date_of_birth' => 'required|date',
            'status'        => 'required|in:active,inactive,deceased',
        ]);

        // Duplicate check
        if ($this->model->isDuplicate($data['phone'], $data['name'])) {
            Flash::warning('A patient with this name or phone number may already exist. Please verify.');
        }

        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $uploader = new FileUpload(ALLOWED_IMAGES);
            $photo    = $uploader->upload($_FILES['photo'], 'patients', 'patient');
            if ($uploader->hasErrors()) {
                Flash::error(implode(' ', $uploader->getErrors()));
                $this->back();
                return;
            }
        }

        $id = $this->model->create(array_merge($this->collectFields(), [
            'patient_id'    => $this->model->generatePatientId(),
            'photo'         => $photo,
            'registered_by' => $this->authId(),
        ]));

        Audit::created('patients', $id, ['name' => $data['name']]);
        Flash::success("Patient '{$data['name']}' registered successfully.");
        $this->redirect(url('patients/' . $id));
    }

    // ─── Show ──────────────────────────────────────────────────────────────
    public function show(string $id): void
    {
        $patient = $this->findOrAbort((int)$id);

        $this->view('patients.show', [
            'pageTitle'      => $patient['name'],
            'breadcrumb'     => ['Patients' => url('patients'), $patient['name'] => false],
            'patient'        => $patient,
            'appointments'   => $this->model->getAppointments((int)$id),
            'medicalRecords' => $this->model->getMedicalRecords((int)$id),
            'invoices'       => $this->model->getInvoices((int)$id),
        ]);
    }

    // ─── Edit Form ─────────────────────────────────────────────────────────
    public function edit(string $id): void
    {
        $patient = $this->findOrAbort((int)$id);

        $this->view('patients.edit', [
            'pageTitle'  => 'Edit Patient',
            'breadcrumb' => ['Patients' => url('patients'), $patient['name'] => url('patients/'.$id), 'Edit' => false],
            'patient'    => $patient,
        ]);
    }

    // ─── Update ────────────────────────────────────────────────────────────
    public function update(string $id): void
    {
        Csrf::validate();
        $patientId = (int)$id;
        $patient   = $this->findOrAbort($patientId);

        $this->validate([
            'name'          => 'required|min_length:2|max_length:100',
            'phone'         => 'required|phone',
            'gender'        => 'required|in:male,female,other',
            'date_of_birth' => 'required|date',
            'status'        => 'required|in:active,inactive,deceased',
        ]);

        $photo = $patient['photo'];
        if (!empty($_FILES['photo']['name'])) {
            $uploader = new FileUpload(ALLOWED_IMAGES);
            $newPhoto = $uploader->upload($_FILES['photo'], 'patients', 'patient');
            if ($uploader->hasErrors()) {
                Flash::error(implode(' ', $uploader->getErrors()));
                $this->back();
                return;
            }
            if ($photo) (new FileUpload())->delete($photo);
            $photo = $newPhoto;
        }

        $this->model->update($patientId, array_merge($this->collectFields(), ['photo' => $photo]));

        Audit::updated('patients', $patientId, ['name' => $patient['name']], ['name' => $this->post('name')]);
        Flash::success('Patient updated successfully.');
        $this->redirect(url('patients/' . $patientId));
    }

    // ─── Delete ────────────────────────────────────────────────────────────
    public function destroy(string $id): void
    {
        Csrf::validate();
        $patient = $this->findOrAbort((int)$id);
        $this->model->delete((int)$id);

        Audit::deleted('patients', (int)$id, ['name' => $patient['name']]);
        Flash::success("Patient '{$patient['name']}' deleted.");

        if ($this->isAjax()) { $this->json(['success' => true]); return; }
        $this->redirect(url('patients'));
    }

    // ─── AJAX Search ───────────────────────────────────────────────────────
    public function search(): void
    {
        $term    = $this->get('q', '');
        $results = $term ? $this->model->search($term) : [];

        $this->json(array_map(fn($p) => [
            'id'            => $p['id'],
            'patient_id'    => $p['patient_id'],
            'name'          => $p['name'],
            'phone'         => $p['phone'],
            'gender'        => $p['gender'],
            'age'           => calculateAge($p['date_of_birth']),
            'blood_group'   => $p['blood_group'] ?? '',
        ], $results));
    }

    // ─── Patient Card (print) ──────────────────────────────────────────────
    public function card(string $id): void
    {
        $patient = $this->findOrAbort((int)$id);
        $this->view('patients.card', [
            'pageTitle' => 'Patient Card — ' . $patient['name'],
            'patient'   => $patient,
        ], 'print');
    }

    // ─── Export PDF ────────────────────────────────────────────────────────
    public function exportPdf(): void
    {
        $filters   = ['search' => $this->get('search',''), 'status' => $this->get('status','')];
        $patients  = $this->model->paginate(1, 1000, $filters)['data'];
        $this->view('patients.export_pdf', ['patients' => $patients, 'pageTitle' => 'Patients Export'], 'print');
    }

    // ─── Export Excel (CSV) ────────────────────────────────────────────────
    public function exportExcel(): void
    {
        $filters  = ['search' => $this->get('search',''), 'status' => $this->get('status','')];
        $patients = $this->model->paginate(1, 10000, $filters)['data'];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="patients_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID','Patient ID','Name','Phone','Gender','DOB','Blood Group','City','Status','Registered']);
        foreach ($patients as $p) {
            fputcsv($out, [
                $p['id'], $p['patient_id'], $p['name'], $p['phone'],
                $p['gender'], $p['date_of_birth'], $p['blood_group'] ?? '',
                $p['city'] ?? '', $p['status'], $p['created_at'],
            ]);
        }
        fclose($out);
        exit;
    }

    // ─── Private Helpers ───────────────────────────────────────────────────

    private function findOrAbort(int $id): array
    {
        $patient = $this->model->find($id);
        if (!$patient) {
            Flash::error('Patient not found.');
            $this->redirect(url('patients'));
            exit;
        }
        return $patient;
    }

    /** Collect all patient form fields */
    private function collectFields(): array
    {
        $fields = [
            'name','email','phone','phone_alt','gender','date_of_birth','blood_group',
            'address','city','province','nationality','national_id','marital_status',
            'occupation','allergies','chronic_diseases',
            'emergency_contact_name','emergency_contact_phone','emergency_contact_relation',
            'insurance_provider','insurance_number','notes','status',
        ];
        $data = [];
        foreach ($fields as $f) {
            $val = $this->post($f);
            if ($val !== null && $val !== '') {
                $data[$f] = $val;
            } elseif ($val === '') {
                $data[$f] = null;
            }
        }
        return $data;
    }
}
