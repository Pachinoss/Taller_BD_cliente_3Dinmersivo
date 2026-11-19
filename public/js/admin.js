let disposeWorkshop = () => {};
export function initializeAdminWorkshop() {
    disposeWorkshop();
    const emailForm = document.getElementById('admin-vehicle-email-form');
    if (emailForm && !emailForm.dataset.initialized) {
        emailForm.dataset.initialized = 'true';
        const vehicle = document.getElementById('admin-email-vehicle');
        const recipient = document.getElementById('admin-email-recipient');
        const subject = document.getElementById('admin-email-subject');
        const message = document.getElementById('admin-email-message');
        const status = document.getElementById('admin-email-status');
        const submit = emailForm.querySelector('[type="submit"]');
        let sending = false;
        const updateRecipient = () => { recipient.value = vehicle.selectedOptions[0]?.dataset.email || ''; };
        vehicle.addEventListener('change', updateRecipient);
        document.querySelectorAll('[data-email-vehicle]').forEach(button => {
            button.addEventListener('click', () => {
                if (sending) return;
                vehicle.value = button.dataset.emailVehicle;
                updateRecipient();
                document.getElementById('admin-email-accordion').open = true;
                emailForm.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'center' });
                message.focus({ preventScroll: true });
            });
        });
        emailForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (sending || !emailForm.reportValidity()) return;
            sending = true;
            const data = { vehiculo_id: Number(vehicle.value), asunto: subject.value.trim(), mensaje: message.value.trim() };
            const controls = [vehicle, subject, message, submit];
            controls.forEach(control => { control.disabled = true; });
            emailForm.setAttribute('aria-busy', 'true');
            submit.textContent = 'Enviando…';
            status.textContent = 'Enviando correo al cliente…';
            status.classList.remove('is-error');
            try {
                const result = await window.apiRequest('adminVehicleEmail', data, 'POST');
                status.textContent = result.message;
                message.value = '';
                window.showToast(result.message);
            } catch (error) {
                status.textContent = error.message;
                status.classList.add('is-error');
                window.showToast(error.message, true);
            } finally {
                sending = false;
                controls.forEach(control => { control.disabled = false; });
                emailForm.removeAttribute('aria-busy');
                submit.textContent = 'Enviar correo al cliente';
            }
        });
    }
    const photoDialog = document.getElementById('admin-client-photo-dialog');
    if (photoDialog && !photoDialog.dataset.initialized) {
        photoDialog.dataset.initialized = 'true';
        document.querySelectorAll('[data-client-photo]').forEach(button => {
            button.addEventListener('click', () => {
                const preview = document.getElementById('admin-client-photo-preview');
                preview.src = button.dataset.clientPhoto;
                preview.alt = 'Foto de perfil de ' + button.dataset.clientName;
                document.getElementById('admin-client-photo-title').textContent = button.dataset.clientName;
                photoDialog.showModal();
            });
        });
    }
    const workshop = document.querySelector('.admin-workshop');
    if (!workshop) {
        window.closeAdminWorkshop = undefined;
        disposeWorkshop = () => {};
        return;
    }
    const listeners = new AbortController();
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = matchMedia('(pointer: fine)');
    let pointerFrame = 0;
    const resetView = () => {
        cancelAnimationFrame(pointerFrame);
        pointerFrame = 0;
        workshop.style.setProperty('--workshop-x', '0px');
        workshop.style.setProperty('--workshop-y', '0px');
    };
    window.closeAdminWorkshop = async () => {
        const shutter = workshop.querySelector('.admin-workshop-shutter');
        const from = getComputedStyle(shutter).transform;
        shutter.getAnimations().forEach(animation => animation.cancel());
        shutter.style.animation = 'none';
        shutter.style.transform = 'translateY(0)';
        document.body.classList.add('admin-workshop-closing');
        if (reducedMotion.matches || !shutter.animate) return;
        await shutter.animate(
            [{ transform: from }, { transform: 'translateY(0)' }],
            { duration: 650, easing: 'cubic-bezier(.4, 0, .2, 1)', fill: 'forwards' }
        ).finished.catch(() => {});
    };
    window.addEventListener('pointermove', event => {
        if (reducedMotion.matches || !finePointer.matches || pointerFrame) return;
        pointerFrame = requestAnimationFrame(() => {
            workshop.style.setProperty('--workshop-x', `${(event.clientX / innerWidth - .5) * -14}px`);
            workshop.style.setProperty('--workshop-y', `${(event.clientY / innerHeight - .5) * -10}px`);
            pointerFrame = 0;
        });
    }, { passive: true, signal: listeners.signal });
    document.documentElement.addEventListener('pointerleave', resetView, { signal: listeners.signal });
    window.addEventListener('blur', resetView, { signal: listeners.signal });
    reducedMotion.addEventListener('change', resetView, { signal: listeners.signal });
    disposeWorkshop = () => { listeners.abort(); resetView(); };
}

