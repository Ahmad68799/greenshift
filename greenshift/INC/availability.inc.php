<?php
$user_role = $_SESSION['role'] ?? 0;
$instructor_id = $_GET['instructor_id'] ?? ($_SESSION['view_instructor_id'] ?? 0);
?>

<div class="container33">
    <header class="header33">
        <div>
            <h1>Rijinstructeur Beschikbaarheid</h1>
            <p>
                <?php if ($user_role == 3): ?>
                    Klik op een dag en voer een tijdbereik in (08:00 – 20:00). Elke uur wordt apart opgeslagen.
                <?php else: ?>
                    Klik op een beschikbaar uur om een les te reserveren.
                <?php endif; ?>
            </p>
        </div>
    </header>

    <div id="calendar"></div>
</div>

<!-- Popup -->
<?php if ($user_role == 3): ?>
    <div id="timeModal" class="modal33">
        <div class="modal-content33">
            <h3 id="selectedDate">Beschikbare uren</h3>
            <form id="availabilityForm">
                <label for="start_time">Starttijd</label>
                <select name="start_time" id="start_time" required>
                    <?php for ($i = 8; $i <= 19; $i++): ?>
                        <option value="<?= sprintf('%02d:00', $i) ?>"><?= sprintf('%02d:00', $i) ?></option>
                    <?php endfor; ?>
                </select>

                <label for="end_time">Eindtijd</label>
                <select name="end_time" id="end_time" required>
                    <?php for ($i = 9; $i <= 20; $i++): ?>
                        <option value="<?= sprintf('%02d:00', $i) ?>"><?= sprintf('%02d:00', $i) ?></option>
                    <?php endfor; ?>
                </select>

                <input type="hidden" name="date" id="dateField">

                <div class="modal-actions33">
                    <button type="submit" class="btn33 btn33-primary">Opslaan</button>
                    <button type="button" id="closeModal" class="btn33 btn33-outline">Annuleren</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Calendar -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>

<script>
    const USER_ROLE = <?= json_encode($user_role) ?>;
    const INSTRUCTOR_ID = <?= json_encode($instructor_id) ?>;

    document.addEventListener('DOMContentLoaded', () => {
        const API_URL = 'PHP/availability.php';
        const calendarEl = document.getElementById('calendar');

        const modal = document.getElementById('timeModal');
        const closeModal = document.getElementById('closeModal');
        const form = document.getElementById('availabilityForm');
        const dateField = document.getElementById('dateField');
        const selectedDateEl = document.getElementById('selectedDate');

        if (modal) modal.classList.remove('show');

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'nl',
            selectable: (USER_ROLE === 3),
            height: 'auto',
            eventDisplay: 'block',
            buttonText: {
                today: 'Vandaag',
                month: 'Maand',
                week: 'Week',
                day: 'Dag'
            },
            firstDay: 1,
            headerToolbar: {
                left: '',
                center: 'title',
                right: 'today prev,next'
            },

            events: function(fetchInfo, successCallback, failureCallback) {
                let url = API_URL + '?action=fetch';
                if (USER_ROLE === 1 && INSTRUCTOR_ID) {
                    url += '&instructor_id=' + encodeURIComponent(INSTRUCTOR_ID);
                }
                fetch(url)
                    .then(response => response.json())
                    .then(data => successCallback(data))
                    .catch(err => failureCallback(err));
            },

            eventClick: async (info) => {
                if (USER_ROLE === 3) {
                    if (confirm(`Weet je zeker dat je het uur ${info.event.title} op ${info.event.startStr} wilt verwijderen?`)) {
                        const formData = new FormData();
                        formData.append('action', 'delete');
                        formData.append('id', info.event.id);

                        const res = await fetch(API_URL, { method: 'POST', body: formData });
                        const data = await res.json().catch(() => ({}));

                        if (data.status === 'success') {
                            showToast('🗑️ ' + data.message);
                            info.event.remove();
                        } else {
                            alert(data.message || 'Verwijderen mislukt.');
                        }
                    }
                } else if (USER_ROLE === 1) {
                    if (confirm(`Wil je dit tijdslot reserveren (${info.event.title})?`)) {
                        const formData = new FormData();
                        formData.append('action', 'reserve');
                        formData.append('id', info.event.id);

                        const res = await fetch(API_URL, { method: 'POST', body: formData });
                        const data = await res.json().catch(() => ({}));

                        if (data.status === 'success') {
                            showToast('📅 ' + data.message);
                            calendar.refetchEvents();
                        } else {
                            alert(data.message || 'Reserveren mislukt.');
                        }
                    }
                }
            },

            dateClick: (info) => {
                if (USER_ROLE === 3 && modal) {
                    selectedDateEl.textContent = "Beschikbare uren voor " + info.dateStr;
                    dateField.value = info.dateStr;
                    form.reset();
                    modal.classList.add('show');
                }
            },
        });

        calendar.render();
        if (USER_ROLE === 3 && form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(form);
                formData.append('action', 'save');

                try {
                    const res = await fetch(API_URL, { method: 'POST', body: formData });
                    const data = await res.json().catch(() => ({}));

                    if (data.status === 'success') {
                        showToast('✅ ' + data.message);
                        modal.classList.remove('show');
                        form.reset();
                        calendar.refetchEvents();
                    } else {
                        alert(data.message || 'Opslaan mislukt.');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Netwerkfout bij opslaan.');
                }
            });

            closeModal.addEventListener('click', () => { modal.classList.remove('show'); form.reset(); });
            window.addEventListener('click', (e) => { if (e.target === modal) { modal.classList.remove('show'); form.reset(); } });
        }

        function showToast(msg) {
            const toast = document.createElement('div');
            toast.className = 'toast33';
            toast.textContent = msg;
            document.body.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 50);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 2500);
        }
    });
</script>
