<?php
/**
 * EcoLitio Standard Batteries Catalog & 4-Step Visual Configurator
 *
 * Manages ascending voltage ordering on /categoria-producto/baterias/,
 * scoped body classes, and localized configuration data for js/batteries-configurator.js.
 *
 * Strictly scoped to public shoppers via ecolitio_is_public_shopper().
 *
 * @package Ecolitio
 * @since   1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registry of public standard lithium battery product IDs (24V–60V).
 *
 * @return array<int, array{volt: string, url: string}>
 */
function ecolitio_get_standard_batteries_map()
{
    return array(
        2317 => array('volt' => '24V', 'url' => home_url('/producto/bateria-de-litio-24v/')),
        2329 => array('volt' => '36V', 'url' => home_url('/producto/bateria-de-litio-36v/')),
        2340 => array('volt' => '48V', 'url' => home_url('/producto/bateria-de-litio-48v/')),
        2351 => array('volt' => '52V', 'url' => home_url('/producto/bateria-de-litio-52v/')),
        2362 => array('volt' => '60V', 'url' => home_url('/producto/bateria-de-litio-60v/')),
    );
}

/**
 * Check whether the current request is either the /categoria-producto/baterias/ archive
 * or one of the 5 standard battery product pages.
 *
 * @return bool
 */
function ecolitio_is_standard_batteries_context()
{
    if (!function_exists('is_product_category') || !function_exists('is_product')) {
        return false;
    }

    if (is_product_category('baterias')) {
        return true;
    }

    if (is_product()) {
        $map = ecolitio_get_standard_batteries_map();
        return isset($map[(int) get_queried_object_id()]);
    }

    return false;
}

/**
 * Build localized JS configuration passed to js/batteries-configurator.js.
 *
 * @return array
 */
function ecolitio_get_batteries_js_config()
{
    $std_bats = ecolitio_get_standard_batteries_map();
    $cur_pid = (function_exists('is_product') && is_product()) ? (int) get_queried_object_id() : 0;

    return array(
        'isBatArchive' => function_exists('is_product_category') && is_product_category('baterias'),
        'isStdPdp'     => isset($std_bats[$cur_pid]),
        'curPid'       => $cur_pid,
        'stdBats'      => $std_bats,
        'customUrl'    => home_url('/producto/bateria-medida/'),
        'repairUrl'    => home_url('/producto/reparaciones/'),
    );
}

/**
 * Order /categoria-producto/baterias/ ascending: 24V -> 36V -> 48V -> 52V -> 60V -> A medida.
 */
add_filter('posts_orderby', 'ecolitio_order_standard_batteries_archive', 25, 2);
function ecolitio_order_standard_batteries_archive($orderby, $query)
{
    if (is_admin() || !function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return $orderby;
    }

    if (function_exists('is_product_category') && is_product_category('baterias') && $query->get('post_type') === 'product') {
        global $wpdb;
        return "FIELD({$wpdb->posts}.ID, 2317, 2329, 2340, 2351, 2362, 4616) ASC, {$wpdb->posts}.menu_order ASC";
    }

    return $orderby;
}

/**
 * Add scoped body classes for standard battery pages and /categoria-producto/baterias/.
 */
add_filter('body_class', 'ecolitio_standard_batteries_body_classes', 25);
function ecolitio_standard_batteries_body_classes($classes)
{
    if (!function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return $classes;
    }

    $std_bats = ecolitio_get_standard_batteries_map();
    if (function_exists('is_product') && is_product() && isset($std_bats[(int) get_queried_object_id()])) {
        $classes[] = 'eco-std-battery-pdp';
    }
    if (function_exists('is_product_category') && is_product_category('baterias')) {
        $classes[] = 'eco-baterias-archive';
    }

    return $classes;
}
