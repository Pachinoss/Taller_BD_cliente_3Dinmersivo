document.getElementById('stage')?.classList.add('legal-stage');

let confirmationTimer;
document.addEventListener('click', async event => {
    const button = event.target.closest('[data-cancel-appointment]');
    if (!button || button.disabled) return;
    if (button.dataset.confirm !== 'true') {
        document.querySelectorAll('[data-cancel-appointment][data-confirm="true"]').forEach(other => {
            other.dataset.confirm = 'false';
            other.textContent = 'Cancelar cita';
        });
        button.dataset.confirm = 'true';
        button.textContent = 'Confirmar cancelación';
        clearTimeout(confirmationTimer);
        confirmationTimer = setTimeout(() => {
            if (!button.isConnected) return;
            button.dataset.confirm = 'false';
            button.textContent = 'Cancelar cita';
        }, 5000);
        return;
    }
    button.disabled = true;
    try {
        const result = await window.apiRequest('adminAppointments', { id: Number(button.dataset.cancelAppointment) }, 'PUT');
        const card = button.closest('.appointment-admin-card');
        const status = card.querySelector('.appointment-status');
        status.textContent = 'Cancelada';
        status.className = 'appointment-status status-cancelada';
        card.classList.add('is-cancelled');
        clearTimeout(confirmationTimer);
        button.dataset.deleteAppointment = button.dataset.cancelAppointment;
        delete button.dataset.cancelAppointment;
        delete button.dataset.confirm;
        button.textContent = 'Borrar cita';
        button.disabled = false;
        const counter = document.getElementById('admin-pending-count');
        counter.textContent = String(Math.max(0, Number(counter.textContent) - 1));
        window.showToast(result.message);
    } catch (error) {
        button.disabled = false;
        button.dataset.confirm = 'false';
        button.textContent = 'Cancelar cita';
        window.showToast(error.message, true);
    }
});

document.addEventListener('click', async event => {
    const button = event.target.closest('[data-delete-appointment]');
    const dialog = document.getElementById('admin-delete-confirm');
    if (!button || button.disabled || dialog.open) return;
    const id = Number(button.dataset.deleteAppointment);
    document.getElementById('admin-delete-title').textContent = `Borrar cita #${id}`;
    dialog.returnValue = 'cancel';
    const confirmed = new Promise(resolve => dialog.addEventListener('close', () => resolve(dialog.returnValue === 'delete'), { once: true }));
    dialog.showModal();
    if (!await confirmed) return;
    button.disabled = true;
    try {
        const result = await window.apiRequest('adminAppointments', { id }, 'DELETE');
        button.closest('.appointment-admin-card').remove();
        const count = document.getElementById('admin-appointment-count');
        count.textContent = String(Math.max(0, Number(count.textContent) - 1));
        const list = document.querySelector('.admin-appointments');
        if (list && !list.querySelector('.appointment-admin-card')) {
            const empty = document.createElement('p');
            empty.className = 'admin-empty';
            empty.textContent = 'No hay citas registradas. Las nuevas solicitudes aparecerán aquí.';
            list.replaceWith(empty);
        }
        window.showToast(result.message);
    } catch (error) {
        button.disabled = false;
        window.showToast(error.message, true);
    }
});
