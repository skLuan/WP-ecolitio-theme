<?php
/**
 * EcoLitio Public Cart Clarity & UX Module (/carrito/, Page ID 2115)
 *
 * Makes the public shopping cart effortless to understand while preserving
 * 100% B2B isolation (`taller_sabway`, `taller_del_patinete`, `taller_ecolife`):
 *   - Top cart orientation bar ("Tu carrito · X artículos" + "Seguir comprando")
 *     that auto-refreshes with WooCommerce AJAX and disappears when empty.
 *   - Clean separation of product base title vs. selected variation specs
 *     (e.g. "Color: Negro · Calibre: 14AWG") and custom battery parameters.
 *   - Clear column headers ("Producto", "Precio ud.", "Cantidad", "Subtotal").
 *   - Self-explanatory shipping options ("Envío a domicilio — €4,55" vs.
 *     "Recogida en tienda — Gratis") with visible "Envío" heading & destination.
 *   - Transparent order total with included IVA breakdown ("IVA incluido").
 *
 * @package Ecolitio
 * @since   1.3.2
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if the current page view is the public /carrito/ page.
 *
 * @return bool
 */
function ecolitio_is_public_cart_view()
{
    if (!function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return false;
    }

    if (function_exists('is_checkout') && is_checkout()) {
        return false;
    }

    return (function_exists('is_cart') && is_cart()) || (function_exists('is_page') && is_page(2115));
}

/**
 * Check if we are rendering cart markup either on initial /carrito/ load or during WC cart AJAX.
 *
 * @return bool
 */
function ecolitio_is_public_cart_context()
{
    if (!function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return false;
    }

    if (function_exists('is_checkout') && is_checkout()) {
        return false;
    }

    if ((function_exists('is_cart') && is_cart()) || defined('WOOCOMMERCE_CART')) {
        return true;
    }

    return function_exists('is_page') && is_page(2115);
}

/**
 * Add scoped body classes on /carrito/ for public shoppers.
 */
add_filter('body_class', 'ecolitio_add_public_cart_body_class', 25);
function ecolitio_add_public_cart_body_class($classes)
{
    if (ecolitio_is_public_cart_view()) {
        $classes[] = 'eco-public-cart';
        if (function_exists('WC') && WC()->cart && WC()->cart->is_empty()) {
            $classes[] = 'eco-cart-is-empty';
        }
    }
    return $classes;
}

/**
 * Render clean top header inside `.woocommerce` right above `.e-cart__container`
 * so WooCommerce AJAX (`updated_wc_div`) updates item counts automatically.
 */
add_action('woocommerce_before_cart', 'ecolitio_render_public_cart_top_bar', 5);
function ecolitio_render_public_cart_top_bar()
{
    if (!ecolitio_is_public_cart_context() || !function_exists('WC') || !WC()->cart || WC()->cart->is_empty()) {
        return;
    }

    $count    = (int) WC()->cart->get_cart_contents_count();
    $count_lb = $count === 1 ? '1 artículo' : ($count . ' artículos');
    $shop_url = esc_url(home_url('/tienda/'));
    ?>
    <div class="eco-cart-topbar">
        <div class="eco-cart-topbar__title-group">
            <h1 class="eco-cart-topbar__title">Tu carrito</h1>
            <span class="eco-cart-topbar__count"><?php echo esc_html($count_lb); ?></span>
        </div>
        <a href="<?php echo $shop_url; ?>" class="eco-cart-topbar__back">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            <span>Seguir comprando</span>
        </a>
    </div>
    <?php
}

/**
 * Separate base product name from variation attributes inside the main cart table
 * so long variation titles become cleanly structured and easy to scan.
 */
