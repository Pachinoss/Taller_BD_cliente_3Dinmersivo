export function initializeVehicles() {
const form = document.getElementById('vehicle-form');
if (!form || form.dataset.initialized) return;
form.dataset.initialized = 'true';
const message = document.getElementById('vehicle-message');
const addPanel = document.getElementById('add-vehicle-panel');
const garagePanel = document.getElementById('garage-panel');
const field = name => document.getElementById('vehicle-' + name);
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
    dtcInput.addEventListener('input', () => {
        dtcInput.value = dtcInput.value.toUpperCase().replace(/[^PBCU0-9A-F\s-]/g, '').slice(0, 6);
    });
    dtcForm.addEventListener('submit', async event => {
        event.preventDefault();
        const button = dtcForm.querySelector('[type="submit"]');
        if (button.disabled) return;
        dtcError.hidden = true;
        dtcResult.hidden = true;
        button.disabled = true;
        try {
            const result = await window.apiRequest('dtc?code=' + encodeURIComponent(dtcInput.value));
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
            dtcResult.hidden = false;
        } catch (error) {
            dtcError.textContent = error.message;
            dtcError.hidden = false;
        } finally { button.disabled = false; }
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
        vehicle.textContent = `${appointment.marca} ${appointment.modelo} · ${appointment.matricula}`;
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
            field('form-title').textContent = 'Editar vehículo';
            field('brand').focus();
        };
        const remove = document.createElement('button');
        remove.className = 'btn';
        remove.textContent = 'Eliminar';
        remove.onclick = async () => {
            if (!await confirmAction('Eliminar vehículo', `Se eliminarán definitivamente ${vehicle.marca} ${vehicle.modelo} (${vehicle.matricula}) y todas sus citas vinculadas. Esta acción no se puede deshacer.`, 'Eliminar vehículo')) return;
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
        card.append(title, details, edit, remove);
        list.append(card);
    });
}
form.addEventListener('reset', () => {
    editingVehicle = null;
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
    const data = { id: field('id').value, marca: field('brand').value, modelo: field('model').value, matricula: field('plate').value, km_actual: field('km').value };
    try {
        const result = await window.apiRequest('vehicles', data, data.id ? 'PUT' : 'POST');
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
