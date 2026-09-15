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
        button.remove();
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