let confirmationTimer;
document.addEventListener('click', async event => {
    const button = event.target.closest('[data-confirm-appointment]');
    if (!button || button.disabled) return;
    const card = button.closest('.appointment-admin-card');
    const actions = card.querySelectorAll('button');
    actions.forEach(action => { action.disabled = true; });
    try {
        const result = await window.apiRequest('adminAppointments', { id: Number(button.dataset.confirmAppointment), action: 'confirm' }, 'PUT');
        const status = card.querySelector('.appointment-status');
        status.textContent = 'Confirmada';
        status.className = 'appointment-status status-confirmada';
        const counter = document.getElementById('admin-pending-count');
        counter.textContent = String(Math.max(0, Number(counter.textContent) - 1));
        button.remove();
        window.showToast(result.message);
    } catch (error) { window.showToast(error.message, true); }
    finally { actions.forEach(action => { action.disabled = false; }); }
});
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
    const card = button.closest('.appointment-admin-card');
    const actions = card.querySelectorAll('button');
    actions.forEach(action => { action.disabled = true; });
    const wasPending = card.querySelector('.appointment-status').classList.contains('status-pendiente');
    try {
        const result = await window.apiRequest('adminAppointments', { id: Number(button.dataset.cancelAppointment) }, 'PUT');
        card.querySelector('[data-confirm-appointment]')?.remove();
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
        if (wasPending) counter.textContent = String(Math.max(0, Number(counter.textContent) - 1));
        window.showToast(result.message);
    } catch (error) {
        button.disabled = false;
        button.dataset.confirm = 'false';
        button.textContent = 'Cancelar cita';
        window.showToast(error.message, true);
    }
    finally { actions.forEach(action => { action.disabled = false; }); }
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

document.addEventListener('click', async event => {
    const button = event.target.closest('[data-delete-dtc]');
    const dialog = document.getElementById('admin-dtc-delete-confirm');
    if (!button || !dialog || button.disabled || dialog.open) return;
    const id = Number(button.dataset.deleteDtc);
    dialog.returnValue = 'cancel';
    const confirmed = new Promise(resolve => dialog.addEventListener('close', () => resolve(dialog.returnValue === 'delete'), { once: true }));
    dialog.showModal();
    if (!await confirmed) return;
    button.disabled = true;
    try {
        const result = await window.apiRequest('adminDtc', { id }, 'DELETE');
        const card = button.closest('.admin-dtc-card');
        const archive = card.closest('.admin-dtc-archive');
        card.remove();
        const count = document.querySelector('.admin-stats article:last-child strong');
        if (count) count.textContent = String(Math.max(0, Number(count.textContent) - 1));
        if (archive) {
            const remaining = archive.querySelectorAll('.admin-dtc-card').length;
            archive.querySelector('.admin-dtc-archive-count').textContent = String(remaining);
            if (!remaining) archive.hidden = true;
        }
        window.showToast(result.message);
    } catch (error) {
        button.disabled = false;
        window.showToast(error.message, true);
    }
});
