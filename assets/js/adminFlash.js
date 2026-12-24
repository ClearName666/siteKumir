document.addEventListener('DOMContentLoaded', () => {
    const flash = document.getElementById('adminFlash');
    if (!flash) return;
    const message = flash.textContent;
    const type = flash.dataset.type;
    if (typeof window.AdminPanel?.showNotification === 'function') {
        window.AdminPanel.showNotification(message, type);
    } else if (typeof window.showNotification === 'function') {
        window.showNotification(message, type);
    } else {
        flash.hidden = false;
    }
});
