<?php /** @var array|null $prePatient */ /** @var string|null $appointmentId */ ?>

<div class="row justify-content-center">
<div class="col-lg-10">
<div class="card">
    <div class="card-header fw-semibold"><i class="bi bi-receipt me-2 text-primary"></i>New Invoice</div>
    <div class="card-body">
        <form method="POST" action="<?= url('billing/store') ?>" novalidate id="invoice-form">
            <?= csrfField() ?>
            <?php if ($appointmentId): ?>
            <input type="hidden" name="appointment_id" value="<?= (int)$appointmentId ?>">
            <?php endif; ?>

            <!-- Patient -->
            <div class="mb-3">
                <label class="form-label">Patient <span class="text-danger">*</span></label>
                <div class="position-relative">
                    <div class="input-group">
                        <input type="text" id="patient-search" class="form-control"
                               placeholder="Search patient by name or phone…"
                               autocomplete="off"
                               value="<?= $prePatient ? e($prePatient['name'].' — '.$prePatient['patient_id']) : '' ?>">
                        <button type="button" class="btn btn-outline-secondary" id="clear-patient"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div id="patient-results" class="list-group shadow" style="position:absolute;z-index:1050;width:100%;display:none;"></div>
                </div>
                <input type="hidden" name="patient_id" id="patient_id" value="<?= $prePatient ? $prePatient['id'] : '' ?>">
                <div id="patient-badge" class="mt-1 small text-success" style="display:<?= $prePatient ? 'block' : 'none' ?>">
                    <i class="bi bi-check-circle-fill"></i> <span id="patient-badge-text"><?= $prePatient ? e($prePatient['name']) : '' ?></span>
                </div>
            </div>

            <!-- Invoice Items -->
            <div class="card mb-3">
                <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                    <span>Invoice Items</span>
                    <button type="button" id="add-item" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Add Item</button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" id="items-table">
                            <thead><tr><th>Type</th><th>Description</th><th>Qty</th><th>Unit Price</th><th>Total</th><th></th></tr></thead>
                            <tbody id="items-body">
                                <tr class="item-row">
                                    <td>
                                        <select name="items[0][item_type]" class="form-select form-select-sm">
                                            <?php foreach (['consultation'=>'Consultation','medicine'=>'Medicine','lab_test'=>'Lab Test','procedure'=>'Procedure','other'=>'Other'] as $v=>$l): ?>
                                            <option value="<?= $v ?>"><?= $l ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="text" name="items[0][description]" class="form-control form-control-sm" placeholder="Description" required></td>
                                    <td><input type="number" name="items[0][quantity]" class="form-control form-control-sm item-qty" min="0.01" step="0.01" value="1" style="width:70px;"></td>
                                    <td><input type="number" name="items[0][unit_price]" class="form-control form-control-sm item-price" min="0" step="0.01" value="0" style="width:110px;"></td>
                                    <td class="item-total fw-semibold">RWF 0</td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger remove-item" style="display:none;"><i class="bi bi-trash"></i></button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr><td colspan="4" class="text-end fw-semibold">Subtotal:</td><td id="subtotal-display" class="fw-semibold">RWF 0</td><td></td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Totals -->
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Discount Type</label>
                    <select name="discount_type" id="discount_type" class="form-select">
                        <option value="">None</option>
                        <option value="fixed">Fixed (RWF)</option>
                        <option value="percent">Percent (%)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Discount Value</label>
                    <input type="number" name="discount_value" id="discount_value" class="form-control" min="0" step="0.01" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tax Rate (%)</label>
                    <input type="number" name="tax_rate" id="tax_rate" class="form-control" min="0" max="100" step="0.01" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control">
                </div>
            </div>

            <!-- Summary -->
            <div class="row justify-content-end mb-3">
                <div class="col-md-4">
                    <table class="table table-sm">
                        <tr><td>Subtotal</td><td class="text-end" id="sum-subtotal">RWF 0</td></tr>
                        <tr><td>Discount</td><td class="text-end text-danger" id="sum-discount">- RWF 0</td></tr>
                        <tr><td>Tax</td><td class="text-end" id="sum-tax">RWF 0</td></tr>
                        <tr class="fw-bold"><td>Total</td><td class="text-end fs-5" id="sum-total">RWF 0</td></tr>
                    </table>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2"></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Create Invoice</button>
                <a href="<?= url('billing') ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
// ── Patient search ────────────────────────────────────────────────────────────
const searchInput    = document.getElementById('patient-search');
const patientIdInput = document.getElementById('patient_id');
const resultsDiv     = document.getElementById('patient-results');
const patientBadge   = document.getElementById('patient-badge');
const patientBadgeTxt= document.getElementById('patient-badge-text');
let searchTimer;

