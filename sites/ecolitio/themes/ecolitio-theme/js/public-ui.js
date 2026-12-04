/**
 * EcoLitio Public Storefront Global UI Interactions
 *
 * - On-demand header search drawer toggle (keyboard + outside-click dismiss)
 * - Clean Spanish fallback labels for WooCommerce Cart/Checkout & Product Add-Ons
 * - Mini-Cart 'Tu carrito' title header bar injection
 *
 * @package Ecolitio
 * @since   1.1.0
 */
(function () {
    'use strict';

    function initSearchDrawer() {
        var trigger = document.querySelector('.eco-search-trigger');
        var drawer = document.querySelector('.eco-search-drawer');
        var closeBtn = document.querySelector('.eco-search-close');
        if (!trigger || !drawer) return;

        function setOpen(open) {
            drawer.classList.toggle('is-open', open);
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                var inp = drawer.querySelector('input[type="search"]');
                if (inp) {
                    setTimeout(function () {
                        inp.focus();
                    }, 60);
                }
            }
        }

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            setOpen(!drawer.classList.contains('is-open'));
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setOpen(false);
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
                setOpen(false);
            }
        });

        document.addEventListener('click', function (e) {
            if (drawer.classList.contains('is-open') && !drawer.contains(e.target) && !trigger.contains(e.target)) {
                setOpen(false);
            }
        });
    }

    function fixSpanishUiLabels() {
        document.querySelectorAll('.wc-pao-addon-select option').forEach(function (opt) {
            if (opt.value === '' && opt.textContent.trim().toLowerCase() === 'none') {
                opt.textContent = 'Sin seleccionar';
            }
        });

        var couponInput = document.querySelector('input#coupon_code');
        if (couponInput && couponInput.placeholder && couponInput.placeholder.toLowerCase().indexOf('coupon') !== -1) {
            couponInput.placeholder = 'Código de cupón';
        }
    }

    function fixShipmentLabels() {
        document.querySelectorAll('.woocommerce-shipping-totals th, .woocommerce-shipping-totals td').forEach(function (el) {
            if (el.tagName === 'TH' && el.textContent.trim().toLowerCase() === 'shipment') {
                el.textContent = 'Envío';
            }
            var dataTitle = el.getAttribute('data-title');
            if (dataTitle && dataTitle.trim().toLowerCase() === 'shipment') {
                el.setAttribute('data-title', 'Envío');
            }
        });
    }

    function initMiniCartHeader() {
        var mcMain = document.querySelector('.elementor-element-eco9cart .elementor-menu-cart__main');
        var mcClose = mcMain ? mcMain.querySelector('.elementor-menu-cart__close-button') : null;
        if (mcMain && mcClose && !mcMain.querySelector('.eco-mc-header-row')) {
            var hdr = document.createElement('div');
            hdr.className = 'eco-mc-header-row';
            var title = document.createElement('span');
            title.className = 'eco-mc-title';
            title.textContent = 'Tu carrito';
            mcClose.parentNode.insertBefore(hdr, mcClose);
            hdr.appendChild(title);
            hdr.appendChild(mcClose);
        }
    }

    function boot() {
        initSearchDrawer();
        fixSpanishUiLabels();
        fixShipmentLabels();
        initMiniCartHeader();

        if (window.jQuery) {
            window.jQuery(document.body).on('updated_cart_totals updated_checkout updated_wc_div', fixShipmentLabels);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
