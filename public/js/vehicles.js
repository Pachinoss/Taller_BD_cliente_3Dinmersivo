export function initializeVehicles() {
const form = document.getElementById('vehicle-form');
if (!form || form.dataset.initialized) return;
form.dataset.initialized = 'true';
const message = document.getElementById('vehicle-message');
const addPanel = document.getElementById('add-vehicle-panel');
const garagePanel = document.getElementById('garage-panel');
const field = name => document.getElementById('vehicle-' + name);
async function loadAppointments() {
    const list = document.getElementById('user-appointment-list');
    if (!list) return;
    const appointments = await window.apiRequest('appointments');
    list.replaceChildren();
    const futurePending = appointments.filter(appointment => appointment.estado === 'pendiente' && new Date(appointment.fecha_cita.replace(' ', 'T')) >= new Date()).length;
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
        link.href = '/Taller_BD_cliente/cita';
        link.textContent = 'Pedir cita';
        empty.append(text, link);
        list.append(empty);
        return;
    }
    appointments.forEach(appointment => {
        const card = document.createElement('article');
        card.className = `user-appointment-card status-${appointment.estado === 'cancelada' ? 'cancelada' : 'pendiente'}`;
        const heading = document.createElement('div');
        heading.className = 'user-appointment-heading';
        const title = document.createElement('strong');
        title.textContent = appointment.servicio_nombre;
        const status = document.createElement('span');
        status.className = 'appointment-status';
        status.textContent = appointment.estado === 'cancelada' ? 'Cancelada' : 'Pendiente';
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
        if (appointment.estado === 'pendiente' && date >= new Date()) {
            const reminder = document.createElement('small');
            reminder.textContent = 'Te enviaremos un recordatorio por correo el día anterior.';
            card.append(reminder);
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
            field('brand').value = vehicle.marca;
            field('model').value = vehicle.modelo;
            field('plate').value = vehicle.matricula;
            field('km').value = vehicle.km_actual ?? 0;
            field('form-title').textContent = 'Editar vehículo';
            field('brand').focus();
        };
        const remove = document.createElement('button');
        remove.className = 'btn';
        remove.textContent = 'Eliminar';
        remove.onclick = async () => {
            if (!confirm(`¿Eliminar el vehículo ${vehicle.matricula}?`)) return;
            remove.disabled = true;
            try {
                const result = await window.apiRequest('vehicles', { id: vehicle.id }, 'DELETE');
                message.textContent = result.message;
                if (field('id').value === String(vehicle.id)) form.reset();
                await loadVehicles();
            } catch (error) { message.textContent = error.message; }
            finally { remove.disabled = false; }
        };
        card.append(title, details, edit, remove);
        list.append(card);
    });
}
form.addEventListener('reset', () => {
    field('id').value = '';
    field('form-title').textContent = 'Añadir vehículo';
});
form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    button.disabled = true;
    const data = { id: field('id').value, marca: field('brand').value, modelo: field('model').value, matricula: field('plate').value, km_actual: field('km').value };
    try {
        const result = await window.apiRequest('vehicles', data, data.id ? 'PUT' : 'POST');
        message.textContent = result.message;
        form.reset();
        document.getElementById('vehicle-suggestion')?.remove();
        await loadVehicles();
        garagePanel.open = true;
    } catch (error) { message.textContent = error.message; }
    finally { button.disabled = false; }
});
loadVehicles().catch(error => { message.textContent = error.message; });
loadAppointments().catch(error => {
    const list = document.getElementById('user-appointment-list');
    if (list) list.textContent = error.message;
});
}