function selectPatient(id, label) {
    patientIdInput.value        = id;
    searchInput.value           = label;
    patientBadgeTxt.textContent = label;
    patientBadge.style.display  = 'block';
    resultsDiv.style.display    = 'none';
}

searchInput.addEventListener('input', function () {
    patientIdInput.value       = '';
    patientBadge.style.display = 'none';
    clearTimeout(searchTimer);
    const q = this.value.trim();
    if (q.length < 2) { resultsDiv.style.display = 'none'; return; }
    searchTimer = setTimeout(async () => {
        try {
            const res  = await fetch(`${APP.baseUrl}/patients/search?q=${encodeURIComponent(q)}`);
            const data = await res.json();
            resultsDiv.innerHTML = '';
            if (!data.length) {
                resultsDiv.innerHTML = '<div class="list-group-item text-muted">No patients found.</div>';
            } else {
                data.forEach(p => {
                    const a = document.createElement('a');
                    a.href = '#';
                    a.className = 'list-group-item list-group-item-action py-2';
                    a.innerHTML = `<strong>${p.name}</strong> <small class="text-muted ms-2">${p.patient_id} &middot; ${p.phone}</small>`;
                    a.addEventListener('mousedown', e => {
                        e.preventDefault();
                        selectPatient(p.id, `${p.name} — ${p.patient_id}`);
                    });
                    resultsDiv.appendChild(a);
                });
            }
            resultsDiv.style.display = 'block';
        } catch (e) {
            resultsDiv.style.display = 'none';
        }
    }, 300);
});

document.getElementById('clear-patient').addEventListener('click', () => {
    searchInput.value          = '';
    patientIdInput.value       = '';
    patientBadge.style.display = 'none';
    resultsDiv.style.display   = 'none';
    searchInput.focus();
});

document.addEventListener('click', e => {
    if (!e.target.closest('#patient-search') && !e.target.closest('#patient-results')) {
        resultsDiv.style.display = 'none';
    }
});

// ── Invoice calculations ──────────────────────────────────────────────────────
let itemCount = 1;

function fmt(n) { return 'RWF ' + Math.round(n).toLocaleString(); }

function recalculate() {
    let subtotal = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const qty   = parseFloat(row.querySelector('.item-qty').value)   || 0;
        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const total = qty * price;
        row.querySelector('.item-total').textContent = fmt(total);
        subtotal += total;
    });

    const discountType  = document.getElementById('discount_type').value;
    const discountValue = parseFloat(document.getElementById('discount_value').value) || 0;
    const taxRate       = parseFloat(document.getElementById('tax_rate').value) || 0;

    const discount      = discountType === 'percent' ? subtotal * discountValue / 100 : (discountType === 'fixed' ? discountValue : 0);
    const afterDiscount = Math.max(0, subtotal - discount);
    const tax           = afterDiscount * taxRate / 100;
    const total         = afterDiscount + tax;

    document.getElementById('subtotal-display').textContent = fmt(subtotal);
    document.getElementById('sum-subtotal').textContent     = fmt(subtotal);
    document.getElementById('sum-discount').textContent     = '- ' + fmt(discount);
    document.getElementById('sum-tax').textContent          = fmt(tax);
    document.getElementById('sum-total').textContent        = fmt(total);
}

document.getElementById('items-body').addEventListener('input', recalculate);
document.getElementById('discount_type').addEventListener('change', recalculate);
document.getElementById('discount_value').addEventListener('input', recalculate);
document.getElementById('tax_rate').addEventListener('input', recalculate);

function attachRemove(row) {
    row.querySelector('.remove-item').addEventListener('click', () => { row.remove(); recalculate(); });
}

document.getElementById('add-item').addEventListener('click', () => {
    const tbody = document.getElementById('items-body');
    const clone = tbody.querySelector('.item-row').cloneNode(true);
    clone.querySelectorAll('input, select').forEach(el => {
        el.name = el.name.replace(/\[\d+\]/, `[${itemCount}]`);
        if (el.tagName === 'INPUT') el.value = el.classList.contains('item-qty') ? 1 : (el.type === 'number' ? 0 : '');
        if (el.tagName === 'SELECT') el.selectedIndex = 0;
    });
    clone.querySelector('.item-total').textContent = 'RWF 0';
    clone.querySelector('.remove-item').style.display = 'inline-block';
    attachRemove(clone);
    tbody.appendChild(clone);
    itemCount++;
});
</script>
