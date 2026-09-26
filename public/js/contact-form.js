export function initializeContactForm() {
    const form = document.getElementById('contact-form');
    if (!form || form.dataset.initialized) return;
    form.dataset.initialized = 'true';
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        if (button.disabled) return;
        const status = form.querySelector('#contact-status');
        button.disabled = true;
        status.hidden = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'No se pudo enviar el mensaje');
            form.reset();
            status.classList.remove('is-error');
            status.textContent = 'Mensaje enviado. Te responderemos lo antes posible.';
        } catch (error) {
            status.classList.add('is-error');
            status.textContent = error.message || 'No se pudo enviar el mensaje. Inténtalo de nuevo.';
        } finally {
            status.hidden = false;
            button.disabled = false;
        }
    });
}
