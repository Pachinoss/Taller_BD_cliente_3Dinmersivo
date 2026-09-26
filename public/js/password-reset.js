export function initializePasswordReset() {
const message = document.getElementById('password-message');
if (!message || message.dataset.bound === 'true') return;
message.dataset.bound = 'true';
const showMessage = (text, isError = false) => {
    message.textContent = text;
    message.hidden = false;
    message.classList.toggle('error', isError);
};
document.getElementById('forgot-password-form')?.addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const result = await window.apiRequest('forgotPassword', { email: document.getElementById('recovery-email').value.trim() });
        showMessage(result.message);
        form.reset();
    } catch (error) { showMessage(error.message, true); }
    finally { button.disabled = false; }
});
document.getElementById('reset-password-form')?.addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const password = document.getElementById('new-password').value;
    if (password !== document.getElementById('confirm-password').value) {
        showMessage('Las contraseñas no coinciden.', true);
        return;
    }
    const token = new URLSearchParams(location.search).get('token') || '';
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const result = await window.apiRequest('resetPassword', { token, password });
        history.replaceState(null, '', location.pathname);
        showMessage(result.message);
        form.reset();
        form.hidden = true;
    } catch (error) { showMessage(error.message, true); }
    finally { button.disabled = false; }
});
}
