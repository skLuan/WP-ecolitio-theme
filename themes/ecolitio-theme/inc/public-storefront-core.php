<?php
/**
 * EcoLitio Public Storefront Core
 *
 * Handles public shopper detection (strict B2B isolation for taller roles),
 * performance optimizations (eager above-the-fold loop images, conditional asset
 * enqueuing with filemtime cache busting), Stripe 0 EUR service product guard,
 * and technical SEO metadata.
 *
 * @package Ecolitio
 * @since   1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Determine whether the current visitor is a public storefront shopper
 * (not logged into a private B2B taller portal role).
 *
 * Preserves taller_sabway, taller_del_patinete, and taller_ecolife 100% untouched.
 *
 * @return bool
 */
function ecolitio_is_public_shopper()
{
    if (!is_user_logged_in()) {
        return true;
    }

    $user = wp_get_current_user();
    if (!$user || empty($user->roles)) {
        return true;
    }

    $b2b_roles = apply_filters(
        'ecolitio_b2b_taller_roles',
        array('taller_sabway', 'taller_del_patinete', 'taller_ecolife')
    );

    foreach ($b2b_roles as $role) {
        if (in_array($role, (array) $user->roles, true)) {
            return false;
        }
    }

    return true;
}

/**
 * Helper to resolve asset version via filemtime for deterministic browser caching.
 *
 * @param string $relative_path Path relative to the child theme root.
 * @return string
 */
function ecolitio_asset_version($relative_path)
{
    $full_path = get_stylesheet_directory() . '/' . ltrim($relative_path, '/');
    return file_exists($full_path) ? (string) filemtime($full_path) : '1.1.0';
}

/**
 * Collect style handles that public storefront CSS should load after
 * (Elementor + Vite Tailwind bundle enqueued at priority 1000).
 *
 * @return array
 */
function ecolitio_public_css_dependencies()
{
    $deps = array();

    if (wp_style_is('elementor-frontend', 'registered')) {
        $deps[] = 'elementor-frontend';
    }

    // Load after Vite-compiled Tailwind stylesheets registered by ecolitio_ensure_css_priority()
    foreach (array_keys(wp_styles()->registered) as $handle) {
        if (strpos($handle, 'ecolitio-main-css-') === 0) {
            $deps[] = $handle;
        }
    }

    return $deps;
}

/**
 * Conditionally enqueue modular public storefront CSS & JS assets.
 *
 * Runs at priority 1010 (after ecolitio_ensure_css_priority at 1000) so cacheable
 * external stylesheets maintain exact cascade order without inline <style> bloat.
 */
