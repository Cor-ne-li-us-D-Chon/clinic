<?php
$isEdit = isset($medicine);
$old    = fn(string $k, $def='') => $isEdit ? ($medicine[$k] ?? $def) : old($k, $def);
?>
<div class="row justify-content-center">
<div class="col-lg-9">
<div class="card">
    <div class="card-header fw-semibold">
        <i class="bi bi-capsule me-2 text-primary"></i><?= $isEdit ? 'Edit Medicine' : 'Add Medicine' ?>
    </div>
    <div class="card-body">
        <form method="POST"
              action="<?= $isEdit ? url('pharmacy/medicines/'.$medicine['id'].'/update') : url('pharmacy/medicines/store') ?>"
              novalidate>
            <?= csrfField() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Medicine Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control <?= hasError('name') ?>"
                           value="<?= e($old('name')) ?>" required>
                    <?= validationError('name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Generic Name</label>
                    <input type="text" name="generic_name" class="form-control" value="<?= e($old('generic_name')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Brand Name</label>
                    <input type="text" name="brand_name" class="form-control" value="<?= e($old('brand_name')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $old('category_id')==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Dosage Form</label>
                    <select name="dosage_form" class="form-select">
                        <option value="">Select…</option>
                        <?php foreach (['tablet','capsule','syrup','injection','cream','inhaler','drops','sachet','suppository','patch','other'] as $f): ?>
                        <option value="<?= $f ?>" <?= $old('dosage_form')===$f?'selected':'' ?>><?= ucfirst($f) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Strength</label>
                    <input type="text" name="strength" class="form-control" placeholder="e.g. 500mg"
                           value="<?= e($old('strength')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Unit</label>
                    <input type="text" name="unit" class="form-control" placeholder="tablet, bottle…"
                           value="<?= e($old('unit','tablet')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Manufacturer</label>
                    <input type="text" name="manufacturer" class="form-control" value="<?= e($old('manufacturer')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Price per Unit (RWF) <span class="text-danger">*</span></label>
                    <input type="number" name="price_per_unit" class="form-control <?= hasError('price_per_unit') ?>"
                           min="0" step="0.01" value="<?= e($old('price_per_unit',0)) ?>" required>
                    <?= validationError('price_per_unit') ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Reorder Level <span class="text-danger">*</span></label>
                    <input type="number" name="reorder_level" class="form-control <?= hasError('reorder_level') ?>"
                           min="0" value="<?= e($old('reorder_level',10)) ?>" required>
                    <?= validationError('reorder_level') ?>
                </div>

                <?php if (!$isEdit): ?>
                <div class="col-md-4">
                    <label class="form-label">Initial Stock Quantity</label>
                    <input type="number" name="quantity_in_stock" class="form-control" min="0" value="<?= e($old('quantity_in_stock',0)) ?>">
                </div>
                <?php else: ?>
                <div class="col-md-4">
                    <label class="form-label">Current Stock</label>
                    <div class="form-control bg-light fw-bold"><?= number_format($medicine['quantity_in_stock']) ?> <?= e($medicine['unit']??'') ?></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Adjust Stock</label>
                    <div class="input-group">
                        <select name="adj_type" class="form-select form-select-sm" style="max-width:80px;">
                            <option value="in">+In</option>
                            <option value="out">-Out</option>
                        </select>
                        <input type="number" name="adj_quantity" class="form-control" min="0" value="0" placeholder="Qty">
                    </div>
                </div>
                <?php endif; ?>

                <div class="col-md-4">
                    <label class="form-label">Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control" value="<?= e($old('expiry_date')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Batch Number</label>
                    <input type="text" name="batch_number" class="form-control" value="<?= e($old('batch_number')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="active"       <?= $old('status','active')==='active'       ?'selected':'' ?>>Active</option>
                        <option value="inactive"     <?= $old('status','active')==='inactive'     ?'selected':'' ?>>Inactive</option>
                        <option value="discontinued" <?= $old('status','active')==='discontinued' ?'selected':'' ?>>Discontinued</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Requires Prescription</label>
                    <select name="requires_prescription" class="form-select">
                        <option value="1" <?= $old('requires_prescription',1)==1?'selected':'' ?>>Yes</option>
                        <option value="0" <?= $old('requires_prescription',1)==0?'selected':'' ?>>No</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2"><?= e($old('description')) ?></textarea>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update' : 'Add Medicine' ?></button>
                <a href="<?= url('pharmacy/medicines') ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>

        <?php if ($isEdit && !empty($movements)): ?>
        <hr>
        <h6 class="fw-semibold mb-2"><i class="bi bi-clock-history me-2"></i>Recent Stock Movements</h6>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Date</th><th>Type</th><th>Qty</th><th>Balance</th><th>Reference</th><th>By</th></tr></thead>
                <tbody>
                <?php foreach ($movements as $mv): ?>
                <tr>
                    <td><small><?= formatDateTime($mv['created_at']) ?></small></td>
                    <td><span class="badge bg-<?= $mv['type']==='in'?'success':'danger' ?>"><?= ucfirst($mv['type']) ?></span></td>
                    <td><?= $mv['quantity'] > 0 ? '+'.$mv['quantity'] : $mv['quantity'] ?></td>
                    <td><?= (int)$mv['balance_after'] ?></td>
                    <td><small><?= e($mv['reference']??'—') ?></small></td>
                    <td><small><?= e($mv['performed_by_name']??'—') ?></small></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>
</div>
