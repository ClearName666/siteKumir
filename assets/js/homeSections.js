/**
 * Интерактивная логика секций главной страницы НТЦ КУМИР:
 * 1. Фильтрация карточек в секции «Статьи» (#sec-articles)
 * 2. Поиск, алфавитный фильтр и аккордеон в секции «Справочник терминов» (#sec-terms)
 * 3. Синяя интерактивная Яндекс.Карта API в секции «Контакты» (#sec-contacts)
 */
(function () {
    'use strict';

    function triggerSnapRecalc() {
        if (typeof window.kumirRecalcSnap === 'function') {
            window.requestAnimationFrame(function () {
                window.kumirRecalcSnap();
            });
        }
    }

    /* ==================== 1. СЕКЦИЯ «СТАТЬИ» ==================== */
    function initHomeArticles() {
        var searchInput = document.getElementById('homeArticlesSearch');
        var topicSelect = document.getElementById('homeArticlesTopic');
        var grid = document.getElementById('homeArticlesGrid');
        var emptyBox = document.getElementById('homeArticlesEmpty');
        var resetBtn = document.getElementById('homeArticlesReset');

        if (!grid) {
            return;
        }

        var cards = Array.prototype.slice.call(grid.querySelectorAll('.hsec-article-card'));
        var MAX_VISIBLE = 4;

        function applyArticlesFilter() {
            var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var topic = topicSelect ? topicSelect.value.trim() : '';
            var shown = 0;

            cards.forEach(function (card) {
                var cardTopic = (card.getAttribute('data-topic') || '').trim();
                var cardSearch = (card.getAttribute('data-search') || '').toLowerCase();

                var matchTopic = !topic || cardTopic === topic;
                var matchQuery = !q || cardSearch.indexOf(q) !== -1;

                if (matchTopic && matchQuery && shown < MAX_VISIBLE) {
                    card.hidden = false;
                    shown++;
                } else {
                    card.hidden = true;
                }
            });

            if (emptyBox) {
                emptyBox.hidden = shown > 0;
            }
            triggerSnapRecalc();
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyArticlesFilter);
        }
        if (topicSelect) {
            topicSelect.addEventListener('change', applyArticlesFilter);
        }
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                if (searchInput) {
                    searchInput.value = '';
                }
                if (topicSelect) {
                    topicSelect.value = '';
                }
                applyArticlesFilter();
            });
        }
    }

    /* ==================== 2. СЕКЦИЯ «СПРАВОЧНИК ТЕРМИНОВ» ==================== */
    function initHomeTerms() {
        var searchInput = document.getElementById('homeTermsSearch');
        var alphaBar = document.getElementById('homeTermsAlphabet');
        var list = document.getElementById('homeTermsList');
        var emptyBox = document.getElementById('homeTermsEmpty');
        var resetBtn = document.getElementById('homeTermsReset');

        if (!list) {
            return;
        }

        var cards = Array.prototype.slice.call(list.querySelectorAll('.hsec-term-card'));
        var alphaBtns = alphaBar ? Array.prototype.slice.call(alphaBar.querySelectorAll('.hsec-alpha-btn')) : [];
        var activeLetter = '';

        function setActiveLetterButton(letter) {
            activeLetter = letter;
            alphaBtns.forEach(function (btn) {
                var btnLetter = btn.getAttribute('data-letter') || '';
                var isAct = btnLetter === letter;
                btn.classList.toggle('is-active', isAct);
                btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
            });
        }

        function applyTermsFilter() {
            var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var shown = 0;

            cards.forEach(function (card) {
                var cardLetter = (card.getAttribute('data-letter') || '').trim();
                var cardSearch = (card.getAttribute('data-search') || '').toLowerCase();

                var matchLetter = !activeLetter || cardLetter === activeLetter;
                var matchQuery = !q || cardSearch.indexOf(q) !== -1;

                if (matchLetter && matchQuery) {
                    card.hidden = false;
                    shown++;
                } else {
                    card.hidden = true;
                }
            });

            if (emptyBox) {
                emptyBox.hidden = shown > 0;
            }
            triggerSnapRecalc();
        }

        alphaBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var clickedLetter = btn.getAttribute('data-letter') || '';
                if (clickedLetter !== '' && clickedLetter === activeLetter) {
                    setActiveLetterButton('');
                } else {
                    setActiveLetterButton(clickedLetter);
                }
                applyTermsFilter();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyTermsFilter);
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                if (searchInput) {
                    searchInput.value = '';
                }
                setActiveLetterButton('');
                applyTermsFilter();
            });
        }

        cards.forEach(function (card) {
            var trigger = card.querySelector('.hsec-term-card__trigger');
            if (!trigger) {
                return;
            }
            trigger.addEventListener('click', function () {
                var willOpen = !card.classList.contains('is-open');
                card.classList.toggle('is-open', willOpen);
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                triggerSnapRecalc();
            });
        });

        try {
            var params = new URLSearchParams(window.location.search);
            var termId = params.get('term');
            if (termId) {
                var targetCard = document.getElementById('term-card-' + termId);
                if (targetCard) {
                    targetCard.classList.add('is-open');
                    var trg = targetCard.querySelector('.hsec-term-card__trigger');
                    if (trg) {
                        trg.setAttribute('aria-expanded', 'true');
                    }
                    window.setTimeout(function () {
                        targetCard.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                    }, 350);
                }
            }
        } catch (e) {
            // Игнорируем некорректные query-параметры
        }
    }

    /* ==================== 3. СЕКЦИЯ «КОНТАКТЫ» (ЯНДЕКС.КАРТА API) ==================== */
    function initHomeContactsMap() {
        var stage = document.getElementById('homeRussiaMapStage');
        var mapCanvas = document.getElementById('homeContactsYandexMap');
        var popover = document.getElementById('homeRussiaPopover');
        var closeBtn = document.getElementById('ruPopClose');
        var overviewBtn = document.getElementById('ruMapOverviewBtn');
        var cityEl = document.getElementById('ruPopCity');
        var kindEl = document.getElementById('ruPopKind');
        var addrEl = document.getElementById('ruPopAddress');
        var phoneEl = document.getElementById('ruPopPhone');
        var emailEl = document.getElementById('ruPopEmail');
        var routeEl = document.getElementById('ruPopRoute');

        if (!stage || !mapCanvas) {
            return;
        }

        var cityBtns = Array.prototype.slice.call(stage.querySelectorAll('.js-ru-city-btn'));
        var points = cityBtns.map(function (btn, idx) {
            return {
                idx: idx,
                btn: btn,
                city: btn.getAttribute('data-city') || '',
                address: btn.getAttribute('data-address') || '',
                phone: btn.getAttribute('data-phone') || '',
                email: btn.getAttribute('data-email') || '',
                kind: btn.getAttribute('data-kind') || 'Офис компании',
                lat: parseFloat(btn.getAttribute('data-lat') || '52.250085'),
                lng: parseFloat(btn.getAttribute('data-lng') || '104.259150'),
                zoom: parseInt(btn.getAttribute('data-zoom') || '15', 10) || 15,
                isMain: btn.getAttribute('data-main') === '1'
            };
        });

        var ymapInstance = null;

        function setChipSelection(activeBtn) {
            if (overviewBtn) {
                var isAll = activeBtn === overviewBtn;
                overviewBtn.classList.toggle('is-active', isAll);
                overviewBtn.setAttribute('aria-pressed', isAll ? 'true' : 'false');
            }
            cityBtns.forEach(function (b) {
                var isAct = b === activeBtn;
                b.classList.toggle('is-active', isAct);
                b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
            });
        }

        function updatePopover(pt, show) {
            if (!popover || !pt) {
                return;
            }
            if (cityEl) {
                cityEl.textContent = pt.city;
            }
            if (kindEl) {
                kindEl.textContent = pt.kind;
            }
            if (addrEl) {
                addrEl.textContent = pt.address;
            }
            if (phoneEl) {
                phoneEl.textContent = pt.phone;
                var cleanTel = pt.phone.replace(/[^0-9+]/g, '');
                phoneEl.setAttribute('href', cleanTel ? 'tel:' + cleanTel : '#');
            }
            if (emailEl) {
                emailEl.textContent = pt.email;
                emailEl.setAttribute('href', pt.email ? 'mailto:' + pt.email : '#');
            }
            if (routeEl) {
                routeEl.setAttribute(
                    'href',
                    'https://yandex.ru/maps/?pt=' + encodeURIComponent(String(pt.lng) + ',' + String(pt.lat)) + '&z=' + encodeURIComponent(String(pt.zoom)) + '&l=map'
                );
            }
            if (show) {
                popover.hidden = false;
            }
        }

        function showOverview(animate) {
            setChipSelection(overviewBtn);
            if (!ymapInstance) {
                return;
            }
            if (points.length > 1) {
                var minLat = 90, maxLat = -90, minLng = 180, maxLng = -180;
                points.forEach(function (p) {
                    if (p.lat < minLat) minLat = p.lat;
                    if (p.lat > maxLat) maxLat = p.lat;
                    if (p.lng < minLng) minLng = p.lng;
                    if (p.lng > maxLng) maxLng = p.lng;
                });
                ymapInstance.setBounds(
                    [[minLat - 2.5, minLng - 5], [maxLat + 3.5, maxLng + 5]],
                    { checkZoomRange: true, duration: animate ? 380 : 0 }
                );
            } else if (points.length === 1) {
                ymapInstance.setCenter([points[0].lat, points[0].lng], points[0].zoom, { duration: animate ? 350 : 0 });
            }
        }

        function focusPoint(pt) {
            setChipSelection(pt.btn);
            updatePopover(pt, true);
            if (ymapInstance) {
                ymapInstance.setCenter([pt.lat, pt.lng], pt.zoom, { duration: 420, checkZoomRange: true });
            }
        }

        points.forEach(function (pt) {
            pt.btn.addEventListener('click', function () {
                focusPoint(pt);
            });
        });

        if (overviewBtn) {
            overviewBtn.addEventListener('click', function () {
                showOverview(true);
            });
        }

        if (closeBtn && popover) {
            closeBtn.addEventListener('click', function () {
                popover.hidden = true;
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && popover && !popover.hidden) {
                popover.hidden = true;
            }
        });

        function buildYandexMap() {
            if (ymapInstance || typeof window.ymaps === 'undefined') {
                return;
            }
            window.ymaps.ready(function () {
                if (ymapInstance) {
                    return;
                }
                var defaultPt = points.filter(function (p) { return p.isMain; })[0] || points[0] || {
                    lat: 52.250085,
                    lng: 104.259150,
                    zoom: 15
                };

                var initCenter = points.length > 1 ? [57.5, 82.0] : [defaultPt.lat, defaultPt.lng];
                var initZoom = points.length > 1 ? 3 : (defaultPt.zoom || 15);

                ymapInstance = new window.ymaps.Map('homeContactsYandexMap', {
                    center: initCenter,
                    zoom: initZoom,
                    controls: ['zoomControl']
                }, {
                    suppressMapOpenBlock: true,
                    yandexMapDisablePoiInteractivity: true
                });

                // Отключаем зум колесом мыши, чтобы не блокировать вертикальное пролистывание главной страницы
                ymapInstance.behaviors.disable('scrollZoom');

                points.forEach(function (pt) {
                    var placemark = new window.ymaps.Placemark(
                        [pt.lat, pt.lng],
                        {
                            hintContent: pt.city + ' — ' + pt.kind,
                            iconCaption: pt.city
                        },
                        {
                            preset: pt.isMain ? 'islands#darkBlueHomeCircleIcon' : 'islands#darkBlueCircleDotIconWithCaption',
                            iconColor: pt.isMain ? '#0f47a8' : '#1d5ec4'
                        }
                    );

                    placemark.events.add('click', function (e) {
                        e.preventDefault();
                        focusPoint(pt);
                    });

                    ymapInstance.geoObjects.add(placemark);
                });

                if (points.length > 1) {
                    showOverview(false);
                }

                // Подстраиваем размер канваса карты при изменении геометрии секции
                if ('ResizeObserver' in window) {
                    var ro = new ResizeObserver(function () {
                        if (ymapInstance && ymapInstance.container) {
                            ymapInstance.container.fitToViewport();
                        }
                    });
                    ro.observe(mapCanvas);
                }
            });
        }

        if (typeof window.ymaps !== 'undefined') {
            buildYandexMap();
        } else {
            window.addEventListener('load', buildYandexMap, { once: true });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initHomeArticles();
        initHomeTerms();
        initHomeContactsMap();

        try {
            var params = new URLSearchParams(window.location.search);
            if (params.get('request') === '1') {
                var nameField = document.getElementById('home_contacts_name');
                if (nameField) {
                    nameField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    nameField.focus({ preventScroll: true });
                }
            }
        } catch (e) {
            // Игнорируем некорректные query-параметры
        }
    });
})();
