/**
 * Taller Sabway — Dedicated B2B Portal Interactions & DOM Polish (`taller-taller-sabway.js`)
 *
 * Strictly scoped to `body.eco-portal-sabway`.
 * Handles:
 *   1. Crisp white Sabway SVG + white EcoLitio co-brand logo + Spanish tildes in header
 *   2. Top utility bar brand pill ("Portal Franquicias Sabway")
 *   3. Login page UX polish: Spanish labels, password eye toggle, lost password & back link
 *   4. Mi Cuenta welcome dashboard (Template 4694): clean Sabway crimson studio action cards
 *   5. Tienda Sabway masthead + clean Spanish product titles
 *   6. Batería a medida Sabway: clean title & human-readable charging connectors on Step 4
 *   7. Cart page: empty CTA redirect, tactile − / + steppers & clickable shipping option cards
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-portal-sabway')) {
        return;
    }

    document.documentElement.setAttribute('data-eco-b2b-portal', 'sabway');

    var cfg = window.ecoSabwayPortal || {};

    /* ------------------------------------------------------------------------
       1. HEADER: White Sabway SVG + White EcoLitio Logo + Spanish Tildes
       ------------------------------------------------------------------------ */
    function enhanceHeader() {
        // Swap black Sabway header PNG to crisp official white SVG
        var sabLogoImg = document.querySelector('.eco-b2b-header-sabway .elementor-element-90a6604 img');
        if (sabLogoImg && cfg.whiteLogoUrl) {
            sabLogoImg.removeAttribute('srcset');
            sabLogoImg.removeAttribute('sizes');
            sabLogoImg.src = cfg.whiteLogoUrl;
            sabLogoImg.alt = 'Sabway';
            sabLogoImg.classList.add('eco-sab-white-svg');
        }

        // Swap dark-text EcoLitio logo to official white-on-dark EcoLitio logo
        var ecoLogoImg = document.querySelector('.eco-b2b-header-sabway .elementor-element-47b7e56 img');
        if (ecoLogoImg && cfg.ecoWhiteLogoUrl) {
            ecoLogoImg.removeAttribute('srcset');
            ecoLogoImg.removeAttribute('sizes');
            ecoLogoImg.src = cfg.ecoWhiteLogoUrl;
            ecoLogoImg.alt = 'EcoLitio';
        }

        // Inject subtle B2B brand badge on the left of the top utility bar
        var topInner = document.querySelector('.eco-b2b-topbar-sabway > .e-con-inner');
        if (topInner && !topInner.querySelector('.eco-sab-topbar-brand')) {
            var brand = document.createElement('div');
            brand.className = 'eco-sab-topbar-brand';
            brand.innerHTML = '<span class="eco-sab-topbar-dot" aria-hidden="true"></span><span>Portal Franquicias Sabway</span>';
            topInner.insertBefore(brand, topInner.firstChild);
        }

        // Fix missing Spanish tildes on Sabway nav menu items
        var navFix = {
            'bateria a medida': 'Batería a medida',
            'repara tu bateria': 'Repara tu batería',
            'baterias estándar': 'Baterías estándar',
            'baterias estandar': 'Baterías estándar',
            'pedidos hechos': 'Mis pedidos'
        };
        document.querySelectorAll('.eco-b2b-header-sabway .elementor-nav-menu a').forEach(function (a) {
            var key = (a.textContent || '').trim().toLowerCase();
            if (navFix[key]) {
                a.textContent = navFix[key];
            }
        });
    }

    /* ------------------------------------------------------------------------
       2. LOGIN PAGE (/sabway-login/): Copy fixes, eye toggle, subtitle & footer
       ------------------------------------------------------------------------ */
    function enhanceLoginPage() {
        if (!document.body.classList.contains('eco-portal-sabway--login')) {
            return;
        }

        var root = document.querySelector('.elementor-2453');
        if (!root) return;

        var headingWidget = root.querySelector('.elementor-element-f08cc6f');
        if (headingWidget && !root.querySelector('.eco-sab-login-subtitle')) {
            var sub = document.createElement('p');
            sub.className = 'eco-sab-login-subtitle';
            sub.textContent = 'Acceso exclusivo para talleres y tiendas oficiales Sabway';
            headingWidget.insertAdjacentElement('afterend', sub);
        }

        var userLabel = root.querySelector('label[for^="user-"]');
        if (userLabel) {
            userLabel.textContent = 'Usuario o correo electrónico';
        }
        var userInput = root.querySelector('input[name="log"]');
        if (userInput && !userInput.placeholder) {
            userInput.placeholder = 'ej. sabway.madrid';
        }

        var passInput = root.querySelector('input[name="pwd"]');
        if (passInput) {
            if (!passInput.placeholder) {
                passInput.placeholder = '••••••••';
            }
            var passGroup = passInput.closest('.elementor-field-group');
            if (passGroup && !passGroup.querySelector('.eco-sab-pass-wrap')) {
                var wrap = document.createElement('div');
                wrap.className = 'eco-sab-pass-wrap';
                passInput.parentNode.insertBefore(wrap, passInput);
                wrap.appendChild(passInput);

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'eco-sab-pass-toggle';
                btn.setAttribute('aria-label', 'Mostrar u ocultar contraseña');
                btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
                btn.addEventListener('click', function () {
                    var showing = passInput.type === 'text';
                    passInput.type = showing ? 'password' : 'text';
                    btn.classList.toggle('is-visible', !showing);
                });
                wrap.appendChild(btn);
            }
        }

        var rememberBox = root.querySelector('.elementor-remember-me');
        if (rememberBox) {
            var lbl = rememberBox.querySelector('label');
            if (lbl) {
                Array.from(lbl.childNodes).forEach(function (node) {
                    if (node.nodeType === 3 && /remember/i.test(node.textContent)) {
                        node.textContent = ' Recordar sesión';
                    }
                });
            }
            if (cfg.lostPassUrl && !rememberBox.querySelector('.eco-sab-lost-pass')) {
                var lp = document.createElement('a');
                lp.className = 'eco-sab-lost-pass';
                lp.href = cfg.lostPassUrl;
                lp.textContent = '¿Olvidaste tu contraseña?';
                rememberBox.appendChild(lp);
            }
        }

        var submitSpan = root.querySelector('button[type="submit"] .elementor-button-text');
        if (submitSpan) {
            submitSpan.textContent = 'Iniciar sesión';
        }

        var loginWidget = root.querySelector('.elementor-element-8ab5e62');
        if (loginWidget && cfg.talleresUrl && !root.querySelector('.eco-sab-login-back')) {
            var foot = document.createElement('div');
            foot.className = 'eco-sab-login-back';
            foot.innerHTML = '<a href="' + cfg.talleresUrl + '">← Volver a Talleres Afiliados</a>';
            loginWidget.insertAdjacentElement('afterend', foot);
        }
    }

    /* ------------------------------------------------------------------------
       3. MI CUENTA DASHBOARD (Template 4694): Cohesive Sabway Action Cards
       ------------------------------------------------------------------------ */
    function enhanceAccountDashboard() {
        if (!document.body.classList.contains('eco-portal-sabway--account')) {
            return;
        }

        // Fix sidebar Spanish label "Ordenes" -> "Pedidos"
        document.querySelectorAll('.eco-account-root-sabway .woocommerce-MyAccount-navigation-link--orders a').forEach(function (a) {
            Array.from(a.childNodes).forEach(function (n) {
                if (n.nodeType === 3 && /ordenes/i.test(n.textContent)) {
                    n.textContent = n.textContent.replace(/ordenes/i, 'Pedidos');
                }
            });
        });

        // Upgrade welcome template 4694 into crisp, full-width Sabway crimson studio dashboard
        var dashRoot = document.querySelector('.eco-account-root-sabway .elementor-4694');
        if (dashRoot && !dashRoot.dataset.ecoSabwayEnhanced) {
            dashRoot.dataset.ecoSabwayEnhanced = '1';

            var userName = (cfg.userName || 'Sabway').trim();
            var customUrl = cfg.customBatUrl || '/producto/bateria-sabway/';
            var repairUrl = cfg.repairUrl || '/producto/reparaciones/';
            var shopUrl = cfg.shopUrl || '/tienda-sabway/';
            var logoUrl = cfg.whiteLogoUrl || '/wp-content/uploads/2026/01/Logo-Sabway-Blanco.svg';

            dashRoot.innerHTML = ''
                + '<div class="eco-sab-dash">'
                +   '<div class="eco-sab-dash__head">'
                +     '<div class="eco-sab-dash__brand-row">'
                +       '<img src="' + logoUrl + '" alt="Sabway" class="eco-sab-dash__logo">'
                +       '<span class="eco-sab-dash__pill"><span class="eco-sab-dash__pill-dot"></span>Tarifa Franquicia Activa</span>'
                +     '</div>'
                +     '<h2 class="eco-sab-dash__greeting">Hola, <span>' + userName.replace(/</g, '&lt;') + '</span></h2>'
                +     '<p class="eco-sab-dash__sub">Gestiona fabricación a medida, reparaciones en laboratorio y pedidos de stock exclusivo Sabway desde un único panel.</p>'
                +   '</div>'
                +   '<div class="eco-sab-dash__grid">'
                +     '<a href="' + customUrl + '" class="eco-sab-card is-primary">'
                +       '<div class="eco-sab-card__icon">'
                +         '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>'
                +       '</div>'
                +       '<div class="eco-sab-card__body">'
                +         '<h3>Fabricar batería</h3>'
                +         '<p>Configura voltaje, amperaje, medidas y conectores con celdas LG 21700.</p>'
                +       '</div>'
                +       '<span class="eco-sab-card__cta">Configurar batería <span aria-hidden="true">→</span></span>'
                +     '</a>'
                +     '<a href="' + repairUrl + '" class="eco-sab-card">'
                +       '<div class="eco-sab-card__icon">'
                +         '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>'
                +       '</div>'
                +       '<div class="eco-sab-card__body">'
                +         '<h3>Reparar batería</h3>'
                +         '<p>Envío a laboratorio EcoLitio con diagnóstico técnico profesional en 24h.</p>'
                +       '</div>'
                +       '<span class="eco-sab-card__cta">Solicitar revisión <span aria-hidden="true">→</span></span>'
                +     '</a>'
                +     '<a href="' + shopUrl + '" class="eco-sab-card">'
                +       '<div class="eco-sab-card__icon">'
                +         '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="16" height="10" rx="2"/><line x1="22" y1="11" x2="22" y2="13"/><line x1="6" y1="11" x2="6" y2="13"/><line x1="10" y1="11" x2="10" y2="13"/><line x1="14" y1="11" x2="14" y2="13"/></svg>'
                +       '</div>'
                +       '<div class="eco-sab-card__body">'
                +         '<h3>Baterías en stock</h3>'
                +         '<p>Packs estándar listos para instalar con envío rápido y tarifa Sabway.</p>'
                +       '</div>'
                +       '<span class="eco-sab-card__cta">Explorar catálogo <span aria-hidden="true">→</span></span>'
                +     '</a>'
                +   '</div>'
                + '</div>';
        }
    }

    /* ------------------------------------------------------------------------
       4. TIENDA SABWAY (/tienda-sabway/): Clean masthead & product card titles
       ------------------------------------------------------------------------ */
    function enhanceShopPage() {
        if (!document.body.classList.contains('eco-portal-sabway--shop')) {
            return;
        }
        var heading = document.querySelector('.elementor-3069 h2.elementor-heading-title, .elementor-3069 h1.elementor-heading-title');
        if (heading && !document.querySelector('.eco-sab-shop-sub')) {
            if (/^stock$/i.test(heading.textContent.trim())) {
                heading.innerHTML = 'Stock <span class="eco-sab-accent">Sabway</span>';
            }
            var sub = document.createElement('p');
            sub.className = 'eco-sab-shop-sub';
            sub.textContent = 'Baterías estándar listas para instalar con tarifa exclusiva de franquicia.';
            heading.insertAdjacentElement('afterend', sub);
        }

        // Prevent awkward "Ecolitio/Sabwa y" slash-wrap on mobile & add Spanish tilde
        document.querySelectorAll('.e-loop-item.elementor-2484 .elementor-element-83d832d a, .e-loop-item.elementor-2484 .elementor-element-83d832d .elementor-heading-title').forEach(function (el) {
            if (el.children.length > 0) return;
            var txt = (el.textContent || '').trim();
            if (/^Bateria\b/.test(txt) || txt.indexOf('Ecolitio/Sabway') !== -1) {
                el.textContent = txt
                    .replace(/^Bateria\b/, 'Batería')
                    .replace(/Ecolitio\/Sabway/i, 'EcoLitio · Sabway');
            }
        });
    }

    /* ------------------------------------------------------------------------
       5. BATERÍA A MEDIDA SABWAY: Clean title & Step 4 charge labels
       ------------------------------------------------------------------------ */
    function enhanceCustomBattery() {
        var form = document.querySelector('.eco-b2b-battery-form--sabway');
        if (!form) return;

        var pdpTitle = document.querySelector('.elementor-3458 .product_title');
        if (pdpTitle && /^bateria\s+sabway$/i.test(pdpTitle.textContent.trim())) {
            pdpTitle.textContent = 'Batería a medida Sabway';
        }

        var chargeMap = {
            'conector-de-carga-1': 'GX16 · 3 pines',
            'conector-de-carga-2': 'Puerto RCA / Xiaomi',
            'conector-de-carga-3': 'Jack DC 5.5×2.1',
            'conector-de-carga-Sin conector de carga': 'Sin conector'
        };
        function syncChargeStep4() {
            form.querySelectorAll('.final-check-conector-de-carga p').forEach(function (p) {
                var txt = (p.textContent || '').trim();
                if (chargeMap[txt]) {
                    p.textContent = chargeMap[txt];
                } else if (txt.indexOf('conector-de-carga-') === 0) {
                    p.textContent = txt.replace(/^conector-de-carga-/, '');
                }
            });
        }
        form.addEventListener('change', function () { setTimeout(syncChargeStep4, 50); });
        setTimeout(syncChargeStep4, 400);
    }

    /* ------------------------------------------------------------------------
       6. CART PAGE (/carrito/): Empty CTA, tactile steppers, shipping cards & coupon
       ------------------------------------------------------------------------ */
    function enhanceCartPage() {
        if (!document.body.classList.contains('eco-portal-sabway--cart')) {
            return;
        }

        var emptyBtn = document.querySelector('.elementor-3101 a.elementor-button');
        if (emptyBtn && cfg.shopUrl) {
            emptyBtn.href = cfg.shopUrl;
            var txt = emptyBtn.querySelector('.elementor-button-text');
            if (txt) txt.textContent = 'Explorar catálogo Sabway';
        }

        function hydrateCart() {
            // 1. Tactile − / + steppers
            document.querySelectorAll('.elementor-2115 td.product-quantity .quantity').forEach(function (box) {
                if (box.dataset.sabStepper === '1') return;
                var inp = box.querySelector('input.qty');
                if (!inp) return;
                box.dataset.sabStepper = '1';

                var minus = document.createElement('button');
                minus.type = 'button';
                minus.className = 'eco-sab-qty-btn';
                minus.textContent = '−';
                minus.setAttribute('aria-label', 'Disminuir cantidad');

                var plus = document.createElement('button');
                plus.type = 'button';
                plus.className = 'eco-sab-qty-btn';
                plus.textContent = '+';
                plus.setAttribute('aria-label', 'Aumentar cantidad');

                box.insertBefore(minus, inp);
                box.appendChild(plus);

                var timer = null;
                function bump(delta) {
                    var cur = parseInt(inp.value, 10) || 1;
                    var min = parseInt(inp.min, 10) || 1;
                    var next = Math.max(min, cur + delta);
                    if (next === cur) return;
                    inp.value = next;
                    inp.dispatchEvent(new Event('change', { bubbles: true }));
                    clearTimeout(timer);
                    timer = setTimeout(function () {
                        var upd = document.querySelector('button[name="update_cart"]');
                        if (upd) {
                            upd.disabled = false;
                            upd.click();
                        }
                    }, 350);
                }

                minus.addEventListener('click', function () { bump(-1); });
                plus.addEventListener('click', function () { bump(1); });
            });

            // 2. Highlight active shipping card & make whole row clickable
            document.querySelectorAll('.elementor-2115 ul#shipping_method li').forEach(function (li) {
                var radio = li.querySelector('input[type="radio"].shipping_method');
                if (radio) {
                    li.classList.toggle('is-selected', radio.checked);
                    if (li.dataset.sabShipBound !== '1') {
                        li.dataset.sabShipBound = '1';
                        li.addEventListener('click', function (e) {
                            if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'LABEL') {
                                radio.click();
                            }
                        });
                    }
                }
            });

            // 3. Clean coupon label
            var couponWrap = document.querySelector('.elementor-2115 .coupon.e-cart-section');
            if (couponWrap && !couponWrap.querySelector('.eco-sab-coupon-label')) {
                var lbl = document.createElement('span');
                lbl.className = 'eco-sab-coupon-label';
                lbl.textContent = '¿Tienes un código promocional?';
                couponWrap.insertBefore(lbl, couponWrap.firstChild);
            }
        }

        hydrateCart();
        if (window.jQuery) {
            window.jQuery(document.body).on('updated_wc_div updated_cart_totals', hydrateCart);
        }
    }

    function runAll() {
        enhanceHeader();
        enhanceLoginPage();
        enhanceAccountDashboard();
        enhanceShopPage();
        enhanceCustomBattery();
        enhanceCartPage();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', runAll);
    } else {
        runAll();
    }
})();
