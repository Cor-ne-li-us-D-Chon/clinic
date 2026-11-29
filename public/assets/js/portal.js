/**
 * Patient Portal — JavaScript
 */
document.addEventListener('DOMContentLoaded', function () {

    // ─── Sidebar toggle (mobile) ───────────────────────────────
    const sidebar  = document.getElementById('portal-sidebar');
    const openBtn  = document.getElementById('portal-sidebar-open');
    const closeBtn = document.getElementById('portal-sidebar-close');
    const overlay  = document.getElementById('portal-overlay');

    function openSidebar()  { sidebar?.classList.add('open'); overlay?.classList.add('active'); document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar?.classList.remove('open'); overlay?.classList.remove('active'); document.body.style.overflow = ''; }

    openBtn?.addEventListener('click', openSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });

    // ─── Live clock ────────────────────────────────────────────
    const clock = document.getElementById('portal-clock');
    if (clock) {
        const days   = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        function tick() {
            const n  = new Date();
            let h    = n.getHours(), mi = String(n.getMinutes()).padStart(2,'0');
            const ap = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            clock.textContent = `${days[n.getDay()]}, ${n.getDate()} ${months[n.getMonth()]} ${n.getFullYear()} · ${h}:${mi} ${ap}`;
        }
        tick(); setInterval(tick, 1000);
    }

    // ─── Auto-dismiss alerts ───────────────────────────────────
    document.querySelectorAll('.alert:not(.alert-permanent)').forEach(a => {
        setTimeout(() => bootstrap.Alert.getOrCreateInstance(a)?.close(), 5000);
    });

    // ─── Entrance animations ───────────────────────────────────
    document.querySelectorAll('.portal-stat').forEach((el, i) => {
        el.style.animationDelay = (i * 0.07) + 's';
        el.classList.add('portal-fade-in');
    });
    document.querySelectorAll('.portal-card').forEach((el, i) => {
        el.style.animationDelay = (i * 0.05 + 0.1) + 's';
        el.classList.add('portal-fade-in');
    });

    // ─── Confirm before cancel ─────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
        });
    });

    // ─── Booking page wiring ───────────────────────────────────
    const deptSelect = document.getElementById('dept-select');
    if (deptSelect) {
        deptSelect.addEventListener('change', function () {
            if (this.value) PortalBooking.loadDoctors(this.value);
        });
    }

    // "Change Doctor" button → go back to step 1
    const changeDocBtn = document.getElementById('change-doctor-btn');
    if (changeDocBtn) {
        changeDocBtn.addEventListener('click', function () {
            document.getElementById('card-step2') && (document.getElementById('card-step2').style.display = 'none');
            document.getElementById('card-step3') && (document.getElementById('card-step3').style.display = 'none');
            document.getElementById('card-step1') && (document.getElementById('card-step1').style.display = '');
            // Reset step indicators
            [1,2,3].forEach(n => {
                const el = document.getElementById('step-ind-' + n);
                if (!el) return;
                el.classList.remove('active','done');
                if (n === 1) el.classList.add('active');
                const num = el.querySelector('.booking-step-num');
                if (num) num.textContent = n;
            });
            ['line-1-2','line-2-3'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.background = 'var(--portal-border)';
            });
        });
    }

    // "Back" button in step 3 → return to step 2
    const backToStep2 = document.getElementById('back-to-step2-btn');
    if (backToStep2) {
        backToStep2.addEventListener('click', function () {
            const s1 = document.getElementById('card-step1');
            const s3 = document.getElementById('card-step3');
            if (s3) s3.style.display = 'none';
            if (s1) s1.style.display = '';   // show doctor selector again
            // Reset step indicator to 2
            [1,2,3].forEach(n => {
                const el = document.getElementById('step-ind-' + n);
                if (!el) return;
                el.classList.remove('active','done');
                if (n < 2)  el.classList.add('done');
                if (n === 2) el.classList.add('active');
                const num = el.querySelector('.booking-step-num');
                if (num) num.innerHTML = n < 2 ? '<i class="bi bi-check2"></i>' : String(n);
            });
            const l12 = document.getElementById('line-1-2');
            const l23 = document.getElementById('line-2-3');
            if (l12) l12.style.background = 'var(--portal-success, #10b981)';
            if (l23) l23.style.background = 'var(--portal-border)';
        });
    }

    // Submit: prevent double-submit
    const bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function (e) {
            const time = document.getElementById('hidden-appt-time').value;
            const date = document.getElementById('hidden-appt-date').value;
            const doc  = document.getElementById('hidden-doctor-id').value;
            if (!doc || !date || !time) {
                e.preventDefault();
                alert('Please complete all steps: select a doctor, date, and time slot.');
                return;
            }
            const btn = document.getElementById('submit-btn');
            if (btn) {
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Booking…';
                btn.disabled = true;
            }
        });
    }

    // Pre-selected doctor (when arriving from ?doctor_id=)
    if (window._preDoctor) {
        setTimeout(() => PortalBooking.selectDoctor(_preDoctor.id, _preDoctor), 100);
    }

    // ─── Tooltip init ──────────────────────────────────────────
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

    // ─── Password toggle ───────────────────────────────────────
    document.querySelectorAll('[data-toggle-pw]').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = document.getElementById(this.dataset.togglePw);
            const icon  = this.querySelector('i');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text'; icon && (icon.className = 'bi bi-eye-slash');
            } else {
                input.type = 'password'; icon && (icon.className = 'bi bi-eye');
            }
        });
    });

    // ─── Form submit loading state ─────────────────────────────
    document.querySelectorAll('form[data-loading]').forEach(form => {
        form.addEventListener('submit', function() {
            const btn = this.querySelector('[type="submit"]');
            if (!btn || btn.disabled) return;
            btn.dataset.original = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Please wait…';
            btn.disabled = true;
            setTimeout(() => { if (btn.disabled) { btn.innerHTML = btn.dataset.original; btn.disabled = false; } }, 12000);
        });
    });
});

