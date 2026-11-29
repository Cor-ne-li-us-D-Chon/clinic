<?php $preDoc = $preDoctor ?? null; ?>

<div class="d-flex align-items-center gap-2 mb-4">
    <a href="<?= BASE_URL ?>/portal/appointments"
       class="btn-portal-outline" style="padding:.35rem .75rem;font-size:12.5px;">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 style="font-weight:800;color:var(--portal-text);margin:0;">Book an Appointment</h4>
</div>

<!-- Step indicator -->
<div class="booking-steps mb-4">
    <div class="booking-step active" id="step-ind-1">
        <div class="booking-step-num">1</div><span>Choose Doctor</span>
    </div>
    <div class="booking-step-line" id="line-1-2"></div>
    <div class="booking-step" id="step-ind-2">
        <div class="booking-step-num">2</div><span>Pick Date &amp; Time</span>
    </div>
    <div class="booking-step-line" id="line-2-3"></div>
    <div class="booking-step" id="step-ind-3">
        <div class="booking-step-num">3</div><span>Confirm</span>
    </div>
</div>

<form action="<?= BASE_URL ?>/portal/appointments/store" method="POST" id="booking-form">
    <?= csrfField() ?>
    <!-- All hidden fields — only ONE of each name -->
    <input type="hidden" name="doctor_id"        id="hidden-doctor-id"  value="<?= $preDoc ? (int)$preDoc['id'] : '' ?>">
    <input type="hidden" name="department_id"    id="hidden-dept-id"    value="">
    <input type="hidden" name="appointment_date" id="hidden-appt-date"  value="">
    <input type="hidden" name="appointment_time" id="hidden-appt-time"  value="">

    <!-- ══ STEP 1 — Department & Doctor ══════════════════════════════════ -->
    <div class="portal-card mb-3" id="card-step1">
        <div class="portal-card-header">
            <span><i class="bi bi-building me-2" style="color:var(--portal-primary);"></i>
                Step 1 — Choose a Department &amp; Doctor</span>
        </div>
        <div class="portal-card-body">
            <div class="mb-3">
                <label class="form-label">Department / Specialty</label>
                <select class="form-select" id="dept-select">
                    <option value="">— Select a department —</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>"
                        <?= ($preDoc && $preDoc['department_id'] == $d['id']) ? 'selected' : '' ?>>
                        <?= e($d['name']) ?>
                        <?php if ((int)($d['doctor_count'] ?? 0) > 0): ?>
                            (<?= $d['doctor_count'] ?> doctor<?= $d['doctor_count'] != 1 ? 's' : '' ?>)
                        <?php endif; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="doctor-section" style="<?= $preDoc ? '' : 'display:none;' ?>">
                <label class="form-label mb-2">Select a Doctor</label>
                <div class="row g-3" id="doctor-list"></div>
                <div id="doctor-loading" style="display:none;text-align:center;padding:1.5rem;">
                    <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                    <span style="font-size:13px;color:var(--portal-text-muted);">Loading doctors…</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ STEP 2 — Schedule + Date + Slots ══════════════════════════════ -->
    <div id="card-step2" style="display:none;">

        <!-- Doctor info banner -->
        <div id="selected-doctor-banner"
             style="background:linear-gradient(135deg,var(--portal-primary-light),rgba(37,99,235,0.06));
                    border:1.5px solid rgba(14,165,233,0.2);border-radius:var(--portal-radius);
                    padding:1rem 1.25rem;margin-bottom:.75rem;
                    display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
            <img id="banner-avatar" src="" alt=""
                 style="width:52px;height:52px;border-radius:50%;object-fit:cover;
                        flex-shrink:0;border:2px solid rgba(14,165,233,0.3);">
            <div class="flex-fill">
                <div id="banner-name"  style="font-size:15px;font-weight:800;color:var(--portal-text);"></div>
                <div id="banner-spec"  style="font-size:12.5px;color:var(--portal-text-muted);margin-top:2px;"></div>
                <div id="banner-fee"   style="font-size:12px;color:var(--portal-primary);font-weight:600;margin-top:2px;"></div>
            </div>
            <button type="button" id="change-doctor-btn" class="btn-portal-outline"
                    style="font-size:12px;padding:.3rem .85rem;">
                <i class="bi bi-arrow-left me-1"></i>Change Doctor
            </button>
        </div>

        <!-- Weekly schedule -->
        <div class="portal-card mb-3">
            <div class="portal-card-header">
                <span><i class="bi bi-clock-history me-2" style="color:var(--portal-primary);"></i>
                    Doctor's Weekly Schedule</span>
                <span id="schedule-loading" style="font-size:12px;color:var(--portal-text-muted);">
                    <span class="spinner-border spinner-border-sm me-1"></span>Loading…
                </span>
            </div>
            <div class="portal-card-body">
                <div id="no-schedule-notice" style="display:none;text-align:center;padding:1.5rem;
                          color:var(--portal-text-muted);">
                    <i class="bi bi-calendar-x d-block mb-2" style="font-size:2rem;opacity:.4;"></i>
                    <div style="font-size:13px;">This doctor has no schedule configured yet.<br>
                        Please contact the clinic to book manually.</div>
                </div>
                <div id="weekly-grid" class="row g-2 mb-3"></div>
                <div id="upcoming-dates-wrap" style="display:none;">
                    <div style="font-size:11.5px;font-weight:700;color:var(--portal-text-muted);
                                text-transform:uppercase;letter-spacing:.06em;margin-bottom:.5rem;">
                        Next Available Dates
                    </div>
                    <div id="upcoming-dates" style="display:flex;flex-wrap:wrap;gap:.4rem;"></div>
                </div>
            </div>
        </div>

        <!-- Date + Slots -->
        <div class="portal-card mb-3">
            <div class="portal-card-header">
                <span><i class="bi bi-calendar3 me-2" style="color:var(--portal-primary);"></i>
                    Step 2 — Pick a Date &amp; Time Slot</span>
            </div>
            <div class="portal-card-body">
                <div class="row g-3">

                    <!-- Date picker -->
                    <div class="col-md-4">
                        <label class="form-label">Appointment Date</label>
                        <input type="date" id="appt-date" class="form-control"
                               min="<?= date('Y-m-d') ?>"
                               max="<?= date('Y-m-d', strtotime('+3 months')) ?>">
                        <div id="date-hint"
                             style="margin-top:.4rem;font-size:11.5px;color:var(--portal-text-muted);">
                            Only working days are selectable.
                        </div>
                    </div>

                    <!-- Slot picker -->
                    <div class="col-md-8">
                        <label class="form-label">
                            Available Time Slots
                            <span id="slot-count-badge"
                                  style="display:none;margin-left:.4rem;font-size:11px;font-weight:600;
                                         padding:2px 8px;border-radius:20px;
                                         background:var(--portal-primary-light);
                                         color:var(--portal-primary);"></span>
                        </label>

                        <div id="slots-pick-date"
                             style="padding:.75rem;background:#f8fbff;border-radius:8px;
                                    font-size:13px;color:var(--portal-text-muted);">
                            <i class="bi bi-hand-index me-1"></i>Pick a date above to see available slots.
                        </div>

                        <div id="slots-loading" style="display:none;padding:.75rem;">
                            <span class="spinner-border spinner-border-sm text-primary me-2"></span>
                            <span style="font-size:13px;color:var(--portal-text-muted);">Loading slots…</span>
                        </div>

                        <div id="slots-no-schedule"
                             style="display:none;padding:.75rem;background:rgba(245,158,11,.07);
                                    border-left:3px solid var(--portal-warning);border-radius:0 8px 8px 0;
                                    font-size:13px;color:#92400e;">
                            <i class="bi bi-calendar-x me-1"></i>
                            <span id="slots-no-schedule-msg">Doctor is not available on this day.</span>
                        </div>

                        <div id="slots-full"
                             style="display:none;padding:.75rem;background:rgba(239,68,68,.07);
                                    border-left:3px solid var(--portal-danger);border-radius:0 8px 8px 0;
                                    font-size:13px;color:#b91c1c;">
                            <i class="bi bi-slash-circle me-1"></i>
                            All slots are booked for this date. Please pick another day.
                        </div>

                        <div id="slot-grid" class="slot-grid" style="display:none;"></div>

                        <!-- Selected slot chip — NOTE: only display:none once, no duplicate -->
                        <div id="slot-selected-chip"
                             style="display:none;margin-top:.65rem;padding:.5rem .85rem;
                                    background:var(--portal-primary);border-radius:8px;
                                    color:#fff;font-size:13px;font-weight:600;
                                    align-items:center;gap:.5rem;">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Selected: <span id="slot-selected-label"></span></span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- ══ STEP 3 — Confirm ═══════════════════════════════════════════════ -->
    <div class="portal-card" id="card-step3" style="display:none;">
        <div class="portal-card-header">
            <span><i class="bi bi-check2-square me-2" style="color:var(--portal-primary);"></i>
                Step 3 — Confirm Your Booking</span>
        </div>
        <div class="portal-card-body">

            <!-- Summary -->
            <div style="background:#f8fbff;border:1.5px solid var(--portal-border);
                        border-radius:var(--portal-radius-lg);padding:1.1rem 1.25rem;margin-bottom:1.25rem;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;
                            letter-spacing:.06em;color:var(--portal-text-muted);margin-bottom:.65rem;">
                    Booking Summary
                </div>
                <div class="row g-2" style="font-size:13.5px;">
                    <div class="col-sm-6 d-flex gap-2">
                        <i class="bi bi-person-badge" style="color:var(--portal-primary);margin-top:2px;"></i>
                        <div>
                            <div style="font-size:11px;color:var(--portal-text-muted);">Doctor</div>
                            <div style="font-weight:700;" id="confirm-doctor">—</div>
                        </div>
                    </div>
                    <div class="col-sm-6 d-flex gap-2">
                        <i class="bi bi-building" style="color:var(--portal-primary);margin-top:2px;"></i>
                        <div>
                            <div style="font-size:11px;color:var(--portal-text-muted);">Department</div>
                            <div style="font-weight:700;" id="confirm-dept">—</div>
                        </div>
                    </div>
                    <div class="col-sm-6 d-flex gap-2">
                        <i class="bi bi-calendar3" style="color:var(--portal-primary);margin-top:2px;"></i>
                        <div>
                            <div style="font-size:11px;color:var(--portal-text-muted);">Date</div>
                            <div style="font-weight:700;" id="confirm-date">—</div>
                        </div>
                    </div>
                    <div class="col-sm-6 d-flex gap-2">
                        <i class="bi bi-clock" style="color:var(--portal-primary);margin-top:2px;"></i>
                        <div>
                            <div style="font-size:11px;color:var(--portal-text-muted);">Time</div>
                            <div style="font-weight:700;" id="confirm-time">—</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Appointment Type</label>
                    <select name="type" class="form-select" required>
                        <option value="consultation">Consultation</option>
                        <option value="follow_up">Follow-up</option>
                        <option value="routine_checkup">Routine Check-up</option>
                        <option value="specialist">Specialist Visit</option>
                        <option value="emergency">Emergency</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">
                        Reason for Visit
                        <span style="font-weight:400;color:var(--portal-text-muted);">(optional)</span>
                    </label>
                    <textarea name="reason" class="form-control" rows="3"
                        placeholder="Briefly describe your symptoms or the reason for your visit…"></textarea>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4 flex-wrap">
                <button type="submit" class="btn-portal" id="submit-btn">
                    <i class="bi bi-calendar-check"></i> Confirm Booking
                </button>
                <button type="button" class="btn-portal-outline" id="back-to-step2-btn">
                    <i class="bi bi-arrow-left"></i> Back
                </button>
                <a href="<?= BASE_URL ?>/portal/appointments" class="btn-portal-outline">Cancel</a>
            </div>
        </div>
    </div>

</form>

<?php if ($preDoc): ?>
<script>
window._preDoctor = {
    id:               <?= (int)$preDoc['id'] ?>,
    name:             <?= json_encode($preDoc['name']) ?>,
    specialization:   <?= json_encode($preDoc['specialization'] ?? '') ?>,
    department_name:  <?= json_encode($preDoc['department_name'] ?? '') ?>,
    consultation_fee: <?= json_encode($preDoc['consultation_fee'] ?? '0') ?>,
    photo:            <?= json_encode($preDoc['photo'] ?? '') ?>
};
</script>
<?php endif; ?>
