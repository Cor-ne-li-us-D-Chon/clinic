<?php /** @var array $patient */ ?>
<div class="container py-4">
    <div class="card border-2" style="max-width:400px;margin:auto;">
        <div class="card-header bg-primary text-white text-center py-3">
            <h5 class="mb-0"><?= e(APP_NAME) ?></h5>
            <small>University of Lay Adventists of Kigali – Nyanza Campus</small>
        </div>
        <div class="card-body text-center">
            <img src="<?= avatarUrl($patient['photo']??null, $patient['name']) ?>"
                 class="rounded-circle mb-2" style="width:80px;height:80px;object-fit:cover;border:3px solid #0d6efd;">
            <h5 class="mb-0"><?= e($patient['name']) ?></h5>
            <div class="text-muted mb-2"><?= e($patient['patient_id']) ?></div>
            <table class="table table-sm table-borderless text-start mb-0">
                <tr><td class="text-muted">Gender</td><td class="text-capitalize"><?= e($patient['gender']) ?></td></tr>
                <tr><td class="text-muted">DOB</td><td><?= formatDate($patient['date_of_birth']) ?> (<?= calculateAge($patient['date_of_birth']) ?>y)</td></tr>
                <tr><td class="text-muted">Blood Group</td><td><?= e($patient['blood_group']??'Unknown') ?></td></tr>
                <tr><td class="text-muted">Phone</td><td><?= e($patient['phone']) ?></td></tr>
                <?php if ($patient['emergency_contact_name']): ?>
                <tr><td class="text-muted">Emergency</td><td><?= e($patient['emergency_contact_name']) ?> (<?= e($patient['emergency_contact_phone']??'') ?>)</td></tr>
                <?php endif; ?>
                <?php if ($patient['allergies']): ?>
                <tr><td class="text-muted">Allergies</td><td class="text-danger"><?= e($patient['allergies']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
        <div class="card-footer text-center text-muted small">
            Registered: <?= formatDate($patient['created_at']) ?>
        </div>
    </div>
</div>
