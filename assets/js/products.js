document.addEventListener('DOMContentLoaded', () => {
    // Плавное появление карточек товаров (один общий observer вместо дублирования)
    const productCards = document.querySelectorAll('.product-card');
    if (productCards.length > 0 && 'IntersectionObserver' in window) {
        const productObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    productObserver.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        productCards.forEach(card => productObserver.observe(card));
    }

    // 3D-наклон карточек с rAF-троттлингом без лишней нагрузки на поток рендеринга
    document.querySelectorAll('.category-card').forEach(card => {
        let rafId = null;

        card.addEventListener('mousemove', (e) => {
            if (rafId !== null) return;
            rafId = requestAnimationFrame(() => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const rotateY = (x - rect.width / 2) / 25;
                const rotateX = (rect.height / 2 - y) / 25;

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-10px)`;
                rafId = null;
            });
        }, { passive: true });

        card.addEventListener('mouseleave', () => {
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) translateY(0)';
        });
    });

    // Анимация цены на детальной странице товара
    document.querySelectorAll('.product-price-value').forEach(priceElement => {
        const priceNumber = parseFloat((priceElement.textContent || '').replace(/[^\d]/g, ''));
        if (priceNumber > 0) {
            priceElement.style.opacity = '0';
            priceElement.style.transform = 'translateY(20px)';

            setTimeout(() => {
                priceElement.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                priceElement.style.opacity = '1';
                priceElement.style.transform = 'translateY(0)';
            }, 300);
        }
    });

    // Эффект волны (ripple) при клике на карточки
    if (!document.getElementById('product-ripple-style')) {
        const style = document.createElement('style');
        style.id = 'product-ripple-style';
        style.textContent = '@keyframes ripple { to { transform: scale(4); opacity: 0; } }';
        document.head.appendChild(style);
    }

    document.querySelectorAll('.product-card, .category-card').forEach(card => {
        card.addEventListener('click', function (e) {
            const link = this.querySelector('a');
            if (!link || !link.contains(e.target)) return;

            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;

            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(29, 78, 216, 0.22);
                transform: scale(0);
                animation: ripple 0.6s linear;
                width: ${size}px;
                height: ${size}px;
                top: ${y}px;
                left: ${x}px;
                pointer-events: none;
                z-index: 1;
            `;

            this.appendChild(ripple);
            setTimeout(() => ripple.remove(), 600);
        });
    });

    // Модальное окно запроса КП
    const modal = document.getElementById('kpModal');
    const openBtns = document.querySelectorAll('.open-kp-modal');
    const closeBtn = modal ? modal.querySelector('.close-modal') : null;
    const kpForm = document.getElementById('kpForm');

    const closeModal = () => {
        if (modal) modal.style.display = 'none';
    };

    if (modal && openBtns.length > 0) {
        openBtns.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const productName = this.getAttribute('data-product') || '';
                const titleEl = document.getElementById('modalProductName');
                const inputEl = document.getElementById('kpProductInput');
                if (titleEl) titleEl.textContent = 'Товар: ' + productName;
                if (inputEl) inputEl.value = productName;
                modal.style.display = 'flex';
            });
        });

        closeBtn?.addEventListener('click', closeModal);

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeModal();
            }
        });
    }

    if (kpForm) {
        kpForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            e.stopPropagation();

            const submitBtn = this.querySelector('.submit-kp-btn');
            const originalText = submitBtn ? submitBtn.textContent : '';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Отправка...';
            }

            try {
                const response = await fetch('products.php', {
                    method: 'POST',
                    body: new FormData(this),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                const data = await response.json();
                if (data.status === 'success') {
                    alert(data.message);
                    kpForm.reset();
                    closeModal();
                } else {
                    alert('Ошибка: ' + (data.message || 'Не удалось отправить запрос.'));
                }
            } catch (error) {
                console.error('KP request error:', error);
                alert('Не удалось отправить запрос. Попробуйте позже.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            }
        });
    }
});
