/**
 * EcoLitio Public Celdas PowerCycle (/categoria-producto/celdas/)
 *
 * Quiet minimalist card refinement scoped strictly to `body.eco-public-celdas`:
 *   - Adds a single subtle format tag (`18650` / `21700`) per card.
 *   - Formats concise product titles (`Samsung 48X · 4,8 Ah`) and a single clean
 *     electrical spec line (`4.800 mAh · 10 A continuos · 3,6 V`) + `/ ud.` suffix.
 *
 * @package Ecolitio
 * @since   1.2.1
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-celdas')) {
        return;
    }

    var cfg = window.ecoCeldasConfig || {};
    var cellsMap = cfg.cells || {};

    function extractProductId(el) {
        if (!el || !el.className) return 0;
        var m = el.className.match(/\bpost-(\d+)\b/) || el.className.match(/\be-loop-item-(\d+)\b/);
        return m ? parseInt(m[1], 10) : 0;
    }

    var items = document.querySelectorAll('.elementor-2481 .elementor-element-9f02267 .e-loop-item');

    items.forEach(function (item) {
        var pid = extractProductId(item);
        var spec = cellsMap[pid] || cellsMap[String(pid)];
        if (!spec) return;

        // 1. Single subtle format tag (`18650` / `21700`)
        var imgBox = item.querySelector('.elementor-element-9a29317');
        if (imgBox && spec.format && !imgBox.querySelector('.eco-celda-fmt')) {
            var fmt = document.createElement('span');
            fmt.className = 'eco-celda-fmt';
            fmt.textContent = spec.format;
            imgBox.appendChild(fmt);
        }

        // 2. Concise, easy-to-scan title
        var titleLink = item.querySelector('.elementor-element-b8c190b a');
        if (titleLink && spec.cleanName) {
            titleLink.textContent = spec.cleanName;
        }

        // 3. Single quiet technical line (no inner boxes)
        var priceWrap = item.querySelector('.elementor-element-eco9prc, .eco-card-price, .elementor-widget-woocommerce-product-price');
        if (priceWrap && priceWrap.parentNode && spec.specLine && !item.querySelector('.eco-celda-spec-line')) {
            var line = document.createElement('p');
            line.className = 'eco-celda-spec-line';
            line.textContent = spec.specLine;
            priceWrap.parentNode.insertBefore(line, priceWrap);
        }

        // 4. Subtle `/ ud.` unit tag
        var priceEl = item.querySelector('.price');
        if (priceEl && !priceEl.querySelector('.eco-celda-unit-suffix')) {
            var unitSpan = document.createElement('span');
            unitSpan.className = 'eco-celda-unit-suffix';
            unitSpan.textContent = '/ ud.';
            priceEl.appendChild(unitSpan);
        }
    });
})();
