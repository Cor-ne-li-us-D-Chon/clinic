<?php /** @var array $invoice */ /** @var array $items */ /** @var array $payments */ ?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold"><?= e($invoice['invoice_no']) ?></h4>
        <div class="text-muted small"><?= e($invoice['patient_name']??'—') ?> &middot; <?= formatDate($invoice['created_at']) ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('billing/'.$invoice['id'].'/receipt') ?>" class="btn btn-outline-secondary btn-sm" target="_blank">
            <i class="bi bi-printer me-1"></i>Print Receipt
        </a>
        <?= statusBadge($invoice['payment_status']) ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">

        <!-- Items -->
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-list-ul me-2 text-primary"></i>Invoice Items</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Type</th><th>Description</th><th>Qty</th><th>Unit Price</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><span class="badge bg-light text-dark border" style="font-size:10px;"><?= ucfirst(str_replace('_',' ',$item['item_type'])) ?></span></td>
                        <td><?= e($item['description']) ?></td>
                        <td><?= number_format($item['quantity'],2) ?></td>
                        <td><?= formatMoney($item['unit_price']) ?></td>
                        <td class="text-end fw-semibold"><?= formatMoney($item['total_price']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end"><?= formatMoney($invoice['subtotal']) ?></td></tr>
                        <?php if ($invoice['discount_amount'] > 0): ?>
                        <tr><td colspan="4" class="text-end text-danger">Discount</td><td class="text-end text-danger">- <?= formatMoney($invoice['discount_amount']) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($invoice['tax_amount'] > 0): ?>
                        <tr><td colspan="4" class="text-end">Tax (<?= $invoice['tax_rate'] ?>%)</td><td class="text-end"><?= formatMoney($invoice['tax_amount']) ?></td></tr>
                        <?php endif; ?>
                        <tr class="fw-bold"><td colspan="4" class="text-end fs-6">Total</td><td class="text-end fs-6"><?= formatMoney($invoice['total_amount']) ?></td></tr>
                        <tr class="text-success"><td colspan="4" class="text-end">Amount Paid</td><td class="text-end"><?= formatMoney($invoice['amount_paid']) ?></td></tr>
                        <tr class="<?= $invoice['balance_due']>0?'text-danger fw-bold':'' ?>"><td colspan="4" class="text-end">Balance Due</td><td class="text-end"><?= formatMoney($invoice['balance_due']) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Payment History -->
        <?php if (!empty($payments)): ?>
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-clock-history me-2 text-success"></i>Payment History</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Payment #</th><th>Amount</th><th>Method</th><th>Date</th><th>Received By</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $pay): ?>
                    <tr>
                        <td><code class="small"><?= e($pay['payment_no']) ?></code></td>
                        <td class="fw-semibold text-success"><?= formatMoney($pay['amount_paid']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= ucfirst(str_replace('_',' ',$pay['payment_method'])) ?></span></td>
                        <td><?= formatDate($pay['payment_date']) ?></td>
                        <td><small><?= e($pay['received_by_name']??'—') ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <div class="col-lg-4">

        <!-- Patient Info -->
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-person me-2 text-info"></i>Patient</div>
            <div class="card-body" style="font-size:13px;">
                <div class="fw-semibold"><?= e($invoice['patient_name']??'—') ?></div>
                <div class="text-muted"><?= e($invoice['patient_code']??'') ?></div>
                <div><?= e($invoice['patient_phone']??'') ?></div>
                <?php if ($invoice['patient_address']): ?>
                <div class="text-muted"><?= e($invoice['patient_address']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Add Payment -->
        <?php if ($invoice['balance_due'] > 0 && $invoice['payment_status'] !== 'cancelled'): ?>
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-cash me-2 text-success"></i>Record Payment</div>
            <div class="card-body">
                <form method="POST" action="<?= url('billing/'.$invoice['id'].'/payment') ?>">
                    <?= csrfField() ?>
                    <div class="mb-2">
                        <label class="form-label small">Amount (max: <?= formatMoney($invoice['balance_due']) ?>)</label>
                        <input type="number" name="amount_paid" class="form-control form-control-sm"
                               min="1" max="<?= $invoice['balance_due'] ?>" step="0.01"
                               value="<?= $invoice['balance_due'] ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Payment Method</label>
                        <select name="payment_method" class="form-select form-select-sm">
                            <?php foreach (['cash'=>'Cash','card'=>'Card','mobile_money'=>'Mobile Money','bank_transfer'=>'Bank Transfer','insurance'=>'Insurance','waiver'=>'Waiver'] as $v=>$l): ?>
                            <option value="<?= $v ?>"><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Transaction Reference</label>
                        <input type="text" name="transaction_ref" class="form-control form-control-sm" placeholder="Optional">
                    </div>
                    <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-check-circle me-1"></i>Record Payment</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Notes -->
        <?php if ($invoice['notes']): ?>
        <div class="card">
            <div class="card-header fw-semibold">Notes</div>
            <div class="card-body" style="font-size:13px;"><?= e($invoice['notes']) ?></div>
        </div>
        <?php endif; ?>

    </div>
</div>
