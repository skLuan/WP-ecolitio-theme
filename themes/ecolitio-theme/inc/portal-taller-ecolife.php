<?php
/**
 * Taller EcoLife — Dedicated B2B Portal Module
 *
 * Completely isolated from Public Storefront and from the other B2B partners:
 *   - Role: `taller_ecolife`
 *   - Login Page: `/taller-ecolife-login/` (ID 4405)
 *   - Shop Page: ID 4393
 *   - Mi Cuenta Welcome Template: ID 4380 (Root `.eco-account-root-ecolife`)
 *   - Custom Battery Product: ID 4229 (Single Template ID 4394 + `templates/taller-ecolife-battery-form.php`)
 *   - Stylesheet: `css/taller-taller-ecolife.css`
 *   - Script: `js/taller-taller-ecolife.js`
 *
 * @package Ecolitio
 * @since   1.6.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Determine whether the current request belongs to the Taller EcoLife B2B context
 * (authenticated `taller_ecolife` session OR its dedicated login gateway page).
 *
 * @return bool
 */
function ecolitio_is_portal_ecolife_context()
{
    if (is_admin() && !wp_doing_ajax()) {
        return false;
    }

    if (function_exists('user_has_taller_role') && user_has_taller_role('taller_ecolife')) {
        return true;
    }

    if (!is_user_logged_in() && function_exists('is_page') && (is_page(4405) || is_page('taller-ecolife-login'))) {
        return true;
    }

    return false;
}

/**
 * Add isolated body classes (`eco-b2b-portal`, `eco-portal-ecolife`) for Taller EcoLife.
 */
add_filter('body_class', 'ecolitio_portal_ecolife_body_classes', 30);
function ecolitio_portal_ecolife_body_classes($classes)
{
    if (!ecolitio_is_portal_ecolife_context()) {
        return $classes;
    }

    $classes[] = 'eco-b2b-portal';
    $classes[] = 'eco-portal-ecolife';

    if (function_exists('is_page') && (is_page(4405) || is_page('taller-ecolife-login'))) {
        $classes[] = 'eco-b2b-login-page';
        $classes[] = 'eco-portal-ecolife--login';
    }

    return array_values(array_unique($classes));
}

/**
 * Enqueue Taller EcoLife's dedicated CSS & JS with cache-busting filemtime
 * (covers both authenticated portal pages AND its login gateway page).
 */
add_action('wp_enqueue_scripts', 'ecolitio_portal_ecolife_enqueue_assets', 1020);
function ecolitio_portal_ecolife_enqueue_assets()
{
    if (!ecolitio_is_portal_ecolife_context()) {
        return;
    }

    $handle_base = 'taller-' . str_replace('_', '-', 'taller_ecolife');
    $css_rel     = '/css/taller-taller-ecolife.css';
    $js_rel      = '/js/taller-taller-ecolife.js';
    $css_abs     = get_stylesheet_directory() . $css_rel;
    $js_abs      = get_stylesheet_directory() . $js_rel;

    if (file_exists($css_abs)) {
        wp_dequeue_style($handle_base . '-style');
        wp_deregister_style($handle_base . '-style');
        wp_enqueue_style(
            $handle_base . '-style',
            get_stylesheet_directory_uri() . $css_rel,
            array(),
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
    }
}
