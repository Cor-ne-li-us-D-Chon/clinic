<?php /** @var array $patients */ ?>
<div class="container py-4">
    <div class="text-center mb-4">
        <h4><?= e(APP_NAME) ?> — Patient List</h4>
        <p class="text-muted">Generated: <?= date('d/m/Y H:i') ?></p>
    </div>
    <table class="table table-bordered table-sm">
        <thead class="table-dark">
            <tr><th>#</th><th>Patient ID</th><th>Name</th><th>Phone</th><th>Gender</th><th>Age</th><th>Blood</th><th>City</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($patients as $i => $p): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= e($p['patient_id']) ?></td>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['phone']) ?></td>
                <td class="text-capitalize"><?= e($p['gender']) ?></td>
                <td><?= calculateAge($p['date_of_birth']) ?></td>
                <td><?= e($p['blood_group']??'') ?></td>
                <td><?= e($p['city']??'') ?></td>
                <td class="text-capitalize"><?= e($p['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="text-muted small">Total: <?= count($patients) ?> patients</p>
</div>
