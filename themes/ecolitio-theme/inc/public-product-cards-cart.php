<?php
/**
 * EcoLitio Product Cards & Cart Localization Helpers
 *
 * Provides Elementor Loop Item 2484 shortcodes ([ecolitio_card_sale_badge],
 * [ecolitio_card_cta]) and clean Spanish WooCommerce/Product Add-Ons labels.
 *
 * @package Ecolitio
 * @since   1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic sale percentage badge shortcode for Product Card template (ID 2484).
 *
 * Usage: [ecolitio_card_sale_badge]
 *
 * @return string
 */
add_shortcode('ecolitio_card_sale_badge', 'ecolitio_render_card_sale_badge');
function ecolitio_render_card_sale_badge()
{
    if (!function_exists('wc_get_product')) {
        return '';
    }

    $pid = get_the_ID();
    $prod = $pid ? wc_get_product($pid) : null;
    if (!$prod || !is_a($prod, 'WC_Product')) {
        global $product;
        $prod = $product;
    }

    if (!$prod || !is_a($prod, 'WC_Product') || !$prod->is_on_sale()) {
        return '';
    }

    $pct = 0;
    if ($prod->is_type('variable')) {
        $prices = $prod->get_variation_prices(true);
        if (!empty($prices['regular_price']) && !empty($prices['sale_price'])) {
            foreach ($prices['regular_price'] as $vid => $reg) {
                $reg_f = (float) $reg;
                $sal_f = isset($prices['sale_price'][$vid]) ? (float) $prices['sale_price'][$vid] : $reg_f;
                if ($reg_f > 0 && $sal_f < $reg_f) {
                    $p = (int) round((($reg_f - $sal_f) / $reg_f) * 100);
                    if ($p > $pct) {
                        $pct = $p;
                    }
                }
            }
        }
    } else {
        $reg_f = (float) $prod->get_regular_price();
        $sal_f = (float) $prod->get_sale_price();
        if ($reg_f > 0 && $sal_f > 0 && $sal_f < $reg_f) {
            $pct = (int) round((($reg_f - $sal_f) / $reg_f) * 100);
        }
    }

    $label = ($pct > 0) ? ('&minus;' . $pct . '%') : 'Oferta';
    return '<span class="eco-card-sale-badge">' . $label . '</span>';
}

/**
 * Clean Product Card CTA shortcode for Loop Item template (ID 2484).
 * Displays "Elegir opciones" for variable products and "Ver producto" for simple products.
 *
 * Usage: [ecolitio_card_cta]
 *
 * @return string
 */
add_shortcode('ecolitio_card_cta', 'ecolitio_render_card_cta');
function ecolitio_render_card_cta()
{
    if (!function_exists('wc_get_product')) {
        return '';
    }

    $pid = get_the_ID();
    $prod = $pid ? wc_get_product($pid) : null;
    if (!$prod || !is_a($prod, 'WC_Product')) {
        global $product;
        $prod = $product;
    }

    if (!$prod || !is_a($prod, 'WC_Product')) {
        return '';
    }

    $url = esc_url($prod->get_permalink());
    $label = $prod->is_type('variable') ? 'Elegir opciones' : 'Ver producto';

    return '<a class="eco-card-action-btn" href="' . $url . '">'
        . '<span>' . esc_html($label) . '</span>'
        . '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>'
        . '</svg></a>';
}

/**
 * Translate residual English UI labels in WooCommerce Cart, Checkout, and Product Add-Ons.
 *
 * @param string $translated Translated text.
 * @param string $text       Original text.
 * @param string $domain     Text domain.
 * @return string
 */
add_filter('gettext', 'ecolitio_spanish_cart_and_addon_labels', 20, 3);
function ecolitio_spanish_cart_and_addon_labels($translated, $text, $domain)
{
    if ($text === 'Coupon code' || $translated === 'Coupon code') {
        return 'Código de cupón';
    }
    if ($text === 'None' && (strpos((string) $domain, 'product-addons') !== false || (function_exists('is_product') && is_product()))) {
        return 'Ninguna';
    }
    if ($text === 'Shipment' || $translated === 'Shipment') {
        return 'Envío';
    }
    return $translated;
}
