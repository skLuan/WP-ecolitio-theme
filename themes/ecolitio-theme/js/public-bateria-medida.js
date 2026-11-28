/**
 * EcoLitio Public Batería a Medida (/producto/bateria-medida/)
 *
 * Non-destructive UX layer layered over the existing Vite formController & Swiper:
 *   - Adds sticky header scroll state (`eco-scrolled`).
 *   - Strips conflicting Tailwind v4 `@layer utilities` !important classes, legacy inline hover handlers,
 *     and decorative iconify badges (pure typographic headings without step icons/emojis).
 *   - Starts directly on Paso 1 (Especificaciones Eléctricas) so users configure immediately.
 *   - Injects a unified interactive 4-step rail synced with Swiper active slide.
 *   - Drives the Dynamic Studio Stage (dual-layer crossfade between Compact, Medium, High-Capacity,
 *     Internal Deck, and External Hard-Shell studio photographs + real-time Connector Preview Dock).
 *   - Keeps the Sticky Live Configuration Ledger synced in real time on every input/price change.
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
        compact: summaryAside.dataset.mediaCompact || '',
        medium: summaryAside.dataset.mediaMedium || '',
        highcap: summaryAside.dataset.mediaHighcap || '',
        internal: summaryAside.dataset.mediaInternal || '',
        external: summaryAside.dataset.mediaExternal || ''
    } : {};
    var ASSETS_BASE = summaryAside ? (summaryAside.dataset.assetsBase || '') : '';

    // Preload studio photographs on idle for zero-latency crossfades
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
        setTimeout(preloadStudioMedia, 600);
    }

    var SERIES_MAP = {
        '12V': 3,
        '24V': 7,
        '36V': 10,
        '48V': 13,
        '52V': 14,
        '60V': 16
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

    // Track whether the user has explicitly interacted with location or stepped into Paso 2+
    var userTouchedLocation = false;
    var lastVisualIntent = 'electrical'; // 'electrical' | 'location'

    // Dual-layer zero-flicker crossfade controller
    var currentStageUrl = STUDIO_MEDIA.medium || '';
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

    // Compute pack size tier & cell matrix label from selected Voltage and Amperage
    function computeElectricalProfile(voltStr, ampStr) {
        var vNum = voltStr ? parseFloat(voltStr) : 0;
        var aNum = ampStr ? parseFloat(ampStr.replace(',', '.')) : 0;

        if (!vNum && !aNum) {
            return {
                tier: 'medium',
                caption: 'Pack a medida · Celdas LG 21700'
            };
        }

        if (vNum && !aNum) {
            var vTier = vNum <= 24 ? 'compact' : (vNum <= 48 ? 'medium' : 'highcap');
            var vLabel = vTier === 'compact' ? 'Formato compacto' : (vTier === 'medium' ? 'Formato estándar' : 'Alta capacidad');
            return {
                tier: vTier,
                caption: vLabel + ' · ' + voltStr
            };
        }

        if (!vNum && aNum) {
            var aTier = aNum <= 10 ? 'compact' : (aNum <= 20 ? 'medium' : 'highcap');
            var aLabel = aTier === 'compact' ? 'Formato compacto' : (aTier === 'medium' ? 'Formato estándar' : 'Alta capacidad');
            return {
                tier: aTier,
                caption: aLabel + ' · ' + ampStr
            };
        }

        var sCount = SERIES_MAP[voltStr] || Math.max(3, Math.round(vNum / 3.6));
        var pCount = Math.max(1, Math.round(aNum / 5));
        var totalCells = sCount * pCount;
        var wh = Math.round(vNum * aNum);

        var tier = 'medium';
        var tierName = 'Pack estándar';
        if (totalCells <= 20) {
            tier = 'compact';
            tierName = 'Pack compacto';
        } else if (totalCells > 52) {
            tier = 'highcap';
            tierName = 'Alta capacidad';
        }

        return {
            tier: tier,
            caption: tierName + ' · ' + sCount + 'S' + pCount + 'P (' + totalCells + ' celdas · ' + wh + ' Wh)'
        };
    }

    // Update dynamic studio stage photo, caption & real-time connector preview dock
    function syncDynamicStudioStage() {
        var activeSlide = getActiveSlideIndex();
        var voltage = form.querySelector('input[name="voltage"]:checked');
        var amperage = form.querySelector('input[name="amperage"]:checked');
        var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
        var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
        var charge = form.querySelector('input[name="conector-de-carga"]:checked');

        var voltVal = voltage ? voltage.value : '';
        var ampVal = amperage ? amperage.value : '';
        var locVal = location ? location.value : 'Externa';
        var elec = computeElectricalProfile(voltVal, ampVal);

        var targetKey = elec.tier;
        var captionText = elec.caption;

        // Show physical mounting visual when on Paso 2, OR when user explicitly toggled Interna/Externa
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

        var nextImgUrl = STUDIO_MEDIA[targetKey] || STUDIO_MEDIA.medium;
        crossfadeStudioImage(nextImgUrl, captionText);

        var captionEl = document.getElementById('eco-medida-stage-caption');
        if (captionEl) {
            captionEl.textContent = captionText;
        }

        // Real-time Connector Preview Dock (shows miniature connector photos once chosen)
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

    // 2. Strip conflicting Tailwind v4 `@layer utilities` !important classes, decorative icons & inline handlers
    function sanitizeLegacyTailwindAndPills() {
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

        var step5Title = form.querySelector('#sab-step-5 h2, #sab-step-5 h3');
        if (step5Title && step5Title.textContent.indexOf('Gracias!') !== -1) {
            step5Title.textContent = 'Configuración añadida al carrito';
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
        { slide: 4, num: '04', label: 'Resumen', pill: 'Paso 4 de 4' }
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

            dynPrice.classList.toggle('is-placeholder', isPlaceholder);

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
    }

    // 7. Smooth scroll lock to configurator top on user step transitions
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
            new MutationObserver(function () {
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
        } else if (nm === 'voltage' || nm === 'amperage' || nm === 'sab-distance-range') {
            lastVisualIntent = 'electrical';
        }
        syncRangeTrack();
        setTimeout(syncLiveSummary, 30);
    });

    form.addEventListener('input', function (e) {
        var id = e.target && e.target.id ? e.target.id : '';
        if (id === 'alto-bateria' || id === 'ancho-bateria' || id === 'largo-bateria') {
            userTouchedLocation = true;
            lastVisualIntent = 'location';
        } else if (id === 'sab-distance-range') {
            lastVisualIntent = 'electrical';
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

    sanitizeLegacyTailwindAndPills();
    polishFormCopyAndCaptions();
    buildUnifiedStepper();
    syncRangeTrack();
    syncStepperState();
    syncLiveSummary();
    bindSwiperHooks();
})();
