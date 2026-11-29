/**
 * EcoLitio Public Celdas PowerCycle (/categoria-producto/celdas/)
 *
 * Progressive enhancements scoped strictly to `body.eco-public-celdas`:
 *   1. Enriches Loop Item 2484 cell cards with format/brand pills, continuous discharge
 *      indicators, 3-column electrical micro-specs, ideal-use subtitle, and `/ ud.` pricing.
 *   2. Powers instant client-side filtering & technical sorting across the cell lineup.
 *   3. Powers the interactive Pack Cell Batch Calculator (`S × P` units, Ah, Wh, max A,
 *      charge/cutoff V, exact EUR batch total, and 1-click WooCommerce batch cart URL).
 *
 * @package Ecolitio
 * @since   1.2.0
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-celdas')) {
        return;
    }

    var cfg = window.ecoCeldasConfig || {};
    var cellsMap = cfg.cells || {};
    var cartBase = cfg.cartBaseUrl || '/';

    function fmtNum(n, decimals) {
        return Number(n).toFixed(decimals).replace('.', ',');
    }

    function extractProductId(el) {
        if (!el || !el.className) return 0;
        var m = el.className.match(/\bpost-(\d+)\b/) || el.className.match(/\be-loop-item-(\d+)\b/);
        return m ? parseInt(m[1], 10) : 0;
    }

    // =========================================================================
    // 1. ENRICH CELL PRODUCT CARDS (.e-loop-item)
    // =========================================================================
    var loopGrid = document.querySelector('.elementor-2481 .elementor-element-9f02267');
    var loopContainer = loopGrid ? loopGrid.querySelector('.elementor-loop-container') : null;
    var items = loopContainer ? Array.prototype.slice.call(loopContainer.querySelectorAll('.e-loop-item')) : [];

    items.forEach(function (item) {
        var pid = extractProductId(item);
        var spec = cellsMap[pid] || cellsMap[String(pid)];
        if (!spec) return;

        item.dataset.celdaId = String(pid);
        item.dataset.format = spec.format || '';
        item.dataset.highDrain = spec.highDrain ? '1' : '0';
        item.dataset.highCap = spec.highCap ? '1' : '0';
        item.dataset.price = String(spec.price || 0);
        item.dataset.ah = String(spec.ah || 0);
        item.dataset.amp = String(spec.dischargeA || 0);
        item.dataset.rank = String(spec.rank || 99);

        // Top image pills
        var imgBox = item.querySelector('.elementor-element-9a29317');
        if (imgBox && !imgBox.querySelector('.eco-celda-card-pill')) {
            var leftPill = document.createElement('span');
            leftPill.className = 'eco-celda-card-pill eco-celda-card-pill--left';
            leftPill.textContent = spec.badgeLeft;

            var rightPill = document.createElement('span');
            rightPill.className = 'eco-celda-card-pill eco-celda-card-pill--right' + (spec.highDrain ? ' is-high-drain' : '');
            rightPill.textContent = spec.badgeRight;

            imgBox.appendChild(leftPill);
            imgBox.appendChild(rightPill);
        }

        // Normalize title dash/decimal cleanly
        var titleLink = item.querySelector('.elementor-element-b8c190b a');
        if (titleLink && spec.fullName) {
            titleLink.textContent = spec.fullName;
        }

        // 3-column electrical micro-spec strip + ideal application note
        var priceWrap = item.querySelector('.elementor-element-eco9prc, .eco-card-price, .elementor-widget-woocommerce-product-price');
        if (priceWrap && priceWrap.parentNode && !item.querySelector('.eco-celda-card-specs')) {
            var specBar = document.createElement('div');
            specBar.className = 'eco-celda-card-specs';
            specBar.innerHTML =
                '<div><strong>' + spec.ahLabel + '</strong><span>Capacidad</span></div>' +
                '<div><strong>' + spec.ampLabel + '</strong><span>Descarga</span></div>' +
                '<div><strong>' + spec.whLabel + '</strong><span>Energía</span></div>';
            priceWrap.parentNode.insertBefore(specBar, priceWrap);

            var roleP = document.createElement('p');
            roleP.className = 'eco-celda-card-role';
            roleP.textContent = spec.roleTag;
            priceWrap.parentNode.insertBefore(roleP, priceWrap);
        }

        // Unit suffix `/ ud.`
        var priceEl = item.querySelector('.price');
        if (priceEl && !priceEl.querySelector('.eco-celda-unit-suffix')) {
            var unitSpan = document.createElement('span');
            unitSpan.className = 'eco-celda-unit-suffix';
            unitSpan.textContent = '/ ud.';
            priceEl.appendChild(unitSpan);
        }

        // Action button label polish
        var actionBtn = item.querySelector('.eco-card-action-btn');
        if (actionBtn) {
            var firstSpan = actionBtn.querySelector('span');
            if (firstSpan) {
                firstSpan.textContent = 'Ver celda';
            } else {
                Array.prototype.slice.call(actionBtn.childNodes).forEach(function (n) {
                    if (n.nodeType === 3 && n.nodeValue.trim().length > 0) {
                        n.nodeValue = 'Ver celda ';
                    }
                });
            }
        }
    });

    // =========================================================================
    // 2. INSTANT FILTERING & TECHNICAL SORTING
    // =========================================================================
    var activeFilter = 'all';
    var sortSelect = document.getElementById('eco-celdas-sort-select');
    var countBadge = document.getElementById('eco-celdas-live-count');
    var filterBtns = Array.prototype.slice.call(document.querySelectorAll('.eco-celdas-filter-btn'));

    function applyFilterAndSort() {
        if (!loopContainer || !items.length) return;

        var sortMode = sortSelect ? sortSelect.value : 'rank';
        var sorted = items.slice().sort(function (a, b) {
            var pa = parseFloat(a.dataset.price) || 0;
            var pb = parseFloat(b.dataset.price) || 0;
            var aha = parseFloat(a.dataset.ah) || 0;
            var ahb = parseFloat(b.dataset.ah) || 0;
            var ampa = parseFloat(a.dataset.amp) || 0;
            var ampb = parseFloat(b.dataset.amp) || 0;
            var ra = parseInt(a.dataset.rank, 10) || 99;
            var rb = parseInt(b.dataset.rank, 10) || 99;

            if (sortMode === 'price-asc') return pa - pb;
            if (sortMode === 'price-desc') return pb - pa;
            if (sortMode === 'cap-desc') return (ahb - aha) || (pa - pb);
            if (sortMode === 'amp-desc') return (ampb - ampa) || (ahb - aha);
            return ra - rb;
        });

        var visibleCount = 0;
        sorted.forEach(function (item) {
            loopContainer.appendChild(item);
            var show = true;
            if (activeFilter === '21700') show = item.dataset.format === '21700';
            else if (activeFilter === '18650') show = item.dataset.format === '18650';
            else if (activeFilter === 'high-drain') show = item.dataset.highDrain === '1';
            else if (activeFilter === 'high-cap') show = item.dataset.highCap === '1';

            item.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        if (countBadge) {
            countBadge.textContent = visibleCount + (visibleCount === 1 ? ' referencia en stock' : ' referencias en stock');
        }
    }

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.dataset.celdaFilter || 'all';
            filterBtns.forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            applyFilterAndSort();
        });
    });

    if (sortSelect) {
        sortSelect.addEventListener('change', applyFilterAndSort);
    }

    applyFilterAndSort();

    // =========================================================================
    // 3. INTERACTIVE PACK CELL BATCH CALCULATOR
    // =========================================================================
    var cellSelect = document.getElementById('eco-calc-cell');
    var seriesWrap = document.getElementById('eco-calc-series');
    var parallelWrap = document.getElementById('eco-calc-parallel');

    function syncPackCalculator() {
        if (!cellSelect || !seriesWrap || !parallelWrap) return;

        var pid = cellSelect.value;
        var cell = cellsMap[pid] || cellsMap[parseInt(pid, 10)];
        if (!cell) return;

        var sBtn = seriesWrap.querySelector('.eco-celdas-seg__btn.is-active');
        var pBtn = parallelWrap.querySelector('.eco-celdas-seg__btn.is-active');
        var sCount = sBtn ? parseInt(sBtn.dataset.series, 10) : 10;
        var voltStr = sBtn ? sBtn.dataset.volt : '36V';
        var pCount = pBtn ? parseInt(pBtn.dataset.parallel, 10) : 4;

        var totalUnits = sCount * pCount;
        var packAh = cell.ah * pCount;
        var packWh = Math.round(sCount * 3.6 * packAh);
        var maxChargeV = sCount * 4.2;
        var cutoffV = sCount * 2.5;
        var maxContA = Math.round(cell.dischargeA * pCount);
        var totalPrice = totalUnits * cell.price;

        var elUnits = document.getElementById('eco-calc-out-units');
        var elMatrix = document.getElementById('eco-calc-out-matrix');
        var elCap = document.getElementById('eco-calc-out-cap');
        var elCharge = document.getElementById('eco-calc-out-charge');
        var elAmp = document.getElementById('eco-calc-out-amp');
        var elFmt = document.getElementById('eco-calc-out-format');
        var elUnitNote = document.getElementById('eco-calc-out-unit-note');
        var elPrice = document.getElementById('eco-calc-out-price');
        var elAddBtn = document.getElementById('eco-calc-add-btn');
        var elAddLbl = document.getElementById('eco-calc-add-label');
        var elViewBtn = document.getElementById('eco-calc-view-btn');

        if (elUnits) elUnits.textContent = totalUnits + ' celdas';
        if (elMatrix) elMatrix.textContent = 'Matriz ' + sCount + 'S' + pCount + 'P · ' + voltStr;
        if (elCap) elCap.textContent = fmtNum(packAh, 1) + ' Ah · ' + packWh + ' Wh';
        if (elCharge) elCharge.textContent = 'Carga máx. ' + fmtNum(maxChargeV, 1) + ' V · Corte ' + fmtNum(cutoffV, 1) + ' V';
        if (elAmp) elAmp.textContent = 'Hasta ' + maxContA + ' A';
        if (elFmt) elFmt.textContent = 'Formato ' + cell.format + ' · ' + cell.brand;
        if (elUnitNote) elUnitNote.textContent = totalUnits + ' uds. × ' + fmtNum(cell.price, 2) + ' € · IVA incluido';
        if (elPrice) elPrice.textContent = fmtNum(totalPrice, 2) + ' €';
        if (elAddLbl) elAddLbl.textContent = 'Añadir ' + totalUnits + ' celdas al carrito';
        if (elAddBtn) {
            var sep = cartBase.indexOf('?') === -1 ? '?' : '&';
            elAddBtn.href = cartBase + sep + 'add-to-cart=' + encodeURIComponent(cell.id) + '&quantity=' + encodeURIComponent(totalUnits);
        }
        if (elViewBtn && cell.url) {
            elViewBtn.href = cell.url;
        }
    }

    if (cellSelect) {
        cellSelect.addEventListener('change', syncPackCalculator);
    }

    [seriesWrap, parallelWrap].forEach(function (group) {
        if (!group) return;
        group.querySelectorAll('.eco-celdas-seg__btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                group.querySelectorAll('.eco-celdas-seg__btn').forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
                syncPackCalculator();
            });
        });
    });

    syncPackCalculator();

    // =========================================================================
    // 4. SMOOTH IN-PAGE ANCHOR SCROLLING
    // =========================================================================
    document.querySelectorAll('.eco-celdas-hero a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            var targetId = (link.getAttribute('href') || '').slice(1);
            var targetEl = targetId ? document.getElementById(targetId) : null;
            if (!targetEl) return;
            e.preventDefault();
            var top = targetEl.getBoundingClientRect().top + window.scrollY - 84;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        });
    });
})();
