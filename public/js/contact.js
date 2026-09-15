import './scene.js';
const contactForm = document.getElementById('contact-form');
if (contactForm) contactForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = contactForm.querySelector('[type="submit"]');
    const status = document.getElementById('contact-status');
    button.disabled = true;
    status.hidden = true;
    try {
        const response = await fetch(contactForm.action, { method: 'POST', body: new FormData(contactForm), headers: { Accept: 'application/json' } });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'No se pudo enviar el mensaje');
        contactForm.reset();
        status.classList.remove('is-error');
        status.textContent = 'Mensaje enviado. Te responderemos lo antes posible.';
        status.hidden = false;
    } catch (error) {
        status.classList.add('is-error');
        status.textContent = error.message || 'No se pudo enviar el mensaje. Inténtalo de nuevo.';
        status.hidden = false;
    } finally { button.disabled = false; }
});
