<?php
/**
 * Report Controller
 */
class ReportController extends BaseController
{
    public function index(): void
    {
        $this->view('reports.index', [
            'pageTitle'  => 'Reports',
            'breadcrumb' => ['Reports' => false],
        ]);
    }

    public function patients(): void
    {
        $filters = $this->getDateFilters();
        $data    = $this->getPatientReport($filters);
        $this->view('reports.patients', [
            'pageTitle'  => 'Patient Report',
            'breadcrumb' => ['Reports' => url('reports'), 'Patients' => false],
            'data'       => $data,
            'filters'    => $filters,
        ]);
    }

    public function appointments(): void
    {
        $filters = $this->getDateFilters();
        $data    = $this->getAppointmentReport($filters);
        $this->view('reports.appointments', [
            'pageTitle'  => 'Appointment Report',
            'breadcrumb' => ['Reports' => url('reports'), 'Appointments' => false],
            'data'       => $data,
            'filters'    => $filters,
        ]);
    }

    public function doctors(): void
    {
        $data = $this->getDoctorReport();
        $this->view('reports.doctors', [
            'pageTitle'  => 'Doctor Report',
            'breadcrumb' => ['Reports' => url('reports'), 'Doctors' => false],
            'data'       => $data,
        ]);
    }

    public function pharmacy(): void
    {
        $data = $this->getPharmacyReport();
        $this->view('reports.pharmacy', [
            'pageTitle'  => 'Pharmacy Report',
            'breadcrumb' => ['Reports' => url('reports'), 'Pharmacy' => false],
            'data'       => $data,
        ]);
    }

    public function billing(): void
    {
        $filters = $this->getDateFilters();
        $data    = $this->getBillingReport($filters);
        $this->view('reports.billing', [
            'pageTitle'  => 'Billing Report',
            'breadcrumb' => ['Reports' => url('reports'), 'Billing' => false],
            'data'       => $data,
            'filters'    => $filters,
        ]);
    }

    public function revenue(): void
    {
        $filters = $this->getDateFilters();
        $data    = $this->getRevenueReport($filters);
        $this->view('reports.revenue', [
            'pageTitle'  => 'Revenue Report',
            'breadcrumb' => ['Reports' => url('reports'), 'Revenue' => false],
            'data'       => $data,
            'filters'    => $filters,
        ]);
    }

    public function exportPdf(): void
    {
        $type    = $this->get('type', 'patients');
        $filters = $this->getDateFilters();
        $data    = match($type) {
            'appointments' => $this->getAppointmentReport($filters),
            'billing'      => $this->getBillingReport($filters),
            'revenue'      => $this->getRevenueReport($filters),
            default        => $this->getPatientReport($filters),
        };
        $this->view('reports.export_pdf', [
            'pageTitle' => ucfirst($type) . ' Report',
            'type'      => $type,
            'data'      => $data,
            'filters'   => $filters,
        ], 'print');
    }

    public function exportExcel(): void
    {
        $type    = $this->get('type', 'patients');
        $filters = $this->getDateFilters();
        $data    = match($type) {
            'appointments' => $this->getAppointmentReport($filters),
            'billing'      => $this->getBillingReport($filters),
            default        => $this->getPatientReport($filters),
        };

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');

        if ($type === 'appointments' && !empty($data['rows'])) {
            fputcsv($out, ['Reference','Patient','Doctor','Date','Type','Status']);
            foreach ($data['rows'] as $r) {
                fputcsv($out, [$r['reference_no'],$r['patient_name'],$r['doctor_name'],$r['appointment_date'],$r['type'],$r['status']]);
            }
        } elseif ($type === 'billing' && !empty($data['rows'])) {
            fputcsv($out, ['Invoice #','Patient','Total','Paid','Balance','Status','Date']);
            foreach ($data['rows'] as $r) {
                fputcsv($out, [$r['invoice_no'],$r['patient_name'],$r['total_amount'],$r['amount_paid'],$r['balance_due'],$r['payment_status'],$r['created_at']]);
            }
        } else {
            fputcsv($out, ['Patient ID','Name','Phone','Gender','Age','Status','Registered']);
            foreach ($data['rows'] ?? [] as $r) {
                fputcsv($out, [$r['patient_id'],$r['name'],$r['phone'],$r['gender'],calculateAge($r['date_of_birth']),$r['status'],$r['created_at']]);
            }
        }
        fclose($out);
        exit;
    }

    // ─── Data Methods ──────────────────────────────────────────────────────

    private function getDateFilters(): array
    {
        return [
            'date_from' => $this->get('date_from', date('Y-m-01')),
            'date_to'   => $this->get('date_to',   date('Y-m-d')),
        ];
    }

