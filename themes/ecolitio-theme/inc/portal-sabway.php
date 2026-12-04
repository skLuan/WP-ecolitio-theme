<?php
/**
 * Taller Sabway — Minimalist Architectural B2B Portal Module
 *
 * Strictly isolated from Public Storefront and from the other B2B partners:
 *   - Role: `taller_sabway`
 *   - Login Page: `/sabway-login/` (ID 2453)
 *   - Shop Page: `/tienda-sabway/` (ID 3069)
 *   - Mi Cuenta Welcome Template: ID 4694 (Root `.eco-account-root-sabway`)
 *   - Custom Battery Product: ID 4562 (Single Template ID 3458 + `templates/taller-sabway-battery-form.php`)
 *   - Repairs Product: `/producto/reparaciones/` (Template 2846, `.eco-repara-root-sabway`)
 *   - Standard Sabway Battery PDPs (Template 2553)
 *   - Cart Page: `/carrito/` (ID 2115) & Side Mini-Cart
 *
 * @package Ecolitio
 * @since   2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Determine whether the current request belongs to the Taller Sabway B2B context
 * (authenticated `taller_sabway` session OR its dedicated login gateway page).
 *
 * @return bool
 */
function ecolitio_is_portal_sabway_context()
{
    if (is_admin() && !wp_doing_ajax()) {
        return false;
    }

    if (function_exists('user_has_taller_role') && user_has_taller_role('taller_sabway')) {
        return true;
    }

    if (!is_user_logged_in() && function_exists('is_page') && (is_page(2453) || is_page('sabway-login'))) {
        return true;
    }

    return false;
}

/**
 * Check if Sabway user is currently in the shopping cart context (page or WC cart AJAX).
 *
 * @return bool
 */
function ecolitio_is_sabway_cart_context()
{
    if (!function_exists('user_has_taller_role') || !user_has_taller_role('taller_sabway')) {
        return false;
    }
    if (function_exists('is_checkout') && is_checkout()) {
        return false;
    }
    return (function_exists('is_cart') && is_cart())
        || defined('WOOCOMMERCE_CART')
        || (function_exists('is_page') && is_page(2115));
}

/**
 * Check if Sabway user is currently in the checkout context (page or WC checkout AJAX).
 *
 * @return bool
 */
function ecolitio_is_sabway_checkout_context()
{
    if (!function_exists('user_has_taller_role') || !user_has_taller_role('taller_sabway')) {
        return false;
    }
    return (function_exists('is_checkout') && is_checkout())
        || defined('WOOCOMMERCE_CHECKOUT')
        || (function_exists('is_page') && is_page(2116));
}

/**
 * Resolve minimum published variation price for Sabway Custom Battery (Product 4562).
 *
 * @return string Formatted EUR price label (e.g. "36,72 €")
 */
function ecolitio_get_sabway_medida_min_price_label()
{
    if (function_exists('wc_get_product')) {
        $product = wc_get_product(4562);
        if ($product && method_exists($product, 'get_variation_price')) {
            $min_price = (float) $product->get_variation_price('min', true);
            if ($min_price > 0) {
                return number_format($min_price, 2, ',', '.') . ' €';
            }
        }
    }
    return '36,72 €';
}

/**
 * Add isolated page-specific body classes for Taller Sabway.
 */
