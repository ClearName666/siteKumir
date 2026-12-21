document.addEventListener('DOMContentLoaded', () => {
    const header = document.getElementById('siteHeader') || document.querySelector('.main-header');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    const searchModal = document.getElementById('siteSearchModal');
    const requestModal = document.getElementById('headerRequestModal');
    const openSearchBtn = document.getElementById('openSearchBtn');
    const openRequestBtn = document.getElementById('openRequestModalBtn');
    const searchInput = document.getElementById('hdr_search_input');
    const searchResults = document.getElementById('hdr_search_results');
    const reqForm = document.getElementById('hdr_req_form');
    const reqStatus = document.getElementById('hdr_req_status');
    const reqSubmit = document.getElementById('hdr_req_submit');

    let lastFocusedTrigger = null;

    const isAnyOverlayOpen = () => {
        const mobOpen = Boolean(mobileMenu && mobileMenu.classList.contains('active'));
        const searchOpen = Boolean(searchModal && !searchModal.hidden);
        const reqOpen = Boolean(requestModal && !requestModal.hidden);
        return mobOpen || searchOpen || reqOpen;
    };

    const syncBodyScrollLock = () => {
        document.body.classList.toggle('no-scroll', isAnyOverlayOpen());
    };

    // ---------- Выпадающие подменю на десктопе ----------
    const dropdownItems = Array.from(document.querySelectorAll('.nav-item.has-dropdown'));

    const closeAllDropdowns = (exceptItem = null) => {
        dropdownItems.forEach(item => {
            if (item === exceptItem) return;
            item.classList.remove('is-open');
            item.querySelectorAll('[aria-expanded]').forEach(btn => btn.setAttribute('aria-expanded', 'false'));
        });
    };

    dropdownItems.forEach(item => {
        const toggleBtns = item.querySelectorAll('.nav-chevron-btn, .nav-dropdown-trigger');
        toggleBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const willOpen = !item.classList.contains('is-open');
                closeAllDropdowns(willOpen ? item : null);
                item.classList.toggle('is-open', willOpen);
                btn.setAttribute('aria-expanded', String(willOpen));
            });
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.nav-item.has-dropdown')) {
            closeAllDropdowns();
        }
    });

    // ---------- Мобильное меню и аккордеоны ----------
    const closeMobileMenu = () => {
        if (!mobileMenu || !mobileMenu.classList.contains('active')) return;
        mobileMenu.classList.remove('active');
        mobileMenu.setAttribute('aria-hidden', 'true');
        if (mobileMenuBtn) {
            mobileMenuBtn.classList.remove('is-open');
            mobileMenuBtn.setAttribute('aria-expanded', 'false');
        }
        syncBodyScrollLock();
    };

    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            const isOpen = mobileMenu.classList.toggle('active');
            mobileMenu.setAttribute('aria-hidden', String(!isOpen));
            mobileMenuBtn.classList.toggle('is-open', isOpen);
            mobileMenuBtn.setAttribute('aria-expanded', String(isOpen));
            syncBodyScrollLock();
        });

        mobileMenu.querySelectorAll('.mobile-submenu-toggle').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = btn.getAttribute('aria-controls');
                const sub = targetId ? document.getElementById(targetId) : null;
                if (!sub) return;
                const expanded = btn.getAttribute('aria-expanded') === 'true';
                btn.setAttribute('aria-expanded', String(!expanded));
                sub.hidden = expanded;
            });
        });

        mobileMenu.querySelectorAll('a:not(.open-header-request)').forEach(link => {
            link.addEventListener('click', () => {
                closeMobileMenu();
            });
        });
    }

    // ---------- Состояние шапки при прокрутке (с гистерезисом против дрожания) ----------
    if (header) {
        let ticking = false;
        let isScrolled = header.classList.contains('scrolled');
        const updateHeader = () => {
            const y = window.scrollY;
            if (!isScrolled && y > 24) {
                isScrolled = true;
                header.classList.add('scrolled');
            } else if (isScrolled && y < 10) {
                isScrolled = false;
                header.classList.remove('scrolled');
            }
            ticking = false;
        };
        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(updateHeader);
                ticking = true;
            }
        }, { passive: true });
        updateHeader();
    }

    // ---------- Управление модальными окнами с захватом фокуса ----------
    const getFocusable = (root) => Array.from(
        root.querySelectorAll('a[href], button:not(:disabled), input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])')
    ).filter(el => el.offsetParent !== null);

    const openModal = (modalEl, triggerEl = null, initialFocusEl = null) => {
        if (!modalEl) return;
        closeAllDropdowns();
        closeMobileMenu();
        if (modalEl !== searchModal && searchModal) searchModal.hidden = true;
        if (modalEl !== requestModal && requestModal) requestModal.hidden = true;

        lastFocusedTrigger = triggerEl || document.activeElement;
        modalEl.hidden = false;
        syncBodyScrollLock();

        requestAnimationFrame(() => {
            const targetFocus = initialFocusEl || getFocusable(modalEl)[0];
            targetFocus?.focus();
        });
    };

    const closeModal = (modalEl) => {
        if (!modalEl || modalEl.hidden) return;
        modalEl.hidden = true;
        syncBodyScrollLock();
        if (lastFocusedTrigger && typeof lastFocusedTrigger.focus === 'function') {
            lastFocusedTrigger.focus();
            lastFocusedTrigger = null;
        }
    };

    [searchModal, requestModal].forEach(modalEl => {
        if (!modalEl) return;
        modalEl.addEventListener('click', (e) => {
            if (e.target === modalEl) {
                closeModal(modalEl);
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-close-modal');
            const target = id ? document.getElementById(id) : null;
            closeModal(target);
        });
    });

    document.addEventListener('keydown', (e) => {
        // Ctrl+K / Cmd+K (через физический код клавиши KeyK — работает и в русской раскладке ЙЦУКЕН)
        if ((e.ctrlKey || e.metaKey) && e.code === 'KeyK') {
            if (searchModal) {
                e.preventDefault();
                if (searchModal.hidden) {
                    openModal(searchModal, openSearchBtn, searchInput);
                } else {
                    closeModal(searchModal);
                }
            }
            return;
        }

        if (e.key === 'Escape') {
            if (searchModal && !searchModal.hidden) {
                closeModal(searchModal);
                return;
            }
            if (requestModal && !requestModal.hidden) {
                closeModal(requestModal);
                return;
            }
            if (mobileMenu && mobileMenu.classList.contains('active')) {
                closeMobileMenu();
                mobileMenuBtn?.focus();
                return;
            }
            closeAllDropdowns();
        }

        // Ловушка фокуса Tab внутри открытого модального окна
        if (e.key === 'Tab') {
            const activeModal = (searchModal && !searchModal.hidden)
                ? searchModal
                : ((requestModal && !requestModal.hidden) ? requestModal : null);
            if (!activeModal) return;

            const focusables = getFocusable(activeModal);
            if (focusables.length === 0) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    // ---------- Живой поиск по сайту ----------
    const searchCache = new Map();
    let searchTimer = null;
    let searchAbort = null;

    const renderSearchHint = (text) => {
        if (!searchResults) return;
        searchResults.textContent = '';
        const div = document.createElement('div');
        div.className = 'hdr-search-hint';
        div.textContent = text;
        searchResults.appendChild(div);
    };

    const renderSearchItems = (items) => {
        if (!searchResults) return;
        searchResults.textContent = '';

        if (!Array.isArray(items) || items.length === 0) {
            renderSearchHint('По вашему запросу ничего не найдено.');
            return;
        }

        const frag = document.createDocumentFragment();
        items.forEach(item => {
            const a = document.createElement('a');
            a.className = 'hdr-search-item';
            a.href = item.url || '#';

            const badge = document.createElement('div');
            badge.className = 'hdr-search-item__badge';
            badge.textContent = item.type || 'Раздел';

            const title = document.createElement('div');
            title.className = 'hdr-search-item__title';
            title.textContent = item.title || '';

            a.appendChild(badge);
            a.appendChild(title);

            if (item.snippet) {
                const snippet = document.createElement('div');
                snippet.className = 'hdr-search-item__snippet';
                snippet.textContent = item.snippet;
                a.appendChild(snippet);
            }

            a.addEventListener('click', () => closeModal(searchModal));
            frag.appendChild(a);
        });
        searchResults.appendChild(frag);
    };

    if (openSearchBtn && searchModal) {
        openSearchBtn.addEventListener('click', () => {
            openModal(searchModal, openSearchBtn, searchInput);
        });
    }

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            if (searchAbort) {
                searchAbort.abort();
                searchAbort = null;
            }

            const q = searchInput.value.trim();
            if ([...q].length < 2) {
                renderSearchHint('Введите минимум 2 символа — например: модем, АСКУЭ, телеметрия.');
                return;
            }

            const cacheKey = q.toLowerCase();
            if (searchCache.has(cacheKey)) {
                renderSearchItems(searchCache.get(cacheKey));
                return;
            }

            renderSearchHint('Поиск...');
            searchTimer = setTimeout(async () => {
                searchAbort = new AbortController();
                try {
                    const res = await fetch('/search.php?q=' + encodeURIComponent(q), {
                        signal: searchAbort.signal,
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (res.ok && data.status === 'success') {
                        searchCache.set(cacheKey, data.results || []);
                        renderSearchItems(data.results || []);
                    } else {
                        renderSearchHint(data.message || 'Не удалось выполнить поиск.');
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    renderSearchHint('Ошибка соединения при поиске.');
                }
            }, 300);
        });
    }

    // ---------- Модальное окно «Оставить заявку» ----------
    const openPrefilledRequestModal = ({ subject = '', message = '', trigger = null } = {}) => {
        if (!requestModal) return;
        if (reqStatus) {
            reqStatus.hidden = true;
            reqStatus.className = 'hdr-req-status';
        }
        const subjSelect = document.getElementById('hdr_req_subject');
        const msgTextarea = document.getElementById('hdr_req_message');
        if (subjSelect && subject) {
            const hasOption = Array.from(subjSelect.options).some(opt => opt.value === subject);
            if (hasOption) {
                subjSelect.value = subject;
            }
        }
        if (msgTextarea && message) {
            msgTextarea.value = message;
        }
        openModal(requestModal, trigger, document.getElementById('hdr_req_name'));
    };

    window.kumirOpenRequestModal = openPrefilledRequestModal;

    const bindRequestTriggers = (el) => {
        if (!el || !requestModal) return;
        el.addEventListener('click', (e) => {
            e.preventDefault();
            openPrefilledRequestModal({
                subject: el.getAttribute('data-request-subject') || '',
                message: el.getAttribute('data-request-message') || '',
                trigger: el
            });
        });
    };

    bindRequestTriggers(openRequestBtn);
    document.querySelectorAll('.open-header-request').forEach(bindRequestTriggers);

    const bindAjaxFeedbackForm = (formEl, statusEl, submitEl, statusBaseClass, onSuccess = null) => {
        if (!formEl || !submitEl) return;
        formEl.addEventListener('submit', async (e) => {
            e.preventDefault();
            const labelSpan = submitEl.querySelector('span');
            const originalLabel = labelSpan ? labelSpan.textContent : 'Отправить заявку';

            submitEl.disabled = true;
            if (labelSpan) labelSpan.textContent = 'Отправка...';
            if (statusEl) {
                statusEl.hidden = true;
                window.kumirRecalcSnap?.();
            }

            try {
                const res = await fetch('/contacts.php', {
                    method: 'POST',
                    body: new FormData(formEl),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (statusEl) {
                    statusEl.textContent = data.message || (data.status === 'success' ? 'Заявка успешно отправлена!' : 'Ошибка отправки.');
                    statusEl.className = statusBaseClass + ' ' + (data.status === 'success' ? 'is-success' : 'is-error');
                    statusEl.hidden = false;
                    window.kumirRecalcSnap?.();
                }
                if (data.status === 'success') {
                    formEl.reset();
                    onSuccess?.();
                }
            } catch {
                if (statusEl) {
                    statusEl.textContent = 'Не удалось отправить заявку. Проверьте соединение и попробуйте снова.';
                    statusEl.className = statusBaseClass + ' is-error';
                    statusEl.hidden = false;
                    window.kumirRecalcSnap?.();
                }
            } finally {
                submitEl.disabled = false;
                if (labelSpan) labelSpan.textContent = originalLabel;
            }
        });
    };

    bindAjaxFeedbackForm(reqForm, reqStatus, reqSubmit, 'hdr-req-status', () => {
        setTimeout(() => closeModal(requestModal), 1500);
    });

    const coopForm = document.getElementById('coop_req_form');
    const coopStatus = document.getElementById('coop_req_status');
    const coopSubmit = document.getElementById('coop_req_submit');
    bindAjaxFeedbackForm(coopForm, coopStatus, coopSubmit, 'coop-form-status');

    const homeContactsForm = document.getElementById('home_contacts_form');
    const homeContactsStatus = document.getElementById('home_contacts_status');
    const homeContactsSubmit = document.getElementById('home_contacts_submit');
    bindAjaxFeedbackForm(homeContactsForm, homeContactsStatus, homeContactsSubmit, 'contacts-inline-status');

    window.kumirBindFeedbackForm = bindAjaxFeedbackForm;

    // ---------- Плавный переход по якорям (#sec-hero, #sec-advantages, /index.php#...) ----------
    const normalizePagePath = (p) => (!p || p === '/') ? '/index.php' : p;

    document.querySelectorAll('a[href*="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const rawHref = this.getAttribute('href');
            if (!rawHref || rawHref === '#') return;

            let urlObj;
            try {
                urlObj = new URL(rawHref, window.location.origin);
            } catch {
                return;
            }

            if (urlObj.origin !== window.location.origin || !urlObj.hash || urlObj.hash === '#') {
                return;
            }

            if (normalizePagePath(urlObj.pathname) !== normalizePagePath(window.location.pathname)) {
                return;
            }

            let target = null;
            try {
                target = document.querySelector(urlObj.hash);
            } catch {
                return;
            }
            if (!target) return;

            e.preventDefault();
            closeAllDropdowns();
            closeMobileMenu();

            if (typeof window.kumirPushStageHash === 'function' && window.kumirPushStageHash(urlObj.hash, target)) {
                return;
            }

            if (history.pushState && window.location.hash !== urlObj.hash) {
                history.pushState(null, '', urlObj.hash);
            }

            if (typeof window.kumirSnapToElement === 'function' && window.kumirSnapToElement(target)) {
                return;
            }

            const top = target.getBoundingClientRect().top + window.scrollY - 84;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        });
    });

    // Анимация карточек на внутренних страницах
    if (document.body.classList.contains('home-snap-page')) {
        return;
    }

    const animatedElements = document.querySelectorAll('.card, .advantage-item, .stat-item');
    if (animatedElements.length > 0 && 'IntersectionObserver' in window) {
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
            rootMargin: '0px 0px -60px 0px'
        });

        animatedElements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(18px)';
            el.style.transition = 'opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1), transform 0.5s cubic-bezier(0.22, 1, 0.36, 1)';
            observer.observe(el);
        });
    }
});
