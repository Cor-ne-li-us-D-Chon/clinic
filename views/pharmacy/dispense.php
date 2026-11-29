<?php /** @var array $medicines */ /** @var array|null $prePatient */ /** @var string|null $recordId */ ?>

<div class="row justify-content-center">
<div class="col-lg-9">
<div class="card">
    <div class="card-header fw-semibold"><i class="bi bi-bag-plus me-2 text-success"></i>Dispense Medicine</div>
    <div class="card-body">
        <form method="POST" action="<?= url('pharmacy/dispense/store') ?>" novalidate>
            <?= csrfField() ?>
            <?php if ($recordId): ?>
            <input type="hidden" name="record_id" value="<?= (int)$recordId ?>">
            <?php endif; ?>

            <!-- Patient -->
            <div class="mb-3">
                <label class="form-label">Patient <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="text" id="patient-search" class="form-control"
                           placeholder="Search patient…"
                           value="<?= $prePatient ? e($prePatient['name'].' — '.$prePatient['patient_id']) : '' ?>">
                    <button type="button" class="btn btn-outline-secondary" id="clear-patient"><i class="bi bi-x-lg"></i></button>
                </div>
                <input type="hidden" name="patient_id" id="patient_id" value="<?= $prePatient ? $prePatient['id'] : '' ?>">
                <div id="patient-results" class="list-group mt-1 shadow-sm" style="position:absolute;z-index:1000;display:none;"></div>
            </div>

            <!-- Medicine Items -->
            <div id="medicine-items">
                <div class="medicine-item row g-2 mb-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Medicine</label>
                        <select name="items[0][medicine_id]" class="form-select">
                            <option value="">Select medicine…</option>
                            <?php foreach ($medicines as $m): ?>
                            <option value="<?= $m['id'] ?>" data-stock="<?= $m['quantity_in_stock'] ?>">
                                <?= e($m['name']) ?> (<?= e($m['strength']??'') ?>) — Stock: <?= (int)$m['quantity_in_stock'] ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="items[0][quantity]" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Instructions</label>
                        <input type="text" name="items[0][instructions]" class="form-control" placeholder="e.g. Twice daily">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-outline-danger btn-sm remove-item w-100" style="display:none;"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            </div>

            <button type="button" id="add-item" class="btn btn-outline-primary btn-sm mb-3">
                <i class="bi bi-plus-circle me-1"></i>Add Another Medicine
            </button>

            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2"></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Dispense</button>
                <a href="<?= url('pharmacy') ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
// Patient search
const searchInput    = document.getElementById('patient-search');
const patientIdInput = document.getElementById('patient_id');
const resultsDiv     = document.getElementById('patient-results');
let timer;
searchInput.addEventListener('input', function() {
    clearTimeout(timer);
    const q = this.value.trim();
    if (q.length < 2) { resultsDiv.style.display = 'none'; return; }
    timer = setTimeout(async () => {
        const res  = await fetch(`${APP.baseUrl}/patients/search?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        resultsDiv.innerHTML = '';
        data.forEach(p => {
            const a = document.createElement('a');
            a.href = '#'; a.className = 'list-group-item list-group-item-action';
            a.innerHTML = `<strong>${p.name}</strong> <small class="text-muted">${p.patient_id}</small>`;
            a.addEventListener('click', e => {
                e.preventDefault();
                searchInput.value = `${p.name} — ${p.patient_id}`;
                patientIdInput.value = p.id;
                resultsDiv.style.display = 'none';
            });
            resultsDiv.appendChild(a);
        });
        resultsDiv.style.display = data.length ? 'block' : 'none';
    }, 300);
});
document.getElementById('clear-patient').addEventListener('click', () => {
    searchInput.value = ''; patientIdInput.value = ''; resultsDiv.style.display = 'none';
});
document.addEventListener('click', e => {
    if (!e.target.closest('#patient-search')) resultsDiv.style.display = 'none';
});

// Add medicine item
let itemCount = 1;
document.getElementById('add-item').addEventListener('click', () => {
    const container = document.getElementById('medicine-items');
    const first     = container.querySelector('.medicine-item');
    const clone     = first.cloneNode(true);
    clone.querySelectorAll('input,select').forEach(el => {
        el.name = el.name.replace('[0]', `[${itemCount}]`);
        if (el.tagName === 'INPUT') el.value = el.type === 'number' ? 1 : '';
        if (el.tagName === 'SELECT') el.selectedIndex = 0;
    });
    clone.querySelector('.remove-item').style.display = 'block';
    clone.querySelector('.remove-item').addEventListener('click', () => clone.remove());
    container.appendChild(clone);
    itemCount++;
});
</script>
