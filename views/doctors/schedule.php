<?php /** @var array $doctor */ /** @var array $schedule */ ?>

<?php
$days    = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$schedMap = [];
foreach ($schedule as $s) $schedMap[$s['day_of_week']] = $s;
?>

<div class="card">
    <div class="card-header fw-semibold">
        <i class="bi bi-calendar3 me-2 text-primary"></i>
        Weekly Schedule — <?= e($doctor['name']) ?>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= url('doctors/'.$doctor['id'].'/schedule') ?>">
            <?= csrfField() ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Slot (min)</th>
                            <th>Max Patients</th>
                            <th>Available</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php for ($d = 0; $d <= 6; $d++): $s = $schedMap[$d] ?? null; ?>
                        <tr>
                            <td class="fw-semibold"><?= $days[$d] ?></td>
                            <td>
                                <input type="hidden" name="schedules[<?= $d ?>][day_of_week]" value="<?= $d ?>">
                                <input type="time" name="schedules[<?= $d ?>][start_time]"
                                       class="form-control form-control-sm" style="width:120px;"
                                       value="<?= $s ? substr($s['start_time'],0,5) : '' ?>">
                            </td>
                            <td>
                                <input type="time" name="schedules[<?= $d ?>][end_time]"
                                       class="form-control form-control-sm" style="width:120px;"
                                       value="<?= $s ? substr($s['end_time'],0,5) : '' ?>">
                            </td>
                            <td>
                                <select name="schedules[<?= $d ?>][slot_minutes]" class="form-select form-select-sm" style="width:90px;">
                                    <?php foreach ([15,20,30,45,60] as $min): ?>
                                    <option value="<?= $min ?>" <?= ($s['slot_minutes']??30)==$min?'selected':'' ?>><?= $min ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="number" name="schedules[<?= $d ?>][max_patients]"
                                       class="form-control form-control-sm" style="width:80px;"
                                       min="1" max="50" value="<?= $s['max_patients'] ?? 10 ?>">
                            </td>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox"
                                           name="schedules[<?= $d ?>][is_available]" value="1"
                                           <?= ($s['is_available']??0) ? 'checked' : '' ?>>
                                </div>
                            </td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Schedule</button>
                <a href="<?= url('doctors/'.$doctor['id']) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
