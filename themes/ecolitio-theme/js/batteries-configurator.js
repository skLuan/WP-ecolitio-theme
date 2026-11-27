/**
 * EcoLitio Standard Batteries Archive & 4-Step Visual Configurator
 *
 * Consumes localized window.ecoBatteriesConfig from inc/public-standard-batteries.php:
 *  A) /categoria-producto/baterias/ -> Minimalist header, interactive voltage filter,
 *     voltage badges, micro-specs & ascending card order (24V -> 60V -> A medida).
 *  B) Standard Battery PDP (24V–60V) -> 4-step visual configurator synced 2-way with
 *     WooCommerce variations & Product Add-Ons (Bolsa / Cable), live total summary bar,
 *     and live top price sync on desktop & mobile.
 *
 * @package Ecolitio
 * @since   1.1.0
 */
(function () {
    'use strict';

    function fmtEUR(num) {
        if (isNaN(num)) return '';
        return '€' + num.toFixed(2).replace('.', ',');
    }

    function parseOptFee(opt) {
        if (!opt || !opt.value) return 0;
        var dp = opt.getAttribute('data-price');
        if (dp && !isNaN(parseFloat(dp))) return parseFloat(dp);
        var m = opt.textContent.match(/\+\s*€?\s*([\d.,]+)/);
        if (m) return parseFloat(m[1].replace('.', '').replace(',', '.')) || 0;
        return 0;
    }

    function initBatteriesArchive(cfg) {
        var archiveWrap =
            document.querySelector('.elementor-2481 .elementor-element-57e07be > .e-con-inner') ||
            document.querySelector('.elementor-2481 .elementor-element-57e07be');
        var titleWidget = document.querySelector('.elementor-2481 .elementor-element-3076e35');
        var loopGrid = document.querySelector('.elementor-2481 .elementor-element-9f02267');

        if (!archiveWrap || !loopGrid || document.querySelector('.eco-bat-arch-header')) return;
        if (titleWidget) titleWidget.style.display = 'none';

        var hdr = document.createElement('div');
        hdr.className = 'eco-bat-arch-header';
        hdr.innerHTML =
            '<div class="eco-bat-arch-header__top">' +
                '<div>' +
                    '<p class="eco-bat-arch-kicker">CATÁLOGO DE BATERÍAS</p>' +
                    '<h1 class="eco-bat-arch-title">Baterías de litio</h1>' +
                    '<p class="eco-bat-arch-lead">Packs ensamblados en España con celdas originales LG 21700 y BMS Daly inteligente. Selecciona tu voltaje o diseña una batería a medida.</p>' +
                '</div>' +
                '<a href="' + cfg.customUrl + '" class="eco-bat-arch-custom-cta">Configurar a medida &rarr;</a>' +
            '</div>' +
            '<div class="eco-bat-arch-specs">' +
                '<div><strong>Celdas LG 21700</strong><span>Alta densidad y entrega estable</span></div>' +
                '<div><strong>BMS Daly inteligente</strong><span>Balanceo y protección térmica</span></div>' +
                '<div><strong>4,8 Ah hasta 38,4 Ah</strong><span>Bolsa protectora y cableado opcional</span></div>' +
            '</div>' +
            '<div class="eco-bat-filter-bar" role="tablist" aria-label="Filtrar por voltaje">' +
                '<button type="button" class="eco-bat-filter-btn is-active" data-volt="ALL">Todas</button>' +
                '<button type="button" class="eco-bat-filter-btn" data-volt="24V">24V</button>' +
                '<button type="button" class="eco-bat-filter-btn" data-volt="36V">36V</button>' +
                '<button type="button" class="eco-bat-filter-btn" data-volt="48V">48V</button>' +
                '<button type="button" class="eco-bat-filter-btn" data-volt="52V">52V</button>' +
                '<button type="button" class="eco-bat-filter-btn" data-volt="60V">60V</button>' +
                '<button type="button" class="eco-bat-filter-btn" data-volt="MEDIDA">A medida</button>' +
            '</div>';

        loopGrid.parentNode.insertBefore(hdr, loopGrid);

        var items = loopGrid.querySelectorAll('.e-loop-item');
        items.forEach(function (item) {
            var titleEl = item.querySelector('.elementor-element-b8c190b .elementor-heading-title');
            var titleTxt = titleEl ? titleEl.textContent.trim() : '';
            var voltMatch = titleTxt.match(/\b(12|24|36|48|52|60|72)\s*V\b/i);
            var isCustom = /medida/i.test(titleTxt) || item.classList.contains('post-4616');
            var voltTag = isCustom ? 'A MEDIDA' : (voltMatch ? voltMatch[1] + 'V' : '');
            item.dataset.ecoVolt = isCustom ? 'MEDIDA' : (voltMatch ? voltMatch[1] + 'V' : 'OTHER');

            var card = item.querySelector('.elementor-element-66b5993');
            if (card && voltTag && !card.querySelector('.eco-card-volt-badge')) {
                var badge = document.createElement('span');
                badge.className = 'eco-card-volt-badge' + (isCustom ? ' is-custom' : '');
                badge.textContent = voltTag;
                card.appendChild(badge);
                if (isCustom) card.classList.add('eco-card-is-custom');
            }

            var priceEl = item.querySelector('.elementor-element-eco9prc, .eco-card-price, .elementor-widget-woocommerce-product-price');
            if (priceEl && priceEl.parentNode && !item.querySelector('.eco-card-micro-spec')) {
                var spec = document.createElement('p');
                spec.className = 'eco-card-micro-spec';
                spec.textContent = isCustom
                    ? '12V – 72V · Medidas y conectores a medida'
                    : '4,8Ah – 38,4Ah · Celdas LG 21700 · BMS Daly';
                priceEl.parentNode.insertBefore(spec, priceEl);
            }
        });

        var orderRank = { '24V': 1, '36V': 2, '48V': 3, '52V': 4, '60V': 5, 'MEDIDA': 6 };
        var loopContainer = loopGrid.querySelector('.elementor-loop-container');
        if (loopContainer && items.length > 1) {
            Array.from(items)
                .sort(function (a, b) {
                    return (orderRank[a.dataset.ecoVolt] || 99) - (orderRank[b.dataset.ecoVolt] || 99);
                })
                .forEach(function (el) {
                    loopContainer.appendChild(el);
                });
        }

        hdr.querySelectorAll('.eco-bat-filter-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.dataset.volt;
                hdr.querySelectorAll('.eco-bat-filter-btn').forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
                items.forEach(function (item) {
                    var match = target === 'ALL' || item.dataset.ecoVolt === target;
                    item.style.display = match ? '' : 'none';
                });
            });
        });

        if (!document.querySelector('.eco-bat-arch-footer-cta')) {
            var foot = document.createElement('div');
            foot.className = 'eco-bat-arch-footer-cta';
            foot.innerHTML =
                '<div class="eco-bat-arch-footer-cta__copy">' +
                    '<h3>¿Necesitas dimensiones exactas o un voltaje especial?</h3>' +
                    '<p>Fabricamos tu pack desde 12V hasta 72V adaptado al hueco y conectores de tu vehículo, o reparamos tu batería actual con diagnóstico gratuito.</p>' +
                '</div>' +
                '<div class="eco-bat-arch-footer-cta__actions">' +
                    '<a href="' + cfg.customUrl + '" class="eco-min-btn eco-min-btn--primary">Configurar a medida</a>' +
                    '<a href="' + cfg.repairUrl + '" class="eco-min-btn eco-min-btn--outline">Reparar batería</a>' +
                '</div>';
            loopGrid.parentNode.appendChild(foot);
        }
    }

    function initStandardBatteryPdp(cfg) {
        var curPid = parseInt(cfg.curPid, 10) || 0;
        var stdBats = cfg.stdBats || {};
        var curVolt = stdBats[curPid] ? stdBats[curPid].volt : '';

        var mediaCard = document.querySelector('.elementor-2553 .eco-pdp-media-card');
        var galleryWidget = mediaCard ? mediaCard.querySelector('.elementor-element-69deb91') : null;
        if (mediaCard && galleryWidget && !mediaCard.querySelector('.eco-pdp-media-specs')) {
            var mSpecs = document.createElement('div');
            mSpecs.className = 'eco-pdp-media-specs';
            mSpecs.innerHTML =
                '<div><strong>Celdas LG 21700</strong><span>Grado EV certificadas</span></div>' +
                '<div><strong>BMS Daly</strong><span>Protección inteligente</span></div>' +
                '<div><strong>España</strong><span>Ensamblaje propio</span></div>';
            galleryWidget.insertAdjacentElement('afterend', mSpecs);
        }

        document.querySelectorAll('.elementor-2553 form.variations_form').forEach(function (form) {
            if (form.dataset.ecoEnhanced === '1') return;
            form.dataset.ecoEnhanced = '1';

            var rawVars = [];
            try {
                rawVars = JSON.parse(form.getAttribute('data-product_variations') || '[]');
            } catch (e) {}

            var ampSelect = form.querySelector('select[name="attribute_amperios"]');
            if (!ampSelect) return;

            var varMap = {};
            rawVars.forEach(function (v) {
                var key = v.attributes && v.attributes.attribute_amperios ? v.attributes.attribute_amperios : '';
                if (key) varMap[key] = v;
            });

            // Step 1: Voltage quick-switcher
            var voltNav = document.createElement('div');
            voltNav.className = 'eco-cfg-block';
            var voltLinksHtml =
                Object.keys(stdBats)
                    .map(function (idStr) {
                        var info = stdBats[idStr];
                        var active = parseInt(idStr, 10) === curPid;
                        return '<a href="' + info.url + '" class="eco-cfg-volt-pill' + (active ? ' is-active' : '') + '">' + info.volt + '</a>';
                    })
                    .join('') +
                '<a href="' + cfg.customUrl + '" class="eco-cfg-volt-pill eco-cfg-volt-pill--custom">A medida &rarr;</a>';
            voltNav.innerHTML =
                '<div class="eco-cfg-label-row"><span class="eco-cfg-label">1. Voltaje nominal</span><span class="eco-cfg-sub">' + curVolt + ' seleccionado</span></div>' +
                '<div class="eco-cfg-volt-row">' + voltLinksHtml + '</div>';

            var variationsWrap = form.querySelector('.variations');
            if (variationsWrap) {
                variationsWrap.parentNode.insertBefore(voltNav, variationsWrap);
            }

            // Step 2: Capacity (Amperios) cards synced 2-way with WooCommerce <select>
            var capBlock = document.createElement('div');
            capBlock.className = 'eco-cfg-block eco-cfg-cap-block';
            capBlock.innerHTML =
                '<div class="eco-cfg-label-row"><span class="eco-cfg-label">2. Capacidad (Amperios)</span><span class="eco-cfg-sub eco-cfg-cap-hint">Elige una capacidad</span></div>' +
                '<div class="eco-cfg-cap-grid"></div>';
            var capGrid = capBlock.querySelector('.eco-cfg-cap-grid');
            var capHint = capBlock.querySelector('.eco-cfg-cap-hint');

            var capButtons = [];
            Array.from(ampSelect.options).forEach(function (opt) {
                if (!opt.value) return;
                var vInfo = varMap[opt.value];
                var priceHtml = '';
                if (vInfo) {
                    var pNow = parseFloat(vInfo.display_price);
                    var pReg = parseFloat(vInfo.display_regular_price);
                    if (!isNaN(pReg) && !isNaN(pNow) && pNow < pReg) {
                        priceHtml = '<span class="eco-cap-price-wrap"><del>' + fmtEUR(pReg) + '</del><ins>' + fmtEUR(pNow) + '</ins></span>';
                    } else if (!isNaN(pNow)) {
                        priceHtml = '<span class="eco-cap-price">' + fmtEUR(pNow) + '</span>';
                    }
                }
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'eco-cfg-cap-btn';
                btn.dataset.val = opt.value;
                btn.innerHTML = '<span class="eco-cap-val">' + opt.textContent.trim() + '</span>' + priceHtml;
                btn.addEventListener('click', function () {
                    ampSelect.value = opt.value;
                    if (window.jQuery) {
                        window.jQuery(ampSelect).trigger('change');
                    } else {
                        ampSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    syncUI();
                });
                capGrid.appendChild(btn);
                capButtons.push(btn);
            });

            if (variationsWrap) {
                variationsWrap.parentNode.insertBefore(capBlock, variationsWrap);
                variationsWrap.classList.add('eco-sr-select-host');
            }

            // Steps 3 & 4: Optional Bolsa & Cable cards synced 2-way with WC Product Add-Ons
            var addonContainers = form.querySelectorAll('.wc-pao-addon-container');
            var addonSyncers = [];
            var stepNum = 3;
            addonContainers.forEach(function (ac) {
                var sel = ac.querySelector('select.wc-pao-addon-select');
                if (!sel) return;
                var nameEl = ac.querySelector('.wc-pao-addon-name');
                var rawName = nameEl ? nameEl.textContent.trim() : 'Opción';
                var cleanTitle = /bolsa/i.test(rawName)
                    ? 'Bolsa protectora (opcional)'
                    : (/cable/i.test(rawName) ? 'Cableado adicional (opcional)' : rawName);

                var block = document.createElement('div');
                block.className = 'eco-cfg-block eco-cfg-addon-block';
                block.innerHTML =
                    '<div class="eco-cfg-label-row"><span class="eco-cfg-label">' + stepNum + '. ' + cleanTitle + '</span></div>' +
                    '<div class="eco-cfg-addon-grid"></div>';
                stepNum++;
                var grid = block.querySelector('.eco-cfg-addon-grid');
                var btns = [];

                Array.from(sel.options).forEach(function (opt) {
                    var rawTxt = opt.textContent.trim();
                    var isNone =
                        opt.value === '' ||
                        rawTxt.toLowerCase() === 'none' ||
                        rawTxt.toLowerCase() === 'ninguna' ||
                        rawTxt.toLowerCase() === 'sin seleccionar';
                    var labelMain = isNone
                        ? (/bolsa/i.test(rawName) ? 'Sin bolsa' : (/cable/i.test(rawName) ? 'Sin cable' : 'Ninguna'))
                        : rawTxt;
                    var priceSub = '';
                    var mPrice = rawTxt.match(/\(\s*\+\s*([^)]+)\)/);
                    if (!isNone && mPrice) {
                        labelMain = rawTxt.replace(mPrice[0], '').trim();
                        priceSub = '+' + mPrice[1].trim();
                    }
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'eco-cfg-addon-btn';
                    b.dataset.val = opt.value;
                    b.innerHTML =
                        '<span class="eco-addon-main">' + labelMain + '</span>' +
                        (priceSub ? '<span class="eco-addon-fee">' + priceSub + '</span>' : '<span class="eco-addon-fee is-muted">Incluido</span>');
                    b.addEventListener('click', function () {
                        sel.value = opt.value;
                        if (window.jQuery) {
                            window.jQuery(sel).trigger('change');
                        } else {
                            sel.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        syncUI();
                    });
                    grid.appendChild(b);
                    btns.push(b);
                });

                ac.parentNode.insertBefore(block, ac);
                ac.classList.add('eco-sr-select-host');

                addonSyncers.push({
                    sel: sel,
                    title: /bolsa/i.test(rawName) ? 'Bolsa' : (/cable/i.test(rawName) ? 'Cable' : rawName),
                    btns: btns,
                });
            });

            // Live total summary strip above Add-to-Cart
            var summaryEl = document.createElement('div');
            summaryEl.className = 'eco-cfg-summary';
            summaryEl.innerHTML =
                '<div class="eco-cfg-summary__left">' +
                    '<strong class="eco-cfg-sum-main">Selecciona una capacidad</strong>' +
                    '<span class="eco-cfg-sum-extras">Celdas LG 21700 · BMS Daly inteligente</span>' +
                '</div>' +
                '<div class="eco-cfg-summary__right">' +
                    '<span class="eco-cfg-sum-tag">Total estimado</span>' +
                    '<strong class="eco-cfg-sum-price">—</strong>' +
                '</div>';
            var atcWrap = form.querySelector('.woocommerce-variation-add-to-cart');
            if (atcWrap) {
                atcWrap.parentNode.insertBefore(summaryEl, atcWrap);
            }

            var qtyInput = form.querySelector('input.qty');
            var sumMain = summaryEl.querySelector('.eco-cfg-sum-main');
            var sumExtras = summaryEl.querySelector('.eco-cfg-sum-extras');
            var sumPrice = summaryEl.querySelector('.eco-cfg-sum-price');

            var topPriceEl = null;
            var anc = form.parentElement;
            while (anc && anc !== document.body) {
                var foundPrice = anc.querySelector('.elementor-widget-woocommerce-product-price .price');
                if (foundPrice) {
                    topPriceEl = foundPrice;
                    break;
                }
                anc = anc.parentElement;
            }

            function syncUI() {
                var curAmp = ampSelect.value;
                capButtons.forEach(function (b) {
                    b.classList.toggle('is-selected', b.dataset.val === curAmp);
                });
                if (curAmp) {
                    capHint.textContent = curAmp;
                    capHint.classList.add('is-active');
                } else {
                    capHint.textContent = 'Elige una capacidad';
                    capHint.classList.remove('is-active');
                }

                var extrasList = [];
                var extrasCost = 0;
                addonSyncers.forEach(function (as) {
                    var v = as.sel.value;
                    as.btns.forEach(function (b) {
                        b.classList.toggle('is-selected', b.dataset.val === v);
                    });
                    var selOpt = as.sel.options[as.sel.selectedIndex];
                    if (selOpt && selOpt.value) {
                        var fee = parseOptFee(selOpt);
                        extrasCost += fee;
                        extrasList.push(as.title + ': ' + selOpt.textContent.trim());
                    }
                });

                var vInfo = curAmp ? varMap[curAmp] : null;
                var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
                if (vInfo) {
                    var baseP = parseFloat(vInfo.display_price) || 0;
                    var regP = parseFloat(vInfo.display_regular_price) || baseP;
                    var isOnSale = regP > baseP;
                    var total = (baseP + extrasCost) * qty;
                    var regTotal = (regP + extrasCost) * qty;
                    sumMain.textContent = 'Batería ' + curVolt + ' · ' + curAmp + (qty > 1 ? ' × ' + qty : '');
                    sumExtras.textContent = extrasList.length
                        ? extrasList.join(' · ')
                        : 'Sin accesorios adicionales · Celdas LG 21700 + BMS Daly';
                    if (isOnSale) {
                        sumPrice.innerHTML = '<del class="eco-sum-del">' + fmtEUR(regTotal) + '</del> ' + fmtEUR(total);
                    } else {
                        sumPrice.textContent = fmtEUR(total);
                    }
                    summaryEl.classList.add('is-ready');

                    if (topPriceEl) {
                        if (isOnSale) {
                            topPriceEl.innerHTML =
                                '<del aria-hidden="true"><span class="woocommerce-Price-amount amount"><bdi>' + fmtEUR(regP) + '</bdi></span></del> ' +
                                '<ins><span class="woocommerce-Price-amount amount"><bdi>' + fmtEUR(baseP) + '</bdi></span></ins>';
                        } else {
                            topPriceEl.innerHTML =
                                '<span class="woocommerce-Price-amount amount"><bdi>' + fmtEUR(baseP) + '</bdi></span>';
                        }
                    }
                } else {
                    sumMain.textContent = 'Elige la capacidad en amperios';
                    sumExtras.textContent = extrasList.length
                        ? extrasList.join(' · ')
                        : 'Celdas LG 21700 · BMS Daly inteligente';
                    sumPrice.textContent = '—';
                    summaryEl.classList.remove('is-ready');
                }
            }

            ampSelect.addEventListener('change', syncUI);
            if (qtyInput) qtyInput.addEventListener('change', syncUI);
            if (qtyInput) qtyInput.addEventListener('input', syncUI);
            addonSyncers.forEach(function (as) {
                as.sel.addEventListener('change', syncUI);
            });

            if (!ampSelect.value && capButtons.length > 0) {
                capButtons[0].click();
            } else {
                syncUI();
            }
        });
    }

    function boot() {
        var cfg = window.ecoBatteriesConfig;
        if (!cfg) return;
        if (cfg.isBatArchive) initBatteriesArchive(cfg);
        if (cfg.isStdPdp) initStandardBatteryPdp(cfg);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
