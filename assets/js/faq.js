const questionForm = document.getElementById('questionForm');

if (questionForm) {
    questionForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        const form = this;
        const submitBtn = form.querySelector('.submit-btn');
        const originalText = submitBtn ? submitBtn.textContent : '';

        if (submitBtn) {
            submitBtn.textContent = 'Отправка...';
            submitBtn.disabled = true;
        }

        try {
            const response = await fetch('faq.php', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (data.status === 'success') {
                alert(data.message);
                form.reset();
            } else {
                alert('Ошибка: ' + (data.message || 'Не удалось отправить вопрос.'));
            }
        } catch (error) {
            console.error('FAQ submit error:', error);
            alert('Произошла ошибка при связи с сервером.');
        } finally {
            if (submitBtn) {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const faqItems = document.querySelectorAll('.faq-item');

    if (faqItems.length > 0) {
        setTimeout(() => {
            const firstToggle = faqItems[0].querySelector('.faq-toggle');
            if (firstToggle) {
                firstToggle.checked = true;
            }
        }, 500);
    }

    if (faqItems.length > 0 && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        faqItems.forEach(item => {
            item.style.animationPlayState = 'paused';
            observer.observe(item);
        });
    }

    const faqToggles = document.querySelectorAll('.faq-toggle');
    faqToggles.forEach(toggle => {
        toggle.addEventListener('change', function () {
            if (this.checked) {
                faqToggles.forEach(otherToggle => {
                    if (otherToggle !== this) {
                        otherToggle.checked = false;
                    }
                });
            }
        });
    });
});
