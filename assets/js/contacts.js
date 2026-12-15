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

document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('yandex-map');
    if (mapEl) {
        const lat = parseFloat(mapEl.getAttribute('data-lat') || '52.275444');
        const lng = parseFloat(mapEl.getAttribute('data-lng') || '104.278817');
        const addr = mapEl.getAttribute('data-address') || 'НТЦ КУМИР';
        const coords = [Number.isFinite(lat) ? lat : 52.275444, Number.isFinite(lng) ? lng : 104.278817];

        const initYandexMap = () => {
            if (typeof window.ymaps === 'undefined') return;
            window.ymaps.ready(() => {
                const map = new window.ymaps.Map('yandex-map', {
                    center: coords,
                    zoom: 16,
                    controls: ['zoomControl', 'fullscreenControl']
                }, {
                    suppressMapOpenBlock: true
                });
                const placemark = new window.ymaps.Placemark(coords, {
                    balloonContentHeader: 'НТЦ КУМИР',
                    balloonContentBody: addr,
                    hintContent: 'НТЦ КУМИР',
                    iconCaption: 'НТЦ КУМИР'
                }, {
                    preset: 'islands#darkBlueHomeCircleIcon',
                    iconColor: '#1554b4'
                });
                map.geoObjects.add(placemark);
            });
        };

        if (document.readyState === 'complete') {
            initYandexMap();
        } else {
            window.addEventListener('load', initYandexMap, { once: true });
        }
    }

    document.querySelectorAll('.js-copy-office-address').forEach(btn => {
        btn.addEventListener('click', () => {
            const addr = btn.getAttribute('data-address') || '';
            copyToClipboard(addr, btn);
        });
    });

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        document.querySelectorAll('.contacts-section, .map-section, .offices-section').forEach(section => {
            section.style.opacity = '0';
            section.style.transform = 'translateY(30px)';
            section.style.transition = 'opacity 0.6s, transform 0.6s';
            observer.observe(section);
        });
    }

    document.querySelectorAll('.contact-item').forEach((item, index) => {
        item.style.animationDelay = (index * 0.1) + 's';
    });
});
