/**
 * EcoLitio Public Batería a Medida (/producto/bateria-medida/)
 *
 * Non-destructive UX layer layered over the existing Vite formController & Swiper:
 *   - Guarantees 100% first-click reliability on every radio pill, connector card, slider, and button
 *     by disabling Swiper's `preventClicks` / `simulateTouch` suppression, marking interactive controls
 *     `swiper-no-swiping`, and adding a pointer-jitter safeguard on radio labels.
 *   - Drives the 9-state Dynamic Studio Stage (initial kit, 12V, 24V, 36V, 48V, 52V, 60V, Interna, Externa)
 *     plus prominent live Connector Spotlight thumbnails so every button group visibly updates the viewer.
 *   - Starts directly on Paso 1, renders the unified 4-step rail, and syncs the Sticky Live Ledger.
 *
 * Strictly scoped to `body.eco-public-medida` (zero effect on B2B taller forms).
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-medida')) {
        return;
    }

    // 1. Sticky Header Scroll State
    function syncHeaderScroll() {
        document.body.classList.toggle('eco-scrolled', window.scrollY > 18);
    }
    syncHeaderScroll();
    window.addEventListener('scroll', syncHeaderScroll, { passive: true });

    var configSection = document.querySelector('.elementor-3913 > .elementor-element-2c716415');
    if (configSection && !configSection.id) {
        configSection.id = 'eco-medida-configurador';
    }

    var form = document.querySelector('form.sabway-form[data-battery-type="medida"]') || document.querySelector('form.sabway-form');
    if (!form) {
        return;
    }

    var summaryAside = document.querySelector('.eco-medida-summary');
    var STUDIO_MEDIA = summaryAside ? {
        initial: summaryAside.dataset.mediaInitial || '',
        v12: summaryAside.dataset.mediaV12 || '',
        v24: summaryAside.dataset.mediaV24 || '',
        v36: summaryAside.dataset.mediaV36 || '',
        v48: summaryAside.dataset.mediaV48 || '',
        v52: summaryAside.dataset.mediaV52 || '',
        v60: summaryAside.dataset.mediaV60 || '',
        internal: summaryAside.dataset.mediaInternal || '',
        external: summaryAside.dataset.mediaExternal || ''
    } : {};
    var ASSETS_BASE = summaryAside ? (summaryAside.dataset.assetsBase || '') : '';

    // Preload all 9 lightweight studio JPEGs on idle for instant 0ms crossfades
    function preloadStudioMedia() {
        Object.keys(STUDIO_MEDIA).forEach(function (k) {
            if (STUDIO_MEDIA[k]) {
                var img = new Image();
                img.src = STUDIO_MEDIA[k];
            }
        });
    }
    if (window.requestIdleCallback) {
        window.requestIdleCallback(preloadStudioMedia);
    } else {
        setTimeout(preloadStudioMedia, 450);
    }

    var SERIES_MAP = {
        '12V': 3,
        '24V': 7,
        '36V': 10,
        '48V': 13,
        '52V': 14,
        '60V': 16
    };

    var VOLT_KEY_MAP = {
        '12V': 'v12',
        '24V': 'v24',
        '36V': 'v36',
        '48V': 'v48',
        '52V': 'v52',
        '60V': 'v60'
    };

    var CHARGE_LABELS = {
        'conector-de-carga-1': 'GX16 · 3 pines',
        'conector-de-carga-2': 'Puerto RCA / Xiaomi',
        'conector-de-carga-3': 'Jack DC 5.5×2.1',
        'conector-de-carga-Sin conector de carga': 'Sin conector de carga'
    };

    var CHARGE_IMG_MAP = {
        'conector-de-carga-1': '1.png',
        'conector-de-carga-2': '2.png',
        'conector-de-carga-3': '3.png'
    };

    function formatChargeLabel(raw) {
        if (!raw) return '';
        if (CHARGE_LABELS[raw]) return CHARGE_LABELS[raw];
        return raw.replace(/^conector-de-carga-/, 'Conector ');
    }

    // Track user interaction intent so the studio viewer always reflects the button just clicked
    var userTouchedLocation = false;
    var lastVisualIntent = 'electrical'; // 'electrical' | 'location'
    var lastElecAxis = 'voltage';        // 'voltage' | 'amperage'

    var currentStageUrl = STUDIO_MEDIA.initial || '';
    var activeLayer = 'a';

    function crossfadeStudioImage(nextUrl, altText) {
        if (!nextUrl || nextUrl === currentStageUrl) return;
        var imgA = document.getElementById('eco-stage-img-a');
        var imgB = document.getElementById('eco-stage-img-b');
        if (!imgA || !imgB) return;

        currentStageUrl = nextUrl;
        var incoming = activeLayer === 'a' ? imgB : imgA;
        var outgoing = activeLayer === 'a' ? imgA : imgB;
        activeLayer = activeLayer === 'a' ? 'b' : 'a';

        var applySwap = function () {
            if (altText) incoming.alt = altText;
            incoming.classList.add('is-visible');
            outgoing.classList.remove('is-visible');
        };

        incoming.src = nextUrl;
        if (incoming.complete) {
            applySwap();
        } else {
            incoming.onload = applySwap;
        }
    }

    function ampToMediaKey(aNum) {
        if (aNum <= 5) return 'v12';
        if (aNum <= 10) return 'v24';
        if (aNum <= 15) return 'v36';
        if (aNum <= 20) return 'v48';
        if (aNum <= 30) return 'v52';
        return 'v60';
    }

    // Resolve exact studio image key + caption for Voltage & Amperage buttons
    function computeElectricalProfile(voltStr, ampStr) {
        var vNum = voltStr ? parseFloat(voltStr) : 0;
        var aNum = ampStr ? parseFloat(ampStr.replace(',', '.')) : 0;

        if (!vNum && !aNum) {
            return {
                mediaKey: 'initial',
                caption: 'Selecciona voltaje y capacidad'
            };
        }

        if (vNum && !aNum) {
            var sOnly = SERIES_MAP[voltStr] || Math.round(vNum / 3.6);
            return {
                mediaKey: VOLT_KEY_MAP[voltStr] || 'v36',
                caption: 'Arquitectura ' + voltStr + ' (' + sOnly + 'S · Celdas LG 21700)'
            };
        }

        if (!vNum && aNum) {
            var pOnly = Math.max(1, Math.round(aNum / 5));
            return {
                mediaKey: ampToMediaKey(aNum),
                caption: 'Capacidad ' + ampStr + ' (' + pOnly + 'P · Celdas LG 21700)'
            };
        }

        var sCount = SERIES_MAP[voltStr] || Math.max(3, Math.round(vNum / 3.6));
        var pCount = Math.max(1, Math.round(aNum / 5));
        var totalCells = sCount * pCount;
        var wh = Math.round(vNum * aNum);

        // Reflect whichever button group the user just clicked (Voltage vs Amperage) so every click responds visually
        var mediaKey = lastElecAxis === 'amperage' ? ampToMediaKey(aNum) : (VOLT_KEY_MAP[voltStr] || 'v36');

        return {
            mediaKey: mediaKey,
            caption: voltStr + ' · ' + ampStr + ' — ' + sCount + 'S' + pCount + 'P (' + totalCells + ' celdas · ' + wh + ' Wh)'
        };
    }

    function syncDynamicStudioStage() {
        var activeSlide = getActiveSlideIndex();
        var stageBox = document.getElementById('eco-medida-dynamic-stage');
        if (stageBox) {
            stageBox.classList.toggle('is-step-connectors', activeSlide === 3);
        }

        var voltage = form.querySelector('input[name="voltage"]:checked');
        var amperage = form.querySelector('input[name="amperage"]:checked');
        var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
        var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
        var charge = form.querySelector('input[name="conector-de-carga"]:checked');

        var voltVal = voltage ? voltage.value : '';
        var ampVal = amperage ? amperage.value : '';
        var locVal = location ? location.value : 'Externa';
        var elec = computeElectricalProfile(voltVal, ampVal);

        var targetKey = elec.mediaKey;
        var captionText = elec.caption;

        var showLocationVisual = (activeSlide === 2) || (activeSlide >= 3 && userTouchedLocation) || (lastVisualIntent === 'location' && activeSlide !== 1);

        if (showLocationVisual) {
            if (locVal === 'Interna') {
                targetKey = 'internal';
                var h = ((document.getElementById('alto-bateria') || {}).value || '').trim();
                var w = ((document.getElementById('ancho-bateria') || {}).value || '').trim();
                var l = ((document.getElementById('largo-bateria') || {}).value || '').trim();
                if (h && w && l) {
                    captionText = 'Batería interna · ' + h + ' × ' + w + ' × ' + l + ' cm';
                } else {
                    captionText = 'Batería interna · Alojamiento en cajón';
                }
            } else {
                targetKey = 'external';
                captionText = 'Batería externa · Bolsa rígida de anclaje';
            }
        }

        var nextImgUrl = STUDIO_MEDIA[targetKey] || STUDIO_MEDIA.v36 || STUDIO_MEDIA.initial;
        crossfadeStudioImage(nextImgUrl, captionText);

        var captionEl = document.getElementById('eco-medida-stage-caption');
        if (captionEl) {
            captionEl.textContent = captionText;
        }

        // Real-time Connector Preview Dock
        var dock = document.getElementById('eco-medida-connector-dock');
        var disChip = document.getElementById('eco-dock-discharge');
        var disImg = document.getElementById('eco-dock-discharge-img');
        var disTxt = document.getElementById('eco-dock-discharge-txt');
        var chgChip = document.getElementById('eco-dock-charge');
        var chgImg = document.getElementById('eco-dock-charge-img');
        var chgTxt = document.getElementById('eco-dock-charge-txt');

        var hasDis = false;
        if (connector && disChip && disTxt) {
            hasDis = true;
            var cVal = connector.value;
            var thumbWrapD = disImg ? disImg.parentElement : null;
            if (cVal === 'OTROS') {
                var customName = ((document.getElementById('text-input-conector') || {}).value || '').trim();
                disTxt.textContent = customName || 'Otro conector';
                if (thumbWrapD) thumbWrapD.style.display = 'none';
            } else {
                disTxt.textContent = cVal.replace('Conector ', '');
                if (disImg && ASSETS_BASE) {
                    disImg.src = ASSETS_BASE + 'conectores/' + encodeURIComponent(cVal) + '.png';
                    disImg.alt = cVal;
                }
                if (thumbWrapD) thumbWrapD.style.display = '';
            }
            disChip.hidden = false;
        } else if (disChip) {
            disChip.hidden = true;
        }

        var hasChg = false;
        if (charge && chgChip && chgTxt) {
            hasChg = true;
            var chgVal = charge.value;
            var thumbWrapC = chgImg ? chgImg.parentElement : null;
            var chgFile = CHARGE_IMG_MAP[chgVal] || '';
            if (chgFile && chgImg && ASSETS_BASE) {
                chgImg.src = ASSETS_BASE + 'conectores-de-carga/' + chgFile;
                chgImg.alt = formatChargeLabel(chgVal);
                if (thumbWrapC) thumbWrapC.style.display = '';
                chgTxt.textContent = formatChargeLabel(chgVal).split(' · ')[0];
            } else {
                if (thumbWrapC) thumbWrapC.style.display = 'none';
                chgTxt.textContent = 'Sin puerto carga';
            }
            chgChip.hidden = false;
        } else if (chgChip) {
            chgChip.hidden = true;
        }

        if (dock) {
            dock.hidden = !(hasDis || hasChg);
        }
    }

    // 2. Strip conflicting Tailwind v4 `!` utility classes, mark controls `swiper-no-swiping`,
    //    and attach first-click pointer safeguard so jittery clicks NEVER fail to select
    function sanitizeAndHardenClickability() {
        var stripClasses = [
            '!bg-black', '!bg-black-eco', '!bg-transparent', '!rounded-lg', '!rounded-full',
            '!px-4', '!py-6', '!px-9', '!py-2', '!px-14', '!py-3', '!p-4', '!p-2', '!mb-6',
            '!flex', '!flex-row', '!flex-col', '!justify-around', '!justify-between', '!justify-end',
            '!w-fit', '!border', '!border-white-eco', '!border-red-sabway', '!border-b',
            '!gap-y-6', '!gap-y-10', '!text-3xl', '!text-2xl', '!text-white-eco', '!text-black-eco',
            '!text-blue-eco-dark', '!h-fit', '!mb-0',
            'peer-checked:!text-white-eco', 'peer-checked:!font-bold', 'peer-checked:!bg-[var(--battery-color)]'
        ];

        var targets = [form].concat(Array.prototype.slice.call(form.querySelectorAll('*')));
        targets.forEach(function (el) {
            if (!el.classList || el.classList.length === 0) return;
            stripClasses.forEach(function (cls) {
                if (el.classList.contains(cls)) {
                    el.classList.remove(cls);
                }
            });
        });

        form.querySelectorAll('iconify-icon').forEach(function (ic) {
            ic.remove();
        });

        // Mark all interactive containers as `swiper-no-swiping` so Swiper never intercepts pointer/mouse events
        form.querySelectorAll('label, input, button, select, textarea, .label-container, .eco-slider-pack, #sab-form-controls').forEach(function (el) {
            el.classList.add('swiper-no-swiping');
        });

        // Prevent native image dragging inside connector cards
        form.querySelectorAll('label img').forEach(function (img) {
            img.setAttribute('draggable', 'false');
        });

        var spans = form.querySelectorAll('label > input[type="radio"] + span');
        spans.forEach(function (span) {
            span.removeAttribute('onmouseover');
            span.removeAttribute('onmouseout');
            span.style.removeProperty('background-color');
            span.style.removeProperty('color');
            span.style.removeProperty('border-color');
            span.style.removeProperty('font-weight');
        });

        form.querySelectorAll('.sab-next-button, #sab-submit-button, .price-display-section, #sab-step-4 li').forEach(function (el) {
            el.style.removeProperty('background-color');
            el.style.removeProperty('border-color');
            el.style.removeProperty('border');
            el.style.removeProperty('color');
        });

        // Belt-and-suspenders pointer safeguard on every radio <label>:
        // Even if the user moves their mouse 2–20px while clicking, releasing inside the same label immediately selects the radio
        form.querySelectorAll('label').forEach(function (label) {
            var radio = label.querySelector('input[type="radio"]');
            if (!radio || label.dataset.ecoClickGuard === '1') return;
            label.dataset.ecoClickGuard = '1';

            var downX = 0;
            var downY = 0;
            var isDown = false;

            label.addEventListener('pointerdown', function (e) {
                if (e.button !== undefined && e.button !== 0) return;
                downX = e.clientX;
                downY = e.clientY;
                isDown = true;
            });

            label.addEventListener('pointerup', function (e) {
                if (!isDown) return;
                isDown = false;
                var dx = Math.abs(e.clientX - downX);
                var dy = Math.abs(e.clientY - downY);
                if (dx < 28 && dy < 28 && !radio.checked) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    }

    // 3. Polish Spanish copy, fix dead `#` link, add charging connector captions & clean initial `$0`
    function polishFormCopyAndCaptions() {
        var priceEl = document.getElementById('dynamic-price-display');
        var livePriceEl = document.getElementById('eco-medida-live-price');
        var basePrice = livePriceEl && livePriceEl.dataset.basePrice ? livePriceEl.dataset.basePrice : '50,20 €';
        if (priceEl && /^\s*\$?0([.,]00)?\s*$/.test(priceEl.textContent || '')) {
            priceEl.textContent = 'Desde ' + basePrice;
            priceEl.classList.add('is-placeholder');
        }

        var energyIntro = form.querySelector('#sab-form-energy-advanced > p');
        if (energyIntro) {
            energyIntro.innerHTML =
                'El voltaje y el amperaje determinan la potencia y la autonomía real del pack. ' +
                '<a href="#eco-medida-specs" class="eco-medida-inline-link">Ver especificaciones LG 21700</a>';
        }

        var sliderPrompt = form.querySelector('.eco-slider-pack > p:first-child');
        if (sliderPrompt) {
            sliderPrompt.textContent = '¿Cuántos kilómetros de autonomía estimada buscas?';
        }
        var autonomyLabel = form.querySelector('.eco-slider-pack > p:last-child strong');
        if (autonomyLabel) {
            autonomyLabel.textContent = 'Autonomía estimada: ';
        }

        form.querySelectorAll('#sab-step-2 span').forEach(function (el) {
            if (el.textContent && el.textContent.indexOf('Cuantos motores') !== -1) {
                el.textContent = '¿Cuántos motores lleva tu patinete eléctrico?';
            }
        });

        form.querySelectorAll('.conector-de-carga label').forEach(function (label) {
            var input = label.querySelector('input[type="radio"]');
            var fig = label.querySelector('figure');
            if (input && fig && !label.querySelector('.eco-charge-caption')) {
                var caption = document.createElement('span');
                caption.className = 'eco-charge-caption';
                caption.textContent = formatChargeLabel(input.value);
                label.appendChild(caption);
            }
        });

        var otrosLabel = form.querySelector('label[for="input-connector-OTROS"]');
        var otrosSpan = otrosLabel ? otrosLabel.querySelector(':scope > span') : null;
        if (otrosLabel && otrosSpan && !otrosLabel.querySelector('.eco-otros-sub')) {
            otrosSpan.textContent = 'Otro conector';
            var sub = document.createElement('small');
            sub.className = 'eco-otros-sub';
            sub.textContent = 'Especificar modelo';
            otrosLabel.appendChild(sub);
        }

        var step4Title = form.querySelector('#sab-step-4 h2, #sab-step-4 h3');
        if (step4Title) {
            step4Title.textContent = 'Paso 4: Ficha de fabricación y cierre';
        }

        var step5Title = form.querySelector('#sab-step-5 h2, #sab-step-5 h3');
        if (step5Title && step5Title.textContent.indexOf('Gracias!') !== -1) {
            step5Title.textContent = 'Configuración añadida al carrito';
        }
    }

    // 3b. Build Non-Redundant Step 4 Engineering & Readiness Panel (Replaces duplicate <ul>)
    function buildStep4EngineeringPanel() {
        var step4 = document.getElementById('sab-step-4');
        if (!step4 || step4.querySelector('.eco-step4-panel')) return;

        var controls = step4.querySelector('#sab-form-controls');
        var panel = document.createElement('div');
        panel.className = 'eco-step4-panel swiper-no-swiping';
        panel.innerHTML =
            '<div id="eco-step4-status" class="eco-step4-status">' +
                '<p class="eco-step4-status__head">' +
                    '<span class="eco-step4-status__dot" aria-hidden="true"></span>' +
                    '<span id="eco-step4-status-title">Revisión de parámetros pendientes</span>' +
                '</p>' +
                '<p id="eco-step4-status-sub" class="eco-step4-status__sub">' +
                    'Completa las opciones marcadas para habilitar el ensamblaje a medida.' +
                '</p>' +
                '<div id="eco-step4-missing" class="eco-step4-missing"></div>' +
            '</div>' +
            '<div class="eco-step4-eng-grid" aria-label="Especificaciones calculadas del pack">' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Arquitectura interna</span>' +
                    '<strong id="eco-eng-matrix">Pendiente V / Ah</strong>' +
                    '<small id="eco-eng-cells">Celdas LG 21700 emparejadas</small>' +
                '</div>' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Energía y tensión de carga</span>' +
                    '<strong id="eco-eng-energy">— Wh</strong>' +
                    '<small id="eco-eng-charger">Selecciona voltaje en el Paso 1</small>' +
                '</div>' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Corriente continua admisible</span>' +
                    '<strong id="eco-eng-discharge">— A</strong>' +
                    '<small id="eco-eng-bms">BMS inteligente integrado</small>' +
                '</div>' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Peso estimado del pack</span>' +
                    '<strong id="eco-eng-weight">— kg</strong>' +
                    '<small>Celdas + níquel puro + BMS</small>' +
                '</div>' +
            '</div>' +
            '<div class="eco-step4-included">' +
                '<h4 class="eco-step4-included__title">Qué incluye tu fabricación a medida</h4>' +
                '<ul class="eco-step4-included__list">' +
                    '<li>Ensamblaje en España con celdas originales LG 21700 y soldadura en níquel puro</li>' +
                    '<li>BMS calibrado con protección térmica, cortocircuito, sobrecarga y balanceo</li>' +
                    '<li>Doble aislamiento (papel cebada y Kapton), test de carga real y garantía EcoLitio</li>' +
                '</ul>' +
            '</div>' +
            '<div class="eco-step4-total">' +
                '<div>' +
                    '<span class="eco-step4-total__label">Importe total del pack</span>' +
                    '<span class="eco-step4-total__note">Fabricación bajo pedido · IVA incluido</span>' +
                '</div>' +
                '<div id="eco-step4-total-amount" class="eco-step4-total__amount is-placeholder">Desde 50,20 €</div>' +
            '</div>';

        if (controls) {
            step4.insertBefore(panel, controls);
        } else {
            step4.appendChild(panel);
        }

        panel.addEventListener('click', function (e) {
            var btn = e.target.closest('.eco-step4-jump');
            if (!btn) return;
            var slideIdx = parseInt(btn.dataset.gotoSlide, 10);
            var swiperEl = form.querySelector('.swiper-sab-batery');
            if (swiperEl && swiperEl.swiper && !isNaN(slideIdx)) {
                swiperEl.swiper.slideTo(slideIdx);
            }
        });
    }

    function syncStep4EngineeringPanel() {
        var statusBox = document.getElementById('eco-step4-status');
        if (!statusBox) return;

        var voltage = form.querySelector('input[name="voltage"]:checked');
        var amperage = form.querySelector('input[name="amperage"]:checked');
        var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
        var motors = form.querySelector('input[name="cantidad-motores"]:checked');
        var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
        var charge = form.querySelector('input[name="conector-de-carga"]:checked');

        var missingSteps = [];
        if (!voltage || !amperage) {
            missingSteps.push({ slide: 1, label: '01 · Elegir voltaje y amperaje' });
        }

        var isInternal = location && location.value === 'Interna';
        var hVal = parseFloat(((document.getElementById('alto-bateria') || {}).value || '').trim());
        var wVal = parseFloat(((document.getElementById('ancho-bateria') || {}).value || '').trim());
        var lVal = parseFloat(((document.getElementById('largo-bateria') || {}).value || '').trim());
        var dimsOk = !isInternal || (hVal > 0 && wVal > 0 && lVal > 0);

        if (!location || !motors || !dimsOk) {
            missingSteps.push({
                slide: 2,
                label: !dimsOk ? '02 · Indicar medidas del cajón (cm)' : '02 · Completar ubicación / motores'
            });
        }

        var customConnOk = true;
        if (connector && connector.value === 'OTROS') {
            var cTxt = ((document.getElementById('text-input-conector') || {}).value || '').trim();
            customConnOk = cTxt.length > 0;
        }
        if (!connector || !charge || !customConnOk) {
            missingSteps.push({ slide: 3, label: '03 · Seleccionar conectores' });
        }

        var titleEl = document.getElementById('eco-step4-status-title');
        var subEl = document.getElementById('eco-step4-status-sub');
        var missWrap = document.getElementById('eco-step4-missing');

        if (missingSteps.length === 0) {
            if (!statusBox.classList.contains('is-ready')) statusBox.classList.add('is-ready');
            if (titleEl) titleEl.textContent = 'Configuración completa y verificada para taller';
            if (subEl) subEl.textContent = 'Revisa tus elecciones en tu resumen y pulsa Finalizar Pedido para añadir al carrito.';
            if (missWrap && !missWrap.hidden) {
                missWrap.innerHTML = '';
                missWrap.hidden = true;
            }
        } else {
            if (statusBox.classList.contains('is-ready')) statusBox.classList.remove('is-ready');
            if (titleEl) titleEl.textContent = 'Faltan ' + missingSteps.length + (missingSteps.length === 1 ? ' paso por completar' : ' pasos por completar');
            if (subEl) subEl.textContent = 'Pulsa directamente para completar los datos necesarios antes de añadir al carrito:';
            if (missWrap) {
                var nextHtml = missingSteps.map(function (m) {
                    return '<button type="button" class="eco-step4-jump" data-goto-slide="' + m.slide + '">' + m.label + ' →</button>';
                }).join('');
                if (missWrap.innerHTML !== nextHtml) missWrap.innerHTML = nextHtml;
                missWrap.hidden = false;
            }
        }

        // Compute real electrical & physical specifications from selected V & Ah
        var vStr = voltage ? voltage.value : '';
        var aStr = amperage ? amperage.value : '';
        var vNum = vStr ? parseFloat(vStr) : 0;
        var aNum = aStr ? parseFloat(aStr.replace(',', '.')) : 0;

        var matEl = document.getElementById('eco-eng-matrix');
        var cellsEl = document.getElementById('eco-eng-cells');
        var engEl = document.getElementById('eco-eng-energy');
        var chgEl = document.getElementById('eco-eng-charger');
        var disEl = document.getElementById('eco-eng-discharge');
        var bmsEl = document.getElementById('eco-eng-bms');
        var wgtEl = document.getElementById('eco-eng-weight');

        var sCount = vStr ? (SERIES_MAP[vStr] || Math.max(3, Math.round(vNum / 3.6))) : 0;
        var pCount = aNum ? Math.max(1, Math.round(aNum / 5)) : 0;

        if (sCount && pCount) {
            var totalCells = sCount * pCount;
            var wh = Math.round(vNum * aNum);
            var maxChargeV = (sCount * 4.2).toFixed(1).replace('.', ',');
            var cutoffV = (sCount * 2.5).toFixed(1).replace('.', ',');
            var maxDisA = (pCount * 14.4).toFixed(1).replace('.', ',');
            var estKg = (totalCells * 0.070 * 1.12).toFixed(2).replace('.', ',');

            if (matEl) matEl.textContent = sCount + 'S' + pCount + 'P · ' + totalCells + ' celdas';
            if (cellsEl) cellsEl.textContent = sCount + ' en serie × ' + pCount + ' en paralelo (LG 21700)';
            if (engEl) engEl.textContent = wh + ' Wh nominales';
            if (chgEl) chgEl.textContent = 'Carga máx. ' + maxChargeV + ' V · Corte ' + cutoffV + ' V';
            if (disEl) disEl.textContent = 'Hasta ' + maxDisA + ' A';
            if (bmsEl) bmsEl.textContent = motors ? ('BMS dimensionado para ' + motors.value) : 'BMS inteligente integrado';
            if (wgtEl) wgtEl.textContent = '~' + estKg + ' kg';
        } else {
            if (matEl) matEl.textContent = sCount ? (sCount + 'S · falta capacidad') : 'Pendiente V / Ah';
            if (cellsEl) cellsEl.textContent = 'Celdas LG 21700 emparejadas';
            if (engEl) engEl.textContent = '— Wh';
            if (chgEl) chgEl.textContent = sCount ? ('Tensión máx. carga: ' + (sCount * 4.2).toFixed(1).replace('.', ',') + ' V') : 'Selecciona voltaje en el Paso 1';
            if (disEl) disEl.textContent = pCount ? ('Hasta ' + (pCount * 14.4).toFixed(1).replace('.', ',') + ' A') : '— A';
            if (bmsEl) bmsEl.textContent = 'BMS inteligente integrado';
            if (wgtEl) wgtEl.textContent = '— kg';
        }

        // Mirror final EUR price into Step 4 total box
        var dynPrice = document.getElementById('dynamic-price-display');
        var livePrice = document.getElementById('eco-medida-live-price');
        var step4Amount = document.getElementById('eco-step4-total-amount');
        if (step4Amount && dynPrice) {
            var raw = (dynPrice.textContent || '').trim();
            var isPh = raw === '' || raw.indexOf('Desde') === 0 || /^\$?0([.,]00)?$/.test(raw);
            if (isPh) {
                var bp = livePrice && livePrice.dataset.basePrice ? livePrice.dataset.basePrice : '50,20 €';
                step4Amount.textContent = 'Desde ' + bp;
                if (!step4Amount.classList.contains('is-placeholder')) step4Amount.classList.add('is-placeholder');
            } else {
                step4Amount.textContent = raw;
                if (step4Amount.classList.contains('is-placeholder')) step4Amount.classList.remove('is-placeholder');
            }
        }
    }

    // 4. Range Slider Lime Fill Sync
    var rangeInput = document.getElementById('sab-distance-range');
    function syncRangeTrack() {
        if (!rangeInput) return;
        var min = parseFloat(rangeInput.min) || 2;
        var max = parseFloat(rangeInput.max) || 317;
        var val = parseFloat(rangeInput.value) || min;
        var pct = max > min ? ((val - min) / (max - min)) * 100 : 0;
        pct = Math.max(0, Math.min(100, pct));
        rangeInput.style.setProperty('--eco-range-pct', pct.toFixed(1) + '%');
    }

    // 5. Unified 4-Step Interactive Stepper Bar
    var STEP_META = [
        { slide: 1, num: '01', label: 'Eléctrica', pill: 'Paso 1 de 4' },
        { slide: 2, num: '02', label: 'Dimensiones', pill: 'Paso 2 de 4' },
        { slide: 3, num: '03', label: 'Conectores', pill: 'Paso 3 de 4' },
        { slide: 4, num: '04', label: 'Pedido', pill: 'Paso 4 de 4' }
    ];

    var stepperEl = null;
    function buildUnifiedStepper() {
        var swiperEl = form.querySelector('.swiper-sab-batery');
        if (!swiperEl || form.querySelector('.eco-medida-stepper')) return;

        stepperEl = document.createElement('nav');
        stepperEl.className = 'eco-medida-stepper';
        stepperEl.setAttribute('aria-label', 'Pasos del configurador');

        STEP_META.forEach(function (item) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'eco-medida-stepper__btn';
            btn.dataset.targetSlide = String(item.slide);
            btn.innerHTML =
                '<span class="eco-medida-stepper__num">' + item.num + '</span>' +
                '<span class="eco-medida-stepper__label">' + item.label + '</span>';

            btn.addEventListener('click', function () {
                var sw = swiperEl.swiper;
                if (sw && typeof sw.slideTo === 'function') {
                    sw.slideTo(item.slide);
                }
            });
            stepperEl.appendChild(btn);
        });

        swiperEl.parentNode.insertBefore(stepperEl, swiperEl);
    }

    function getActiveSlideIndex() {
        var swiperEl = form.querySelector('.swiper-sab-batery');
        if (swiperEl && swiperEl.swiper && typeof swiperEl.swiper.activeIndex === 'number') {
            return swiperEl.swiper.activeIndex;
        }
        var slides = Array.prototype.slice.call(form.querySelectorAll('.swiper-slide'));
        var idx = slides.findIndex(function (s) {
            return s.classList.contains('swiper-slide-active');
        });
        return idx >= 0 ? idx : 1;
    }

    function syncStepperState() {
        var activeIdx = getActiveSlideIndex();
        var stepPill = document.getElementById('eco-medida-live-step-pill');

        if (stepperEl) {
            stepperEl.querySelectorAll('.eco-medida-stepper__btn').forEach(function (btn) {
                var sIdx = parseInt(btn.dataset.targetSlide, 10);
                btn.classList.toggle('is-active', activeIdx === sIdx);
                btn.classList.toggle('is-done', activeIdx > sIdx);
            });
        }

        if (stepPill) {
            if (activeIdx >= 1 && activeIdx <= 4) {
                stepPill.textContent = 'Paso ' + activeIdx + ' de 4';
            } else if (activeIdx > 4) {
                stepPill.textContent = 'Completado';
            } else {
                stepPill.textContent = 'Paso 1 de 4';
            }
        }
    }

    // 6. Live Sticky Configuration Summary Sync + Dynamic Studio Stage
    function setSummaryField(key, text, isFilled) {
        var row = document.querySelector('[data-summary-row="' + key + '"]');
        var valEl = document.querySelector('[data-summary-val="' + key + '"]');
        if (valEl) {
            valEl.textContent = text;
        }
        if (row) {
            row.classList.toggle('is-filled', !!isFilled);
        }
    }

    function syncLiveSummary() {
        var voltage = form.querySelector('input[name="voltage"]:checked');
        var amperage = form.querySelector('input[name="amperage"]:checked');
        var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
        var motors = form.querySelector('input[name="cantidad-motores"]:checked');
        var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
        var charge = form.querySelector('input[name="conector-de-carga"]:checked');
        var distSpan = form.querySelector('.eco-distance-for-slider');

        setSummaryField('voltage', voltage ? voltage.value : 'Pendiente', !!voltage);
        setSummaryField('amperage', amperage ? amperage.value : 'Pendiente', !!amperage);

        var hasElec = !!(voltage && amperage);
        var distText = hasElec && distSpan ? distSpan.textContent.trim().replace(/km$/i, ' km') : '—';
        setSummaryField('autonomy', distText, hasElec);

        var locVal = location ? location.value : 'Externa';
        setSummaryField('location', locVal, !!location);

        var dimRow = document.querySelector('[data-summary-row="dimensions"]');
        if (dimRow) {
            var isInternal = locVal === 'Interna';
            dimRow.hidden = !isInternal;
            if (isInternal) {
                var h = (document.getElementById('alto-bateria') || {}).value || '';
                var w = (document.getElementById('ancho-bateria') || {}).value || '';
                var l = (document.getElementById('largo-bateria') || {}).value || '';
                var hasDims = !!(h && w && l);
                setSummaryField('dimensions', hasDims ? h + ' × ' + w + ' × ' + l + ' cm' : 'Pendiente', hasDims);
            }
        }

        setSummaryField('motors', motors ? motors.value : 'Pendiente', !!motors);

        var modelRow = document.querySelector('[data-summary-row="model"]');
        var modelVal = ((document.getElementById('modelo-patinete') || {}).value || '').trim();
        if (modelRow) {
            modelRow.hidden = !modelVal;
            if (modelVal) {
                setSummaryField('model', modelVal, true);
            }
        }

        var connText = 'Pendiente';
        var connFilled = false;
        if (connector) {
            if (connector.value === 'OTROS') {
                var customVal = ((document.getElementById('text-input-conector') || {}).value || '').trim();
                connText = customVal || 'Otro conector';
            } else {
                connText = connector.value;
            }
            connFilled = true;
        }
        setSummaryField('connector', connText, connFilled);

        var chargeText = charge ? formatChargeLabel(charge.value) : 'Pendiente';
        setSummaryField('charge', chargeText, !!charge);

        var step4Charge = form.querySelector('#sab-step-4 .final-check-conector-de-carga p');
        if (step4Charge && charge && step4Charge.textContent.indexOf('conector-de-carga-') === 0) {
            step4Charge.textContent = formatChargeLabel(charge.value);
        }

        var dynPrice = document.getElementById('dynamic-price-display');
        var livePrice = document.getElementById('eco-medida-live-price');
        var liveNote = document.getElementById('eco-medida-live-price-note');
        if (dynPrice && livePrice) {
            var rawText = (dynPrice.textContent || '').trim();
            var isPlaceholder =
                rawText === '' ||
                rawText.indexOf('Desde') === 0 ||
                /^\$?0([.,]00)?$/.test(rawText);

            if (dynPrice.classList.contains('is-placeholder') !== isPlaceholder) {
                dynPrice.classList.toggle('is-placeholder', isPlaceholder);
            }

            if (isPlaceholder) {
                var baseP = livePrice.dataset.basePrice || '50,20 €';
                livePrice.textContent = 'Desde ' + baseP;
                livePrice.classList.add('is-placeholder');
                if (liveNote) {
                    liveNote.textContent = 'Selecciona voltaje y amperaje para calcular el importe exacto · IVA incl.';
                }
            } else {
                livePrice.textContent = rawText;
                livePrice.classList.remove('is-placeholder');
                if (liveNote) {
                    liveNote.textContent = 'Precio calculado para tu configuración · IVA incluido';
                }
            }
        }

        syncDynamicStudioStage();
        syncStep4EngineeringPanel();
    }

    // 7. Swiper Instance Hardening & Smooth Scroll Lock
    var initialJumpDone = false;
    function scrollToConfiguratorSmooth() {
        var target = document.getElementById('eco-medida-configurador');
        if (!target) return;
        var y = target.getBoundingClientRect().top + window.scrollY - 88;
        if (y < 0) y = 0;
        window.scrollTo({ top: y, behavior: 'smooth' });
    }

    function bindSwiperHooks() {
        var swiperEl = form.querySelector('.swiper-sab-batery');
        if (!swiperEl) return;

        var attachToInstance = function (sw) {
            if (!sw || sw._ecoMedidaBound) return;
            sw._ecoMedidaBound = true;

            // CRITICAL FIX: Disable Swiper's click-swallowing on pointer jitter inside slides
            if (sw.params) {
                sw.params.preventClicks = false;
                sw.params.preventClicksPropagation = false;
                sw.params.touchStartPreventDefault = false;
                sw.params.simulateTouch = false;
                sw.params.noSwiping = true;
            }
            sw.allowTouchMove = false;
            sw.allowClick = true;

            swiperEl.scrollLeft = 0;

            if (sw.activeIndex === 0 && typeof sw.slideTo === 'function') {
                sw.slideTo(1, 0, false);
                window.scrollTo(0, 0);
            }
            if (typeof sw.update === 'function') {
                sw.update();
            }
            if (typeof sw.updateAutoHeight === 'function') {
                sw.updateAutoHeight(0);
            }
            initialJumpDone = true;
            syncStepperState();
            syncDynamicStudioStage();

            sw.on('touchStart', function () {
                sw.allowClick = true;
            });
            sw.on('touchMove', function () {
                sw.allowClick = true;
            });

            sw.on('slideChange', function () {
                swiperEl.scrollLeft = 0;
                if (sw.activeIndex === 0 && initialJumpDone) {
                    sw.slideTo(1, 0, false);
                    return;
                }
                if (sw.activeIndex === 2) {
                    userTouchedLocation = true;
                }
                syncStepperState();
                syncLiveSummary();
                if (initialJumpDone) {
                    setTimeout(scrollToConfiguratorSmooth, 45);
                }
            });
            sw.on('slideChangeTransitionEnd', function () {
                swiperEl.scrollLeft = 0;
                syncStepperState();
                syncLiveSummary();
                if (typeof sw.updateAutoHeight === 'function') {
                    sw.updateAutoHeight(200);
                }
            });

            var resetBtn = document.getElementById('reset-form-button');
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    userTouchedLocation = false;
                    lastVisualIntent = 'electrical';
                    lastElecAxis = 'voltage';
                    setTimeout(function () {
                        sw.slideTo(1, 0, false);
                        syncStepperState();
                        syncLiveSummary();
                    }, 30);
                });
            }
        };

        if (swiperEl.swiper) {
            attachToInstance(swiperEl.swiper);
        } else {
            var tries = 0;
            var timer = setInterval(function () {
                tries++;
                if (swiperEl.swiper) {
                    attachToInstance(swiperEl.swiper);
                    clearInterval(timer);
                } else if (tries > 25) {
                    clearInterval(timer);
                }
            }, 100);
        }

        var wrapper = swiperEl.querySelector('.swiper-wrapper');
        if (wrapper && window.MutationObserver) {
            new MutationObserver(function (mutations) {
                var slideChanged = mutations.some(function (m) {
                    return m.target && m.target.classList && m.target.classList.contains('swiper-slide');
                });
                if (!slideChanged) return;
                syncStepperState();
                syncLiveSummary();
            }).observe(wrapper, { attributes: true, subtree: true, attributeFilter: ['class'] });
        }
    }

    var priceNode = document.getElementById('dynamic-price-display');
    if (priceNode && window.MutationObserver) {
        new MutationObserver(function () {
            syncLiveSummary();
        }).observe(priceNode, { childList: true, characterData: true, subtree: true });
    }

    form.addEventListener('change', function (e) {
        var nm = e.target && e.target.name ? e.target.name : '';
        if (nm === 'ubicacion-de-bateria' || nm === 'alto-bateria' || nm === 'ancho-bateria' || nm === 'largo-bateria') {
            userTouchedLocation = true;
            lastVisualIntent = 'location';
        } else if (nm === 'voltage') {
            lastVisualIntent = 'electrical';
            lastElecAxis = 'voltage';
        } else if (nm === 'amperage' || nm === 'sab-distance-range') {
            lastVisualIntent = 'electrical';
            lastElecAxis = 'amperage';
        }
        syncRangeTrack();
        setTimeout(syncLiveSummary, 20);
    });

    form.addEventListener('input', function (e) {
        var id = e.target && e.target.id ? e.target.id : '';
        if (id === 'alto-bateria' || id === 'ancho-bateria' || id === 'largo-bateria') {
            userTouchedLocation = true;
            lastVisualIntent = 'location';
        } else if (id === 'sab-distance-range') {
            lastVisualIntent = 'electrical';
            lastElecAxis = 'amperage';
        }
        syncRangeTrack();
        syncLiveSummary();
    });

    var submitBtn = document.getElementById('sab-submit-button');
    if (submitBtn && window.MutationObserver) {
        new MutationObserver(function () {
            submitBtn.querySelectorAll('iconify-icon').forEach(function (ic) {
                ic.remove();
            });
        }).observe(submitBtn, { childList: true });
    }

    sanitizeAndHardenClickability();
    polishFormCopyAndCaptions();
    buildStep4EngineeringPanel();
    buildUnifiedStepper();
    syncRangeTrack();
    syncStepperState();
    syncLiveSummary();
    bindSwiperHooks();
})();
