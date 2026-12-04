/**
 * EcoLitio Public Custom Select Dropdowns (Global Storefront)
 *
 * Progressively enhances native <select> elements across the public storefront
 * into accessible dark studio dropdowns synced two-way with WooCommerce
 * (`variations_form`, `wc-pao-addons`, `/tienda/` sort, shipping calculator).
 *
 * @package Ecolitio
 * @since   1.3.3
 */
(function () {
    'use strict';

    var COLOR_MAP = {
        negro: '#16181D',
        black: '#16181D',
        rojo: '#DC2626',
        red: '#DC2626',
        azul: '#2563EB',
        blue: '#2563EB',
        verde: '#22C55E',
        green: '#22C55E',
        blanco: '#F3F4F6',
        white: '#F3F4F6',
        amarillo: '#EAB308',
        yellow: '#EAB308',
        gris: '#6B7280',
        gray: '#6B7280',
        naranja: '#F97316',
        orange: '#F97316'
    };

    var instances = [];

    function shouldEnhance(select) {
        if (!select || select.dataset.ecoSelectBound === '1') return false;
        if (select.multiple || (select.size && select.size > 1)) return false;
        if (select.classList.contains('select2-hidden-accessible')) return false;
        if (select.hasAttribute('data-eco-native-select')) return false;
        // Skip hidden selects inside custom configurator forms that replace WooCommerce UI
        if (select.closest('#sabway-battery-form')) return false;
        return true;
    }

    function isColorSelect(select) {
        var key = ((select.name || '') + ' ' + (select.id || '')).toLowerCase();
        return key.indexOf('color') !== -1;
    }

    function resolveSwatchColor(text) {
        if (!text) return null;
        var norm = text.trim().toLowerCase().split(/[\s,/(-]/)[0];
        return COLOR_MAP[norm] || null;
    }

    function closeAll(exceptInst) {
        instances.forEach(function (inst) {
            if (inst !== exceptInst && inst.isOpen) {
                inst.close(false);
            }
        });
    }

    function createSelectInstance(select) {
        select.dataset.ecoSelectBound = '1';

        var wrapper = document.createElement('div');
        wrapper.className = 'eco-cselect';
        if (select.classList.contains('eco-tienda-sort-select') || select.classList.contains('orderby')) {
            wrapper.classList.add('is-compact');
        }

        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.classList.add('eco-cselect__native');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');

        var listId = 'eco-cselect-list-' + Math.random().toString(36).slice(2, 9);

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'eco-cselect__trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', listId);

        var valueSpan = document.createElement('span');
        valueSpan.className = 'eco-cselect__value';
        trigger.appendChild(valueSpan);

        var chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('class', 'eco-cselect__chevron');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2.2');
        chevron.setAttribute('stroke-linecap', 'round');
        chevron.setAttribute('stroke-linejoin', 'round');
        chevron.setAttribute('aria-hidden', 'true');
        var poly = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
        poly.setAttribute('points', '6 9 12 15 18 9');
        chevron.appendChild(poly);
        trigger.appendChild(chevron);

        var menu = document.createElement('ul');
        menu.id = listId;
        menu.className = 'eco-cselect__menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        wrapper.appendChild(trigger);
        wrapper.appendChild(menu);

        var useColorSwatches = isColorSelect(select);
        var focusedIdx = -1;

        var inst = {
            select: select,
            wrapper: wrapper,
            trigger: trigger,
            menu: menu,
            isOpen: false,
            open: open,
            close: close,
            sync: sync
        };

        function buildOptionContent(text, isPlaceholder) {
            var frag = document.createDocumentFragment();
            if (useColorSwatches && !isPlaceholder) {
                var hex = resolveSwatchColor(text);
                if (hex) {
                    var dot = document.createElement('span');
                    dot.className = 'eco-cselect__swatch';
                    dot.style.backgroundColor = hex;
                    frag.appendChild(dot);
                }
            }
            var txt = document.createElement('span');
            txt.textContent = text;
            frag.appendChild(txt);
            return frag;
        }

        function sync() {
            var opts = Array.prototype.slice.call(select.options);
            var selectedOpt = select.options[select.selectedIndex] || opts[0];

            // Sync trigger display
            valueSpan.innerHTML = '';
            if (selectedOpt) {
                var isPh = selectedOpt.value === '';
                valueSpan.classList.toggle('is-placeholder', isPh);
                valueSpan.appendChild(buildOptionContent(selectedOpt.textContent.trim(), isPh));
            }
            trigger.disabled = !!select.disabled;

            // Rebuild listbox options
            menu.innerHTML = '';
            opts.forEach(function (opt, idx) {
                var li = document.createElement('li');
                var isPh = opt.value === '';
                var isSel = idx === select.selectedIndex;

                li.className = 'eco-cselect__option';
                if (isPh) li.classList.add('is-placeholder');
                if (isSel) li.classList.add('is-selected');
                if (opt.disabled) li.classList.add('is-disabled');

                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', isSel ? 'true' : 'false');
                li.dataset.index = String(idx);

                var main = document.createElement('span');
                main.className = 'eco-cselect__option-main';
                main.appendChild(buildOptionContent(opt.textContent.trim(), isPh));
                li.appendChild(main);

                var chk = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                chk.setAttribute('class', 'eco-cselect__check');
                chk.setAttribute('viewBox', '0 0 24 24');
                chk.setAttribute('fill', 'none');
                chk.setAttribute('stroke', 'currentColor');
                chk.setAttribute('stroke-width', '2.5');
                chk.setAttribute('stroke-linecap', 'round');
                chk.setAttribute('stroke-linejoin', 'round');
                chk.setAttribute('aria-hidden', 'true');
                var p = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
                p.setAttribute('points', '20 6 9 17 4 12');
                chk.appendChild(p);
                li.appendChild(chk);

                li.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (opt.disabled) return;
                    selectOption(idx);
                });

                menu.appendChild(li);
            });
        }

        function selectOption(idx) {
            var opt = select.options[idx];
            if (!opt || opt.disabled) return;

            var changed = select.selectedIndex !== idx;
            select.selectedIndex = idx;
            select.value = opt.value;

            sync();
            close(true);

            if (changed) {
                select.dispatchEvent(new Event('change', { bubbles: true }));
                if (window.jQuery) {
                    window.jQuery(select).trigger('change');
                }
            }
        }

        function setFocused(idx) {
            var items = menu.querySelectorAll('.eco-cselect__option');
            items.forEach(function (el) {
                el.classList.remove('is-focused');
            });
            if (idx >= 0 && idx < items.length) {
                focusedIdx = idx;
                items[idx].classList.add('is-focused');
                items[idx].scrollIntoView({ block: 'nearest' });
            }
        }

        function open() {
            if (select.disabled) return;
            closeAll(inst);
            sync();

            // Auto-flip upward if insufficient space below
            var rect = trigger.getBoundingClientRect();
            var spaceBelow = window.innerHeight - rect.bottom;
            wrapper.classList.toggle('is-dropup', spaceBelow < 220 && rect.top > 240);

            inst.isOpen = true;
            wrapper.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            menu.hidden = false;
            setFocused(select.selectedIndex >= 0 ? select.selectedIndex : 0);
        }

        function close(returnFocus) {
            inst.isOpen = false;
            wrapper.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            menu.hidden = true;
            focusedIdx = -1;
            if (returnFocus) {
                trigger.focus();
            }
        }

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (inst.isOpen) {
                close(false);
            } else {
                open();
            }
        });

        trigger.addEventListener('keydown', function (e) {
            var optsCount = select.options.length;
            if (!optsCount) return;

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!inst.isOpen) {
                    open();
                    return;
                }
                var dir = e.key === 'ArrowDown' ? 1 : -1;
                var next = focusedIdx;
                for (var tries = 0; tries < optsCount; tries++) {
                    next = (next + dir + optsCount) % optsCount;
                    if (!select.options[next].disabled) {
                        setFocused(next);
                        break;
                    }
                }
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (!inst.isOpen) {
                    open();
                } else if (focusedIdx >= 0) {
                    selectOption(focusedIdx);
                }
            } else if (e.key === 'Escape' && inst.isOpen) {
                e.preventDefault();
                close(true);
            } else if (e.key === 'Tab' && inst.isOpen) {
                close(false);
            }
        });

        // Two-way sync when WooCommerce or another script updates the native <select>
        select.addEventListener('change', sync);

        var mo = new MutationObserver(function () {
            sync();
        });
        mo.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        sync();
        instances.push(inst);
    }

    function scanSelects(root) {
        var scope = root || document;
        scope.querySelectorAll('select').forEach(function (sel) {
            if (shouldEnhance(sel)) {
                createSelectInstance(sel);
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.eco-cselect')) {
            closeAll(null);
        }
    });

    function boot() {
        scanSelects(document);

        if (window.jQuery) {
            window.jQuery(document.body).on(
                'woocommerce_update_variation_values reset_data updated_wc_div updated_cart_totals updated_checkout',
                function () {
                    scanSelects(document);
                    instances.forEach(function (inst) {
                        inst.sync();
                    });
                }
            );
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
