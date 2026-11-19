export function initializeBookingForm() {
const form = document.getElementById('booking-form');
if (!form || form.dataset.initialized) return;
form.dataset.initialized = 'true';
const description = document.getElementById('booking-description');
const errorBox = document.getElementById('booking-error');
const date = document.getElementById('booking-date');
const time = document.getElementById('booking-time');
const scheduleNote = document.getElementById('booking-schedule-note');
const calendar = document.getElementById('booking-calendar');
const calendarToggle = document.getElementById('booking-calendar-toggle');
const calendarDays = document.getElementById('booking-calendar-days');
const calendarMonth = document.getElementById('booking-calendar-month');
const calendarPrev = document.getElementById('booking-calendar-prev');
const calendarNext = document.getElementById('booking-calendar-next');
const locationStatus = document.getElementById('location-status');
const locationButton = document.getElementById('location-request');
const removeLocation = document.getElementById('location-remove');
let coordinates = null;
let locationGeneration = 0;
let displayedMonth = new Date();
const localDay = value => `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;
const minutes = value => Number(value.slice(0, 2)) * 60 + Number(value.slice(3, 5));
const clock = value => `${String(Math.floor(value / 60)).padStart(2, '0')}:${String(value % 60).padStart(2, '0')}`;
const selectedServices = () => [...form.querySelectorAll('[name="servicio"]:checked')];
const totalDuration = () => selectedServices().reduce((total, item) => total + Number(item.dataset.duration || 0), 0);
const formatDuration = value => value >= 60 ? `${Math.floor(value / 60)} h${value % 60 ? ` ${value % 60} min` : ''}` : `${value} min`;
function renderCalendar() {
    const today = localDay(new Date());
    const year = displayedMonth.getFullYear();
    const month = displayedMonth.getMonth();
    calendarMonth.textContent = new Intl.DateTimeFormat('es-ES', { month: 'long', year: 'numeric' }).format(displayedMonth);
    calendarPrev.disabled = year === new Date().getFullYear() && month === new Date().getMonth();
    calendarDays.replaceChildren();
    const offset = (new Date(year, month, 1).getDay() + 6) % 7;
    for (let gap = 0; gap < offset; gap++) calendarDays.append(document.createElement('span'));
    const count = new Date(year, month + 1, 0).getDate();
    for (let day = 1; day <= count; day++) {
        const candidate = new Date(year, month, day);
        const value = localDay(candidate);
        const closed = [0, 6].includes(candidate.getDay());
        const past = value < today;
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = String(day);
        button.className = closed ? 'is-closed' : 'is-open';
        button.disabled = closed || past;
        button.setAttribute('aria-label', `${day} de ${calendarMonth.textContent}: ${closed ? 'taller cerrado' : past ? 'fecha pasada' : 'disponible'}`);
        if (value === date.value) button.setAttribute('aria-current', 'date');
        if (!button.disabled) button.addEventListener('click', () => {
            date.value = value;
            closeCalendar();
            update();
            time.focus();
        });
        calendarDays.append(button);
    }
}
function closeCalendar() { calendar.hidden = true; calendarToggle.setAttribute('aria-expanded', 'false'); }
calendarToggle.addEventListener('click', () => {
    calendar.hidden = !calendar.hidden;
    calendarToggle.setAttribute('aria-expanded', String(!calendar.hidden));
    if (!calendar.hidden) { renderCalendar(); calendarDays.querySelector('button:not(:disabled)')?.focus(); }
});
date.addEventListener('click', () => calendarToggle.click());
date.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); calendarToggle.click(); } });
calendarPrev.addEventListener('click', () => { displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() - 1, 1); renderCalendar(); });
calendarNext.addEventListener('click', () => { displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() + 1, 1); renderCalendar(); });
calendar.addEventListener('keydown', event => { if (event.key === 'Escape') { closeCalendar(); calendarToggle.focus(); } });
document.addEventListener('click', event => { if (!calendar.hidden && !event.target.closest('.booking-date-field')) closeCalendar(); });
function refreshSchedule() {
    const now = new Date();
    const today = localDay(now);
    const selectedDate = date.value ? new Date(`${date.value}T12:00:00`) : null;
    const weekend = selectedDate && [0, 6].includes(selectedDate.getDay());
    const pastDate = date.value && date.value < today;
    const duration = totalDuration();
    const previousTime = time.value;
    time.replaceChildren(new Option(duration ? 'Elige una hora' : 'Selecciona fecha y servicios', ''));
    if (date.value && !weekend && !pastDate && duration) {
        for (const [start, end] of [['09:30', '14:00'], ['16:00', '18:00']]) {
            for (let minute = minutes(start); minute + duration <= minutes(end); minute += duration) {
                const label = clock(minute);
                if (date.value === today && minute <= now.getHours() * 60 + now.getMinutes()) continue;
                time.add(new Option(label, label));
            }
        }
    }
    if ([...time.options].some(option => option.value === previousTime)) time.value = previousTime;
    time.disabled = !date.value || Boolean(weekend) || Boolean(pastDate) || !duration || time.options.length === 1;
    scheduleNote.textContent = weekend ? 'El taller cierra sábados y domingos. Elige un día de lunes a viernes.' : !duration ? 'Cerrado sábados y domingos. Selecciona los servicios para ver la duración aproximada y las horas solicitables.' : time.options.length === 1 && date.value ? 'No hay horas en las que quepan estos servicios antes del cierre. Selecciona otro día.' : `Duración aproximada: ${formatDuration(duration)}. Las horas solicitables respetan el cierre de 14:00 a 16:00 y el de las 18:00. El taller comprobará la disponibilidad antes de confirmar.`;
}
function update() {
    refreshSchedule();
    const selected = selectedServices();
    description.required = selected.some(item => item.value === 'otro');
    form.querySelectorAll('[name="servicio"]').forEach(item => { item.disabled = selected.length >= 4 && !item.checked; });
    document.getElementById('service-selection-count').textContent = `Selecciona entre 1 y 4 servicios · ${selected.length} de 4 seleccionados`;
    document.getElementById('description-label').textContent = description.required ? 'Describe el problema de tu coche (obligatorio)' : 'Cuéntanos más (opcional)';
    document.getElementById('summary-service').textContent = selected.map(item => item.closest('label').querySelector('strong').textContent).join(' · ') || 'Selecciona un problema';
    document.getElementById('summary-duration').textContent = selected.length ? formatDuration(totalDuration()) : 'Selecciona un servicio';
    document.getElementById('summary-date').textContent = date.value && time.value ? `${date.value.split('-').reverse().join('/')} · ${time.value}` : 'Elige cuándo te viene bien';
}
form.addEventListener('change', update);
refreshSchedule();
const vehicle = document.getElementById('booking-vehicle');
if (vehicle) window.apiRequest('vehicles').then(vehicles => {
    vehicle.replaceChildren(new Option(vehicles.length ? 'Selecciona tu coche' : 'Añade primero un coche en Mis vehículos', ''));
    vehicles.forEach(item => vehicle.add(new Option(`${item.marca} ${item.modelo} · ${item.matricula}`, item.id)));
}).catch(error => { errorBox.hidden = false; errorBox.textContent = error.message; vehicle.replaceChildren(new Option('No se pudieron cargar los coches', '')); });
locationButton.addEventListener('click', () => {
    if (!navigator.geolocation || !window.isSecureContext) {
        locationStatus.textContent = 'La ubicación no está disponible aquí. Puedes continuar sin compartirla.';
        return;
    }
    const generation = ++locationGeneration;
    locationButton.disabled = true;
    locationStatus.textContent = 'Esperando el permiso de ubicación del navegador…';
    navigator.geolocation.getCurrentPosition(position => {
        if (generation !== locationGeneration) return;
        coordinates = { latitud: position.coords.latitude, longitud: position.coords.longitude };
        locationStatus.textContent = 'Ubicación preparada. Se adjuntará cuando envíes la solicitud.';
        removeLocation.hidden = false;
        locationButton.disabled = false;
    }, error => {
        if (generation !== locationGeneration) return;
        coordinates = null;
        removeLocation.hidden = true;
        locationStatus.textContent = error.code === 1 ? 'Permiso denegado. Puedes continuar sin ubicación o cambiar el permiso en tu navegador.' : 'No se pudo obtener la ubicación. Puedes reintentarlo o continuar sin ella.';
        locationButton.disabled = false;
    }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 });
});
removeLocation.addEventListener('click', () => {
    locationGeneration++;
    coordinates = null;
    locationButton.disabled = false;
    removeLocation.hidden = true;
    locationStatus.textContent = 'No se adjuntará ninguna ubicación.';
});
form.addEventListener('submit', async event => {
    event.preventDefault();
    if (form.dataset.authenticated !== 'true') return;
    const button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    const selected = selectedServices();
    errorBox.hidden = true;
    refreshSchedule();
    if (!date.value || !time.value || time.disabled) {
        errorBox.textContent = 'Elige una fecha laborable y un turno futuro dentro del horario del taller.';
        errorBox.hidden = false;
        date.focus();
        return;
    }
    if (selected.some(item => item.value === 'otro') && !description.value.trim()) {
        errorBox.textContent = 'Describe el problema para que podamos ayudarte.';
        errorBox.hidden = false;
        description.focus();
        return;
    }
    if (!selected.length || selected.length > 4) {
        errorBox.textContent = 'Selecciona entre uno y cuatro servicios.';
        errorBox.hidden = false;
        return;
    }
    const needsReprogrammingNotice = selected.some(item => item.dataset.reprogramming === 'true');
    if (needsReprogrammingNotice) {
        const dialog = document.getElementById('reprogramming-confirm');
        if (!dialog?.showModal) {
            errorBox.textContent = 'No se pudo mostrar el aviso de reprogramación. Actualiza el navegador e inténtalo de nuevo.';
            errorBox.hidden = false;
            return;
        }
        dialog.returnValue = 'cancel';
        const accepted = new Promise(resolve => dialog.addEventListener('close', () => resolve(dialog.returnValue === 'accept'), { once: true }));
        dialog.showModal();
        if (!await accepted) return;
    }
    button.disabled = true;
    try {
        await window.apiRequest('appointments', { vehiculo_id: vehicle.value, fecha: date.value, hora: time.value, servicios: selected.map(item => item.value), descripcion: description.value.trim(), aviso_reprogramacion_aceptado: needsReprogrammingNotice, ...(coordinates || {}) });
        coordinates = null;
        locationGeneration++;
        form.reset();
        update();
        document.querySelector('.booking-layout').hidden = true;
        const success = document.getElementById('booking-success');
        success.hidden = false;
        success.focus();
    } catch (error) { errorBox.textContent = error.message; errorBox.hidden = false; }
    finally { button.disabled = false; }
});

}
