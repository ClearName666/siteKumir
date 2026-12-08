document.addEventListener('DOMContentLoaded', () => {
    const toggleSidebar = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    if (toggleSidebar && sidebar) {
        toggleSidebar.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
    }

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('message')) {
        showNotification(
            urlParams.get('message') || '',
            urlParams.get('type') || 'info'
        );
        window.history.replaceState({}, document.title, window.location.pathname);
    }

    document.querySelectorAll('.btn-delete').forEach(button => {
        button.addEventListener('click', (e) => {
            if (!confirm('Вы уверены, что хотите удалить этот элемент? Это действие нельзя отменить.')) {
                e.preventDefault();
            }
        });
    });

    document.querySelectorAll('a[href*="logout"]').forEach(link => {
        link.addEventListener('click', (e) => {
            if (!confirm('Вы уверены, что хотите выйти?')) {
                e.preventDefault();
            }
        });
    });
});

function showNotification(message, type = 'info') {
    const safeType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
    const iconName = safeType === 'success' ? 'check-circle' : safeType === 'error' ? 'exclamation-circle' : 'info-circle';

    const notification = document.createElement('div');
    notification.className = `notification ${safeType}`;

    const icon = document.createElement('i');
    icon.className = `fas fa-${iconName}`;

    const textSpan = document.createElement('span');
    textSpan.textContent = String(message);

    notification.append(icon, textSpan);
    document.body.appendChild(notification);

    setTimeout(() => {
        notification.style.animation = 'slideInRight 0.5s ease reverse';
        setTimeout(() => notification.remove(), 500);
    }, 3000);
}

window.showNotification = showNotification;
