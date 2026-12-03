<?php
/**
 * Taller Sabway — Dedicated B2B Portal Module
 *
 * Completely isolated from Public Storefront and from the other B2B partners:
 *   - Role: `taller_sabway`
 *   - Login Page: `/sabway-login/` (ID 2453)
 *   - Shop Page: ID 3069
 *   - Mi Cuenta Welcome Template: ID 4694 (Root `.eco-account-root-sabway`)
 *   - Custom Battery Product: ID 4562 (Single Template ID 3458 + `templates/taller-sabway-battery-form.php`)
 *   - Stylesheet: `css/taller-taller-sabway.css`
 *   - Script: `js/taller-taller-sabway.js`
 *
 * @package Ecolitio
 * @since   1.6.0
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
 * Add isolated body classes (`eco-b2b-portal`, `eco-portal-sabway`) for Taller Sabway.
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

    return array_values(array_unique($classes));
}

/**
 * Enqueue Taller Sabway's dedicated CSS & JS with cache-busting filemtime
 * (covers both authenticated portal pages AND its login gateway page).
 */
add_action('wp_enqueue_scripts', 'ecolitio_portal_sabway_enqueue_assets', 1020);
function ecolitio_portal_sabway_enqueue_assets()
{
    if (!ecolitio_is_portal_sabway_context()) {
        return;
    }

    $handle_base = 'taller-' . str_replace('_', '-', 'taller_sabway');
    $css_rel     = '/css/taller-taller-sabway.css';
    $js_rel      = '/js/taller-taller-sabway.js';
    $css_abs     = get_stylesheet_directory() . $css_rel;
    $js_abs      = get_stylesheet_directory() . $js_rel;

    if (file_exists($css_abs)) {
        wp_dequeue_style($handle_base . '-style');
        wp_enqueue_style(
            $handle_base . '-style',
            get_stylesheet_directory_uri() . $css_rel,
            array(),
            (string) filemtime($css_abs)
        );
    }

    if (file_exists($js_abs)) {
        if (!wp_script_is($handle_base . '-script', 'enqueued')) {
            wp_enqueue_script(
                $handle_base . '-script',
                get_stylesheet_directory_uri() . $js_rel,
                array('jquery'),
                (string) filemtime($js_abs),
                true
            );
        }
    }
}
