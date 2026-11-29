<?php
/**
 * Settings Controller — Admin only
 */
class SettingsController extends BaseController
{
    public function index(): void
    {
        $settings = [];
        try {
            $rows = Database::select("SELECT * FROM settings ORDER BY `group`, id");
            foreach ($rows as $row) {
                $settings[$row['group']][$row['key']] = $row;
            }
        } catch (Throwable $e) {
            Flash::error('Could not load settings.');
        }

        $this->view('settings.index', [
            'pageTitle'  => 'System Settings',
            'breadcrumb' => ['Settings' => false],
            'settings'   => $settings,
        ]);
    }

    public function update(): void
    {
        Csrf::validate();

        $inputs = $this->post('settings', []);
        if (!is_array($inputs)) {
            Flash::error('Invalid settings data.');
            $this->back();
            return;
        }

        $userId = $this->authId();
        foreach ($inputs as $key => $value) {
            Database::update(
                "UPDATE settings SET value = ?, updated_by = ? WHERE `key` = ?",
                [trim((string)$value), $userId, $key]
            );
        }

        Audit::log('updated', 'settings', null, ['keys' => array_keys($inputs)]);
        Flash::success('Settings saved successfully.');
        $this->redirect(url('admin/settings'));
    }
}