add_filter('body_class', 'ecolitio_portal_sabway_body_classes', 30);
function ecolitio_portal_sabway_body_classes($classes)
{
    if (!ecolitio_is_portal_sabway_context()) {
        return $classes;
    }

    $classes[] = 'eco-b2b-portal';
    $classes[] = 'eco-portal-sabway';

    if (function_exists('is_page') && (is_page(2453) || is_page('sabway-login'))) {
        $classes[] = 'eco-b2b-login-page';
        $classes[] = 'eco-portal-sabway--login';
    }

    if (function_exists('is_page') && (is_page(3069) || is_page('tienda-sabway'))) {
        $classes[] = 'eco-portal-sabway--shop';
    }

    if ((function_exists('is_account_page') && is_account_page()) || (function_exists('is_page') && is_page(2117))) {
        $classes[] = 'eco-portal-sabway--account';
    }

    if (function_exists('is_singular') && is_singular('product')) {
        $qid  = (int) get_queried_object_id();
        $post = $qid ? get_post($qid) : null;
        $slug = ($post && isset($post->post_name)) ? $post->post_name : '';

        if ($qid === 4562 || $slug === 'bateria-sabway') {
            $classes[] = 'eco-portal-sabway--medida';
        } elseif ($slug === 'reparaciones') {
            $classes[] = 'eco-portal-sabway--reparaciones';
        } else {
            $classes[] = 'eco-portal-sabway--pdp';
        }
    }

    if (ecolitio_is_sabway_cart_context()) {
        $classes[] = 'eco-portal-sabway--cart';
        if (function_exists('WC') && WC()->cart && WC()->cart->is_empty()) {
            $classes[] = 'eco-sabway-cart-empty';
        }
    }

    if (ecolitio_is_sabway_checkout_context()) {
        $classes[] = 'eco-portal-sabway--checkout';
    }

    return array_values(array_unique($classes));
}

/**
 * Clean SEO document title on /sabway-login/.
 */
add_filter('pre_get_document_title', 'ecolitio_portal_sabway_seo_title', 100);
add_filter('aioseo_title', 'ecolitio_portal_sabway_seo_title', 100);
function ecolitio_portal_sabway_seo_title($title)
{
    if (function_exists('is_page') && (is_page(2453) || is_page('sabway-login'))) {
        return 'Portal Sabway | EcoLitio';
    }
    return $title;
}

/**
 * Enqueue Taller Sabway's dedicated CSS & JS with true cache-busting filemtime.
 * Properly deregisters the legacy `1.0.0` handles registered by `Taller_Role`.
 */
add_action('wp_enqueue_scripts', 'ecolitio_portal_sabway_enqueue_assets', 1020);
function ecolitio_portal_sabway_enqueue_assets()
{
    if (!ecolitio_is_portal_sabway_context()) {
        return;
    }

    $handle_base = 'taller-taller-sabway';
    $css_rel     = '/css/taller-taller-sabway.css';
    $js_rel      = '/js/taller-taller-sabway.js';
    $css_abs     = get_stylesheet_directory() . $css_rel;
    $js_abs      = get_stylesheet_directory() . $js_rel;

    if (file_exists($css_abs)) {
        wp_dequeue_style($handle_base . '-style');
        wp_deregister_style($handle_base . '-style');

        $css_deps = array();
        if (wp_style_is('elementor-frontend', 'registered')) {
            $css_deps[] = 'elementor-frontend';
        }
        wp_enqueue_style(
            $handle_base . '-style',
            get_stylesheet_directory_uri() . $css_rel,
            $css_deps,
            (string) filemtime($css_abs)
        );
    }

    if (file_exists($js_abs)) {
        wp_dequeue_script($handle_base . '-script');
        wp_deregister_script($handle_base . '-script');

        wp_enqueue_script(
            $handle_base . '-script',
            get_stylesheet_directory_uri() . $js_rel,
            array('jquery'),
            (string) filemtime($js_abs),
            true
        );

        $current_user = wp_get_current_user();
        $display_name = ($current_user && $current_user->ID)
            ? trim($current_user->first_name ? ($current_user->first_name . ($current_user->last_name ? ' ' . $current_user->last_name : '')) : $current_user->display_name)
            : 'Sabway';

        $uploads_studio = trailingslashit(home_url('/wp-content/uploads/2026/11'));
        $theme_assets   = trailingslashit(get_stylesheet_directory_uri() . '/assets');

        wp_localize_script(
            $handle_base . '-script',
            'ecoSabwayPortal',
            array(
                'whiteLogoUrl'    => home_url('/wp-content/uploads/2026/01/Logo-Sabway-Blanco.svg'),
                'ecoWhiteLogoUrl' => home_url('/wp-content/uploads/2026/11/ecolitio-logo-header-oscuro.png'),
                'talleresUrl'     => home_url('/talleres-afiliados/'),
                'shopUrl'         => home_url('/tienda-sabway/'),
                'customBatUrl'    => home_url('/producto/bateria-sabway/'),
                'repairUrl'       => home_url('/producto/reparaciones/'),
                'ordersUrl'       => home_url('/mi-cuenta/orders/'),
                'lostPassUrl'     => function_exists('wp_lostpassword_url') ? wp_lostpassword_url() : home_url('/mi-cuenta/lost-password/'),
                'userName'        => $display_name,
                'minCustomPrice'  => ecolitio_get_sabway_medida_min_price_label(),
                'assetsBase'      => $theme_assets,
                'studioMedia'     => array(
                    'initial'  => $uploads_studio . 'ecolitio-tienda-catalogo-estudio.jpg',
                    'v12'      => $uploads_studio . 'ecolitio-medida-pack-compacto.jpg',
                    'v24'      => $uploads_studio . 'ecolitio-medida-pack-24v.jpg',
                    'v36'      => $uploads_studio . 'ecolitio-bateria-medida-estudio.jpg',
                    'v48'      => $uploads_studio . 'ecolitio-medida-pack-48v.jpg',
                    'v52'      => $uploads_studio . 'ecolitio-medida-pack-52v.jpg',
                    'v60'      => $uploads_studio . 'ecolitio-medida-pack-alta-capacidad.jpg',
                    'internal' => $uploads_studio . 'ecolitio-medida-ubicacion-interna.jpg',
                    'external' => $uploads_studio . 'ecolitio-medida-ubicacion-externa.jpg',
                ),
            )
        );
    }
}

