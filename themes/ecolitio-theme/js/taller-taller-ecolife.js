/**
 * Taller EcoLife — Dedicated B2B Portal Script (`taller-taller-ecolife.js`)
 *
 * Runs strictly when `document.body` has `eco-portal-ecolife`.
 */
(function () {
    'use strict';
    if (!document.body || !document.body.classList.contains('eco-portal-ecolife')) {
        return;
    }
    document.documentElement.setAttribute('data-eco-b2b-portal', 'ecolife');
})();
