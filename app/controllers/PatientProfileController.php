<?php
/**
 * Patient Profile Controller
 * Portal-side profile management: view, update personal info,
 * change password, update avatar.
 */
class PatientProfileController extends BaseController
{
    private PatientAccountModel $accountModel;

    public function __construct()
    {
        parent::__construct();
        $this->accountModel = new PatientAccountModel();
    }

    private function account(): array { return Session::get('portal_patient'); }
    private function accountId(): int { return (int) $this->account()['id']; }
    private function patientId(): int { return (int) $this->account()['patient_record_id']; }

    // ─── Show ──────────────────────────────────────────────────────────────

    public function show(): void
    {
        $account = $this->accountModel->findWithPatient($this->accountId());

        $this->view('portal.profile', [
            'pageTitle' => 'My Profile',
            'account'   => $account,
        ], 'portal');
    }

    // ─── Update personal info ──────────────────────────────────────────────

    public function update(): void
    {
        Csrf::validate();

        $data = $this->validate([
            'phone'     => 'required|phone',
            'phone_alt' => 'nullable',
            'address'   => 'nullable',
            'city'      => 'nullable',
            'province'  => 'nullable',
            'occupation'=> 'nullable',
        ]);

        Database::update(
            "UPDATE patients
             SET phone = ?, phone_alt = ?, address = ?,
                 city = ?, province = ?, occupation = ?, updated_at = NOW()
             WHERE id = ?",
            [
                $data['phone'],
                $this->post('phone_alt') ?: null,
                $this->post('address')   ?: null,
                $this->post('city')      ?: null,
                $this->post('province')  ?: null,
                $this->post('occupation') ?: null,
                $this->patientId(),
            ]
        );

        // Refresh session
        $fresh = $this->accountModel->findWithPatient($this->accountId());
        Session::set('portal_patient', $fresh);

        Audit::log('portal_profile_updated', 'patients', $this->patientId());
        Flash::success('Profile updated successfully.');
        $this->redirect(BASE_URL . '/portal/profile');
    }

    // ─── Change password ───────────────────────────────────────────────────

    public function changePassword(): void
    {
        Csrf::validate();

        $current  = $this->post('current_password', '');
        $new      = $this->post('new_password', '');
        $confirm  = $this->post('new_password_confirmation', '');

        $account = $this->accountModel->find($this->accountId());

        if (!verifyPassword($current, $account['password'])) {
            Flash::error('Current password is incorrect.');
            $this->redirect(BASE_URL . '/portal/profile#change-password');
            return;
        }

        $v = Validator::make(
            ['new_password' => $new, 'new_password_confirmation' => $confirm],
            [
                'new_password'              => 'required|min_length:8|strong_password|confirmed',
                'new_password_confirmation' => 'required',
            ]
        );

        if ($v->fails()) {
            foreach ($v->errors() as $err) { Flash::error($err); }
            $this->redirect(BASE_URL . '/portal/profile#change-password');
            return;
        }

        $this->accountModel->updatePassword($this->accountId(), hashPassword($new));
        Audit::log('portal_password_changed', 'patient_accounts', $this->accountId());
        Flash::success('Password changed successfully.');
        $this->redirect(BASE_URL . '/portal/profile');
    }

    // ─── Update avatar ─────────────────────────────────────────────────────

    public function updateAvatar(): void
    {
        Csrf::validate();

        if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            Flash::error('Please select a photo to upload.');
            $this->redirect(BASE_URL . '/portal/profile');
            return;
        }

