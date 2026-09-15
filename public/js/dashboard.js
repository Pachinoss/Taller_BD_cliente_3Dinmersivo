import './scene.js';
import './profile.js';

const suggestion = document.getElementById('vehicle-suggestion');
document.getElementById('suggest-add-vehicle')?.addEventListener('click', () => {
    const panel = document.getElementById('add-vehicle-panel');
    panel.open = true;
    panel.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
    setTimeout(() => document.getElementById('vehicle-brand')?.focus(), 350);
});
document.getElementById('suggest-later')?.addEventListener('click', async event => {
    event.currentTarget.disabled = true;
    try {
        await window.apiRequest('dismissVehiclePrompt', {});
        suggestion?.remove();
    } catch (error) {
        event.currentTarget.disabled = false;
        window.showToast(error.message, true);
    }
});
