/**
 * iOS Sticky Stage Closer ("доводчик как в iPhone" + обычный подвал внизу)
 *
 * - Секции внутри <main> помещаются в sticky-сцену (.ios-deck-stage) высотой 100dvh.
 * - Между секциями работает плавное iOS-растворение (уходящая секция становится прозрачной
 *   opacity: 1 -> 0 и слегка уменьшается, а на её место приходит следующая секция).
 * - Подвал (<footer class="main-footer">) остаётся внизу страницы в стандартном потоке документа:
 *   после достижения последней секции дальнейшая прокрутка вниз работает как обычный скролл браузера
 *   и плавно открывает подвал внизу!
 */
(() => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (prefersReducedMotion.matches) return;

    const mainEl = document.querySelector('main');
    const rawSections = Array.from(document.querySelectorAll('main > section'));

    // Если на странице меньше 2 секций — оставляем обычный нативный скролл к подвалу
    if (!mainEl || rawSections.length < 2) return;

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));

    // Критически демпфированная пружина iOS (CASpringAnimation)
    const SPRING_K = 7.6;
    const SPRING_NORM = 1 / (1 - (1 + SPRING_K) * Math.exp(-SPRING_K));
    const iosSpringEase = (t) => {
        if (t <= 0) return 0;
        if (t >= 1) return 1;
        return (1 - (1 + SPRING_K * t) * Math.exp(-SPRING_K * t)) * SPRING_NORM;
    };

    const smoothStep = (t) => t * t * (3 - 2 * t);

    // Sticky-дорожка внутри <main> (подвал после </main> остаётся обычным потоком внизу!)
    const deckTrack = document.createElement('div');
    deckTrack.className = 'ios-deck-track';

    const deckStage = document.createElement('div');
    deckStage.className = 'ios-deck-stage';

    const stages = rawSections.map((el, index) => {
        const label = el.getAttribute('data-snap-title') || `Секция ${index + 1}`;

        const item = document.createElement('div');
        item.className = 'ios-stage-item';

        const inner = document.createElement('div');
        inner.className = 'ios-stage-inner';

        inner.appendChild(el);
        item.appendChild(inner);
        deckStage.appendChild(item);

        return {
            index,
            el,
            item,
            inner,
            label,
            innerTravel: 0,
            segStart: 0,
            innerEnd: 0,
            transEnd: 0,
            visible: false,
            interactive: false,
            lastInnerY: -1
        };
    });

    deckTrack.appendChild(deckStage);
    mainEl.appendChild(deckTrack);
    document.body.classList.add('ios-deck-active');

    // Боковая капсула индикаторов секций
    const navDots = [];
    const navEl = document.createElement('nav');
    navEl.className = 'section-snap-nav';
    navEl.setAttribute('aria-label', 'Навигация по секторам');

    stages.forEach((st, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'section-snap-dot';
        btn.setAttribute('aria-label', st.label);

        const tip = document.createElement('span');
        tip.className = 'section-snap-tooltip';
        tip.textContent = st.label;
        btn.appendChild(tip);

        btn.addEventListener('click', () => {
            jumpToStage(idx);
        });

        navEl.appendChild(btn);
        navDots.push(btn);
    });
    document.body.appendChild(navEl);

    let vh = window.innerHeight;
    let transDistance = Math.round(vh * 0.85);
    let maxDeckScroll = 0; // Координата Y, на которой полностью открыта последняя секция
    let activeIndex = 0;

    let animRafId = null;
    let isSpringAnimating = false;
    let directMorph = null;
    let dirtyRecalc = false;
    let hasInitializedTimeline = false;

    const getDocMaxScroll = () => Math.max(0, document.documentElement.scrollHeight - window.innerHeight);

    const applyStageHidden = (st) => {
        if (!st.visible && !st.interactive) return;
        st.visible = false;
        st.interactive = false;
        st.item.style.visibility = 'hidden';
        st.item.style.opacity = '0';
        st.item.style.zIndex = '1';
        st.item.classList.remove('is-interactive', 'is-stage-visible');
    };

    const applyStageTransform = (st, opacity, translateY, scale, innerY, zIndex, isDominant) => {
        const clampedOp = clamp(opacity, 0, 1);
        if (clampedOp <= 0.003) {
            applyStageHidden(st);
            return;
        }

        if (!st.visible) {
            st.visible = true;
            st.item.style.visibility = 'visible';
            st.item.classList.add('is-stage-visible');
        }

        st.item.style.zIndex = String(zIndex);
        st.item.style.opacity = clampedOp.toFixed(3);
        st.item.style.transform = `translate3d(0, ${translateY.toFixed(1)}px, 0) scale(${scale.toFixed(4)})`;

        if (Math.abs(st.lastInnerY - innerY) > 0.2) {
            st.lastInnerY = innerY;
            st.inner.style.transform = innerY > 0.2 ? `translate3d(0, ${(-innerY).toFixed(1)}px, 0)` : 'translate3d(0, 0, 0)';
        }

        if (isDominant !== st.interactive) {
            st.interactive = isDominant;
            st.item.classList.toggle('is-interactive', isDominant);
        }
    };

    const updateDotsWeights = (weights, dominantIdx) => {
        activeIndex = dominantIdx;
        navDots.forEach((dot, idx) => {
            const w = clamp(weights[idx] || 0, 0, 1);
            const h = 8 + w * 20;
            dot.style.height = `${h.toFixed(1)}px`;
            const isMain = idx === dominantIdx;
            dot.classList.toggle('is-active', isMain);
            if (isMain) {
                dot.setAttribute('aria-current', 'step');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    };

    const recalcTimeline = () => {
        const prevY = window.scrollY;
        const wasInFooter = hasInitializedTimeline && prevY > maxDeckScroll + 2;
        const footerOffset = wasInFooter ? (prevY - maxDeckScroll) : 0;
        const anchorIdx = clamp(activeIndex, 0, stages.length - 1);
        const prevAnchorStage = stages[anchorIdx];
        const anchorInnerOffset = (hasInitializedTimeline && prevAnchorStage)
            ? clamp(prevY - prevAnchorStage.segStart, 0, prevAnchorStage.innerTravel)
            : 0;
        const wasInTransition = hasInitializedTimeline && prevAnchorStage
            && prevY > prevAnchorStage.innerEnd + 2
            && prevY < prevAnchorStage.transEnd - 2;
        const prevTransProgress = (wasInTransition && transDistance > 0)
            ? clamp((prevY - prevAnchorStage.innerEnd) / transDistance, 0, 1)
            : 0;

        vh = window.innerHeight;
        transDistance = Math.max(420, Math.round(vh * 0.85));

        let cursor = 0;
        stages.forEach((st, idx) => {
            const prevTransform = st.inner.style.transform;
            st.inner.style.transform = 'none';
            const naturalH = st.inner.scrollHeight;
            st.inner.style.transform = prevTransform;

            st.innerTravel = naturalH > (vh + 2) ? (naturalH - vh) : 0;
            st.segStart = cursor;
            st.innerEnd = cursor + st.innerTravel;
            st.transEnd = idx < stages.length - 1 ? (st.innerEnd + transDistance) : st.innerEnd;
            cursor = st.transEnd;
        });

        maxDeckScroll = cursor;
        // Когда scrollY доходит до maxDeckScroll, sticky-блок заканчивается, и ниже идёт обычный <footer>!
        deckTrack.style.height = `${maxDeckScroll + vh}px`;

        let targetY = prevY;
        if (hasInitializedTimeline && !isSpringAnimating) {
            if (wasInFooter) {
                targetY = maxDeckScroll + footerOffset;
            } else {
                const updatedAnchor = stages[anchorIdx];
                if (wasInTransition && anchorIdx < stages.length - 1) {
                    targetY = updatedAnchor.innerEnd + prevTransProgress * transDistance;
                } else {
                    targetY = updatedAnchor.segStart + clamp(anchorInnerOffset, 0, updatedAnchor.innerTravel);
                }
            }
            targetY = clamp(Math.round(targetY), 0, getDocMaxScroll());
            if (Math.abs(targetY - prevY) > 1) {
                window.scrollTo(0, targetY);
            }
        }

        hasInitializedTimeline = true;
        dirtyRecalc = false;
        renderScene(window.scrollY);
    };

    const renderScene = (rawScrollY) => {
        const weights = new Array(stages.length).fill(0);

        if (directMorph) {
            const { fromIdx, toIdx, progress, fromInnerY } = directMorph;
            const p = clamp(progress, 0, 1);
            const dir = toIdx >= fromIdx ? 1 : -1;

            const outOp = Math.pow(1 - p, 1.45);
            const outScale = 1 - 0.085 * p;
            const outY = -dir * 54 * p;

            const inOp = smoothStep(p);
            const inScale = 0.915 + 0.085 * p;
            const inY = dir * 64 * (1 - p);

            stages.forEach((st, idx) => {
                if (idx === fromIdx) {
                    applyStageTransform(st, outOp, outY, outScale, fromInnerY || 0, 2, p < 0.5);
                } else if (idx === toIdx) {
                    applyStageTransform(st, inOp, inY, inScale, 0, 3, p >= 0.5);
                } else {
                    applyStageHidden(st);
                }
            });

            weights[fromIdx] = 1 - p;
            weights[toIdx] = p;
            updateDotsWeights(weights, p >= 0.5 ? toIdx : fromIdx);
            return;
        }

        // Если проскроллили ниже последней секции (открыт обычный подвал внизу),
        // последняя секция остаётся полностью проявленной и естественно уезжает вверх вместе со sticky-блоком
        const y = clamp(rawScrollY, 0, maxDeckScroll);

        let segIdx = stages.length - 1;
        for (let i = 0; i < stages.length; i++) {
            if (y <= stages[i].transEnd || i === stages.length - 1) {
                segIdx = i;
                break;
            }
        }

        const curr = stages[segIdx];

        if (y <= curr.innerEnd || segIdx === stages.length - 1) {
            const innerOffset = clamp(y - curr.segStart, 0, curr.innerTravel);

            stages.forEach((st, idx) => {
                if (idx === segIdx) {
                    applyStageTransform(st, 1, 0, 1, innerOffset, 3, true);
                } else {
                    applyStageHidden(st);
                }
            });

            weights[segIdx] = 1;
            updateDotsWeights(weights, segIdx);
            return;
        }

        const t = clamp((y - curr.innerEnd) / transDistance, 0, 1);

        const outOpacity = Math.pow(1 - t, 1.5);
        const outScale = 1 - 0.085 * t;
        const outShiftY = -50 * t;

        const inOpacity = smoothStep(t);
        const inScale = 0.915 + 0.085 * t;
        const inShiftY = 64 * (1 - t);

        stages.forEach((st, idx) => {
            if (idx === segIdx) {
                applyStageTransform(st, outOpacity, outShiftY, outScale, curr.innerTravel, 2, t < 0.5);
            } else if (idx === segIdx + 1) {
                applyStageTransform(st, inOpacity, inShiftY, inScale, 0, 3, t >= 0.5);
            } else {
                applyStageHidden(st);
            }
        });

        weights[segIdx] = 1 - t;
        weights[segIdx + 1] = t;
        updateDotsWeights(weights, t >= 0.5 ? segIdx + 1 : segIdx);
    };

    const stopAnimation = () => {
        if (animRafId) {
            cancelAnimationFrame(animRafId);
            animRafId = null;
        }
        isSpringAnimating = false;
        directMorph = null;
    };

    const springScrollTo = (targetY, durationMs = 720, onDone = null) => {
        stopAnimation();

        const destY = clamp(Math.round(targetY), 0, getDocMaxScroll());
        const startY = window.scrollY;
        const delta = destY - startY;

        if (Math.abs(delta) < 1.5) {
            window.scrollTo(0, destY);
            renderScene(destY);
            onDone?.();
            return;
        }

        isSpringAnimating = true;
        const startTime = performance.now();

        const tick = (now) => {
            const p = clamp((now - startTime) / durationMs, 0, 1);
            const eased = iosSpringEase(p);
            const currentY = startY + delta * eased;

            window.scrollTo(0, currentY);
            renderScene(currentY);

            if (p < 1) {
                animRafId = requestAnimationFrame(tick);
            } else {
                window.scrollTo(0, destY);
                isSpringAnimating = false;
                animRafId = null;
                renderScene(destY);
                if (dirtyRecalc) {
                    window.kumirRecalcSnap();
                }
                onDone?.();
            }
        };

        animRafId = requestAnimationFrame(tick);
    };

    const jumpToStage = (targetIdx, landAtBottom = false) => {
        const idx = clamp(targetIdx, 0, stages.length - 1);
        const targetStage = stages[idx];
        const destY = landAtBottom ? targetStage.innerEnd : targetStage.segStart;
        const inFooterZone = window.scrollY > maxDeckScroll + 10;
        const currentIdx = inFooterZone ? (stages.length - 1) : activeIndex;

        // Для перехода на соседнюю секцию или возврата из подвала на последнюю секцию используем линейный скролл
        if ((inFooterZone && idx === stages.length - 1) || (!inFooterZone && Math.abs(idx - currentIdx) <= 1)) {
            springScrollTo(destY, 720);
            return;
        }

        stopAnimation();
        isSpringAnimating = true;
        const startTime = performance.now();
        const duration = 740;
        const startScrollY = window.scrollY;
        const startFromInnerY = stages[currentIdx] && stages[currentIdx].lastInnerY > 0 ? stages[currentIdx].lastInnerY : 0;

        const tick = (now) => {
            const p = clamp((now - startTime) / duration, 0, 1);
            const eased = iosSpringEase(p);
            const currScrollY = startScrollY + (destY - startScrollY) * eased;
            window.scrollTo(0, currScrollY);
            directMorph = { fromIdx: currentIdx, toIdx: idx, progress: eased, fromInnerY: startFromInnerY };
            renderScene(currScrollY);

            if (p < 1) {
                animRafId = requestAnimationFrame(tick);
            } else {
                directMorph = null;
                isSpringAnimating = false;
                animRafId = null;
                window.scrollTo(0, destY);
                renderScene(destY);
                if (dirtyRecalc) {
                    window.kumirRecalcSnap();
                }
            }
        };

        animRafId = requestAnimationFrame(tick);
    };

    if ('scrollRestoration' in window.history) {
        window.history.scrollRestoration = 'manual';
    }

    const SNAP_STATE_KEY = 'kumir_home_snap_v2';
    let persistStateTimer = null;
    let suppressNextHashChange = false;

    const buildSnapSnapshot = () => {
        const inFooter = window.scrollY > maxDeckScroll + 10;
        const st = stages[activeIndex] || stages[0];
        return {
            path: window.location.pathname || '/index.php',
            stageId: (st && st.el && st.el.id) ? st.el.id : '',
            stageIndex: activeIndex,
            innerOffset: (!inFooter && st && st.lastInnerY > 0) ? Math.round(st.lastInnerY) : 0,
            inFooter: inFooter,
            footerDelta: inFooter ? Math.max(0, Math.round(window.scrollY - maxDeckScroll)) : 0,
            ts: Date.now()
        };
    };

    const resolveSnapshotScrollY = (snap) => {
        if (!snap || typeof snap !== 'object' || !stages.length) return null;
        if (snap.inFooter) {
            return clamp(maxDeckScroll + (Number(snap.footerDelta) || 0), 0, getDocMaxScroll());
        }
        let idx = -1;
        if (snap.stageId) {
            idx = stages.findIndex(s => s.el && s.el.id === snap.stageId);
        }
        if (idx === -1) {
            idx = clamp(Number(snap.stageIndex) || 0, 0, stages.length - 1);
        }
        const st = stages[idx];
        const inner = clamp(Number(snap.innerOffset) || 0, 0, st.innerTravel || 0);
        return st.segStart + inner;
    };

    const persistSnapState = (stripStaleHash = false) => {
        if (!stages.length) return;
        const snap = buildSnapSnapshot();
        try {
            window.sessionStorage.setItem(SNAP_STATE_KEY, JSON.stringify(snap));
        } catch {
            // Игнорируем ограничения приватного режима браузера
        }

        if (!window.history || typeof window.history.replaceState !== 'function') return;

        let nextUrl = window.location.pathname + window.location.search + window.location.hash;
        if (stripStaleHash && window.location.hash) {
            const isKnownStageHash = stages.some(s => s.el && ('#' + s.el.id) === window.location.hash);
            if (isKnownStageHash) {
                const expectedHash = (!snap.inFooter && snap.stageIndex > 0 && snap.stageId)
                    ? ('#' + snap.stageId)
                    : '';
                if (expectedHash !== window.location.hash) {
                    nextUrl = window.location.pathname + window.location.search + expectedHash;
                }
            }
        }

        try {
            const mergedState = Object.assign({}, window.history.state || {}, { kumirSnap: snap });
            window.history.replaceState(mergedState, '', nextUrl);
        } catch {
            // Игнорируем ошибки replaceState
        }
    };

    const schedulePersistSnapState = (stripStaleHash = true) => {
        clearTimeout(persistStateTimer);
        persistStateTimer = setTimeout(() => {
            if (!isSpringAnimating) {
                persistSnapState(stripStaleHash);
            }
        }, 160);
    };

    window.kumirSaveSnapHistoryState = () => persistSnapState(false);

    window.kumirPushStageHash = (hashStr, targetEl) => {
        if (!targetEl) return false;
        const idx = stages.findIndex(s => s.el === targetEl || s.el.contains(targetEl));
        if (idx === -1) return false;

        persistSnapState(false);

        const targetStage = stages[idx];
        const cleanHash = hashStr && hashStr.startsWith('#') ? hashStr : ('#' + (targetStage.el.id || ''));
        const nextSnap = {
            path: window.location.pathname || '/index.php',
            stageId: targetStage.el.id || '',
            stageIndex: idx,
            innerOffset: 0,
            inFooter: false,
            footerDelta: 0,
            ts: Date.now()
        };

        try {
            window.sessionStorage.setItem(SNAP_STATE_KEY, JSON.stringify(nextSnap));
        } catch {}

        if (window.history && typeof window.history.pushState === 'function' && window.location.hash !== cleanHash) {
            try {
                window.history.pushState({ kumirSnap: nextSnap }, '', cleanHash);
            } catch {}
        }

        jumpToStage(idx, false);
        return true;
    };

    window.kumirSnapToElement = (targetEl) => {
        if (!targetEl) return false;
        const idx = stages.findIndex(s => s.el === targetEl || s.el.contains(targetEl));
        if (idx !== -1) {
            jumpToStage(idx, false);
            return true;
        }
        return false;
    };

    let recalcDebounceTimer = null;
    window.kumirRecalcSnap = () => {
        clearTimeout(recalcDebounceTimer);
        recalcDebounceTimer = setTimeout(recalcTimeline, 40);
    };

    const isMenuOrModalOpen = () => {
        const mobileMenu = document.querySelector('.mobile-menu');
        const openModal = document.querySelector('.hdr-modal-backdrop:not([hidden])');
        return document.body.classList.contains('no-scroll') || Boolean(mobileMenu?.classList.contains('active')) || Boolean(openModal);
    };

    const isInteractiveInput = (el) => {
        if (!el || !(el instanceof Element)) return false;
        return Boolean(el.closest('input, textarea, select, [contenteditable="true"], iframe, video'));
    };

    const isSpaceActivatableControl = (el) => {
        if (!el || !(el instanceof Element)) return false;
        return Boolean(el.closest('button, a[href], summary, [role="button"], [role="tab"], [role="option"], [role="combobox"], [role="slider"]'));
    };

    const hasInnerScrollableRoom = (targetEl, dir) => {
        if (!(targetEl instanceof Element)) return false;
        let node = targetEl;
        while (node && node !== document.body && !node.classList.contains('ios-stage-inner')) {
            if (node.tagName === 'TEXTAREA' || node.scrollHeight > node.clientHeight + 2) {
                const oy = node.tagName === 'TEXTAREA' ? 'auto' : window.getComputedStyle(node).overflowY;
                if (oy === 'auto' || oy === 'scroll') {
                    const canDown = dir > 0 && (node.scrollTop + node.clientHeight < node.scrollHeight - 1);
                    const canUp = dir < 0 && (node.scrollTop > 1);
                    if (canDown || canUp) {
                        return true;
                    }
                }
            }
            node = node.parentElement;
        }
        return false;
    };

    // Пружинный доводчик при остановке свайпа внутри переходной зоны между секциями
    let touchActive = false;
    let lastScrollY = window.scrollY;
    let lastScrollDir = 1;
    let snapIdleTimer = null;

    const snapIfInTransitionZone = () => {
        if (isSpringAnimating || touchActive || isMenuOrModalOpen()) return;
        const rawY = window.scrollY;

        // В зоне подвала (ниже maxDeckScroll) браузер скроллит свободно — доводчик не вмешивается
        if (rawY >= maxDeckScroll) return;

        for (let i = 0; i < stages.length - 1; i++) {
            const st = stages[i];
            if (rawY > st.innerEnd + 2 && rawY < st.transEnd - 2) {
                const t = (rawY - st.innerEnd) / transDistance;
                const goNext = lastScrollDir > 0 ? (t >= 0.18) : (t > 0.82);
                const destY = goNext ? stages[i + 1].segStart : st.innerEnd;
                springScrollTo(destY, 560);
                return;
            }
        }
    };

    window.addEventListener('scroll', () => {
        const currentY = window.scrollY;
        const dy = currentY - lastScrollY;
        if (Math.abs(dy) > 0.5) {
            lastScrollDir = dy > 0 ? 1 : -1;
            lastScrollY = currentY;
        }

        if (!isSpringAnimating) {
            renderScene(currentY);
            clearTimeout(snapIdleTimer);
            if (!touchActive && currentY < maxDeckScroll) {
                snapIdleTimer = setTimeout(snapIfInTransitionZone, 110);
            }
            schedulePersistSnapState(true);
        }
    }, { passive: true });

    window.addEventListener('touchstart', () => {
        touchActive = true;
        clearTimeout(snapIdleTimer);
        if (isSpringAnimating && !directMorph) {
            stopAnimation();
        }
    }, { passive: true });

    const onTouchRelease = () => {
        if (!touchActive) return;
        touchActive = false;
        clearTimeout(snapIdleTimer);
        if (window.scrollY < maxDeckScroll) {
            snapIdleTimer = setTimeout(snapIfInTransitionZone, 90);
        }
    };

    window.addEventListener('touchend', onTouchRelease, { passive: true });
    window.addEventListener('touchcancel', onTouchRelease, { passive: true });

    // Обработка колёсика мыши и тачпада
    let wheelGestureLocked = false;
    let wheelUnlockTimer = null;
    let lastWheelTs = 0;
    let lastWheelAbs = 0;
    let lastWheelDir = 0;
    let lastSnapStartTs = 0;

    const normalizeWheel = (e) => {
        if (e.deltaMode === 1) return e.deltaY * 36;
        if (e.deltaMode === 2) return e.deltaY * vh;
        return e.deltaY;
    };

    window.addEventListener('wheel', (e) => {
        if (e.ctrlKey || e.metaKey || isMenuOrModalOpen()) return;
        if (Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;

        const delta = normalizeWheel(e);
        const absDelta = Math.abs(delta);
        if (absDelta < 4) return;

        const dir = delta > 0 ? 1 : -1;

        // Разрешаем нативную прокрутку внутри <textarea> и любых вложенных контейнеров с overflow-y: auto|scroll
        if (hasInnerScrollableRoom(e.target, dir)) {
            return;
        }

        const rawY = window.scrollY;

        // 1. Если мы уже ниже последней секции (просматриваем подвал):
        // разрешаем нативный скролл браузера, пока пользователь не доскроллит обратно вверх до сцены
        if (rawY > maxDeckScroll + 4) {
            return;
        }

        const lastStage = stages[stages.length - 1];

        // 2. По достижению конца последней секции прокрутка вниз НЕ перехватывается —
        // браузер как обычно пролистывает страницу вниз к стандартному подвалу!
        if (dir > 0 && activeIndex === stages.length - 1 && rawY >= lastStage.innerEnd - 6) {
            return;
        }

        const curr = stages[activeIndex];

        // 3. Внутренний скролл высокой секции до её границы
        if (!isSpringAnimating && curr && curr.innerTravel > 0) {
            if (dir > 0 && rawY >= curr.segStart - 2 && rawY < curr.innerEnd - 6) {
                return;
            }
            if (dir < 0 && rawY > curr.segStart + 6 && rawY <= curr.innerEnd + 2) {
                return;
            }
        }

        // На самом верху страницы скролл вверх не блокируем
        if (dir < 0 && activeIndex === 0 && rawY <= 3) {
            return;
        }

        e.preventDefault();

        const now = performance.now();
        const gap = now - lastWheelTs;
        const isDirectionReversed = (lastWheelDir !== 0 && dir !== lastWheelDir);
        const isFreshFlick = isDirectionReversed || ((now - lastSnapStartTs > 380) && (absDelta > lastWheelAbs * 1.45) && (absDelta > 24));

        lastWheelTs = now;
        lastWheelAbs = absDelta;
        lastWheelDir = dir;

        clearTimeout(wheelUnlockTimer);
        wheelUnlockTimer = setTimeout(() => {
            wheelGestureLocked = false;
            lastWheelAbs = 0;
            lastWheelDir = 0;
        }, 145);

        if (gap > 155 || isFreshFlick) {
            wheelGestureLocked = false;
        }

        if (wheelGestureLocked || (isSpringAnimating && !isFreshFlick)) {
            return;
        }

        wheelGestureLocked = true;
        lastSnapStartTs = now;

        // Если вернулись снизу от границы подвала и крутим вверх — сначала выравниваемся или идём к предыдущей секции
        const nextIdx = clamp(activeIndex + dir, 0, stages.length - 1);
        const targetStage = stages[nextIdx];
        const destY = dir > 0 ? targetStage.segStart : targetStage.innerEnd;
        springScrollTo(destY, 720);
    }, { passive: false });

    // Навигация с клавиатуры
    window.addEventListener('keydown', (e) => {
        if (isMenuOrModalOpen() || isInteractiveInput(e.target)) return;
        if (e.altKey || e.ctrlKey || e.metaKey) return;

        if ((e.key === ' ' || e.code === 'Space') && isSpaceActivatableControl(e.target)) {
            return;
        }

        let dir = 0;
        if (e.key === 'ArrowDown' || e.key === 'PageDown' || (e.key === ' ' && !e.shiftKey)) {
            dir = 1;
        } else if (e.key === 'ArrowUp' || e.key === 'PageUp' || (e.key === ' ' && e.shiftKey)) {
            dir = -1;
        } else if (e.key === 'Home') {
            e.preventDefault();
            jumpToStage(0, false);
            return;
        } else if (e.key === 'End') {
            e.preventDefault();
            springScrollTo(getDocMaxScroll(), 720);
            return;
        }

        if (dir === 0) return;

        const rawY = window.scrollY;
        if (rawY > maxDeckScroll + 4) return;

        const lastStage = stages[stages.length - 1];
        if (dir > 0 && activeIndex === stages.length - 1 && rawY >= lastStage.innerEnd - 6) {
            // С последней секции стрелка вниз плавно доводит до подвала
            return;
        }

        const curr = stages[activeIndex];
        if (curr && curr.innerTravel > 0) {
            if (dir > 0 && rawY < curr.innerEnd - 8) return;
            if (dir < 0 && rawY > curr.segStart + 8) return;
        }

        const nextIdx = clamp(activeIndex + dir, 0, stages.length - 1);
        if (nextIdx !== activeIndex) {
            e.preventDefault();
            if (!isSpringAnimating) {
                const destStage = stages[nextIdx];
                springScrollTo(dir > 0 ? destStage.segStart : destStage.innerEnd, 700);
            }
        }
    });

    const alignToLocationHash = (instant = false) => {
        const hash = window.location.hash;
        if (!hash || hash === '#') return;
        let targetEl = null;
        try {
            targetEl = document.querySelector(hash);
        } catch {
            return;
        }
        if (!targetEl) return;
        const idx = stages.findIndex(s => s.el === targetEl || s.el.contains(targetEl));
        if (idx === -1) return;

        deckStage.scrollTop = 0;
        const destY = stages[idx].segStart;
        if (instant) {
            stopAnimation();
            window.scrollTo(0, destY);
            renderScene(destY);
        } else {
            jumpToStage(idx, false);
        }
    };

    // Автопересчёт при изменении высоты контента внутри секций (например, статус отправки формы)
    if ('ResizeObserver' in window) {
        const innerObserver = new ResizeObserver(() => {
            if (isSpringAnimating) {
                dirtyRecalc = true;
            } else {
                window.kumirRecalcSnap();
            }
        });
        stages.forEach(st => innerObserver.observe(st.inner));
    }

    // При фокусе с клавиатуры (Tab) на поля формы внутри секции компенсируем скрытый overflow
    deckStage.addEventListener('focusin', (e) => {
        if (!(e.target instanceof Element)) return;
        const st = stages.find(s => s.item.contains(e.target));
        if (!st) return;

        if (deckStage.scrollTop !== 0) deckStage.scrollTop = 0;
        if (st.item.scrollTop !== 0) st.item.scrollTop = 0;

        if (st.innerTravel > 0) {
            const rect = e.target.getBoundingClientRect();
            const topBound = 92;
            const bottomBound = vh - 28;
            if (rect.bottom > bottomBound) {
                const shift = rect.bottom - bottomBound;
                const nextY = clamp(window.scrollY + shift, st.segStart, st.innerEnd);
                window.scrollTo(0, nextY);
                renderScene(nextY);
            } else if (rect.top < topBound) {
                const shift = topBound - rect.top;
                const nextY = clamp(window.scrollY - shift, st.segStart, st.innerEnd);
                window.scrollTo(0, nextY);
                renderScene(nextY);
            }
        }
    });

    let resizeTimer = null;
    window.addEventListener('resize', () => {
        if (isMenuOrModalOpen()) return;
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(recalcTimeline, 120);
    }, { passive: true });

    const isBackForwardNavigation = (persisted = false) => {
        if (persisted) return true;
        try {
            const navEntries = window.performance?.getEntriesByType?.('navigation');
            if (navEntries && navEntries[0] && navEntries[0].type === 'back_forward') {
                return true;
            }
        } catch {}
        return Boolean(window.performance?.navigation && window.performance.navigation.type === 2);
    };

    const restoreInitialPosition = (persisted = false) => {
        recalcTimeline();

        const backForward = isBackForwardNavigation(persisted);
        const stateSnap = (window.history.state && window.history.state.kumirSnap)
            ? window.history.state.kumirSnap
            : null;

        let sessionSnap = null;
        if (!stateSnap && backForward) {
            try {
                const raw = window.sessionStorage.getItem(SNAP_STATE_KEY);
                if (raw) {
                    sessionSnap = JSON.parse(raw);
                }
            } catch {}
        }

        const snapToApply = backForward
            ? (stateSnap || sessionSnap)
            : (!window.location.hash ? stateSnap : null);

        if (snapToApply) {
            const destY = resolveSnapshotScrollY(snapToApply);
            if (destY !== null) {
                stopAnimation();
                deckStage.scrollTop = 0;
                window.scrollTo(0, destY);
                renderScene(destY);
                return;
            }
        }

        if (window.location.hash) {
            alignToLocationHash(true);
        } else {
            window.scrollTo(0, 0);
            renderScene(0);
        }
    };

    window.addEventListener('popstate', (e) => {
        const snap = (e.state && e.state.kumirSnap) ? e.state.kumirSnap : null;
        if (snap) {
            suppressNextHashChange = true;
            setTimeout(() => { suppressNextHashChange = false; }, 60);

            if (snap.inFooter) {
                const destY = resolveSnapshotScrollY(snap);
                if (destY !== null) {
                    springScrollTo(destY, 640);
                }
                return;
            }

            let idx = -1;
            if (snap.stageId) {
                idx = stages.findIndex(s => s.el && s.el.id === snap.stageId);
            }
            if (idx === -1) {
                idx = clamp(Number(snap.stageIndex) || 0, 0, stages.length - 1);
            }
            jumpToStage(idx, false);
            return;
        }

        if (window.location.hash) {
            suppressNextHashChange = true;
            setTimeout(() => { suppressNextHashChange = false; }, 60);
            alignToLocationHash(false);
        } else {
            jumpToStage(0, false);
        }
    });

    window.addEventListener('hashchange', () => {
        if (suppressNextHashChange) return;
        alignToLocationHash(false);
    });

    window.addEventListener('pagehide', () => {
        persistSnapState(false);
    });

    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            restoreInitialPosition(true);
        }
    });

    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;
        const link = e.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
            persistSnapState(false);
        }
    }, true);

    window.addEventListener('load', () => {
        restoreInitialPosition(false);
    }, { once: true });

    restoreInitialPosition(false);
})();
