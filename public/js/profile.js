const profileForm = document.getElementById('profile-form');
if (profileForm) profileForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = profileForm.querySelector('button');
    button.disabled = true;
    try {
        const result = await window.apiRequest('profile', { nombre: document.getElementById('profile-name').value.trim(), telefono: document.getElementById('profile-phone').value.trim(), email: document.getElementById('profile-email').value.trim() }, 'PUT');
        window.showToast(result.message);
        setTimeout(() => location.reload(), 450);
    } catch (error) { window.showToast(error.message, true); }
    finally { button.disabled = false; }
});
