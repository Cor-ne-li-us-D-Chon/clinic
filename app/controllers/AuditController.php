<?php
/**
 * Audit / Activity Logs Controller — Admin only
 */
class AuditController extends BaseController
{
    public function index(): void
    {
        $filters = [
            'user_id'   => $this->get('user_id', ''),
            'module'    => $this->get('module', ''),
            'action'    => $this->get('action', ''),
            'date_from' => $this->get('date_from', ''),
            'date_to'   => $this->get('date_to', date('Y-m-d')),
        ];

        $paginator = Audit::getLogs($this->currentPage(), 25, $filters);
        $users     = Database::select("SELECT id, name FROM users WHERE deleted_at IS NULL ORDER BY name");
        $modules   = Database::select("SELECT DISTINCT module FROM activity_logs ORDER BY module");
        $actions   = Database::select("SELECT DISTINCT action FROM activity_logs ORDER BY action");

        $this->view('settings.audit', [
            'pageTitle'  => 'Audit Logs',
            'breadcrumb' => ['Audit Logs' => false],
            'paginator'  => $paginator,
            'users'      => $users,
            'modules'    => $modules,
            'actions'    => $actions,
            'filters'    => $filters,
        ]);
    }

    public function activity(): void
    {
        // Same as audit but reuses the same view with different breadcrumb
        $this->index();
    }
}
