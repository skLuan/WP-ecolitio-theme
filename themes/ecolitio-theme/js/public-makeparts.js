/**
 * EcoLitio Public Makeparts (/categoria-producto/makeparts/)
 *
 * Lightweight minimalist enhancements scoped strictly to `body.eco-public-makeparts`:
 *   - Reorders `.e-loop-item` cards into a curated engineering sequence.
 *   - Classifies each item by its WooCommerce category classes into 5 workshop families.
 *   - Adds a single subtle top-left family tag, docks any sale badge cleanly to top-right
 *     inside the image frame, forces eager image hydration, and powers 0ms pill filtering.
 *
 * @package Ecolitio
 * @since   1.2.2
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-makeparts')) {
        return;
    }

    var ORDER_RANK = {
        2178: 1,  // Cable Silicona Flexible AWG
        2133: 2,  // Rollo de Níquel Puro 1P
        2145: 3,  // Rollo de Níquel Inclinado 18650
        2146: 4,  // Rollo de Níquel Cuadrado 21700
        2189: 5,  // Rollo de Níquel Inclinado 21700
        2155: 6,  // Cinta Kapton 260 °C
        2169: 7,  // Papel Cebada Aislante
        2161: 8,  // Cinta Fibra de Vidrio
        2168: 9,  // Tubo Termorretráctil
        2236: 10, // Comprobador RC3563 (IR 4 hilos)
        2233: 11, // Soldadora por Puntos Heltec 12kW
        2230: 12, // Estación de Soldadura YIHUA
        2226: 13, // Probador de Capacidad 5V-120V
        2148: 14, // Estaño profesional
        2181: 15, // BMS DALY
        2152: 16, // Anillos Aislantes 21700
        2193: 17, // Anillos Aislantes 18650
        2222: 18, // Extintor Ecofire Litio
        2216: 19  // Bolsa Impermeable Wildman
    };

    function extractPid(cls) {
        var m = (cls || '').match(/\bpost-(\d+)\b/) || (cls || '').match(/\be-loop-item-(\d+)\b/);
        return m ? parseInt(m[1], 10) : 0;
    }

    function classifyItem(cls, title) {
        if (/\bproduct_cat-bms-daly\b/.test(cls) || /\bbms\b/i.test(title)) {
            return { group: 'bms-cables', tag: 'BMS' };
        }
        if (/\bproduct_cat-cables-awg\b/.test(cls) || /\bcable\b/i.test(title)) {
            return { group: 'bms-cables', tag: 'CABLEADO' };
        }
        if (/\bproduct_cat-niquel\b/.test(cls) || /n[ií]quel/i.test(title)) {
            return { group: 'niquel', tag: 'NÍQUEL' };
        }
        if (
            /\bproduct_cat-(kapton|papel-cebada|fibra-de-vidrio|termorretractil|positivos)\b/.test(cls) ||
            /(aislante|kapton|termorretr|cebada)/i.test(title)
        ) {
            return { group: 'aislamiento', tag: 'AISLAMIENTO' };
        }
        if (/\bproduct_cat-estano\b/.test(cls) || /esta[ñn]o|estaci[oó]n de soldadura/i.test(title)) {
            return { group: 'taller', tag: 'SOLDADURA' };
        }
        if (/\bproduct_cat-herramientas\b/.test(cls)) {
            return { group: 'taller', tag: 'EQUIPO' };
        }
        if (/extintor/i.test(title)) {
            return { group: 'seguridad', tag: 'SEGURIDAD' };
        }
        return { group: 'seguridad', tag: 'ACCESORIO' };
    }

    var loopContainer = document.querySelector('.elementor-2481 .elementor-element-9f02267 .elementor-loop-container');
    var items = loopContainer ? Array.prototype.slice.call(loopContainer.querySelectorAll('.e-loop-item')) : [];

    items.forEach(function (item) {
        var pid = extractPid(item.className);
        var titleEl = item.querySelector('.elementor-element-b8c190b .elementor-heading-title');
        var titleTxt = titleEl ? titleEl.textContent.trim() : '';
        var info = classifyItem(item.className || '', titleTxt);

        item.dataset.mpGroup = info.group;
        item.dataset.mpRank = String(ORDER_RANK[pid] || 99);

        var imgBox = item.querySelector('.elementor-element-9a29317');
        if (imgBox) {
            // Ensure eager image loading across all 19 cards
            imgBox.querySelectorAll('img').forEach(function (im) {
                im.loading = 'eager';
                im.removeAttribute('loading');
            });

            // Add subtle top-left family tag
            if (!imgBox.querySelector('.eco-mp-tag')) {
                var tag = document.createElement('span');
                tag.className = 'eco-mp-tag';
                tag.textContent = info.tag;
                imgBox.appendChild(tag);
            }

            // Dock any sale percentage badge inside image box top-right (eliminates extra top bar height)
            var saleBadge = item.querySelector('.eco-card-sale-badge');
            if (saleBadge && saleBadge.parentNode !== imgBox) {
                var oldHost = saleBadge.closest('.elementor-widget');
                imgBox.appendChild(saleBadge);
                if (oldHost && oldHost !== imgBox) {
                    oldHost.style.display = 'none';
                }
            }
        }
    });

    if (loopContainer && items.length > 1) {
        items
            .slice()
            .sort(function (a, b) {
                return (parseInt(a.dataset.mpRank, 10) || 99) - (parseInt(b.dataset.mpRank, 10) || 99);
            })
            .forEach(function (el) {
                loopContainer.appendChild(el);
            });
    }

    var filterBtns = Array.prototype.slice.call(document.querySelectorAll('.eco-mp-filter-btn'));
    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = btn.dataset.mpFilter || 'all';
            filterBtns.forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            items.forEach(function (item) {
                var show = target === 'all' || item.dataset.mpGroup === target;
                item.style.display = show ? '' : 'none';
            });
        });
    });
})();
