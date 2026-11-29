<?php /** @var array $settings */ ?>
<div class="page-header">
    <h4><i class="bi bi-gear me-2 text-primary"></i>System Settings</h4>
</div>

<form action="<?= url('admin/settings/update') ?>" method="POST" novalidate>
    <?= csrfField() ?>

    <div class="row g-4">

        <?php
        $groupIcons = [
            'general'       => ['bi-hospital', 'General'],
            'appointments'  => ['bi-calendar-check', 'Appointments'],
            'notifications' => ['bi-bell', 'Notifications'],
            'system'        => ['bi-cpu', 'System'],
        ];
        foreach ($settings as $group => $items):
            [$icon, $label] = $groupIcons[$group] ?? ['bi-gear', ucfirst($group)];
        ?>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-<?= $icon ?> me-2"></i><?= $label ?> Settings
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach ($items as $key => $setting): ?>
                        <div class="col-12">
                            <label class="form-label fw-semibold"><?= e($setting['label'] ?? ucwords(str_replace('_', ' ', $key))) ?></label>
                            <?php if ($setting['type'] === 'boolean'): ?>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox"
                                       name="settings[<?= e($key) ?>]"
                                       id="setting_<?= e($key) ?>"
                                       value="1"
                                       <?= $setting['value'] == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="setting_<?= e($key) ?>">
                                    <?= $setting['value'] == '1' ? 'Enabled' : 'Disabled' ?>
                                </label>
                                <!-- Send 0 when unchecked -->
                                <input type="hidden" name="settings_uncheck[<?= e($key) ?>]" value="0">
                            </div>
                            <?php elseif ($setting['type'] === 'number'): ?>
                            <input type="number" class="form-control form-control-sm"
                                   name="settings[<?= e($key) ?>]"
                                   value="<?= e($setting['value']) ?>">
                            <?php else: ?>
                            <input type="text" class="form-control form-control-sm"
                                   name="settings[<?= e($key) ?>]"
                                   value="<?= e($setting['value']) ?>">
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-2"></i>Save All Settings
        </button>
    </div>
</form>
