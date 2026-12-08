const contactForm = document.getElementById('contactForm');

if (contactForm) {
    contactForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        const form = this;
        const submitBtn = form.querySelector('.submit-btn');
        const originalText = submitBtn ? submitBtn.textContent : '';

        if (submitBtn) {
            submitBtn.textContent = 'Отправка...';
            submitBtn.disabled = true;
        }

        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.status === 'success') {
                alert(data.message);
                form.reset();
            } else {
                alert('Ошибка: ' + (data.message || 'Не удалось отправить сообщение.'));
            }
        } catch (error) {
            console.error('Feedback error:', error);
            alert('Произошла ошибка при отправке. Попробуйте позже.');
        } finally {
            if (submitBtn) {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }
    });
}

function copyToClipboard(text, element) {
    if (!text) return;

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(text)
            .then(() => showCopyNotification(element, 'Скопировано!'))
            .catch(() => fallbackCopyText(text, element));
    } else {
        fallbackCopyText(text, element);
    }
}

function fallbackCopyText(text, element) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.cssText = 'position:fixed;opacity:0;pointer-events:none;';
    document.body.appendChild(textarea);
    textarea.select();

    try {
        document.execCommand('copy');
        showCopyNotification(element, 'Скопировано!');
    } catch {
        showCopyNotification(element, 'Ошибка копирования', true);
    } finally {
        textarea.remove();
    }
}

function showCopyNotification(element, message, isError = false) {
    if (!element) return;

    const notification = document.createElement('div');
    notification.textContent = message;
    notification.style.cssText = `
        position: absolute;
        background: ${isError ? '#f44336' : '#4CAF50'};
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 12px;
        top: -30px;
        left: 50%;
        transform: translateX(-50%);
        white-space: nowrap;
        z-index: 1000;
        pointer-events: none;
    `;

    if (getComputedStyle(element).position === 'static') {
        element.style.position = 'relative';
    }

    element.appendChild(notification);
    setTimeout(() => notification.remove(), 2000);
}

window.copyToClipboard = copyToClipboard;