/**
 * Top orientation bar on /carrito/ for Sabway users.
 */
add_action('woocommerce_before_cart', 'ecolitio_sabway_cart_top_bar', 5);
function ecolitio_sabway_cart_top_bar()
{
    if (!ecolitio_is_sabway_cart_context() || !function_exists('WC') || !WC()->cart || WC()->cart->is_empty()) {
        return;
    }

    $count    = (int) WC()->cart->get_cart_contents_count();
    $count_lb = $count === 1 ? '1 artículo' : ($count . ' artículos');
    $shop_url = esc_url(home_url('/tienda-sabway/'));
    ?>
    <div class="eco-sab-cart-topbar">
        <div class="eco-sab-cart-topbar__left">
            <h1 class="eco-sab-cart-topbar__title">Pedido Sabway</h1>
            <span class="eco-sab-cart-topbar__count"><?php echo esc_html($count_lb); ?></span>
        </div>
        <a href="<?php echo $shop_url; ?>" class="eco-sab-cart-topbar__back">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            <span>Seguir comprando en Stock Sabway</span>
        </a>
    </div>
    <?php
}

/**
 * Clean custom battery header badges in Sabway cart table.
 */
add_filter('woocommerce_cart_item_name', 'ecolitio_sabway_format_cart_item_name', 20, 3);
function ecolitio_sabway_format_cart_item_name($name, $cart_item, $cart_item_key)
{
    if (!ecolitio_is_sabway_cart_context()) {
        return $name;
    }

    if (did_action('woocommerce_before_cart_contents') <= did_action('woocommerce_after_cart_contents')) {
        return $name;
    }

    $_product = isset($cart_item['data']) ? $cart_item['data'] : null;
    if (!$_product || !is_a($_product, 'WC_Product')) {
        return $name;
    }

    if (!empty($cart_item['_sabway_custom_order'])) {
        $parent_id  = $_product->is_type('variation') ? $_product->get_parent_id() : $_product->get_id();
        $base_title = $parent_id ? get_the_title($parent_id) : $_product->get_title();
        $permalink  = $_product->is_visible() ? $_product->get_permalink($cart_item) : '';

        $elec = isset($cart_item['_sabway_electrical_specs']) && is_array($cart_item['_sabway_electrical_specs'])
            ? $cart_item['_sabway_electrical_specs']
            : array();
        $volt = !empty($elec['voltage']) ? trim((string) $elec['voltage']) : '';
        $amp  = !empty($elec['amperage']) ? trim((string) $elec['amperage']) : '';
        $dist = !empty($elec['distance_range_km']) ? intval($elec['distance_range_km']) : 0;

        $badges = array();
        if ($volt !== '' || $amp !== '') {
            $badges[] = '<span class="eco-sab-spec-chip is-primary">' . esc_html(trim($volt . ($volt !== '' && $amp !== '' ? ' · ' : '') . $amp)) . '</span>';
        }
        if ($dist > 0) {
            $badges[] = '<span class="eco-sab-spec-chip"><strong>~' . esc_html($dist . ' km') . '</strong> <span>est.</span></span>';
        }

        $title_html = $permalink
            ? sprintf('<a class="eco-sab-cart-link" href="%s">%s</a>', esc_url($permalink), esc_html($base_title))
            : '<span class="eco-sab-cart-link">' . esc_html($base_title) . '</span>';

        return $title_html . (!empty($badges) ? '<div class="eco-sab-cart-badges">' . implode('', $badges) . '</div>' : '');
    }

    return $name;
}

