/**
 * Интерактивная логика страницы «Каталог оборудования» и карточки товара (/products.php):
 * - Кастомный фильтр «Тип оборудования» с иконками (Тепло / Газ / Вода / Электричество / Категории БД)
 * - Фильтр «Сегмент» (СНТ / Бюджетные организации / Предприятия / ЖКХ)
 * - Двухползунковый диапазон «Цена» (активен при включённом price_view)
 * - Пагинация (6 карточек на страницу) и режим «Показать все»
 * - Модальное окно оформления заказа / запроса КП (#kpModal -> product_requests)
 */
(function () {
    'use strict';

    function formatRub(val) {
        var n = Math.max(0, Math.round(Number(val) || 0));
        return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₽';
    }

    /* ==================== 1. ФИЛЬТРЫ И ПАГИНАЦИЯ ВИТРИНЫ КАТАЛОГА ==================== */
    function initCatalogShowcase() {
        var grid = document.getElementById('catalogCardsGrid');
        if (!grid) {
            return;
        }

        var cards = Array.prototype.slice.call(grid.querySelectorAll('.catalog-item-card'));
        var emptyState = document.getElementById('catalogEmptyState');
        var resetBtn = document.getElementById('catalogResetBtn');
        var bottomBar = document.getElementById('catalogBottomBar');
        var paginationNav = document.getElementById('catalogPagination');
        var showAllBtn = document.getElementById('catalogShowAllBtn');
        var showAllText = document.getElementById('catalogShowAllText');

        // Состояние фильтров
        var typeDropdown = document.getElementById('catalogTypeDropdown');
        var typeBtn = document.getElementById('catalogTypeBtn');
        var typeMenu = document.getElementById('catalogTypeMenu');
        var typeIconSlot = document.getElementById('catalogTypeCurrentIcon');
        var typeTextSlot = document.getElementById('catalogTypeCurrentText');
        var typeOptions = typeMenu ? Array.prototype.slice.call(typeMenu.querySelectorAll('.ctype-dropdown__option')) : [];

        var segContainer = document.getElementById('catalogSegmentChips');
        var segChips = segContainer ? Array.prototype.slice.call(segContainer.querySelectorAll('.csegment-chip')) : [];

        var priceWrap = document.getElementById('catalogPriceFilter');
        var priceEnabled = priceWrap && priceWrap.getAttribute('data-enabled') === '1';
        var minBound = priceEnabled ? Number(priceWrap.getAttribute('data-min') || 0) : 0;
        var maxBound = priceEnabled ? Number(priceWrap.getAttribute('data-max') || 500000) : 500000;
        var minInput = document.getElementById('catalogPriceMin');
        var maxInput = document.getElementById('catalogPriceMax');
        var priceFill = document.getElementById('catalogPriceFill');
        var minLabel = document.getElementById('catalogPriceMinLabel');
        var maxLabel = document.getElementById('catalogPriceMaxLabel');

        var state = {
            typeVal: typeDropdown ? (typeDropdown.getAttribute('data-selected') || '') : '',
            segments: {},
            minPrice: minBound,
            maxPrice: maxBound,
            page: 1,
            pageSize: 6,
            showAll: false
        };

        function closeTypeDropdown() {
            if (!typeDropdown || !typeMenu || !typeBtn) {
                return;
            }
            typeDropdown.classList.remove('is-open');
            typeMenu.hidden = true;
            typeBtn.setAttribute('aria-expanded', 'false');
        }

        function openTypeDropdown() {
            if (!typeDropdown || !typeMenu || !typeBtn) {
                return;
            }
            typeDropdown.classList.add('is-open');
            typeMenu.hidden = false;
            typeBtn.setAttribute('aria-expanded', 'true');
        }

        function selectTypeOption(optEl, applyNow) {
            if (!optEl) {
                return;
            }
            var val = optEl.getAttribute('data-value') || '';
            var lbl = optEl.getAttribute('data-label') || 'Все типы';
            state.typeVal = val;

            typeOptions.forEach(function (o) {
                var isSel = o === optEl;
                o.classList.toggle('is-selected', isSel);
                o.setAttribute('aria-selected', isSel ? 'true' : 'false');
            });

            if (typeTextSlot) {
                typeTextSlot.textContent = lbl;
            }
            var optIcon = optEl.querySelector('.ctype-opt-icon');
            if (typeIconSlot && optIcon) {
                typeIconSlot.innerHTML = optIcon.innerHTML;
            }

            if (applyNow) {
                state.page = 1;
                applyCatalogFilters();
            }
        }

        if (typeBtn && typeMenu) {
            typeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (typeDropdown.classList.contains('is-open')) {
                    closeTypeDropdown();
                } else {
                    openTypeDropdown();
                }
            });

            typeOptions.forEach(function (opt) {
                opt.addEventListener('click', function () {
                    selectTypeOption(opt, true);
                    closeTypeDropdown();
                });
            });

            document.addEventListener('click', function (e) {
                if (typeDropdown && !typeDropdown.contains(e.target)) {
                    closeTypeDropdown();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeTypeDropdown();
                }
            });
        }

        // Чипы сегментов (множественный или одиночный выбор с повторным кликом для снятия)
        segChips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                var segKey = chip.getAttribute('data-segment') || '';
                if (!segKey) {
                    return;
                }
                if (state.segments[segKey]) {
                    delete state.segments[segKey];
                    chip.classList.remove('is-active');
                    chip.setAttribute('aria-pressed', 'false');
                } else {
                    state.segments[segKey] = true;
                    chip.classList.add('is-active');
                    chip.setAttribute('aria-pressed', 'true');
                }
                state.page = 1;
                applyCatalogFilters();
            });
        });

        // Двухползунковый слайдер цены
        function updatePriceTrackUI() {
            if (!priceEnabled || !minInput || !maxInput) {
                return;
            }
            var span = Math.max(1, maxBound - minBound);
            var leftPct = ((state.minPrice - minBound) / span) * 100;
            var rightPct = 100 - ((state.maxPrice - minBound) / span) * 100;
            if (priceFill) {
                priceFill.style.left = Math.max(0, Math.min(100, leftPct)).toFixed(2) + '%';
                priceFill.style.right = Math.max(0, Math.min(100, rightPct)).toFixed(2) + '%';
            }
            if (minLabel) {
                var displayMin = state.minPrice === 0 ? 10000 : state.minPrice;
                minLabel.textContent = 'от ' + formatRub(state.minPrice > 0 ? state.minPrice : (maxBound >= 10000 ? 10000 : 0));
                if (state.minPrice > 0) {
                    minLabel.textContent = 'от ' + formatRub(displayMin);
                }
            }
            if (maxLabel) {
                maxLabel.textContent = 'до ' + formatRub(state.maxPrice);
            }
        }

        if (priceEnabled && minInput && maxInput) {
            minInput.addEventListener('input', function () {
                var v = Number(minInput.value);
                if (v > state.maxPrice - 5000) {
                    v = Math.max(minBound, state.maxPrice - 5000);
                    minInput.value = String(v);
                }
                state.minPrice = v;
                state.page = 1;
                updatePriceTrackUI();
                applyCatalogFilters();
            });

            maxInput.addEventListener('input', function () {
                var v = Number(maxInput.value);
                if (v < state.minPrice + 5000) {
                    v = Math.min(maxBound, state.minPrice + 5000);
                    maxInput.value = String(v);
                }
                state.maxPrice = v;
                state.page = 1;
                updatePriceTrackUI();
                applyCatalogFilters();
            });

            updatePriceTrackUI();
        }

        function cardMatchesFilters(card) {
            // 1. Тип ресурса или категория БД
            if (state.typeVal) {
                if (state.typeVal.indexOf('res:') === 0) {
                    var targetRes = state.typeVal.slice(4);
                    var cardRes = (card.getAttribute('data-resources') || '').split(',');
                    if (cardRes.indexOf(targetRes) === -1) {
                        return false;
                    }
                } else if (state.typeVal.indexOf('cat:') === 0) {
                    var targetCat = state.typeVal.slice(4);
                    var cardCat = card.getAttribute('data-category') || '';
                    if (cardCat !== targetCat) {
                        return false;
                    }
                }
            }

            // 2. Сегменты
            var activeSegKeys = Object.keys(state.segments);
            if (activeSegKeys.length > 0) {
                var cardSegs = (card.getAttribute('data-segments') || '').split(',');
                var hasAnySeg = activeSegKeys.some(function (sk) {
                    return cardSegs.indexOf(sk) !== -1;
                });
                if (!hasAnySeg) {
                    return false;
                }
            }

            // 3. Цена (только если фильтр цен активен)
            if (priceEnabled) {
                var rawPrice = card.getAttribute('data-price');
                var isNarrowed = (state.minPrice > minBound || state.maxPrice < maxBound);
                if (rawPrice !== null && rawPrice !== '') {
                    var numP = Number(rawPrice);
                    if (numP < state.minPrice || numP > state.maxPrice) {
                        return false;
                    }
                } else if (isNarrowed) {
                    // Товары без указанной цены скрываются только при сужении ценового ползунка
                    return false;
                }
            }

            return true;
        }

        function renderPagination(totalMatched) {
            if (!paginationNav) {
                return;
            }
            paginationNav.innerHTML = '';

            var totalPages = state.showAll ? 1 : Math.max(1, Math.ceil(totalMatched / state.pageSize));
            if (state.page > totalPages) {
                state.page = totalPages;
            }

            if (totalMatched === 0) {
                if (bottomBar) {
                    bottomBar.hidden = true;
                }
                return;
            }

            if (bottomBar) {
                bottomBar.hidden = false;
            }

            function makePageBtn(label, targetPage, disabled, isActive, ariaLabel) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'catalog-page-btn' + (isActive ? ' is-active' : '');
                btn.textContent = label;
                if (ariaLabel) {
                    btn.setAttribute('aria-label', ariaLabel);
                }
                if (isActive) {
                    btn.setAttribute('aria-current', 'page');
                }
                btn.disabled = !!disabled;
                if (!disabled) {
                    btn.addEventListener('click', function () {
                        state.page = targetPage;
                        applyCatalogFilters();
                        grid.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    });
                }
                return btn;
            }

            paginationNav.appendChild(makePageBtn('‹', state.page - 1, state.page <= 1 || state.showAll, false, 'Предыдущая страница'));
            for (var p = 1; p <= totalPages; p++) {
                paginationNav.appendChild(makePageBtn(String(p), p, state.showAll && totalPages === 1 && p !== 1, p === state.page, 'Страница ' + p));
            }
            paginationNav.appendChild(makePageBtn('›', state.page + 1, state.page >= totalPages || state.showAll, false, 'Следующая страница'));
        }

        function applyCatalogFilters() {
            var matched = cards.filter(cardMatchesFilters);
            var totalPages = state.showAll ? 1 : Math.max(1, Math.ceil(matched.length / state.pageSize));
            if (state.page > totalPages) {
                state.page = totalPages;
            }

            var startIdx = state.showAll ? 0 : (state.page - 1) * state.pageSize;
            var endIdx = state.showAll ? matched.length : startIdx + state.pageSize;
            var visibleSet = matched.slice(startIdx, endIdx);

            cards.forEach(function (card) {
                card.hidden = visibleSet.indexOf(card) === -1;
            });

            if (emptyState) {
                emptyState.hidden = matched.length > 0;
            }

            renderPagination(matched.length);
        }

        function resetAllFilters() {
            state.segments = {};
            segChips.forEach(function (c) {
                c.classList.remove('is-active');
                c.setAttribute('aria-pressed', 'false');
            });

            if (typeOptions.length > 0) {
                selectTypeOption(typeOptions[0], false);
            } else {
                state.typeVal = '';
            }

            if (priceEnabled && minInput && maxInput) {
                state.minPrice = minBound;
                state.maxPrice = maxBound;
                minInput.value = String(minBound);
                maxInput.value = String(maxBound);
                updatePriceTrackUI();
            }

            state.page = 1;
            applyCatalogFilters();
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', resetAllFilters);
        }

        if (showAllBtn) {
            showAllBtn.addEventListener('click', function () {
                var anyFilterActive = Boolean(state.typeVal)
                    || Object.keys(state.segments).length > 0
                    || (priceEnabled && (state.minPrice > minBound || state.maxPrice < maxBound));

                // Если все карточки отфильтрованы или включён фильтр и пользователь нажал «Показать все», показываем полный список
                if (anyFilterActive && !state.showAll) {
                    state.showAll = true;
                    showAllBtn.classList.add('is-active');
                    showAllBtn.setAttribute('aria-pressed', 'true');
                    if (showAllText) {
                        showAllText.textContent = 'По страницам';
                    }
                    resetAllFilters();
                    return;
                }

                state.showAll = !state.showAll;
                state.page = 1;
                showAllBtn.classList.toggle('is-active', state.showAll);
                showAllBtn.setAttribute('aria-pressed', state.showAll ? 'true' : 'false');
                if (showAllText) {
                    showAllText.textContent = state.showAll ? 'По страницам' : 'Показать все';
                }
                applyCatalogFilters();
            });
        }

        // Инициализация начальной пагинации без скачков верстки
        applyCatalogFilters();
    }

    /* ==================== 2. МОДАЛЬНОЕ ОКНО ЗАКАЗА / КП (#kpModal) ==================== */
    function initKpModal() {
        var modal = document.getElementById('kpModal');
        var kpForm = document.getElementById('kpForm');
        var statusBox = document.getElementById('kpFormStatus');
        if (!modal) {
            return;
        }

        var closeBtn = modal.querySelector('.close-modal');
        var lastTrigger = null;

        function setStatus(type, msg) {
            if (!statusBox) {
                return;
            }
            if (!msg) {
                statusBox.hidden = true;
                statusBox.textContent = '';
                statusBox.className = 'kp-form-status';
                return;
            }
            statusBox.hidden = false;
            statusBox.className = 'kp-form-status ' + (type === 'success' ? 'is-success' : 'is-error');
            statusBox.textContent = msg;
        }

        function openModal(productName, triggerEl) {
            lastTrigger = triggerEl || null;
            var titleEl = document.getElementById('modalProductName');
            var inputEl = document.getElementById('kpProductInput');
            if (titleEl) {
                titleEl.textContent = productName ? ('Товар: ' + productName) : 'Запрос оборудования';
            }
            if (inputEl) {
                inputEl.value = productName || '';
            }
            setStatus('', '');
            modal.style.display = 'flex';
            var firstField = document.getElementById('kp_name');
            if (firstField) {
                window.setTimeout(function () {
                    firstField.focus();
                }, 40);
            }
        }

        function closeModal() {
            modal.style.display = 'none';
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }

        document.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('.open-kp-modal') : null;
            if (!btn) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            openModal(btn.getAttribute('data-product') || '', btn);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeModal();
            }
        });

        if (kpForm) {
            kpForm.addEventListener('submit', function (e) {
                e.preventDefault();
                e.stopPropagation();

                var submitBtn = kpForm.querySelector('.submit-kp-btn');
                var originalText = submitBtn ? submitBtn.textContent : '';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Отправка...';
                }
                setStatus('', '');

                fetch('/products.php', {
                    method: 'POST',
                    body: new FormData(kpForm),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (data) {
                        if (data && data.status === 'success') {
                            var savedProd = document.getElementById('kpProductInput') ? document.getElementById('kpProductInput').value : '';
                            kpForm.reset();
                            if (document.getElementById('kpProductInput')) {
                                document.getElementById('kpProductInput').value = savedProd;
                            }
                            setStatus('success', data.message || 'Заявка успешно отправлена!');
                            window.setTimeout(function () {
                                closeModal();
                                setStatus('', '');
                            }, 1600);
                        } else {
                            setStatus('error', (data && data.message) ? data.message : 'Проверьте правильность заполнения полей.');
                        }
                    })
                    .catch(function () {
                        setStatus('error', 'Не удалось отправить запрос. Пожалуйста, попробуйте позже.');
                    })
                    .finally(function () {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = originalText;
                        }
                    });
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initCatalogShowcase();
        initKpModal();
    });
})();