add_filter('woocommerce_cart_item_name', 'ecolitio_format_public_cart_item_name', 20, 3);
function ecolitio_format_public_cart_item_name($name, $cart_item, $cart_item_key)
{
    if (!ecolitio_is_public_cart_context()) {
        return $name;
    }

    // Apply ONLY inside the main cart table tbody (never inside header mini-cart)
    if (did_action('woocommerce_before_cart_contents') <= did_action('woocommerce_after_cart_contents')) {
        return $name;
    }

    $_product = isset($cart_item['data']) ? $cart_item['data'] : null;
    if (!$_product || !is_a($_product, 'WC_Product')) {
        return $name;
    }

    // Custom-built battery: clean base title + prominent electrical highlight chips
    if (!empty($cart_item['_sabway_custom_order'])) {
        $parent_id  = $_product->is_type('variation') ? $_product->get_parent_id() : $_product->get_id();
        $base_title = $parent_id ? get_the_title($parent_id) : $_product->get_title();
        $permalink  = $_product->is_visible() ? $_product->get_permalink($cart_item) : '';

        $elec  = isset($cart_item['_sabway_electrical_specs']) && is_array($cart_item['_sabway_electrical_specs'])
            ? $cart_item['_sabway_electrical_specs']
            : array();
        $volt  = !empty($elec['voltage']) ? trim((string) $elec['voltage']) : '';
        $amp   = !empty($elec['amperage']) ? trim((string) $elec['amperage']) : '';
        $dist  = !empty($elec['distance_range_km']) ? intval($elec['distance_range_km']) : 0;

        $badges = array();
        if ($volt !== '' || $amp !== '') {
            $pack_label = trim($volt . ($volt !== '' && $amp !== '' ? ' · ' : '') . $amp);
            $badges[] = '<span class="eco-cart-spec-chip is-primary">' . esc_html($pack_label) . '</span>';
        }
        if ($dist > 0) {
            $badges[] = '<span class="eco-cart-spec-chip">'
                . '<strong>~' . esc_html($dist . ' km') . '</strong>'
                . '<span class="eco-cart-spec-chip__k">est.</span>'
                . '</span>';
        }

        $title_html = $permalink
            ? sprintf('<a class="eco-cart-item-link" href="%s">%s</a>', esc_url($permalink), esc_html($base_title))
            : '<span class="eco-cart-item-link">' . esc_html($base_title) . '</span>';

        return $title_html . (!empty($badges) ? '<div class="eco-cart-item-specs eco-cart-item-specs--custom">' . implode('', $badges) . '</div>' : '');
    }

    if (!$_product->is_type('variation')) {
        return $name;
    }

    // Only extract inline attributes when WooCommerce hasn't already placed them in dl.variation
    $existing_item_data = function_exists('wc_get_formatted_cart_item_data')
        ? trim((string) wc_get_formatted_cart_item_data($cart_item))
        : '';
    if ($existing_item_data !== '') {
        return $name;
    }

    $parent_id  = $_product->get_parent_id();
    $base_title = $parent_id ? get_the_title($parent_id) : $_product->get_title();
    $permalink  = $_product->is_visible() ? $_product->get_permalink($cart_item) : '';

    $chips = array();
    $variations = isset($cart_item['variation']) && is_array($cart_item['variation'])
        ? $cart_item['variation']
        : $_product->get_variation_attributes();

    foreach ($variations as $attr_key => $attr_val) {
        if ($attr_val === '' || $attr_val === null) {
            continue;
        }
        $clean_tax = str_replace('attribute_', '', (string) $attr_key);
        $label     = function_exists('wc_attribute_label') ? wc_attribute_label($clean_tax, $_product) : $clean_tax;
        $label     = ucfirst(trim(str_replace(array('pa_', '-', '_'), array('', ' ', ' '), $label)));

        $display_val = (string) $attr_val;
        if (taxonomy_exists($clean_tax)) {
            $term = get_term_by('slug', $attr_val, $clean_tax);
            if ($term && !is_wp_error($term)) {
                $display_val = $term->name;
            }
        }

        $chips[] = '<span class="eco-cart-spec-chip">'
            . '<span class="eco-cart-spec-chip__k">' . esc_html($label) . ':</span> '
            . '<strong>' . esc_html($display_val) . '</strong>'
            . '</span>';
    }

    if (empty($chips)) {
        return $name;
    }

    $title_html = $permalink
        ? sprintf('<a class="eco-cart-item-link" href="%s">%s</a>', esc_url($permalink), esc_html($base_title))
        : '<span class="eco-cart-item-link">' . esc_html($base_title) . '</span>';

    return $title_html . '<div class="eco-cart-item-specs">' . implode('', $chips) . '</div>';
}

/**
 * Make WooCommerce shipping methods self-explanatory on /carrito/:
 *   - "Precio fijo: €4,55" -> "Envío a domicilio" on left + "€4,55" on right
 *   - "Recogida local"     -> "Recogida en tienda" on left + "Gratis" on right
 */
add_filter('woocommerce_cart_shipping_method_full_label', 'ecolitio_format_public_cart_shipping_label', 20, 2);
function ecolitio_format_public_cart_shipping_label($label, $method)
{
    if (!ecolitio_is_public_cart_context() || !is_object($method)) {
        return $label;
    }

    $raw_name = method_exists($method, 'get_label') ? trim(wp_strip_all_tags($method->get_label())) : '';
    $lower    = function_exists('mb_strtolower') ? mb_strtolower($raw_name, 'UTF-8') : strtolower($raw_name);

    if (strpos($lower, 'precio fijo') !== false || $lower === 'flat rate') {
        $clean_name = 'Envío a domicilio';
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
        $cost_html = '<span class="eco-ship-option__cost">' . wc_price($display_cost) . '</span>';
    } else {
        $cost_html = '<span class="eco-ship-option__cost is-free">Gratis</span>';
    }

    return '<span class="eco-ship-option">'
        . '<span class="eco-ship-option__name">' . esc_html($clean_name) . '</span>'
        . $cost_html
        . '</span>';
}

/**
 * Add clear IVA transparency right under the Total amount on /carrito/.
 */
add_filter('woocommerce_cart_totals_order_total_html', 'ecolitio_format_public_cart_order_total_html', 20);
function ecolitio_format_public_cart_order_total_html($value)
{
    if (!ecolitio_is_public_cart_context() || !function_exists('WC') || !WC()->cart) {
        return $value;
    }

    if (!function_exists('wc_tax_enabled') || !wc_tax_enabled() || !WC()->cart->display_prices_including_tax()) {
        return $value;
    }

    // Remove default inline <small class="includes_tax"> if present so we don't duplicate
    $clean_value = preg_replace('/<small class="includes_tax">.*?<\/small>/is', '', (string) $value);
    $tax_amount  = method_exists(WC()->cart, 'get_taxes_total')
        ? (float) WC()->cart->get_taxes_total()
        : ((float) WC()->cart->get_cart_contents_tax() + (float) WC()->cart->get_shipping_tax());

    $note = $tax_amount > 0
        ? ('IVA incluido (' . html_entity_decode(wp_strip_all_tags(wc_price($tax_amount)), ENT_QUOTES, 'UTF-8') . ')')
        : 'IVA incluido';

    return '<div class="eco-order-total-box">'
        . $clean_value
        . '<span class="eco-order-tax-note">' . esc_html($note) . '</span>'
        . '</div>';
}

/**
 * Clarify table column headers on /carrito/ ("Precio" -> "Precio ud.").
 */
add_filter('gettext', 'ecolitio_clarify_public_cart_column_labels', 25, 3);
function ecolitio_clarify_public_cart_column_labels($translated, $text, $domain)
{
    if ($domain !== 'woocommerce' || !ecolitio_is_public_cart_context()) {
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
        return 'Finalizar compra';
    }

    return $translated;
}
