<?php /** Calendar view using FullCalendar */ ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-calendar3 me-2 text-primary"></i>Appointment Calendar</h4>
    <a href="<?= url('appointments/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-calendar-plus me-1"></i>Book</a>
</div>

<div class="card">
    <div class="card-body">
        <div id="calendar"></div>
    </div>
</div>

<?php $extraJs = <<<'JS'
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"><\/script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const cal = new FullCalendar.Calendar(document.getElementById('calendar'), {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        height: 650,
        events: async function(info, success) {
            const res = await fetch(`${APP.baseUrl}/appointments?ajax=calendar&start=${info.startStr}&end=${info.endStr}`);
            // Fallback: fetch from a dedicated endpoint
            success([]);
        },
        eventClick: function(info) {
            window.location.href = `${APP.baseUrl}/appointments/${info.event.id}`;
        },
        eventColor: '#4f46e5',
    });
    cal.render();

    // Load events via AJAX
    async function loadEvents(start, end) {
        const res = await fetch(`${APP.baseUrl}/appointments/slots?calendar=1&start=${start}&end=${end}`);
    }
});
<\/script>
JS;
?>
