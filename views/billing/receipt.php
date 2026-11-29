<?php /** @var array $invoice */ /** @var array $items */ /** @var array $payments */ /** @var array $clinicSettings */ ?>

<div class="container py-4" style="max-width:700px;">

    <!-- Header -->
    <div class="text-center mb-4">
        <h4 class="fw-bold"><?= e($clinicSettings['clinic_name'] ?? APP_NAME) ?></h4>
        <div class="text-muted"><?= e($clinicSettings['clinic_address'] ?? '') ?></div>
        <div class="text-muted"><?= e($clinicSettings['clinic_phone'] ?? '') ?> &middot; <?= e($clinicSettings['clinic_email'] ?? '') ?></div>
        <hr>
        <h5 class="fw-bold">RECEIPT / INVOICE</h5>
    </div>

    <!-- Invoice Info -->
    <div class="row mb-3">
        <div class="col-6">
            <strong>Invoice #:</strong> <?= e($invoice['invoice_no']) ?><br>
            <strong>Date:</strong> <?= formatDate($invoice['created_at']) ?><br>
            <strong>Status:</strong> <?= ucfirst($invoice['payment_status']) ?>
        </div>
        <div class="col-6 text-end">
            <strong>Patient:</strong> <?= e($invoice['patient_name']??'—') ?><br>
            <strong>ID:</strong> <?= e($invoice['patient_code']??'') ?><br>
            <strong>Phone:</strong> <?= e($invoice['patient_phone']??'') ?>
        </div>
    </div>

    <!-- Items -->
    <table class="table table-bordered table-sm mb-3">
        <thead class="table-dark">
            <tr><th>Description</th><th class="text-center">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
        <tr>
            <td><?= e($item['description']) ?></td>
            <td class="text-center"><?= number_format($item['quantity'],2) ?></td>
            <td class="text-end"><?= formatMoney($item['unit_price']) ?></td>
            <td class="text-end"><?= formatMoney($item['total_price']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end"><?= formatMoney($invoice['subtotal']) ?></td></tr>
            <?php if ($invoice['discount_amount'] > 0): ?>
            <tr><td colspan="3" class="text-end text-danger">Discount</td><td class="text-end text-danger">- <?= formatMoney($invoice['discount_amount']) ?></td></tr>
            <?php endif; ?>
            <?php if ($invoice['tax_amount'] > 0): ?>
            <tr><td colspan="3" class="text-end">Tax</td><td class="text-end"><?= formatMoney($invoice['tax_amount']) ?></td></tr>
            <?php endif; ?>
            <tr class="fw-bold"><td colspan="3" class="text-end">TOTAL</td><td class="text-end"><?= formatMoney($invoice['total_amount']) ?></td></tr>
            <tr class="text-success"><td colspan="3" class="text-end">Amount Paid</td><td class="text-end"><?= formatMoney($invoice['amount_paid']) ?></td></tr>
            <tr class="<?= $invoice['balance_due']>0?'text-danger fw-bold':'' ?>"><td colspan="3" class="text-end">Balance Due</td><td class="text-end"><?= formatMoney($invoice['balance_due']) ?></td></tr>
        </tfoot>
    </table>

    <!-- Payments -->
    <?php if (!empty($payments)): ?>
    <h6 class="fw-semibold">Payment History</h6>
    <table class="table table-sm table-bordered mb-3">
        <thead><tr><th>Payment #</th><th>Amount</th><th>Method</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $pay): ?>
        <tr>
            <td><?= e($pay['payment_no']) ?></td>
            <td><?= formatMoney($pay['amount_paid']) ?></td>
            <td><?= ucfirst(str_replace('_',' ',$pay['payment_method'])) ?></td>
            <td><?= formatDate($pay['payment_date']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="text-center text-muted small mt-4">
        <p>Thank you for choosing <?= e($clinicSettings['clinic_name'] ?? APP_NAME) ?>.</p>
        <p>This is a computer-generated receipt. No signature required.</p>
        <p>Printed: <?= date('d/m/Y H:i') ?></p>
    </div>

</div>
