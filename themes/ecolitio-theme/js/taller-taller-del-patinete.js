/**
 * Taller del Patinete — Dedicated B2B Portal Script (`taller-taller-del-patinete.js`)
 *
 * Runs strictly when `document.body` has `eco-portal-tdp`.
 */
(function () {
    'use strict';
    if (!document.body || !document.body.classList.contains('eco-portal-tdp')) {
        return;
    }
    document.documentElement.setAttribute('data-eco-b2b-portal', 'patinete');
})();
