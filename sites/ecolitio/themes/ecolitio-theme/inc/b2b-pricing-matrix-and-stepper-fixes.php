<?php

if (!defined('ABSPATH')) {
    exit;
}

/* ECOLITIO_MATRIX_PRODUCT_ID_FETCH_START */
add_action('wp_head', 'ecolitio_inject_matrix_product_id_fetch_patch', 5);
function ecolitio_inject_matrix_product_id_fetch_patch()
{
    if (is_admin()) {
        return;
    }
    ?>
    <script id="ecolitio-matrix-product-id-patch">
    (function () {
        if (!window.fetch || window.__ecoMatrixProductIdPatched) {
            return;
        }
        window.__ecoMatrixProductIdPatched = true;
        var origFetch = window.fetch.bind(window);
        window.fetch = function (input, init) {
            try {
                var url = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
                if (url.indexOf('admin-ajax.php') !== -1 && init && init.body) {
                    var isMatrix = false;
                    if (init.body instanceof URLSearchParams && init.body.get('action') === 'get_battery_pricing_matrix') {
                        isMatrix = true;
                        var pidEl = document.getElementById('sabway_product_id');
                        if (pidEl && pidEl.value && !init.body.get('product_id')) {
                            init.body.set('product_id', pidEl.value);
                        }
                    } else if (typeof init.body === 'string' && init.body.indexOf('action=get_battery_pricing_matrix') !== -1 && init.body.indexOf('product_id=') === -1) {
                        var pidEl2 = document.getElementById('sabway_product_id');
                        if (pidEl2 && pidEl2.value) {
                            init.body = init.body + '&product_id=' + encodeURIComponent(pidEl2.value);
                            isMatrix = true;
                        }
                    }
                    if (isMatrix) {
                        return origFetch(input, init).then(function (resp) {
                            try {
                                resp.clone().json().then(function (json) {
                                    if (json && json.success && json.data) {
                                        window.batteryPricingMatrix = json.data;
                                        var v = document.querySelector('input[name="voltage"]:checked');
                                        var a = document.querySelector('input[name="amperage"]:checked');
                                        if (v && a) {
                                            v.dispatchEvent(new Event('change', { bubbles: true }));
                                        }
                                    }
                                }).catch(function () {});
                            } catch (e) {}
                            return resp;
                        });
                    }
                }
            } catch (e) {}
            return origFetch(input, init);
        };
    })();
    </script>
    <?php
}
/* ECOLITIO_MATRIX_PRODUCT_ID_FETCH_END */

/* ECOLITIO_B2B_MEDIDA_STEPPER_FIX_START */
/**
 * Fix raw 4-step icon bar collision (`DimensionesConectoresConfirmación`) when
 * authenticated B2B Taller users visit public `/producto/bateria-medida/` (#4616).
 * Strictly scoped to `body.eco-b2b-portal.postid-4616`.
 */
add_action('wp_head', function () {
    if (!is_product() || (int) get_queried_object_id() !== 4616) {
        return;
    }
    if (function_exists('ecolitio_is_public_shopper') && ecolitio_is_public_shopper()) {
        return;
    }
    ?>
    <style id="ecolitio-b2b-medida-stepper-fix">
        body.eco-b2b-portal.postid-4616 .sabway-form .ec-icons {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 14px !important;
            align-items: start !important;
            width: 100% !important;
            margin: 20px 0 24px !important;
            padding: 0 !important;
            box-sizing: border-box !important;
        }
        body.eco-b2b-portal.postid-4616 .sabway-form .ec-icon-container {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 8px !important;
            text-align: center !important;
            min-width: 0 !important;
            padding: 10px 6px !important;
            margin: 0 !important;
            box-sizing: border-box !important;
        }
        body.eco-b2b-portal.postid-4616 .sabway-form .ec-icon-container h4 {
            font-size: 12.5px !important;
            font-weight: 500 !important;
            line-height: 1.3 !important;
            margin: 0 !important;
            padding: 0 !important;
            color: #E4E4E7 !important;
            white-space: normal !important;
            word-break: keep-all !important;
            overflow-wrap: break-word !important;
            text-align: center !important;
        }
        @media (max-width: 640px) {
            body.eco-b2b-portal.postid-4616 .sabway-form .ec-icons {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 12px !important;
            }
        }
    </style>
    <?php
}, 1050);
/* ECOLITIO_B2B_MEDIDA_STEPPER_FIX_END */
