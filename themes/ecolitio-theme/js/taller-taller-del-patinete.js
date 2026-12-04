/**
 * Taller del Patinete — Minimalist Architectural B2B Portal (`taller-taller-del-patinete.js`)
 *
 * Strictly scoped to `body.eco-portal-tdp`.
 * Signature Accent: TDP Volt Leaf Green (#8FBE21) on Minimalist Obsidian (#07080B).
 *
 * Modules:
 *   1. Architectural Header (co-brand logos, clean active nav, scroll state)
 *   2. Open Minimalist Login (/taller-del-patinete-login/, Page 3780)
 *   3. Elevated Left-Sidebar Mi Cuenta + All Subpages (/mi-cuenta/, Template 3888)
 *   4. Full Studio Configurator (/producto/bateria-taller-del-patinete/, Product 3870 / Tpl 3872)
 *   5. Editorial 3-Col Stock Catalog (/tienda-taller-del-patinete/, Page 3852) + Standard Battery PDPs
 *   6. Clean Laboratory Repairs (/producto/reparaciones/, .eco-repara-root-tdp)
 *   7. Precision Cart (/carrito/, Page 2115)
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-portal-tdp')) {
        return;
    }

    document.documentElement.setAttribute('data-eco-b2b-portal', 'patinete');

    var cfg = window.ecoTdpPortal || {};

    function escHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /* ------------------------------------------------------------------------
       1. ARCHITECTURAL HEADER (Co-Brand Logos, Clean Active State)
       ------------------------------------------------------------------------ */
    function enhanceHeader() {
        var tdpLogoImg = document.querySelector('.eco-b2b-header-tdp .elementor-element-e6112d8 img');
        if (tdpLogoImg && cfg.brandLogoUrl) {
            tdpLogoImg.removeAttribute('srcset');
            tdpLogoImg.removeAttribute('sizes');
            tdpLogoImg.src = cfg.brandLogoUrl;
            tdpLogoImg.alt = 'Taller del Patinete';
        }

        var ecoLogoImg = document.querySelector('.eco-b2b-header-tdp .elementor-element-4673ccf img');
        if (ecoLogoImg && cfg.ecoWhiteLogoUrl) {
            ecoLogoImg.removeAttribute('srcset');
            ecoLogoImg.removeAttribute('sizes');
            ecoLogoImg.src = cfg.ecoWhiteLogoUrl;
            ecoLogoImg.alt = 'EcoLitio';
        }

        var navFix = {
            'fabrica tu bateria': 'Batería a medida',
            'bateria a medida': 'Batería a medida',
            'repara tu bateria': 'Repara tu batería',
            'baterias estándar': 'Baterías estándar',
            'baterias estandar': 'Baterías estándar',
            'pedidos hechos': 'Mis pedidos'
        };
        var currentPath = (window.location.pathname || '/').replace(/\/+$/, '') || '/';
        document.querySelectorAll('.eco-b2b-header-tdp .elementor-nav-menu a').forEach(function (a) {
            var key = (a.textContent || '').trim().toLowerCase();
            if (navFix[key]) {
                a.textContent = navFix[key];
            }
            try {
                var linkPath = new URL(a.href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
                if (linkPath === currentPath) {
                    a.classList.add('eco-tdp-nav-active');
                }
            } catch (err) {}
        });

        document.querySelectorAll('.eco-b2b-header-tdp input[type="search"]').forEach(function (inp) {
            inp.placeholder = 'Buscar batería o voltaje...';
        });

        function syncScroll() {
            document.body.classList.toggle('eco-scrolled', window.scrollY > 14);
        }
        syncScroll();
        window.addEventListener('scroll', syncScroll, { passive: true });
    }

    /* ------------------------------------------------------------------------
       2. OPEN MINIMALIST LOGIN (/taller-del-patinete-login/, Page 3780)
       ------------------------------------------------------------------------ */
    function enhanceLoginPage() {
        if (!document.body.classList.contains('eco-portal-tdp--login')) {
            return;
        }

        var root = document.querySelector('.elementor-3780');
        if (!root) return;

        var logoImg = root.querySelector('.elementor-element-186f537 img');
        if (logoImg && cfg.brandLogoUrl) {
            logoImg.removeAttribute('srcset');
            logoImg.removeAttribute('sizes');
            logoImg.src = cfg.brandLogoUrl;
            logoImg.alt = 'Taller del Patinete';
            logoImg.classList.add('eco-tdp-login-wordmark');
        }

        var headingWidget = root.querySelector('.elementor-element-f08cc6f');
        if (headingWidget) {
            var h = headingWidget.querySelector('.elementor-heading-title');
            if (h) {
                h.textContent = 'Taller del Patinete';
            }
            if (!root.querySelector('.eco-tdp-login-subtitle')) {
                var sub = document.createElement('p');
                sub.className = 'eco-tdp-login-subtitle';
                sub.textContent = 'Inicia sesión para acceder a tu cuenta Taller del Patinete.';
                headingWidget.insertAdjacentElement('afterend', sub);
            }
        }

        var userLabel = root.querySelector('label[for^="user-"]');
        if (userLabel) {
            userLabel.textContent = 'Correo electrónico o usuario';
        }
        var userInput = root.querySelector('input[name="log"]');
        if (userInput) {
            userInput.placeholder = 'taller@tallerdelpatinete.com';
        }

        var passInput = root.querySelector('input[name="pwd"]');
        if (passInput) {
            passInput.placeholder = 'Introduce tu contraseña';
            var passGroup = passInput.closest('.elementor-field-group');
            if (passGroup) {
                var passLabel = passGroup.querySelector('label');
                if (passLabel && cfg.lostPassUrl && !passGroup.querySelector('.eco-tdp-label-row')) {
                    var labelRow = document.createElement('div');
                    labelRow.className = 'eco-tdp-label-row';
                    passLabel.parentNode.insertBefore(labelRow, passLabel);
                    labelRow.appendChild(passLabel);

                    var lp = document.createElement('a');
                    lp.className = 'eco-tdp-lost-pass';
                    lp.href = cfg.lostPassUrl;
                    lp.textContent = '¿Olvidaste tu contraseña?';
                    labelRow.appendChild(lp);
                }

                if (!passGroup.querySelector('.eco-tdp-pass-wrap')) {
                    var wrap = document.createElement('div');
                    wrap.className = 'eco-tdp-pass-wrap';
                    passInput.parentNode.insertBefore(wrap, passInput);
                    wrap.appendChild(passInput);

                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'eco-tdp-pass-toggle';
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
        if (loginWidget && cfg.talleresUrl && !root.querySelector('.eco-tdp-login-back')) {
            var foot = document.createElement('div');
            foot.className = 'eco-tdp-login-back';
            foot.innerHTML = '<a href="' + cfg.talleresUrl + '"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg><span>Volver a Talleres Afiliados</span></a>';
            loginWidget.insertAdjacentElement('afterend', foot);
        }
    }

    /* ------------------------------------------------------------------------
       3. MI CUENTA: ELEVATED LEFT SIDEBAR + FAITHFUL ORIGINAL 3D DASHBOARD + ALL SUBPAGES
       ------------------------------------------------------------------------ */
    function enhanceAccountDashboard() {
        if (!document.body.classList.contains('eco-portal-tdp--account')) {
            return;
        }

        var nav = document.querySelector('.eco-account-root-tdp nav.woocommerce-MyAccount-navigation');
        var userName = (cfg.userName || 'Taller del Patinete').trim();
        var logoUrl = cfg.brandLogoUrl || '/wp-content/uploads/2026/02/Logo-TDP-394@3x.webp';

        if (nav && !nav.dataset.ecoSidebarUpgraded) {
            nav.dataset.ecoSidebarUpgraded = '1';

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
                a.innerHTML = '<span class="eco-tdp-nav-ico" aria-hidden="true">' + svgMarkup + '</span><span class="eco-tdp-nav-lbl">' + escHtml(labelText) + '</span>';
            });
        }

        // Clean Orders table button label & status pill badges
        document.querySelectorAll('.eco-account-root-tdp .woocommerce-orders-table a.woocommerce-button.view').forEach(function (btn) {
            if (!btn.dataset.ecoClean) {
                btn.dataset.ecoClean = '1';
                btn.innerHTML = '<span>Ver pedido</span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
            }
        });
        document.querySelectorAll('.eco-account-root-tdp .woocommerce-orders-table td.woocommerce-orders-table__cell-order-status').forEach(function (td) {
            if (td.querySelector('.eco-tdp-status-badge')) return;
            var txt = (td.textContent || '').trim();
            if (!txt) return;
            var low = txt.toLowerCase();
            var cls = 'eco-tdp-status-badge';
            if (low.indexOf('complet') !== -1) cls += ' is-completed';
            else if (low.indexOf('proces') !== -1) cls += ' is-processing';
            else if (low.indexOf('cancel') !== -1 || low.indexOf('fall') !== -1) cls += ' is-cancelled';
            td.innerHTML = '<span class="' + cls + '">' + escHtml(txt) + '</span>';
        });

        // Clean "Editar" pill text on Address cards
        document.querySelectorAll('.eco-account-root-tdp .woocommerce-Addresses .woocommerce-Address-title a.edit').forEach(function (a) {
            if (!a.dataset.ecoEditClean) {
                a.dataset.ecoEditClean = '1';
                a.textContent = 'Editar';
            }
        });

        // Architectural section headers for all right-side Mi cuenta subpages
        var accContent = document.querySelector('.eco-account-root-tdp .woocommerce-MyAccount-content');
        if (accContent && !accContent.querySelector('.elementor-3888') && !accContent.querySelector('.eco-tdp-sub-head')) {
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
                subHead.className = 'eco-tdp-sub-head';
                subHead.innerHTML = ''
                    + (backHref ? ('<a href="' + escHtml(backHref) + '" class="eco-tdp-sub-head__back"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg><span>' + escHtml(backLabel) + '</span></a>') : '')
                    + '<h1>' + escHtml(title) + '</h1><p>' + escHtml(subtitle) + '</p>';
                accContent.insertBefore(subHead, accContent.firstChild);
            }
        }

        // Faithful minimalist refinement of the original TDP dashboard (preserving original 3D illustrations!)
        var dashRoot = document.querySelector('.eco-account-root-tdp .elementor-3888');
        if (dashRoot && !dashRoot.dataset.ecoTdpMinimal) {
            dashRoot.dataset.ecoTdpMinimal = '1';

            var customUrl = cfg.customBatUrl || '/producto/bateria-taller-del-patinete/';
            var repairUrl = cfg.repairUrl || '/producto/reparaciones/';
            var shopUrl = cfg.shopUrl || '/tienda-taller-del-patinete/';
            var imgSpark = '/wp-content/uploads/2026/02/Object-2.png';
            var imgTool = '/wp-content/uploads/2026/02/Object-1.png';
            var imgStock = '/wp-content/uploads/2026/02/Object.png';

            dashRoot.innerHTML = ''
                + '<section class="eco-tdp-dash" aria-label="Panel principal Taller del Patinete">'
                +   '<header class="eco-tdp-dash__header">'
                +     '<img src="' + logoUrl + '" alt="Taller del Patinete" class="eco-tdp-dash__logo">'
                +     '<h1 class="eco-tdp-dash__title">Hola, ' + escHtml(userName) + '</h1>'
                +     '<p class="eco-tdp-dash__lead">Tu energía está al 100%</p>'
                +   '</header>'
                +   '<div class="eco-tdp-dash__grid">'
                +     '<a href="' + customUrl + '" class="eco-tdp-tile is-featured">'
                +       '<div class="eco-tdp-tile__media">'
                +         '<img src="' + imgSpark + '" alt="Fabricar batería" loading="eager" decoding="async">'
                +       '</div>'
                +       '<div class="eco-tdp-tile__body">'
                +         '<h2>Fabricar batería</h2>'
                +         '<p>Diseña tu batería a medida</p>'
                +       '</div>'
                +       '<span class="eco-tdp-tile__btn is-primary">Empezar</span>'
                +     '</a>'
                +     '<a href="' + repairUrl + '" class="eco-tdp-tile">'
                +       '<div class="eco-tdp-tile__media">'
                +         '<img src="' + imgTool + '" alt="Reparar batería" loading="eager" decoding="async">'
                +       '</div>'
                +       '<div class="eco-tdp-tile__body">'
                +         '<h2>Reparar batería</h2>'
                +         '<p>Diagnóstico profesional en 24h</p>'
                +       '</div>'
                +       '<span class="eco-tdp-tile__btn">Solicitar revisión</span>'
                +     '</a>'
                +     '<a href="' + shopUrl + '" class="eco-tdp-tile">'
                +       '<div class="eco-tdp-tile__media">'
                +         '<img src="' + imgStock + '" alt="Baterías listas para instalar" loading="eager" decoding="async">'
                +       '</div>'
                +       '<div class="eco-tdp-tile__body">'
                +         '<h2>Baterías listas para instalar</h2>'
                +         '<p>Stock estándar de 12V a 72V</p>'
                +       '</div>'
                +       '<span class="eco-tdp-tile__btn">Explorar catálogo</span>'
                +     '</a>'
                +   '</div>'
                + '</section>';
        }
    }

    /* ------------------------------------------------------------------------
       4. FULL STUDIO CONFIGURATOR (/producto/bateria-taller-del-patinete/, Tpl 3872)
       ------------------------------------------------------------------------ */
    function enhanceCustomBatteryStudio() {
        var form = document.querySelector('form.eco-b2b-battery-form--patinete') || document.querySelector('body.eco-portal-tdp--medida form.sabway-form');
        var tplRoot = document.querySelector('.elementor-3872');
        if (!form || !tplRoot) return;

        var mainSection = tplRoot.querySelector('.elementor-element-45a640d6');
        var leftCol = tplRoot.querySelector('.elementor-element-6c372bb');
        var shortDescWidget = tplRoot.querySelector('.elementor-element-8e5e6b4');
        var relatedSection = tplRoot.querySelector('.elementor-element-a6b2813');

        var minPrice = cfg.minCustomPrice || '50,20 €';
        var STUDIO_MEDIA = cfg.studioMedia || {};
        var ASSETS_BASE = cfg.assetsBase || '';

        if (mainSection && !mainSection.id) {
            mainSection.id = 'eco-tdp-medida-configurador';
        }

        // 4A. Centered Minimalist Masthead + 4-Metric Spec Strip
        if (mainSection && !tplRoot.querySelector('.eco-tdp-medida-masthead')) {
            var masthead = document.createElement('header');
            masthead.className = 'eco-tdp-medida-masthead';
            masthead.innerHTML = ''
                + '<div class="eco-tdp-wrap">'
                +   '<div class="eco-tdp-medida-masthead__head">'
                +     '<h1 class="eco-tdp-medida-masthead__title">Batería <span class="eco-tdp-accent">a medida.</span></h1>'
                +     '<p class="eco-tdp-medida-masthead__lead">Selecciona voltaje, capacidad, cajón y conectores en tiempo real. Ensamblada en España con celdas LG 21700 y níquel puro.</p>'
                +   '</div>'
                +   '<div class="eco-tdp-medida-metrics" role="list">'
                +     '<div class="eco-tdp-medida-metrics__item" role="listitem"><strong>12V – 60V</strong><span>Voltajes disponibles</span></div>'
                +     '<div class="eco-tdp-medida-metrics__item" role="listitem"><strong>5 Ah – 40 Ah</strong><span>Capacidad a elección</span></div>'
                +     '<div class="eco-tdp-medida-metrics__item" role="listitem"><strong>LG 21700 · Daly</strong><span>Celda y BMS certificados</span></div>'
                +     '<div class="eco-tdp-medida-metrics__item" role="listitem"><strong>Desde ' + escHtml(minPrice) + '</strong><span>Cálculo en tiempo real</span></div>'
                +   '</div>'
                + '</div>';
            mainSection.parentNode.insertBefore(masthead, mainSection);
        }

        // 4B. Sticky Left Studio Showcase & Live Spec Ledger inside leftCol (.elementor-element-6c372bb)
        if (leftCol && !leftCol.querySelector('.eco-tdp-summary')) {
            var initImg = STUDIO_MEDIA.initial || '';
            var aside = document.createElement('aside');
            aside.className = 'eco-tdp-summary';
            aside.setAttribute('aria-label', 'Resumen en vivo de tu batería Taller del Patinete');
            aside.innerHTML = ''
                + '<div class="eco-tdp-summary__visual" id="eco-tdp-dynamic-stage">'
                +   '<img id="eco-tdp-stage-a" class="eco-tdp-stage-img is-visible" src="' + escHtml(initImg) + '" alt="Vista previa en estudio de tu batería a medida" decoding="async">'
                +   '<img id="eco-tdp-stage-b" class="eco-tdp-stage-img" src="' + escHtml(initImg) + '" alt="" aria-hidden="true" decoding="async">'
                +   '<div class="eco-tdp-stage-hud">'
                +     '<span id="eco-tdp-stage-caption" class="eco-tdp-stage-caption">Pack a medida · Celdas LG 21700</span>'
                +     '<div id="eco-tdp-connector-dock" class="eco-tdp-connector-dock" hidden>'
                +       '<div id="eco-tdp-dock-dis" class="eco-tdp-dock-chip" hidden><span class="eco-tdp-dock-chip__thumb is-dark"><img id="eco-tdp-dock-dis-img" src="" alt=""></span><span id="eco-tdp-dock-dis-txt" class="eco-tdp-dock-chip__txt"></span></div>'
                +       '<div id="eco-tdp-dock-chg" class="eco-tdp-dock-chip" hidden><span class="eco-tdp-dock-chip__thumb is-light"><img id="eco-tdp-dock-chg-img" src="" alt=""></span><span id="eco-tdp-dock-chg-txt" class="eco-tdp-dock-chip__txt"></span></div>'
                +     '</div>'
                +   '</div>'
                + '</div>'
                + '<div class="eco-tdp-summary__body">'
                +   '<div class="eco-tdp-summary__price-head">'
                +     '<div>'
                +       '<span class="eco-tdp-summary__label">Precio estimado</span>'
                +       '<div id="eco-tdp-live-price" class="eco-tdp-summary__price is-placeholder" data-base-price="' + escHtml(minPrice) + '">Desde ' + escHtml(minPrice) + '</div>'
                +     '</div>'
                +     '<span id="eco-tdp-live-step-pill" class="eco-tdp-summary__step">Paso 1 de 4</span>'
                +   '</div>'
                +   '<p id="eco-tdp-live-price-note" class="eco-tdp-summary__price-note">Selecciona voltaje y amperaje para calcular el importe exacto · IVA incl.</p>'
                +   '<dl class="eco-tdp-summary__list">'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="voltage"><dt>Voltaje</dt><dd data-tdp-val="voltage">Pendiente</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="amperage"><dt>Capacidad</dt><dd data-tdp-val="amperage">Pendiente</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="autonomy"><dt>Autonomía est.</dt><dd data-tdp-val="autonomy">—</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="location"><dt>Ubicación</dt><dd data-tdp-val="location">Externa</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="dimensions" hidden><dt>Cajón (Al×An×La)</dt><dd data-tdp-val="dimensions">—</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="motors"><dt>Motorización</dt><dd data-tdp-val="motors">Pendiente</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="model" hidden><dt>Patinete</dt><dd data-tdp-val="model">—</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="connector"><dt>Descarga</dt><dd data-tdp-val="connector">Pendiente</dd></div>'
                +     '<div class="eco-tdp-summary__row" data-tdp-row="charge"><dt>Carga</dt><dd data-tdp-val="charge">Pendiente</dd></div>'
                +   '</dl>'
                +   '<div class="eco-tdp-summary__foot">'
                +     '<p class="eco-tdp-summary__assurance">Ensamblaje en España · Celdas LG 21700 emparejadas · Garantía técnica EcoLitio</p>'
                +     '<a href="https://wa.me/34603971543?text=Hola%20EcoLitio%2C%20consulta%20t%C3%A9cnica%20Taller%20del%20Patinete%20sobre%20bater%C3%ADa%20a%20medida" target="_blank" rel="noopener noreferrer" class="eco-tdp-summary__help"><span>¿Dudas técnicas o medidas especiales? Laboratorio directo</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a>'
                +   '</div>'
                + '</div>';
            leftCol.appendChild(aside);
        }

        // 4C. Relocate LG 21700 technical table cleanly below configurator workspace
        if (shortDescWidget && mainSection && !tplRoot.querySelector('.eco-tdp-specs-band')) {
            shortDescWidget.querySelectorAll('td').forEach(function (td) {
                if (td.textContent.trim() === '5 mAh') {
                    td.textContent = '5.000 mAh';
                }
            });
            var specsBand = document.createElement('section');
            specsBand.id = 'eco-tdp-specs';
            specsBand.className = 'eco-tdp-specs-band';
            specsBand.innerHTML = ''
                + '<div class="eco-tdp-wrap">'
                +   '<div class="eco-tdp-specs-grid">'
                +     '<div class="eco-tdp-specs-copy">'
                +       '<div class="eco-tdp-dash__kicker"><span class="eco-tdp-kicker-bar" aria-hidden="true"></span><span>Arquitectura de celda</span></div>'
                +       '<h2>Especificaciones base LG 21700.</h2>'
                +       '<p>Cada batería a medida se ensambla bajo pedido en nuestro laboratorio con celdas originales emparejadas por resistencia interna, tiras de níquel puro, doble aislamiento Kapton y BMS inteligente calibrado.</p>'
                +     '</div>'
                +     '<div class="eco-tdp-specs-table-host"></div>'
                +   '</div>'
                + '</div>';
            var host = specsBand.querySelector('.eco-tdp-specs-table-host');
            host.appendChild(shortDescWidget);
            if (relatedSection) {
                relatedSection.parentNode.insertBefore(specsBand, relatedSection);
            } else {
                mainSection.insertAdjacentElement('afterend', specsBand);
            }
        }

        setTimeout(function () {
            Object.keys(STUDIO_MEDIA).forEach(function (k) {
                if (STUDIO_MEDIA[k]) {
                    var i = new Image();
                    i.src = STUDIO_MEDIA[k];
                }
            });
        }, 400);

        // 4D. Strip legacy Tailwind `!` classes & inline handlers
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
            energyIntro.innerHTML = 'El voltaje y el amperaje determinan la potencia y autonomía real del pack. <a href="#eco-tdp-specs" class="eco-tdp-inline-link">Ver ficha LG 21700</a>';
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
            if (inp && fig && !label.querySelector('.eco-tdp-charge-caption')) {
                var cap = document.createElement('span');
                cap.className = 'eco-tdp-charge-caption';
                cap.textContent = fmtCharge(inp.value);
                label.appendChild(cap);
            }
        });
        var otrosLabel = form.querySelector('label[for="input-connector-OTROS"]');
        var otrosSpan = otrosLabel ? otrosLabel.querySelector(':scope > span') : null;
        if (otrosLabel && otrosSpan && !otrosLabel.querySelector('.eco-tdp-otros-sub')) {
            otrosSpan.textContent = 'Otro conector';
            var sub = document.createElement('small');
            sub.className = 'eco-tdp-otros-sub';
            sub.textContent = 'Especificar modelo';
            otrosLabel.appendChild(sub);
        }
        var s4Title = form.querySelector('#sab-step-4 h2, #sab-step-4 h3');
        if (s4Title) s4Title.textContent = 'Paso 4: Ficha de fabricación y cierre';
        var s5Title = form.querySelector('#sab-step-5 h2, #sab-step-5 h3');
        if (s5Title && s5Title.textContent.indexOf('Gracias!') !== -1) {
            s5Title.textContent = 'Configuración añadida al pedido';
        }

        // 4F. Build Step 4 Engineering Readiness Panel
        var step4 = document.getElementById('sab-step-4');
        if (step4 && !step4.querySelector('.eco-tdp-step4-panel')) {
            var controls = step4.querySelector('#sab-form-controls');
            var panel = document.createElement('div');
            panel.className = 'eco-tdp-step4-panel swiper-no-swiping';
            panel.innerHTML = ''
                + '<div id="eco-tdp-s4-status" class="eco-tdp-s4-status">'
                +   '<p class="eco-tdp-s4-status__head"><span class="eco-tdp-s4-status__dot"></span><span id="eco-tdp-s4-title">Revisión de parámetros pendientes</span></p>'
                +   '<p id="eco-tdp-s4-sub" class="eco-tdp-s4-status__sub">Completa las opciones marcadas para habilitar el ensamblaje a medida.</p>'
                +   '<div id="eco-tdp-s4-missing" class="eco-tdp-s4-missing"></div>'
                + '</div>'
                + '<div class="eco-tdp-s4-grid">'
                +   '<div class="eco-tdp-s4-card"><span>Arquitectura interna</span><strong id="eco-tdp-eng-matrix">Pendiente V / Ah</strong><small id="eco-tdp-eng-cells">Celdas LG 21700 emparejadas</small></div>'
                +   '<div class="eco-tdp-s4-card"><span>Energía y carga</span><strong id="eco-tdp-eng-energy">— Wh</strong><small id="eco-tdp-eng-charger">Selecciona voltaje en Paso 1</small></div>'
                +   '<div class="eco-tdp-s4-card"><span>Corriente continua</span><strong id="eco-tdp-eng-dis">— A</strong><small id="eco-tdp-eng-bms">BMS inteligente integrado</small></div>'
                +   '<div class="eco-tdp-s4-card"><span>Peso estimado</span><strong id="eco-tdp-eng-weight">— kg</strong><small>Celdas + níquel puro + BMS</small></div>'
                + '</div>'
                + '<div class="eco-tdp-s4-total">'
                +   '<div><span class="eco-tdp-s4-total__label">Importe total del pack</span><span class="eco-tdp-s4-total__note">Fabricación bajo pedido · IVA incluido</span></div>'
                +   '<div id="eco-tdp-s4-amount" class="eco-tdp-s4-total__amount is-placeholder">Desde ' + escHtml(minPrice) + '</div>'
                + '</div>';
            if (controls) step4.insertBefore(panel, controls);
            else step4.appendChild(panel);

            panel.addEventListener('click', function (e) {
                var btn = e.target.closest('.eco-tdp-s4-jump');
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
        var stepperEl = form.querySelector('.eco-tdp-stepper');
        if (swiperEl && !stepperEl) {
            stepperEl = document.createElement('nav');
            stepperEl.className = 'eco-tdp-stepper';
            stepperEl.setAttribute('aria-label', 'Pasos del configurador Taller del Patinete');
            STEP_META.forEach(function (it) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'eco-tdp-stepper__btn';
                b.dataset.targetSlide = String(it.slide);
                b.innerHTML = '<span class="eco-tdp-stepper__num">' + it.num + '</span><span class="eco-tdp-stepper__label">' + it.label + '</span>';
                b.addEventListener('click', function () {
                    if (swiperEl.swiper && typeof swiperEl.swiper.slideTo === 'function') {
                        swiperEl.swiper.slideTo(it.slide);
                    }
                });
                stepperEl.appendChild(b);
            });
            swiperEl.parentNode.insertBefore(stepperEl, swiperEl);
        }

        // 4H. Live State Sync
        var SERIES_MAP = { '12V': 3, '24V': 7, '36V': 10, '48V': 13, '52V': 14, '60V': 16, '72V': 20 };
        var VOLT_KEY_MAP = { '12V': 'v12', '24V': 'v24', '36V': 'v36', '48V': 'v48', '52V': 'v52', '60V': 'v60', '72V': 'v60' };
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
            var imgA = document.getElementById('eco-tdp-stage-a');
            var imgB = document.getElementById('eco-tdp-stage-b');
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
            var row = document.querySelector('[data-tdp-row="' + key + '"]');
            var dd = document.querySelector('[data-tdp-val="' + key + '"]');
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
                stepperEl.querySelectorAll('.eco-tdp-stepper__btn').forEach(function (b) {
                    var s = parseInt(b.dataset.targetSlide, 10);
                    b.classList.toggle('is-active', idx === s);
                    b.classList.toggle('is-done', idx > s);
                });
            }
            var pill = document.getElementById('eco-tdp-live-step-pill');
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

            var dimRow = document.querySelector('[data-tdp-row="dimensions"]');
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
            var modRow = document.querySelector('[data-tdp-row="model"]');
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

            var sCount = vStr ? (SERIES_MAP[vStr] || Math.max(3, Math.round(vNum / 3.6))) : 0;
            var pCount = aNum ? Math.max(1, Math.round(aNum / 5)) : 0;
            var mediaKey = 'initial';
            var caption = 'Pack a medida · Celdas LG 21700';

            if (sCount && pCount) {
                mediaKey = lastElecAxis === 'amperage' ? ampKey(aNum) : (VOLT_KEY_MAP[vStr] || 'v36');
                caption = 'TDP · ' + vStr + ' ' + aStr + ' — ' + sCount + 'S' + pCount + 'P (' + (sCount * pCount) + ' celdas · ' + Math.round(vNum * aNum) + ' Wh)';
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
            var capEl = document.getElementById('eco-tdp-stage-caption');
            if (capEl) capEl.textContent = caption;

            var dock = document.getElementById('eco-tdp-connector-dock');
            var disChip = document.getElementById('eco-tdp-dock-dis');
            var disImg = document.getElementById('eco-tdp-dock-dis-img');
            var disTxt = document.getElementById('eco-tdp-dock-dis-txt');
            var chgChip = document.getElementById('eco-tdp-dock-chg');
            var chgImg = document.getElementById('eco-tdp-dock-chg-img');
            var chgTxt = document.getElementById('eco-tdp-dock-chg-txt');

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

            var dynP = document.getElementById('dynamic-price-display');
            var liveP = document.getElementById('eco-tdp-live-price');
            var liveNote = document.getElementById('eco-tdp-live-price-note');
            var s4Amt = document.getElementById('eco-tdp-s4-amount');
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

            var s4Box = document.getElementById('eco-tdp-s4-status');
            if (s4Box) {
                var missing = [];
                if (!vStr || !aStr) missing.push({ slide: 1, label: '01 · Elegir voltaje y amperaje' });
                var dimsOk = locVal !== 'Interna' || (parseFloat(h) > 0 && parseFloat(w) > 0 && parseFloat(l) > 0);
                if (!location || !motors || !dimsOk) {
                    missing.push({ slide: 2, label: !dimsOk ? '02 · Indicar medidas del cajón' : '02 · Completar ubicación / motores' });
                }
                var cOk = !connector || connector.value !== 'OTROS' || (((document.getElementById('text-input-conector') || {}).value || '').trim().length > 0);
                if (!connector || !charge || !cOk) missing.push({ slide: 3, label: '03 · Seleccionar conectores' });

                var tEl = document.getElementById('eco-tdp-s4-title');
                var subEl = document.getElementById('eco-tdp-s4-sub');
                var mWrap = document.getElementById('eco-tdp-s4-missing');
                s4Box.classList.toggle('is-ready', missing.length === 0);
                if (missing.length === 0) {
                    if (tEl) tEl.textContent = 'Configuración completa y verificada';
                    if (subEl) subEl.textContent = 'Revisa el resumen técnico y pulsa Finalizar Pedido para añadirlo al pedido.';
                    if (mWrap) { mWrap.innerHTML = ''; mWrap.hidden = true; }
                } else {
                    if (tEl) tEl.textContent = 'Faltan ' + missing.length + (missing.length === 1 ? ' paso por completar' : ' pasos por completar');
                    if (subEl) subEl.textContent = 'Pulsa directamente para completar los parámetros pendientes:';
                    if (mWrap) {
                        var html = missing.map(function (m) {
                            return '<button type="button" class="eco-tdp-s4-jump" data-goto-slide="' + m.slide + '">' + m.label + ' →</button>';
                        }).join('');
                        if (mWrap.innerHTML !== html) mWrap.innerHTML = html;
                        mWrap.hidden = false;
                    }
                }

                var matEl = document.getElementById('eco-tdp-eng-matrix');
                var celEl = document.getElementById('eco-tdp-eng-cells');
                var engEl = document.getElementById('eco-tdp-eng-energy');
                var chgEl = document.getElementById('eco-tdp-eng-charger');
                var disEl = document.getElementById('eco-tdp-eng-dis');
                var bmsEl = document.getElementById('eco-tdp-eng-bms');
                var wgtEl = document.getElementById('eco-tdp-eng-weight');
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

        var jumped = false;
        function attachSwiper(sw) {
            if (!sw || sw._ecoTdpBound) return;
            sw._ecoTdpBound = true;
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
       5. PRODUCT CARD UPGRADE (Shared by Tienda TDP, Related & Archive — Loop Item 2484)
       ------------------------------------------------------------------------ */
    function upgradeProductCards(scope) {
        (scope || document).querySelectorAll('.e-loop-item.elementor-2484').forEach(function (card) {
            if (card.dataset.ecoTdpCard === '1') return;
            card.dataset.ecoTdpCard = '1';

            var titleLink = card.querySelector('.elementor-element-b8c190b a, .elementor-element-83d832d a');
            var titleEl = titleLink || card.querySelector('.elementor-element-b8c190b .elementor-heading-title, .elementor-element-83d832d .elementor-heading-title');
            var rawTitle = titleEl ? (titleEl.textContent || '').trim() : '';

            var vMatch = rawTitle.match(/\b(12V|24V|36V|48V|52V|60V|72V)\b/i);
            var volt = vMatch ? vMatch[1].toUpperCase() : '';
            var isCustomCard = /bater[ií]a\s+taller\s+del\s+patinete/i.test(rawTitle);
            if (volt) card.dataset.tdpVoltage = volt;
            else if (isCustomCard) card.dataset.tdpVoltage = 'MEDIDA';

            if (titleEl && rawTitle) {
                var cleanTitle = rawTitle
                    .replace(/^Bateria\b/i, 'Batería')
                    .replace(/\s*Ecolitio\/Taller del Patinete\s*/i, ' ')
                    .replace(/\s*EcoLitio\s*·\s*Taller del Patinete\s*/i, ' ')
                    .replace(/\s*Taller del patinete\s*/i, ' a medida ')
                    .replace(/\s{2,}/g, ' ')
                    .trim();
                titleEl.textContent = cleanTitle;
            }

            var imgBox = card.querySelector('.elementor-element-9a29317, .elementor-element-aeb1453');
            var badgeText = volt || (isCustomCard ? 'A medida' : '');
            if (imgBox && badgeText && !imgBox.querySelector('.eco-tdp-card-volt')) {
                var badge = document.createElement('span');
                badge.className = 'eco-tdp-card-volt' + (isCustomCard ? ' is-custom' : '');
                badge.textContent = badgeText;
                imgBox.appendChild(badge);
            }

            var headingWidget = card.querySelector('.elementor-element-b8c190b, .elementor-element-83d832d');
            if (headingWidget && !card.querySelector('.eco-tdp-card-sub')) {
                var sub = document.createElement('p');
                sub.className = 'eco-tdp-card-sub';
                sub.textContent = isCustomCard ? 'Configurador 12V – 72V · Celdas LG 21700' : 'Celdas LG 21700 · BMS Daly';
                headingWidget.insertAdjacentElement('afterend', sub);
            }
        });
    }

    function enhanceShopPage() {
        upgradeProductCards(document);

        if (!document.body.classList.contains('eco-portal-tdp--shop')) {
            return;
        }

        var root = document.querySelector('.elementor-3852');
        var container = root ? root.querySelector('.elementor-element-13142ec5 > .e-con-inner') : null;
        if (!container) return;

        var cards = Array.prototype.slice.call(container.querySelectorAll('.e-loop-item.elementor-2484'));
        var voltages = [];
        cards.forEach(function (c) {
            var v = c.dataset.tdpVoltage;
            if (v && v !== 'MEDIDA' && voltages.indexOf(v) === -1) {
                voltages.push(v);
            }
        });
        voltages.sort(function (a, b) { return parseInt(a, 10) - parseInt(b, 10); });

        var oldHeadingWrap = container.querySelector('.elementor-element-f0a3606') || container.querySelector('.elementor-widget-heading');
        if (oldHeadingWrap && !container.querySelector('.eco-tdp-shop-head')) {
            oldHeadingWrap.classList.add('eco-tdp-hidden-legacy');

            var head = document.createElement('header');
            head.className = 'eco-tdp-shop-head';
            head.innerHTML = ''
                + '<div class="eco-tdp-shop-head__top">'
                +   '<div class="eco-tdp-shop-head__copy">'
                +     '<h1 class="eco-tdp-shop-head__title">Stock <span class="eco-tdp-accent">Taller del Patinete.</span></h1>'
                +     '<p class="eco-tdp-shop-head__lead">Baterías de litio estándar listas para instalar con celdas LG 21700 y BMS Daly.</p>'
                +   '</div>'
                +   '<a href="' + escHtml(cfg.customBatUrl || '/producto/bateria-taller-del-patinete/') + '" class="eco-tdp-shop-head__cta">'
                +     '<span>Configurar a medida</span>'
                +     '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>'
                +   '</a>'
                + '</div>'
                + '<div class="eco-tdp-shop-toolbar">'
                +   '<span id="eco-tdp-shop-count" class="eco-tdp-shop-count">' + cards.length + ' referencias · 12V – 72V</span>'
                +   '<div class="eco-tdp-volt-filters" role="group" aria-label="Filtrar por voltaje">'
                +     '<button type="button" class="eco-tdp-volt-pill is-active" data-volt="ALL">Todas</button>'
                +     voltages.map(function (v) { return '<button type="button" class="eco-tdp-volt-pill" data-volt="' + v + '">' + v + '</button>'; }).join('')
                +   '</div>'
                + '</div>';
            oldHeadingWrap.insertAdjacentElement('afterend', head);

            head.addEventListener('click', function (e) {
                var pill = e.target.closest('.eco-tdp-volt-pill');
                if (!pill) return;
                var targetV = pill.dataset.volt;
                head.querySelectorAll('.eco-tdp-volt-pill').forEach(function (b) {
                    b.classList.toggle('is-active', b === pill);
                });
                var visible = 0;
                cards.forEach(function (c) {
                    var show = (targetV === 'ALL') || (c.dataset.tdpVoltage === targetV);
                    c.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                var cnt = document.getElementById('eco-tdp-shop-count');
                if (cnt) {
                    cnt.textContent = targetV === 'ALL'
                        ? (visible + ' referencias · 12V – 72V')
                        : (visible + (visible === 1 ? ' referencia' : ' referencias') + ' en ' + targetV);
                }
            });
        }

        if (!container.querySelector('.eco-tdp-shop-bridge')) {
            var bridge = document.createElement('section');
            bridge.className = 'eco-tdp-shop-bridge';
            bridge.innerHTML = ''
                + '<div class="eco-tdp-shop-bridge__copy">'
                +   '<h2>¿Necesitas un formato o medidas especiales?</h2>'
                +   '<p>Ensamblamos packs a medida de 12V a 72V adaptados exactamente al cajón y conectores del patinete.</p>'
                + '</div>'
                + '<a href="' + escHtml(cfg.customBatUrl || '/producto/bateria-taller-del-patinete/') + '" class="eco-tdp-btn-primary">Configurar batería a medida →</a>';
            container.appendChild(bridge);
        }
    }

    /* ------------------------------------------------------------------------
       6. STANDARD BATTERY PDP & REPARACIONES POLISH
       ------------------------------------------------------------------------ */
    function enhanceStandardPdp() {
        if (!document.body.classList.contains('eco-portal-tdp--pdp')) return;

        var h1 = document.querySelector('h1.product_title, .elementor-widget-woocommerce-product-title h1');
        if (h1) {
            h1.textContent = (h1.textContent || '')
                .replace(/^Bateria\b/i, 'Batería')
                .replace(/Ecolitio\/Taller del Patinete/i, 'EcoLitio · Taller del Patinete')
                .trim();

            if (!document.querySelector('.eco-tdp-pdp-back')) {
                var back = document.createElement('a');
                back.className = 'eco-tdp-pdp-back';
                back.href = cfg.shopUrl || '/tienda-taller-del-patinete/';
                back.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg><span>Volver a Stock Taller del Patinete</span>';
                h1.parentNode.insertBefore(back, h1);
            }
        }

        document.querySelectorAll('.elementor-2553 td').forEach(function (td) {
            if (td.textContent.trim() === '5 mAh') {
                td.textContent = '5.000 mAh';
            }
        });
    }

    function enhanceReparacionesPage() {
        if (!document.body.classList.contains('eco-portal-tdp--reparaciones')) return;

        var sec = document.querySelector('.eco-repara-root-tdp');
        if (!sec) return;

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
        if (!document.body.classList.contains('eco-portal-tdp--cart')) return;

        var emptyBtn = document.querySelector('.elementor-3101 a.elementor-button');
        if (emptyBtn && cfg.shopUrl) {
            emptyBtn.href = cfg.shopUrl;
            var txt = emptyBtn.querySelector('.elementor-button-text');
            if (txt) txt.textContent = 'Explorar catálogo';
        }

        function hydrateCart() {
            document.querySelectorAll('.elementor-2115 td.product-quantity .quantity').forEach(function (box) {
                if (box.dataset.tdpStepper === '1') return;
                var inp = box.querySelector('input.qty');
                if (!inp) return;
                box.dataset.tdpStepper = '1';

                var minus = document.createElement('button');
                minus.type = 'button';
                minus.className = 'eco-tdp-qty-btn';
                minus.textContent = '−';
                minus.setAttribute('aria-label', 'Disminuir cantidad');

                var plus = document.createElement('button');
                plus.type = 'button';
                plus.className = 'eco-tdp-qty-btn';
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
                    if (li.dataset.tdpBound === '1') return;
                    li.dataset.tdpBound = '1';
                    li.addEventListener('click', function (e) {
                        var r = li.querySelector('input.shipping_method');
                        if (!r || e.target === r || e.target.closest('label')) return;
                        r.checked = true;
                        r.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                });
            }

            var couponBox = document.querySelector('.elementor-2115 .coupon');
            if (couponBox && !couponBox.querySelector('.eco-tdp-coupon-prompt')) {
                var p = document.createElement('span');
                p.className = 'eco-tdp-coupon-prompt';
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

    function init() {
        enhanceHeader();
        enhanceLoginPage();
        enhanceAccountDashboard();
        enhanceCustomBatteryStudio();
        enhanceShopPage();
        enhanceStandardPdp();
        enhanceReparacionesPage();
        enhanceCartPage();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
