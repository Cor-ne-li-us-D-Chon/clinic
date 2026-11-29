<?php
/**
 * Dashboard Controller
 * Serves role-specific dashboards with rich statistics, charts, and activity feeds
 */
class DashboardController extends BaseController
{
    public function index(): void
    {
        $role = Session::getUserRole();

        $stats   = $this->getStats($role);
        $charts  = $this->getChartData($role);
        $recent  = $this->getRecentData($role);
        $alerts  = $this->getAlerts();

        $this->view('dashboard.index', [
            'pageTitle' => 'Dashboard',
            'stats'     => $stats,
            'charts'    => $charts,
            'recent'    => $recent,
            'alerts'    => $alerts,
            'role'      => $role,
        ]);
    }

    // ─── Statistics ────────────────────────────────────────────────────────

    private function getStats(string $role): array
    {
        $s = [];
        try {
            // Common stats for all roles
            $s['total_patients']   = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM patients WHERE deleted_at IS NULL AND status='active'"
            )['c'] ?? 0);

            $s['today_appointments'] = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM appointments
                 WHERE DATE(appointment_date) = CURDATE() AND deleted_at IS NULL"
            )['c'] ?? 0);

            $s['pending_appointments'] = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM appointments
                 WHERE status='pending' AND deleted_at IS NULL"
            )['c'] ?? 0);

            $s['completed_today'] = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM appointments
                 WHERE DATE(appointment_date) = CURDATE()
                 AND status = 'completed' AND deleted_at IS NULL"
            )['c'] ?? 0);

            $s['total_doctors']    = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM doctors WHERE deleted_at IS NULL AND status='active'"
            )['c'] ?? 0);

            $s['new_patients_month'] = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM patients
                 WHERE MONTH(created_at) = MONTH(CURDATE())
                 AND YEAR(created_at) = YEAR(CURDATE()) AND deleted_at IS NULL"
            )['c'] ?? 0);

            // Doctor-specific
            if ($role === 'doctor') {
                $userId = Session::getUserId();
                $doctor = Database::selectOne(
                    "SELECT id FROM doctors WHERE user_id = ?", [$userId]
                );
                if ($doctor) {
                    $did = $doctor['id'];
                    $s['my_appointments_today'] = (int)(Database::selectOne(
                        "SELECT COUNT(*) AS c FROM appointments
                         WHERE doctor_id=? AND DATE(appointment_date)=CURDATE() AND deleted_at IS NULL",
                        [$did]
                    )['c'] ?? 0);
                    $s['my_pending']  = (int)(Database::selectOne(
                        "SELECT COUNT(*) AS c FROM appointments
                         WHERE doctor_id=? AND status='pending' AND deleted_at IS NULL",
                        [$did]
                    )['c'] ?? 0);
                    $s['my_patients'] = (int)(Database::selectOne(
                        "SELECT COUNT(DISTINCT patient_id) AS c FROM appointments
                         WHERE doctor_id=? AND status='completed' AND deleted_at IS NULL",
                        [$did]
                    )['c'] ?? 0);
                }
            }

            // Finance-related stats
            if (in_array($role, ['admin', 'accountant'])) {
                $s['revenue_today'] = (float)(Database::selectOne(
                    "SELECT COALESCE(SUM(amount_paid),0) AS s FROM payments WHERE payment_date = CURDATE()"
                )['s'] ?? 0);

                $s['revenue_month'] = (float)(Database::selectOne(
                    "SELECT COALESCE(SUM(amount_paid),0) AS s FROM payments
                     WHERE MONTH(payment_date)=MONTH(CURDATE())
                     AND YEAR(payment_date)=YEAR(CURDATE())"
                )['s'] ?? 0);

                $s['outstanding']   = (float)(Database::selectOne(
                    "SELECT COALESCE(SUM(balance_due),0) AS s FROM invoices
                     WHERE payment_status IN ('pending','partial') AND deleted_at IS NULL"
                )['s'] ?? 0);

                $s['invoices_today'] = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM invoices
                     WHERE DATE(created_at)=CURDATE() AND deleted_at IS NULL"
                )['c'] ?? 0);
            }

            // Pharmacy stats
            if (in_array($role, ['admin', 'pharmacist'])) {
                $s['total_medicines']  = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM medicines WHERE deleted_at IS NULL AND status='active'"
                )['c'] ?? 0);
                $s['low_stock']        = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM medicines
                     WHERE quantity_in_stock <= reorder_level AND deleted_at IS NULL"
                )['c'] ?? 0);
                $s['expiring_soon']    = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM medicines
                     WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                     AND deleted_at IS NULL"
                )['c'] ?? 0);
                $s['out_of_stock']     = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM medicines
                     WHERE quantity_in_stock = 0 AND deleted_at IS NULL"
                )['c'] ?? 0);
            }

            // Receptionist
            if ($role === 'receptionist') {
                $s['checked_in_today'] = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM appointments
                     WHERE DATE(appointment_date)=CURDATE()
                     AND status IN ('approved','completed') AND deleted_at IS NULL"
                )['c'] ?? 0);
            }

        } catch (Throwable $e) {
            Logger::error('Dashboard stats error: ' . $e->getMessage());
        }
        return $s;
    }

    // ─── Chart Data ────────────────────────────────────────────────────────

    private function getChartData(string $role): array
    {
        $charts = [];
        try {
            // Appointments last 14 days
            $apptLabels = [];
            $apptCounts = [];
            for ($i = 13; $i >= 0; $i--) {
                $date         = date('Y-m-d', strtotime("-{$i} days"));
                $apptLabels[] = date('M d', strtotime($date));
                $apptCounts[] = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM appointments
                     WHERE DATE(appointment_date)=? AND deleted_at IS NULL",
                    [$date]
                )['c'] ?? 0);
            }
            $charts['appointments'] = ['labels' => $apptLabels, 'data' => $apptCounts];

            // Appointment status distribution
            $statusRows = Database::select(
                "SELECT status, COUNT(*) AS cnt FROM appointments
                 WHERE deleted_at IS NULL GROUP BY status"
            );
            $statusMap = ['pending' => 0, 'approved' => 0, 'completed' => 0,
                          'cancelled' => 0, 'rejected' => 0, 'no_show' => 0];
            foreach ($statusRows as $r) {
                $statusMap[$r['status']] = (int)$r['cnt'];
            }
            $charts['appointment_status'] = $statusMap;

            // Monthly patients registration (last 6 months)
            $patLabels = [];
            $patCounts = [];
            for ($i = 5; $i >= 0; $i--) {
                $month       = date('Y-m', strtotime("-{$i} months"));
                $patLabels[] = date('M Y', strtotime("{$month}-01"));
                $patCounts[] = (int)(Database::selectOne(
                    "SELECT COUNT(*) AS c FROM patients
                     WHERE DATE_FORMAT(created_at,'%Y-%m')=? AND deleted_at IS NULL",
                    [$month]
                )['c'] ?? 0);
            }
            $charts['patients_monthly'] = ['labels' => $patLabels, 'data' => $patCounts];

            // Revenue last 6 months (admin/accountant only)
            if (in_array($role, ['admin', 'accountant'])) {
                $revLabels = [];
                $revData   = [];
                for ($i = 5; $i >= 0; $i--) {
                    $month      = date('Y-m', strtotime("-{$i} months"));
                    $revLabels[] = date('M Y', strtotime("{$month}-01"));
                    $revData[]   = (float)(Database::selectOne(
                        "SELECT COALESCE(SUM(amount_paid),0) AS s FROM payments
                         WHERE DATE_FORMAT(payment_date,'%Y-%m')=?",
                        [$month]
                    )['s'] ?? 0);
                }
                $charts['revenue'] = ['labels' => $revLabels, 'data' => $revData];
            }

            // Departments load (appointments per dept)
            $deptRows = Database::select(
                "SELECT d.name, COUNT(a.id) AS cnt
                 FROM departments d
                 LEFT JOIN appointments a ON a.department_id=d.id AND a.deleted_at IS NULL
                 GROUP BY d.id ORDER BY cnt DESC LIMIT 8"
            );
            $charts['departments'] = [
                'labels' => array_column($deptRows, 'name'),
                'data'   => array_map('intval', array_column($deptRows, 'cnt')),
            ];

        } catch (Throwable $e) {
            Logger::error('Dashboard chart data error: ' . $e->getMessage());
        }
        return $charts;
    }

    // ─── Recent Data ───────────────────────────────────────────────────────

    private function getRecentData(string $role): array
    {
        $recent = [];
        try {
            // Recent appointments
            $recent['appointments'] = Database::select(
                "SELECT a.*, p.name AS patient_name, d.name AS doctor_name
                 FROM appointments a
                 LEFT JOIN patients  p ON a.patient_id = p.id
                 LEFT JOIN doctors   d ON a.doctor_id  = d.id
                 WHERE a.deleted_at IS NULL
                 ORDER BY a.created_at DESC LIMIT 8"
            );

            // Recent patients
            $recent['patients'] = Database::select(
                "SELECT * FROM patients WHERE deleted_at IS NULL
                 ORDER BY created_at DESC LIMIT 6"
            );

            // Recent activity logs
            $recent['activity'] = Database::select(
                "SELECT al.*, u.name AS user_name
                 FROM activity_logs al
                 LEFT JOIN users u ON al.user_id = u.id
                 ORDER BY al.created_at DESC LIMIT 10"
            );

            // Upcoming appointments (next 7 days)
            $recent['upcoming'] = Database::select(
                "SELECT a.*, p.name AS patient_name, d.name AS doctor_name
                 FROM appointments a
                 LEFT JOIN patients p ON a.patient_id = p.id
                 LEFT JOIN doctors  d ON a.doctor_id  = d.id
                 WHERE a.appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                 AND a.status IN ('pending','approved') AND a.deleted_at IS NULL
                 ORDER BY a.appointment_date, a.appointment_time LIMIT 10"
            );

            // Low stock items
            if (in_array($role, ['admin', 'pharmacist'])) {
                $recent['low_stock'] = Database::select(
                    "SELECT m.*, mc.name AS category_name
                     FROM medicines m
                     LEFT JOIN medicine_categories mc ON m.category_id = mc.id
                     WHERE m.quantity_in_stock <= m.reorder_level AND m.deleted_at IS NULL
                     ORDER BY m.quantity_in_stock ASC LIMIT 8"
                );
            }

            // Unpaid invoices
            if (in_array($role, ['admin', 'accountant'])) {
                $recent['unpaid'] = Database::select(
                    "SELECT i.*, p.name AS patient_name
                     FROM invoices i
                     LEFT JOIN patients p ON i.patient_id = p.id
                     WHERE i.payment_status IN ('pending','partial') AND i.deleted_at IS NULL
                     ORDER BY i.created_at DESC LIMIT 6"
                );
            }

        } catch (Throwable $e) {
            Logger::error('Dashboard recent data error: ' . $e->getMessage());
        }
        return $recent;
    }

    // ─── Alerts ────────────────────────────────────────────────────────────

    private function getAlerts(): array
    {
        $alerts = [];
        try {
            // Low stock
            $lowCount = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM medicines
                 WHERE quantity_in_stock <= reorder_level AND deleted_at IS NULL"
            )['c'] ?? 0);
            if ($lowCount > 0) {
                $alerts[] = [
                    'type'    => 'warning',
                    'icon'    => 'exclamation-triangle',
                    'message' => "{$lowCount} medicine(s) are below reorder level.",
                    'link'    => url('pharmacy/stock'),
                    'label'   => 'View Stock',
                ];
            }

            // Expiring medicines
            $expCount = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM medicines
                 WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                 AND deleted_at IS NULL"
            )['c'] ?? 0);
            if ($expCount > 0) {
                $alerts[] = [
                    'type'    => 'danger',
                    'icon'    => 'calendar-x',
                    'message' => "{$expCount} medicine(s) expire within 30 days.",
                    'link'    => url('pharmacy/expiry'),
                    'label'   => 'View Expiry',
                ];
            }

            // Pending appointments
            $pendCount = (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM appointments WHERE status='pending' AND deleted_at IS NULL"
            )['c'] ?? 0);
            if ($pendCount > 0) {
                $alerts[] = [
                    'type'    => 'info',
                    'icon'    => 'calendar-check',
                    'message' => "{$pendCount} appointment(s) awaiting approval.",
                    'link'    => url('appointments?status=pending'),
                    'label'   => 'Review',
                ];
            }

            // Outstanding balances
            $outBalance = (float)(Database::selectOne(
                "SELECT COALESCE(SUM(balance_due),0) AS s FROM invoices
                 WHERE payment_status IN ('pending','partial') AND deleted_at IS NULL"
            )['s'] ?? 0);
            if ($outBalance > 0) {
                $alerts[] = [
                    'type'    => 'secondary',
                    'icon'    => 'cash-coin',
                    'message' => formatMoney($outBalance) . ' outstanding balance.',
                    'link'    => url('billing?status=partial'),
                    'label'   => 'View',
                ];
            }

        } catch (Throwable $e) {}
        return $alerts;
    }
}
