/**
 * Taller Sabway — Dedicated B2B Portal Script (`taller-taller-sabway.js`)
 *
 * Runs strictly when `document.body` has `eco-portal-sabway`.
 */
(function () {
    'use strict';
    if (!document.body || !document.body.classList.contains('eco-portal-sabway')) {
        return;
    }
    document.documentElement.setAttribute('data-eco-b2b-portal', 'sabway');
})();