    private function getPatientReport(array $f): array
    {
        $rows = Database::select(
            "SELECT * FROM patients WHERE deleted_at IS NULL
             AND DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC",
            [$f['date_from'], $f['date_to']]
        );
        $byGender = Database::select(
            "SELECT gender, COUNT(*) AS cnt FROM patients WHERE deleted_at IS NULL
             AND DATE(created_at) BETWEEN ? AND ? GROUP BY gender",
            [$f['date_from'], $f['date_to']]
        );
        return ['rows' => $rows, 'total' => count($rows), 'by_gender' => $byGender];
    }

    private function getAppointmentReport(array $f): array
    {
        $rows = Database::select(
            "SELECT a.*, p.name AS patient_name, d.name AS doctor_name
             FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             WHERE a.deleted_at IS NULL AND a.appointment_date BETWEEN ? AND ?
             ORDER BY a.appointment_date DESC",
            [$f['date_from'], $f['date_to']]
        );
        $byStatus = Database::select(
            "SELECT status, COUNT(*) AS cnt FROM appointments
             WHERE deleted_at IS NULL AND appointment_date BETWEEN ? AND ?
             GROUP BY status",
            [$f['date_from'], $f['date_to']]
        );
        return ['rows' => $rows, 'total' => count($rows), 'by_status' => $byStatus];
    }

    private function getDoctorReport(): array
    {
        return Database::select(
            "SELECT d.*, dep.name AS department_name,
                    COUNT(a.id) AS total_appointments,
                    SUM(CASE WHEN a.status='completed' THEN 1 ELSE 0 END) AS completed
             FROM doctors d
             LEFT JOIN departments dep ON d.department_id = dep.id
             LEFT JOIN appointments a ON a.doctor_id = d.id AND a.deleted_at IS NULL
             WHERE d.deleted_at IS NULL
             GROUP BY d.id ORDER BY total_appointments DESC"
        );
    }

    private function getPharmacyReport(): array
    {
        $medicines = Database::select(
            "SELECT m.*, mc.name AS category_name,
                    COALESCE(SUM(CASE WHEN im.type='out' THEN ABS(im.quantity) ELSE 0 END),0) AS total_dispensed
             FROM medicines m
             LEFT JOIN medicine_categories mc ON m.category_id = mc.id
             LEFT JOIN inventory_movements im ON im.medicine_id = m.id
             WHERE m.deleted_at IS NULL
             GROUP BY m.id ORDER BY total_dispensed DESC"
        );
        return ['medicines' => $medicines];
    }

    private function getBillingReport(array $f): array
    {
        $rows = Database::select(
            "SELECT i.*, p.name AS patient_name
             FROM invoices i LEFT JOIN patients p ON i.patient_id = p.id
             WHERE i.deleted_at IS NULL AND DATE(i.created_at) BETWEEN ? AND ?
             ORDER BY i.created_at DESC",
            [$f['date_from'], $f['date_to']]
        );
        $totals = Database::selectOne(
            "SELECT COALESCE(SUM(total_amount),0) AS total, COALESCE(SUM(amount_paid),0) AS paid,
                    COALESCE(SUM(balance_due),0) AS balance
             FROM invoices WHERE deleted_at IS NULL AND DATE(created_at) BETWEEN ? AND ?",
            [$f['date_from'], $f['date_to']]
        );
        return ['rows' => $rows, 'total' => count($rows), 'totals' => $totals];
    }

    private function getRevenueReport(array $f): array
    {
        $daily = Database::select(
            "SELECT DATE(payment_date) AS date, SUM(amount_paid) AS revenue, COUNT(*) AS transactions
             FROM payments WHERE payment_date BETWEEN ? AND ?
             GROUP BY DATE(payment_date) ORDER BY date",
            [$f['date_from'], $f['date_to']]
        );
        $byMethod = Database::select(
            "SELECT payment_method, SUM(amount_paid) AS total, COUNT(*) AS cnt
             FROM payments WHERE payment_date BETWEEN ? AND ?
             GROUP BY payment_method ORDER BY total DESC",
            [$f['date_from'], $f['date_to']]
        );
        $totalRevenue = (float)(Database::selectOne(
            "SELECT COALESCE(SUM(amount_paid),0) AS t FROM payments WHERE payment_date BETWEEN ? AND ?",
            [$f['date_from'], $f['date_to']]
        )['t'] ?? 0);

        return ['daily' => $daily, 'by_method' => $byMethod, 'total' => $totalRevenue];
    }
}