// ─── Booking wizard helpers ────────────────────────────────────────────────
window.PortalBooking = (function () {

    /* ── Internal state ──────────────────────────────────────── */
    let _doctorId          = null;
    let _doctorName        = '';
    let _doctorDept        = '';
    let _workingDays       = [];
    let _availability      = [];
    let _selectedDate      = '';
    let _selectedTime      = '';
    let _selectedTimeLabel = '';
    let _dateChangeHandler = null;   // named ref so we can remove it cleanly

    /* ── DOM helpers ─────────────────────────────────────────── */
    const $  = id => document.getElementById(id);
    const qs = sel => document.querySelector(sel);

    /* ── Step navigation ─────────────────────────────────────── */
    function goStep1() {
        $('card-step2') && ($('card-step2').style.display = 'none');
        $('card-step3') && ($('card-step3').style.display = 'none');
        $('card-step1') && ($('card-step1').style.display = '');
        _setStepIndicator(1);
    }

    function goStep2() {
        $('card-step1') && ($('card-step1').style.display = '');
        $('card-step2') && ($('card-step2').style.display = '');
        $('card-step3') && ($('card-step3').style.display = 'none');
        _setStepIndicator(2);
    }

    function goStep3() {
        // Keep step 1 hidden (doctor already chosen), keep step 2 visible for slot reference
        $('card-step1') && ($('card-step1').style.display = 'none');
        $('card-step2') && ($('card-step2').style.display = '');
        $('card-step3') && ($('card-step3').style.display = '');
        _setStepIndicator(3);
        // Populate summary
        if ($('confirm-doctor')) $('confirm-doctor').textContent = 'Dr. ' + _doctorName;
        if ($('confirm-dept'))   $('confirm-dept').textContent   = _doctorDept || '—';
        if ($('confirm-date'))   $('confirm-date').textContent   = _formatDateLabel(_selectedDate);
        if ($('confirm-time'))   $('confirm-time').textContent   = _selectedTimeLabel;
    }

    function _setStepIndicator(active) {
        [1,2,3].forEach(n => {
            const el = $('step-ind-' + n);
            if (!el) return;
            el.classList.remove('active','done');
            if (n < active)  el.classList.add('done');
            if (n === active) el.classList.add('active');
            // Update step number/check icon
            const num = el.querySelector('.booking-step-num');
            if (num) {
                if (n < active)  num.innerHTML = '<i class="bi bi-check2"></i>';
                else             num.textContent = n;
            }
        });
        // Colour the connector lines
        const l12 = $('line-1-2'), l23 = $('line-2-3');
        if (l12) l12.style.background = active >= 2 ? 'var(--portal-success)' : 'var(--portal-border)';
        if (l23) l23.style.background = active >= 3 ? 'var(--portal-success)' : 'var(--portal-border)';
    }

    /* ── Load doctors for a department ──────────────────────── */
    function loadDoctors(deptId) {
        if (!deptId) return;
        $('hidden-dept-id').value = deptId;

        const wrap    = $('doctor-list');
        const loading = $('doctor-loading');
        const section = $('doctor-section');
        if (!wrap) return;

        section.style.display = '';
        wrap.innerHTML        = '';
        loading.style.display = '';

        fetch(PORTAL.baseUrl + '/portal/appointments/doctors?department_id=' + deptId, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(doctors => {
                loading.style.display = 'none';
                if (!doctors.length) {
                    wrap.innerHTML = `<div class="col-12">
                        <p style="font-size:13px;color:var(--portal-text-muted);padding:.5rem 0;">
                            No active doctors in this department.
                        </p></div>`;
                    return;
                }
                wrap.innerHTML = doctors.map(d => {
                    const photo = d.photo
                        ? PORTAL.baseUrl + '/public/uploads/' + d.photo
                        : PORTAL.baseUrl + '/public/assets/images/default-avatar.svg';
                    const fee = d.consultation_fee
                        ? 'RWF ' + Number(d.consultation_fee).toLocaleString()
                        : '';
                    const exp = d.experience_years
                        ? d.experience_years + ' yr' + (d.experience_years != 1 ? 's' : '') + ' exp.'
                        : '';
                    const sched = d.schedule_days > 0
                        ? `<span style="font-size:10.5px;background:rgba(16,185,129,.1);color:#047857;
                                        padding:2px 7px;border-radius:20px;font-weight:600;">
                                <i class="bi bi-calendar-check me-1"></i>${d.schedule_days} day${d.schedule_days!=1?'s':''}/wk
                           </span>`
                        : `<span style="font-size:10.5px;background:rgba(239,68,68,.08);color:#b91c1c;
                                        padding:2px 7px;border-radius:20px;font-weight:600;">
                                <i class="bi bi-calendar-x me-1"></i>No schedule
                           </span>`;

                    return `<div class="col-sm-6 col-md-4">
                        <div class="doctor-card h-100"
                             style="cursor:pointer;transition:border .15s,box-shadow .15s;"
                             id="doc-card-${d.id}"
                             onclick="PortalBooking.selectDoctor(${d.id}, ${JSON.stringify(d)})">
                            <img src="${photo}"
                                 class="doctor-card-avatar"
                                 onerror="this.src='${PORTAL.baseUrl}/public/assets/images/default-avatar.svg'">
                            <div class="doctor-card-name">Dr. ${escapeHtml(d.name)}</div>
                            <div class="doctor-card-spec">${escapeHtml(d.specialization || '')}</div>
                            <div class="doctor-card-dept">${escapeHtml(d.department_name || '')}</div>
                            <div style="margin-top:.5rem;display:flex;flex-wrap:wrap;gap:.3rem;justify-content:center;">
                                ${sched}
                                ${fee ? `<span style="font-size:10.5px;background:rgba(14,165,233,.1);color:var(--portal-primary);
                                                       padding:2px 7px;border-radius:20px;font-weight:600;">
                                             <i class="bi bi-cash me-1"></i>${fee}
                                         </span>` : ''}
                                ${exp ? `<span style="font-size:10.5px;background:rgba(107,114,128,.1);color:#475569;
                                                       padding:2px 7px;border-radius:20px;font-weight:600;">
                                             ${exp}
                                         </span>` : ''}
                            </div>
                        </div>
                    </div>`;
                }).join('');
            })
            .catch(() => {
                loading.style.display = 'none';
                wrap.innerHTML = `<div class="col-12">
                    <p style="font-size:13px;color:var(--portal-danger);">Failed to load doctors. Please refresh.</p>
                </div>`;
            });
    }

    /* ── Select a doctor → load schedule ────────────────────── */
    function selectDoctor(id, doctorData) {
        _doctorId   = id;
        _doctorName = doctorData.name || '';
        _doctorDept = doctorData.department_name || '';

        $('hidden-doctor-id').value = id;

        // Highlight selected card
        document.querySelectorAll('.doctor-card').forEach(c => {
            c.style.border     = '1.5px solid var(--portal-border)';
            c.style.boxShadow  = '';
        });
        const card = $('doc-card-' + id);
        if (card) {
            card.style.border    = '2px solid var(--portal-primary)';
            card.style.boxShadow = '0 4px 16px rgba(14,165,233,.2)';
        }

        // Populate banner
        const photo = doctorData.photo
            ? PORTAL.baseUrl + '/public/uploads/' + doctorData.photo
            : PORTAL.baseUrl + '/public/assets/images/default-avatar.svg';
        if ($('banner-avatar')) $('banner-avatar').src = photo;
        if ($('banner-name'))   $('banner-name').textContent = 'Dr. ' + _doctorName;
        if ($('banner-spec'))   $('banner-spec').textContent = (doctorData.specialization || '') + (doctorData.department_name ? '  ·  ' + doctorData.department_name : '');
        if ($('banner-fee') && doctorData.consultation_fee)
            $('banner-fee').textContent = 'Consultation fee: RWF ' + Number(doctorData.consultation_fee).toLocaleString();

        // Reset date/slot state
        _selectedDate = ''; _selectedTime = ''; _selectedTimeLabel = '';
        $('hidden-appt-date').value = '';
        $('hidden-appt-time').value = '';
        if ($('appt-date')) $('appt-date').value = '';

        goStep2();
        _resetSlotArea('pick-date');
        _loadScheduleInfo(id);
    }

    /* ── Load & render schedule info ─────────────────────────── */
    function _loadScheduleInfo(doctorId) {
        const loading    = $('schedule-loading');
        const noSched    = $('no-schedule-notice');
        const weeklyGrid = $('weekly-grid');
        const upWrap     = $('upcoming-dates-wrap');
        const upDates    = $('upcoming-dates');
        const dateInput  = $('appt-date');

        if (loading)    loading.style.display = '';
        if (noSched)    noSched.style.display  = 'none';
        if (weeklyGrid) weeklyGrid.innerHTML   = '';
        if (upWrap)     upWrap.style.display   = 'none';

        fetch(PORTAL.baseUrl + '/portal/appointments/schedule-info?doctor_id=' + doctorId, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => {
                if (r.status === 401) {
                    window.location.href = PORTAL.baseUrl + '/portal/login';
                    throw new Error('session_expired');
                }
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(data => {
                if (loading) loading.style.display = 'none';

                _workingDays  = data.working_days  || [];
                _availability = data.availability  || [];
                const schedule = data.schedule     || [];

                if (!schedule.length) {
                    if (noSched) noSched.style.display = '';
                    if (dateInput) { dateInput.disabled = false; }  // still allow manual date entry
                    if (weeklyGrid) weeklyGrid.innerHTML =
                        '<div class="col-12"><p style="font-size:13px;color:var(--portal-text-muted);">No weekly schedule set. You can still pick a date manually.</p></div>';
                    return;
                }

                if (dateInput) dateInput.disabled = false;

                // ── Weekly schedule grid ───────────────────────
                const allDays = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                if (weeklyGrid) {
                    weeklyGrid.innerHTML = allDays.map((name, dow) => {
                        const s = schedule.find(x => x.day_of_week === dow);
                        if (s) {
                            return `<div class="col-6 col-sm-4 col-md-3">
                                <div style="background:linear-gradient(135deg,var(--portal-primary-light),rgba(37,99,235,.06));
                                            border:1.5px solid rgba(14,165,233,.25);border-radius:10px;
                                            padding:.65rem .85rem;height:100%;">
                                    <div style="font-weight:700;font-size:13px;color:var(--portal-primary);">
                                        ${escapeHtml(s.day_name)}
                                    </div>
                                    <div style="font-size:12px;color:var(--portal-text);margin:.2rem 0;">
                                        <i class="bi bi-clock me-1" style="color:var(--portal-text-muted);"></i>
                                        ${escapeHtml(s.start_time)} – ${escapeHtml(s.end_time)}
                                    </div>
                                    <div style="font-size:11px;color:var(--portal-text-muted);">
                                        ${s.total_slots} slot${s.total_slots!==1?'s':''} · ${s.slot_minutes} min each
                                    </div>
                                </div>
                            </div>`;
                        } else {
                            return `<div class="col-6 col-sm-4 col-md-3">
                                <div style="background:#f8fbff;border:1.5px solid var(--portal-border);
                                            border-radius:10px;padding:.65rem .85rem;
                                            opacity:.45;height:100%;">
                                    <div style="font-weight:700;font-size:13px;color:var(--portal-text-muted);">
                                        ${name}
                                    </div>
                                    <div style="font-size:11px;color:var(--portal-text-muted);margin-top:.2rem;">
                                        Not available
                                    </div>
                                </div>
                            </div>`;
                        }
                    }).join('');
                }

                // ── Upcoming available dates strip ─────────────
                if (_availability.length && upWrap && upDates) {
                    upWrap.style.display = '';
                    upDates.innerHTML = _availability.slice(0, 14).map(a => {
                        const d   = new Date(a.date + 'T00:00:00');
                        const day = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][d.getDay()];
                        const dt  = d.getDate();
                        const mo  = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][d.getMonth()];
                        const pct = a.total > 0 ? Math.round((a.available / a.total) * 100) : 0;
                        const col = a.full ? '#ef4444' : pct <= 30 ? '#f59e0b' : '#10b981';
                        const bg  = a.full ? 'rgba(239,68,68,.08)' : pct <= 30 ? 'rgba(245,158,11,.08)' : 'rgba(16,185,129,.08)';
                        const lbl = a.full ? 'Full' : a.available + ' left';

                        return `<button type="button"
                                    class="date-chip ${a.full ? 'date-chip-full' : ''}"
                                    ${a.full ? 'disabled' : ''}
                                    data-date="${a.date}"
                                    onclick="PortalBooking.pickDate('${a.date}')"
                                    style="padding:.4rem .65rem;border-radius:8px;cursor:${a.full?'not-allowed':'pointer'};
                                           border:1.5px solid ${col}33;background:${bg};
                                           transition:all .15s;opacity:${a.full?.5:1};">
                                    <div style="font-size:10px;font-weight:700;color:${col};line-height:1;">${day}</div>
                                    <div style="font-size:13px;font-weight:800;color:var(--portal-text);line-height:1.2;">${dt}</div>
                                    <div style="font-size:10px;color:var(--portal-text-muted);line-height:1;">${mo}</div>
                                    <div style="font-size:9.5px;font-weight:600;color:${col};margin-top:2px;">${lbl}</div>
                                </button>`;
                    }).join('');
                }

                // Apply working-days constraint to native date input
                _applyDateConstraints();
            })
            .catch(err => {
                if (loading) loading.style.display = 'none';
                if (weeklyGrid) weeklyGrid.innerHTML =
                    '<div class="col-12"><p style="font-size:13px;color:var(--portal-text-muted);">Could not load schedule. Pick a date manually to see available slots.</p></div>';
                if (dateInput) dateInput.disabled = false;
                console.error('scheduleInfo error:', err);
            });
    }

    /* ── Apply working-day constraints to the date input ─────── */
    function _applyDateConstraints() {
        const input = $('appt-date');
        if (!input) return;

        // Remove any previously attached handler before adding a new one
        if (_dateChangeHandler) {
            input.removeEventListener('change', _dateChangeHandler);
        }
        _dateChangeHandler = function () {
            const val = this.value;
            if (!val) return;
            const dow      = new Date(val + 'T00:00:00').getDay();
            const dayNames = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            if (!_workingDays.includes(dow)) {
                const hint = $('date-hint');
                if (hint) {
                    hint.textContent = '⚠ Doctor does not work on ' + dayNames[dow] + '. Please pick another day.';
                    hint.style.color = 'var(--portal-danger)';
                }
                this.value = '';
                _resetSlotArea('pick-date');
                return;
            }
            const hint = $('date-hint');
            if (hint) {
                hint.textContent = 'Working day selected.';
                hint.style.color = 'var(--portal-success, #10b981)';
            }
            PortalBooking.pickDate(val);
        };
        input.addEventListener('change', _dateChangeHandler);
    }

    /* ── Pick a date (from chip or date input) ───────────────── */
    function pickDate(dateStr) {
        _selectedDate = dateStr;
        $('hidden-appt-date').value = dateStr;

        // Sync date input
        if ($('appt-date')) $('appt-date').value = dateStr;

        // Highlight chip
        document.querySelectorAll('.date-chip').forEach(c => {
            c.style.outline = c.dataset.date === dateStr
                ? '2px solid var(--portal-primary)'
                : 'none';
        });

        // Reset slot selection
        _selectedTime = ''; _selectedTimeLabel = '';
        $('hidden-appt-time').value = '';
        _resetSlotArea('loading');
        _loadSlots(dateStr);
    }

    /* ── Load time slots for selected date ───────────────────── */
    function _loadSlots(date) {
        if (!_doctorId || !date) return;

        fetch(`${PORTAL.baseUrl}/portal/appointments/slots?doctor_id=${_doctorId}&date=${date}`, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                const slots = data.slots || [];

                if (!slots.length) {
                    _resetSlotArea('no-schedule', data.message || 'Doctor is not available on this day.');
                    return;
                }

                const availableSlots = slots.filter(s => s.available);

                // Update count badge
                const badge = $('slot-count-badge');
                if (badge) {
                    if (availableSlots.length > 0) {
                        badge.textContent   = availableSlots.length + ' slot' + (availableSlots.length !== 1 ? 's' : '') + ' available';
                        badge.style.display = '';
                        badge.style.background = 'rgba(16,185,129,.1)';
                        badge.style.color = '#047857';
                    } else {
                        badge.textContent   = 'All slots booked';
                        badge.style.display = '';
                        badge.style.background = 'rgba(239,68,68,.1)';
                        badge.style.color = '#b91c1c';
                    }
                }

                // Always render all slots (booked ones greyed out)
                const grid = $('slot-grid');
                if (grid) {
                    grid.style.display = '';
                    grid.innerHTML = slots.map(s => {
                        if (s.available) {
                            return `<button type="button" class="slot-btn"
                                        data-time="${s.time}"
                                        onclick="PortalBooking.selectSlot('${s.time}','${escapeHtml(s.label)}',this)">
                                        ${escapeHtml(s.label)}
                                    </button>`;
                        } else {
                            return `<button type="button" class="slot-btn disabled" disabled
                                        title="Already booked" style="position:relative;">
                                        ${escapeHtml(s.label)}
                                        <span style="display:block;font-size:9px;opacity:.6;line-height:1;">Booked</span>
                                    </button>`;
                        }
                    }).join('');
                }

                // Hide all state divs except the grid
                $('slots-pick-date').style.display   = 'none';
                $('slots-loading').style.display     = 'none';
                $('slots-no-schedule').style.display = 'none';
                // Show full-day notice alongside the greyed grid only if completely full
                $('slots-full').style.display = availableSlots.length === 0 ? '' : 'none';
            })
            .catch(() => _resetSlotArea('no-schedule', 'Failed to load slots. Please try again.'));
    }

    /* ── Select a time slot ──────────────────────────────────── */
    function selectSlot(time, label, btn) {
        _selectedTime      = time;
        _selectedTimeLabel = label;
        $('hidden-appt-time').value = time;

        // Highlight selected slot button
        document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');

        // Show confirmation chip
        const chip = $('slot-selected-chip');
        if (chip) {
            chip.style.display = 'flex';
            const lbl = $('slot-selected-label');
            if (lbl) lbl.textContent = label;
        }

        // Advance to step 3
        goStep3();
        setTimeout(() => {
            const c3 = $('card-step3');
            c3 && c3.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 80);
    }

    /* ── Helper: reset slot display area to a given state ────── */
    function _resetSlotArea(state, msg) {
        ['slots-pick-date','slots-loading','slots-no-schedule','slots-full'].forEach(id => {
            const el = $(id); if (el) el.style.display = 'none';
        });
        const grid  = $('slot-grid');
        const badge = $('slot-count-badge');
        const chip  = $('slot-selected-chip');
        if (grid)  { grid.style.display = 'none'; grid.innerHTML = ''; }
        if (badge) badge.style.display = 'none';
        if (chip)  chip.style.display  = 'none';

        switch (state) {
            case 'pick-date': {
                const el = $('slots-pick-date'); if (el) el.style.display = '';
                break;
            }
            case 'loading': {
                const el = $('slots-loading'); if (el) el.style.display = '';
                break;
            }
            case 'full': {
                const el = $('slots-full'); if (el) el.style.display = '';
                break;
            }
            case 'no-schedule': {
                const el = $('slots-no-schedule');
                if (el) {
                    el.style.display = '';
                    const m = $('slots-no-schedule-msg');
                    if (m) m.textContent = msg || 'Doctor is not available on this day.';
                }
                break;
            }
        }
    }

    /* ── Format a YYYY-MM-DD date into a human label ─────────── */
    function _formatDateLabel(dateStr) {
        if (!dateStr) return '—';
        const d = new Date(dateStr + 'T00:00:00');
        const days   = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return days[d.getDay()] + ', ' + d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
    }

    /* ── Public API ──────────────────────────────────────────── */
    return { loadDoctors, selectDoctor, pickDate, selectSlot };

})();

function escapeHtml(text) {
    const map = {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'};
    return String(text).replace(/[&<>"']/g, m => map[m]);
}