/**
 * Avoid duplicating Voltaje/Amperaje/Autonomía inside dl.variation on Sabway cart table.
 */
add_filter('woocommerce_get_item_data', 'ecolitio_sabway_trim_duplicate_cart_meta', 20, 2);
function ecolitio_sabway_trim_duplicate_cart_meta($item_data, $cart_item)
{
    if (empty($cart_item['_sabway_custom_order']) || !ecolitio_is_sabway_cart_context()) {
        return $item_data;
    }

    if (did_action('woocommerce_before_cart_contents') <= did_action('woocommerce_after_cart_contents')) {
        return $item_data;
    }

    $skip = array('Voltaje', 'Amperaje', 'Autonomía');
    return array_values(array_filter($item_data, function ($row) use ($skip) {
        return !isset($row['key']) || !in_array($row['key'], $skip, true);
    }));
}

/**
 * Self-explanatory shipping option cards on Sabway /carrito/.
 */
add_filter('woocommerce_cart_shipping_method_full_label', 'ecolitio_sabway_format_cart_shipping_label', 20, 2);
function ecolitio_sabway_format_cart_shipping_label($label, $method)
{
    if ((!ecolitio_is_sabway_cart_context() && !ecolitio_is_sabway_checkout_context()) || !is_object($method)) {
        return $label;
    }

    $raw_name = method_exists($method, 'get_label') ? trim(wp_strip_all_tags($method->get_label())) : '';
    $lower    = function_exists('mb_strtolower') ? mb_strtolower($raw_name, 'UTF-8') : strtolower($raw_name);

    if (strpos($lower, 'precio fijo') !== false || $lower === 'flat rate') {
        $clean_name = 'Envío a taller';
    } elseif (strpos($lower, 'recogida local') !== false || $lower === 'local pickup') {
        $clean_name = 'Recogida en tienda';
    } elseif (strpos($lower, 'envío gratuito') !== false || strpos($lower, 'free shipping') !== false) {
        $clean_name = 'Envío estándar';
    } else {
        $clean_name = $raw_name !== '' ? $raw_name : 'Envío';
    }

    $cost = isset($method->cost) ? (float) $method->cost : 0.0;
    if ($cost > 0 && function_exists('WC') && WC()->cart) {
        $display_cost = WC()->cart->display_prices_including_tax()
            ? ($cost + (method_exists($method, 'get_shipping_tax') ? (float) $method->get_shipping_tax() : 0.0))
            : $cost;
        $cost_html = '<span class="eco-sab-ship-option__cost">' . wc_price($display_cost) . '</span>';
    } else {
        $cost_html = '<span class="eco-sab-ship-option__cost is-free">Gratis</span>';
    }

    return '<span class="eco-sab-ship-option">'
        . '<span class="eco-sab-ship-option__name">' . esc_html($clean_name) . '</span>'
        . $cost_html
        . '</span>';
}

/**
 * Clear IVA transparency under Total on Sabway /carrito/.
 */
