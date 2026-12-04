/**
 * EcoLitio Public Tienda (/tienda/) Interactions
 *
 * Conditionally enqueued ONLY on is_shop() for public shoppers.
 *   - Frosted sticky header elevation on scroll (`body.eco-scrolled`)
 *   - Instant sort select navigation preserving catalog anchor
 *   - Clean Spanish accessibility labels on Elementor pagination
 *
 * @package Ecolitio
 * @since   1.1.0
 */
(function () {
    'use strict';

    function boot() {
        if (!document.body.classList.contains('eco-public-tienda')) {
            return;
        }

        // 1. Frosted obsidian sticky header elevation on scroll
        var onScroll = function () {
            if (window.scrollY > 20) {
                document.body.classList.add('eco-scrolled');
            } else {
                document.body.classList.remove('eco-scrolled');
            }
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        // 2. Auto-submit sort selector cleanly preserving #eco-tienda-catalogo anchor
        var sortSelect = document.getElementById('eco-tienda-orderby');
        if (sortSelect && sortSelect.form) {
            sortSelect.addEventListener('change', function () {
                var val = sortSelect.value;
                var base = sortSelect.form.getAttribute('action') || window.location.pathname;
                var hashIdx = base.indexOf('#');
                var cleanBase = hashIdx !== -1 ? base.slice(0, hashIdx) : base;
                var hash = hashIdx !== -1 ? base.slice(hashIdx) : '#eco-tienda-catalogo';
                if (!val || val === 'menu_order') {
                    window.location.href = cleanBase + hash;
                } else {
                    var sep = cleanBase.indexOf('?') !== -1 ? '&' : '?';
                    window.location.href = cleanBase + sep + 'orderby=' + encodeURIComponent(val) + hash;
                }
            });
        }

        // 3. Clean English screen-reader "Page" prefix in Elementor pagination
        document.querySelectorAll('.elementor-2681 .elementor-pagination .screen-reader-text').forEach(function (el) {
            if (el.textContent && el.textContent.trim().toLowerCase() === 'page') {
                el.textContent = 'Página ';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
