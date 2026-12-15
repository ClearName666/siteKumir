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

    // Инициализация стилизованных кнопок и зон выбора файлов (.admin-file-picker)
    document.querySelectorAll('.admin-file-picker').forEach(picker => {
        const fileInput = picker.querySelector('.admin-file-picker__input');
        const nameEl = picker.querySelector('.admin-file-picker__name');
        if (!fileInput || !nameEl) {
            return;
        }

        const defaultPlaceholder = nameEl.getAttribute('data-placeholder') || nameEl.textContent || 'Файл не выбран';

        const formatBytes = (bytes) => {
            if (!Number.isFinite(bytes) || bytes <= 0) return '';
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' МБ';
            return Math.max(1, Math.round(bytes / 1024)) + ' КБ';
        };

        const updateLabel = (files) => {
            if (files && files.length > 0) {
                const f = files[0];
                const sizeText = formatBytes(f.size);
                nameEl.textContent = f.name + (sizeText ? ` (${sizeText})` : '');
                picker.classList.add('has-file');
            } else {
                nameEl.textContent = defaultPlaceholder;
                picker.classList.remove('has-file');
            }
        };

        fileInput.addEventListener('change', () => {
            updateLabel(fileInput.files);
        });

        ['dragenter', 'dragover'].forEach(evtName => {
            picker.addEventListener(evtName, (e) => {
                e.preventDefault();
                picker.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend', 'drop'].forEach(evtName => {
            picker.addEventListener(evtName, () => {
                picker.classList.remove('is-dragover');
            });
        });

        picker.addEventListener('drop', (e) => {
            e.preventDefault();
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                try {
                    fileInput.files = e.dataTransfer.files;
                    updateLabel(fileInput.files);
                } catch (_) {
                    // В старых движках присваивание FileList может быть запрещено
                }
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