        $file = $_FILES['avatar'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ALLOWED_IMAGES)) {
            Flash::error('Only JPG, PNG, GIF, or WebP images are allowed.');
            $this->redirect(BASE_URL . '/portal/profile');
            return;
        }

        if ($file['size'] > MAX_UPLOAD_SIZE) {
            Flash::error('Photo must be smaller than 5 MB.');
            $this->redirect(BASE_URL . '/portal/profile');
            return;
        }

        $filename = 'patient_' . uniqid() . '.' . $ext;
        $dest     = UPLOAD_PATH . '/patients/' . $filename;

        if (!is_dir(UPLOAD_PATH . '/patients')) {
            mkdir(UPLOAD_PATH . '/patients', 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Flash::error('Failed to save photo. Please try again.');
            $this->redirect(BASE_URL . '/portal/profile');
            return;
        }

        // Delete old photo
        $current = $this->accountModel->find($this->accountId());
        $oldPhoto = Database::selectOne(
            "SELECT photo FROM patients WHERE id = ?", [$this->patientId()]
        )['photo'] ?? null;

        if ($oldPhoto && file_exists(UPLOAD_PATH . '/' . $oldPhoto)) {
            @unlink(UPLOAD_PATH . '/' . $oldPhoto);
        }

        Database::update(
            "UPDATE patients SET photo = ?, updated_at = NOW() WHERE id = ?",
            ['patients/' . $filename, $this->patientId()]
        );

        // Refresh session
        $fresh = $this->accountModel->findWithPatient($this->accountId());
        Session::set('portal_patient', $fresh);

        Flash::success('Profile photo updated.');
        $this->redirect(BASE_URL . '/portal/profile');
    }

    // ─── Medical records (read-only) ───────────────────────────────────────

    public function medicalRecords(): void
    {
        $page   = $this->currentPage();
        $offset = ($page - 1) * 10;

        $rows = Database::select(
            "SELECT mr.*, d.name AS doctor_name, d.specialization,
                    dep.name AS department_name
             FROM medical_records mr
             JOIN doctors d ON mr.doctor_id = d.id
             LEFT JOIN departments dep ON d.department_id = dep.id
             WHERE mr.patient_id = ? AND mr.deleted_at IS NULL AND mr.is_confidential = 0
             ORDER BY mr.visit_date DESC
             LIMIT 10 OFFSET ?",
            [$this->patientId(), $offset]
        );

        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM medical_records
             WHERE patient_id = ? AND deleted_at IS NULL AND is_confidential = 0",
            [$this->patientId()]
        )['cnt'] ?? 0);

        $paginator = [
            'data' => $rows, 'total' => $total, 'per_page' => 10,
            'current_page' => $page,
            'last_page' => max(1, (int)ceil($total / 10)),
            'from' => $total > 0 ? $offset + 1 : 0,
            'to'   => min($offset + 10, $total),
        ];

        $this->view('portal.records', [
            'pageTitle' => 'My Medical Records',
            'paginator' => $paginator,
            'account'   => $this->account(),
        ], 'portal');
    }

    public function showRecord(string $id): void
    {
        $record = Database::selectOne(
            "SELECT mr.*, d.name AS doctor_name, d.specialization,
                    dep.name AS department_name,
                    a.reference_no AS appt_reference
             FROM medical_records mr
             JOIN doctors d ON mr.doctor_id = d.id
             LEFT JOIN departments dep ON d.department_id = dep.id
             LEFT JOIN appointments a ON mr.appointment_id = a.id
             WHERE mr.id = ? AND mr.patient_id = ?
               AND mr.deleted_at IS NULL AND mr.is_confidential = 0",
            [(int)$id, $this->patientId()]
        );

        if (!$record) {
            Flash::error('Record not found.');
            $this->redirect(BASE_URL . '/portal/records');
            return;
        }

        // Prescriptions for this record
        $prescriptions = Database::select(
            "SELECT pr.*, pi.dosage, pi.quantity, pi.instructions,
                    m.name AS medicine_name, m.dosage_form, m.strength
             FROM prescriptions pr
             JOIN prescription_items pi ON pi.prescription_id = pr.id
             JOIN medicines m ON pi.medicine_id = m.id
             WHERE pr.record_id = ?
             ORDER BY pr.prescribed_date DESC",
            [$record['id']]
        );

        $this->view('portal.record_show', [
            'pageTitle'     => 'Record — ' . $record['record_no'],
            'record'        => $record,
            'prescriptions' => $prescriptions,
            'account'       => $this->account(),
        ], 'portal');
    }

    // ─── Notifications ─────────────────────────────────────────────────────

    public function notifications(): void
    {
        $page   = $this->currentPage();
        $offset = ($page - 1) * 15;
        $accountId = $this->accountId();

        $rows = Database::select(
            "SELECT * FROM patient_notifications
             WHERE account_id = ?
             ORDER BY created_at DESC
             LIMIT 15 OFFSET ?",
            [$accountId, $offset]
        );

        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM patient_notifications WHERE account_id = ?",
            [$accountId]
        )['cnt'] ?? 0);

        $paginator = [
            'data' => $rows, 'total' => $total, 'per_page' => 15,
            'current_page' => $page,
            'last_page' => max(1, (int)ceil($total / 15)),
            'from' => $total > 0 ? $offset + 1 : 0,
            'to'   => min($offset + 15, $total),
        ];

        // Mark all read on page view
        $this->accountModel->markAllNotificationsRead($accountId);

        $this->view('portal.notifications', [
            'pageTitle' => 'Notifications',
            'paginator' => $paginator,
            'account'   => $this->account(),
        ], 'portal');
    }

    public function markNotificationRead(string $id): void
    {
        Csrf::validate();
        $this->accountModel->markNotificationRead((int)$id, $this->accountId());
        $this->redirect(BASE_URL . '/portal/notifications');
    }
}