add_action('wp_enqueue_scripts', 'ecolitio_enqueue_public_storefront_assets', 1010);
function ecolitio_enqueue_public_storefront_assets()
{
    if (is_admin()) {
        return;
    }

    $theme_uri = get_stylesheet_directory_uri();
    $base_deps = ecolitio_public_css_dependencies();

    // 1. Core public design system (Header, Focus-visible, Footer, WhatsApp, About, Repairs)
    wp_enqueue_style(
        'ecolitio-public-base',
        $theme_uri . '/css/public-base.css',
        $base_deps,
        ecolitio_asset_version('css/public-base.css')
    );

    // 2. Shop cards (2484), dark <select>/Select2 contrast, PDP (2553), Mini-Cart & Cart/Checkout
    wp_enqueue_style(
        'ecolitio-public-shop-cart',
        $theme_uri . '/css/public-shop-cart.css',
        array('ecolitio-public-base'),
        ecolitio_asset_version('css/public-shop-cart.css')
    );

    // Global lightweight UI interactions (Search drawer, Mini-Cart header, Spanish labels)
    wp_enqueue_script(
        'ecolitio-public-ui',
        $theme_uri . '/js/public-ui.js',
        array(),
        ecolitio_asset_version('js/public-ui.js'),
        true
    );

    // Client Login (/cliente-login/) & Public My Account (/mi-cuenta/) UI/UX
    if (function_exists('ecolitio_is_public_auth_context') && ecolitio_is_public_auth_context()) {
        wp_enqueue_style(
            'ecolitio-public-cliente-login',
            $theme_uri . '/css/public-cliente-login.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-cliente-login.css')
        );

        if (function_exists('ecolitio_is_cliente_login_page') && ecolitio_is_cliente_login_page()) {
            wp_enqueue_script(
                'ecolitio-public-cliente-login',
                $theme_uri . '/js/public-cliente-login.js',
                array(),
                ecolitio_asset_version('js/public-cliente-login.js'),
                true
            );

            if (function_exists('ecolitio_get_cliente_login_js_config')) {
                wp_localize_script(
                    'ecolitio-public-cliente-login',
                    'ecoClientLoginConfig',
                    ecolitio_get_cliente_login_js_config()
                );
            }
        }
    }

    // Talleres Afiliados (/talleres-afiliados/, Page ID 3763) B2B Gateway UI/UX
    if (function_exists('ecolitio_is_talleres_afiliados_page') && ecolitio_is_talleres_afiliados_page()) {
        wp_enqueue_style(
            'ecolitio-public-talleres-afiliados',
            $theme_uri . '/css/public-talleres-afiliados.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-talleres-afiliados.css')
        );
    }

    // Public-only modular views (isolated from B2B taller roles)
    if (!ecolitio_is_public_shopper()) {
        return;
    }

    // Global Custom Dark Select Dropdowns (PDP variations, Add-Ons, Shop sorting, Cart/Account)
    wp_enqueue_style(
        'ecolitio-public-selects',
        $theme_uri . '/css/public-selects.css',
        array('ecolitio-public-shop-cart'),
        ecolitio_asset_version('css/public-selects.css')
    );

    wp_enqueue_script(
        'ecolitio-public-selects',
        $theme_uri . '/js/public-selects.js',
        array(),
        ecolitio_asset_version('js/public-selects.js'),
        true
    );

    // 3. Home (2197) Architectural Minimalist UI/UX (loaded ONLY on front page)
    if (is_front_page()) {
        wp_enqueue_style(
            'ecolitio-public-home',
            $theme_uri . '/css/public-home.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-home.css')
        );

        wp_enqueue_script(
            'ecolitio-public-home',
            $theme_uri . '/js/public-home.js',
            array(),
            ecolitio_asset_version('js/public-home.js'),
            true
        );
    }

    // 4. Public Tienda (/tienda/, Template 2681) Architectural UI/UX (loaded ONLY on shop archive)
    if (function_exists('ecolitio_is_public_tienda_view') && ecolitio_is_public_tienda_view()) {
        wp_enqueue_style(
            'ecolitio-public-tienda',
            $theme_uri . '/css/public-tienda.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-tienda.css')
        );

        wp_enqueue_script(
            'ecolitio-public-tienda',
            $theme_uri . '/js/public-tienda.js',
            array(),
            ecolitio_asset_version('js/public-tienda.js'),
            true
        );
    }

    // 5. Public Batería a Medida (/producto/bateria-medida/, Template 3913) Configurator UI/UX
    if (function_exists('ecolitio_is_public_medida_view') && ecolitio_is_public_medida_view()) {
        wp_enqueue_style(
            'ecolitio-public-bateria-medida',
            $theme_uri . '/css/public-bateria-medida.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-bateria-medida.css')
        );

        wp_enqueue_script(
            'ecolitio-public-bateria-medida',
            $theme_uri . '/js/public-bateria-medida.js',
            array(),
            ecolitio_asset_version('js/public-bateria-medida.js'),
            true
        );
    }

    // 6. Public Celdas PowerCycle (/categoria-producto/celdas/) Architectural UI/UX
    if (function_exists('ecolitio_is_public_celdas_view') && ecolitio_is_public_celdas_view()) {
        wp_enqueue_style(
            'ecolitio-public-celdas',
            $theme_uri . '/css/public-celdas.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-celdas.css')
        );

        wp_enqueue_script(
            'ecolitio-public-celdas',
            $theme_uri . '/js/public-celdas.js',
            array(),
            ecolitio_asset_version('js/public-celdas.js'),
            true
        );

        if (function_exists('ecolitio_get_celdas_js_config')) {
            wp_localize_script(
                'ecolitio-public-celdas',
                'ecoCeldasConfig',
                ecolitio_get_celdas_js_config()
            );
        }
    }

    // 7. Public Makeparts (/categoria-producto/makeparts/) Minimalist UI/UX
    if (function_exists('ecolitio_is_public_makeparts_view') && ecolitio_is_public_makeparts_view()) {
        wp_enqueue_style(
            'ecolitio-public-makeparts',
            $theme_uri . '/css/public-makeparts.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-makeparts.css')
        );

        wp_enqueue_script(
            'ecolitio-public-makeparts',
            $theme_uri . '/js/public-makeparts.js',
            array(),
            ecolitio_asset_version('js/public-makeparts.js'),
            true
        );
    }

    // 8. Public Shopping Cart (/carrito/, Page 2115) Clarity & UX
    if (function_exists('ecolitio_is_public_cart_view') && ecolitio_is_public_cart_view()) {
        wp_enqueue_style(
            'ecolitio-public-carrito',
            $theme_uri . '/css/public-carrito.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-carrito.css')
        );

        wp_enqueue_script(
            'ecolitio-public-carrito',
            $theme_uri . '/js/public-carrito.js',
            array(),
            ecolitio_asset_version('js/public-carrito.js'),
            true
        );
    }

    // 8. Standard Batteries Archive & 4-Step Visual Configurator (loaded ONLY on battery pages)
    if (function_exists('ecolitio_is_standard_batteries_context') && ecolitio_is_standard_batteries_context()) {
        wp_enqueue_style(
            'ecolitio-public-batteries',
            $theme_uri . '/css/public-batteries.css',
            array('ecolitio-public-shop-cart'),
            ecolitio_asset_version('css/public-batteries.css')
        );

        wp_enqueue_script(
            'ecolitio-batteries-configurator',
            $theme_uri . '/js/batteries-configurator.js',
            array(),
            ecolitio_asset_version('js/batteries-configurator.js'),
            true
        );

        if (function_exists('ecolitio_get_batteries_js_config')) {
            wp_localize_script(
                'ecolitio-batteries-configurator',
                'ecoBatteriesConfig',
                ecolitio_get_batteries_js_config()
            );
        }
    }
}

