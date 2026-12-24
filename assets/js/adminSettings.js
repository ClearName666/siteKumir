(() => {
    const form = document.getElementById('settingsForm');
    const initial = JSON.parse(form.dataset.background);
    form.querySelector('[name="reset_global_bg"]').addEventListener('click', (event) => {
        if (!confirm('Сбросить глобальный фон до стандартного?')) event.preventDefault();
    });

    const PRESETS = {
        aurora: {
            style: 'mesh', angle: 135, spread: 58, baseColor: '#071120', baseColor2: '#0c1e38',
            stops: [
                { color: '#1d4ed8', x: 14, y: 18, alpha: 0.52 },
                { color: '#0ea5e9', x: 84, y: 16, alpha: 0.42 },
                { color: '#10b981', x: 76, y: 84, alpha: 0.34 },
                { color: '#6366f1', x: 18, y: 82, alpha: 0.38 }
            ]
        },
        ocean: {
            style: 'aurora', angle: 150, spread: 64, baseColor: '#041221', baseColor2: '#0a2540',
            stops: [
                { color: '#0284c7', x: 20, y: 22, alpha: 0.50 },
                { color: '#06b6d4', x: 80, y: 28, alpha: 0.40 },
                { color: '#1e40af', x: 52, y: 82, alpha: 0.48 },
                { color: '#14b8a6', x: 15, y: 78, alpha: 0.32 }
            ]
        },
        cyber: {
            style: 'conic', angle: 125, spread: 56, baseColor: '#090d16', baseColor2: '#131b2e',
            stops: [
                { color: '#3b82f6', x: 18, y: 20, alpha: 0.48 },
                { color: '#8b5cf6', x: 82, y: 24, alpha: 0.44 },
                { color: '#ec4899', x: 74, y: 82, alpha: 0.30 },
                { color: '#06b6d4', x: 22, y: 78, alpha: 0.36 }
            ]
        },
        emerald: {
            style: 'mesh', angle: 140, spread: 60, baseColor: '#041715', baseColor2: '#0b2926',
            stops: [
                { color: '#10b981', x: 16, y: 22, alpha: 0.44 },
                { color: '#0ea5e9', x: 85, y: 18, alpha: 0.38 },
                { color: '#22c55e', x: 72, y: 82, alpha: 0.30 },
                { color: '#0f766e', x: 24, y: 78, alpha: 0.46 }
            ]
        },
        copper: {
            style: 'mesh', angle: 130, spread: 58, baseColor: '#111318', baseColor2: '#1c2029',
            stops: [
                { color: '#ea580c', x: 82, y: 20, alpha: 0.36 },
                { color: '#2563eb', x: 16, y: 24, alpha: 0.40 },
                { color: '#d97706', x: 70, y: 84, alpha: 0.28 },
                { color: '#334155', x: 25, y: 78, alpha: 0.48 }
            ]
        },
        arctic: {
            style: 'mesh', angle: 135, spread: 65, baseColor: '#f1f5f9', baseColor2: '#e2e8f0',
            stops: [
                { color: '#bae6fd', x: 15, y: 18, alpha: 0.65 },
                { color: '#c7d2fe', x: 84, y: 20, alpha: 0.58 },
                { color: '#99f6e4', x: 78, y: 84, alpha: 0.48 },
                { color: '#dbeafe', x: 20, y: 80, alpha: 0.62 }
            ]
        },
        pearl: {
            style: 'aurora', angle: 120, spread: 68, baseColor: '#f8fafc', baseColor2: '#eef2ff',
            stops: [
                { color: '#ddd6fe', x: 18, y: 22, alpha: 0.55 },
                { color: '#bae6fd', x: 82, y: 16, alpha: 0.58 },
                { color: '#fbcfe8', x: 74, y: 82, alpha: 0.42 },
                { color: '#bfdbfe', x: 22, y: 76, alpha: 0.52 }
            ]
        },
        mint: {
            style: 'mesh', angle: 145, spread: 62, baseColor: '#f0fdf9', baseColor2: '#e0f2fe',
            stops: [
                { color: '#a7f3d0', x: 16, y: 20, alpha: 0.58 },
                { color: '#bae6fd', x: 84, y: 22, alpha: 0.56 },
                { color: '#6ee7b7', x: 75, y: 82, alpha: 0.36 },
                { color: '#c7d2fe', x: 20, y: 80, alpha: 0.46 }
            ]
        }
    };

    const bgTypeInput = document.getElementById('site_bg_type');
    const gradCssInput = document.getElementById('site_bg_gradient_css');
    const gradStateInput = document.getElementById('site_bg_gradient_state');
    const isDarkInput = document.getElementById('site_bg_is_dark');

    const solidColorInput = document.getElementById('site_bg_color');
    const solidHexInput = document.getElementById('site_bg_color_hex');
    const gradStyleSelect = document.getElementById('gradStyleSelect');
    const gradBase1 = document.getElementById('gradBase1');
    const gradBase2 = document.getElementById('gradBase2');
    const gradAngleRange = document.getElementById('gradAngleRange');
    const gradAngleVal = document.getElementById('gradAngleVal');
    const gradSpreadRange = document.getElementById('gradSpreadRange');
    const gradSpreadVal = document.getElementById('gradSpreadVal');
    const stopsListEl = document.getElementById('gradientStopsList');
    const stopsCountLabel = document.getElementById('stopsCountLabel');
    const btnAddStop = document.getElementById('btnAddStop');
    const btnGenerateGradient = document.getElementById('btnGenerateGradient');
    const generatorToneFilter = document.getElementById('generatorToneFilter');
    const btnShuffleSpots = document.getElementById('btnShuffleSpots');

    const fileInput = document.getElementById('site_bg_file');
    const photoThumb = document.getElementById('bgPhotoThumb');
    const overlayOpacityInput = document.getElementById('site_bg_overlay_opacity');
    const overlayOpacityVal = document.getElementById('overlayOpacityVal');
    const imageBlurInput = document.getElementById('site_bg_image_blur');
    const imageBlurVal = document.getElementById('imageBlurVal');
    const overlayToneSelect = document.getElementById('site_bg_overlay_tone');
    const themeSelect = document.getElementById('site_bg_theme');

    const livePreviewMedia = document.getElementById('livePreviewMedia');
    const livePreviewOverlay = document.getElementById('livePreviewOverlay');
    const liveSitePreview = document.getElementById('liveSitePreview');
    const previewThemeBadge = document.getElementById('previewThemeBadge');
    const cssCodePreview = document.getElementById('cssCodePreview');
    const btnCopyCss = document.getElementById('btnCopyCss');

    let currentMode = initial.type || 'gradient';
    let gradState = structuredClone(initial.gradientState);
    gradState.stops = gradState.stops.slice(0, 6).map(stop => ({
        color: /^#[0-9a-f]{6}$/i.test(stop?.color) ? stop.color : '#1d4ed8',
        x: Math.min(100, Math.max(0, Number(stop?.x) || 0)),
        y: Math.min(100, Math.max(0, Number(stop?.y) || 0)),
        alpha: Math.min(0.8, Math.max(0.18, Number(stop?.alpha) || 0.45))
    }));
    let detectedImageIsDark = false;

    const clamp = (val, min, max) => Math.max(min, Math.min(max, val));

    const hexToRgb = (hex) => {
        const clean = String(hex || '').replace('#', '').trim();
        const full = clean.length === 3
            ? clean.split('').map(c => c + c).join('')
            : clean.padEnd(6, '0').slice(0, 6);
        const num = parseInt(full, 16);
        if (Number.isNaN(num)) return { r: 15, g: 23, b: 42 };
        return { r: (num >> 16) & 255, g: (num >> 8) & 255, b: num & 255 };
    };

    const hslToHex = (h, s, l) => {
        const hue = ((h % 360) + 360) % 360;
        const sat = clamp(s, 0, 100) / 100;
        const lig = clamp(l, 0, 100) / 100;
        const a = sat * Math.min(lig, 1 - lig);
        const f = (n) => {
            const k = (n + hue / 30) % 12;
            const color = lig - a * Math.max(Math.min(k - 3, 9 - k, 1), -1);
            return Math.round(255 * color).toString(16).padStart(2, '0');
        };
        return `#${f(0)}${f(8)}${f(4)}`;
    };

    const getRelativeLuminance = (hex) => {
        const { r, g, b } = hexToRgb(hex);
        const toLin = (c) => {
            const v = c / 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        };
        return 0.2126 * toLin(r) + 0.7152 * toLin(g) + 0.0722 * toLin(b);
    };

    const rgbaStr = (hex, alpha) => {
        const { r, g, b } = hexToRgb(hex);
        return `rgba(${r}, ${g}, ${b}, ${Number(alpha).toFixed(2)})`;
    };

    // Анализ средней яркости загруженного изображения на микро-холсте 16x16
    const analyzeImageLuminance = (imgEl) => {
        if (!imgEl || !imgEl.complete || !imgEl.naturalWidth) return;
        try {
            const canvas = document.createElement('canvas');
            canvas.width = 16;
            canvas.height = 16;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(imgEl, 0, 0, 16, 16);
            const data = ctx.getImageData(0, 0, 16, 16).data;
            let totalLum = 0;
            const pixels = data.length / 4;
            for (let i = 0; i < data.length; i += 4) {
                const r = data[i] / 255;
                const g = data[i + 1] / 255;
                const b = data[i + 2] / 255;
                totalLum += 0.2126 * r + 0.7152 * g + 0.0722 * b;
            }
            detectedImageIsDark = (totalLum / pixels) < 0.48;
            refreshAll();
        } catch {
            detectedImageIsDark = false;
        }
    };

    if (photoThumb && photoThumb.getAttribute('src')) {
        if (photoThumb.complete) {
            analyzeImageLuminance(photoThumb);
        } else {
            photoThumb.addEventListener('load', () => analyzeImageLuminance(photoThumb), { once: true });
        }
    }

    const buildComplexGradientCss = () => {
        const style = gradState.style || 'mesh';
        const angle = clamp(parseInt(gradState.angle, 10) || 135, 0, 360);
        const spread = clamp(parseInt(gradState.spread, 10) || 58, 35, 90);
        const base1 = gradState.baseColor || '#071120';
        const base2 = gradState.baseColor2 || '#0c1e38';
        const stops = Array.isArray(gradState.stops) ? gradState.stops : [];

        if (style === 'linear') {
            const allColors = [base1, ...stops.map(s => s.color), base2];
            const stepPct = allColors.map((col, idx) => `${col} ${Math.round((idx / (allColors.length - 1)) * 100)}%`);
            return `linear-gradient(${angle}deg, ${stepPct.join(', ')})`;
        }

        if (style === 'aurora') {
            const layers = stops.map((s, idx) => {
                const rx = 65 + (idx % 2) * 35;
                const ry = 45 + ((idx + 1) % 2) * 30;
                return `radial-gradient(${rx}% ${ry}% at ${s.x}% ${s.y}%, ${rgbaStr(s.color, s.alpha ?? 0.46)} 0%, transparent ${spread + 8}%)`;
            });
            layers.push(`linear-gradient(${angle}deg, ${base1} 0%, ${base2} 100%)`);
            return layers.join(', ');
        }

        if (style === 'conic') {
            const radialLayers = stops.slice(0, 3).map(s =>
                `radial-gradient(at ${s.x}% ${s.y}%, ${rgbaStr(s.color, s.alpha ?? 0.42)} 0px, transparent ${spread}%)`
            );
            const conicStops = stops.map((s, idx) =>
                `${rgbaStr(s.color, 0.24)} ${Math.round((idx / Math.max(1, stops.length)) * 360)}deg`
            );
            if (stops[0]) {
                conicStops.push(`${rgbaStr(stops[0].color, 0.24)} 360deg`);
            }
            radialLayers.push(`conic-gradient(from ${angle}deg at 50% 50%, ${conicStops.join(', ')})`);
            radialLayers.push(`linear-gradient(${angle}deg, ${base1} 0%, ${base2} 100%)`);
            return radialLayers.join(', ');
        }

        // mesh (по умолчанию)
        const meshLayers = stops.map(s =>
            `radial-gradient(at ${s.x}% ${s.y}%, ${rgbaStr(s.color, s.alpha ?? 0.45)} 0px, transparent ${spread}%)`
        );
        meshLayers.push(`linear-gradient(${angle}deg, ${base1} 0%, ${base2} 100%)`);
        return meshLayers.join(', ');
    };

    const computeAutoIsDark = () => {
        if (currentMode === 'solid') {
            return getRelativeLuminance(solidColorInput.value) < 0.44;
        }
        if (currentMode === 'image') {
            const op = (parseInt(overlayOpacityInput.value, 10) || 0) / 100;
            const toneDark = overlayToneSelect.value === 'dark';
            if (op >= 0.45) return toneDark;
            return detectedImageIsDark;
        }
        // Для градиента усредняем яркость подложки и цветовых узлов
        const baseLum = (getRelativeLuminance(gradState.baseColor) + getRelativeLuminance(gradState.baseColor2)) / 2;
        const stops = gradState.stops || [];
        if (stops.length === 0) return baseLum < 0.44;
        const stopsLum = stops.reduce((acc, s) => acc + getRelativeLuminance(s.color), 0) / stops.length;
        const blendedLum = baseLum * 0.62 + stopsLum * 0.38;
        return blendedLum < 0.44;
    };

    const renderStopsList = () => {
        stopsListEl.innerHTML = '';
        const stops = gradState.stops || [];
        stopsCountLabel.textContent = String(stops.length);
        btnAddStop.disabled = stops.length >= 6;

        stops.forEach((stop, index) => {
            const item = document.createElement('div');
            item.className = 'stop-row-item';
            item.innerHTML = `
                <input type="color" class="stop-color-input" value="${stop.color}" aria-label="Цвет пятна ${index + 1}">
                <div class="stop-coords">
                    <span>X: ${stop.x}%</span>
                    <span>Y: ${stop.y}%</span>
                </div>
                <input type="range" class="stop-alpha-range" min="18" max="80" value="${Math.round((stop.alpha ?? 0.45) * 100)}" title="Интенсивность свечения">
                ${stops.length > 2 ? `<button type="button" class="btn-remove-stop" title="Удалить узел">&times;</button>` : ''}
            `;

            const colorEl = item.querySelector('.stop-color-input');
            const alphaEl = item.querySelector('.stop-alpha-range');
            const removeBtn = item.querySelector('.btn-remove-stop');

            colorEl.addEventListener('input', (e) => {
                gradState.stops[index].color = e.target.value;
                refreshAll();
            });
            alphaEl.addEventListener('input', (e) => {
                gradState.stops[index].alpha = Number(e.target.value) / 100;
                refreshAll();
            });
            removeBtn?.addEventListener('click', () => {
                gradState.stops.splice(index, 1);
                renderStopsList();
                refreshAll();
            });

            stopsListEl.appendChild(item);
        });
    };

    const syncControlsFromGradState = () => {
        gradStyleSelect.value = gradState.style || 'mesh';
        gradBase1.value = gradState.baseColor || '#071120';
        gradBase2.value = gradState.baseColor2 || '#0c1e38';
        gradAngleRange.value = gradState.angle ?? 135;
        gradAngleVal.textContent = `${gradAngleRange.value}°`;
        gradSpreadRange.value = gradState.spread ?? 58;
        gradSpreadVal.textContent = `${gradSpreadRange.value}%`;
        renderStopsList();
    };

    // Процедурный генератор гармоничных сложных градиентов
    const generateProceduralGradient = () => {
        const toneChoice = generatorToneFilter.value;
        const isDarkGen = toneChoice === 'any' ? (Math.random() > 0.32) : (toneChoice === 'dark');
        const styles = ['mesh', 'mesh', 'aurora', 'conic'];
        const chosenStyle = styles[Math.floor(Math.random() * styles.length)];

        const baseHue = Math.floor(Math.random() * 360);
        const harmonyOffsets = [
            [0, 38, 185, 225],
            [0, 55, 120, 295],
            [0, 28, 65, 200],
            [0, 145, 195, 320]
        ][Math.floor(Math.random() * 4)];

        const anchors = [
            { x: 12 + Math.floor(Math.random() * 18), y: 12 + Math.floor(Math.random() * 20) },
            { x: 72 + Math.floor(Math.random() * 20), y: 12 + Math.floor(Math.random() * 22) },
            { x: 68 + Math.floor(Math.random() * 22), y: 70 + Math.floor(Math.random() * 20) },
            { x: 12 + Math.floor(Math.random() * 22), y: 68 + Math.floor(Math.random() * 22) },
            { x: 42 + Math.floor(Math.random() * 18), y: 40 + Math.floor(Math.random() * 22) }
        ];

        const count = 4 + (Math.random() > 0.5 ? 1 : 0);
        const stops = [];

        for (let i = 0; i < count; i++) {
            const h = (baseHue + harmonyOffsets[i % harmonyOffsets.length] + Math.floor(Math.random() * 18 - 9)) % 360;
            const s = isDarkGen ? (68 + Math.floor(Math.random() * 24)) : (65 + Math.floor(Math.random() * 25));
            const l = isDarkGen ? (46 + Math.floor(Math.random() * 16)) : (76 + Math.floor(Math.random() * 14));
            const alpha = isDarkGen
                ? Number((0.34 + Math.random() * 0.20).toFixed(2))
                : Number((0.46 + Math.random() * 0.20).toFixed(2));

            stops.push({
                color: hslToHex(h, s, l),
                x: anchors[i].x,
                y: anchors[i].y,
                alpha
            });
        }

        gradState = {
            style: chosenStyle,
            angle: Math.floor(Math.random() * 72) * 5,
            spread: 52 + Math.floor(Math.random() * 18),
            baseColor: isDarkGen ? hslToHex(baseHue, 48, 7) : hslToHex(baseHue, 32, 96),
            baseColor2: isDarkGen ? hslToHex((baseHue + 32) % 360, 44, 13) : hslToHex((baseHue + 35) % 360, 38, 92),
            stops
        };

        syncControlsFromGradState();
        refreshAll();
    };

    const setMode = (mode) => {
        currentMode = mode;
        bgTypeInput.value = mode;

        document.querySelectorAll('.bg-mode-tab').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.mode === mode);
        });

        document.getElementById('panel_solid').style.display = mode === 'solid' ? 'block' : 'none';
        document.getElementById('panel_gradient').style.display = mode === 'gradient' ? 'block' : 'none';
        document.getElementById('panel_image').style.display = mode === 'image' ? 'block' : 'none';

        refreshAll();
    };

    const refreshAll = () => {
        const compiledGrad = buildComplexGradientCss();
        gradCssInput.value = compiledGrad;
        gradStateInput.value = JSON.stringify(gradState);

        // Обновление предпросмотра
        livePreviewMedia.style.filter = 'none';
        livePreviewMedia.style.transform = 'none';
        livePreviewOverlay.style.background = 'transparent';

        if (currentMode === 'solid') {
            livePreviewMedia.style.background = solidColorInput.value;
            cssCodePreview.textContent = `background-color: ${solidColorInput.value};`;
        } else if (currentMode === 'gradient') {
            livePreviewMedia.style.background = compiledGrad;
            cssCodePreview.textContent = `background: ${compiledGrad};`;
        } else if (currentMode === 'image') {
            const src = photoThumb.getAttribute('src');
            if (src && photoThumb.style.display !== 'none') {
                livePreviewMedia.style.background = `url('${src}') center / cover no-repeat`;
                const blurPx = parseInt(imageBlurInput.value, 10) || 0;
                if (blurPx > 0) {
                    livePreviewMedia.style.filter = `blur(${blurPx}px)`;
                    livePreviewMedia.style.transform = 'scale(1.06)';
                }
                const op = (parseInt(overlayOpacityInput.value, 10) || 0) / 100;
                if (op > 0) {
                    const rgb = overlayToneSelect.value === 'light' ? '255, 255, 255' : '6, 12, 24';
                    livePreviewOverlay.style.background = `rgba(${rgb}, ${op.toFixed(2)})`;
                }
                cssCodePreview.textContent = `background-image: url('/assets/images/uploads/...');`;
            } else {
                livePreviewMedia.style.background = '#1e293b';
                cssCodePreview.textContent = 'Выберите изображение для глобального фона';
            }
        }

        const chosenTheme = themeSelect.value;
        const effectiveIsDark = chosenTheme === 'dark'
            ? true
            : (chosenTheme === 'light' ? false : computeAutoIsDark());

        isDarkInput.value = effectiveIsDark ? '1' : '0';
        liveSitePreview.classList.toggle('is-dark-preview', effectiveIsDark);
        liveSitePreview.classList.toggle('is-light-preview', !effectiveIsDark);
        previewThemeBadge.textContent = effectiveIsDark ? 'Тёмный фон • Светлый текст' : 'Светлый фон • Тёмный текст';
    };

    // События вкладок
    document.querySelectorAll('.bg-mode-tab').forEach(btn => {
        btn.addEventListener('click', () => setMode(btn.dataset.mode));
    });

    // События сплошного цвета
    solidColorInput.addEventListener('input', () => {
        solidHexInput.value = solidColorInput.value;
        refreshAll();
    });
    solidHexInput.addEventListener('input', () => {
        const val = solidHexInput.value.trim();
        if (/^#[0-9a-fA-F]{6}$/.test(val)) {
            solidColorInput.value = val;
            refreshAll();
        }
    });
    document.querySelectorAll('#solidQuickSwatches .swatch-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            solidColorInput.value = chip.dataset.color;
            solidHexInput.value = chip.dataset.color;
            refreshAll();
        });
    });

    // События конструктора градиентов
    btnGenerateGradient.addEventListener('click', generateProceduralGradient);

    btnShuffleSpots.addEventListener('click', () => {
        gradState.stops = (gradState.stops || []).map(s => ({
            ...s,
            x: 10 + Math.floor(Math.random() * 80),
            y: 10 + Math.floor(Math.random() * 80)
        }));
        renderStopsList();
        refreshAll();
    });

    document.querySelectorAll('#gradientPresets .preset-pill').forEach(pill => {
        pill.addEventListener('click', () => {
            const preset = PRESETS[pill.dataset.preset];
            if (!preset) return;
            gradState = structuredClone(preset);
            syncControlsFromGradState();
            refreshAll();
        });
    });

    gradStyleSelect.addEventListener('change', () => {
        gradState.style = gradStyleSelect.value;
        refreshAll();
    });
    gradBase1.addEventListener('input', () => {
        gradState.baseColor = gradBase1.value;
        refreshAll();
    });
    gradBase2.addEventListener('input', () => {
        gradState.baseColor2 = gradBase2.value;
        refreshAll();
    });
    gradAngleRange.addEventListener('input', () => {
        gradState.angle = parseInt(gradAngleRange.value, 10) || 135;
        gradAngleVal.textContent = `${gradState.angle}°`;
        refreshAll();
    });
    gradSpreadRange.addEventListener('input', () => {
        gradState.spread = parseInt(gradSpreadRange.value, 10) || 58;
        gradSpreadVal.textContent = `${gradState.spread}%`;
        refreshAll();
    });

    btnAddStop.addEventListener('click', () => {
        if ((gradState.stops || []).length >= 6) return;
        gradState.stops.push({
            color: hslToHex(Math.floor(Math.random() * 360), 75, 55),
            x: 15 + Math.floor(Math.random() * 70),
            y: 15 + Math.floor(Math.random() * 70),
            alpha: 0.42
        });
        renderStopsList();
        refreshAll();
    });

    // События фотографии
    fileInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            photoThumb.src = ev.target.result;
            photoThumb.style.display = 'block';
            photoThumb.onload = () => analyzeImageLuminance(photoThumb);
            refreshAll();
        };
        reader.readAsDataURL(file);
    });

    overlayOpacityInput.addEventListener('input', () => {
        overlayOpacityVal.textContent = `${overlayOpacityInput.value}%`;
        refreshAll();
    });
    imageBlurInput.addEventListener('input', () => {
        imageBlurVal.textContent = `${imageBlurInput.value}px`;
        refreshAll();
    });
    overlayToneSelect.addEventListener('change', refreshAll);
    themeSelect.addEventListener('change', refreshAll);

    btnCopyCss.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(cssCodePreview.textContent || '');
            btnCopyCss.innerHTML = '<i class="fas fa-check"></i>';
            setTimeout(() => { btnCopyCss.innerHTML = '<i class="fas fa-copy"></i>'; }, 1400);
        } catch {
            // Игнорируем отсутствие доступа к буферу
        }
    });

    syncControlsFromGradState();
    setMode(currentMode);
})();
