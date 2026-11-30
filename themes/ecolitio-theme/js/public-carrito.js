/**
 * EcoLitio Public Shopping Cart Interactions (/carrito/)
 *
 * Enhances WooCommerce + Elementor Cart on `body.eco-public-cart`:
 *   1. Tactile `−` / `+` quantity steppers with debounced auto-update.
 *   2. Mobile unit-price hint (`X,XX € / ud.`) when item quantity > 1.
 *   3. Clear coupon helper label ("¿Tienes un código promocional?").
 *   4. Whole-card click support & active highlight on shipping options.
 *   5. Collapses empty Stripe Express Checkout wrapper when no wallet is active.
 *   6. Re-hydrates cleanly after every WooCommerce AJAX cart/totals refresh.
 *
 * @package Ecolitio
 * @since   1.3.2
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-cart')) {
        return;
    }

    var qtyTimer = null;

    function triggerCartUpdate(input) {
        var form = input ? input.closest('form.woocommerce-cart-form') : null;
        if (form) {
            var updateBtn = form.querySelector('button[name="update_cart"]');
            if (updateBtn) {
                updateBtn.disabled = false;
                updateBtn.removeAttribute('disabled');
            }
        }

        if (qtyTimer) {
            clearTimeout(qtyTimer);
        }

        qtyTimer = setTimeout(function () {
            if (window.jQuery) {
                window.jQuery(input).trigger('change');
                setTimeout(function () {
                    var formEl = document.querySelector('form.woocommerce-cart-form');
                    if (formEl && !formEl.classList.contains('processing') && !formEl.querySelector('.blockOverlay')) {
                        var $btn = window.jQuery('form.woocommerce-cart-form button[name="update_cart"]');
                        if ($btn.length) {
                            $btn.prop('disabled', false).trigger('click');
                        }
                    }
                }, 80);
            } else {
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }, 280);
    }

    function enhanceQuantitySteppers() {
        var wrappers = document.querySelectorAll('.woocommerce-cart-form td.product-quantity .quantity');
        wrappers.forEach(function (wrap) {
            var input = wrap.querySelector('input.qty');
            if (!input) return;

            var minVal = parseFloat(input.getAttribute('min'));
            if (isNaN(minVal) || minVal < 1) {
                minVal = 1;
            }
            var maxAttr = input.getAttribute('max');
            var maxVal = maxAttr && maxAttr !== '' ? parseFloat(maxAttr) : Infinity;
            var stepVal = parseFloat(input.getAttribute('step')) || 1;

            var minusBtn = wrap.querySelector('.eco-qty-btn--minus');
            var plusBtn = wrap.querySelector('.eco-qty-btn--plus');

            if (!minusBtn) {
                minusBtn = document.createElement('button');
                minusBtn.type = 'button';
                minusBtn.className = 'eco-qty-btn eco-qty-btn--minus';
                minusBtn.setAttribute('aria-label', 'Reducir cantidad');
                minusBtn.textContent = '−';
                wrap.insertBefore(minusBtn, input);

                plusBtn = document.createElement('button');
                plusBtn.type = 'button';
                plusBtn.className = 'eco-qty-btn eco-qty-btn--plus';
                plusBtn.setAttribute('aria-label', 'Aumentar cantidad');
                plusBtn.textContent = '+';
                wrap.appendChild(plusBtn);

                minusBtn.addEventListener('click', function () {
                    var cur = parseFloat(input.value) || 1;
                    var next = Math.max(minVal, cur - stepVal);
                    if (next !== cur) {
                        input.value = String(next);
                        syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
                        triggerCartUpdate(input);
                    }
                });

                plusBtn.addEventListener('click', function () {
                    var cur = parseFloat(input.value) || 1;
                    var next = Math.min(maxVal, cur + stepVal);
                    if (next !== cur) {
                        input.value = String(next);
                        syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
                        triggerCartUpdate(input);
                    }
                });

                input.addEventListener('input', function () {
                    syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
                });
            }

            syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
        });
    }

    function syncStepperState(input, minusBtn, plusBtn, minVal, maxVal) {
        var cur = parseFloat(input.value) || 1;
        if (minusBtn) {
            minusBtn.disabled = cur <= minVal;
        }
        if (plusBtn) {
            plusBtn.disabled = isFinite(maxVal) && cur >= maxVal;
        }
    }

    function enhanceMobileUnitHints() {
        var rows = document.querySelectorAll('.woocommerce-cart-form tr.cart_item');
        rows.forEach(function (row) {
            var qtyInput = row.querySelector('input.qty');
            var priceCell = row.querySelector('td.product-price .woocommerce-Price-amount');
            var subCell = row.querySelector('td.product-subtotal');
            if (!qtyInput || !priceCell || !subCell) return;

            var existing = subCell.querySelector('.eco-cart-mob-unit-hint');
            var qty = parseFloat(qtyInput.value) || 1;

            if (qty > 1) {
                var unitTxt = priceCell.textContent.trim() + ' / ud.';
                if (!existing) {
                    existing = document.createElement('span');
                    existing.className = 'eco-cart-mob-unit-hint';
                    subCell.appendChild(existing);
                }
                existing.textContent = unitTxt;
            } else if (existing) {
                existing.remove();
            }
        });
    }

    function enhanceCouponBar() {
        var couponSec = document.querySelector('.elementor-2115 .coupon.e-cart-section');
        if (!couponSec) return;

        if (!couponSec.querySelector('.eco-coupon-label')) {
            var lbl = document.createElement('p');
            lbl.className = 'eco-coupon-label';
            lbl.textContent = '¿Tienes un código promocional?';
            couponSec.insertBefore(lbl, couponSec.firstChild);
        }

        var inp = couponSec.querySelector('input#coupon_code');
        if (inp) {
            inp.placeholder = 'Escribe tu código';
        }

        var btn = couponSec.querySelector('button[name="apply_coupon"]');
        if (btn && btn.textContent.trim().toLowerCase() === 'aplicar cupón') {
            btn.textContent = 'Aplicar';
        }
    }

    function enhanceShippingCards() {
        var items = document.querySelectorAll('ul#shipping_method li');
        items.forEach(function (li) {
            var radio = li.querySelector('input[type="radio"].shipping_method');
            if (!radio) return;

            li.classList.toggle('is-selected', !!radio.checked);

            if (!li.dataset.ecoBound) {
                li.dataset.ecoBound = '1';
                li.addEventListener('click', function (e) {
                    if (e.target === radio || e.target.closest('label')) {
                        return;
                    }
                    if (!radio.checked) {
                        radio.checked = true;
                        if (window.jQuery) {
                            window.jQuery(radio).trigger('change');
                        } else {
                            radio.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }
                });
            }
        });
    }

    function cleanEmptyExpressCheckout() {
        var express = document.getElementById('wc-stripe-express-checkout-element');
        if (!express) return;

        setTimeout(function () {
            var frames = express.querySelectorAll('iframe');
            var anyVisible = false;
            frames.forEach(function (fr) {
                var r = fr.getBoundingClientRect();
                var st = window.getComputedStyle(fr);
                var parentEl = fr.closest('.StripeElement');
                var pSt = parentEl ? window.getComputedStyle(parentEl) : null;
                if (
                    r.height > 8 &&
                    st.display !== 'none' &&
                    st.visibility !== 'hidden' &&
                    (!pSt || (pSt.display !== 'none' && pSt.visibility !== 'hidden'))
                ) {
                    anyVisible = true;
                }
            });
            if (!anyVisible && frames.length === 0) {
                express.style.display = 'none';
            }
        }, 1200);
    }

    function syncEmptyStateClass() {
        var isEmpty = !!document.querySelector('.elementor-3101') && !document.querySelector('.woocommerce-cart-form');
        document.body.classList.toggle('eco-cart-is-empty', isEmpty);

        var topbar = document.querySelector('.eco-cart-topbar');
        if (topbar) {
            topbar.hidden = isEmpty;
            var wcRoot = topbar.closest('.woocommerce');
            if (wcRoot && wcRoot.firstElementChild !== topbar) {
                wcRoot.insertBefore(topbar, wcRoot.firstElementChild);
            }
            if (!isEmpty) {
                var totalQty = 0;
                document.querySelectorAll('.woocommerce-cart-form input.qty').forEach(function (inp) {
                    totalQty += parseFloat(inp.value) || 0;
                });
                var countEl = topbar.querySelector('.eco-cart-topbar__count');
                if (countEl && totalQty > 0) {
                    countEl.textContent = totalQty === 1 ? '1 artículo' : (totalQty + ' artículos');
                }
            }
        }
    }

    function hydrateCart() {
        syncEmptyStateClass();
        enhanceQuantitySteppers();
        enhanceMobileUnitHints();
        enhanceCouponBar();
        enhanceShippingCards();
        cleanEmptyExpressCheckout();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hydrateCart);
    } else {
        hydrateCart();
    }

    if (window.jQuery) {
        window.jQuery(document.body).on(
            'updated_wc_div updated_cart_totals updated_shipping_method wc_fragments_refreshed',
            hydrateCart
        );
    }
})();