// =============================================================================
// PERFORMANCE: EAGER IMAGE LOADING ON CATALOG & HOME LOOPS
// =============================================================================

add_filter('wp_img_tag_add_loading_attr', 'ecolitio_disable_lazy_load_on_catalog_loops', 20, 3);
function ecolitio_disable_lazy_load_on_catalog_loops($value, $image, $context)
{
    if (is_front_page() || is_shop() || is_product_category() || is_product_tag()) {
        return false;
    }
    return $value;
}

add_filter('wp_get_attachment_image_attributes', 'ecolitio_optimize_catalog_image_attributes', 20);
function ecolitio_optimize_catalog_image_attributes($attr)
{
    if (is_front_page() || is_shop() || is_product_category() || is_product_tag()) {
        unset($attr['loading']);
        $attr['decoding'] = 'async';
    }
    return $attr;
}

// =============================================================================
// RELIABILITY: PREVENT STRIPE EXPRESS CHECKOUT JS ERRORS ON 0 EUR SERVICES
// =============================================================================

add_filter('wc_stripe_hide_payment_request_on_product', 'ecolitio_hide_stripe_express_for_zero_price', 99, 2);
function ecolitio_hide_stripe_express_for_zero_price($hide, $post)
{
    if (!function_exists('wc_get_product')) {
        return $hide;
    }
    $prod = wc_get_product($post ? $post->ID : get_the_ID());
    return ($prod && (float) $prod->get_price() <= 0) ? true : $hide;
}

add_filter('wcpay_payment_request_is_product_supported', 'ecolitio_disable_wcpay_express_for_zero_price', 99, 2);
function ecolitio_disable_wcpay_express_for_zero_price($supported, $product)
{
    return ($product && (float) $product->get_price() <= 0) ? false : $supported;
}

add_action('wp_enqueue_scripts', 'ecolitio_dequeue_express_checkout_on_zero_price_products', 999);
function ecolitio_dequeue_express_checkout_on_zero_price_products()
{
    if (!is_product() || !function_exists('wc_get_product')) {
        return;
    }

    $prod = wc_get_product(get_queried_object_id());
    if (!$prod || (float) $prod->get_price() > 0) {
        return;
    }

    $handles = array(
        'wc_stripe_express_checkout',
        'wc-stripe-express-checkout',
        'wc-stripe-upe-classic',
        'wc-stripe-payment-request',
        'WCPAY_EXPRESS_CHECKOUT',
        'wcpay-express-checkout',
        'wcpay-payment-request',
        'ppcp-smart-button',
    );

    foreach ($handles as $handle) {
        wp_dequeue_script($handle);
        wp_deregister_script($handle);
    }
}

// =============================================================================
// TECHNICAL SEO METADATA (HOME & SOBRE NOSOTROS)
// =============================================================================

function ecolitio_custom_seo_title($title)
{
    if (is_front_page()) {
        return 'EcoLitio | Baterías de Litio a Medida, Reparación y Celdas PowerCycle';
    }
    if (is_page(1070)) {
        return 'Sobre nosotros | EcoLitio · Celdas y Baterías de Litio';
    }
    return $title;
}

function ecolitio_custom_seo_description($desc)
{
    if (is_front_page()) {
        return 'Fabricación y reparación de baterías de litio a medida (12V–72V), celdas certificadas PowerCycle, BMS y componentes Makeparts en España. Diagnóstico gratuito.';
    }
    if (is_page(1070)) {
        return 'Conoce EcoLitio, especialistas en baterías de litio a medida, celdas certificadas PowerCycle y laboratorio de reparación.';
    }
    return $desc;
}

add_filter('pre_get_document_title', 'ecolitio_custom_seo_title', 99);
add_filter('aioseo_title', 'ecolitio_custom_seo_title', 99);
add_filter('aioseo_description', 'ecolitio_custom_seo_description', 99);

add_filter('aioseo_facebook_tags', 'ecolitio_custom_seo_og_tags', 99);
function ecolitio_custom_seo_og_tags($tags)
{
    if ((is_front_page() || is_page(1070)) && is_array($tags)) {
        $tags['og:title'] = ecolitio_custom_seo_title('');
        $tags['og:description'] = ecolitio_custom_seo_description('');
    }
    return $tags;
}

add_filter('aioseo_twitter_tags', 'ecolitio_custom_seo_twitter_tags', 99);
function ecolitio_custom_seo_twitter_tags($tags)
{
    if ((is_front_page() || is_page(1070)) && is_array($tags)) {
        $tags['twitter:title'] = ecolitio_custom_seo_title('');
        $tags['twitter:description'] = ecolitio_custom_seo_description('');
    }
    return $tags;
}
