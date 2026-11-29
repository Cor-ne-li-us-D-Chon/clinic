<?php
/**
 * Admin Portal Controller
 * Manages patient portal accounts and clinic announcements from the admin panel.
 */
class AdminPortalController extends BaseController
{
    private PatientAccountModel $accountModel;

    public function __construct()
    {
        parent::__construct();
        $this->accountModel = new PatientAccountModel();
    }

    // ─── Accounts list ─────────────────────────────────────────────────────

    public function index(): void
    {
        // Auto-run migration if portal tables don't exist yet, then redirect
        if (!Database::tableExists('patient_accounts')) {
            $this->runMigration();
            // Redirect so the page reloads with tables already present
            Flash::info('Patient Portal tables created successfully. Ready to use!');
            $this->redirect(url('admin/portal-accounts'));
            return;
        }

        $filters = [
            'search' => $this->get('search', ''),
            'status' => $this->get('status', ''),
        ];

        $paginator = $this->accountModel->paginate($this->currentPage(), $this->perPage(), $filters);

        $pendingCount = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM patient_accounts WHERE status = 'pending'"
        )['cnt'] ?? 0);

        $this->view('admin.portal.accounts', [
            'pageTitle'    => 'Portal Accounts',
            'breadcrumb'   => ['Administration' => null, 'Portal Accounts' => false],
            'paginator'    => $paginator,
            'filters'      => $filters,
            'pendingCount' => $pendingCount,
        ]);
    }

    // ─── Account detail ────────────────────────────────────────────────────

    public function show(string $id): void
    {
        $account = $this->accountModel->findWithPatient((int)$id);
        if (!$account) {
            Flash::error('Portal account not found.');
            $this->redirect(url('admin/portal-accounts'));
            return;
        }

        // Recent appointments via this patient
        $appointments = Database::select(
            "SELECT a.*, d.name AS doctor_name, dep.name AS department_name
             FROM appointments a
             JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             WHERE a.patient_id = ? AND a.deleted_at IS NULL
             ORDER BY a.appointment_date DESC LIMIT 10",
            [$account['patient_id']]
        );

        // Recent portal notifications
        $notifications = Database::select(
            "SELECT * FROM patient_notifications
             WHERE account_id = ? ORDER BY created_at DESC LIMIT 10",
            [$account['id']]
        );

        $this->view('admin.portal.account_show', [
            'pageTitle'     => 'Portal Account — ' . ($account['name'] ?? ''),
            'breadcrumb'    => ['Portal Accounts' => url('admin/portal-accounts'), ($account['name'] ?? 'Detail') => false],
            'account'       => $account,
            'appointments'  => $appointments,
            'notifications' => $notifications,
        ]);
    }

    // ─── Approve ───────────────────────────────────────────────────────────

    public function approve(string $id): void
    {
        Csrf::validate();
        $account = $this->accountModel->find((int)$id);

        if (!$account) {
            Flash::error('Account not found.');
            $this->redirect(url('admin/portal-accounts'));
            return;
        }

        $this->accountModel->approve((int)$id, $this->authId());

        // Notify the patient
        $this->accountModel->notify(
            (int)$id,
            'account_approved',
            'Portal Account Approved',
            'Your patient portal account has been approved. You can now log in at ' . BASE_URL . '/portal/login',
            'check-circle',
            BASE_URL . '/portal/login'
        );

        Audit::log('portal_account_approved', 'patient_accounts', (int)$id, [
            'approved_by' => $this->authId(),
        ]);

        Flash::success('Portal account approved. The patient can now log in.');
        $this->redirect(url('admin/portal-accounts'));
    }

    // ─── Suspend ───────────────────────────────────────────────────────────

    public function suspend(string $id): void
    {
        Csrf::validate();
        $account = $this->accountModel->find((int)$id);

        if (!$account) {
            Flash::error('Account not found.');
            $this->redirect(url('admin/portal-accounts'));
            return;
        }

        $this->accountModel->suspend((int)$id);

        $this->accountModel->notify(
            (int)$id,
            'account_suspended',
            'Portal Account Suspended',
            'Your patient portal account has been suspended. Please contact the clinic for more information.',
            'slash-circle'
        );

        Audit::log('portal_account_suspended', 'patient_accounts', (int)$id);
        Flash::warning('Portal account suspended.');
        $this->redirect(url('admin/portal-accounts'));
    }

    // ─── Activate (unsuspend) ──────────────────────────────────────────────

    public function activate(string $id): void
    {
        Csrf::validate();
        $this->accountModel->activate((int)$id);

        $this->accountModel->notify(
            (int)$id,
            'account_activated',
            'Portal Account Reactivated',
            'Your patient portal account has been reactivated. You can log in again.',
            'check-circle',
            BASE_URL . '/portal/login'
        );

        Audit::log('portal_account_activated', 'patient_accounts', (int)$id);
        Flash::success('Portal account reactivated.');
        $this->redirect(url('admin/portal-accounts'));
    }

    // ─── Delete ────────────────────────────────────────────────────────────

    public function destroy(string $id): void
    {
        Csrf::validate();
        $account = $this->accountModel->find((int)$id);

        if (!$account) {
            Flash::error('Account not found.');
            $this->redirect(url('admin/portal-accounts'));
            return;
        }

        // Hard delete — cascades to patient_notifications via FK
        Database::delete("DELETE FROM patient_accounts WHERE id = ?", [(int)$id]);

        Audit::log('portal_account_deleted', 'patient_accounts', (int)$id);
        Flash::success('Portal account deleted.');
        $this->redirect(url('admin/portal-accounts'));
    }

    // ─── Announcements ─────────────────────────────────────────────────────

    public function announcements(): void
    {
        $items = Database::select(
            "SELECT pa.*, u.name AS created_by_name
             FROM portal_announcements pa
             LEFT JOIN users u ON pa.created_by = u.id
             ORDER BY pa.created_at DESC"
        );

        $this->view('admin.portal.announcements', [
            'pageTitle'  => 'Portal Announcements',
            'breadcrumb' => ['Portal Accounts' => url('admin/portal-accounts'), 'Announcements' => false],
            'items'      => $items,
        ]);
    }

    public function storeAnnouncement(): void
    {
        Csrf::validate();

        $data = $this->validate([
            'title' => 'required|max_length:200',
            'body'  => 'required',
            'type'  => 'required|in:info,warning,success,danger',
        ]);

        $expiresAt  = $this->post('expires_at') ?: null;
        $isPublished = (int)(bool)$this->post('is_published', 1);

        Database::insert(
            "INSERT INTO portal_announcements
                (title, body, type, is_published, published_at, expires_at, created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
            [
                $data['title'],
                $data['body'],
                $data['type'],
                $isPublished,
                $isPublished ? date(DB_DATETIME_FORMAT) : null,
                $expiresAt,
                $this->authId(),
            ]
        );

        Audit::log('portal_announcement_created', 'portal_announcements', null, ['title' => $data['title']]);
        Flash::success('Announcement published to portal.');
        $this->redirect(url('admin/portal-announcements'));
    }

    public function deleteAnnouncement(string $id): void
    {
        Csrf::validate();
        Database::delete("DELETE FROM portal_announcements WHERE id = ?", [(int)$id]);
        Audit::log('portal_announcement_deleted', 'portal_announcements', (int)$id);
        Flash::success('Announcement deleted.');
        $this->redirect(url('admin/portal-announcements'));
    }

    // ─── Auto-migration helper ─────────────────────────────────────────────

    private function runMigration(): void
    {
        $sqlFile = DATABASE_PATH . '/patient_portal_migration.sql';
        if (!file_exists($sqlFile)) {
            Flash::error('Portal migration file not found at: ' . $sqlFile);
            return;
        }

        $lines     = file($sqlFile, FILE_IGNORE_NEW_LINES);
        $statement = '';

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Skip blank lines and full-line comments
            if ($trimmed === '' || strncmp($trimmed, '--', 2) === 0) {
                continue;
            }

            // Skip problematic top-level statements
            if (preg_match('/^(USE\s|DROP\s+DATABASE|CREATE\s+DATABASE|SET\s+SQL_MODE|SET\s+AUTOCOMMIT|START\s+TRANSACTION|SET\s+time_zone)/i', $trimmed)) {
                continue;
            }

            $statement .= $line . "\n";

            // Execute when we hit a statement terminator
            if (substr(rtrim($line), -1) === ';') {
                $stmt = trim($statement);
                if (!empty($stmt)) {
                    try {
                        Database::run($stmt);
                    } catch (Throwable $e) {
                        $msg = $e->getMessage();
                        // Silently skip "already exists" and duplicate key errors
                        if (
                            stripos($msg, 'already exists') === false &&
                            stripos($msg, 'Duplicate entry') === false
                        ) {
                            Logger::error('Portal migration error: ' . $msg . ' | SQL: ' . substr($stmt, 0, 120));
                        }
                    }
                }
                $statement = '';
            }
        }
    }
}
