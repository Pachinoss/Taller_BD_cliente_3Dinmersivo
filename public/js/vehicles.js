export function initializeVehicles() {
const form = document.getElementById('vehicle-form');
let retainedPhotos = [];
let previewUrls = [];
function clearPreviews() { previewUrls.forEach(url => URL.revokeObjectURL(url)); previewUrls = []; }
function showPhotoEditor() {
    const container = document.getElementById('vehicle-photo-editor');
    container.replaceChildren();
    retainedPhotos.forEach(url => {
        const item = document.createElement('div');
        const img = document.createElement('img'); img.src = url; img.alt = 'Foto guardada del vehículo'; img.referrerPolicy = 'no-referrer';
        const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn'; remove.textContent = 'Quitar foto';
        remove.onclick = () => { retainedPhotos = retainedPhotos.filter(photo => photo !== url); showPhotoEditor(); };
        item.append(img, remove); container.append(item);
    });
    previewUrls.forEach((url, index) => {
        const img = document.createElement('img'); img.src = url; img.alt = 'Nueva foto ' + (index + 1) + ' pendiente de guardar'; container.append(img);
    });
}
if (!form || form.dataset.initialized) return;
form.dataset.initialized = 'true';
const message = document.getElementById('vehicle-message');
const addPanel = document.getElementById('add-vehicle-panel');
const garagePanel = document.getElementById('garage-panel');
const field = name => document.getElementById('vehicle-' + name);
field('photos').addEventListener('change', () => {
    clearPreviews();
    const files = [...field('photos').files];
    if (files.length + retainedPhotos.length > 5 || files.some(file => file.size > 5 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
        field('photos').value = ''; showPhotoEditor(); window.showToast('Selecciona hasta 5 fotos JPG, PNG o WebP, de 5 MB como máximo.', true); return;
    }
    previewUrls = files.map(file => URL.createObjectURL(file));
    showPhotoEditor();
    message.textContent = files.length ? 'Fotos seleccionadas. Pulsa «Guardar vehículo» para subirlas y actualizar tu foto de perfil.' : '';
});
const catalogStatus = document.getElementById('vehicle-catalog-status');
const retryCatalog = document.getElementById('vehicle-catalog-retry');
let catalogVersion = 0;
let editingVehicle = null;
let makes = [];
function choices(select, items, placeholder, selected = '') {
    select.replaceChildren(new Option(placeholder, ''));
    for (const item of items) select.add(new Option(item.name, item.name));
    select.value = selected;
}
function retainOriginal(select, value) {
    if (value && ![...select.options].some(option => option.value === value)) select.add(new Option(`${value} (guardado anteriormente)`, value));
    select.value = value;
}
async function loadModels(selected = '') {
    const version = ++catalogVersion;
    const brand = field('brand').value;
    const original = editingVehicle?.marca === brand ? editingVehicle.modelo : '';
    field('model').disabled = true;
    choices(field('model'), [], brand ? 'Cargando modelos…' : 'Selecciona primero una marca');
    retryCatalog.hidden = true;
    if (!brand) { catalogStatus.textContent = ''; return; }
    const make = makes.find(item => item.name === brand);
    if (!make && original) {
        retainOriginal(field('model'), original);
        field('model').disabled = false;
        catalogStatus.textContent = 'Puedes conservar los datos de tu vehículo anterior o seleccionar otro del catálogo.';
        return;
    }
    try {
        if (!make) throw new Error('Selecciona una marca del catálogo.');
        const result = await window.apiRequest('vehicleCatalog?make=' + encodeURIComponent(make.id));
        if (version !== catalogVersion || !form.isConnected) return;
        choices(field('model'), result.items, result.items.length ? 'Selecciona el modelo' : 'No hay modelos disponibles', selected);
        if (original) retainOriginal(field('model'), selected || original);
        field('model').disabled = !result.items.length && !original;
        catalogStatus.textContent = result.stale ? 'Mostramos el catálogo guardado; la actualización no está disponible ahora.' : result.items.length ? `${result.items.length} modelos disponibles` : 'Esta marca todavía no tiene modelos en el catálogo.';
    } catch (error) {
        if (version !== catalogVersion || !form.isConnected) return;
        choices(field('model'), [], 'No se pudieron cargar los modelos');
        if (original) { retainOriginal(field('model'), original); field('model').disabled = false; }
        catalogStatus.textContent = error.message;
        retryCatalog.hidden = false;
    }
}
async function loadMakes(vehicle = null) {
    const version = ++catalogVersion;
    field('brand').disabled = true;
    field('model').disabled = true;
    choices(field('brand'), [], 'Cargando marcas…');
    choices(field('model'), [], 'Selecciona primero una marca');
    retryCatalog.hidden = true;
    try {
        const result = await window.apiRequest('vehicleCatalog');
        if (version !== catalogVersion || !form.isConnected) return;
        makes = result.items;
        choices(field('brand'), makes, 'Selecciona la marca', vehicle?.marca || '');
        if (vehicle) retainOriginal(field('brand'), vehicle.marca);
        field('brand').disabled = false;
        catalogStatus.textContent = result.stale ? 'Mostramos las marcas guardadas.' : 'Elige una marca para ver sus modelos.';
        if (vehicle) await loadModels(vehicle.modelo);
    } catch (error) {
        if (version !== catalogVersion || !form.isConnected) return;
        if (vehicle) {
            retainOriginal(field('brand'), vehicle.marca);
            retainOriginal(field('model'), vehicle.modelo);
            field('brand').disabled = field('model').disabled = false;
        }
        catalogStatus.textContent = error.message;
        retryCatalog.hidden = false;
    }
}
field('brand').addEventListener('change', () => loadModels());
retryCatalog.addEventListener('click', () => field('brand').value && makes.length ? loadModels() : loadMakes(editingVehicle));
loadMakes();
const dtcForm = document.getElementById('dtc-form');
if (dtcForm && !dtcForm.dataset.initialized) {
    dtcForm.dataset.initialized = 'true';
    const dtcInput = document.getElementById('dtc-code');
    const dtcResult = document.getElementById('dtc-result');
    const dtcError = document.getElementById('dtc-error');
    const dtcVehicle = document.getElementById('dtc-vehicle');
    dtcVehicle.addEventListener('change', () => { dtcResult.hidden = true; dtcError.hidden = true; });
    dtcInput.addEventListener('input', () => {
        dtcInput.value = dtcInput.value.toUpperCase().replace(/[^PBCU0-9A-F\s-]/g, '').slice(0, 6);
        dtcResult.hidden = true;
    });
    dtcForm.addEventListener('submit', async event => {
        event.preventDefault();
        const button = dtcForm.querySelector('[type="submit"]');
        if (button.disabled) return;
        dtcError.hidden = true;
        dtcResult.hidden = true;
        const controls = [button, dtcVehicle, dtcInput];
        controls.forEach(control => { control.disabled = true; });
        try {
            const params = new URLSearchParams({ code: dtcInput.value });
            if (dtcVehicle.value) params.set('vehiculo_id', dtcVehicle.value);
            const result = await window.apiRequest('dtc?' + params.toString());
            dtcInput.value = result.code;
            document.getElementById('dtc-result-code').textContent = result.code;
            document.getElementById('dtc-result-origin').textContent = result.origin;
            document.getElementById('dtc-result-meaning').textContent = result.meaning;
            document.getElementById('dtc-result-system').textContent = result.system;
            document.getElementById('dtc-result-recommendation').textContent = result.recommendation;
            ['category', 'causes', 'symptoms', 'severity'].forEach(name => {
                document.querySelectorAll(`[data-dtc-field="${name}"]`).forEach(element => {
                    element.hidden = !result[name];
                });
                document.getElementById(`dtc-result-${name}`).textContent = result[name] || '';
            });
            document.getElementById('dtc-result-note').hidden = result.known;
            document.getElementById('dtc-vehicle-note').textContent = (result.vehicle ? `${result.vehicle.marca} ${result.vehicle.modelo}. ` : '') + (result.vehicle_note || '');
            const reference = result.vehicle_reference;
            document.getElementById('dtc-vehicle-reference').hidden = !reference;
            document.getElementById('dtc-reference-scope').textContent = reference?.scope || '';
            document.getElementById('dtc-reference-guidance').textContent = reference?.guidance || '';
            const sources = document.getElementById('dtc-sources');
            sources.replaceChildren();
            const seenSources = new Set();
            [reference?.source, result.source].filter(Boolean).forEach(source => {
                if (seenSources.has(source.url)) return;
                try { if (new URL(source.url).protocol !== 'https:') return; } catch { return; }
                const link = document.createElement('a');
                link.href = source.url; link.textContent = source.title; link.target = '_blank'; link.rel = 'noopener noreferrer';
                sources.append(link); seenSources.add(source.url);
            });
            dtcResult.hidden = false;
        } catch (error) {
            dtcError.textContent = error.message;
            dtcError.hidden = false;
        } finally { controls.forEach(control => { control.disabled = false; }); }
    });
}
function confirmAction(title, text, label) {
    const dialog = document.getElementById('dashboard-confirm');
    if (dialog.open) return Promise.resolve(false);
    document.getElementById('dashboard-confirm-title').textContent = title;
    document.getElementById('dashboard-confirm-message').textContent = text;
    document.getElementById('dashboard-confirm-accept').textContent = label;
    dialog.returnValue = 'cancel';
    return new Promise(resolve => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'accept'), { once: true });
        dialog.showModal();
    });
}
async function loadAppointments() {
    const list = document.getElementById('user-appointment-list');
    if (!list) return;
    const appointments = await window.apiRequest('appointments');
    list.replaceChildren();
    const futurePending = appointments.filter(appointment => ['pendiente', 'confirmada'].includes(appointment.estado) && new Date(appointment.fecha_cita.replace(' ', 'T')) >= new Date()).length;
    document.getElementById('appointment-count').textContent = futurePending
        ? `${futurePending} ${futurePending === 1 ? 'cita próxima' : 'citas próximas'}`
        : 'No tienes citas próximas';
    if (!appointments.length) {
        const empty = document.createElement('div');
        empty.className = 'user-appointment-empty';
        const text = document.createElement('p');
        text.textContent = 'Aún no has solicitado ninguna cita.';
        const link = document.createElement('a');
        link.className = 'btn primary';
        link.href = (window.APP_BASE_PATH || '/') + 'cita';
        link.textContent = 'Pedir cita';
        empty.append(text, link);
        list.append(empty);
        return;
    }
    appointments.forEach(appointment => {
        const card = document.createElement('article');
        card.className = `user-appointment-card status-${['pendiente', 'confirmada', 'cancelada', 'completada'].includes(appointment.estado) ? appointment.estado : 'pendiente'}`;
        const heading = document.createElement('div');
        heading.className = 'user-appointment-heading';
        const title = document.createElement('strong');
        title.textContent = appointment.servicio_nombre;
        const status = document.createElement('span');
        status.className = 'appointment-status';
        status.textContent = ({ pendiente: 'Pendiente', confirmada: 'Confirmada', completada: 'Completada', cancelada: 'Cancelada' })[appointment.estado] || appointment.estado;
        heading.append(title, status);
        const date = new Date(appointment.fecha_cita.replace(' ', 'T'));
        const when = document.createElement('time');
        when.dateTime = appointment.fecha_cita;
        when.textContent = Number.isNaN(date.getTime()) ? appointment.fecha_cita : new Intl.DateTimeFormat('es-ES', { dateStyle: 'long', timeStyle: 'short' }).format(date);
        const vehicle = document.createElement('p');
        vehicle.textContent = `${appointment.marca} ${appointment.modelo} · ${appointment.matricula}${appointment.vehiculo_archivado_en ? ' · Vehículo archivado' : ''}`;
        card.append(heading, when, vehicle);
        if (appointment.descripcion) {
            const description = document.createElement('p');
            description.className = 'user-appointment-description';
            description.textContent = appointment.descripcion;
            card.append(description);
        }
        if (['pendiente', 'confirmada'].includes(appointment.estado) && date >= new Date()) {
            const reminder = document.createElement('small');
            reminder.textContent = appointment.estado === 'confirmada'
                ? 'Cita confirmada. Te enviaremos un recordatorio por correo el día anterior.'
                : 'Solicitud pendiente de confirmación por el taller.';
            card.append(reminder);
        }
        if (['pendiente', 'confirmada', 'cancelada'].includes(appointment.estado)) {
            const actions = document.createElement('div');
            actions.className = 'user-appointment-actions';
            const button = document.createElement('button');
            const deleting = appointment.estado === 'cancelada';
            button.type = 'button';
            button.className = 'btn';
            button.textContent = deleting ? 'Eliminar de mis citas' : 'Cancelar cita';
            button.onclick = async () => {
                if (!await confirmAction(button.textContent, deleting ? 'Se eliminará definitivamente esta cita cancelada.' : 'La cita quedará cancelada y no recibirás su recordatorio. Después podrás eliminarla de tus citas.', deleting ? 'Eliminar' : 'Cancelar cita')) return;
                button.disabled = true;
                try {
                    const result = await window.apiRequest('appointments', { id: appointment.id }, deleting ? 'DELETE' : 'PUT');
                    window.showToast(result.message);
                    await loadAppointments();
                } catch (error) { window.showToast(error.message, true); }
                finally { button.disabled = false; }
            };
            actions.append(button);
            card.append(actions);
        }
        list.append(card);
    });
}
async function loadVehicles() {
    const vehicles = await window.apiRequest('vehicles');
    if (!form.isConnected) return;
    const dtcVehicle = document.getElementById('dtc-vehicle');
    if (dtcVehicle) {
        const previous = dtcVehicle.value;
        dtcVehicle.replaceChildren(new Option('Consulta general (sin vehículo)', ''));
        vehicles.forEach(vehicle => dtcVehicle.append(new Option(`${vehicle.marca} ${vehicle.modelo} · ${vehicle.matricula}`, String(vehicle.id))));
        dtcVehicle.value = vehicles.some(vehicle => String(vehicle.id) === previous) ? previous : (vehicles.length === 1 ? String(vehicles[0].id) : '');
    }
    form.dispatchEvent(new CustomEvent('vehicle-photos-loaded', { detail: vehicles }));
    const list = document.getElementById('vehicle-list');
    list.replaceChildren();
    document.getElementById('garage-count').textContent = `${vehicles.length} ${vehicles.length === 1 ? 'vehículo guardado' : 'vehículos guardados'}`;
    if (!vehicles.length) {
        const empty = document.createElement('p');
        empty.textContent = 'Todavía no tienes vehículos. Abre «Añadir vehículo» para registrar el primero.';
        list.append(empty);
    }
    vehicles.forEach(vehicle => {
        const card = document.createElement('article');
        card.className = 'card';
        const title = document.createElement('h2');
        title.textContent = `${vehicle.marca} ${vehicle.modelo}`;
        const details = document.createElement('p');
        details.textContent = `${vehicle.matricula} · ${vehicle.km_actual ?? 0} km`;
        const edit = document.createElement('button');
        edit.className = 'btn';
        edit.textContent = 'Editar';
        edit.onclick = () => {
            addPanel.open = true;
            field('id').value = vehicle.id;
            editingVehicle = vehicle;
            loadMakes(vehicle);
            field('plate').value = vehicle.matricula;
            field('km').value = vehicle.km_actual ?? 0;
            clearPreviews();
            field('photos').value = '';
            retainedPhotos = [...(vehicle.fotos_urls || [])]; showPhotoEditor();
            field('form-title').textContent = 'Editar vehículo';
            field('brand').focus();
        };
        const remove = document.createElement('button');
        remove.className = 'btn';
        remove.textContent = 'Archivar';
        remove.onclick = async () => {
            if (!await confirmAction('Archivar vehículo', `${vehicle.marca} ${vehicle.modelo} (${vehicle.matricula}) dejará de aparecer en tu garaje. Sus citas y datos se conservarán. No puede tener citas futuras pendientes o confirmadas, ni un trabajo confirmado todavía en curso.`, 'Archivar vehículo')) return;
            remove.disabled = true;
            try {
                const result = await window.apiRequest('vehicles', { id: vehicle.id }, 'DELETE');
                message.textContent = result.message;
                if (field('id').value === String(vehicle.id)) form.reset();
                await loadVehicles();
                await loadAppointments();
                window.showToast(result.message);
            } catch (error) { message.textContent = error.message; window.showToast(error.message, true); }
            finally { remove.disabled = false; }
        };
        card.append(title, details);
        const gallery = document.createElement('div');
        gallery.className = 'vehicle-photo-gallery';
        (vehicle.fotos_urls || []).forEach((url, index) => {
            try { if (!['http:', 'https:'].includes(new URL(url, window.location.origin).protocol)) return; } catch { return; }
            const photo = document.createElement('img');
            photo.src = url;
            photo.alt = 'Foto ' + (index + 1) + ' de ' + vehicle.marca + ' ' + vehicle.modelo;
            photo.loading = 'lazy';
            photo.referrerPolicy = 'no-referrer';
            photo.addEventListener('error', () => { photo.replaceWith(document.createTextNode('Foto no disponible')); }, { once: true });
            gallery.append(photo);
        });
        if (gallery.childElementCount) card.append(gallery);
        card.append(edit, remove);
        list.append(card);
    });
}
form.addEventListener('reset', () => {
    editingVehicle = null;
    clearPreviews(); retainedPhotos = []; showPhotoEditor();
    catalogVersion++;
    setTimeout(() => { if (form.isConnected) loadMakes(); }, 0);
    field('id').value = '';
    field('form-title').textContent = 'Añadir vehículo';
});
form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    if (field('brand').disabled || field('model').disabled || !field('brand').value || !field('model').value) {
        window.showToast('Selecciona marca y modelo antes de guardar.', true);
        return;
    }
    button.disabled = true;
    const data = { id: field('id').value, marca: field('brand').value, modelo: field('model').value, matricula: field('plate').value, km_actual: field('km').value, fotos_urls: retainedPhotos };
    try {
        const photos = [...field('photos').files];
        if (photos.length + retainedPhotos.length > 5) throw new Error('Puedes guardar hasta cinco fotos por vehículo.');
        if (photos.some(file => file.size > 5 * 1024 * 1024)) throw new Error('Cada foto debe ocupar como máximo 5 MB.');
        const upload = new FormData();
        upload.append('payload', JSON.stringify(data));
        photos.forEach(file => upload.append('photos[]', file));
        const result = await window.apiRequest('vehicles', upload, 'POST');
        message.textContent = result.message;
        form.reset();
        await loadVehicles();
        garagePanel.open = true;
    } catch (error) { message.textContent = error.message; window.showToast(error.message, true); }
    finally { button.disabled = false; }
});
loadVehicles().catch(error => { message.textContent = error.message; });
loadAppointments().catch(error => {
    const list = document.getElementById('user-appointment-list');
    if (list) list.textContent = error.message;
});
}