add_filter('woocommerce_cart_totals_order_total_html', 'ecolitio_sabway_format_cart_order_total_html', 20);
function ecolitio_sabway_format_cart_order_total_html($value)
{
    if (!ecolitio_is_sabway_cart_context() || !function_exists('WC') || !WC()->cart) {
        return $value;
    }

    if (!function_exists('wc_tax_enabled') || !wc_tax_enabled() || !WC()->cart->display_prices_including_tax()) {
        return $value;
    }

    $clean_value = preg_replace('/<small class="includes_tax">.*?<\/small>/is', '', (string) $value);
    $tax_amount  = method_exists(WC()->cart, 'get_taxes_total')
        ? (float) WC()->cart->get_taxes_total()
        : ((float) WC()->cart->get_cart_contents_tax() + (float) WC()->cart->get_shipping_tax());

    $note = $tax_amount > 0
        ? ('IVA incluido (' . html_entity_decode(wp_strip_all_tags(wc_price($tax_amount)), ENT_QUOTES, 'UTF-8') . ')')
        : 'IVA incluido';

    return '<div class="eco-sab-total-box">'
        . $clean_value
        . '<span class="eco-sab-tax-note">' . esc_html($note) . '</span>'
        . '</div>';
}

/**
 * Clarify WooCommerce labels on Sabway /carrito/.
 */
add_filter('gettext', 'ecolitio_sabway_clarify_cart_labels', 25, 3);
function ecolitio_sabway_clarify_cart_labels($translated, $text, $domain)
{
    if ($domain !== 'woocommerce' || !ecolitio_is_sabway_cart_context()) {
        return $translated;
    }

    if (
        ($text === 'Price' || $translated === 'Precio')
        && did_action('woocommerce_before_cart_table') > did_action('woocommerce_after_cart_table')
    ) {
        return 'Precio ud.';
    }

    if ($text === 'Cart totals' || $translated === 'Total final' || $translated === 'Total del carrito') {
        return 'Resumen del pedido';
    }

    if ($text === 'Proceed to checkout' || $translated === 'Seguir al checkout') {
        return 'Finalizar pedido';
    }

    return $translated;
}

/**
 * Dark obsidian Stripe UPE appearance on /mi-cuenta/add-payment-method/ for Sabway users.
 */
add_filter('wc_stripe_upe_appearance', 'ecolitio_sabway_stripe_upe_dark_appearance', 25, 2);
function ecolitio_sabway_stripe_upe_dark_appearance($appearance, $location = '')
{
    if (!ecolitio_is_portal_sabway_context()) {
        return $appearance;
    }

    if (!is_array($appearance)) {
        $appearance = array();
    }

    $appearance['theme'] = 'night';
    if (!isset($appearance['variables']) || !is_array($appearance['variables'])) {
        $appearance['variables'] = array();
    }
    $appearance['variables']['colorPrimary']    = '#D92329';
    $appearance['variables']['colorBackground'] = '#06080B';
    $appearance['variables']['colorText']       = '#FFFFFF';
    $appearance['variables']['colorTextSecondary'] = '#9CA3AF';
    $appearance['variables']['colorDanger']     = '#F87171';
    $appearance['variables']['borderRadius']    = '9px';

    if (!isset($appearance['rules']) || !is_array($appearance['rules'])) {
        $appearance['rules'] = array();
    }
    $appearance['rules']['.Input'] = array(
        'backgroundColor' => '#06080B',
        'border'          => '1px solid #242936',
        'color'           => '#FFFFFF',
        'boxShadow'       => 'none',
    );
    $appearance['rules']['.Input:focus'] = array(
        'border'    => '1px solid #D92329',
        'boxShadow' => 'none',
    );
    $appearance['rules']['.Label'] = array(
        'color'      => '#D4D8E1',
        'fontSize'   => '13px',
        'fontWeight' => '500',
    );

    return $appearance;
}

/**
 * Determine whether payment method restrictions apply for an authenticated Sabway B2B session.
 * Never alters WP Admin settings pages or other portals/public storefront.
 *
 * @return bool
 */
