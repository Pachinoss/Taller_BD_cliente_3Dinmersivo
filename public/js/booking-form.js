export function initializeBookingForm() {
const form = document.getElementById('booking-form');
if (!form || form.dataset.initialized) return;
form.dataset.initialized = 'true';
const description = document.getElementById('booking-description');
const errorBox = document.getElementById('booking-error');
const date = document.getElementById('booking-date');
const time = document.getElementById('booking-time');
const locationStatus = document.getElementById('location-status');
const locationButton = document.getElementById('location-request');
const removeLocation = document.getElementById('location-remove');
let coordinates = null;
let locationGeneration = 0;
function update() {
    const selected = [...form.querySelectorAll('[name="servicio"]:checked')];
    description.required = selected.some(item => item.value === 'otro');
    form.querySelectorAll('[name="servicio"]').forEach(item => { item.disabled = selected.length >= 4 && !item.checked; });
    document.getElementById('service-selection-count').textContent = `Selecciona entre 1 y 4 servicios · ${selected.length} de 4 seleccionados`;
    document.getElementById('description-label').textContent = description.required ? 'Describe el problema de tu coche (obligatorio)' : 'Cuéntanos más (opcional)';
    document.getElementById('summary-service').textContent = selected.map(item => item.closest('label').querySelector('strong').textContent).join(' · ') || 'Selecciona un problema';
    document.getElementById('summary-date').textContent = date.value && time.value ? `${date.value.split('-').reverse().join('/')} · ${time.value}` : 'Elige cuándo te viene bien';
}
form.addEventListener('change', update);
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
    const selected = [...form.querySelectorAll('[name="servicio"]:checked')];
    errorBox.hidden = true;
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
