<?php
/**
 * Medical Record Controller
 */
class MedicalRecordController extends BaseController
{
    private MedicalRecordModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new MedicalRecordModel();
    }

    public function index(): void
    {
        $filters = [
            'search'    => $this->get('search', ''),
            'doctor_id' => $this->get('doctor_id', ''),
        ];
        if ($this->authRole() === 'doctor') {
            $doc = Database::selectOne("SELECT id FROM doctors WHERE user_id = ?", [$this->authId()]);
            if ($doc) $filters['doctor_id'] = $doc['id'];
        }

        $paginator = $this->model->paginate($this->currentPage(), $this->perPage(), $filters);
        $this->view('records.index', [
            'pageTitle'  => 'Medical Records',
            'breadcrumb' => ['Medical Records' => false],
            'paginator'  => $paginator,
            'filters'    => $filters,
        ]);
    }

    public function create(): void
    {
        $patientModel = new PatientModel();
        $prePatient   = null;
        $preDoctor    = null;

        if ($pid = $this->get('patient_id')) $prePatient = $patientModel->find((int)$pid);
        if ($did = $this->get('doctor_id'))  $preDoctor  = (new DoctorModel())->find((int)$did);

        $this->view('records.create', [
            'pageTitle'  => 'New Medical Record',
            'breadcrumb' => ['Medical Records' => url('records'), 'New' => false],
            'doctors'    => $this->model->getDoctors(),
            'prePatient' => $prePatient,
            'preDoctor'  => $preDoctor,
            'apptId'     => $this->get('appointment_id'),
        ]);
    }

    public function store(): void
    {
        Csrf::validate();
        $data = $this->validate([
            'patient_id'  => 'required|exists:patients,id',
            'doctor_id'   => 'required|exists:doctors,id',
            'visit_date'  => 'required|date',
            'diagnosis'   => 'required|min_length:3',
        ]);

        $vitalSigns = null;
        $vitals = $this->post('vitals', []);
        if (!empty(array_filter($vitals))) {
            $vitalSigns = json_encode($vitals);
        }

        $id = $this->model->create([
            'record_no'        => $this->model->generateRecordNo(),
            'patient_id'       => $data['patient_id'],
            'doctor_id'        => $data['doctor_id'],
            'appointment_id'   => $this->post('appointment_id') ?: null,
            'visit_date'       => $data['visit_date'],
            'chief_complaint'  => $this->post('chief_complaint'),
            'symptoms'         => $this->post('symptoms'),
            'diagnosis'        => $data['diagnosis'],
            'diagnosis_code'   => $this->post('diagnosis_code'),
            'treatment'        => $this->post('treatment'),
            'clinical_notes'   => $this->post('clinical_notes'),
            'vital_signs'      => $vitalSigns,
            'follow_up_date'   => $this->post('follow_up_date') ?: null,
            'follow_up_notes'  => $this->post('follow_up_notes'),
            'is_confidential'  => $this->post('is_confidential', 0),
            'created_by'       => $this->authId(),
        ]);

        Audit::created('records', $id);
        Flash::success('Medical record created successfully.');
        $this->redirect(url('records/' . $id));
    }

    public function show(string $id): void
    {
        $record = $this->findOrAbort((int)$id);
        $prescriptions = $this->model->getPrescriptions((int)$id);

        $this->view('records.show', [
            'pageTitle'     => 'Record — ' . $record['record_no'],
            'breadcrumb'    => ['Medical Records' => url('records'), $record['record_no'] => false],
            'record'        => $record,
            'prescriptions' => $prescriptions,
        ]);
    }

    public function edit(string $id): void
    {
        $record = $this->findOrAbort((int)$id);
        $this->view('records.edit', [
            'pageTitle'  => 'Edit Record',
            'breadcrumb' => ['Medical Records' => url('records'), $record['record_no'] => url('records/'.$id), 'Edit' => false],
            'record'     => $record,
            'doctors'    => $this->model->getDoctors(),
        ]);
    }

    public function update(string $id): void
    {
        Csrf::validate();
        $recordId = (int)$id;
        $this->findOrAbort($recordId);

        $data = $this->validate([
            'visit_date' => 'required|date',
            'diagnosis'  => 'required|min_length:3',
        ]);

        $vitals = $this->post('vitals', []);
        $vitalSigns = !empty(array_filter($vitals)) ? json_encode($vitals) : null;

        $this->model->update($recordId, [
            'visit_date'       => $data['visit_date'],
            'chief_complaint'  => $this->post('chief_complaint'),
            'symptoms'         => $this->post('symptoms'),
            'diagnosis'        => $data['diagnosis'],
            'diagnosis_code'   => $this->post('diagnosis_code'),
            'treatment'        => $this->post('treatment'),
            'clinical_notes'   => $this->post('clinical_notes'),
            'vital_signs'      => $vitalSigns,
            'follow_up_date'   => $this->post('follow_up_date') ?: null,
            'follow_up_notes'  => $this->post('follow_up_notes'),
            'is_confidential'  => $this->post('is_confidential', 0),
        ]);

        Audit::updated('records', $recordId);
        Flash::success('Medical record updated.');
        $this->redirect(url('records/' . $recordId));
    }

    public function byPatient(string $id): void
    {
        $patientModel = new PatientModel();
        $patient      = $patientModel->find((int)$id);
        if (!$patient) { Flash::error('Patient not found.'); $this->redirect(url('patients')); return; }

        $records = $this->model->byPatient((int)$id);
        $this->view('records.index', [
            'pageTitle'  => 'Records — ' . $patient['name'],
            'breadcrumb' => ['Patients' => url('patients'), $patient['name'] => url('patients/'.$id), 'Records' => false],
            'paginator'  => [
                'data'         => $records,
                'total'        => count($records),
                'per_page'     => count($records),
                'current_page' => 1,
                'last_page'    => 1,
                'from'         => count($records) > 0 ? 1 : 0,
                'to'           => count($records),
            ],
            'filters'    => ['search' => '', 'doctor_id' => ''],
        ]);
    }

    private function findOrAbort(int $id): array
    {
        $record = $this->model->findFull($id);
        if (!$record) {
            Flash::error('Medical record not found.');
            $this->redirect(url('records'));
            exit;
        }
        return $record;
    }
}
