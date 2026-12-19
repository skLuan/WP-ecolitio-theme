/**
 * Taller Sabway — Minimalist Architectural B2B Portal (`taller-taller-sabway.js`)
 *
 * Strictly scoped to `body.eco-portal-sabway`.
 * Modules:
 *   1. Architectural Header (co-brand white logos, clean active nav, scroll state)
 *   2. Open Minimalist Login (/sabway-login/)
 *   3. Elevated Left-Sidebar Mi Cuenta & Orders (/mi-cuenta/)
 *   4. Full Studio Configurator (/producto/bateria-sabway/, Product 4562)
 *   5. Editorial 3x2 Stock Sabway (/tienda-sabway/) + Standard Battery PDPs
 *   6. Clean Laboratory Repairs (/producto/reparaciones/)
 *   7. Precision Sabway Cart (/carrito/)
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-portal-sabway')) {
        return;
    }

    document.documentElement.setAttribute('data-eco-b2b-portal', 'sabway');

    var cfg = window.ecoSabwayPortal || {};

    function escHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /* ------------------------------------------------------------------------
       1. ARCHITECTURAL HEADER (White Co-Brand Logos, Clean Active State)
       ------------------------------------------------------------------------ */
    function enhanceHeader() {
        var sabLogoImg = document.querySelector('.eco-b2b-header-sabway .elementor-element-90a6604 img');
        if (sabLogoImg && cfg.whiteLogoUrl) {
            sabLogoImg.removeAttribute('srcset');
            sabLogoImg.removeAttribute('sizes');
            sabLogoImg.src = cfg.whiteLogoUrl;
            sabLogoImg.alt = 'Sabway';
            sabLogoImg.classList.add('eco-sab-white-svg');
        }

        var ecoLogoImg = document.querySelector('.eco-b2b-header-sabway .elementor-element-47b7e56 img');
        if (ecoLogoImg && cfg.ecoWhiteLogoUrl) {
            ecoLogoImg.removeAttribute('srcset');
            ecoLogoImg.removeAttribute('sizes');
            ecoLogoImg.src = cfg.ecoWhiteLogoUrl;
            ecoLogoImg.alt = 'EcoLitio';
        }

        // Keep top utility bar ultra-clean (no invented B2B label on the left)
        var oldBrand = document.querySelector('.eco-b2b-topbar-sabway .eco-sab-topbar-brand');
        if (oldBrand) {
            oldBrand.remove();
        }

        var navFix = {
            'bateria a medida': 'Batería a medida',
            'repara tu bateria': 'Repara tu batería',
            'baterias estándar': 'Baterías estándar',
            'baterias estandar': 'Baterías estándar',
            'pedidos hechos': 'Mis pedidos'
        };
        var currentPath = (window.location.pathname || '/').replace(/\/+$/, '') || '/';
        document.querySelectorAll('.eco-b2b-header-sabway .elementor-nav-menu a').forEach(function (a) {
            var key = (a.textContent || '').trim().toLowerCase();
            if (navFix[key]) {
                a.textContent = navFix[key];
            }
            try {
                var linkPath = new URL(a.href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
                if (linkPath === currentPath) {
                    a.classList.add('eco-sab-nav-active');
                }
            } catch (err) {}
        });

        // Subtle placeholder polish on header search
        document.querySelectorAll('.eco-b2b-header-sabway input[type="search"]').forEach(function (inp) {
            inp.placeholder = 'Buscar batería o voltaje...';
        });

        function syncScroll() {
            document.body.classList.toggle('eco-scrolled', window.scrollY > 14);
        }
        syncScroll();
        window.addEventListener('scroll', syncScroll, { passive: true });
    }

    /* ------------------------------------------------------------------------
       2. OPEN MINIMALIST LOGIN (/sabway-login/)
       ------------------------------------------------------------------------ */
    function enhanceLoginPage() {
        if (!document.body.classList.contains('eco-portal-sabway--login')) {
            return;
        }

        var root = document.querySelector('.elementor-2453');
        if (!root) return;

        // Replace red shield image with razor-sharp white Sabway SVG wordmark
        var shieldImg = root.querySelector('.elementor-element-186f537 img');
        if (shieldImg && cfg.whiteLogoUrl) {
            shieldImg.removeAttribute('srcset');
            shieldImg.removeAttribute('sizes');
            shieldImg.src = cfg.whiteLogoUrl;
            shieldImg.alt = 'Sabway';
            shieldImg.classList.add('eco-sab-login-wordmark');
        }

        var headingWidget = root.querySelector('.elementor-element-f08cc6f');
        if (headingWidget) {
            var h = headingWidget.querySelector('.elementor-heading-title');
            if (h) {
                h.textContent = 'Franquicias Sabway';
            }
            if (!root.querySelector('.eco-sab-login-subtitle')) {
                var sub = document.createElement('p');
                sub.className = 'eco-sab-login-subtitle';
                sub.textContent = 'Inicia sesión para acceder a tu cuenta Sabway.';
                headingWidget.insertAdjacentElement('afterend', sub);
            }
        }

        var userLabel = root.querySelector('label[for^="user-"]');
        if (userLabel) {
            userLabel.textContent = 'Correo electrónico o usuario';
        }
        var userInput = root.querySelector('input[name="log"]');
        if (userInput) {
            userInput.placeholder = 'tienda@sabway.com';
        }

        var passInput = root.querySelector('input[name="pwd"]');
        if (passInput) {
            passInput.placeholder = 'Introduce tu contraseña';
            var passGroup = passInput.closest('.elementor-field-group');
            if (passGroup) {
                var passLabel = passGroup.querySelector('label');
                if (passLabel && cfg.lostPassUrl && !passGroup.querySelector('.eco-sab-label-row')) {
                    var labelRow = document.createElement('div');
                    labelRow.className = 'eco-sab-label-row';
                    passLabel.parentNode.insertBefore(labelRow, passLabel);
                    labelRow.appendChild(passLabel);

                    var lp = document.createElement('a');
                    lp.className = 'eco-sab-lost-pass';
                    lp.href = cfg.lostPassUrl;
                    lp.textContent = '¿Olvidaste tu contraseña?';
                    labelRow.appendChild(lp);
                }

                if (!passGroup.querySelector('.eco-sab-pass-wrap')) {
                    var wrap = document.createElement('div');
                    wrap.className = 'eco-sab-pass-wrap';
                    passInput.parentNode.insertBefore(wrap, passInput);
                    wrap.appendChild(passInput);

                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'eco-sab-pass-toggle';
                    btn.setAttribute('aria-label', 'Mostrar u ocultar contraseña');
                    btn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
                    btn.addEventListener('click', function () {
                        var showing = passInput.type === 'text';
                        passInput.type = showing ? 'password' : 'text';
                        btn.classList.toggle('is-visible', !showing);
                    });
                    wrap.appendChild(btn);
                }
            }
        }

        var rememberBox = root.querySelector('.elementor-remember-me');
        if (rememberBox) {
            var lbl = rememberBox.querySelector('label');
            if (lbl) {
                Array.from(lbl.childNodes).forEach(function (node) {
                    if (node.nodeType === 3 && /remember|recordar/i.test(node.textContent)) {
                        node.textContent = ' Mantener sesión iniciada';
                    }
                });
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
            foot.innerHTML = '<a href="' + cfg.talleresUrl + '"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg><span>Volver a Talleres Afiliados</span></a>';
            loginWidget.insertAdjacentElement('afterend', foot);
        }
    }

    /* ------------------------------------------------------------------------
       3. MI CUENTA: ELEVATED LEFT SIDEBAR + UNBOXED ARCHITECTURAL WORKSPACE
       ------------------------------------------------------------------------ */
    function enhanceAccountDashboard() {
        if (!document.body.classList.contains('eco-portal-sabway--account')) {
            return;
        }

        var nav = document.querySelector('.eco-account-root-sabway nav.woocommerce-MyAccount-navigation');
        var userName = (cfg.userName || 'Sabway').trim();
        var logoUrl = cfg.whiteLogoUrl || '/wp-content/uploads/2026/01/Logo-Sabway-Blanco.svg';

        if (nav && !nav.dataset.ecoSidebarUpgraded) {
            nav.dataset.ecoSidebarUpgraded = '1';

            // Clean thin-stroke icons & crisp Spanish labels on left sidebar (no invented profile/tarifa header)
            var iconMap = {
                dashboard: {
                    label: 'Mi cuenta',
                    svg: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>'
                },
                orders: {
                    label: 'Pedidos',
                    svg: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>'
                },
                'edit-address': {
                    label: 'Direcciones',
                    svg: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>'
                },
                'payment-methods': {
                    label: 'Métodos de pago',
                    svg: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>'
                },
                'edit-account': {
                    label: 'Detalles de la cuenta',
                    svg: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>'
                },
                'customer-logout': {
                    label: 'Cerrar sesión',
                    svg: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>'
                }
            };

            nav.querySelectorAll('li.woocommerce-MyAccount-navigation-link').forEach(function (li) {
                var a = li.querySelector('a');
                if (!a) return;
                var matchedKey = null;
                Object.keys(iconMap).forEach(function (k) {
                    if (li.classList.contains('woocommerce-MyAccount-navigation-link--' + k)) {
                        matchedKey = k;
                    }
                });
                var rawText = (a.textContent || '').trim();
                var itemCfg = matchedKey ? iconMap[matchedKey] : null;
                var labelText = itemCfg ? itemCfg.label : rawText.replace(/^ordenes$/i, 'Pedidos');
                var svgMarkup = itemCfg ? itemCfg.svg : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/></svg>';
                a.innerHTML = '<span class="eco-sab-nav-ico" aria-hidden="true">' + svgMarkup + '</span><span class="eco-sab-nav-lbl">' + escHtml(labelText) + '</span>';
            });
        }

        // Clean Orders table button label & status pill badges
        document.querySelectorAll('.eco-account-root-sabway .woocommerce-orders-table a.woocommerce-button.view').forEach(function (btn) {
            if (!btn.dataset.ecoClean) {
                btn.dataset.ecoClean = '1';
                btn.innerHTML = '<span>Ver pedido</span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
            }
        });
        document.querySelectorAll('.eco-account-root-sabway .woocommerce-orders-table td.woocommerce-orders-table__cell-order-status').forEach(function (td) {
            if (td.querySelector('.eco-sab-status-badge')) return;
            var txt = (td.textContent || '').trim();
            if (!txt) return;
            var low = txt.toLowerCase();
            var cls = 'eco-sab-status-badge';
            if (low.indexOf('complet') !== -1) cls += ' is-completed';
            else if (low.indexOf('proces') !== -1) cls += ' is-processing';
            else if (low.indexOf('cancel') !== -1 || low.indexOf('fall') !== -1) cls += ' is-cancelled';
            td.innerHTML = '<span class="' + cls + '">' + escHtml(txt) + '</span>';
        });

        // Clean "Editar" pill text on Address cards
        document.querySelectorAll('.eco-account-root-sabway .woocommerce-Addresses .woocommerce-Address-title a.edit').forEach(function (a) {
            if (!a.dataset.ecoEditClean) {
                a.dataset.ecoEditClean = '1';
                a.textContent = 'Editar';
            }
        });

        // Add subtle architectural section header on Orders / View Order / Addresses / Payment / Account Details
        var accContent = document.querySelector('.eco-account-root-sabway .woocommerce-MyAccount-content');
        if (accContent && !accContent.querySelector('.elementor-4694') && !accContent.querySelector('.eco-sab-sub-head')) {
            var p = window.location.pathname || '';
            var title = null;
            var subtitle = null;
            var backHref = null;
            var backLabel = null;
            if (p.indexOf('/view-order/') !== -1) {
                var mOrd = p.match(/\/view-order\/(\d+)/);
                title = mOrd ? ('Pedido #' + mOrd[1]) : 'Detalle del pedido';
                subtitle = 'Resumen completo de artículos, importes y dirección.';
                backHref = cfg.ordersUrl || '/mi-cuenta/orders/';
                backLabel = 'Volver a pedidos';
            } else if (p.indexOf('/orders') !== -1) {
                title = 'Pedidos';
                subtitle = 'Consulta el estado y detalle de tus pedidos.';
            } else if (p.indexOf('/edit-address/') !== -1 && !/\/edit-address\/?$/.test(p)) {
                title = p.indexOf('envio') !== -1 ? 'Dirección de envío' : 'Dirección de facturación';
                subtitle = 'Actualiza los datos de entrega o facturación de tu cuenta.';
                backHref = '/mi-cuenta/edit-address/';
                backLabel = 'Volver a direcciones';
            } else if (p.indexOf('/edit-address') !== -1) {
                title = 'Direcciones';
                subtitle = 'Gestiona tus direcciones de envío y facturación.';
            } else if (p.indexOf('/add-payment-method') !== -1) {
                title = 'Añadir método de pago';
                subtitle = 'Guarda una tarjeta o método seguro para agilizar tus próximos pedidos.';
                backHref = '/mi-cuenta/payment-methods/';
                backLabel = 'Volver a métodos de pago';
            } else if (p.indexOf('/payment-methods') !== -1) {
                title = 'Métodos de pago';
                subtitle = 'Tarjetas y opciones guardadas para tus pedidos.';
            } else if (p.indexOf('/edit-account') !== -1) {
                title = 'Detalles de la cuenta';
                subtitle = 'Actualiza tus datos de contacto y contraseña.';
            }
            if (title) {
                var subHead = document.createElement('header');
                subHead.className = 'eco-sab-sub-head';
                subHead.innerHTML = ''
                    + (backHref ? ('<a href="' + escHtml(backHref) + '" class="eco-sab-sub-head__back"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg><span>' + escHtml(backLabel) + '</span></a>') : '')
                    + '<h1>' + escHtml(title) + '</h1><p>' + escHtml(subtitle) + '</p>';
                accContent.insertBefore(subHead, accContent.firstChild);
            }
        }

        // Faithful minimalist refinement of the original Sabway dashboard (with original 3D images!)
        var dashRoot = document.querySelector('.eco-account-root-sabway .elementor-4694');
        if (dashRoot && !dashRoot.dataset.ecoSabwayMinimal) {
            dashRoot.dataset.ecoSabwayMinimal = '1';

            var customUrl = cfg.customBatUrl || '/producto/bateria-sabway/';
            var repairUrl = cfg.repairUrl || '/producto/reparaciones/';
            var shopUrl = cfg.shopUrl || '/tienda-sabway/';
            var imgSpark = '/wp-content/uploads/2026/05/spark.png';
            var imgTool = '/wp-content/uploads/2026/05/tool.png';
            var imgStock = '/wp-content/uploads/2026/05/image-4.png';

            dashRoot.innerHTML = ''
                + '<section class="eco-sab-dash" aria-label="Panel principal Sabway">'
                +   '<header class="eco-sab-dash__header">'
                +     '<img src="' + logoUrl + '" alt="Sabway" class="eco-sab-dash__logo">'
                +     '<h1 class="eco-sab-dash__title">Hola, ' + escHtml(userName) + '</h1>'
                +     '<p class="eco-sab-dash__lead">Tu energía está al 100%</p>'
                +   '</header>'
                +   '<div class="eco-sab-dash__grid">'
                +     '<a href="' + customUrl + '" class="eco-sab-tile is-featured">'
                +       '<div class="eco-sab-tile__media">'
                +         '<img src="' + imgSpark + '" alt="Fabricar batería" loading="eager" decoding="async">'
                +       '</div>'
                +       '<div class="eco-sab-tile__body">'
                +         '<h2>Fabricar batería</h2>'
                +         '<p>Diseña tu batería a medida</p>'
                +       '</div>'
                +       '<span class="eco-sab-tile__btn is-primary">Empezar</span>'
                +     '</a>'
                +     '<a href="' + repairUrl + '" class="eco-sab-tile">'
                +       '<div class="eco-sab-tile__media">'
                +         '<img src="' + imgTool + '" alt="Reparar batería" loading="eager" decoding="async">'
                +       '</div>'
                +       '<div class="eco-sab-tile__body">'
                +         '<h2>Reparar batería</h2>'
                +         '<p>Diagnóstico profesional en 24h</p>'
                +       '</div>'
                +       '<span class="eco-sab-tile__btn">Solicitar revisión</span>'
                +     '</a>'
                +     '<a href="' + shopUrl + '" class="eco-sab-tile">'
                +       '<div class="eco-sab-tile__media">'
                +         '<img src="' + imgStock + '" alt="Baterías listas para instalar" loading="eager" decoding="async">'
                +       '</div>'
                +       '<div class="eco-sab-tile__body">'
                +         '<h2>Baterías listas para instalar</h2>'
                +         '<p>Stock estándar de 12V a 60V</p>'
                +       '</div>'
                +       '<span class="eco-sab-tile__btn">Explorar catálogo</span>'
                +     '</a>'
                +   '</div>'
                + '</section>';
        }
    }

    /* ------------------------------------------------------------------------
       4. FULL STUDIO CONFIGURATOR ON /producto/bateria-sabway/ (Product 4562)
       ------------------------------------------------------------------------ */
    function enhanceCustomBatteryStudio() {
        var form = document.querySelector('form.eco-b2b-battery-form--sabway') || document.querySelector('body.eco-portal-sabway--medida form.sabway-form');
        var tplRoot = document.querySelector('.elementor-3458');
        if (!form || !tplRoot) return;

        var mainSection = tplRoot.querySelector('.elementor-element-e4d4f17');
        var rightCol = tplRoot.querySelector('.elementor-element-3f33dbd2');
        var leftCol = tplRoot.querySelector('.elementor-element-3893058');
        var shortDescWidget = tplRoot.querySelector('.elementor-element-268b8e9d');
        var relatedSection = tplRoot.querySelector('.elementor-element-7d1bb1f4');

        var minPrice = cfg.minCustomPrice || '36,72 €';
        var STUDIO_MEDIA = cfg.studioMedia || {};
        var ASSETS_BASE = cfg.assetsBase || '';

        if (mainSection && !mainSection.id) {
            mainSection.id = 'eco-sab-medida-configurador';
        }

        // 4A. Inject Centered Minimalist Masthead + 4-Metric Spec Strip (clean, zero B2B jargon)
        if (mainSection && !tplRoot.querySelector('.eco-sab-medida-masthead')) {
            var masthead = document.createElement('header');
            masthead.className = 'eco-sab-medida-masthead';
            masthead.innerHTML = ''
                + '<div class="eco-sab-wrap">'
                +   '<div class="eco-sab-medida-masthead__head">'
                +     '<h1 class="eco-sab-medida-masthead__title">Batería Sabway <span class="eco-sab-crimson">a medida.</span></h1>'
                +     '<p class="eco-sab-medida-masthead__lead">Selecciona voltaje, capacidad, cajón y conectores en tiempo real. Ensamblada en España con celdas LG 21700 y níquel puro.</p>'
                +   '</div>'
                +   '<div class="eco-sab-medida-metrics" role="list">'
                +     '<div class="eco-sab-medida-metrics__item" role="listitem"><strong>12V – 60V</strong><span>Voltajes disponibles</span></div>'
                +     '<div class="eco-sab-medida-metrics__item" role="listitem"><strong>5 Ah – 40 Ah</strong><span>Capacidad a elección</span></div>'
                +     '<div class="eco-sab-medida-metrics__item" role="listitem"><strong>LG 21700 · Daly</strong><span>Celda y BMS certificados</span></div>'
                +     '<div class="eco-sab-medida-metrics__item" role="listitem"><strong>Desde ' + escHtml(minPrice) + '</strong><span>Cálculo en tiempo real</span></div>'
                +   '</div>'
                + '</div>';
            mainSection.parentNode.insertBefore(masthead, mainSection);
        }

        // 4B. Build Sticky Left Studio Showcase & Live Spec Ledger inside leftCol (.elementor-element-3893058)
        if (leftCol && !leftCol.querySelector('.eco-sab-summary')) {
            var initImg = STUDIO_MEDIA.initial || '';
            var aside = document.createElement('aside');
            aside.className = 'eco-sab-summary';
            aside.setAttribute('aria-label', 'Resumen en vivo de tu batería Sabway');
            aside.innerHTML = ''
                + '<div class="eco-sab-summary__visual" id="eco-sab-dynamic-stage">'
                +   '<img id="eco-sab-stage-a" class="eco-sab-stage-img is-visible" src="' + escHtml(initImg) + '" alt="Vista previa en estudio de tu batería Sabway a medida" decoding="async">'
                +   '<img id="eco-sab-stage-b" class="eco-sab-stage-img" src="' + escHtml(initImg) + '" alt="" aria-hidden="true" decoding="async">'
                +   '<div class="eco-sab-stage-hud">'
                +     '<span id="eco-sab-stage-caption" class="eco-sab-stage-caption">Pack Sabway · Celdas LG 21700</span>'
                +     '<div id="eco-sab-connector-dock" class="eco-sab-connector-dock" hidden>'
                +       '<div id="eco-sab-dock-dis" class="eco-sab-dock-chip" hidden><span class="eco-sab-dock-chip__thumb is-dark"><img id="eco-sab-dock-dis-img" src="" alt=""></span><span id="eco-sab-dock-dis-txt" class="eco-sab-dock-chip__txt"></span></div>'
                +       '<div id="eco-sab-dock-chg" class="eco-sab-dock-chip" hidden><span class="eco-sab-dock-chip__thumb is-light"><img id="eco-sab-dock-chg-img" src="" alt=""></span><span id="eco-sab-dock-chg-txt" class="eco-sab-dock-chip__txt"></span></div>'
                +     '</div>'
                +   '</div>'
                + '</div>'
                + '<div class="eco-sab-summary__body">'
                +   '<div class="eco-sab-summary__price-head">'
                +     '<div>'
                +       '<span class="eco-sab-summary__label">Precio estimado</span>'
                +       '<div id="eco-sab-live-price" class="eco-sab-summary__price is-placeholder" data-base-price="' + escHtml(minPrice) + '">Desde ' + escHtml(minPrice) + '</div>'
                +     '</div>'
                +     '<span id="eco-sab-live-step-pill" class="eco-sab-summary__step">Paso 1 de 4</span>'
                +   '</div>'
                +   '<p id="eco-sab-live-price-note" class="eco-sab-summary__price-note">Selecciona voltaje y amperaje para calcular el importe exacto · IVA incl.</p>'
                +   '<dl class="eco-sab-summary__list">'
                +     '<div class="eco-sab-summary__row" data-sab-row="voltage"><dt>Voltaje</dt><dd data-sab-val="voltage">Pendiente</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="amperage"><dt>Capacidad</dt><dd data-sab-val="amperage">Pendiente</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="autonomy"><dt>Autonomía est.</dt><dd data-sab-val="autonomy">—</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="location"><dt>Ubicación</dt><dd data-sab-val="location">Externa</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="dimensions" hidden><dt>Cajón (Al×An×La)</dt><dd data-sab-val="dimensions">—</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="motors"><dt>Motorización</dt><dd data-sab-val="motors">Pendiente</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="model" hidden><dt>Patinete</dt><dd data-sab-val="model">—</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="connector"><dt>Descarga</dt><dd data-sab-val="connector">Pendiente</dd></div>'
                +     '<div class="eco-sab-summary__row" data-sab-row="charge"><dt>Carga</dt><dd data-sab-val="charge">Pendiente</dd></div>'
                +   '</dl>'
                +   '<div class="eco-sab-summary__foot">'
                +     '<p class="eco-sab-summary__assurance">Ensamblaje en España · Celdas LG 21700 emparejadas · Garantía técnica EcoLitio</p>'
                +     '<a href="https://wa.me/34603971543?text=Hola%20EcoLitio%2C%20consulta%20t%C3%A9cnica%20franquicia%20Sabway%20sobre%20bater%C3%ADa%20a%20medida" target="_blank" rel="noopener noreferrer" class="eco-sab-summary__help"><span>¿Dudas técnicas o medidas especiales? Laboratorio directo</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>'
                +   '</div>'
                + '</div>';
            leftCol.appendChild(aside);
        }

        // 4C. Relocate LG 21700 technical table cleanly below the configurator workspace
        if (shortDescWidget && mainSection && !tplRoot.querySelector('.eco-sab-specs-band')) {
            // Fix legacy "5 mAh" -> "5.000 mAh"
            shortDescWidget.querySelectorAll('td').forEach(function (td) {
                if (td.textContent.trim() === '5 mAh') {
                    td.textContent = '5.000 mAh';
                }
            });
            var specsBand = document.createElement('section');
            specsBand.id = 'eco-sab-specs';
            specsBand.className = 'eco-sab-specs-band';
            specsBand.innerHTML = ''
                + '<div class="eco-sab-wrap">'
                +   '<div class="eco-sab-specs-grid">'
                +     '<div class="eco-sab-specs-copy">'
                +       '<div class="eco-sab-dash__kicker"><span class="eco-sab-kicker-bar" aria-hidden="true"></span><span>Arquitectura de celda</span></div>'
                +       '<h2>Especificaciones base LG 21700.</h2>'
                +       '<p>Cada batería Sabway a medida se ensambla bajo pedido en nuestro laboratorio con celdas originales emparejadas por resistencia interna, tiras de níquel puro, doble aislamiento Kapton y BMS inteligente calibrado.</p>'
                +     '</div>'
                +     '<div class="eco-sab-specs-table-host"></div>'
                +   '</div>'
                + '</div>';
            var host = specsBand.querySelector('.eco-sab-specs-table-host');
            host.appendChild(shortDescWidget);
            if (relatedSection) {
                relatedSection.parentNode.insertBefore(specsBand, relatedSection);
            } else {
                mainSection.insertAdjacentElement('afterend', specsBand);
            }
        }

        // Preload studio images silently
        setTimeout(function () {
            Object.keys(STUDIO_MEDIA).forEach(function (k) {
                if (STUDIO_MEDIA[k]) {
                    var i = new Image();
                    i.src = STUDIO_MEDIA[k];
                }
            });
        }, 400);

        // 4D. Strip legacy Tailwind `!` classes, white icon circles, inline hover handlers & harden clicks
        var stripClasses = [
            '!bg-black', '!bg-black-eco', '!bg-transparent', '!rounded-lg', '!rounded-full',
            '!px-4', '!py-6', '!px-9', '!py-2', '!px-14', '!py-3', '!p-4', '!p-2', '!mb-6',
            '!flex', '!flex-row', '!flex-col', '!justify-around', '!justify-between', '!justify-end',
            '!w-fit', '!border', '!border-white-eco', '!border-red-sabway', '!border-b',
            '!gap-y-6', '!gap-y-10', '!text-3xl', '!text-2xl', '!text-white-eco', '!text-black-eco',
            '!text-blue-eco-dark', '!h-fit', '!mb-0',
            'peer-checked:!text-white-eco', 'peer-checked:!font-bold', 'peer-checked:!bg-[var(--battery-color)]'
        ];
        [form].concat(Array.prototype.slice.call(form.querySelectorAll('*'))).forEach(function (el) {
            if (!el.classList || !el.classList.length) return;
            stripClasses.forEach(function (c) {
                if (el.classList.contains(c)) el.classList.remove(c);
            });
        });

        form.querySelectorAll('iconify-icon').forEach(function (ic) { ic.remove(); });
        form.querySelectorAll('label, input, button, select, textarea, .label-container, .eco-slider-pack, #sab-form-controls').forEach(function (el) {
            el.classList.add('swiper-no-swiping');
        });
        form.querySelectorAll('label img').forEach(function (img) { img.setAttribute('draggable', 'false'); });
        form.querySelectorAll('label > input[type="radio"] + span').forEach(function (span) {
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

        // First-click jitter safeguard
        form.querySelectorAll('label').forEach(function (label) {
            var radio = label.querySelector('input[type="radio"]');
            if (!radio || label.dataset.ecoClickGuard === '1') return;
            label.dataset.ecoClickGuard = '1';
            var dx0 = 0, dy0 = 0, down = false;
            label.addEventListener('pointerdown', function (e) {
                if (e.button !== undefined && e.button !== 0) return;
                dx0 = e.clientX; dy0 = e.clientY; down = true;
            });
            label.addEventListener('pointerup', function (e) {
                if (!down) return;
                down = false;
                if (Math.abs(e.clientX - dx0) < 28 && Math.abs(e.clientY - dy0) < 28 && !radio.checked) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });

        // 4E. Copy polish & connector human labels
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
        function fmtCharge(raw) {
            if (!raw) return '';
            return CHARGE_LABELS[raw] || raw.replace(/^conector-de-carga-/, 'Conector ');
        }

        var priceEl = document.getElementById('dynamic-price-display');
        if (priceEl && /^\s*\$?0([.,]00)?\s*$/.test(priceEl.textContent || '')) {
            priceEl.textContent = 'Desde ' + minPrice;
            priceEl.classList.add('is-placeholder');
        }
        var energyIntro = form.querySelector('#sab-form-energy-advanced > p');
        if (energyIntro) {
            energyIntro.innerHTML = 'El voltaje y el amperaje determinan la potencia y autonomía real del pack. <a href="#eco-sab-specs" class="eco-sab-inline-link">Ver ficha LG 21700</a>';
        }
        var sliderPrompt = form.querySelector('.eco-slider-pack > p:first-child');
        if (sliderPrompt) sliderPrompt.textContent = '¿Cuántos kilómetros de autonomía estimada buscas?';
        var autoStrong = form.querySelector('.eco-slider-pack > p:last-child strong');
        if (autoStrong) autoStrong.textContent = 'Autonomía estimada: ';
        form.querySelectorAll('#sab-step-2 span').forEach(function (el) {
            if (el.textContent && el.textContent.indexOf('Cuantos motores') !== -1) {
                el.textContent = '¿Cuántos motores lleva el patinete eléctrico?';
            }
        });
        form.querySelectorAll('.conector-de-carga label').forEach(function (label) {
            var inp = label.querySelector('input[type="radio"]');
            var fig = label.querySelector('figure');
            if (inp && fig && !label.querySelector('.eco-sab-charge-caption')) {
                var cap = document.createElement('span');
                cap.className = 'eco-sab-charge-caption';
                cap.textContent = fmtCharge(inp.value);
                label.appendChild(cap);
            }
        });
        var otrosLabel = form.querySelector('label[for="input-connector-OTROS"]');
        var otrosSpan = otrosLabel ? otrosLabel.querySelector(':scope > span') : null;
        if (otrosLabel && otrosSpan && !otrosLabel.querySelector('.eco-sab-otros-sub')) {
            otrosSpan.textContent = 'Otro conector';
            var sub = document.createElement('small');
            sub.className = 'eco-sab-otros-sub';
            sub.textContent = 'Especificar modelo';
            otrosLabel.appendChild(sub);
        }
        var s4Title = form.querySelector('#sab-step-4 h2, #sab-step-4 h3');
        if (s4Title) s4Title.textContent = 'Paso 4: Ficha de fabricación y cierre';
        var s5Title = form.querySelector('#sab-step-5 h2, #sab-step-5 h3');
        if (s5Title && s5Title.textContent.indexOf('Gracias!') !== -1) {
            s5Title.textContent = 'Configuración añadida al pedido Sabway';
        }

        // 4F. Build Step 4 Engineering Readiness Panel
        var step4 = document.getElementById('sab-step-4');
        if (step4 && !step4.querySelector('.eco-sab-step4-panel')) {
            var controls = step4.querySelector('#sab-form-controls');
            var panel = document.createElement('div');
            panel.className = 'eco-sab-step4-panel swiper-no-swiping';
            panel.innerHTML = ''
                + '<div id="eco-sab-s4-status" class="eco-sab-s4-status">'
                +   '<p class="eco-sab-s4-status__head"><span class="eco-sab-s4-status__dot"></span><span id="eco-sab-s4-title">Revisión de parámetros pendientes</span></p>'
                +   '<p id="eco-sab-s4-sub" class="eco-sab-s4-status__sub">Completa las opciones marcadas para habilitar el ensamblaje a medida.</p>'
                +   '<div id="eco-sab-s4-missing" class="eco-sab-s4-missing"></div>'
                + '</div>'
                + '<div class="eco-sab-s4-grid">'
                +   '<div class="eco-sab-s4-card"><span>Arquitectura interna</span><strong id="eco-sab-eng-matrix">Pendiente V / Ah</strong><small id="eco-sab-eng-cells">Celdas LG 21700 emparejadas</small></div>'
                +   '<div class="eco-sab-s4-card"><span>Energía y carga</span><strong id="eco-sab-eng-energy">— Wh</strong><small id="eco-sab-eng-charger">Selecciona voltaje en Paso 1</small></div>'
                +   '<div class="eco-sab-s4-card"><span>Corriente continua</span><strong id="eco-sab-eng-dis">— A</strong><small id="eco-sab-eng-bms">BMS inteligente integrado</small></div>'
                +   '<div class="eco-sab-s4-card"><span>Peso estimado</span><strong id="eco-sab-eng-weight">— kg</strong><small>Celdas + níquel puro + BMS</small></div>'
                + '</div>'
                + '<div class="eco-sab-s4-total">'
                +   '<div><span class="eco-sab-s4-total__label">Importe total del pack</span><span class="eco-sab-s4-total__note">Fabricación bajo pedido · IVA incluido</span></div>'
                +   '<div id="eco-sab-s4-amount" class="eco-sab-s4-total__amount is-placeholder">Desde ' + escHtml(minPrice) + '</div>'
                + '</div>';
            if (controls) step4.insertBefore(panel, controls);
            else step4.appendChild(panel);

            panel.addEventListener('click', function (e) {
                var btn = e.target.closest('.eco-sab-s4-jump');
                if (!btn) return;
                var idx = parseInt(btn.dataset.gotoSlide, 10);
                var swEl = form.querySelector('.swiper-sab-batery');
                if (swEl && swEl.swiper && !isNaN(idx)) swEl.swiper.slideTo(idx);
            });
        }

        // 4G. Unified 4-Step Minimalist Stepper Bar
        var STEP_META = [
            { slide: 1, num: '01', label: 'Eléctrica' },
            { slide: 2, num: '02', label: 'Dimensiones' },
            { slide: 3, num: '03', label: 'Conectores' },
            { slide: 4, num: '04', label: 'Pedido' }
        ];
        var swiperEl = form.querySelector('.swiper-sab-batery');
        var stepperEl = form.querySelector('.eco-sab-stepper');
        if (swiperEl && !stepperEl) {
            stepperEl = document.createElement('nav');
            stepperEl.className = 'eco-sab-stepper';
            stepperEl.setAttribute('aria-label', 'Pasos del configurador Sabway');
            STEP_META.forEach(function (it) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'eco-sab-stepper__btn';
                b.dataset.targetSlide = String(it.slide);
                b.innerHTML = '<span class="eco-sab-stepper__num">' + it.num + '</span><span class="eco-sab-stepper__label">' + it.label + '</span>';
                b.addEventListener('click', function () {
                    if (swiperEl.swiper && typeof swiperEl.swiper.slideTo === 'function') {
                        swiperEl.swiper.slideTo(it.slide);
                    }
                });
                stepperEl.appendChild(b);
            });
            swiperEl.parentNode.insertBefore(stepperEl, swiperEl);
        }

        // 4H. Live State Sync (Stage Crossfade + Spec Ledger + Stepper + Step 4)
        var SERIES_MAP = { '12V': 3, '24V': 7, '36V': 10, '48V': 13, '52V': 14, '60V': 16 };
        var VOLT_KEY_MAP = { '12V': 'v12', '24V': 'v24', '36V': 'v36', '48V': 'v48', '52V': 'v52', '60V': 'v60' };
        var userTouchedLocation = false;
        var lastVisualIntent = 'electrical';
        var lastElecAxis = 'voltage';
        var currentStageUrl = STUDIO_MEDIA.initial || '';
        var activeLayer = 'a';

        function ampKey(aNum) {
            if (aNum <= 5) return 'v12';
            if (aNum <= 10) return 'v24';
            if (aNum <= 15) return 'v36';
            if (aNum <= 20) return 'v48';
            if (aNum <= 30) return 'v52';
            return 'v60';
        }

        function crossfade(nextUrl, altText) {
            if (!nextUrl || nextUrl === currentStageUrl) return;
            var imgA = document.getElementById('eco-sab-stage-a');
            var imgB = document.getElementById('eco-sab-stage-b');
            if (!imgA || !imgB) return;
            currentStageUrl = nextUrl;
            var inc = activeLayer === 'a' ? imgB : imgA;
            var out = activeLayer === 'a' ? imgA : imgB;
            activeLayer = activeLayer === 'a' ? 'b' : 'a';
            var done = function () {
                if (altText) inc.alt = altText;
                inc.classList.add('is-visible');
                out.classList.remove('is-visible');
            };
            inc.src = nextUrl;
            if (inc.complete) done(); else inc.onload = done;
        }

        function getSlideIdx() {
            if (swiperEl && swiperEl.swiper && typeof swiperEl.swiper.activeIndex === 'number') {
                return swiperEl.swiper.activeIndex;
            }
            return 1;
        }

        function setLedger(key, val, filled) {
            var row = document.querySelector('[data-sab-row="' + key + '"]');
            var dd = document.querySelector('[data-sab-val="' + key + '"]');
            if (dd) dd.textContent = val;
            if (row) row.classList.toggle('is-filled', !!filled);
        }

        var rangeInput = document.getElementById('sab-distance-range');
        function syncRangeTrack() {
            if (!rangeInput) return;
            var min = parseFloat(rangeInput.min) || 2;
            var max = parseFloat(rangeInput.max) || 317;
            var val = parseFloat(rangeInput.value) || min;
            var pct = max > min ? ((val - min) / (max - min)) * 100 : 0;
            rangeInput.style.setProperty('--eco-range-pct', Math.max(0, Math.min(100, pct)).toFixed(1) + '%');
        }

        function syncAll() {
            var idx = getSlideIdx();
            if (stepperEl) {
                stepperEl.querySelectorAll('.eco-sab-stepper__btn').forEach(function (b) {
                    var s = parseInt(b.dataset.targetSlide, 10);
                    b.classList.toggle('is-active', idx === s);
                    b.classList.toggle('is-done', idx > s);
                });
            }
            var pill = document.getElementById('eco-sab-live-step-pill');
            if (pill) {
                pill.textContent = (idx >= 1 && idx <= 4) ? ('Paso ' + idx + ' de 4') : (idx > 4 ? 'Completado' : 'Paso 1 de 4');
            }

            var voltage = form.querySelector('input[name="voltage"]:checked');
            var amperage = form.querySelector('input[name="amperage"]:checked');
            var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
            var motors = form.querySelector('input[name="cantidad-motores"]:checked');
            var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
            var charge = form.querySelector('input[name="conector-de-carga"]:checked');
            var distSpan = form.querySelector('.eco-distance-for-slider');

            var vStr = voltage ? voltage.value : '';
            var aStr = amperage ? amperage.value : '';
            var vNum = vStr ? parseFloat(vStr) : 0;
            var aNum = aStr ? parseFloat(aStr.replace(',', '.')) : 0;
            var locVal = location ? location.value : 'Externa';

            setLedger('voltage', vStr || 'Pendiente', !!vStr);
            setLedger('amperage', aStr || 'Pendiente', !!aStr);
            setLedger('autonomy', (vStr && aStr && distSpan) ? distSpan.textContent.trim().replace(/km$/i, ' km') : '—', !!(vStr && aStr));
            setLedger('location', locVal, !!location);

            var dimRow = document.querySelector('[data-sab-row="dimensions"]');
            var h = ((document.getElementById('alto-bateria') || {}).value || '').trim();
            var w = ((document.getElementById('ancho-bateria') || {}).value || '').trim();
            var l = ((document.getElementById('largo-bateria') || {}).value || '').trim();
            if (dimRow) {
                dimRow.hidden = locVal !== 'Interna';
                if (locVal === 'Interna') {
                    var okD = !!(h && w && l);
                    setLedger('dimensions', okD ? (h + ' × ' + w + ' × ' + l + ' cm') : 'Pendiente', okD);
                }
            }

            setLedger('motors', motors ? motors.value : 'Pendiente', !!motors);
            var modRow = document.querySelector('[data-sab-row="model"]');
            var modVal = ((document.getElementById('modelo-patinete') || {}).value || '').trim();
            if (modRow) {
                modRow.hidden = !modVal;
                if (modVal) setLedger('model', modVal, true);
            }

            var connText = 'Pendiente';
            if (connector) {
                connText = connector.value === 'OTROS'
                    ? (((document.getElementById('text-input-conector') || {}).value || '').trim() || 'Otro conector')
                    : connector.value;
            }
            setLedger('connector', connText, !!connector);
            setLedger('charge', charge ? fmtCharge(charge.value) : 'Pendiente', !!charge);

            // Dynamic Studio Stage visual & caption
            var sCount = vStr ? (SERIES_MAP[vStr] || Math.max(3, Math.round(vNum / 3.6))) : 0;
            var pCount = aNum ? Math.max(1, Math.round(aNum / 5)) : 0;
            var mediaKey = 'initial';
            var caption = 'Pack Sabway · Celdas LG 21700';

            if (sCount && pCount) {
                mediaKey = lastElecAxis === 'amperage' ? ampKey(aNum) : (VOLT_KEY_MAP[vStr] || 'v36');
                caption = 'SABWAY · ' + vStr + ' ' + aStr + ' — ' + sCount + 'S' + pCount + 'P (' + (sCount * pCount) + ' celdas · ' + Math.round(vNum * aNum) + ' Wh)';
            } else if (sCount) {
                mediaKey = VOLT_KEY_MAP[vStr] || 'v36';
                caption = 'Arquitectura ' + vStr + ' (' + sCount + 'S · LG 21700)';
            } else if (pCount) {
                mediaKey = ampKey(aNum);
                caption = 'Capacidad ' + aStr + ' (' + pCount + 'P · LG 21700)';
            }

            if (idx === 2 || (idx >= 3 && userTouchedLocation) || (lastVisualIntent === 'location' && idx !== 1)) {
                if (locVal === 'Interna') {
                    mediaKey = 'internal';
                    caption = (h && w && l) ? ('Batería interna · ' + h + ' × ' + w + ' × ' + l + ' cm') : 'Batería interna · Alojamiento en cajón';
                } else {
                    mediaKey = 'external';
                    caption = 'Batería externa · Bolsa rígida de anclaje';
                }
            }
            crossfade(STUDIO_MEDIA[mediaKey] || STUDIO_MEDIA.v36 || STUDIO_MEDIA.initial, caption);
            var capEl = document.getElementById('eco-sab-stage-caption');
            if (capEl) capEl.textContent = caption;

            // Connector Dock
            var dock = document.getElementById('eco-sab-connector-dock');
            var disChip = document.getElementById('eco-sab-dock-dis');
            var disImg = document.getElementById('eco-sab-dock-dis-img');
            var disTxt = document.getElementById('eco-sab-dock-dis-txt');
            var chgChip = document.getElementById('eco-sab-dock-chg');
            var chgImg = document.getElementById('eco-sab-dock-chg-img');
            var chgTxt = document.getElementById('eco-sab-dock-chg-txt');

            if (connector && disChip && disTxt) {
                var cVal = connector.value;
                disTxt.textContent = cVal === 'OTROS' ? connText : cVal.replace('Conector ', '');
                if (disImg && disImg.parentElement) {
                    if (cVal === 'OTROS' || !ASSETS_BASE) {
                        disImg.parentElement.style.display = 'none';
                    } else {
                        disImg.src = ASSETS_BASE + 'conectores/' + encodeURIComponent(cVal) + '.png';
                        disImg.parentElement.style.display = '';
                    }
                }
                disChip.hidden = false;
            } else if (disChip) {
                disChip.hidden = true;
            }

            if (charge && chgChip && chgTxt) {
                var cf = CHARGE_IMG_MAP[charge.value] || '';
                chgTxt.textContent = cf ? fmtCharge(charge.value).split(' · ')[0] : 'Sin carga';
                if (chgImg && chgImg.parentElement) {
                    if (cf && ASSETS_BASE) {
                        chgImg.src = ASSETS_BASE + 'conectores-de-carga/' + cf;
                        chgImg.parentElement.style.display = '';
                    } else {
                        chgImg.parentElement.style.display = 'none';
                    }
                }
                chgChip.hidden = false;
            } else if (chgChip) {
                chgChip.hidden = true;
            }
            if (dock) dock.hidden = !(connector || charge);

            // Live Price Sync
            var dynP = document.getElementById('dynamic-price-display');
            var liveP = document.getElementById('eco-sab-live-price');
            var liveNote = document.getElementById('eco-sab-live-price-note');
            var s4Amt = document.getElementById('eco-sab-s4-amount');
            if (dynP && liveP) {
                var raw = (dynP.textContent || '').trim();
                var isPh = raw === '' || raw.indexOf('Desde') === 0 || /^\$?0([.,]00)?$/.test(raw);
                dynP.classList.toggle('is-placeholder', isPh);
                if (isPh) {
                    liveP.textContent = 'Desde ' + minPrice;
                    liveP.classList.add('is-placeholder');
                    if (liveNote) liveNote.textContent = 'Selecciona voltaje y amperaje para calcular el importe exacto · IVA incl.';
                    if (s4Amt) { s4Amt.textContent = 'Desde ' + minPrice; s4Amt.classList.add('is-placeholder'); }
                } else {
                    liveP.textContent = raw;
                    liveP.classList.remove('is-placeholder');
                    if (liveNote) liveNote.textContent = 'Precio calculado para tu configuración · IVA incluido';
                    if (s4Amt) { s4Amt.textContent = raw; s4Amt.classList.remove('is-placeholder'); }
                }
            }

            // Step 4 Engineering Readiness Sync
            var s4Box = document.getElementById('eco-sab-s4-status');
            if (s4Box) {
                var missing = [];
                if (!vStr || !aStr) missing.push({ slide: 1, label: '01 · Elegir voltaje y amperaje' });
                var dimsOk = locVal !== 'Interna' || (parseFloat(h) > 0 && parseFloat(w) > 0 && parseFloat(l) > 0);
                if (!location || !motors || !dimsOk) {
                    missing.push({ slide: 2, label: !dimsOk ? '02 · Indicar medidas del cajón' : '02 · Completar ubicación / motores' });
                }
                var cOk = !connector || connector.value !== 'OTROS' || (((document.getElementById('text-input-conector') || {}).value || '').trim().length > 0);
                if (!connector || !charge || !cOk) missing.push({ slide: 3, label: '03 · Seleccionar conectores' });

                var tEl = document.getElementById('eco-sab-s4-title');
                var subEl = document.getElementById('eco-sab-s4-sub');
                var mWrap = document.getElementById('eco-sab-s4-missing');
                s4Box.classList.toggle('is-ready', missing.length === 0);
                if (missing.length === 0) {
                    if (tEl) tEl.textContent = 'Configuración completa y verificada';
                    if (subEl) subEl.textContent = 'Revisa el resumen técnico y pulsa Finalizar Pedido para añadirlo al pedido Sabway.';
                    if (mWrap) { mWrap.innerHTML = ''; mWrap.hidden = true; }
                } else {
                    if (tEl) tEl.textContent = 'Faltan ' + missing.length + (missing.length === 1 ? ' paso por completar' : ' pasos por completar');
                    if (subEl) subEl.textContent = 'Pulsa directamente para completar los parámetros pendientes:';
                    if (mWrap) {
                        var html = missing.map(function (m) {
                            return '<button type="button" class="eco-sab-s4-jump" data-goto-slide="' + m.slide + '">' + m.label + ' →</button>';
                        }).join('');
                        if (mWrap.innerHTML !== html) mWrap.innerHTML = html;
                        mWrap.hidden = false;
                    }
                }

                var matEl = document.getElementById('eco-sab-eng-matrix');
                var celEl = document.getElementById('eco-sab-eng-cells');
                var engEl = document.getElementById('eco-sab-eng-energy');
                var chgEl = document.getElementById('eco-sab-eng-charger');
                var disEl = document.getElementById('eco-sab-eng-dis');
                var bmsEl = document.getElementById('eco-sab-eng-bms');
                var wgtEl = document.getElementById('eco-sab-eng-weight');
                if (sCount && pCount) {
                    var totalC = sCount * pCount;
                    if (matEl) matEl.textContent = sCount + 'S' + pCount + 'P · ' + totalC + ' celdas';
                    if (celEl) celEl.textContent = sCount + ' serie × ' + pCount + ' paralelo (LG 21700)';
                    if (engEl) engEl.textContent = Math.round(vNum * aNum) + ' Wh nominales';
                    if (chgEl) chgEl.textContent = 'Máx. ' + (sCount * 4.2).toFixed(1).replace('.', ',') + ' V · Corte ' + (sCount * 2.5).toFixed(1).replace('.', ',') + ' V';
                    if (disEl) disEl.textContent = 'Hasta ' + (pCount * 14.4).toFixed(1).replace('.', ',') + ' A';
                    if (bmsEl) bmsEl.textContent = motors ? ('BMS para ' + motors.value) : 'BMS inteligente integrado';
                    if (wgtEl) wgtEl.textContent = '~' + (totalC * 0.070 * 1.12).toFixed(2).replace('.', ',') + ' kg';
                }
            }
        }

        // Bind Swiper directly to Step 1
        var jumped = false;
        function attachSwiper(sw) {
            if (!sw || sw._ecoSabBound) return;
            sw._ecoSabBound = true;
            if (sw.params) {
                sw.params.preventClicks = false;
                sw.params.preventClicksPropagation = false;
                sw.params.touchStartPreventDefault = false;
                sw.params.simulateTouch = false;
                sw.params.noSwiping = true;
            }
            sw.allowTouchMove = false;
            sw.allowClick = true;
            if (sw.activeIndex === 0 && typeof sw.slideTo === 'function') {
                sw.slideTo(1, 0, false);
                window.scrollTo(0, 0);
            }
            if (typeof sw.update === 'function') sw.update();
            if (typeof sw.updateAutoHeight === 'function') sw.updateAutoHeight(0);
            jumped = true;
            syncAll();

            sw.on('slideChange', function () {
                if (sw.activeIndex === 0 && jumped) {
                    sw.slideTo(1, 0, false);
                    return;
                }
                if (sw.activeIndex === 2) userTouchedLocation = true;
                syncAll();
            });
            sw.on('slideChangeTransitionEnd', function () {
                syncAll();
                if (typeof sw.updateAutoHeight === 'function') sw.updateAutoHeight(180);
            });
        }

        if (swiperEl) {
            if (swiperEl.swiper) {
                attachSwiper(swiperEl.swiper);
            } else {
                var tries = 0;
                var tm = setInterval(function () {
                    tries++;
                    if (swiperEl.swiper) {
                        attachSwiper(swiperEl.swiper);
                        clearInterval(tm);
                    } else if (tries > 30) {
                        clearInterval(tm);
                    }
                }, 100);
            }
        }

        var pObs = document.getElementById('dynamic-price-display');
        if (pObs && window.MutationObserver) {
            new MutationObserver(syncAll).observe(pObs, { childList: true, characterData: true, subtree: true });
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
            setTimeout(syncAll, 20);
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
            syncAll();
        });

        syncRangeTrack();
        syncAll();
    }

    /* ------------------------------------------------------------------------
       5. PRODUCT CARD UPGRADE (Shared by Tienda Sabway, Related & Archive)
       ------------------------------------------------------------------------ */
    function upgradeProductCards(scope) {
        (scope || document).querySelectorAll('.e-loop-item.elementor-2484').forEach(function (card) {
            if (card.dataset.ecoSabCard === '1') return;
            card.dataset.ecoSabCard = '1';

            var titleLink = card.querySelector('.elementor-element-83d832d a, .elementor-element-b8c190b a');
            var titleEl = titleLink || card.querySelector('.elementor-element-83d832d .elementor-heading-title, .elementor-element-b8c190b .elementor-heading-title');
            var rawTitle = titleEl ? (titleEl.textContent || '').trim() : '';
            var href = (titleLink && titleLink.href) || (card.querySelector('a') && card.querySelector('a').href) || '#';

            // Extract voltage tag (e.g., 52V, 48V, 60V)
            var vMatch = rawTitle.match(/\b(12V|24V|36V|48V|52V|60V|72V)\b/i);
            var volt = vMatch ? vMatch[1].toUpperCase() : '';
            if (volt) card.dataset.sabVoltage = volt;

            // Clean crisp title
            if (titleEl && rawTitle) {
                var cleanTitle = rawTitle
                    .replace(/^Bateria\b/i, 'Batería')
                    .replace(/\s*Ecolitio\/Sabway\s*/i, ' ')
                    .replace(/\s*EcoLitio\s*·\s*Sabway\s*/i, ' ')
                    .replace(/\s*EcoLitio\s*Sabway\s*/i, ' ')
                    .replace(/\s{2,}/g, ' ')
                    .trim();
                titleEl.textContent = cleanTitle;
            }

            // Add subtle corner voltage badge on image stage
            var imgBox = card.querySelector('.elementor-element-aeb1453, .elementor-element-9a29317');
            if (imgBox && volt && !imgBox.querySelector('.eco-sab-card-volt')) {
                var badge = document.createElement('span');
                badge.className = 'eco-sab-card-volt';
                badge.textContent = volt;
                imgBox.appendChild(badge);
            }

            // Extract clean price text from the legacy price-in-button widget (4e2df8f)
            var btnWidget = card.querySelector('.elementor-element-4e2df8f');
            var btnAnchor = btnWidget ? btnWidget.querySelector('a.elementor-button') : null;
            var priceText = '';
            if (btnAnchor) {
                var clone = btnAnchor.cloneNode(true);
                clone.querySelectorAll('.screen-reader-text, .elementor-button-icon').forEach(function (n) { n.remove(); });
                priceText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
            }

            var headingWidget = card.querySelector('.elementor-element-83d832d, .elementor-element-b8c190b');
            if (headingWidget && !card.querySelector('.eco-sab-card-sub')) {
                var sub = document.createElement('p');
                sub.className = 'eco-sab-card-sub';
                sub.textContent = 'Celdas LG 21700 · BMS Daly';
                headingWidget.insertAdjacentElement('afterend', sub);
            }

            if (btnWidget && !card.querySelector('.eco-sab-card-footer')) {
                var foot = document.createElement('div');
                foot.className = 'eco-sab-card-footer';
                foot.innerHTML = ''
                    + '<div class="eco-sab-card-price">' + escHtml(priceText || 'Ver tarifa') + '</div>'
                    + '<a href="' + escHtml(href) + '" class="eco-sab-card-cta"><span>Elegir Ah</span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>';
                btnWidget.insertAdjacentElement('afterend', foot);
            }
        });
    }

    function enhanceShopPage() {
        upgradeProductCards(document);

        if (!document.body.classList.contains('eco-portal-sabway--shop')) {
            return;
        }

        var root = document.querySelector('.elementor-3069');
        var container = root ? root.querySelector('.elementor-element-13142ec5 > .e-con-inner') : null;
        if (!container) return;

        var cards = Array.prototype.slice.call(container.querySelectorAll('.e-loop-item.elementor-2484'));
        var voltages = [];
        cards.forEach(function (c) {
            if (c.dataset.sabVoltage && voltages.indexOf(c.dataset.sabVoltage) === -1) {
                voltages.push(c.dataset.sabVoltage);
            }
        });
        voltages.sort(function (a, b) { return parseInt(a, 10) - parseInt(b, 10); });

        // Replace raw "Stock" heading with refined editorial masthead + 1-click voltage filter bar
        var oldHeading = container.querySelector('.elementor-widget-heading');
        if (oldHeading && !container.querySelector('.eco-sab-shop-head')) {
            oldHeading.classList.add('eco-sab-hidden-legacy');

            var head = document.createElement('header');
            head.className = 'eco-sab-shop-head';
            head.innerHTML = ''
                + '<div class="eco-sab-shop-head__top">'
                +   '<div class="eco-sab-shop-head__copy">'
                +     '<h1 class="eco-sab-shop-head__title">Stock <span class="eco-sab-crimson">Sabway.</span></h1>'
                +     '<p class="eco-sab-shop-head__lead">Baterías de litio estándar listas para instalar con celdas LG 21700 y BMS Daly.</p>'
                +   '</div>'
                +   '<a href="' + escHtml(cfg.customBatUrl || '/producto/bateria-sabway/') + '" class="eco-sab-shop-head__cta">'
                +     '<span>Configurar a medida</span>'
                +     '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>'
                +   '</a>'
                + '</div>'
                + '<div class="eco-sab-shop-toolbar">'
                +   '<span id="eco-sab-shop-count" class="eco-sab-shop-count">' + cards.length + ' referencias · 12V – 60V</span>'
                +   '<div class="eco-sab-volt-filters" role="group" aria-label="Filtrar por voltaje">'
                +     '<button type="button" class="eco-sab-volt-pill is-active" data-volt="ALL">Todas</button>'
                +     voltages.map(function (v) { return '<button type="button" class="eco-sab-volt-pill" data-volt="' + v + '">' + v + '</button>'; }).join('')
                +   '</div>'
                + '</div>';
            oldHeading.insertAdjacentElement('afterend', head);

            head.addEventListener('click', function (e) {
                var pill = e.target.closest('.eco-sab-volt-pill');
                if (!pill) return;
                var targetV = pill.dataset.volt;
                head.querySelectorAll('.eco-sab-volt-pill').forEach(function (b) {
                    b.classList.toggle('is-active', b === pill);
                });
                var visible = 0;
                cards.forEach(function (c) {
                    var show = (targetV === 'ALL') || (c.dataset.sabVoltage === targetV);
                    c.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                var cnt = document.getElementById('eco-sab-shop-count');
                if (cnt) {
                    cnt.textContent = targetV === 'ALL'
                        ? (visible + ' referencias · 12V – 60V')
                        : (visible + (visible === 1 ? ' referencia' : ' referencias') + ' en ' + targetV);
                }
            });
        }

        // Bottom quiet bridge card to Custom Battery Configurator
        if (!container.querySelector('.eco-sab-shop-bridge')) {
            var bridge = document.createElement('section');
            bridge.className = 'eco-sab-shop-bridge';
            bridge.innerHTML = ''
                + '<div class="eco-sab-shop-bridge__copy">'
                +   '<h2>¿Necesitas un formato o medidas especiales?</h2>'
                +   '<p>Ensamblamos packs Sabway a medida de 12V a 60V adaptados exactamente al cajón y conectores del patinete.</p>'
                + '</div>'
                + '<a href="' + escHtml(cfg.customBatUrl || '/producto/bateria-sabway/') + '" class="eco-sab-btn-primary">Configurar batería a medida →</a>';
            container.appendChild(bridge);
        }
    }

    /* ------------------------------------------------------------------------
       6. STANDARD BATTERY PDP & REPARACIONES POLISH
       ------------------------------------------------------------------------ */
    function formatEurPrice(val) {
        var n = Number(val);
        if (!isFinite(n)) return '';
        var neg = n < 0 ? '-' : '';
        var parts = Math.abs(n).toFixed(2).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return neg + '€' + parts[0] + ',' + parts[1];
    }

    function stripHtmlText(htmlStr) {
        if (!htmlStr) return '';
        var div = document.createElement('div');
        div.innerHTML = htmlStr;
        return (div.textContent || div.innerText || '').replace(/\s+/g, ' ').trim();
    }

    function formatVariationLabel(attrName, rawText) {
        var txt = (rawText || '').trim();
        if (/amper/i.test(attrName || '') || /^\d+(?:[.,]\d+)?\s*ah$/i.test(txt)) {
            return txt.replace(/^(\d+(?:[.,]\d+)?)\s*ah$/i, '$1 Ah');
        }
        return txt;
    }

    function parseAddonOption(opt, addonName) {
        var rawText = (opt.textContent || '').replace(/\s+/g, ' ').trim();
        var val = opt.value || '';
        var isNone = val === '';
        var dataLabel = (opt.getAttribute('data-label') || '').trim();
        var priceNum = parseFloat(opt.getAttribute('data-price') || opt.getAttribute('data-raw-price') || '0');
        if (!isFinite(priceNum)) priceNum = 0;
        var priceType = (opt.getAttribute('data-price-type') || 'flat_fee').trim();

        var cleanName = dataLabel || rawText.replace(/\s*\(\+[^)]+\)\s*$/, '').trim();
        var lowerAddon = (addonName || '').toLowerCase();

        if (isNone) {
            if (lowerAddon.indexOf('cable') !== -1) cleanName = 'Sin cable';
            else if (lowerAddon.indexOf('bolsa') !== -1) cleanName = 'Sin bolsa';
            else cleanName = cleanName || 'Ninguna';
        } else if (lowerAddon.indexOf('bolsa') !== -1) {
            cleanName = cleanName.replace(/^(\d+(?:[.,]\d+)?)\s*lt?$/i, 'Bolsa $1 L');
        }

        var priceTag = isNone || priceNum <= 0 ? 'Sin extra' : ('+' + formatEurPrice(priceNum));
        return {
            value: val,
            isNone: isNone,
            label: cleanName,
            priceNum: priceNum,
            priceType: priceType,
            priceTag: priceTag,
            disabled: !!opt.disabled
        };
    }

    function upgradeSabwayPdpForm(form) {
        if (!form || form.dataset.ecoSabOpts === '1') return;

        var varSelects = Array.prototype.slice.call(form.querySelectorAll('.variations select'));
        var addonSelects = Array.prototype.slice.call(form.querySelectorAll('.wc-pao-addons-container select.wc-pao-addon-select'));
        if (!varSelects.length && !addonSelects.length) return;

        form.dataset.ecoSabOpts = '1';
        form.classList.add('eco-sab-opts-upgraded');

        var variations = [];
        try {
            var rawJson = form.getAttribute('data-product_variations');
            if (rawJson && rawJson !== 'false') {
                var parsed = JSON.parse(rawJson);
                if (Array.isArray(parsed)) variations = parsed;
            }
        } catch (err) {}

        var COLOR_MAP = {
            negro: '#16181D', black: '#16181D', rojo: '#DC2626', red: '#DC2626',
            azul: '#2563EB', blue: '#2563EB', verde: '#22C55E', green: '#22C55E',
            blanco: '#F3F4F6', white: '#F3F4F6', amarillo: '#EAB308', yellow: '#EAB308',
            gris: '#6B7280', gray: '#6B7280', naranja: '#F97316', orange: '#F97316'
        };

        var checkSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';

        function findVariationByChoice(targetAttr, targetVal) {
            if (!variations.length || !targetVal) return null;
            var currentMap = {};
            varSelects.forEach(function (s) {
                var key = s.getAttribute('data-attribute_name') || s.name;
                if (key) currentMap[key] = s.value || '';
            });
            currentMap[targetAttr] = targetVal;

            var exact = null;
            var partial = null;
            for (var i = 0; i < variations.length; i++) {
                var v = variations[i];
                var attrs = v.attributes || {};
                var matchesTarget = attrs[targetAttr] === targetVal || attrs[targetAttr] === '';
                if (!matchesTarget) continue;

                var allMatch = true;
                Object.keys(currentMap).forEach(function (k) {
                    if (currentMap[k] && attrs[k] && attrs[k] !== currentMap[k]) {
                        allMatch = false;
                    }
                });
                if (allMatch) {
                    exact = v;
                    break;
                }
                if (!partial) partial = v;
            }
            return exact || partial;
        }

        function getActiveVariation() {
            if (!variations.length) return null;
            var currentMap = {};
            var allFilled = true;
            varSelects.forEach(function (s) {
                var key = s.getAttribute('data-attribute_name') || s.name;
                if (!s.value) allFilled = false;
                if (key) currentMap[key] = s.value || '';
            });
            if (!allFilled) return null;
            for (var i = 0; i < variations.length; i++) {
                var v = variations[i];
                var attrs = v.attributes || {};
                var ok = true;
                Object.keys(currentMap).forEach(function (k) {
                    if (attrs[k] && attrs[k] !== currentMap[k]) ok = false;
                });
                if (ok) return v;
            }
            return null;
        }

        var stepCounter = 0;
        var variationWidgets = [];
        var addonWidgets = [];

        // 6A. Upgrade Variation Selects (e.g. Amperios: 5 Ah .. 40 Ah with live prices)
        varSelects.forEach(function (sel) {
            var realOpts = Array.prototype.slice.call(sel.options).filter(function (o) { return o.value !== ''; });
            if (!realOpts.length || realOpts.length > 16) return;

            stepCounter++;
            var stepNum = (stepCounter < 10 ? '0' : '') + stepCounter;
            var attrName = sel.getAttribute('data-attribute_name') || sel.name || '';
            var rowWrap = sel.closest('.variations > div, .variations tr') || sel.parentElement;
            var rawLblEl = rowWrap ? rowWrap.querySelector('.label label, th.label label, label') : null;
            var labelText = rawLblEl ? rawLblEl.textContent.trim() : 'Opción';
            var isColor = /color/i.test(attrName + ' ' + labelText);

            if (rowWrap) rowWrap.classList.add('eco-sab-var-row');
            sel.classList.add('eco-sab-opt-native');
            sel.setAttribute('tabindex', '-1');
            sel.setAttribute('aria-hidden', 'true');

            var block = document.createElement('div');
            block.className = 'eco-sab-opt-block eco-sab-opt-block--variation';

            var head = document.createElement('div');
            head.className = 'eco-sab-opt-head';
            head.innerHTML = ''
                + '<div class="eco-sab-opt-head__left">'
                +   '<span class="eco-sab-opt-step">' + stepNum + '</span>'
                +   '<span class="eco-sab-opt-title">' + escHtml(labelText) + '</span>'
                + '</div>'
                + '<div class="eco-sab-opt-head__right">'
                +   '<span class="eco-sab-opt-pill is-required">Obligatorio</span>'
                +   '<button type="button" class="eco-sab-opt-clear" hidden>Limpiar</button>'
                + '</div>';
            block.appendChild(head);

            var grid = document.createElement('div');
            grid.className = 'eco-sab-amp-grid' + (realOpts.length <= 4 ? ' is-compact-row' : '');
            grid.setAttribute('role', 'radiogroup');
            grid.setAttribute('aria-label', labelText);
            block.appendChild(grid);

            sel.parentNode.insertBefore(block, sel);

            var statusPill = head.querySelector('.eco-sab-opt-pill');
            var clearBtn = head.querySelector('.eco-sab-opt-clear');

            clearBtn.addEventListener('click', function () {
                var nativeReset = form.querySelector('a.reset_variations');
                if (nativeReset) {
                    nativeReset.click();
                } else {
                    sel.value = '';
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                    if (window.jQuery) window.jQuery(sel).trigger('change');
                }
                setTimeout(syncFormState, 25);
            });

            function renderVariationCards() {
                var opts = Array.prototype.slice.call(sel.options).filter(function (o) { return o.value !== ''; });
                var currentVal = sel.value || '';
                grid.innerHTML = '';

                opts.forEach(function (opt) {
                    var vObj = findVariationByChoice(attrName, opt.value);
                    var displayLabel = formatVariationLabel(attrName, opt.textContent);
                    var isSelected = currentVal === opt.value;
                    var isDisabled = !!opt.disabled || (vObj && (vObj.is_in_stock === false || vObj.is_purchasable === false));
                    var priceLabel = '';
                    if (vObj) {
                        var fromHtml = stripHtmlText(vObj.price_html);
                        priceLabel = fromHtml || formatEurPrice(vObj.display_price);
                    }

                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'eco-sab-amp-card'
                        + (isSelected ? ' is-selected' : '')
                        + (isDisabled ? ' is-disabled' : '');
                    btn.setAttribute('role', 'radio');
                    btn.setAttribute('aria-checked', isSelected ? 'true' : 'false');
                    btn.disabled = isDisabled;
                    btn.dataset.value = opt.value;

                    var swatchHtml = '';
                    if (isColor) {
                        var hex = COLOR_MAP[displayLabel.toLowerCase().split(/[\s,/(-]/)[0]] || '';
                        if (hex) {
                            swatchHtml = '<span class="eco-sab-amp-card__swatch" style="background:' + hex + '"></span>';
                        }
                    }

                    btn.innerHTML = ''
                        + '<span class="eco-sab-amp-card__check" aria-hidden="true">' + checkSvg + '</span>'
                        + '<span class="eco-sab-amp-card__top">' + swatchHtml + '<span class="eco-sab-amp-card__val">' + escHtml(displayLabel) + '</span></span>'
                        + (isDisabled
                            ? '<span class="eco-sab-amp-card__price is-oos">Agotado</span>'
                            : (priceLabel ? '<span class="eco-sab-amp-card__price">' + escHtml(priceLabel) + '</span>' : ''));

                    btn.addEventListener('click', function () {
                        if (isDisabled) return;
                        if (sel.value !== opt.value) {
                            sel.value = opt.value;
                            sel.dispatchEvent(new Event('change', { bubbles: true }));
                            if (window.jQuery) window.jQuery(sel).trigger('change');
                        }
                        syncFormState();
                        setTimeout(syncFormState, 40);
                    });

                    grid.appendChild(btn);
                });

                if (currentVal) {
                    statusPill.hidden = true;
                    clearBtn.hidden = false;
                } else {
                    statusPill.textContent = 'Obligatorio';
                    statusPill.hidden = false;
                    statusPill.classList.add('is-required');
                    statusPill.classList.remove('is-active');
                    clearBtn.hidden = true;
                }
            }

            variationWidgets.push({ select: sel, attrName: attrName, labelText: labelText, render: renderVariationCards });
        });

        // 6B. Upgrade WooCommerce Product Add-Ons Selects (Agregar Cable, Agregar Bolsa, etc.)
        addonSelects.forEach(function (sel) {
            var container = sel.closest('.wc-pao-addon-container');
            var rawLabel = container ? container.querySelector('.wc-pao-addon-name') : null;
            var addonName = rawLabel
                ? ((rawLabel.getAttribute('data-addon-name') || rawLabel.textContent || '').trim())
                : 'Extra opcional';

            var parsedOpts = Array.prototype.slice.call(sel.options).map(function (o) {
                return parseAddonOption(o, addonName);
            });
            if (!parsedOpts.length || parsedOpts.length > 8) return;

            stepCounter++;
            var stepNum = (stepCounter < 10 ? '0' : '') + stepCounter;
            if (container) container.classList.add('eco-sab-addon-upgraded');
            sel.classList.add('eco-sab-opt-native');
            sel.setAttribute('tabindex', '-1');
            sel.setAttribute('aria-hidden', 'true');

            var lowerName = addonName.toLowerCase();
            var allShort = parsedOpts.every(function (o) { return o.label.length <= 12; });
            var isCompactGrid = (lowerName.indexOf('bolsa') !== -1 || allShort) && parsedOpts.length <= 4;

            var block = document.createElement('div');
            block.className = 'eco-sab-opt-block eco-sab-opt-block--addon';

            var head = document.createElement('div');
            head.className = 'eco-sab-opt-head';
            head.innerHTML = ''
                + '<div class="eco-sab-opt-head__left">'
                +   '<span class="eco-sab-opt-step">' + stepNum + '</span>'
                +   '<span class="eco-sab-opt-title">' + escHtml(addonName) + '</span>'
                +   '<span class="eco-sab-opt-tag">Opcional</span>'
                + '</div>';
            block.appendChild(head);

            var grid = document.createElement('div');
            grid.className = isCompactGrid ? 'eco-sab-addon-grid is-compact' : 'eco-sab-addon-grid is-cards';
            grid.setAttribute('role', 'radiogroup');
            grid.setAttribute('aria-label', addonName);
            block.appendChild(grid);

            sel.parentNode.insertBefore(block, sel);

            function renderAddonCards() {
                var currentVal = sel.value || '';
                var optsNow = Array.prototype.slice.call(sel.options).map(function (o) {
                    return parseAddonOption(o, addonName);
                });
                grid.innerHTML = '';

                optsNow.forEach(function (item) {
                    var isSelected = currentVal === item.value;

                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'eco-sab-addon-card'
                        + (isCompactGrid ? ' is-compact' : '')
                        + (item.isNone ? ' is-none' : '')
                        + (isSelected ? ' is-selected' : '')
                        + (item.disabled ? ' is-disabled' : '');
                    btn.setAttribute('role', 'radio');
                    btn.setAttribute('aria-checked', isSelected ? 'true' : 'false');
                    btn.disabled = item.disabled;
                    btn.dataset.value = item.value;

                    if (isCompactGrid) {
                        btn.innerHTML = ''
                            + '<span class="eco-sab-amp-card__check" aria-hidden="true">' + checkSvg + '</span>'
                            + '<span class="eco-sab-addon-card__label">' + escHtml(item.label) + '</span>'
                            + '<span class="eco-sab-addon-card__price' + (item.isNone ? ' is-muted' : '') + '">' + escHtml(item.priceTag) + '</span>';
                    } else {
                        btn.innerHTML = ''
                            + '<span class="eco-sab-addon-card__left">'
                            +   '<span class="eco-sab-addon-radio" aria-hidden="true"></span>'
                            +   '<span class="eco-sab-addon-card__label">' + escHtml(item.label) + '</span>'
                            + '</span>'
                            + '<span class="eco-sab-addon-card__price' + (item.isNone ? ' is-muted' : '') + '">' + escHtml(item.priceTag) + '</span>';
                    }

                    btn.addEventListener('click', function () {
                        if (item.disabled) return;
                        if (sel.value !== item.value) {
                            sel.value = item.value;
                            sel.dispatchEvent(new Event('change', { bubbles: true }));
                            if (window.jQuery) {
                                window.jQuery(sel).trigger('change');
                                window.jQuery(form).trigger('woocommerce-product-addons-update');
                            }
                        }
                        syncFormState();
                        setTimeout(syncFormState, 40);
                    });

                    grid.appendChild(btn);
                });
            }

            addonWidgets.push({ select: sel, name: addonName, render: renderAddonCards });
        });

        // 6C. Live Configuration Summary Card above Quantity & CTA
        var addToCartWrap = form.querySelector('.woocommerce-variation-add-to-cart') || form.querySelector('.single_variation_wrap');
        var summaryBox = form.querySelector('.eco-sab-pdp-summary');
        if (addToCartWrap && !summaryBox) {
            summaryBox = document.createElement('div');
            summaryBox.className = 'eco-sab-pdp-summary';
            summaryBox.setAttribute('aria-live', 'polite');
            addToCartWrap.parentNode.insertBefore(summaryBox, addToCartWrap);
        }

        // 6D. Tactile Quantity Stepper (- 1 +) aligned flush with Add to Cart button
        var qtyBox = form.querySelector('.quantity');
        var qtyInput = qtyBox ? qtyBox.querySelector('input.qty') : null;
        if (qtyBox && qtyInput && qtyBox.dataset.sabPdpQty !== '1') {
            qtyBox.dataset.sabPdpQty = '1';
            qtyBox.classList.add('eco-sab-pdp-qty');

            var minusBtn = document.createElement('button');
            minusBtn.type = 'button';
            minusBtn.className = 'eco-sab-pdp-qty__btn';
            minusBtn.textContent = '−';
            minusBtn.setAttribute('aria-label', 'Disminuir cantidad');

            var plusBtn = document.createElement('button');
            plusBtn.type = 'button';
            plusBtn.className = 'eco-sab-pdp-qty__btn';
            plusBtn.textContent = '+';
            plusBtn.setAttribute('aria-label', 'Aumentar cantidad');

            qtyBox.insertBefore(minusBtn, qtyInput);
            qtyBox.appendChild(plusBtn);

            function stepQty(delta) {
                var cur = parseInt(qtyInput.value, 10) || 1;
                var min = parseInt(qtyInput.min, 10) || 1;
                var max = qtyInput.max ? parseInt(qtyInput.max, 10) : 999;
                var next = Math.max(min, Math.min(isFinite(max) ? max : 999, cur + delta));
                if (next === cur) return;
                qtyInput.value = String(next);
                qtyInput.dispatchEvent(new Event('input', { bubbles: true }));
                qtyInput.dispatchEvent(new Event('change', { bubbles: true }));
                if (window.jQuery) window.jQuery(qtyInput).trigger('change');
                syncFormState();
            }

            minusBtn.addEventListener('click', function () { stepQty(-1); });
            plusBtn.addEventListener('click', function () { stepQty(1); });
            qtyInput.addEventListener('input', syncFormState);
            qtyInput.addEventListener('change', syncFormState);
        }

        var submitBtn = form.querySelector('button.single_add_to_cart_button');
        var baseSubmitText = submitBtn ? (submitBtn.textContent || 'Añadir al carrito').trim() : 'Añadir al carrito';

        function syncFormState() {
            variationWidgets.forEach(function (w) { w.render(); });
            addonWidgets.forEach(function (w) { w.render(); });

            var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
            var activeVar = getActiveVariation();

            var selectedAddons = [];
            var addonsTotal = 0;
            addonWidgets.forEach(function (w) {
                var opt = w.select.options[w.select.selectedIndex];
                if (!opt || !opt.value) return;
                var info = parseAddonOption(opt, w.name);
                if (!info.isNone && info.priceNum > 0) {
                    var lineCost = info.priceType === 'flat_fee' ? info.priceNum : (info.priceNum * qty);
                    addonsTotal += lineCost;
                    selectedAddons.push({
                        label: info.label,
                        cost: lineCost,
                        priceTag: '+' + formatEurPrice(lineCost)
                    });
                }
            });

            if (summaryBox) {
                if (!activeVar) {
                    summaryBox.classList.remove('is-ready');
                    summaryBox.classList.add('is-pending');
                    var extrasHint = selectedAddons.length
                        ? ('<div class="eco-sab-pdp-summary__hint">Extras activos: '
                            + selectedAddons.map(function (a) { return '<strong>' + escHtml(a.label) + '</strong> (' + escHtml(a.priceTag) + ')'; }).join(' · ')
                            + '</div>')
                        : '';
                    summaryBox.innerHTML = ''
                        + '<div class="eco-sab-pdp-summary__prompt">'
                        +   '<span class="eco-sab-pdp-summary__dot" aria-hidden="true"></span>'
                        +   '<span>Selecciona los <strong>Amperios</strong> arriba para ver el total exacto y habilitar el pedido.</span>'
                        + '</div>'
                        + extrasHint;
                } else {
                    summaryBox.classList.add('is-ready');
                    summaryBox.classList.remove('is-pending');

                    var baseUnitPrice = parseFloat(activeVar.display_price || 0);
                    if (!isFinite(baseUnitPrice)) baseUnitPrice = 0;
                    var baseSubtotal = baseUnitPrice * qty;
                    var grandTotal = baseSubtotal + addonsTotal;

                    var chosenLabels = variationWidgets.map(function (w) {
                        var o = w.select.options[w.select.selectedIndex];
                        return o && o.value ? formatVariationLabel(w.attrName, o.textContent) : '';
                    }).filter(Boolean).join(' · ');

                    var rowsHtml = '<div class="eco-sab-pdp-summary__row">'
                        + '<span>Batería' + (chosenLabels ? (' · <strong>' + escHtml(chosenLabels) + '</strong>') : '') + (qty > 1 ? (' × ' + qty) : '') + '</span>'
                        + '<span>' + escHtml(formatEurPrice(baseSubtotal)) + '</span>'
                        + '</div>';

                    selectedAddons.forEach(function (a) {
                        rowsHtml += '<div class="eco-sab-pdp-summary__row is-addon">'
                            + '<span>' + escHtml(a.label) + '</span>'
                            + '<span>' + escHtml(a.priceTag) + '</span>'
                            + '</div>';
                    });

                    summaryBox.innerHTML = ''
                        + '<div class="eco-sab-pdp-summary__lines">' + rowsHtml + '</div>'
                        + '<div class="eco-sab-pdp-summary__total">'
                        +   '<div><span class="eco-sab-pdp-summary__total-lbl">Total configurado</span><span class="eco-sab-pdp-summary__tax">IVA incluido</span></div>'
                        +   '<strong class="eco-sab-pdp-summary__amount">' + escHtml(formatEurPrice(grandTotal)) + '</strong>'
                        + '</div>';
                }
            }

            if (submitBtn) {
                if (activeVar) {
                    var unitP = parseFloat(activeVar.display_price || 0);
                    var totalP = (isFinite(unitP) ? unitP * qty : 0) + addonsTotal;
                    submitBtn.textContent = baseSubmitText + ' · ' + formatEurPrice(totalP);
                } else {
                    submitBtn.textContent = 'Selecciona amperios';
                }
            }
        }

        if (window.jQuery) {
            window.jQuery(form).on('found_variation reset_data hide_variation woocommerce_update_variation_values woocommerce-product-addons-update', function () {
                setTimeout(syncFormState, 20);
            });
        }
        varSelects.concat(addonSelects).forEach(function (s) {
            s.addEventListener('change', function () { setTimeout(syncFormState, 15); });
        });

        syncFormState();
    }

    function enhanceStandardPdp() {
        if (!document.body.classList.contains('eco-portal-sabway--pdp')) return;

        document.querySelectorAll('h1.product_title, .elementor-widget-woocommerce-product-title h1').forEach(function (h1) {
            h1.textContent = (h1.textContent || '')
                .replace(/^Bateria\b/i, 'Batería')
                .replace(/Ecolitio\/Sabway/i, 'EcoLitio · Sabway')
                .trim();

            if (h1.parentNode && !h1.parentNode.querySelector('.eco-sab-pdp-back')) {
                var back = document.createElement('a');
                back.className = 'eco-sab-pdp-back';
                back.href = cfg.shopUrl || '/tienda-sabway/';
                back.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg><span>Volver a Stock Sabway</span>';
                h1.parentNode.insertBefore(back, h1);
            }
        });

        // Fix known cell capacity typo in short description specs table (5 mAh -> 5.000 mAh)
        document.querySelectorAll('.elementor-2553 .elementor-element-a63fbb4 td, .elementor-2553 .elementor-element-a63fbb4 p').forEach(function (el) {
            if (el.textContent && el.textContent.trim() === '5 mAh') {
                el.textContent = '5.000 mAh';
            }
        });

        // Upgrade every standard battery variation/add-on form (Desktop, Tablet & Mobile)
        document.querySelectorAll('.elementor-2553 form.variations_form.cart, .elementor-2553 form.cart').forEach(upgradeSabwayPdpForm);
    }

    /* ------------------------------------------------------------------------
       6B. SABWAY SIDE MINI-CART DRAWER HEADER & LIVE COUNT SYNC
       ------------------------------------------------------------------------ */
    function enhanceMiniCart() {
        var widget = document.querySelector('.eco-b2b-topbar-sabway .elementor-element-6472cee');
        if (!widget) return;

        function syncMiniCartDrawer() {
            var main = widget.querySelector('.elementor-menu-cart__main');
            var closeBtn = main ? main.querySelector('.elementor-menu-cart__close-button') : null;
            if (!main || !closeBtn) return;

            var head = main.querySelector('.eco-sab-mc-head');
            if (!head) {
                head = document.createElement('div');
                head.className = 'eco-sab-mc-head';
                head.innerHTML = ''
                    + '<div class="eco-sab-mc-head__title-group">'
                    +   '<span class="eco-sab-mc-head__title">Tu carrito</span>'
                    +   '<span class="eco-sab-mc-head__count" id="eco-sab-mc-count"></span>'
                    + '</div>';
                closeBtn.parentNode.insertBefore(head, closeBtn);
                head.appendChild(closeBtn);
            }

            // Sync live item count badge from topbar qty bubble or rendered cart rows
            var qtyEl = widget.querySelector('.elementor-button-icon-qty');
            var totalQty = qtyEl ? parseInt(qtyEl.getAttribute('data-counter') || qtyEl.textContent, 10) : NaN;
            if (isNaN(totalQty)) {
                totalQty = main.querySelectorAll('.elementor-menu-cart__product').length;
            }
            var countEl = head.querySelector('#eco-sab-mc-count');
            if (countEl) {
                if (totalQty > 0) {
                    countEl.textContent = totalQty === 1 ? '1 artículo' : (totalQty + ' artículos');
                    countEl.style.display = 'inline-flex';
                } else {
                    countEl.style.display = 'none';
                }
            }

            // Clean product titles inside mini-cart items
            main.querySelectorAll('.elementor-menu-cart__product-name > a').forEach(function (a) {
                if (a.dataset.sabMcTitle === '1') return;
                a.dataset.sabMcTitle = '1';
                a.textContent = (a.textContent || '')
                    .replace(/^Bateria\b/i, 'Batería')
                    .replace(/Ecolitio\/Sabway/i, 'EcoLitio · Sabway')
                    .trim();
            });
        }

        syncMiniCartDrawer();

        if (window.jQuery) {
            window.jQuery(document.body).on('wc_fragments_refreshed wc_fragments_loaded added_to_cart removed_from_cart', function () {
                setTimeout(syncMiniCartDrawer, 80);
            });
        }

        var toggle = widget.querySelector('.elementor-menu-cart__toggle_button');
        if (toggle) {
            toggle.addEventListener('click', function () {
                setTimeout(syncMiniCartDrawer, 60);
            });
        }
    }

    function enhanceReparacionesPage() {
        if (!document.body.classList.contains('eco-portal-sabway--reparaciones')) return;

        var sec = document.querySelector('.eco-repara-root-sabway');
        if (!sec) return;

        // Remove raw legacy tool icon inside button for crisp minimalist button
        sec.querySelectorAll('.elementor-button-icon').forEach(function (ic) {
            ic.style.display = 'none';
        });

        var submitBtnText = sec.querySelector('button[type="submit"] .elementor-button-text');
        if (submitBtnText && /^enviar$/i.test(submitBtnText.textContent.trim())) {
            submitBtnText.textContent = 'Enviar solicitud';
        }
    }

    /* ------------------------------------------------------------------------
       7. PRECISION CART PAGE (/carrito/)
       ------------------------------------------------------------------------ */
    function enhanceCartPage() {
        if (!document.body.classList.contains('eco-portal-sabway--cart')) return;

        var emptyBtn = document.querySelector('.elementor-3101 a.elementor-button');
        if (emptyBtn && cfg.shopUrl) {
            emptyBtn.href = cfg.shopUrl;
            var txt = emptyBtn.querySelector('.elementor-button-text');
            if (txt) txt.textContent = 'Explorar catálogo Sabway';
        }

        function hydrateCart() {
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
                        if (upd) { upd.disabled = false; upd.click(); }
                    }, 350);
                }
                minus.addEventListener('click', function () { bump(-1); });
                plus.addEventListener('click', function () { bump(1); });
            });

            var shippingList = document.querySelector('#shipping_method');
            if (shippingList) {
                shippingList.querySelectorAll('li').forEach(function (li) {
                    var radio = li.querySelector('input.shipping_method');
                    if (radio) li.classList.toggle('is-selected', radio.checked);
                    if (li.dataset.sabBound === '1') return;
                    li.dataset.sabBound = '1';
                    li.addEventListener('click', function (e) {
                        var r = li.querySelector('input.shipping_method');
                        if (!r || e.target === r || e.target.closest('label')) return;
                        r.checked = true;
                        r.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                });
            }

            var couponBox = document.querySelector('.elementor-2115 .coupon');
            if (couponBox && !couponBox.querySelector('.eco-sab-coupon-prompt')) {
                var p = document.createElement('span');
                p.className = 'eco-sab-coupon-prompt';
                p.textContent = '¿Tienes un código promocional?';
                couponBox.insertBefore(p, couponBox.firstChild);
            }
        }

        hydrateCart();
        if (window.jQuery) {
            window.jQuery(document.body).on('updated_cart_totals updated_wc_div wc_fragments_refreshed', function () {
                setTimeout(hydrateCart, 60);
            });
        }
    }

    /* ========================================================================
       9B. CHECKOUT — Hide orphan Stripe Express "— O —" when no Express buttons render
       ======================================================================== */
    function enhanceCheckoutPage() {
        if (!document.body.classList.contains('eco-portal-sabway--checkout')) return;

        function syncExpressSeparator() {
            var sep = document.getElementById('wc-stripe-express-checkout-button-separator');
            var el = document.getElementById('wc-stripe-express-checkout-element');
            if (!sep) return;
            var iframes = el ? el.querySelectorAll('iframe') : [];
            var maxIframeH = 0;
            for (var i = 0; i < iframes.length; i++) {
                var h = iframes[i].getBoundingClientRect().height || 0;
                if (h > maxIframeH) maxIframeH = h;
            }
            var hasVisibleBtn = maxIframeH >= 20;
            sep.setAttribute('data-eco-empty', hasVisibleBtn ? '0' : '1');
        }

        syncExpressSeparator();
        setTimeout(syncExpressSeparator, 600);
        setTimeout(syncExpressSeparator, 1800);
        setTimeout(syncExpressSeparator, 3500);

        var el = document.getElementById('wc-stripe-express-checkout-element');
        if (el && typeof ResizeObserver !== 'undefined') {
            try {
                new ResizeObserver(syncExpressSeparator).observe(el);
            } catch (e) {}
        }
        if (window.jQuery) {
            window.jQuery(document.body).on('updated_checkout', function () {
                setTimeout(syncExpressSeparator, 250);
            });
        }
    }

    function init() {
        enhanceHeader();
        enhanceMiniCart();
        enhanceLoginPage();
        enhanceAccountDashboard();
        enhanceCustomBatteryStudio();
        enhanceShopPage();
        enhanceStandardPdp();
        enhanceReparacionesPage();
        enhanceCartPage();
        enhanceCheckoutPage();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
