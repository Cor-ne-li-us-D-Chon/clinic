<?php
/**
 * Billing Controller
 */
class BillingController extends BaseController
{
    private BillingModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new BillingModel();
    }

    public function index(): void
    {
        $filters = [
            'search'    => $this->get('search', ''),
            'status'    => $this->get('status', ''),
            'date_from' => $this->get('date_from', ''),
            'date_to'   => $this->get('date_to', ''),
        ];
        $paginator = $this->model->paginate($this->currentPage(), $this->perPage(), $filters);

        $this->view('billing.index', [
            'pageTitle'  => 'Billing',
            'breadcrumb' => ['Billing' => false],
            'paginator'  => $paginator,
            'filters'    => $filters,
        ]);
    }

    public function create(): void
    {
        $patientModel = new PatientModel();
        $prePatient   = null;
        if ($pid = $this->get('patient_id')) $prePatient = $patientModel->find((int)$pid);

        $this->view('billing.create', [
            'pageTitle'   => 'New Invoice',
            'breadcrumb'  => ['Billing' => url('billing'), 'New Invoice' => false],
            'prePatient'  => $prePatient,
            'appointmentId' => $this->get('appointment_id'),
        ]);
    }

    public function store(): void
    {
        Csrf::validate();

        $patientId = (int)$this->post('patient_id', 0);
        $items     = $this->post('items', []);

        if (!$patientId || empty($items)) {
            Flash::error('Patient and at least one item are required.');
            $this->back(); return;
        }

        // Calculate subtotal
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += (float)($item['unit_price'] ?? 0) * (float)($item['quantity'] ?? 1);
        }

        $discountType  = $this->post('discount_type', '');
        $discountValue = (float)$this->post('discount_value', 0);
        $taxRate       = (float)$this->post('tax_rate', 0);

        $totals = $this->model->calculateTotals($subtotal, $discountType, $discountValue, $taxRate);

        $invoiceId = $this->model->create([
            'invoice_no'      => $this->model->generateInvoiceNo(),
            'patient_id'      => $patientId,
            'appointment_id'  => $this->post('appointment_id') ?: null,
            'subtotal'        => $subtotal,
            'discount_type'   => $discountType ?: null,
            'discount_value'  => $discountValue,
            'discount_amount' => $totals['discount_amount'],
            'tax_rate'        => $taxRate,
            'tax_amount'      => $totals['tax_amount'],
            'total_amount'    => $totals['total_amount'],
            'amount_paid'     => 0,
            'balance_due'     => $totals['total_amount'],
            'payment_status'  => 'pending',
            'due_date'        => $this->post('due_date') ?: null,
            'notes'           => $this->post('notes'),
            'created_by'      => $this->authId(),
        ]);

        // Insert items
        foreach ($items as $item) {
            if (empty($item['description'])) continue;
            $qty   = (float)($item['quantity'] ?? 1);
            $price = (float)($item['unit_price'] ?? 0);
            Database::insert(
                "INSERT INTO invoice_items (invoice_id, item_type, description, quantity, unit_price, total_price, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())",
                [$invoiceId, $item['item_type'] ?? 'other', $item['description'], $qty, $price, $qty * $price]
            );
        }

        Audit::created('billing', $invoiceId);
        Flash::success('Invoice created successfully.');
        $this->redirect(url('billing/' . $invoiceId));
    }

    public function show(string $id): void
    {
        $invoice  = $this->findOrAbort((int)$id);
        $items    = $this->model->getItems((int)$id);
        $payments = $this->model->getPayments((int)$id);

        $this->view('billing.show', [
            'pageTitle'  => 'Invoice — ' . $invoice['invoice_no'],
            'breadcrumb' => ['Billing' => url('billing'), $invoice['invoice_no'] => false],
            'invoice'    => $invoice,
            'items'      => $items,
            'payments'   => $payments,
        ]);
    }

    public function addPayment(string $id): void
    {
        Csrf::validate();
        $invoiceId = (int)$id;
        $invoice   = $this->findOrAbort($invoiceId);

        $amount = (float)$this->post('amount_paid', 0);
        if ($amount <= 0) {
            Flash::error('Payment amount must be greater than zero.');
            $this->back(); return;
        }
        if ($amount > $invoice['balance_due']) {
            Flash::error('Payment amount cannot exceed the balance due (' . formatMoney($invoice['balance_due']) . ').');
            $this->back(); return;
        }

        $this->model->addPayment(
            $invoiceId,
            $amount,
            $this->post('payment_method', 'cash'),
            $this->post('transaction_ref', ''),
            $this->authId()
        );

        Audit::log('payment_added', 'billing', $invoiceId, ['amount' => $amount]);
        Flash::success('Payment of ' . formatMoney($amount) . ' recorded.');
        $this->redirect(url('billing/' . $invoiceId));
    }

    public function receipt(string $id): void
    {
        $invoice  = $this->findOrAbort((int)$id);
        $items    = $this->model->getItems((int)$id);
        $payments = $this->model->getPayments((int)$id);

        $clinicSettings = [];
        try {
            $rows = Database::select("SELECT `key`, `value` FROM settings WHERE `group` = 'general'");
            foreach ($rows as $r) $clinicSettings[$r['key']] = $r['value'];
        } catch (Throwable $e) {}

        $this->view('billing.receipt', [
            'pageTitle'      => 'Receipt — ' . $invoice['invoice_no'],
            'invoice'        => $invoice,
            'items'          => $items,
            'payments'       => $payments,
            'clinicSettings' => $clinicSettings,
        ], 'print');
    }

    public function printReceipt(string $id): void
    {
        $this->receipt($id);
    }

    public function destroy(string $id): void
    {
        Csrf::validate();
        $invoice = $this->findOrAbort((int)$id);
        if ($invoice['payment_status'] === 'paid') {
            Flash::error('Cannot delete a paid invoice.');
            $this->back(); return;
        }
        $this->model->delete((int)$id);
        Audit::deleted('billing', (int)$id);
        Flash::success('Invoice deleted.');
        $this->redirect(url('billing'));
    }

    private function findOrAbort(int $id): array
    {
        $invoice = $this->model->findFull($id);
        if (!$invoice) {
            Flash::error('Invoice not found.');
            $this->redirect(url('billing'));
            exit;
        }
        return $invoice;
    }
}
