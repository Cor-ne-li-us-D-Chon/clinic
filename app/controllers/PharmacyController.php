<?php
/**
 * Pharmacy Controller
 */
class PharmacyController extends BaseController
{
    private PharmacyModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new PharmacyModel();
    }

    public function index(): void
    {
        $stats    = $this->model->getStats();
        $lowStock = $this->model->getLowStock();
        $expiring = $this->model->getExpiring(30);

        $this->view('pharmacy.index', [
            'pageTitle'  => 'Pharmacy',
            'breadcrumb' => ['Pharmacy' => false],
            'stats'      => $stats,
            'lowStock'   => $lowStock,
            'expiring'   => $expiring,
        ]);
    }

    public function medicines(): void
    {
        $filters = [
            'search'      => $this->get('search', ''),
            'category_id' => $this->get('category_id', ''),
            'status'      => $this->get('status', ''),
        ];
        $paginator  = $this->model->paginate($this->currentPage(), $this->perPage(), $filters);
        $categories = $this->model->getCategories();

        $this->view('pharmacy.medicines', [
            'pageTitle'   => 'Medicines',
            'breadcrumb'  => ['Pharmacy' => url('pharmacy'), 'Medicines' => false],
            'paginator'   => $paginator,
            'filters'     => $filters,
            'categories'  => $categories,
        ]);
    }

    public function createMedicine(): void
    {
        $this->view('pharmacy.medicine_form', [
            'pageTitle'  => 'Add Medicine',
            'breadcrumb' => ['Pharmacy' => url('pharmacy'), 'Medicines' => url('pharmacy/medicines'), 'Add' => false],
            'categories' => $this->model->getCategories(),
        ]);
    }

    public function storeMedicine(): void
    {
        Csrf::validate();
        $this->validate([
            'name'           => 'required|min_length:2',
            'price_per_unit' => 'required|numeric',
            'reorder_level'  => 'required|numeric',
            'status'         => 'required|in:active,inactive,discontinued',
        ]);

        $id = $this->model->create(array_merge($this->collectMedicineFields(false), [
            'medicine_code'    => $this->model->generateCode(),
            'quantity_in_stock' => 0,
        ]));

        // Record initial stock movement if qty > 0
        $qty = (int)$this->post('quantity_in_stock', 0);
        if ($qty > 0) {
            $this->model->adjustStock($id, $qty, 'in', 'Initial stock', $this->authId());
        }

        Audit::created('pharmacy', $id, ['name' => $this->post('name')]);
        Flash::success('Medicine added successfully.');
        $this->redirect(url('pharmacy/medicines'));
    }

    public function editMedicine(string $id): void
    {
        $medicine = $this->findOrAbort((int)$id);
        $this->view('pharmacy.medicine_form', [
            'pageTitle'  => 'Edit Medicine',
            'breadcrumb' => ['Pharmacy' => url('pharmacy'), 'Medicines' => url('pharmacy/medicines'), 'Edit' => false],
            'medicine'   => $medicine,
            'categories' => $this->model->getCategories(),
            'movements'  => $this->model->getMovements((int)$id),
        ]);
    }

    public function updateMedicine(string $id): void
    {
        Csrf::validate();
        $medId = (int)$id;
        $this->findOrAbort($medId);

        $this->validate([
            'name'           => 'required|min_length:2',
            'price_per_unit' => 'required|numeric',
            'reorder_level'  => 'required|numeric',
            'status'         => 'required|in:active,inactive,discontinued',
        ]);

        $this->model->update($medId, $this->collectMedicineFields());

        // Stock adjustment
        $adjQty  = (int)$this->post('adj_quantity', 0);
        $adjType = $this->post('adj_type', 'in');
        if ($adjQty > 0) {
            $this->model->adjustStock($medId, $adjQty, $adjType, 'Manual adjustment', $this->authId());
        }

        Audit::updated('pharmacy', $medId);
        Flash::success('Medicine updated.');
        $this->redirect(url('pharmacy/medicines'));
    }

    public function deleteMedicine(string $id): void
    {
        Csrf::validate();
        $medicine = $this->findOrAbort((int)$id);
        $this->model->delete((int)$id);
        Audit::deleted('pharmacy', (int)$id, ['name' => $medicine['name']]);
        Flash::success("Medicine '{$medicine['name']}' deleted.");
        if ($this->isAjax()) { $this->json(['success' => true]); return; }
        $this->redirect(url('pharmacy/medicines'));
    }

    public function categories(): void
    {
        $categories = $this->model->getCategories();
        $this->view('pharmacy.categories', [
            'pageTitle'  => 'Medicine Categories',
            'breadcrumb' => ['Pharmacy' => url('pharmacy'), 'Categories' => false],
            'categories' => $categories,
        ]);
    }

    public function dispense(): void
    {
        $patientModel = new PatientModel();
        $prePatient   = null;
        if ($pid = $this->get('patient_id')) $prePatient = $patientModel->find((int)$pid);

        $medicines = Database::select(
            "SELECT id, name, generic_name, strength, unit, quantity_in_stock, price_per_unit
             FROM medicines WHERE status='active' AND quantity_in_stock > 0 AND deleted_at IS NULL ORDER BY name"
        );

        $this->view('pharmacy.dispense', [
            'pageTitle'  => 'Dispense Medicine',
            'breadcrumb' => ['Pharmacy' => url('pharmacy'), 'Dispense' => false],
            'medicines'  => $medicines,
            'prePatient' => $prePatient,
            'recordId'   => $this->get('record_id'),
        ]);
    }

    public function storeDispense(): void
    {
        Csrf::validate();

        $patientId  = (int)$this->post('patient_id', 0);
        $items      = $this->post('items', []);
        $notes      = $this->post('notes', '');

        if (!$patientId || empty($items)) {
            Flash::error('Patient and at least one medicine are required.');
            $this->back(); return;
        }

        $reference = 'DISP-' . date('Ymd') . '-' . rand(1000, 9999);

        foreach ($items as $item) {
            $medId = (int)($item['medicine_id'] ?? 0);
            $qty   = (int)($item['quantity'] ?? 0);
            if (!$medId || $qty <= 0) continue;

            $medicine = $this->model->find($medId);
            if (!$medicine || $medicine['quantity_in_stock'] < $qty) {
                Flash::error("Insufficient stock for: " . ($medicine['name'] ?? 'Unknown'));
                $this->back(); return;
            }

            $this->model->adjustStock($medId, $qty, 'out', $reference, $this->authId());
        }

        Audit::log('dispensed', 'pharmacy', $patientId, ['reference' => $reference, 'notes' => $notes]);
        Flash::success('Medicines dispensed successfully. Reference: ' . $reference);
        $this->redirect(url('pharmacy'));
    }

    public function stock(): void
    {
        $filters = ['low_stock' => true];
        $paginator = $this->model->paginate(1, 100, $filters);
        $this->view('pharmacy.stock', [
            'pageTitle'  => 'Stock Management',
            'breadcrumb' => ['Pharmacy' => url('pharmacy'), 'Stock' => false],
            'paginator'  => $paginator,
            'categories' => $this->model->getCategories(),
        ]);
    }

    public function expiry(): void
    {
        $expiring = $this->model->getExpiring((int)$this->get('days', 30));
        $this->view('pharmacy.expiry', [
            'pageTitle'  => 'Expiry Tracking',
            'breadcrumb' => ['Pharmacy' => url('pharmacy'), 'Expiry' => false],
            'expiring'   => $expiring,
            'days'       => (int)$this->get('days', 30),
        ]);
    }

    private function findOrAbort(int $id): array
    {
        $medicine = $this->model->find($id);
        if (!$medicine) {
            Flash::error('Medicine not found.');
            $this->redirect(url('pharmacy/medicines'));
            exit;
        }
        return $medicine;
    }

    private function collectMedicineFields(bool $includeQty = true): array
    {
        $fields = [
            'category_id','name','generic_name','brand_name','dosage_form','strength',
            'unit','manufacturer','description','price_per_unit',
            'reorder_level','expiry_date','batch_number','requires_prescription','status',
        ];
        if ($includeQty) {
            $fields[] = 'quantity_in_stock';
        }
        $data = [];
        foreach ($fields as $f) {
            $val = $this->post($f);
            $data[$f] = ($val !== null && $val !== '') ? $val : null;
        }
        return $data;
    }
}