function ecolitio_is_sabway_payment_restricted_context()
{
    if (is_admin() && !wp_doing_ajax()) {
        return false;
    }

    if (!function_exists('user_has_taller_role')) {
        return false;
    }

    if (!did_action('set_current_user') && !did_action('init')) {
        return false;
    }

    return user_has_taller_role('taller_sabway');
}

/**
 * Sabway B2B Payments: allow ONLY Direct Bank Transfer (`bacs`) and Credit/Debit Card (`stripe`).
 * Removes ViaBill (`viabill_official`), Klarna (`stripe_klarna`), Link (`stripe_link`), etc. server-side.
 */
add_filter('woocommerce_available_payment_gateways', 'ecolitio_sabway_filter_payment_gateways', 999);
function ecolitio_sabway_filter_payment_gateways($gateways)
{
    if (!ecolitio_is_sabway_payment_restricted_context() || !is_array($gateways)) {
        return $gateways;
    }

    $allowed = array('bacs', 'stripe');
    foreach (array_keys($gateways) as $gateway_id) {
        if (!in_array($gateway_id, $allowed, true)) {
            unset($gateways[$gateway_id]);
        }
    }

    return $gateways;
}

/**
 * Disable Stripe Optimized Checkout Element (which bundles Klarna & shows "Payment options")
 * for Sabway users so Stripe renders strictly as "Tarjeta de Crédito / Débito" (card only).
 */
add_filter('wc_stripe_is_optimized_checkout_available', 'ecolitio_sabway_disable_stripe_oce', 999);
function ecolitio_sabway_disable_stripe_oce($is_available)
{
    if (ecolitio_is_sabway_payment_restricted_context()) {
        return false;
    }
    return $is_available;
}

/**
 * Restrict Stripe accepted UPE methods to `card` only for Sabway users (no Klarna / Link).
 */
add_filter('option_woocommerce_stripe_settings', 'ecolitio_sabway_filter_stripe_settings', 999);
function ecolitio_sabway_filter_stripe_settings($settings)
{
    if (!ecolitio_is_sabway_payment_restricted_context() || !is_array($settings)) {
        return $settings;
    }

    $settings['optimized_checkout_element'] = 'no';
    $settings['upe_checkout_experience_accepted_payments'] = array('card');

    return $settings;
}

/**
 * Ensure client-side Stripe UPE params expose only `card` (strip Klarna/Link) for Sabway users.
 */
add_filter('wc_stripe_upe_params', 'ecolitio_sabway_filter_stripe_upe_params', 999);
function ecolitio_sabway_filter_stripe_upe_params($params)
{
    if (!ecolitio_is_sabway_payment_restricted_context() || !is_array($params)) {
        return $params;
    }

    $params['isOCEnabled']                 = false;
    $params['shouldShowOptimizedCheckout'] = false;

    if (isset($params['paymentMethodsConfig']) && is_array($params['paymentMethodsConfig'])) {
        $params['paymentMethodsConfig'] = array_intersect_key(
            $params['paymentMethodsConfig'],
            array('card' => true)
        );
    }

    if (isset($params['enabledPaymentMethods']) && is_array($params['enabledPaymentMethods'])) {
        $params['enabledPaymentMethods'] = array_values(array_intersect($params['enabledPaymentMethods'], array('card')));
    }

    return $params;
}

/**
 * Disable ViaBill gateway & pricetag widgets completely for Sabway users.
 */
add_filter('option_woocommerce_viabill_official_settings', 'ecolitio_sabway_disable_viabill_settings', 999);
function ecolitio_sabway_disable_viabill_settings($settings)
{
    if (!ecolitio_is_sabway_payment_restricted_context() || !is_array($settings)) {
        return $settings;
    }

    $settings['enabled']              = 'no';
    $settings['pricetag-enabled']     = 'no';
    $settings['pricetag-on-product']  = 'no';
    $settings['pricetag-on-cart']     = 'no';
    $settings['pricetag-on-checkout'] = 'no';

    return $settings;
}
