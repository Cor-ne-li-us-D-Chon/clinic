<?php
/**
 * Patient Dashboard Controller
 * Renders the portal landing page with stats, upcoming appointments,
 * recent records, notifications, and announcements.
 */
class PatientDashboardController extends BaseController
{
    private PatientAccountModel $accountModel;

    public function __construct()
    {
        parent::__construct();
        $this->accountModel = new PatientAccountModel();
    }

    public function index(): void
    {
        $account   = Session::get('portal_patient');
        $patientId = (int) $account['patient_record_id'];
        $accountId = (int) $account['id'];

        // ── Upcoming appointments (next 5) ────────────────────────────────
        $upcoming = Database::select(
            "SELECT a.*, d.name AS doctor_name, d.photo AS doctor_photo,
                    d.specialization, dep.name AS department_name
             FROM appointments a
             JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             WHERE a.patient_id = ?
               AND a.status IN ('pending','approved')
               AND a.appointment_date >= CURDATE()
               AND a.deleted_at IS NULL
             ORDER BY a.appointment_date ASC, a.appointment_time ASC
             LIMIT 5",
            [$patientId]
        );

        // ── Recent appointments (last 5 completed/cancelled) ──────────────
        $recent = Database::select(
            "SELECT a.*, d.name AS doctor_name, dep.name AS department_name
             FROM appointments a
             JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON a.department_id = dep.id
             WHERE a.patient_id = ?
               AND a.status IN ('completed','cancelled','rejected','no_show')
               AND a.deleted_at IS NULL
             ORDER BY a.appointment_date DESC
             LIMIT 5",
            [$patientId]
        );

        // ── Stats ──────────────────────────────────────────────────────────
        $stats = Database::selectOne(
            "SELECT
                COUNT(*)                                                    AS total_appointments,
                SUM(status = 'completed')                                   AS completed,
                SUM(status IN ('pending','approved') AND appointment_date >= CURDATE()) AS upcoming_count,
                SUM(status = 'cancelled')                                   AS cancelled
             FROM appointments
             WHERE patient_id = ? AND deleted_at IS NULL",
            [$patientId]
        ) ?: [];

        // ── Latest medical records ─────────────────────────────────────────
        $records = Database::select(
            "SELECT mr.id, mr.record_no, mr.visit_date, mr.diagnosis,
                    d.name AS doctor_name, dep.name AS department_name
             FROM medical_records mr
             JOIN doctors d ON mr.doctor_id = d.id
             LEFT JOIN departments dep ON d.department_id = dep.id
             WHERE mr.patient_id = ? AND mr.deleted_at IS NULL AND mr.is_confidential = 0
             ORDER BY mr.visit_date DESC
             LIMIT 3",
            [$patientId]
        );

        // ── Unread notification count ──────────────────────────────────────
        $unreadCount = $this->accountModel->countUnreadNotifications($accountId);

        // ── Active announcements ───────────────────────────────────────────
        $announcements = Database::select(
            "SELECT * FROM portal_announcements
             WHERE is_published = 1
               AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY created_at DESC
             LIMIT 3"
        );

        // ── Assigned doctors ───────────────────────────────────────────────
        $doctors = Database::select(
            "SELECT DISTINCT d.id, d.name, d.photo, d.specialization,
                    dep.name AS department_name, d.consultation_fee
             FROM appointments a
             JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN departments dep ON d.department_id = dep.id
             WHERE a.patient_id = ? AND a.deleted_at IS NULL
             ORDER BY a.appointment_date DESC
             LIMIT 3",
            [$patientId]
        );

        $this->view('portal.dashboard', [
            'pageTitle'     => 'My Dashboard',
            'account'       => $account,
            'upcoming'      => $upcoming,
            'recent'        => $recent,
            'stats'         => $stats,
            'records'       => $records,
            'unreadCount'   => $unreadCount,
            'announcements' => $announcements,
            'doctors'       => $doctors,
        ], 'portal');
    }
}
