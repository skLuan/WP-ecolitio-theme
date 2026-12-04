<?php
/**
 * Taller del Patinete — Dedicated B2B Portal Module
 *
 * Completely isolated from Public Storefront and from the other B2B partners:
 *   - Role: `taller_del_patinete`
 *   - Login Page: `/taller-del-patinete-login/` (ID 3780)
 *   - Shop Page: ID 3852
 *   - Mi Cuenta Welcome Template: ID 3888 (Root `.eco-account-root-tdp`)
 *   - Custom Battery Product: ID 3870 (Single Template ID 3872 + `templates/taller-patinete-battery-form.php`)
 *   - Stylesheet: `css/taller-taller-del-patinete.css`
 *   - Script: `js/taller-taller-del-patinete.js`
 *
 * @package Ecolitio
 * @since   1.6.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Determine whether the current request belongs to the Taller del Patinete B2B context
 * (authenticated `taller_del_patinete` session OR its dedicated login gateway page).
 *
 * @return bool
 */
function ecolitio_is_portal_patinete_context()
{
    if (is_admin() && !wp_doing_ajax()) {
        return false;
    }

    if (function_exists('user_has_taller_role') && user_has_taller_role('taller_del_patinete')) {
        return true;
    }

    if (!is_user_logged_in() && function_exists('is_page') && (is_page(3780) || is_page('taller-del-patinete-login'))) {
        return true;
    }

    return false;
}

/**
 * Add isolated body classes (`eco-b2b-portal`, `eco-portal-tdp`) for Taller del Patinete.
 */
add_filter('body_class', 'ecolitio_portal_patinete_body_classes', 30);
function ecolitio_portal_patinete_body_classes($classes)
{
    if (!ecolitio_is_portal_patinete_context()) {
        return $classes;
    }

    $classes[] = 'eco-b2b-portal';
    $classes[] = 'eco-portal-tdp';

    if (function_exists('is_page') && (is_page(3780) || is_page('taller-del-patinete-login'))) {
        $classes[] = 'eco-b2b-login-page';
        $classes[] = 'eco-portal-tdp--login';
    }

    return array_values(array_unique($classes));
}

/**
 * Enqueue Taller del Patinete's dedicated CSS & JS with cache-busting filemtime
 * (covers both authenticated portal pages AND its login gateway page).
 */
add_action('wp_enqueue_scripts', 'ecolitio_portal_patinete_enqueue_assets', 1020);
function ecolitio_portal_patinete_enqueue_assets()
{
    if (!ecolitio_is_portal_patinete_context()) {
        return;
    }

    $handle_base = 'taller-' . str_replace('_', '-', 'taller_del_patinete');
    $css_rel     = '/css/taller-taller-del-patinete.css';
    $js_rel      = '/js/taller-taller-del-patinete.js';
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
