/**
 * EcoLitio Home (2197) Progressive UI/UX Enhancements
 *
 * Strictly scoped to body.home (public shoppers only):
 * - Frosted dark header scroll elevation state (.eco-scrolled)
 * - Editorial 2-column sticky layout for #preguntas-frecuentes (preserving all accordion click listeners)
 * - Subtle hardware-accelerated IntersectionObserver scroll reveal (respects prefers-reduced-motion)
 *
 * @package Ecolitio
 * @since   1.1.0
 */
(function () {
    'use strict';

    function boot() {
        if (!document.body.classList.contains('home')) return;

        // 1. Header elevation on scroll
        var onScroll = function () {
            if (window.scrollY > 24) {
                document.body.classList.add('eco-scrolled');
            } else {
                document.body.classList.remove('eco-scrolled');
            }
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        // 2. Progressive 2-column sticky editorial layout for Home FAQ
        var faqSec = document.querySelector('section#preguntas-frecuentes');
        if (faqSec && !faqSec.querySelector('.eco-faq-shell')) {
            var h2 = faqSec.querySelector('h2');
            var acc = faqSec.querySelector('#acordeon-wrapper');
            var box = acc ? (acc.closest('.bg-white') || acc.parentElement) : null;
            if (h2 && box) {
                var shell = document.createElement('div');
                shell.className = 'eco-faq-shell';

                var aside = document.createElement('div');
                aside.className = 'eco-faq-aside';

                var eyebrow = document.createElement('p');
                eyebrow.className = 'eco-faq-aside__eyebrow';
                eyebrow.textContent = '06 / SOPORTE TÉCNICO';

                var lead = document.createElement('p');
                lead.className = 'eco-faq-aside__lead';
                lead.textContent = 'Resolvemos las dudas técnicas más frecuentes sobre formatos 18650 y 21700, celdas PowerCycle, packs estándar y servicio de laboratorio.';

                var card = document.createElement('div');
                card.className = 'eco-faq-support-card';
                card.innerHTML =
                    '<strong>¿Necesitas una batería a medida o diagnóstico técnico?</strong>' +
                    '<p>Nuestro equipo en España te orienta sobre voltaje, capacidad y compatibilidad antes de fabricar tu pack.</p>' +
                    '<div class="eco-faq-support-actions">' +
                    '<a href="/producto/bateria-medida/" class="eco-min-btn eco-min-btn--primary">Configurar batería a medida</a>' +
                    '<a href="/producto/reparaciones/" class="eco-min-btn eco-min-btn--outline">Consultar con laboratorio</a>' +
                    '</div>';

                aside.appendChild(eyebrow);
                aside.appendChild(h2);
                aside.appendChild(lead);
                aside.appendChild(card);

                var mainCol = document.createElement('div');
                mainCol.className = 'eco-faq-main';
                mainCol.appendChild(box);

                shell.appendChild(aside);
                shell.appendChild(mainCol);
                Array.prototype.slice.call(faqSec.children).forEach(function (ch) {
                    if (ch !== shell) ch.remove();
                });
                faqSec.appendChild(shell);
            }
        }

        // 3. Subtle IntersectionObserver reveal (never hides already-visible elements)
        if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var els = Array.prototype.slice.call(document.querySelectorAll('.eco-reveal'));
            if (!els.length) return;

            document.body.classList.add('eco-motion-ready');
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

            els.forEach(function (el) {
                var r = el.getBoundingClientRect();
                if (r.top < window.innerHeight * 0.95) {
                    el.classList.add('is-visible');
                } else {
                    io.observe(el);
                }
            });

            // Safety fallback so content never remains hidden
            setTimeout(function () {
                els.forEach(function (el) {
                    el.classList.add('is-visible');
                });
            }, 1400);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
