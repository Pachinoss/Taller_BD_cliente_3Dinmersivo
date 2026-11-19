export function initializeProfile() {
const root = document.getElementById('profile-form');
if (!root || root.dataset.initialized) return;
root.dataset.initialized = 'true';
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

const photoButton = document.getElementById('profile-photo-button');
if (photoButton) {
    const dialog = document.getElementById('profile-photo-dialog');
    const image = document.getElementById('profile-photo');
    const empty = document.getElementById('profile-photo-empty');
    const options = document.getElementById('profile-photo-options');
    const status = document.getElementById('profile-photo-status');
    let selected = photoButton.dataset.selected || '';
    let saving = false;
    function render(vehicles) {
        const urls = [...new Set([...vehicles.flatMap(vehicle => vehicle.fotos_urls || []), ...(selected ? [selected] : [])])].filter(url => {
            try { return ['http:', 'https:'].includes(new URL(url, location.origin).protocol); } catch { return false; }
        });
        const current = urls.includes(selected) ? selected : (urls[0] || '');
        image.hidden = !current; empty.hidden = !!current;
        if (current) { image.src = current; image.referrerPolicy = 'no-referrer'; } else image.removeAttribute('src');
        options.replaceChildren();
        status.textContent = urls.length ? '' : 'Añade fotos a un vehículo para elegir tu imagen de perfil.';
        urls.forEach((url, index) => {
            const button = document.createElement('button'); button.type = 'button'; button.className = 'profile-photo-option';
            button.setAttribute('aria-label', 'Usar foto ' + (index + 1)); button.setAttribute('aria-pressed', String(url === current));
            const preview = document.createElement('img'); preview.src = url; preview.alt = 'Foto ' + (index + 1); preview.referrerPolicy = 'no-referrer';
            button.append(preview);
            button.onclick = async () => {
                if (saving) return;
                saving = true; options.querySelectorAll('button').forEach(item => { item.disabled = true; });
                status.textContent = 'Guardando foto…';
                try {
                    await window.apiRequest('profile', { foto_perfil_url: url }, 'PUT');
                    selected = url; render(vehicles); dialog.close(); window.showToast('Foto de perfil actualizada');
                } catch (error) { status.textContent = error.message; }
                finally { saving = false; options.querySelectorAll('button').forEach(item => { item.disabled = false; }); }
            };
            options.append(button);
        });
    }
    photoButton.onclick = () => dialog.showModal();
    document.getElementById('vehicle-form').addEventListener('vehicle-photos-loaded', event => render(event.detail));
}

}
