<?php
/**
 * Patient Auth Middleware
 * Protects portal routes — redirects to portal login if not authenticated as a patient.
 */
class PatientAuthMiddleware
{
    public function handle(array $params = []): void
    {
        if (!Session::has('portal_account_id')) {
            // AJAX/JSON requests get 401 instead of a redirect
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Session expired. Please log in again.', 'redirect' => BASE_URL . '/portal/login']);
                exit;
            }
            Session::flash('_redirect_after_login', $_SERVER['REQUEST_URI'] ?? '/portal/dashboard');
            Flash::warning('Please log in to access the patient portal.');
            redirect(BASE_URL . '/portal/login');
        }

        // If portal tables don't exist yet, return gracefully
        if (!Database::tableExists('patient_accounts')) {
            Session::remove('portal_account_id');
            Session::remove('portal_patient');
            Flash::error('The patient portal is not set up yet. Please contact the administrator.');
            redirect(BASE_URL . '/portal/login');
        }

        // Refresh account data on every request
        $accountId = (int) Session::get('portal_account_id');
        $account   = Database::selectOne(
            "SELECT pa.*, p.name, p.email AS patient_email, p.phone, p.photo,
                    p.gender, p.date_of_birth, p.blood_group, p.patient_id AS patient_code,
                    p.id AS patient_record_id
             FROM patient_accounts pa
             JOIN patients p ON pa.patient_id = p.id
             WHERE pa.id = ? AND pa.status = 'active'",
            [$accountId]
        );

        if (!$account) {
            Session::remove('portal_account_id');
            Session::remove('portal_patient');
            Flash::error('Your portal account is inactive or suspended. Please contact the clinic.');
            redirect(BASE_URL . '/portal/login');
        }

        // Keep session data fresh
        Session::set('portal_patient', $account);
    }
}
