<?php

/**
 * Ecolitio Theme Functions
 *
 * Modular WordPress theme with WooCommerce integration
 *
 * @package Ecolitio
 * @version 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

require_once get_stylesheet_directory() . '/inc/custom-post-taxonomies.php';

/**
 * Include AJAX handlers
 */
require_once get_stylesheet_directory() . '/inc/ajax.php';

/**
 * Include battery variation helper functions
 */
require_once get_stylesheet_directory() . '/inc/battery-variation-helpers.php';

/**
 * Include generic Taller role functionality
 */
require_once get_stylesheet_directory() . '/inc/class-taller-role.php';

/**
 * Include Taller Sabway user role functionality
 */
require_once get_stylesheet_directory() . '/inc/class-taller-sabway-role.php';

/**
 * Include Taller Del Patinete user role functionality
 */
require_once get_stylesheet_directory() . '/inc/class-taller-del-patinete-role.php';

/**
 * Include Taller Ecolife user role functionality
 */
require_once get_stylesheet_directory() . '/inc/class-taller-ecolife-role.php';

/**
 * Include dedicated isolated B2B Portal modules per partner
 */
foreach (array('/inc/portal-sabway.php', '/inc/portal-taller-patinete.php', '/inc/portal-taller-ecolife.php') as $_eco_portal_inc) {
    if (file_exists(get_stylesheet_directory() . $_eco_portal_inc)) {
        require_once get_stylesheet_directory() . $_eco_portal_inc;
    }
}

// =============================================================================
// DEPENDENCIES & AUTOLOADING
// =============================================================================

/**
 * Load Composer autoloader for third-party dependencies
 */
$autoload_path = get_stylesheet_directory() . '/vendor/autoload.php';
if (!file_exists($autoload_path)):
    error_log('Autoload file not found at ' . $autoload_path);
else:
    require_once $autoload_path;
endif;

use Idleberg\WordPress\ViteAssets\Assets;

// =============================================================================
// THEME SETUP & CONFIGURATION
// =============================================================================

/**
 * Theme setup and configuration
 */
add_action('after_setup_theme', 'ecolitio_theme_setup');
function ecolitio_theme_setup()
{
    // Add theme support for various features
    add_theme_support('post-thumbnails');
    add_theme_support('title-tag');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list'));
    add_theme_support('woocommerce');

    // Set content width
    if (!isset($content_width)) {
        $content_width = 1200;
    }
}

// =============================================================================
// ASSET MANAGEMENT
// =============================================================================

/**
 * Enqueue theme stylesheets
 * Ensures proper loading order and prevents duplication
 */
add_action('wp_enqueue_scripts', 'ecolitio_enqueue_styles', 5); // Load earlier to prevent conflicts
function ecolitio_enqueue_styles()
{
    // Check if parent style is already enqueued to prevent duplication
    if (!wp_style_is('storefront-style', 'enqueued') && !wp_style_is('parent-style', 'enqueued')) {
        // Enqueue parent theme stylesheet first
        wp_enqueue_style(
            'parent-style',
            get_template_directory_uri() . '/style.css',
            array(),
            wp_get_theme(get_template())->get('Version')
        );
    }

    // Only enqueue child theme stylesheet if not already enqueued
    if (!wp_style_is('ecolitio-style', 'enqueued')) {
        wp_enqueue_style(
            'ecolitio-style',
            get_stylesheet_uri(),
            array('parent-style'), // Ensure it loads after parent
            wp_get_theme()->get('Version')
        );
    }
}

/**
 * Enqueue JavaScript assets with Vite integration
 * Handles both development (HMR) and production builds
 */
add_action('wp_enqueue_scripts', 'ecolitio_enqueue_scripts', 15); // Load after styles to ensure proper dependency order
function ecolitio_enqueue_scripts()
{
    // Separate Vite JS and CSS enqueuing for better control
    ecolitio_enqueue_vite_js();
    ecolitio_enqueue_vite_css();

    // Generate and localize WooCommerce REST API nonce and consumer keys for taller_sabway role
    if (ecolitio_is_woocommerce_active() && current_user_can('taller_sabway')) {
        $wc_rest_nonce = wp_create_nonce('wp_rest');

        // Generate or retrieve consumer keys for REST API authentication
        $consumer_keys = generate_taller_sabway_consumer_keys();

        wp_localize_script('ecolitio-main-js', 'ecolitioWcApi', array(
            'restUrl' => rest_url('wc/v3/'),
            'restNonce' => $wc_rest_nonce,
            'consumerKey' => $consumer_keys['key'],
            'consumerSecret' => $consumer_keys['secret'],
            'userId' => get_current_user_id(),
            'authenticationMethod' => 'consumer_key',
            'userCapabilities' => array(
                'edit_shop_orders' => current_user_can('edit_shop_orders'),
                'create_shop_orders' => current_user_can('create_shop_orders'),
                'edit_shop_order_items' => current_user_can('edit_shop_order_items')
            )
        ));
    }
}

/**
 * Enqueue Vite JavaScript assets for development and production
 */
function ecolitio_enqueue_vite_js()
{
    $manifest_path = get_stylesheet_directory() . '/dist/.vite/manifest.json';

    // Check if manifest exists (production build)
    if (file_exists($manifest_path) && is_readable($manifest_path)) {
        $manifest = json_decode(file_get_contents($manifest_path), true);

        if (isset($manifest['src/main.js'])) {
            // Enqueue main JavaScript file
            wp_enqueue_script(
                'ecolitio-main-js',
                get_stylesheet_directory_uri() . '/dist/' . $manifest['src/main.js']['file'],
                array(),
                null,
                true
            );
        }
    } else {
        // Fallback for development or when manifest doesn't exist
        wp_enqueue_script(
            'ecolitio-main-js-fallback',
            get_stylesheet_directory_uri() . '/src/main.js',
            array('jquery'),
            '1.0.0',
            true
        );
    }
}

/**
 * Enqueue Vite CSS assets for development and production
 * Ensures CSS loads after Elementor styles
 */
function ecolitio_enqueue_vite_css()
{
    $manifest_path = get_stylesheet_directory() . '/dist/.vite/manifest.json';

    // Build dependency array - include Elementor if active
    $css_dependencies = array('parent-style', 'ecolitio-style');
    if (defined('ELEMENTOR_VERSION')) {
        $css_dependencies[] = 'elementor-frontend';
    }

    // Check if manifest exists (production build)
    if (file_exists($manifest_path) && is_readable($manifest_path)) {
        $manifest = json_decode(file_get_contents($manifest_path), true);

        if (isset($manifest['src/main.js']['css']) && is_array($manifest['src/main.js']['css'])) {
            foreach ($manifest['src/main.js']['css'] as $index => $css_file) {
                $handle = 'ecolitio-main-css-' . $index;

                // Avoid duplicate enqueuing
                if (!wp_style_is($handle, 'enqueued')) {
                    wp_enqueue_style(
                        $handle,
                        get_stylesheet_directory_uri() . '/dist/' . $css_file,
                        $css_dependencies,
                        null
                    );
                }
            }
        }
    }
    // Note: No CSS fallback needed for development as Vite handles HMR
}

/**
 * Ensure CSS loading priority and prevent duplication
 * This runs at a high priority to override any conflicting enqueues
 */
add_action('wp_enqueue_scripts', 'ecolitio_ensure_css_priority', 1000);
function ecolitio_ensure_css_priority()
{
    // Prevent duplicate Storefront styles
    if (wp_style_is('storefront-style', 'enqueued')) {
        wp_dequeue_style('storefront-style');
    }

    // Ensure our Vite CSS loads after everything else
    $manifest_path = get_stylesheet_directory() . '/dist/.vite/manifest.json';

    if (file_exists($manifest_path) && is_readable($manifest_path)) {
        $manifest = json_decode(file_get_contents($manifest_path), true);

        if (isset($manifest['src/main.js']['css']) && is_array($manifest['src/main.js']['css'])) {
            // Get all registered styles to build comprehensive dependencies
            $all_deps = array_keys(wp_styles()->registered);

            foreach ($manifest['src/main.js']['css'] as $index => $css_file) {
                $handle = 'ecolitio-main-css-' . $index;

                // Dequeue if already enqueued to re-enqueue with proper dependencies
                if (wp_style_is($handle, 'enqueued')) {
                    wp_dequeue_style($handle);
                }

                // Enqueue with all current styles as dependencies to ensure it loads last
                wp_enqueue_style(
                    $handle,
                    get_stylesheet_directory_uri() . '/dist/' . $css_file,
                    $all_deps, // Load after ALL currently registered styles
                    null
                );
            }
        }
    }
}


// =============================================================================
// WOOCOMMERCE INTEGRATION
// =============================================================================

/**
 * Check if WooCommerce is active and properly configured
 */
function ecolitio_is_woocommerce_active()
{
    return class_exists('WooCommerce');
}

/**
 * Get all restricted product tags for taller roles
 * 
 * This function returns an array of product tags that should be restricted
 * from normal users. These tags are reserved for specific taller roles.
 * 
 * @return array Array of restricted product tag slugs
 */
function ecolitio_get_restricted_product_tags()
{
    $restricted_tags = array(
        'sabway',
        'taller-del-patinete',
        'taller-ecolife'
    );
    
    /**
     * Filter to allow plugins/themes to add more restricted tags
     * Useful when adding new taller roles in the future
     * 
     * @param array $restricted_tags Array of restricted product tag slugs
     * @return array Modified array of restricted tags
     */
    return apply_filters('ecolitio_restricted_product_tags', $restricted_tags);
}

/**
 * Filter products to exclude restricted tags for normal users
 * 
 * This filter applies to all product queries (shop, related products, etc.)
 * and excludes products with restricted tags for users who don't have
 * a specific taller role.
 * 
 * @param array $tax_query Current tax query array
 * @param WP_Query $query Current product query object
 * @return array Modified tax query array
 */
add_filter('woocommerce_product_query_tax_query', 'ecolitio_filter_restricted_products_for_normal_users', 5, 2);
function ecolitio_filter_restricted_products_for_normal_users($tax_query, $query = null)
{
    // Only apply filter on front-end
    if (is_admin() && !wp_doing_ajax()) {
        return $tax_query;
    }
    
    // Check if user has any taller role
    $user_id = get_current_user_id();
    $user = $user_id ? get_userdata($user_id) : null;
    
    // If user has a taller role, don't filter (let their role-specific filter handle it)
    if ($user && (in_array('taller_sabway', $user->roles) || in_array('taller_del_patinete', $user->roles) || in_array('taller_ecolife', $user->roles))) {
        return $tax_query;
    }
    
    // For normal users (not logged in or without taller role), exclude restricted tags
    $restricted_tags = ecolitio_get_restricted_product_tags();
    
    if (!empty($restricted_tags)) {
        // Add NOT IN query to exclude restricted tags
        $tax_query[] = array(
            'taxonomy' => 'product_tag',
            'field' => 'slug',
            'terms' => $restricted_tags,
            'operator' => 'NOT IN'
        );
    }
    
    return $tax_query;
}


// =============================================================================
// TEMPLATE FUNCTIONS
// =============================================================================

/**
 * Render products grid with pagination
 * Uses modular templates for clean separation of concerns
 */
function ecolitio_render_products_grid($args = array()): void
{
    $defaults = array(
        'posts_per_page' => 9,
        'current_page'   => 1,
        'show_pagination' => true,
    );

    $args = wp_parse_args($args, $defaults);

    // Check WooCommerce availability
    if (!ecolitio_is_woocommerce_active()):
        echo '<div class="text-center py-8"><p class="text-gray-500">' . esc_html__('WooCommerce no está activo.', 'ecolitio-theme') . '</p></div>';
        return;
    endif;

    // Build query
    $query_args = array(
        'post_type'      => 'product',
        'posts_per_page' => $args['posts_per_page'],
        'post_status'    => 'publish',
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
    );

    if ($args['current_page'] > 1):
        $query_args['offset'] = ($args['current_page'] - 1) * $args['posts_per_page'];
    endif;

    $products_query = new WP_Query($query_args);
    $total_products = wp_count_posts('product')->publish;
    $total_pages = ceil($total_products / $args['posts_per_page']);

    // Set template variables
    set_query_var('products_query', $products_query);
    set_query_var('current_page', $args['current_page']);
    set_query_var('total_pages', $total_pages);
    set_query_var('show_pagination', $args['show_pagination']);

    // Render template
    get_template_part('templates/products-grid');

    wp_reset_postdata();
}

// =============================================================================
// SABWAY BATTERY FORM SHORTCODE
// =============================================================================

/**
 * Battery Type Configuration
 * Defines colors, tags, and titles for each battery type
 */
function ecolitio_get_battery_types_config() {
    return array(
        'sabway' => array(
            'tag' => 'sabway',
            'color_class' => 'red-sabway',
            'color_hex' => '#d02024',
            'title' => 'Batería a medida',
            'icon_color' => 'red-sabway'
        ),
        'medida' => array(
            'tag' => 'bateria-a-medida',
            'color_class' => 'green-eco-taller',
            'color_hex' => '#B6E925',
            'title' => 'Batería a medida',
            'icon_color' => 'green-eco'
        ),
        'patinete' => array(
            'tag' => 'taller-del-patinete',
            'color_class' => 'green-eco-taller',
            'color_hex' => '#93E12D',
            'title' => 'Batería a medida',
            'icon_color' => 'green-eco'
        ),
        'ecolife' => array(
            'tag' => 'taller-ecolife',
            'color_class' => 'green-eco-taller',
            'color_hex' => '#93E12D',
            'title' => 'Batería a medida',
            'icon_color' => 'green-eco'
        ),
    );
}

/**
 * Detect battery type from product tags
 *
 * @param WC_Product $product Product object
 * @return string Battery type slug (sabway, medida, patinete)
 */
function ecolitio_detect_battery_type_from_product($product) {
    if (!$product) {
        return 'sabway'; // Default fallback
    }
    
    $product_tags = wp_get_post_terms($product->get_id(), 'product_tag', array('fields' => 'slugs'));
    $battery_types = ecolitio_get_battery_types_config();
    
    foreach ($battery_types as $type_slug => $config) {
        if (in_array($config['tag'], $product_tags)) {
            return $type_slug;
        }
    }
    
    return 'sabway'; // Default fallback
}

/**
 * Register Battery Customization Form Shortcode
 *
 * Usage: [sabway_battery_form] or [sabway_battery_form product_id="123" battery_type="sabway"]
 *
 * @param array $atts Shortcode attributes
 * @return string Rendered form HTML
 */
add_shortcode('sabway_battery_form', 'ecolitio_sabway_battery_form_shortcode');
function ecolitio_sabway_battery_form_shortcode($atts = array())
{
    // Parse shortcode attributes
    $atts = shortcode_atts(array(
        'product_id' => 0,
        'battery_type' => '', // Can be explicitly set or auto-detected
        'show_title' => 'yes',
        'custom_class' => '',
    ), $atts, 'sabway_battery_form');

    // Determine product ID
    $product_id = intval($atts['product_id']);

    // If no product ID provided, try to get from current product (if on product page)
    if (!$product_id) {
        global $product;
        if ($product && is_a($product, 'WC_Product')) {
            $product_id = $product->get_id();
        }
    }

    // Validate product exists and is published
    if (!$product_id) {
        return '<div class="sabway-form-error !p-4 !rounded-lg !bg-red-500 !text-white-eco">' .
            esc_html__('Error: No product specified. Use [sabway_battery_form product_id="123"]', 'ecolitio-theme') .
            '</div>';
    }

    // Get product object
    $product = wc_get_product($product_id);
    if (!$product || !$product->is_visible()) {
        return '<div class="sabway-form-error !p-4 !rounded-lg !bg-red-500 !text-white-eco">' .
            esc_html__('Error: Product not found or not visible.', 'ecolitio-theme') .
            '</div>';
    }

    // Get product attributes
    $getAttributes = $product->get_attributes();

    // Validate required attributes exist
    if (empty($getAttributes['voltios']) || empty($getAttributes['amperios'])) {
        return '<div class="sabway-form-error !p-4 !rounded-lg !bg-red-500 !text-white-eco">' .
            esc_html__('Error: Product is missing required attributes (voltios, amperios).', 'ecolitio-theme') .
            '</div>';
    }

    // Detect or use provided battery type
    $battery_type = !empty($atts['battery_type']) ? sanitize_text_field($atts['battery_type']) : ecolitio_detect_battery_type_from_product($product);
    $battery_types_config = ecolitio_get_battery_types_config();
    
    // Validate battery type exists
    if (!isset($battery_types_config[$battery_type])) {
        $battery_type = 'sabway'; // Fallback to sabway
    }
    
    $battery_config = $battery_types_config[$battery_type];

    // Set up form data
    $icons = array(
        "step1" => array(
            "icon" => "ix:electrical-energy-filled",
            "title" => "Parte eléctrica",
        ),
        "step2" => array(
            "icon" => "tabler:dimensions",
            "title" => "Dimensiones",
        ),
        "step3" => array(
            "icon" => "material-symbols:cable",
            "title" => "Conectores",
        ),
        "step4" => array(
            "icon" => "material-symbols:check-circle",
            "title" => "Confirmación",
        ),
    );

    $distance = 30;
    $sabway_form_nonce = wp_create_nonce('ecolitio_sabway_form_nonce');

    // Start output buffering
    ob_start();

    // Load the form template
    set_query_var('product', $product);
    set_query_var('icons', $icons);
    set_query_var('getAttributes', $getAttributes);
    set_query_var('distance', $distance);
    set_query_var('sabway_form_nonce', $sabway_form_nonce);
    set_query_var('battery_type', $battery_type);
    set_query_var('battery_config', $battery_config);

    $partner_templates = array(
        'sabway'   => 'templates/taller-sabway-battery-form',
        'patinete' => 'templates/taller-patinete-battery-form',
        'ecolife'  => 'templates/taller-ecolife-battery-form',
    );
    $chosen_template = (isset($partner_templates[$battery_type]) && locate_template($partner_templates[$battery_type] . '.php'))
        ? $partner_templates[$battery_type]
        : 'templates/sabway-battery-form';

    get_template_part($chosen_template);

    // Get buffered content
    $form_html = ob_get_clean();

    // Wrap with custom class if provided
    if (!empty($atts['custom_class'])) {
        $form_html = '<div class="' . esc_attr($atts['custom_class']) . '">' . $form_html . '</div>';
    }

    return $form_html;
}




// =============================================================================
// HOOKS & FILTERS
// =============================================================================

/**
 * Add custom body classes for theme-specific styling
 */
add_filter('body_class', 'ecolitio_body_classes');
function ecolitio_body_classes($classes)
{
    $classes[] = 'ecolitio-theme';
    return $classes;
}

/**
 * Filter to modify products per page
 */
add_filter('ecolitio_products_per_page', 'ecolitio_modify_products_per_page');
function ecolitio_modify_products_per_page($per_page)
{
    // Allow child themes or plugins to modify this value
    return apply_filters('ecolitio_products_per_page_override', $per_page);
}

if (has_action('storefront_sidebar')) {
    remove_action('storefront_sidebar');
}

// =============================================================================
// DEVELOPMENT HELPERS (Remove in production)
// =============================================================================

if (defined('WP_DEBUG') && WP_DEBUG) {
    /**
     * Add development helper functions
     */
    add_action('wp_footer', 'ecolitio_development_info');
    function ecolitio_development_info()
    {
        if (current_user_can('administrator')) {
            echo '<!-- Ecolitio Theme Development Mode Active -->';
        }
    }
}

// =============================================================================
// WOOCOMMERCE REST API AUTHENTICATION HELPERS
// =============================================================================

/**
 * Generate WooCommerce Consumer Keys for REST API authentication
 * This provides an alternative to role-based permissions
 */
function generate_taller_sabway_consumer_keys()
{
    // In production, you would store these in a secure location
    // For development/testing, we generate them dynamically
    $consumer_key = 'ck_' . wp_generate_password(64, false);
    $consumer_secret = 'cs_' . wp_generate_password(64, false);

    // You could store these in database or environment variables
    // For now, we'll use environment variables or generate them
    if (defined('TALLER_SABWAY_CONSUMER_KEY') && defined('TALLER_SABWAY_CONSUMER_SECRET')) {
        return array(
            'key' => TALLER_SABWAY_CONSUMER_KEY,
            'secret' => TALLER_SABWAY_CONSUMER_SECRET
        );
    }

    return array(
        'key' => $consumer_key,
        'secret' => $consumer_secret
    );
}

/**
 * Get WooCommerce REST API authentication credentials
 */
function get_taller_sabway_wc_auth_credentials()
{
    $credentials = array();

    // Method 1: Check if we have environment variables set
    if (defined('TALLER_SABWAY_CONSUMER_KEY') && defined('TALLER_SABWAY_CONSUMER_SECRET')) {
        $credentials['key'] = TALLER_SABWAY_CONSUMER_KEY;
        $credentials['secret'] = TALLER_SABWAY_CONSUMER_SECRET;
        $credentials['method'] = 'consumer_key';
    }
    // Method 2: Use default developer credentials (for testing only)
    else {
        $credentials['key'] = 'ck_test_123456789';
        $credentials['secret'] = 'cs_test_987654321';
        $credentials['method'] = 'consumer_key_dev';
    }

    return $credentials;
    /**
     * Enhanced Sabway Form Security System
     * Provides comprehensive security for form submissions
     */
    class Sabway_Form_Security
    {

        /**
         * Create and manage form nonces
         */
        public static function create_form_nonce()
        {
            return wp_create_nonce('ecolitio_sabway_form_nonce');
        }

        /**
         * Verify form nonce
         */
        public static function verify_form_nonce($nonce)
        {
            return wp_verify_nonce($nonce, 'ecolitio_sabway_form_nonce');
        }

        /**
         * Get enhanced AJAX configuration for frontend
         */
        public static function get_ajax_config()
        {
            $ajax_config = array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => self::create_form_nonce(),
                'sabway_form_nonce' => self::create_form_nonce(),
                'user_logged_in' => is_user_logged_in(),
                'current_user_id' => get_current_user_id(),
                'user_capabilities' => array(
                    'taller_sabway' => current_user_can('taller_sabway'),
                    'edit_shop_orders' => current_user_can('edit_shop_orders'),
                    'create_shop_orders' => current_user_can('create_shop_orders'),
                ),
                'strings' => array(
                    'loading' => __('Cargando...', 'ecolitio-theme'),
                    'error' => __('Error al enviar el pedido', 'ecolitio-theme'),
                    'validation_failed' => __('Datos del formulario inválidos', 'ecolitio-theme'),
                    'permission_denied' => __('No tienes permisos para realizar esta acción', 'ecolitio-theme'),
                    'session_expired' => __('Sesión expirada. Por favor, recarga la página', 'ecolitio-theme'),
                    'nonce_failed' => __('Verificación de seguridad fallida', 'ecolitio-theme'),
                ),
                'validation_rules' => array(
                    'voltage' => array('required' => true),
                    'amperage' => array('required' => true),
                    'distance_range_km' => array('required' => true, 'min' => 1, 'max' => 500),
                    'height_cm' => array('required' => true, 'min' => 0.1),
                    'width_cm' => array('required' => true, 'min' => 0.1),
                    'length_cm' => array('required' => true, 'min' => 0.1),
                    'scooter_model' => array('required' => true),
                    'battery_location' => array('required' => true),
                    'connector_type' => array('required' => true),
                )
            );

            return apply_filters('sabway_ajax_config', $ajax_config);
        }
    }

    /**
     * Enhanced script enqueue with security measures for Sabway forms
     */
    add_action('wp_enqueue_scripts', 'ecolitio_enqueue_sabway_form_security', 25);
    function ecolitio_enqueue_sabway_form_security()
    {
        // Check if current page/post has the Sabway form
        // Removed strict content check as the form might be in a template
        global $post;
        if (!$post) {
            return;
        }

        // Get script handle from main enqueue function
        $main_script_handle = 'ecolitio-main-js';
        if (!wp_script_is($main_script_handle, 'enqueued')) {
            return;
        }

        // Localize script with enhanced AJAX data and security
        wp_localize_script($main_script_handle, 'taller_sabway_ajax', Sabway_Form_Security::get_ajax_config());

        // Also provide legacy support for old scripts
        wp_localize_script($main_script_handle, 'ecolitio_ajax', Sabway_Form_Security::get_ajax_config());

        // Add additional security headers via JavaScript
        wp_add_inline_script($main_script_handle, '
        // Security headers for AJAX requests
        (function() {
            // Add security headers for WordPress AJAX
            var originalFetch = window.fetch;
            window.fetch = function(url, options) {
                if (url.includes("admin-ajax.php") && url.includes("action=sabway_submit_form")) {
                    options = options || {};
                    options.credentials = "include";
                    options.headers = options.headers || {};
                    options.headers["X-Requested-With"] = "XMLHttpRequest";
                    options.headers["X-WP-Nonce"] = window.taller_sabway_ajax?.nonce || "";
                }
                return originalFetch.call(this, url, options);
            };
        })();
    ');
    }
}

/**
 * Display custom battery data in cart
 */
/**
 * Human-readable charging connector label (strips ugly internal `conector-de-carga-*` slugs).
 */
if (!function_exists('ecolitio_format_charging_connector_label')) {
    function ecolitio_format_charging_connector_label($raw)
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        $map = array(
            'conector-de-carga-1'                     => 'GX16 · 3 pines',
            'conector-de-carga-2'                     => 'Puerto RCA / Xiaomi',
            'conector-de-carga-3'                     => 'Jack DC 5.5×2.1',
            'conector-de-carga-Sin conector de carga' => 'Sin conector',
            'Sin conector de carga'                   => 'Sin conector',
            '1'                                       => 'GX16 · 3 pines',
            '2'                                       => 'Puerto RCA / Xiaomi',
            '3'                                       => 'Jack DC 5.5×2.1',
        );
        if (isset($map[$val])) {
            return $map[$val];
        }
        $stripped = preg_replace('/^conector-de-carga-/i', '', $val);
        if (stripos($stripped, 'sin conector') !== false) {
            return 'Sin conector';
        }
        return $stripped;
    }
}

/**
 * Human-readable motor count label (`1` -> `Single motor`, `2` -> `Dual motor`).
 */
if (!function_exists('ecolitio_format_motors_label')) {
    function ecolitio_format_motors_label($raw)
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        if (stripos($val, 'dual') !== false || intval($val) === 2) {
            return 'Dual motor';
        }
        return 'Single motor';
    }
}

add_filter('woocommerce_get_item_data', 'ecolitio_display_custom_battery_data_cart', 10, 2);
function ecolitio_display_custom_battery_data_cart($item_data, $cart_item)
{
    if (isset($cart_item['_sabway_custom_order'])) {
        $in_public_cart_table = function_exists('ecolitio_is_public_cart_context')
            && ecolitio_is_public_cart_context()
            && did_action('woocommerce_before_cart_contents') > did_action('woocommerce_after_cart_contents');

        // Electrical Specs (in public /carrito/ main table, shown cleanly as header badges under title)
        if (!$in_public_cart_table && isset($cart_item['_sabway_electrical_specs'])) {
            $specs = $cart_item['_sabway_electrical_specs'];
            if (!empty($specs['voltage'])) {
                $item_data[] = array(
                    'key'     => __('Voltaje', 'ecolitio-theme'),
                    'value'   => $specs['voltage'],
                    'display' => $specs['voltage'],
                );
            }
            if (!empty($specs['amperage'])) {
                $item_data[] = array(
                    'key'     => __('Amperaje', 'ecolitio-theme'),
                    'value'   => $specs['amperage'],
                    'display' => $specs['amperage'],
                );
            }
            if (!empty($specs['distance_range_km'])) {
                $item_data[] = array(
                    'key'     => __('Autonomía', 'ecolitio-theme'),
                    'value'   => '~' . $specs['distance_range_km'] . ' km',
                    'display' => '~' . $specs['distance_range_km'] . ' km',
                );
            }
        }

        // Physical Dimensions (only for internal batteries)
        $battery_location = isset($cart_item['_sabway_specifications']['battery_location'])
            ? $cart_item['_sabway_specifications']['battery_location']
            : '';

        // Other Specs (clean, concise, human-readable labels)
        if (isset($cart_item['_sabway_specifications'])) {
            $other = $cart_item['_sabway_specifications'];
            if (!empty($other['battery_location'])) {
                $item_data[] = array(
                    'key'     => __('Ubicación', 'ecolitio-theme'),
                    'value'   => $other['battery_location'],
                    'display' => $other['battery_location'],
                );
            }
            if (strtolower(trim($battery_location)) === 'interna' && isset($cart_item['_sabway_physical_dimensions'])) {
                $dims = $cart_item['_sabway_physical_dimensions'];
                if (!empty($dims['height_cm']) && !empty($dims['width_cm']) && !empty($dims['length_cm'])) {
                    $dimensions_str = sprintf(
                        '%s × %s × %s cm',
                        $dims['height_cm'],
                        $dims['width_cm'],
                        $dims['length_cm']
                    );
                    $item_data[] = array(
                        'key'     => __('Medidas', 'ecolitio-theme'),
                        'value'   => $dimensions_str,
                        'display' => $dimensions_str,
                    );
                }
            }
            if (!empty($other['cantidad_motores'])) {
                $motors_label = ecolitio_format_motors_label($other['cantidad_motores']);
                $item_data[] = array(
                    'key'     => __('Motorización', 'ecolitio-theme'),
                    'value'   => $motors_label,
                    'display' => $motors_label,
                );
            }
            if (!empty($other['scooter_model'])) {
                $item_data[] = array(
                    'key'     => __('Patinete', 'ecolitio-theme'),
                    'value'   => $other['scooter_model'],
                    'display' => $other['scooter_model'],
                );
            }
            if (!empty($other['connector_type'])) {
                $item_data[] = array(
                    'key'     => __('Descarga', 'ecolitio-theme'),
                    'value'   => $other['connector_type'],
                    'display' => $other['connector_type'],
                );
            }
            if (!empty($other['charging_connector_type'])) {
                $charge_label = ecolitio_format_charging_connector_label($other['charging_connector_type']);
                $item_data[] = array(
                    'key'     => __('Carga', 'ecolitio-theme'),
                    'value'   => $charge_label,
                    'display' => $charge_label,
                );
            }
        }
    }
    return $item_data;
}

/**
 * Save custom battery data to order items
 */
add_action('woocommerce_checkout_create_order_line_item', 'ecolitio_save_custom_battery_data_order', 10, 4);
function ecolitio_save_custom_battery_data_order($item, $cart_item_key, $values, $order)
{
    if (isset($values['_sabway_custom_order'])) {
        $item->add_meta_data('_sabway_custom_order', true);

        if (isset($values['_sabway_electrical_specs'])) {
            $item->add_meta_data('_sabway_electrical_specs', $values['_sabway_electrical_specs']);
            // Add visible meta for customer
            $specs = $values['_sabway_electrical_specs'];
            $item->add_meta_data(__('Voltaje', 'ecolitio-theme'), $specs['voltage']);
            $item->add_meta_data(__('Amperaje', 'ecolitio-theme'), $specs['amperage']);
            $item->add_meta_data(__('Autonomía', 'ecolitio-theme'), $specs['distance_range_km'] . ' km');
        }

        if (isset($values['_sabway_physical_dimensions'])) {
            $item->add_meta_data('_sabway_physical_dimensions', $values['_sabway_physical_dimensions']);
            $dims = $values['_sabway_physical_dimensions'];

            // Check battery location to determine what to display
            $battery_location = isset($values['_sabway_specifications']['battery_location'])
                ? $values['_sabway_specifications']['battery_location']
                : '';

            if (strtolower(trim($battery_location)) === 'interna' && !empty($dims['height_cm']) && !empty($dims['width_cm']) && !empty($dims['length_cm'])) {
                $item->add_meta_data(__('Dimensiones', 'ecolitio-theme'), sprintf('%s × %s × %s cm', $dims['height_cm'], $dims['width_cm'], $dims['length_cm']));
            }
        }

        if (isset($values['_sabway_specifications'])) {
            $item->add_meta_data('_sabway_specifications', $values['_sabway_specifications']);
            $other = $values['_sabway_specifications'];
            if (!empty($other['scooter_model'])) {
                $item->add_meta_data(__('Modelo Patinete', 'ecolitio-theme'), $other['scooter_model']);
            }
            $item->add_meta_data(__('Ubicación', 'ecolitio-theme'), $other['battery_location']);
            $item->add_meta_data(__('Conector de descarga', 'ecolitio-theme'), $other['connector_type']);
            if (!empty($other['charging_connector_type'])) {
                $item->add_meta_data(__('Conector de carga', 'ecolitio-theme'), ecolitio_format_charging_connector_label($other['charging_connector_type']));
            }
            if (!empty($other['cantidad_motores'])) {
                $item->add_meta_data(__('Motorización', 'ecolitio-theme'), ecolitio_format_motors_label($other['cantidad_motores']));
            }
        }
    }
}

//-------------------------------- Reparacion_form
// Refactored to use Elementor Pro Action_Base class
// See: themes/ecolitio-theme/inc/form-action.php

/**
 * Register Reparacion form action with Elementor Pro
 *
 * @since 1.0.0
 * @param ElementorPro\Modules\Forms\Registrars\Form_Actions_Registrar $form_actions_registrar
 * @return void
 */
function ecolitio_register_reparacion_form_action($form_actions_registrar)
{
    include_once(get_stylesheet_directory() . '/inc/form-action.php');
    $form_actions_registrar->register(new ReparacionesAddtoCart());
}
add_action('elementor_pro/forms/actions/register', 'ecolitio_register_reparacion_form_action');

/**
 * Handle Reparacion form redirect via JavaScript
 * Elementor Pro sends redirect_url in response data
 */
add_action('wp_enqueue_scripts', 'ecolitio_enqueue_reparacion_redirect_handler', 999);
function ecolitio_enqueue_reparacion_redirect_handler()
{
    wp_add_inline_script('elementor-pro-forms', "
		(function() {
			// Listen for Elementor form submission response
			document.addEventListener( 'elementor_pro/forms/submit/response', function( event ) {
				if ( event.detail && event.detail.response && event.detail.response.redirect_url ) {
					console.log( 'Reparacion form redirect to:', event.detail.response.redirect_url );
					window.location.href = event.detail.response.redirect_url;
				}
			});
			
			// Also handle via jQuery if available
			if ( typeof jQuery !== 'undefined' ) {
				jQuery( document ).on( 'elementor_pro/forms/submit/response', function( event, response ) {
					if ( response && response.redirect_url ) {
						console.log( 'Reparacion form redirect (jQuery) to:', response.redirect_url );
						window.location.href = response.redirect_url;
					}
				});
			}
		})();
	", 'after');
}

add_filter('woocommerce_get_item_data', 'ecolitio_show_reparacion_nota_in_cart', 10, 2);

function ecolitio_show_reparacion_nota_in_cart($item_data, $cart_item)
{
    if (isset($cart_item['reparacion_nota']) && ! empty($cart_item['reparacion_nota'])) {
        $item_data[] = array(
            'key'   => __('Nota de reparación', 'ecolitio'),
            'value' => wp_kses_post(nl2br($cart_item['reparacion_nota'])),
        );
    }
    return $item_data;
}
// ---------------logout custom
add_action('wp_head', function () {
    // Create WooCommerce logout nonce with proper action
    $logout_nonce = wp_create_nonce('log-out');
    echo '<meta name="wc-logout-nonce" content="' . esc_attr($logout_nonce) . '">';

    // Also provide it as a JavaScript variable for easy access
    echo '<script>
        window.wcLogoutNonce = "' . esc_attr($logout_nonce) . '";
    </script>';
});

// remove the payment methods and cupons if youre a sabwaytaller
add_action('wp_head', function () {
    if (is_user_logged_in()) {
        $user = wp_get_current_user();

        if (current_user_can('taller_sabway')) {
            echo '<style> .e-coupon-box { display: none !important; } li[data-selected="true"] {
                background: var(--e-global-color-c1140c0) !important;
            } button#place_order { background: var(--e-global-color-c1140c0) !important} button#place_order:hover { background: black !important; color: var(--e-global-color-c1140c0)}
            a[href]:focus, area[href]:focus, button:focus, input:not([type="hidden"]):focus, select:focus, textarea:focus, [tabindex]:not([tabindex="-1"]):focus, [contenteditable="true"]:focus { outline-color: var(--color-red-sabway) !important; }
            </style>';
        } else {
            echo '<style>
             a[href]:focus, area[href]:focus, button:focus, input:not([type="hidden"]):focus, select:focus, textarea:focus, [tabindex]:not([tabindex="-1"]):focus, [contenteditable="true"]:focus { outline-color: var(--color-green-eco) !important; } </style>';
        }
    }
});


add_action( 'wp_footer', 'ecolitio_variation_short_description_swap', 99 );
function ecolitio_variation_short_description_swap() {
	if ( ! is_product() ) return;
	?>
	<script>
	jQuery(function($){
		const shortDesc = $('#eco-col-description');

		if (!shortDesc.length) return;

		const originalHtml = shortDesc.html();

		function setContent(html) {
			if (!/^\s*</.test(html)) {
				html = '<p>' + html + '</p>';
			}
			shortDesc.html(html);
			shortDesc.show();
		}

		function restoreOriginal() {
			shortDesc.html(originalHtml);
			shortDesc.show();
		}

		$('form.variations_form')
			.on('found_variation', function(event, variation){
				if (variation && variation.variation_description && variation.variation_description.trim() !== '') {
					setContent(variation.variation_description);
				} else {
					restoreOriginal();
				}
			})
			.on('reset_data hide_variation', function(){
				restoreOriginal();
			});
	});
	</script>
	<?php
}

/* ECOLITIO_MINIMAL_LUXURY_DESIGN_START */
/**
 * EcoLitio Minimalist Architectural Design System
 * Palette: #000000 Negro · #09090B Carbono · #3A3A3A Gris Técnico · #FFFFFF Blanco · #B6E925 Verde Ecolife
 */

// 1. Eager image loading on Home & Shop/Category loops
add_filter('wp_img_tag_add_loading_attr', function ($value, $image, $context) {
    if (is_front_page() || is_shop() || is_product_category() || is_product_tag()) {
        return false;
    }
    return $value;
}, 20, 3);

add_filter('wp_get_attachment_image_attributes', function ($attr) {
    if (is_front_page() || is_shop() || is_product_category() || is_product_tag()) {
        unset($attr['loading']);
        $attr['decoding'] = 'async';
    }
    return $attr;
}, 20);

// 2. Prevent Stripe Express Checkout JS error on 0-euro service products (Reparaciones ID 2845)
add_filter('wc_stripe_hide_payment_request_on_product', function ($hide, $post) {
    $prod = wc_get_product($post ? $post->ID : get_the_ID());
    return ($prod && (float) $prod->get_price() <= 0) ? true : $hide;
}, 99, 2);

add_filter('wcpay_payment_request_is_product_supported', function ($supported, $product) {
    return ($product && (float) $product->get_price() <= 0) ? false : $supported;
}, 99, 2);

add_action('wp_enqueue_scripts', function () {
    if (is_product()) {
        $prod = wc_get_product(get_queried_object_id());
        if ($prod && (float) $prod->get_price() <= 0) {
            foreach (array(
                'wc_stripe_express_checkout',
                'wc-stripe-express-checkout',
                'wc-stripe-upe-classic',
                'wc-stripe-payment-request',
                'WCPAY_EXPRESS_CHECKOUT',
                'wcpay-express-checkout',
                'wcpay-payment-request',
                'ppcp-smart-button'
            ) as $handle) {
                wp_dequeue_script($handle);
                wp_deregister_script($handle);
            }
        }
    }
}, 999);

// 3. Clean Technical SEO Title & Meta Description
function ecolitio_custom_seo_title($title) {
    if (is_front_page()) {
        return 'EcoLitio | Baterías de Litio a Medida, Reparación y Celdas PowerCycle';
    }
    if (is_page(1070)) {
        return 'Sobre nosotros | EcoLitio · Celdas y Baterías de Litio';
    }
    return $title;
}
function ecolitio_custom_seo_description($desc) {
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
add_filter('aioseo_facebook_tags', function ($tags) {
    if ((is_front_page() || is_page(1070)) && is_array($tags)) {
        $tags['og:title'] = ecolitio_custom_seo_title('');
        $tags['og:description'] = ecolitio_custom_seo_description('');
    }
    return $tags;
}, 99);
add_filter('aioseo_twitter_tags', function ($tags) {
    if ((is_front_page() || is_page(1070)) && is_array($tags)) {
        $tags['twitter:title'] = ecolitio_custom_seo_title('');
        $tags['twitter:description'] = ecolitio_custom_seo_description('');
    }
    return $tags;
}, 99);

// 4. Minimalist Search Drawer Toggle Script
add_action('wp_footer', function () {
    ?>
    <script>
    (function() {
        const trigger = document.querySelector('.eco-search-trigger');
        const drawer = document.querySelector('.eco-search-drawer');
        const closeBtn = document.querySelector('.eco-search-close');
        if (!trigger || !drawer) return;

        function setOpen(open) {
            drawer.classList.toggle('is-open', open);
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                const inp = drawer.querySelector('input[type="search"]');
                if (inp) setTimeout(() => inp.focus(), 60);
            }
        }
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            setOpen(!drawer.classList.contains('is-open'));
        });
        if (closeBtn) {
            closeBtn.addEventListener('click', () => setOpen(false));
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer.classList.contains('is-open')) setOpen(false);
        });
        document.addEventListener('click', (e) => {
            if (drawer.classList.contains('is-open') && !drawer.contains(e.target) && !trigger.contains(e.target)) {
                setOpen(false);
            }
        });
    })();
    </script>
    <?php
}, 99);

// 5. Minimalist Luxury Brand Stylesheet
add_action('wp_head', function () {
    ?>
    <style id="ecolitio-minimal-luxury">
        :root {
            --eco-lime: #B6E925;
            --eco-black: #000000;
            --eco-bg: #070709;
            --eco-surface: #0C0C0F;
            --eco-graphite: #3A3A3A;
            --eco-hairline: #1F1F24;
            --eco-white: #FFFFFF;
            --eco-muted: #A1A1AA;
        }

        body.ecolitio-theme {
            background-color: var(--eco-bg) !important;
            color: var(--eco-white);
            overflow-x: hidden;
        }

        /* =========================================================
           1. SINGLE-BAR ARCHITECTURAL HEADER (72px Desktop / 64px Mobile)
           ========================================================= */
        .elementor-2540 .elementor-element.elementor-element-47f7f65 {
            background-color: transparent !important;
            box-shadow: none !important;
            width: 100% !important;
        }
        .elementor-2540 .eco-public-header-bar {
            width: 100% !important;
            background: #09090B !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border-bottom: 1px solid var(--eco-hairline) !important;
            min-height: 72px !important;
        }
        .elementor-2540 .eco-public-header-bar > .e-con-inner {
            max-width: 1380px !important;
            width: 100% !important;
            margin: 0 auto !important;
            padding: 0 24px !important;
            min-height: 72px !important;
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 20px !important;
            box-sizing: border-box !important;
        }
        .elementor-2540 .eco-hdr-brand,
        .elementor-2540 .eco-hdr-nav,
        .elementor-2540 .eco-hdr-actions,
        .elementor-2540 .eco-hdr-auth-links {
            width: auto !important;
            flex-shrink: 0 !important;
        }
        .elementor-2540 .eco-hdr-nav {
            flex-grow: 1 !important;
            justify-content: center !important;
        }
        /* Uniform refined nav items — completely removes old bloated PowerCycle pill! */
        .elementor-2540 .elementor-element.elementor-element-67a2df5 ul.elementor-nav-menu {
            display: flex !important;
            align-items: center !important;
            gap: 28px !important;
        }
        .elementor-2540 .elementor-element.elementor-element-67a2df5 .elementor-nav-menu li,
        .elementor-2540 .elementor-element.elementor-element-67a2df5 .elementor-nav-menu li.item-powercycle {
            background: transparent !important;
            background-image: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .elementor-2540 .elementor-element.elementor-element-67a2df5 .elementor-nav-menu a.elementor-item,
        .elementor-2540 .elementor-element.elementor-element-67a2df5 .elementor-nav-menu li.item-powercycle > a.elementor-item {
            background: transparent !important;
            background-image: none !important;
            border: 0 !important;
            border-radius: 0 !important;
            color: #D4D4D8 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            font-style: normal !important;
            letter-spacing: 0.01em !important;
            text-indent: 0 !important;
            width: auto !important;
            height: auto !important;
            min-width: 0 !important;
            padding: 8px 2px !important;
            margin: 0 !important;
            line-height: 1.2 !important;
            transition: color 0.2s ease !important;
        }
        .elementor-2540 .elementor-element.elementor-element-67a2df5 .elementor-nav-menu a.elementor-item:hover,
        .elementor-2540 .elementor-element.elementor-element-67a2df5 .elementor-nav-menu a.elementor-item.elementor-item-active {
            color: #FFFFFF !important;
        }
        .elementor-2540 .elementor-element.elementor-element-67a2df5 .elementor-nav-menu a.elementor-item::after {
            background-color: var(--eco-lime) !important;
            height: 1.5px !important;
        }

        /* Right Utility Cluster: Search icon | Clientes · Zona Taller | Cart */
        .eco-search-trigger {
            background: transparent !important;
            border: 0 !important;
            color: #D4D4D8 !important;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0 !important;
            border-radius: 6px;
            transition: color 0.2s ease, background 0.2s ease;
        }
        .eco-search-trigger:hover {
            color: var(--eco-lime) !important;
            background: rgba(255, 255, 255, 0.05) !important;
        }
        .elementor-2540 .eco-hdr-auth-links {
            padding-left: 14px !important;
            padding-right: 14px !important;
            border-left: 1px solid #27272A !important;
            border-right: 1px solid #27272A !important;
        }
        .elementor-2540 .eco-hdr-auth-links p,
        .elementor-2540 .eco-hdr-auth-links .elementor-heading-title {
            margin: 0 !important;
            line-height: 1 !important;
        }
        .elementor-2540 .eco-hdr-auth-links a {
            color: #A1A1AA !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            text-decoration: none !important;
            background: transparent !important;
            border: 0 !important;
            padding: 4px 2px !important;
            transition: color 0.2s ease;
            white-space: nowrap;
        }
        .elementor-2540 .eco-hdr-auth-links a:hover {
            color: #FFFFFF !important;
        }
        /* Clean Minimal Cart Button */
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__toggle_button {
            background: transparent !important;
            border: 0 !important;
            padding: 6px !important;
            color: #FFFFFF !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-button-icon svg {
            fill: #E4E4E7 !important;
            width: 20px !important;
            height: 20px !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__toggle_button:hover svg {
            fill: var(--eco-lime) !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-button-icon-qty {
            background: var(--eco-lime) !important;
            color: #000000 !important;
            font-weight: 700 !important;
            font-size: 10px !important;
            min-width: 17px !important;
            height: 17px !important;
        }

        /* On-Demand Minimal Search Drawer (hidden until search icon clicked — zero overlap!) */
        .elementor-2540 .eco-search-drawer {
            display: none !important;
            width: 100% !important;
            background: rgba(9, 9, 11, 0.98) !important;
            border-bottom: 1px solid #27272A !important;
            padding: 16px 24px !important;
            box-sizing: border-box !important;
        }
        .elementor-2540 .eco-search-drawer.is-open {
            display: flex !important;
            justify-content: center !important;
        }
        .elementor-2540 .eco-search-drawer__inner > .e-con-inner,
        .elementor-2540 .eco-search-drawer__inner {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            gap: 12px !important;
            width: 100% !important;
            max-width: 720px !important;
            padding: 0 !important;
        }
        .elementor-2540 .eco-search-drawer .elementor-widget-search {
            flex-grow: 1 !important;
            width: 100% !important;
            position: static !important;
        }
        .elementor-2540 .eco-search-drawer .e-search-form {
            display: flex !important;
            width: 100% !important;
            margin: 0 !important;
        }
        .elementor-2540 .eco-search-drawer input.e-search-input {
            background: #141418 !important;
            border: 1px solid #2E2E35 !important;
            border-right: 0 !important;
            border-radius: 6px 0 0 6px !important;
            color: #FFFFFF !important;
            height: 42px !important;
            font-size: 14px !important;
            padding: 0 16px !important;
        }
        .elementor-2540 .eco-search-drawer button.e-search-submit {
            background: var(--eco-lime) !important;
            border: 1px solid var(--eco-lime) !important;
            border-radius: 0 6px 6px 0 !important;
            height: 42px !important;
            padding: 0 18px !important;
        }
        .elementor-2540 .eco-search-drawer button.e-search-submit svg {
            fill: #000000 !important;
        }
        .eco-search-close {
            background: transparent !important;
            border: 0 !important;
            color: #A1A1AA !important;
            font-size: 26px;
            line-height: 1;
            cursor: pointer;
            padding: 4px 8px !important;
        }
        .eco-search-close:hover {
            color: #FFFFFF !important;
        }

        /* Mobile Header & Drawer (64px clean single bar) */
        .elementor-2540 .eco-mobile-burger .elementor-button {
            background: transparent !important;
            border: 0 !important;
            padding: 6px !important;
            color: #FFFFFF !important;
        }
        .elementor-2540 .eco-mobile-burger svg {
            fill: #FFFFFF !important;
            width: 20px !important;
            height: 20px !important;
        }
        .elementor-2540 .elementor-element.elementor-element-a9d0462 {
            background-color: #09090B !important;
            border-left: 1px solid var(--eco-hairline) !important;
        }
        .elementor-2540 .elementor-element.elementor-element-0612f72 .elementor-nav-menu a.elementor-item {
            color: #E4E4E7 !important;
            font-size: 16px !important;
            font-weight: 500 !important;
            padding: 14px 24px !important;
            border-bottom: 1px solid #18181B !important;
            background: transparent !important;
            background-image: none !important;
            text-indent: 0 !important;
        }
        .eco-mob-drawer-footer {
            display: flex;
            gap: 20px;
            padding: 20px 24px 8px;
            border-top: 1px solid #27272A;
            margin-top: 12px;
        }
        .eco-mob-drawer-footer a {
            color: #A1A1AA !important;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none !important;
        }
        .eco-mob-drawer-footer a:hover {
            color: var(--eco-lime) !important;
        }
        @media (max-width: 1024px) {
            .elementor-2540 .eco-public-header-bar,
            .elementor-2540 .eco-public-header-bar > .e-con-inner {
                min-height: 64px !important;
                padding-left: 16px !important;
                padding-right: 16px !important;
                max-width: 100vw !important;
                box-sizing: border-box !important;
            }
            .elementor-2540 .eco-hdr-actions {
                gap: 6px !important;
            }
        }

        /* =========================================================
           2. MINIMALIST HERO & SPEC STRIP (HOME 2197)
           ========================================================= */
        .eco-min-hero {
            background-color: #000000;
            padding: 132px 24px 0;
            border-bottom: 1px solid var(--eco-hairline);
            font-family: "Poppins", sans-serif;
        }
        .eco-min-hero__grid {
            max-width: 1340px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.12fr 0.88fr;
            gap: 48px;
            align-items: center;
            padding-bottom: 64px;
        }
        .eco-min-kicker {
            color: #71717A;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.24em;
            text-transform: uppercase;
            margin: 0 0 18px;
        }
        .eco-min-hero__title {
            color: #FFFFFF;
            font-size: clamp(2.25rem, 4.1vw, 3.65rem);
            font-weight: 700;
            line-height: 1.08;
            letter-spacing: -0.03em;
            margin: 0 0 22px;
        }
        .eco-lime-text {
            color: var(--eco-lime);
        }
        .eco-min-hero__lead {
            color: #A1A1AA;
            font-size: 1.05rem;
            line-height: 1.65;
            max-width: 540px;
            margin: 0 0 34px;
            font-weight: 400;
        }
        .eco-min-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
        }
        .eco-min-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 13px 26px;
            border-radius: 6px;
            font-family: "Poppins", sans-serif;
            font-size: 14.5px;
            font-weight: 600;
            text-decoration: none !important;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .eco-min-btn--primary {
            background: var(--eco-lime);
            color: #000000 !important;
            border: 1px solid var(--eco-lime);
        }
        .eco-min-btn--primary:hover {
            background: #C7F73E;
            border-color: #C7F73E;
        }
        .eco-min-btn--outline {
            background: transparent;
            color: #FFFFFF !important;
            border: 1px solid var(--eco-graphite);
        }
        .eco-min-btn--outline:hover {
            border-color: #FFFFFF;
        }
        .eco-min-btn--dark {
            background: #09090B;
            color: #FFFFFF !important;
            border: 1px solid #09090B;
        }
        .eco-min-btn--dark:hover {
            background: #27272A;
        }
        .eco-min-hero__visual {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .eco-min-hero__visual img {
            width: 100%;
            max-width: 470px;
            height: auto;
            display: block;
            object-fit: contain;
        }

        /* Quiet Hairline Spec Strip (zero icons, zero emojis, zero boxes) */
        .eco-min-specs {
            max-width: 1340px;
            margin: 0 auto;
            border-top: 1px solid var(--eco-hairline);
            padding: 26px 0;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
        }
        .eco-min-specs__item strong {
            display: block;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .eco-min-specs__item span {
            display: block;
            color: #71717A;
            font-size: 13px;
        }

        /* =========================================================
           3. MINIMALIST SOLUTIONS, CATALOG & EDITORIAL SPLIT
           ========================================================= */
        .eco-min-section {
            max-width: 1380px;
            margin: 0 auto;
            padding: 64px 24px 16px;
            font-family: "Poppins", sans-serif;
            box-sizing: border-box;
        }
        .eco-min-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-bottom: 28px;
            gap: 16px;
        }
        .eco-min-head h2 {
            color: #FFFFFF;
            font-size: clamp(1.55rem, 2.3vw, 2rem);
            font-weight: 600;
            letter-spacing: -0.02em;
            margin: 0;
        }
        .eco-min-link {
            color: #A1A1AA !important;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none !important;
            transition: color 0.2s ease;
        }
        .eco-min-link:hover {
            color: var(--eco-lime) !important;
        }
        .eco-min-cards-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }
        .eco-min-card {
            background: var(--eco-surface);
            border: 1px solid var(--eco-hairline);
            border-radius: 10px;
            overflow: hidden;
            text-decoration: none !important;
            display: flex;
            flex-direction: column;
            transition: border-color 0.22s ease, transform 0.22s ease;
        }
        .eco-min-card:hover {
            border-color: var(--eco-graphite);
            transform: translateY(-3px);
        }
        .eco-min-card__media {
            height: 230px;
            background: #000000;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .eco-min-card__media--light {
            background: #FFFFFF;
            padding: 18px;
        }
        .eco-min-card__media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .eco-min-card__media--light img {
            object-fit: contain;
        }
        .eco-min-card__body {
            padding: 24px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .eco-min-card__body h3 {
            color: #FFFFFF;
            font-size: 1.18rem;
            font-weight: 600;
            margin: 0 0 8px;
        }
        .eco-min-card__body p {
            color: #A1A1AA;
            font-size: 0.9rem;
            line-height: 1.55;
            margin: 0 0 18px;
        }
        .eco-min-card__cta {
            color: var(--eco-lime);
            font-size: 13.5px;
            font-weight: 600;
            margin-top: auto;
        }

        /* Editorial Split (PowerCycle + Laboratorio) */
        .eco-min-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        .eco-min-panel {
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .eco-min-panel--light {
            background: #F4F4F5;
            color: #09090B;
            padding: 40px 36px;
            justify-content: center;
        }
        .eco-min-pc-logo {
            max-width: 210px;
            height: auto;
            margin-bottom: 18px;
        }
        .eco-min-panel--light h2 {
            color: #09090B;
            font-size: clamp(1.5rem, 2.2vw, 1.95rem);
            font-weight: 700;
            letter-spacing: -0.02em;
            margin: 0 0 12px;
        }
        .eco-min-panel--light p {
            color: #3F3F46;
            font-size: 0.95rem;
            line-height: 1.65;
            margin: 0 0 26px;
        }
        .eco-min-metrics {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            padding: 18px 0 26px;
            border-top: 1px solid #D4D4D8;
        }
        .eco-min-metrics strong {
            display: block;
            color: #09090B;
            font-size: 15px;
            font-weight: 700;
        }
        .eco-min-metrics span {
            color: #52525B;
            font-size: 12.5px;
        }
        .eco-min-panel--light .eco-min-btn--dark {
            width: fit-content;
        }
        .eco-min-panel--dark {
            background: var(--eco-surface);
            border: 1px solid var(--eco-hairline);
        }
        .eco-min-panel__photo {
            height: 235px;
            overflow: hidden;
        }
        .eco-min-panel__photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .eco-min-panel__content {
            padding: 32px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .eco-min-panel__content h3 {
            color: #FFFFFF;
            font-size: 1.4rem;
            font-weight: 600;
            margin: 0 0 10px;
        }
        .eco-min-panel__content p {
            color: #A1A1AA;
            font-size: 0.94rem;
            line-height: 1.6;
            margin: 0 0 24px;
        }
        .eco-min-panel__content .eco-min-actions {
            margin-top: auto;
        }

        /* =========================================================
           4. PRODUCT CARDS (2484), CATEGORIES (2500) & 2-COL MOBILE
           ========================================================= */
        .elementor-2197 .elementor-element-ae3eb7d .elementor-heading-title,
        .elementor-2197 .elementor-element-1486298 .elementor-heading-title,
        .elementor-2197 .elementor-element-7f030f2 .elementor-heading-title {
            font-weight: 600 !important;
            letter-spacing: -0.02em !important;
        }
        .elementor-2484 .elementor-element.elementor-element-66b5993 {
            width: 100% !important;
            max-width: 100% !important;
            height: 100% !important;
            background-color: var(--eco-surface) !important;
            border: 1px solid var(--eco-hairline) !important;
            border-radius: 10px !important;
            transition: border-color 0.2s ease, transform 0.2s ease !important;
        }
        .elementor-2484 .elementor-element.elementor-element-66b5993:hover {
            border-color: var(--eco-graphite) !important;
            transform: translateY(-2px);
        }
        .elementor-2484 .elementor-element.elementor-element-9a29317,
        .elementor-2484 .elementor-element.elementor-element-aeb1453 {
            width: 100%;
            aspect-ratio: 1 / 1;
            background-color: #000000;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .elementor-2484 .elementor-element.elementor-element-9a29317 img,
        .elementor-2484 .elementor-element.elementor-element-aeb1453 img {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
            opacity: 1 !important;
            visibility: visible !important;
            display: block !important;
            border-bottom: 1px solid #1C1C20 !important;
        }
        .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
            font-size: 0.94rem !important;
            font-weight: 500 !important;
            line-height: 1.4 !important;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.75em;
            margin: 6px 0 !important;
        }
        .elementor-2484 .elementor-element.elementor-element-d3db30b .elementor-button {
            background-color: var(--eco-lime) !important;
            color: #000000 !important;
            font-weight: 700 !important;
            font-size: 15.5px !important;
            padding: 13px 16px !important;
        }
        .elementor-2484 .elementor-element.elementor-element-d3db30b .elementor-button:hover {
            background-color: #C7F73E !important;
        }

        /* Category Cards (2500) */
        .elementor-2500 .elementor-element.elementor-element-ddbd9f1,
        .elementor-2500 .elementor-element.elementor-element-ddbd9f1 > .elementor-widget-container,
        .elementor-2500 .elementor-element.elementor-element-ddbd9f1 a {
            background-color: #FFFFFF !important;
            border: 1px solid #27272A !important;
            border-radius: 10px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            aspect-ratio: 1 / 1;
            width: 100%;
            overflow: hidden;
            transition: border-color 0.2s ease;
        }
        .elementor-2500:hover .elementor-element.elementor-element-ddbd9f1 a {
            border-color: var(--eco-lime) !important;
        }
        .elementor-2500 .elementor-element.elementor-element-ddbd9f1 img {
            background-color: #FFFFFF !important;
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
            padding: 10px !important;
            box-sizing: border-box !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        .elementor-2500 .elementor-element.elementor-element-670a196 .elementor-heading-title {
            font-size: 13.5px !important;
            font-weight: 500 !important;
            line-height: 1.35 !important;
            letter-spacing: 0px !important;
            white-space: nowrap !important;
            margin-top: 8px !important;
        }
        .elementor-2500 .elementor-element.elementor-element-670a196 .elementor-heading-title a {
            text-decoration: none !important;
            color: #E4E4E7 !important;
        }

        /* 2-Column Mobile Grids */
        @media (max-width: 767px) {
            .elementor-widget-loop-grid .elementor-loop-container.elementor-grid {
                display: grid !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 12px !important;
            }
            .elementor-2484 .elementor-element.elementor-element-777723e {
                padding: 8px 10px 4px !important;
            }
            .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
                font-size: 0.82rem !important;
                line-height: 1.32 !important;
                min-height: 2.64em !important;
            }
            .elementor-2484 .elementor-element.elementor-element-d3db30b .elementor-button {
                padding: 10px 8px !important;
                font-size: 0.84rem !important;
            }
        }

        /* =========================================================
           5. CLEAN INNER CLEARANCE (72px Single Header = crisp spacing!)
           ========================================================= */
        @media (min-width: 1025px) {
            .elementor-2846 > .elementor-element.elementor-element-21c075ce,
            .elementor-2553 > .e-con:first-of-type,
            .elementor-3913 > .e-con:first-of-type,
            .elementor-2681 > .elementor-element.elementor-element-7a4bb7f9,
            .elementor-2481 > .elementor-element.elementor-element-57e07be {
                margin-top: 96px !important;
            }
        }
        @media (max-width: 1024px) {
            .eco-min-hero { padding: 96px 18px 0; }
            .eco-min-hero__grid,
            .eco-min-cards-3,
            .eco-min-split { grid-template-columns: 1fr; gap: 24px; }
            .eco-min-hero__visual img { max-width: 300px; }
            .eco-min-specs { grid-template-columns: repeat(2, 1fr); gap: 18px; }
            .elementor-2846 > .elementor-element.elementor-element-21c075ce,
            .elementor-2553 > .e-con:first-of-type,
            .elementor-3913 > .e-con:first-of-type,
            .elementor-2681 > .elementor-element.elementor-element-7a4bb7f9,
            .elementor-2481 > .elementor-element.elementor-element-57e07be {
                margin-top: 84px !important;
            }
        }

        /* =========================================================
           6. FAQ, CONFIGURATOR (4616), SOBRE NOSOTROS (1070), FOOTER & WHATSAPP
           ========================================================= */
        section#preguntas-frecuentes {
            background-color: var(--eco-bg) !important;
            border-top: 1px solid var(--eco-hairline);
            padding: 64px 20px !important;
            font-family: "Poppins", sans-serif;
        }
        section#preguntas-frecuentes h2 {
            color: #FFFFFF !important;
            font-size: clamp(1.5rem, 2.3vw, 2rem) !important;
            font-weight: 600 !important;
            margin-bottom: 28px !important;
        }
        section#preguntas-frecuentes .max-w-4xl,
        section#preguntas-frecuentes .bg-white {
            background: var(--eco-surface) !important;
            border: 1px solid var(--eco-hairline) !important;
            border-radius: 10px !important;
            box-shadow: none !important;
        }
        section#preguntas-frecuentes #acordeon-wrapper {
            border-color: var(--eco-hairline) !important;
        }
        section#preguntas-frecuentes #acordeon-wrapper h4 {
            background-color: var(--eco-surface) !important;
            border-bottom: 1px solid var(--eco-hairline) !important;
            color: #F4F4F5 !important;
        }
        section#preguntas-frecuentes #acordeon-wrapper h4:hover {
            background-color: #141418 !important;
        }
        section#preguntas-frecuentes #acordeon-wrapper h4 span {
            color: #F4F4F5 !important;
        }
        section#preguntas-frecuentes #acordeon-wrapper h4 svg {
            color: var(--eco-lime) !important;
        }
        section#preguntas-frecuentes p,
        section#preguntas-frecuentes div[id^="content-"] {
            color: #A1A1AA !important;
            background-color: #09090B !important;
        }

        /* Public Batería a medida (ID 4616) Configurator -> EcoLitio #B6E925 + #000000 */
        body.postid-4616 .sab-next-button,
        body.postid-4616 .sab-button-next {
            background-color: var(--eco-lime) !important;
            border-color: var(--eco-lime) !important;
            color: #000000 !important;
            font-weight: 700 !important;
        }
        body.postid-4616 .ec-icon {
            background-color: var(--eco-lime) !important;
            color: #000000 !important;
        }
        body.postid-4616 .ec-icon iconify-icon {
            color: #000000 !important;
        }
        body.postid-4616 .progress-step {
            border-color: var(--eco-graphite) !important;
        }

        /* Sobre Nosotros (Page 1070) */
        body.page-id-1070 .entry-header { display: none !important; }
        .eco-about-min {
            max-width: 1120px;
            margin: 0 auto;
            padding: 132px 24px 72px;
            font-family: "Poppins", sans-serif;
        }
        .eco-about-min__hero {
            max-width: 760px;
            margin: 0 auto 56px;
            text-align: center;
        }
        .eco-about-min__logo {
            max-width: 220px;
            margin: 0 auto 28px;
            display: block;
        }
        .eco-about-min__hero h1 {
            color: #FFFFFF;
            font-size: clamp(1.9rem, 3.2vw, 2.75rem);
            font-weight: 700;
            letter-spacing: -0.025em;
            line-height: 1.15;
            margin: 0 0 18px;
        }
        .eco-about-min__hero p {
            color: #A1A1AA;
            font-size: 1.02rem;
            line-height: 1.7;
            margin: 0;
        }
        .eco-about-min__grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 56px;
        }
        @media (max-width: 767px) {
            .eco-about-min { padding-top: 100px; }
            .eco-about-min__grid { grid-template-columns: 1fr; }
        }
        .eco-about-min__item {
            background: var(--eco-surface);
            border: 1px solid var(--eco-hairline);
            border-radius: 10px;
            padding: 28px;
        }
        .eco-about-min__item h3 {
            color: #FFFFFF;
            font-size: 1.15rem;
            font-weight: 600;
            margin: 0 0 10px;
        }
        .eco-about-min__item p {
            color: #A1A1AA;
            font-size: 0.93rem;
            line-height: 1.6;
            margin: 0;
        }
        .eco-about-min__cta {
            text-align: center;
            border-top: 1px solid var(--eco-hairline);
            padding-top: 44px;
        }
        .eco-about-min__cta h2 {
            color: #FFFFFF;
            font-size: clamp(1.35rem, 2.2vw, 1.85rem);
            font-weight: 600;
            margin: 0 0 24px;
        }

        /* Floating WhatsApp Assistant */
        .elementor-2540 .elementor-element.elementor-element-aeb79ac {
            right: 22px !important;
            bottom: 22px !important;
            left: auto !important;
            width: auto !important;
            background: transparent !important;
            z-index: 99 !important;
        }
        .elementor-2540 .elementor-element.elementor-element-ee6734f img {
            width: 72px !important;
            height: auto !important;
            filter: drop-shadow(0 6px 16px rgba(0, 0, 0, 0.45));
        }
        @media (max-width: 767px) {
            .elementor-2540 .elementor-element.elementor-element-aeb79ac { right: 14px !important; bottom: 14px !important; }
            .elementor-2540 .elementor-element.elementor-element-ee6734f img { width: 54px !important; }
        }

        /* Architectural Minimal Footer (ID 2533) */
        .elementor-2533 {
            border-top: 1px solid var(--eco-hairline);
            background-color: #070709;
        }
        .eco-footer-tagline {
            color: #71717A;
            font-family: "Poppins", sans-serif;
            font-size: 0.84rem;
            line-height: 1.5;
            max-width: 360px;
            margin: 4px 0 0;
        }
        .elementor-2533 .elementor-element.elementor-element-64ae64b .elementor-nav-menu a.elementor-item {
            color: #D4D4D8 !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            background: transparent !important;
            padding: 8px 12px !important;
        }
        .elementor-2533 .elementor-element.elementor-element-64ae64b .elementor-nav-menu a.elementor-item:hover,
        .elementor-2533 .elementor-element.elementor-element-64ae64b .elementor-nav-menu a.elementor-item.elementor-item-active {
            color: var(--eco-lime) !important;
        }
        .elementor-2533 .elementor-element.elementor-element-64ae64b .elementor-nav-menu a.elementor-item::after {
            background-color: var(--eco-lime) !important;
        }
        .eco-footer-legal-links {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            font-family: "Poppins", sans-serif;
            font-size: 13px;
            color: #71717A;
        }
        .eco-footer-legal-links a {
            color: #D4D4D8 !important;
            text-decoration: none !important;
        }
        .eco-footer-legal-links a:hover {
            color: var(--eco-lime) !important;
        }
        .eco-footer-legal-links .sep { color: #3F3F46; }
        @media (max-width: 767px) {
            .elementor-2533 .elementor-element.elementor-element-26fc8e3,
            .elementor-2533 .elementor-element.elementor-element-26fc8e3 > .e-con-inner {
                flex-direction: column !important;
                align-items: center !important;
                text-align: center !important;
                padding: 28px 16px !important;
                gap: 18px !important;
            }
            .elementor-2533 .elementor-element.elementor-element-b404688 { align-items: center !important; }
            .elementor-2533 .elementor-element.elementor-element-64ae64b .elementor-nav-menu--main { display: block !important; width: 100% !important; }
            .elementor-2533 .elementor-element.elementor-element-64ae64b .elementor-nav-menu--dropdown,
            .elementor-2533 .elementor-element.elementor-element-64ae64b .elementor-menu-toggle { display: none !important; }
            .elementor-2533 .elementor-element.elementor-element-64ae64b ul.elementor-nav-menu {
                display: flex !important;
                flex-wrap: wrap !important;
                justify-content: center !important;
                gap: 6px 14px !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .elementor-2533 .elementor-element.elementor-element-1187f31,
            .elementor-2533 .elementor-element.elementor-element-1187f31 > .e-con-inner {
                flex-direction: column-reverse !important;
                align-items: center !important;
                text-align: center !important;
                gap: 10px !important;
                padding: 18px 16px !important;
            }
            .eco-footer-legal-links { justify-content: center; }
        }

        /* Hide Storefront native entry-header on Front Page (ID 2197) so zero stray title peeks under 64px/72px header */
        body.home .entry-header,
        body.page-id-2197 .entry-header,
        body.home .site-main > article > .entry-header {
            display: none !important;
        }
        /* Center the on-demand search drawer container cleanly */
        .elementor-2540 .eco-search-drawer__inner {
            margin: 0 auto !important;
            justify-content: center !important;
        }

    </style>
    <?php
}, 999);
/* ECOLITIO_MINIMAL_LUXURY_DESIGN_END */

/* ECOLITIO_CARDS_PDP_CART_START */
/**
 * EcoLitio Product Card Redesign, Readable Dark Select/Dropdowns,
 * Unclipped Mini-Cart Preview & Clean Minimalist Cart/Checkout
 */

// 1. Dynamic Sale Badge Shortcode for Product Card 2484 (shows real -XX% when on sale!)
add_shortcode('ecolitio_card_sale_badge', function () {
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
                    if ($p > $pct) $pct = $p;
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
});

// 2. Clean Product Card CTA Shortcode ('Elegir opciones' for variable / 'Ver producto' for simple)
add_shortcode('ecolitio_card_cta', function () {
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
});

// 3. Clean Spanish UI labels (Cart coupon placeholder, Checkout Shipment label, WC PAO 'None')
add_filter('gettext', function ($translated, $text, $domain) {
    if ($text === 'Coupon code' || $translated === 'Coupon code') {
        return 'Código de cupón';
    }
    if ($text === 'None' && (strpos($domain, 'product-addons') !== false || is_product())) {
        return 'Ninguna';
    }
    if ($text === 'Shipment' || $translated === 'Shipment') {
        return 'Envío';
    }
    return $translated;
}, 20, 3);

// Also polish 'None' in WC PAO dropdowns & ensure clean cart UI interactions on frontend
add_action('wp_footer', function () {
    ?>
    <script>
    (function() {
        // Replace raw English 'None' option label in Product Add-ons selects while keeping empty value intact
        document.querySelectorAll('.wc-pao-addon-select option').forEach(function(opt) {
            if (opt.value === '' && opt.textContent.trim().toLowerCase() === 'none') {
                opt.textContent = 'Sin seleccionar';
            }
        });
        // Replace 'Coupon code' placeholder if rendered directly in Cart
        var couponInput = document.querySelector('input#coupon_code');
        if (couponInput && couponInput.placeholder && couponInput.placeholder.toLowerCase().includes('coupon')) {
            couponInput.placeholder = 'Código de cupón';
        }
    })();
    </script>
    <?php
}, 100);

// 4. Comprehensive Stylesheet: Product Cards (2484), Dark Selects & PDP (2553), Mini-Cart Preview & Cart/Checkout
add_action('wp_head', function () {
    ?>
    <style id="ecolitio-cards-pdp-cart">
        /* Hide stray Storefront page title on Home */
        body.home .entry-header,
        body.page-id-2197 .entry-header,
        body.woocommerce-cart .entry-header,
        body.woocommerce-checkout .entry-header {
            display: none !important;
        }

        /* =====================================================================
           A. GLOBAL DARK SELECT / OPTION / SELECT2 CONTRAST FIX
              (Eliminates invisible white-on-white options in Batteries, Bags,
               Cables, Amperes, Cart & Checkout across all OS & browsers!)
           ===================================================================== */
        body.ecolitio-theme select,
        .woocommerce form .form-row select,
        .variations select,
        .wc-pao-addons-container select,
        .wc-pao-addon-select {
            color-scheme: dark !important;
            background-color: #141418 !important;
            color: #FFFFFF !important;
            border: 1px solid #2E2E36 !important;
            border-radius: 8px !important;
            padding: 10px 38px 10px 14px !important;
            min-height: 44px !important;
            height: auto !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23B6E925' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 13px center !important;
            background-size: 14px 14px !important;
            cursor: pointer !important;
            transition: border-color 0.2s ease, background-color 0.2s ease !important;
        }
        body.ecolitio-theme select:hover,
        .variations select:hover,
        .wc-pao-addons-container select:hover {
            border-color: #52525B !important;
            background-color: #191920 !important;
        }
        body.ecolitio-theme select:focus,
        .variations select:focus,
        .wc-pao-addons-container select:focus {
            border-color: #B6E925 !important;
            outline: none !important;
            box-shadow: 0 0 0 2px rgba(182, 233, 37, 0.16) !important;
        }
        body.ecolitio-theme select option,
        body.ecolitio-theme select optgroup,
        .variations select option,
        .wc-pao-addons-container select option {
            background-color: #141418 !important;
            color: #FFFFFF !important;
            padding: 8px 12px !important;
        }
        body.ecolitio-theme select option:checked,
        body.ecolitio-theme select option:hover {
            background-color: #B6E925 !important;
            color: #000000 !important;
        }
        /* Select2 (Country / State dropdowns on Cart & Checkout) */
        .select2-container--default .select2-selection--single {
            background-color: #141418 !important;
            border: 1px solid #2E2E36 !important;
            border-radius: 8px !important;
            min-height: 44px !important;
            display: flex !important;
            align-items: center !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #FFFFFF !important;
            line-height: 42px !important;
            padding-left: 14px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px !important;
            right: 8px !important;
        }
        .select2-dropdown {
            background-color: #141418 !important;
            border: 1px solid #2E2E36 !important;
            border-radius: 8px !important;
            color: #FFFFFF !important;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.65) !important;
        }
        .select2-container--default .select2-search--dropdown .select2-search__field {
            background-color: #0C0C0F !important;
            border: 1px solid #2E2E36 !important;
            color: #FFFFFF !important;
            border-radius: 6px !important;
            padding: 8px 10px !important;
        }
        .select2-container--default .select2-results__option {
            background-color: #141418 !important;
            color: #E4E4E7 !important;
            padding: 9px 14px !important;
        }
        .select2-container--default .select2-results__option--highlighted[aria-selected],
        .select2-container--default .select2-results__option[data-selected="true"] {
            background-color: #B6E925 !important;
            color: #000000 !important;
            font-weight: 600 !important;
        }

        /* =====================================================================
           B. REDESIGNED MINIMALIST PRODUCT CARD (Template 2484 — Ecolitio)
           ===================================================================== */
        .elementor-2484 .elementor-element.elementor-element-66b5993 {
            position: relative !important;
            width: 100% !important;
            max-width: 100% !important;
            height: 100% !important;
            background-color: #0C0C0F !important;
            border: 1px solid #1F1F24 !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            transition: border-color 0.22s ease, transform 0.22s ease, box-shadow 0.22s ease !important;
        }
        .elementor-2484 .elementor-element.elementor-element-66b5993:hover {
            border-color: #3A3A44 !important;
            transform: translateY(-3px) !important;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.45) !important;
        }
        /* Sale Badge (-XX% / Oferta) */
        .elementor-2484 .eco-card-badge-wrap {
            position: absolute !important;
            top: 12px !important;
            left: 12px !important;
            z-index: 5 !important;
            width: auto !important;
            margin: 0 !important;
            pointer-events: none;
        }
        .eco-card-sale-badge {
            display: inline-block;
            background: #B6E925;
            color: #000000;
            font-family: "Poppins", sans-serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 4px 9px;
            border-radius: 5px;
            line-height: 1.2;
        }
        /* Card Image Frame */
        .elementor-2484 .elementor-element.elementor-element-9a29317 {
            width: 100% !important;
            aspect-ratio: 1 / 1 !important;
            background-color: #000000 !important;
            border-bottom: 1px solid #1A1A1F !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            overflow: hidden !important;
            padding: 14px !important;
            box-sizing: border-box !important;
        }
        .elementor-2484 .elementor-element.elementor-element-9a29317 a {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
            height: 100% !important;
        }
        .elementor-2484 .elementor-element.elementor-element-9a29317 img {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
            border: 0 !important;
            transition: transform 0.3s ease !important;
        }
        .elementor-2484 .elementor-element.elementor-element-66b5993:hover .elementor-element-9a29317 img {
            transform: scale(1.04) !important;
        }
        /* Card Body (Title + Dedicated Price) */
        .elementor-2484 .elementor-element.elementor-element-777723e {
            width: 100% !important;
            padding: 16px 18px 12px !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 10px !important;
            flex-grow: 1 !important;
            box-sizing: border-box !important;
        }
        .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
            font-family: "Poppins", sans-serif !important;
            font-size: 14.5px !important;
            font-weight: 500 !important;
            line-height: 1.42 !important;
            color: #F4F4F5 !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 2 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
            min-height: 2.84em !important;
            margin: 0 !important;
        }
        .elementor-2484 .elementor-element.elementor-element-b8c190b a {
            color: #F4F4F5 !important;
            text-decoration: none !important;
        }
        .elementor-2484 .elementor-element.elementor-element-66b5993:hover .elementor-element-b8c190b a {
            color: #FFFFFF !important;
        }
        /* Dedicated Crisp Price & Discount Styling */
        .elementor-2484 .eco-card-price .price {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: baseline !important;
            gap: 4px 8px !important;
            margin: 0 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 17px !important;
            font-weight: 600 !important;
            font-variant-numeric: tabular-nums !important;
            color: #FFFFFF !important;
            line-height: 1.25 !important;
        }
        .elementor-2484 .eco-card-price .price del {
            color: #71717A !important;
            font-size: 13px !important;
            font-weight: 400 !important;
            opacity: 1 !important;
            text-decoration: line-through !important;
        }
        .elementor-2484 .eco-card-price .price ins {
            background: transparent !important;
            color: #B6E925 !important;
            font-weight: 700 !important;
            text-decoration: none !important;
        }
        /* Card Footer Action Button */
        .elementor-2484 .elementor-element.elementor-element-84441c3 {
            width: 100% !important;
            padding: 0 18px 18px !important;
            margin-top: auto !important;
            box-sizing: border-box !important;
        }
        .elementor-2484 .eco-card-cta-wrap,
        .elementor-2484 .eco-card-cta-wrap .elementor-shortcode {
            width: 100% !important;
        }
        .eco-card-action-btn {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            width: 100% !important;
            padding: 10px 14px !important;
            background: #141419 !important;
            border: 1px solid #2A2A32 !important;
            border-radius: 8px !important;
            color: #F4F4F5 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            text-decoration: none !important;
            box-sizing: border-box !important;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease !important;
        }
        .eco-card-action-btn svg {
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }
        .elementor-2484 .elementor-element.elementor-element-66b5993:hover .eco-card-action-btn,
        .eco-card-action-btn:hover {
            background: #B6E925 !important;
            border-color: #B6E925 !important;
            color: #000000 !important;
            font-weight: 600 !important;
        }
        .elementor-2484 .elementor-element.elementor-element-66b5993:hover .eco-card-action-btn svg,
        .eco-card-action-btn:hover svg {
            transform: translateX(2px);
        }
        @media (max-width: 767px) {
            .elementor-2484 .elementor-element.elementor-element-9a29317 {
                padding: 10px !important;
            }
            .elementor-2484 .elementor-element.elementor-element-777723e {
                padding: 12px 12px 8px !important;
                gap: 6px !important;
            }
            .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
                font-size: 13px !important;
                line-height: 1.35 !important;
                min-height: 2.7em !important;
            }
            .elementor-2484 .eco-card-price .price {
                font-size: 14.5px !important;
            }
            .elementor-2484 .eco-card-price .price del {
                font-size: 11.5px !important;
            }
            .elementor-2484 .elementor-element.elementor-element-84441c3 {
                padding: 0 12px 12px !important;
            }
            .eco-card-action-btn {
                padding: 9px 10px !important;
                font-size: 12.5px !important;
            }
            .eco-card-sale-badge {
                top: 8px;
                left: 8px;
                font-size: 10px;
                padding: 3px 7px;
            }
        }

        /* =====================================================================
           C. SINGLE PRODUCT PAGE (2553) — CLEAN VARIATIONS, ADD-ONS & DISCOUNTS
           ===================================================================== */
        .elementor-2553 .eco-pdp-root {
            max-width: 1340px !important;
            margin-left: auto !important;
            margin-right: auto !important;
            padding-left: 24px !important;
            padding-right: 24px !important;
            box-sizing: border-box !important;
        }
        .elementor-2553 .eco-pdp-info-card,
        .elementor-2553 .eco-pdp-media-card {
            background-color: #0C0C0F !important;
            border: 1px solid #1F1F24 !important;
            border-radius: 12px !important;
            box-shadow: none !important;
        }
        .elementor-2553 .woocommerce-breadcrumb {
            color: #71717A !important;
            font-size: 12.5px !important;
            margin-bottom: 10px !important;
        }
        .elementor-2553 .woocommerce-breadcrumb a {
            color: #A1A1AA !important;
            text-decoration: none !important;
        }
        .elementor-2553 .woocommerce-breadcrumb a:hover {
            color: #B6E925 !important;
        }
        /* Price & Sale Price on Single Product */
        .elementor-2553 .eco-pdp-price .price,
        .elementor-2553 .woocommerce-variation-price .price {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: baseline !important;
            gap: 6px 12px !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 28px !important;
            font-weight: 700 !important;
            color: #FFFFFF !important;
            line-height: 1.2 !important;
            margin: 0 !important;
        }
        .elementor-2553 .eco-pdp-price .price del,
        .elementor-2553 .woocommerce-variation-price .price del {
            color: #71717A !important;
            font-size: 18px !important;
            font-weight: 400 !important;
            opacity: 1 !important;
        }
        .elementor-2553 .eco-pdp-price .price ins,
        .elementor-2553 .woocommerce-variation-price .price ins {
            background: transparent !important;
            color: #B6E925 !important;
            text-decoration: none !important;
        }
        .elementor-2553 .woocommerce-variation-price {
            margin: 8px 0 14px !important;
            padding: 10px 14px !important;
            background: #121217 !important;
            border: 1px solid #24242C !important;
            border-radius: 8px !important;
        }
        .elementor-2553 .woocommerce-variation-price .price {
            font-size: 22px !important;
            color: #B6E925 !important;
        }
        /* Clean Stacked Variations & WC Product Add-Ons (Zero Truncation!) */
        .elementor-2553 form.cart {
            width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 14px !important;
        }
        .elementor-2553 table.variations {
            width: 100% !important;
            margin: 0 0 6px !important;
            border: 0 !important;
            background: transparent !important;
        }
        .elementor-2553 table.variations tbody,
        .elementor-2553 table.variations tr {
            display: flex !important;
            flex-direction: column !important;
            width: 100% !important;
            gap: 6px !important;
            margin-bottom: 10px !important;
            background: transparent !important;
        }
        .elementor-2553 table.variations td,
        .elementor-2553 table.variations th {
            display: block !important;
            width: 100% !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            text-align: left !important;
        }
        .elementor-2553 table.variations th.label label,
        .elementor-2553 .wc-pao-addon-name {
            display: block !important;
            color: #D4D4D8 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            letter-spacing: 0.01em !important;
            margin: 0 0 6px !important;
        }
        .elementor-2553 table.variations td.value {
            background: transparent !important;
            border: 0 !important;
        }
        .elementor-2553 a.reset_variations {
            display: inline-block !important;
            margin-top: 6px !important;
            font-size: 12px !important;
            color: #71717A !important;
            text-decoration: none !important;
        }
        .elementor-2553 a.reset_variations:hover {
            color: #FFFFFF !important;
        }
        .elementor-2553 .wc-pao-addons-container {
            width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
            margin: 0 0 6px !important;
        }
        .elementor-2553 .wc-pao-addons-container .wc-pao-addon-container {
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .elementor-2553 .wc-pao-addons-container .form-row {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            border: 0 !important;
        }
        /* Clean Quantity + Add to Cart Row */
        .elementor-2553 .woocommerce-variation-add-to-cart,
        .elementor-2553 form.cart:not(.variations_form) {
            flex-direction: row !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 12px !important;
        }
        .elementor-2553 .woocommerce-variation-add-to-cart {
            display: flex !important;
            width: 100% !important;
            margin-top: 6px !important;
        }
        .elementor-2553 .quantity {
            margin: 0 !important;
            float: none !important;
        }
        .elementor-2553 .quantity input.qty {
            background-color: #141418 !important;
            border: 1px solid #2E2E36 !important;
            border-radius: 8px !important;
            color: #FFFFFF !important;
            width: 72px !important;
            height: 46px !important;
            text-align: center !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            padding: 0 8px !important;
        }
        .elementor-2553 button.single_add_to_cart_button {
            flex: 1 1 200px !important;
            height: 46px !important;
            background-color: #B6E925 !important;
            border: 1px solid #B6E925 !important;
            border-radius: 8px !important;
            color: #000000 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 14.5px !important;
            font-weight: 700 !important;
            padding: 0 24px !important;
            cursor: pointer !important;
            transition: background-color 0.2s ease, opacity 0.2s ease !important;
        }
        .elementor-2553 button.single_add_to_cart_button:hover:not(.disabled) {
            background-color: #C7F73E !important;
            border-color: #C7F73E !important;
        }
        .elementor-2553 button.single_add_to_cart_button.disabled {
            opacity: 0.48 !important;
            cursor: not-allowed !important;
        }
        /* Product gallery clean styling */
        .elementor-2553 .woocommerce-product-gallery__wrapper img {
            border-radius: 8px !important;
        }
        .elementor-2553 .woocommerce-product-gallery__trigger {
            background: #141418 !important;
            border: 1px solid #2E2E36 !important;
            color: #FFFFFF !important;
            border-radius: 8px !important;
        }
        /* Mobile PDP: Show Media + Title + Price + Selectors + Buy Box FIRST above description! */
        @media (max-width: 767px) {
            .elementor-2553 .eco-pdp-root {
                padding-left: 14px !important;
                padding-right: 14px !important;
                margin-top: 80px !important;
                margin-bottom: 40px !important;
            }
            .elementor-2553 .eco-pdp-root,
            .elementor-2553 .eco-pdp-root > .e-con-inner {
                display: flex !important;
                flex-direction: column-reverse !important;
                gap: 16px !important;
            }
            .elementor-2553 .eco-pdp-info-card,
            .elementor-2553 .eco-pdp-media-col {
                width: 100% !important;
                max-width: 100% !important;
            }
            .elementor-2553 .eco-pdp-media-card {
                padding: 16px !important;
            }
            .elementor-2553 .eco-pdp-price .price {
                font-size: 24px !important;
            }
            .elementor-2553 .elementor-element-1404a8e {
                padding: 18px 16px !important;
            }
        }

        /* =====================================================================
           D. MINI-CART SIDE DRAWER PREVIEW (UNCLIPPED & MINIMALIST PREMIUM!)
           ===================================================================== */
        .elementor-2540 .eco-public-header-bar {
            background: #09090B !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__container {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100dvh !important;
            z-index: 999999 !important;
            background-color: rgba(0, 0, 0, 0.72) !important;
            backdrop-filter: blur(4px) !important;
            -webkit-backdrop-filter: blur(4px) !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__main {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            height: 100dvh !important;
            width: 400px !important;
            max-width: 92vw !important;
            background-color: #0C0C0F !important;
            border-left: 1px solid #232329 !important;
            padding: 24px !important;
            box-sizing: border-box !important;
            display: flex !important;
            flex-direction: column !important;
            box-shadow: -16px 0 48px rgba(0, 0, 0, 0.7) !important;
            color: #FFFFFF !important;
            font-family: "Poppins", sans-serif !important;
            overflow: hidden !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button {
            width: 34px !important;
            height: 34px !important;
            border-radius: 8px !important;
            background: #141418 !important;
            border: 1px solid #27272E !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin-left: auto !important;
            margin-bottom: 16px !important;
            flex-shrink: 0 !important;
            transition: border-color 0.2s ease, background-color 0.2s ease !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button::before,
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button::after {
            position: absolute !important;
            top: 50% !important;
            left: 50% !important;
            right: auto !important;
            bottom: auto !important;
            margin: 0 !important;
            background-color: #E4E4E7 !important;
            width: 14px !important;
            height: 1.8px !important;
            border-radius: 2px !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button::before {
            transform: translate(-50%, -50%) rotate(45deg) !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button::after {
            transform: translate(-50%, -50%) rotate(-45deg) !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button::before {
            transform: translate(-50%, -50%) rotate(45deg) !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button::after {
            transform: translate(-50%, -50%) rotate(-45deg) !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button:hover {
            border-color: #B6E925 !important;
            background: #1C1C22 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button:hover::before,
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__close-button:hover::after {
            background-color: #B6E925 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .widget_shopping_cart_content {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 auto !important;
            min-height: 0 !important;
            height: 100% !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__products {
            flex: 1 1 auto !important;
            overflow-y: auto !important;
            max-height: none !important;
            padding-right: 4px !important;
            border-top: 1px solid #1F1F24 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product {
            padding: 16px 0 !important;
            border-bottom: 1px solid #1F1F24 !important;
            grid-template-columns: 64px 1fr 24px !important;
            column-gap: 14px !important;
            align-items: start !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-image {
            width: 64px !important;
            height: 64px !important;
            background: #000000 !important;
            border: 1px solid #222228 !important;
            border-radius: 8px !important;
            padding: 4px !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-image img {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-name a {
            color: #FFFFFF !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            line-height: 1.4 !important;
            text-decoration: none !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-name a:hover {
            color: #B6E925 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-name .variation,
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-name dl {
            margin: 4px 0 0 !important;
            font-size: 12px !important;
            color: #A1A1AA !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-price {
            color: #A1A1AA !important;
            font-size: 13px !important;
            margin-top: 6px !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-price .woocommerce-Price-amount {
            color: #FFFFFF !important;
            font-weight: 600 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-remove a {
            color: #71717A !important;
            border-color: #2E2E36 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__product-remove a:hover {
            color: #FFFFFF !important;
            border-color: #FFFFFF !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__subtotal {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            padding: 18px 0 !important;
            margin-top: auto !important;
            border-top: 1px solid #232329 !important;
            border-bottom: 0 !important;
            color: #A1A1AA !important;
            font-size: 14px !important;
            font-weight: 500 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__subtotal strong {
            color: #A1A1AA !important;
            font-weight: 500 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__subtotal .woocommerce-Price-amount {
            color: #FFFFFF !important;
            font-size: 19px !important;
            font-weight: 700 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 10px !important;
            padding-top: 4px !important;
            margin-top: 0 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons a.elementor-button {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 12px 14px !important;
            border-radius: 8px !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            line-height: 1.2 !important;
            transition: all 0.2s ease !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons a.elementor-button--view-cart {
            background: transparent !important;
            border: 1px solid #3A3A44 !important;
            color: #FFFFFF !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons a.elementor-button--view-cart:hover {
            border-color: #FFFFFF !important;
            background: rgba(255, 255, 255, 0.05) !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons a.elementor-button--checkout {
            background: #B6E925 !important;
            border: 1px solid #B6E925 !important;
            color: #000000 !important;
            font-weight: 700 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons a.elementor-button--checkout:hover {
            background: #C7F73E !important;
            border-color: #C7F73E !important;
        }
        .elementor-2540 .elementor-element-eco9cart .woocommerce-mini-cart__empty-message {
            color: #A1A1AA !important;
            font-size: 14px !important;
            text-align: center !important;
            padding: 48px 16px !important;
        }

        /* =====================================================================
           E. FULL CART PAGE (2115 Public) & EMPTY CART (3101) + CHECKOUT POLISH
           ===================================================================== */
        .eco-public-cart-widget .e-cart__container {
            align-items: start !important;
            gap: 24px !important;
        }
        .eco-public-cart-widget .e-shop-table,
        .eco-public-cart-widget .e-cart-totals,
        .eco-public-cart-widget .e-coupon-box,
        .eco-public-cart-widget .woocommerce-cart-form .e-shop-table {
            background-color: #0C0C0F !important;
            border: 1px solid #1F1F24 !important;
            border-radius: 12px !important;
            box-shadow: none !important;
            padding: 24px !important;
        }
        .eco-public-cart-widget .e-cart-totals {
            height: fit-content !important;
        }
        .eco-public-cart-widget .cart_totals h2 {
            color: #FFFFFF !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 18px !important;
            font-weight: 600 !important;
            margin: 0 0 18px !important;
            padding-bottom: 14px !important;
            border-bottom: 1px solid #1F1F24 !important;
        }
        .eco-public-cart-widget table.shop_table {
            border-collapse: collapse !important;
            margin: 0 !important;
            width: 100% !important;
        }
        .eco-public-cart-widget table.shop_table thead th {
            color: #71717A !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.06em !important;
            border-bottom: 1px solid #222228 !important;
            padding: 0 10px 14px !important;
            background: transparent !important;
        }
        .eco-public-cart-widget table.shop_table tbody td {
            padding: 16px 10px !important;
            border-bottom: 1px solid #1A1A20 !important;
            vertical-align: middle !important;
            background: transparent !important;
            color: #E4E4E7 !important;
        }
        .eco-public-cart-widget td.product-thumbnail img {
            width: 60px !important;
            height: 60px !important;
            object-fit: contain !important;
            background: #000000 !important;
            border: 1px solid #222228 !important;
            border-radius: 8px !important;
            padding: 4px !important;
        }
        .eco-public-cart-widget td.product-name a {
            color: #FFFFFF !important;
            font-weight: 500 !important;
            font-size: 14.5px !important;
            text-decoration: none !important;
        }
        .eco-public-cart-widget td.product-name a:hover {
            color: #B6E925 !important;
        }
        .eco-public-cart-widget td.product-name dl.variation {
            margin: 6px 0 0 !important;
            font-size: 12.5px !important;
            color: #A1A1AA !important;
        }
        .eco-public-cart-widget td.product-quantity input.qty {
            background: #141418 !important;
            border: 1px solid #2E2E36 !important;
            border-radius: 6px !important;
            color: #FFFFFF !important;
            width: 64px !important;
            height: 38px !important;
            text-align: center !important;
            font-weight: 600 !important;
            padding: 0 6px !important;
        }
        .eco-public-cart-widget td.product-remove a.remove {
            color: #71717A !important;
            font-size: 18px !important;
            width: 28px !important;
            height: 28px !important;
            line-height: 26px !important;
            border-radius: 6px !important;
            border: 1px solid #27272E !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
            transition: all 0.2s ease !important;
        }
        .eco-public-cart-widget td.product-remove a.remove:hover {
            color: #FFFFFF !important;
            border-color: #EF4444 !important;
            background: rgba(239, 68, 68, 0.14) !important;
        }
        /* Fix Subtotal & Total rows in Cart Totals */
        .eco-public-cart-widget .cart_totals table.shop_table tr {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 12px !important;
            padding: 12px 0 !important;
            border-bottom: 1px solid #1C1C22 !important;
        }
        .eco-public-cart-widget .cart_totals table.shop_table tr.woocommerce-shipping-totals {
            flex-direction: column !important;
            align-items: stretch !important;
        }
        .eco-public-cart-widget .cart_totals table.shop_table th {
            display: block !important;
            padding: 0 !important;
            border: 0 !important;
            color: #A1A1AA !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            text-align: left !important;
        }
        .eco-public-cart-widget .cart_totals table.shop_table td {
            padding: 0 !important;
            border: 0 !important;
            color: #FFFFFF !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            text-align: right !important;
        }
        .eco-public-cart-widget .cart_totals table.shop_table td::before {
            display: none !important;
        }
        .eco-public-cart-widget .cart_totals tr.woocommerce-shipping-totals td {
            text-align: left !important;
            width: 100% !important;
        }
        .eco-public-cart-widget ul#shipping_method {
            list-style: none !important;
            margin: 6px 0 0 !important;
            padding: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 10px !important;
        }
        .eco-public-cart-widget ul#shipping_method li {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            color: #E4E4E7 !important;
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        .eco-public-cart-widget ul#shipping_method li label {
            color: #E4E4E7 !important;
            cursor: pointer !important;
        }
        .eco-public-cart-widget ul#shipping_method input[type="radio"] {
            accent-color: #B6E925 !important;
            width: 16px !important;
            height: 16px !important;
        }
        .eco-public-cart-widget .cart_totals tr.order-total {
            border-bottom: 0 !important;
            padding: 18px 0 14px !important;
        }
        .eco-public-cart-widget .cart_totals tr.order-total th {
            color: #FFFFFF !important;
            font-size: 16px !important;
            font-weight: 600 !important;
        }
        .eco-public-cart-widget .cart_totals tr.order-total td,
        .eco-public-cart-widget .cart_totals tr.order-total td strong,
        .eco-public-cart-widget .cart_totals tr.order-total .woocommerce-Price-amount {
            color: #B6E925 !important;
            font-size: 22px !important;
            font-weight: 700 !important;
        }
        /* Cart Buttons (Coupon + Checkout CTA + Empty Cart CTA — Zero Underline!) */
        .eco-public-cart-widget .e-coupon-box .coupon {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 12px !important;
            align-items: center !important;
        }
        .eco-public-cart-widget input#coupon_code {
            flex: 1 1 200px !important;
            background: #141418 !important;
            border: 1px solid #2E2E36 !important;
            border-radius: 8px !important;
            color: #FFFFFF !important;
            height: 44px !important;
            padding: 0 14px !important;
            font-size: 14px !important;
        }
        .eco-public-cart-widget button[name="apply_coupon"] {
            height: 44px !important;
            padding: 0 22px !important;
            background: #141418 !important;
            border: 1px solid #3A3A44 !important;
            border-radius: 8px !important;
            color: #FFFFFF !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
        }
        .eco-public-cart-widget button[name="apply_coupon"]:hover {
            background: #B6E925 !important;
            border-color: #B6E925 !important;
            color: #000000 !important;
        }
        .eco-public-cart-widget a.checkout-button,
        .eco-empty-cart-btn .elementor-button {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
            background: #B6E925 !important;
            border: 1px solid #B6E925 !important;
            border-radius: 8px !important;
            color: #000000 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 15px !important;
            font-weight: 700 !important;
            padding: 14px 24px !important;
            text-decoration: none !important;
            box-sizing: border-box !important;
            transition: background-color 0.2s ease !important;
        }
        .eco-public-cart-widget a.checkout-button:hover,
        .eco-empty-cart-btn .elementor-button:hover {
            background: #C7F73E !important;
            border-color: #C7F73E !important;
            color: #000000 !important;
        }
        .eco-empty-cart-btn .elementor-button {
            width: auto !important;
            padding: 13px 32px !important;
        }
        /* Mobile Cart Responsive Polish */
        @media (max-width: 767px) {
            .eco-public-cart-widget .e-shop-table,
            .eco-public-cart-widget .e-cart-totals,
            .eco-public-cart-widget .e-coupon-box {
                padding: 18px 16px !important;
            }
            .eco-public-cart-widget table.shop_table_responsive tbody tr.cart_item {
                display: block !important;
                border-bottom: 1px solid #222228 !important;
                padding: 14px 0 !important;
            }
            .eco-public-cart-widget table.shop_table_responsive tbody tr.cart_item td {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                padding: 7px 0 !important;
                border: 0 !important;
                text-align: right !important;
            }
            .eco-public-cart-widget table.shop_table_responsive tbody tr.cart_item td::before {
                color: #71717A !important;
                font-size: 12.5px !important;
                font-weight: 500 !important;
            }
        }

        /* Checkout Minimalist Cleanup (Public only — removes old blue borders/labels) */
        body.woocommerce-checkout:not(.taller-sabway) .e-checkout__column .e-checkout__order_review,
        body.woocommerce-checkout:not(.taller-sabway) .e-checkout__column .woocommerce-billing-fields,
        body.woocommerce-checkout:not(.taller-sabway) .e-checkout__column .e-coupon-box,
        body.woocommerce-checkout:not(.taller-sabway) .woocommerce-checkout-payment,
        body.woocommerce-checkout:not(.taller-sabway) .e-woocommerce-checkout-n {
            border-color: #1F1F24 !important;
        }
        body.woocommerce-checkout:not(.taller-sabway) .woocommerce-checkout-review-order-table th,
        body.woocommerce-checkout:not(.taller-sabway) .woocommerce-checkout-review-order-table tr.order-total th,
        body.woocommerce-checkout:not(.taller-sabway) .woocommerce-checkout-review-order-table tr.cart-subtotal td {
            color: #FFFFFF !important;
        }
        body.woocommerce-checkout:not(.taller-sabway) .woocommerce-checkout-review-order-table tr.order-total td strong {
            color: #B6E925 !important;
        }
        body.woocommerce-checkout:not(.taller-sabway) input.input-text,
        body.woocommerce-checkout:not(.taller-sabway) textarea.input-text {
            background-color: #141418 !important;
            border: 1px solid #2E2E36 !important;
            border-radius: 8px !important;
            color: #FFFFFF !important;
        }
    </style>
    <?php
}, 1005);
/* ECOLITIO_CARDS_PDP_CART_END */

/* ECOLITIO_CARDS_PDP_CART_POLISH_START */
add_action('wp_footer', function () {
    ?>
    <script>
    (function() {
        // Ensure 'Shipment' label in Cart & Checkout displays in Spanish ('Envío') even after WC AJAX refresh
        function fixShipmentLabels() {
            document.querySelectorAll('.woocommerce-shipping-totals th, .woocommerce-shipping-totals td').forEach(function(el) {
                if (el.tagName === 'TH' && el.textContent.trim().toLowerCase() === 'shipment') {
                    el.textContent = 'Envío';
                }
                if (el.getAttribute('data-title') && el.getAttribute('data-title').trim().toLowerCase() === 'shipment') {
                    el.setAttribute('data-title', 'Envío');
                }
            });
        }
        fixShipmentLabels();
        if (window.jQuery) {
            jQuery(document.body).on('updated_cart_totals updated_checkout updated_wc_div', fixShipmentLabels);
        }
        // Add clean 'Tu carrito' title inside Mini-Cart header bar opposite close button
        var mcMain = document.querySelector('.elementor-element-eco9cart .elementor-menu-cart__main');
        var mcClose = mcMain ? mcMain.querySelector('.elementor-menu-cart__close-button') : null;
        if (mcMain && mcClose && !mcMain.querySelector('.eco-mc-header-row')) {
            var hdr = document.createElement('div');
            hdr.className = 'eco-mc-header-row';
            var title = document.createElement('span');
            title.className = 'eco-mc-title';
            title.textContent = 'Tu carrito';
            mcClose.parentNode.insertBefore(hdr, mcClose);
            hdr.appendChild(title);
            hdr.appendChild(mcClose);
        }
    })();
    </script>
    <?php
}, 105);

add_action('wp_head', function () {
    ?>
    <style id="ecolitio-cards-pdp-cart-polish">
        /* 1. Product Card (2484): Balanced, Refined Price Typography on Desktop & 2-Col Mobile */
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price span,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price .woocommerce-Price-amount,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price bdi {
            font-size: 18px !important;
            line-height: 1.25 !important;
            font-weight: 600 !important;
            text-decoration: none !important;
        }
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price del,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price del span,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price del .woocommerce-Price-amount,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price del bdi {
            font-size: 13px !important;
            font-weight: 400 !important;
            color: #71717A !important;
            text-decoration: line-through !important;
        }
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price ins,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price ins span,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price ins .woocommerce-Price-amount,
        .elementor-2484 .elementor-element.elementor-element-eco9prc .price ins bdi {
            color: #B6E925 !important;
            font-weight: 700 !important;
            text-decoration: none !important;
        }
        @media (max-width: 767px) {
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price span,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price .woocommerce-Price-amount,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price bdi {
                font-size: 14px !important;
                line-height: 1.3 !important;
            }
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price del,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price del span,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price del .woocommerce-Price-amount,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price del bdi {
                font-size: 11.5px !important;
            }
        }

        /* 2. Single Product (2553): Full-Width Stacked 'Amperios' Row (Targets custom <div class="variations">!) */
        .elementor-2553 .variations,
        .elementor-2553 .variations > div {
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 0 10px 0 !important;
            gap: 6px !important;
        }
        .elementor-2553 .variations .label,
        .elementor-2553 .variations .value {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            border: 0 !important;
            background: transparent !important;
            text-align: left !important;
        }
        .elementor-2553 .variations .value select {
            width: 100% !important;
            max-width: 100% !important;
            min-width: 100% !important;
            display: block !important;
            margin: 0 !important;
        }
        .elementor-2553 .variations .label label {
            display: block !important;
            color: #D4D4D8 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            margin: 0 !important;
        }

        /* 3. Mini-Cart Drawer: Always Above WhatsApp + Clean 'Tu carrito' Header Row */
        .elementor-2540 .eco-public-header-bar {
            z-index: 120 !important;
        }
        body:has(.elementor-menu-cart--shown) .elementor-element-aeb79ac {
            opacity: 0 !important;
            pointer-events: none !important;
            transition: opacity 0.15s ease !important;
        }
        .eco-mc-header-row {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            margin-bottom: 16px !important;
            flex-shrink: 0 !important;
        }
        .eco-mc-title {
            color: #FFFFFF !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 17px !important;
            font-weight: 600 !important;
            letter-spacing: -0.01em !important;
        }
        .eco-mc-header-row .elementor-menu-cart__close-button {
            margin: 0 !important;
        }
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons a,
        .elementor-2540 .elementor-element-eco9cart .elementor-menu-cart__footer-buttons a * {
            text-decoration: none !important;
        }

        /* 4. Cart Page (2115 Public) & Empty Cart (3101): High-Specificity Override */
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .e-cart__container {
            align-items: start !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .e-cart-totals {
            height: auto !important;
            align-self: start !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 td.product-name a {
            color: #FFFFFF !important;
            text-decoration: none !important;
            font-weight: 500 !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 td.product-name a:hover {
            color: #B6E925 !important;
        }
        /* Make Remove 'x' icon unmistakably visible and crisp in Cart table */
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 td.product-remove {
            width: 38px !important;
            padding-right: 4px !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 td.product-remove a.remove {
            position: relative !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 28px !important;
            height: 28px !important;
            border: 1px solid #2C2C34 !important;
            border-radius: 6px !important;
            background: #141418 !important;
            color: transparent !important;
            font-size: 0 !important;
            text-indent: 0 !important;
            overflow: hidden !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 td.product-remove a.remove::before {
            content: "\00d7" !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 18px !important;
            font-weight: 400 !important;
            line-height: 1 !important;
            color: #A1A1AA !important;
            display: block !important;
            margin: 0 !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 td.product-remove a.remove:hover {
            border-color: #EF4444 !important;
            background: rgba(239, 68, 68, 0.14) !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 td.product-remove a.remove:hover::before {
            color: #FFFFFF !important;
        }
        /* Fix Subtotal & Total visible labels on the left of amounts in Cart Totals! */
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .cart_totals table.shop_table tr.cart-subtotal,
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .cart_totals table.shop_table tr.order-total {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            width: 100% !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .cart_totals table.shop_table tr.cart-subtotal th,
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .cart_totals table.shop_table tr.order-total th {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: static !important;
            width: auto !important;
            height: auto !important;
            clip: auto !important;
            color: #A1A1AA !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            padding: 0 !important;
            border: 0 !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .cart_totals table.shop_table tr.order-total th {
            color: #FFFFFF !important;
            font-size: 16px !important;
            font-weight: 600 !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .cart_totals table.shop_table tr.cart-subtotal td::before,
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .cart_totals table.shop_table tr.order-total td::before {
            display: none !important;
            content: none !important;
        }
        /* Clean Shipping Radio Labels & Coupon Button (no leftover blue border or lime radio text!) */
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 ul#shipping_method li label {
            color: #E4E4E7 !important;
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 ul#shipping_method li label .woocommerce-Price-amount {
            color: #FFFFFF !important;
            font-weight: 600 !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 button[name="apply_coupon"],
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .e-coupon-box button.button {
            background: #141418 !important;
            border: 1px solid #3A3A44 !important;
            border-radius: 8px !important;
            color: #FFFFFF !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            padding: 0 22px !important;
            height: 44px !important;
        }
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 button[name="apply_coupon"]:hover,
        .elementor-2115 .elementor-element.elementor-element-a77ceb9 .e-coupon-box button.button:hover {
            background: #B6E925 !important;
            border-color: #B6E925 !important;
            color: #000000 !important;
        }
        /* Remove stubborn Storefront underline on Empty Cart & Cart Checkout buttons */
        .elementor-3101 a.elementor-button,
        .elementor-3101 a.elementor-button *,
        .elementor-2115 a.checkout-button,
        .elementor-2115 a.checkout-button * {
            text-decoration: none !important;
        }

        /* 5. Checkout Clean Hairline Borders (Removes leftover blue border on Billing card!) */
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .e-checkout__column .e-checkout__order_review,
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .e-checkout__column .woocommerce-billing-fields,
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .e-checkout__column .e-coupon-box,
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .e-checkout__column .e-woocommerce-checkout-n,
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .e-checkout-secondary-column > div,
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .e-checkout__column-start > div,
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .e-checkout__column-end > div,
        body.woocommerce-checkout:not(.taller-sabway) .elementor-widget-woocommerce-checkout-page .woocommerce-billing-fields__field-wrapper {
            border-color: #1F1F24 !important;
        }

        /* 6. Eliminate Storefront Default Purple (#7F54B3) Focus Square on Clicks/Taps!
              - Mouse click / touch tap -> ZERO focus box
              - Keyboard Tab (:focus-visible) -> Subtle brand lime (#B6E925) outline for accessibility */
        body.ecolitio-theme a,
        body.ecolitio-theme button,
        body.ecolitio-theme input,
        body.ecolitio-theme select,
        body.ecolitio-theme textarea,
        body.ecolitio-theme [tabindex] {
            -webkit-tap-highlight-color: transparent !important;
        }
        body.ecolitio-theme a:focus,
        body.ecolitio-theme area:focus,
        body.ecolitio-theme button:focus,
        body.ecolitio-theme input:focus,
        body.ecolitio-theme select:focus,
        body.ecolitio-theme textarea:focus,
        body.ecolitio-theme [tabindex]:focus,
        body.ecolitio-theme .button:focus,
        body.ecolitio-theme .elementor-button:focus,
        body.ecolitio-theme .elementor-menu-cart__toggle_button:focus,
        body.ecolitio-theme .elementor-item:focus,
        body.ecolitio-theme a:active,
        body.ecolitio-theme button:active {
            outline: none !important;
            outline-color: transparent !important;
        }
        body.ecolitio-theme a:focus-visible,
        body.ecolitio-theme button:focus-visible,
        body.ecolitio-theme [tabindex]:focus-visible,
        body.ecolitio-theme .elementor-button:focus-visible,
        body.ecolitio-theme .elementor-menu-cart__toggle_button:focus-visible {
            outline: 1.5px solid rgba(182, 233, 37, 0.85) !important;
            outline-offset: 2px !important;
        }
        body.ecolitio-theme input:focus-visible,
        body.ecolitio-theme select:focus-visible,
        body.ecolitio-theme textarea:focus-visible {
            outline: none !important;
        }
    </style>
    <?php
}, 1010);
/* ECOLITIO_CARDS_PDP_CART_POLISH_END */

/* ECOLITIO_BATERIAS_PREMIUM_START */
/**
 * EcoLitio Premium Batteries Experience:
 * 1. Large Featured Batteries Card on Home (2197)
 * 2. Architectural Voltage Selector & Upgraded Cards on /categoria-producto/baterias/ (Public Only)
 * 3. Interactive Visual Amperage + Accessories Configurator inside Standard Battery Pages (24V–60V)
 * Preserves all B2B taller roles (taller_sabway, taller_del_patinete, taller_ecolife) 100% untouched.
 */

// Helper: check if current user is public (NOT a B2B taller role)
function ecolitio_is_public_shopper() {
    if (!is_user_logged_in()) return true;
    $u = wp_get_current_user();
    if (!$u || empty($u->roles)) return true;
    $b2b = array('taller_sabway', 'taller_del_patinete', 'taller_ecolife');
    foreach ($b2b as $role) {
        if (in_array($role, (array) $u->roles, true)) return false;
    }
    return true;
}

// 1. Order /categoria-producto/baterias/ cleanly ascending: 24V -> 36V -> 48V -> 52V -> 60V -> Batería a medida (Public Only)
add_filter('posts_orderby', function ($orderby, $query) {
    if (is_admin() || !ecolitio_is_public_shopper()) return $orderby;
    if (is_product_category('baterias') && $query->get('post_type') === 'product') {
        global $wpdb;
        return "FIELD({$wpdb->posts}.ID, 2317, 2329, 2340, 2351, 2362, 4616) ASC, {$wpdb->posts}.menu_order ASC";
    }
    return $orderby;
}, 25, 2);

// 2. Add clean body class on the 5 public standard battery pages & baterias archive
add_filter('body_class', function ($classes) {
    if (ecolitio_is_public_shopper()) {
        $std_bats = array(2317, 2329, 2340, 2351, 2362);
        if (is_product() && in_array((int) get_queried_object_id(), $std_bats, true)) {
            $classes[] = 'eco-std-battery-pdp';
        }
        if (is_product_category('baterias')) {
            $classes[] = 'eco-baterias-archive';
        }
    }
    return $classes;
}, 25);

// 3. Progressive Enhancement JS:
//    A) /categoria-producto/baterias/ -> Architectural Hero, Interactive Voltage Filter & Card Voltage Tags/Specs
//    B) Standard Battery PDP (24V–60V) -> Voltage Switcher, Interactive Capacity Grid Cards (with exact prices/discounts),
//       Visual Bolsa & Cable Option Cards, Live Total Summary Bar & Media Spec Strip
add_action('wp_footer', function () {
    if (!ecolitio_is_public_shopper()) return;
    $is_bat_archive = is_product_category('baterias');
    $std_bats = array(
        2317 => array('volt' => '24V', 'url' => home_url('/producto/bateria-de-litio-24v/')),
        2329 => array('volt' => '36V', 'url' => home_url('/producto/bateria-de-litio-36v/')),
        2340 => array('volt' => '48V', 'url' => home_url('/producto/bateria-de-litio-48v/')),
        2351 => array('volt' => '52V', 'url' => home_url('/producto/bateria-de-litio-52v/')),
        2362 => array('volt' => '60V', 'url' => home_url('/producto/bateria-de-litio-60v/')),
    );
    $cur_pid = is_product() ? (int) get_queried_object_id() : 0;
    $is_std_pdp = isset($std_bats[$cur_pid]);

    if (!$is_bat_archive && !$is_std_pdp) return;
    ?>
    <script>
    (function() {
        var IS_BAT_ARCHIVE = <?php echo $is_bat_archive ? 'true' : 'false'; ?>;
        var IS_STD_PDP = <?php echo $is_std_pdp ? 'true' : 'false'; ?>;
        var CUR_PID = <?php echo (int) $cur_pid; ?>;
        var STD_BATS = <?php echo wp_json_encode($std_bats); ?>;

        function fmtEUR(num) {
            if (isNaN(num)) return '';
            return '€' + num.toFixed(2).replace('.', ',');
        }

        /* =====================================================================
           A) /categoria-producto/baterias/ — SELECTOR DE BATERÍAS PREMIUM
           ===================================================================== */
        if (IS_BAT_ARCHIVE) {
            var archiveWrap = document.querySelector('.elementor-2481 .elementor-element-57e07be > .e-con-inner') ||
                              document.querySelector('.elementor-2481 .elementor-element-57e07be');
            var titleWidget = document.querySelector('.elementor-2481 .elementor-element-3076e35');
            var loopGrid = document.querySelector('.elementor-2481 .elementor-element-9f02267');

            if (archiveWrap && loopGrid && !document.querySelector('.eco-bat-arch-header')) {
                if (titleWidget) titleWidget.style.display = 'none';

                // Architectural Header + Voltage Quick-Filter Bar
                var hdr = document.createElement('div');
                hdr.className = 'eco-bat-arch-header';
                hdr.innerHTML =
                    '<div class="eco-bat-arch-header__top">' +
                        '<div>' +
                            '<p class="eco-bat-arch-kicker">CATÁLOGO DE BATERÍAS</p>' +
                            '<h1 class="eco-bat-arch-title">Baterías de litio</h1>' +
                            '<p class="eco-bat-arch-lead">Packs ensamblados en España con celdas originales LG 21700 y BMS Daly inteligente. Selecciona tu voltaje o diseña una batería a medida.</p>' +
                        '</div>' +
                        '<a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-bat-arch-custom-cta">Configurar a medida &rarr;</a>' +
                    '</div>' +
                    '<div class="eco-bat-arch-specs">' +
                        '<div><strong>Celdas LG 21700</strong><span>Alta densidad y entrega estable</span></div>' +
                        '<div><strong>BMS Daly inteligente</strong><span>Balanceo y protección térmica</span></div>' +
                        '<div><strong>4,8 Ah hasta 38,4 Ah</strong><span>Bolsa protectora y cableado opcional</span></div>' +
                    '</div>' +
                    '<div class="eco-bat-filter-bar" role="tablist" aria-label="Filtrar por voltaje">' +
                        '<button type="button" class="eco-bat-filter-btn is-active" data-volt="ALL">Todas</button>' +
                        '<button type="button" class="eco-bat-filter-btn" data-volt="24V">24V</button>' +
                        '<button type="button" class="eco-bat-filter-btn" data-volt="36V">36V</button>' +
                        '<button type="button" class="eco-bat-filter-btn" data-volt="48V">48V</button>' +
                        '<button type="button" class="eco-bat-filter-btn" data-volt="52V">52V</button>' +
                        '<button type="button" class="eco-bat-filter-btn" data-volt="60V">60V</button>' +
                        '<button type="button" class="eco-bat-filter-btn" data-volt="MEDIDA">A medida</button>' +
                    '</div>';

                loopGrid.parentNode.insertBefore(hdr, loopGrid);

                // Enhance each battery card with crisp Voltage Badge + Micro-Spec Line & ascending order (24V->60V->A medida)
                var items = loopGrid.querySelectorAll('.e-loop-item');
                items.forEach(function(item) {
                    var titleEl = item.querySelector('.elementor-element-b8c190b .elementor-heading-title');
                    var titleTxt = titleEl ? titleEl.textContent.trim() : '';
                    var voltMatch = titleTxt.match(/\b(12|24|36|48|52|60|72)\s*V\b/i);
                    var isCustom = /medida/i.test(titleTxt) || item.classList.contains('post-4616');
                    var voltTag = isCustom ? 'A MEDIDA' : (voltMatch ? voltMatch[1] + 'V' : '');
                    item.dataset.ecoVolt = isCustom ? 'MEDIDA' : (voltMatch ? voltMatch[1] + 'V' : 'OTHER');

                    var card = item.querySelector('.elementor-element-66b5993');
                    if (card && voltTag && !card.querySelector('.eco-card-volt-badge')) {
                        var badge = document.createElement('span');
                        badge.className = 'eco-card-volt-badge' + (isCustom ? ' is-custom' : '');
                        badge.textContent = voltTag;
                        card.appendChild(badge);
                        if (isCustom) card.classList.add('eco-card-is-custom');
                    }

                    var priceEl = item.querySelector('.elementor-element-eco9prc, .eco-card-price, .elementor-widget-woocommerce-product-price');
                    if (priceEl && priceEl.parentNode && !item.querySelector('.eco-card-micro-spec')) {
                        var spec = document.createElement('p');
                        spec.className = 'eco-card-micro-spec';
                        spec.textContent = isCustom
                            ? '12V – 72V · Medidas y conectores a medida'
                            : '4,8Ah – 38,4Ah · Celdas LG 21700 · BMS Daly';
                        priceEl.parentNode.insertBefore(spec, priceEl);
                    }
                });

                // Reorder cards cleanly: 24V -> 36V -> 48V -> 52V -> 60V -> A medida
                var orderRank = { '24V': 1, '36V': 2, '48V': 3, '52V': 4, '60V': 5, 'MEDIDA': 6 };
                var loopContainer = loopGrid.querySelector('.elementor-loop-container');
                if (loopContainer && items.length > 1) {
                    Array.from(items)
                        .sort(function(a, b) {
                            return (orderRank[a.dataset.ecoVolt] || 99) - (orderRank[b.dataset.ecoVolt] || 99);
                        })
                        .forEach(function(el) {
                            loopContainer.appendChild(el);
                        });
                }

                // Wire up Voltage Quick Filter
                hdr.querySelectorAll('.eco-bat-filter-btn').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        var target = btn.dataset.volt;
                        hdr.querySelectorAll('.eco-bat-filter-btn').forEach(function(b) {
                            b.classList.toggle('is-active', b === btn);
                        });
                        items.forEach(function(item) {
                            var match = (target === 'ALL') || (item.dataset.ecoVolt === target);
                            item.style.display = match ? '' : 'none';
                        });
                    });
                });

                // Minimalist Bottom Help Banner
                if (!document.querySelector('.eco-bat-arch-footer-cta')) {
                    var foot = document.createElement('div');
                    foot.className = 'eco-bat-arch-footer-cta';
                    foot.innerHTML =
                        '<div class="eco-bat-arch-footer-cta__copy">' +
                            '<h3>¿Necesitas dimensiones exactas o un voltaje especial?</h3>' +
                            '<p>Fabricamos tu pack desde 12V hasta 72V adaptado al hueco y conectores de tu vehículo, o reparamos tu batería actual con diagnóstico gratuito.</p>' +
                        '</div>' +
                        '<div class="eco-bat-arch-footer-cta__actions">' +
                            '<a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-min-btn eco-min-btn--primary">Configurar a medida</a>' +
                            '<a href="<?php echo esc_url(home_url('/producto/reparaciones/')); ?>" class="eco-min-btn eco-min-btn--outline">Reparar batería</a>' +
                        '</div>';
                    loopGrid.parentNode.appendChild(foot);
                }
            }
        }

        /* =====================================================================
           B) STANDARD BATTERY PDP ('ELEGIR OPCIONES') — PREMIUM CONFIGURATOR V2
           ===================================================================== */
        if (IS_STD_PDP) {
            var curVolt = STD_BATS[CUR_PID] ? STD_BATS[CUR_PID].volt : '';
            var curVoltNum = parseInt(curVolt, 10) || 48;
            var VOLT_SPECS = {
                24: { series: 7,  maxV: '29,4 V', nomV: '25,2 V' },
                36: { series: 10, maxV: '42,0 V', nomV: '36,0 V' },
                48: { series: 13, maxV: '54,6 V', nomV: '48,0 V' },
                52: { series: 14, maxV: '58,8 V', nomV: '52,0 V' },
                60: { series: 16, maxV: '67,2 V', nomV: '60,0 V' }
            };
            var vSpec = VOLT_SPECS[curVoltNum] || { series: 13, maxV: '54,6 V', nomV: curVolt };

            function fmtAmpLabel(raw) {
                var s = String(raw || '').trim();
                var m = s.match(/^([\d.,]+)\s*ah$/i);
                if (m) return m[1].replace('.', ',') + ' Ah';
                return s;
            }

            function parseAhNum(raw) {
                var m = String(raw || '').match(/([\d.,]+)/);
                if (!m) return 0;
                return parseFloat(m[1].replace(',', '.')) || 0;
            }

            function fmtAddonLabel(raw, isBolsa, isCable, isNone) {
                if (isNone) {
                    return isBolsa ? 'Sin bolsa' : (isCable ? 'Sin cable' : 'Ninguna');
                }
                var s = String(raw || '').trim();
                if (isBolsa) {
                    var mb = s.match(/^(\d+(?:[.,]\d+)?)\s*(?:lt|l|litros?)$/i);
                    if (mb) return 'Bolsa ' + mb[1] + ' L';
                    if (!/^bolsa\b/i.test(s)) return 'Bolsa ' + s.replace(/\blt\b/i, 'L');
                }
                return s;
            }

            function computeTelemetry(ahVal) {
                var ah = parseAhNum(ahVal);
                if (!ah) {
                    return {
                        matrix: vSpec.series + 'S · LG 21700',
                        cells: 'Celdas Grado EV',
                        energy: curVolt + ' nominal',
                        charge: 'Carga máx. ' + vSpec.maxV
                    };
                }
                var pGroups = Math.max(1, Math.round(ah / 4.8));
                var totalCells = vSpec.series * pGroups;
                var wh = Math.round(curVoltNum * ah);
                return {
                    matrix: vSpec.series + 'S' + pGroups + 'P',
                    cells: totalCells + ' celdas LG 21700',
                    energy: wh + ' Wh',
                    charge: 'Carga máx. ' + vSpec.maxV
                };
            }

            // 1. Live Engineering Telemetry Strip below product image in right showcase card
            var mediaCard = document.querySelector('.elementor-2553 .eco-pdp-media-card');
            var galleryWidget = mediaCard ? mediaCard.querySelector('.elementor-element-69deb91') : null;
            var mediaSpecEls = [];
            if (mediaCard && galleryWidget && !mediaCard.querySelector('.eco-pdp-media-specs')) {
                var mSpecs = document.createElement('div');
                mSpecs.className = 'eco-pdp-media-specs';
                mSpecs.innerHTML =
                    '<div class="eco-ms-item"><span class="eco-ms-k">Matriz pack</span><strong class="eco-ms-matrix">' + vSpec.series + 'S1P</strong><span class="eco-ms-cells">' + vSpec.series + ' celdas LG 21700</span></div>' +
                    '<div class="eco-ms-item"><span class="eco-ms-k">Energía útil</span><strong class="eco-ms-energy">—</strong><span class="eco-ms-charge">Carga máx. ' + vSpec.maxV + '</span></div>' +
                    '<div class="eco-ms-item"><span class="eco-ms-k">Gestión</span><strong>BMS Daly</strong><span>Balanceo y protección</span></div>' +
                    '<div class="eco-ms-item"><span class="eco-ms-k">Fabricación</span><strong>España</strong><span>Ensamblaje EcoLitio</span></div>';
                galleryWidget.insertAdjacentElement('afterend', mSpecs);
                mediaSpecEls.push(mSpecs);
            }

            function updateMediaTelemetry(ahVal) {
                var tel = computeTelemetry(ahVal);
                mediaSpecEls.forEach(function(el) {
                    var mx = el.querySelector('.eco-ms-matrix');
                    var cl = el.querySelector('.eco-ms-cells');
                    var en = el.querySelector('.eco-ms-energy');
                    var ch = el.querySelector('.eco-ms-charge');
                    if (mx) mx.textContent = tel.matrix;
                    if (cl) cl.textContent = tel.cells;
                    if (en) en.textContent = tel.energy;
                    if (ch) ch.textContent = tel.charge;
                });
            }

            // 2. Hide broken/empty related-products section if fewer than 2 visible items render
            (function cleanBrokenRelated() {
                document.querySelectorAll('.elementor-2553 .elementor-widget-woocommerce-product-related, .elementor-2553 .related.products').forEach(function(rel) {
                    var cards = rel.querySelectorAll('li.product, .e-loop-item');
                    var visibleCards = Array.from(cards).filter(function(c) {
                        var r = c.getBoundingClientRect();
                        return r.width > 20 && r.height > 20;
                    });
                    if (cards.length < 2 || visibleCards.length < 2) {
                        var sec = rel.closest('.e-con-boxed, .e-con-full, .elementor-section') || rel;
                        if (sec && !sec.querySelector('.eco-pdp-root') && !sec.querySelector('form.variations_form')) {
                            sec.style.display = 'none';
                        } else {
                            rel.style.display = 'none';
                        }
                    }
                });
            })();

            // 3. Enhance each variations_form independently (Desktop + Mobile instances in 2553)
            document.querySelectorAll('.elementor-2553 form.variations_form').forEach(function(form) {
                if (form.dataset.ecoEnhanced === '1') return;
                form.dataset.ecoEnhanced = '1';

                var rawVars = [];
                try {
                    rawVars = JSON.parse(form.getAttribute('data-product_variations') || '[]');
                } catch (e) {}

                var ampSelect = form.querySelector('select[name="attribute_amperios"]');
                if (!ampSelect) return;

                var varMap = {};
                rawVars.forEach(function(v) {
                    var key = v.attributes && v.attributes.attribute_amperios ? v.attributes.attribute_amperios : '';
                    if (key) varMap[key] = v;
                });

                // A) Voltage Quick-Switcher Strip right above Amperios
                var voltNav = document.createElement('div');
                voltNav.className = 'eco-cfg-block';
                var voltLinksHtml = Object.keys(STD_BATS).map(function(idStr) {
                    var info = STD_BATS[idStr];
                    var active = (parseInt(idStr, 10) === CUR_PID);
                    return '<a href="' + info.url + '" class="eco-cfg-volt-pill' + (active ? ' is-active' : '') + '">' + info.volt + '</a>';
                }).join('') + '<a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-cfg-volt-pill eco-cfg-volt-pill--custom">A medida &rarr;</a>';
                voltNav.innerHTML =
                    '<div class="eco-cfg-label-row"><span class="eco-cfg-label">1. Voltaje nominal</span><span class="eco-cfg-sub">' + curVolt + ' seleccionado</span></div>' +
                    '<div class="eco-cfg-volt-row">' + voltLinksHtml + '</div>';

                var variationsWrap = form.querySelector('.variations');
                if (variationsWrap) {
                    variationsWrap.parentNode.insertBefore(voltNav, variationsWrap);
                }

                // B) Visual Interactive Capacity (Amperios) Grid synced 2-way with real <select>
                var capBlock = document.createElement('div');
                capBlock.className = 'eco-cfg-block eco-cfg-cap-block';
                capBlock.innerHTML =
                    '<div class="eco-cfg-label-row"><span class="eco-cfg-label">2. Capacidad (Amperios)</span><span class="eco-cfg-sub eco-cfg-cap-hint">Elige una capacidad</span></div>' +
                    '<div class="eco-cfg-cap-grid"></div>' +
                    '<div class="eco-cfg-telemetry" aria-live="polite"></div>';
                var capGrid = capBlock.querySelector('.eco-cfg-cap-grid');
                var capHint = capBlock.querySelector('.eco-cfg-cap-hint');
                var capTelemetry = capBlock.querySelector('.eco-cfg-telemetry');

                var capButtons = [];
                Array.from(ampSelect.options).forEach(function(opt) {
                    if (!opt.value) return;
                    var vInfo = varMap[opt.value];
                    var priceHtml = '';
                    if (vInfo) {
                        var pNow = parseFloat(vInfo.display_price);
                        var pReg = parseFloat(vInfo.display_regular_price);
                        if (!isNaN(pReg) && !isNaN(pNow) && pNow < pReg) {
                            priceHtml = '<span class="eco-cap-price-wrap"><del>' + fmtEUR(pReg) + '</del><ins>' + fmtEUR(pNow) + '</ins></span>';
                        } else if (!isNaN(pNow)) {
                            priceHtml = '<span class="eco-cap-price">' + fmtEUR(pNow) + '</span>';
                        }
                    }
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'eco-cfg-cap-btn';
                    btn.dataset.val = opt.value;
                    btn.innerHTML = '<span class="eco-cap-val">' + fmtAmpLabel(opt.textContent) + '</span>' + priceHtml;
                    btn.addEventListener('click', function() {
                        ampSelect.value = opt.value;
                        if (window.jQuery) {
                            jQuery(ampSelect).trigger('change');
                        } else {
                            ampSelect.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        syncUI();
                    });
                    capGrid.appendChild(btn);
                    capButtons.push(btn);
                });

                if (variationsWrap) {
                    variationsWrap.parentNode.insertBefore(capBlock, variationsWrap);
                    variationsWrap.classList.add('eco-sr-select-host');
                }

                // C) Visual Accessory Cards for Bolsa & Cable synced 2-way with real .wc-pao-addon-select
                var addonContainers = form.querySelectorAll('.wc-pao-addon-container');
                var addonSyncers = [];
                var stepNum = 3;
                addonContainers.forEach(function(ac) {
                    var sel = ac.querySelector('select.wc-pao-addon-select');
                    if (!sel) return;
                    var nameEl = ac.querySelector('.wc-pao-addon-name');
                    var rawName = nameEl ? nameEl.textContent.trim() : 'Opción';
                    var isBolsa = /bolsa/i.test(rawName);
                    var isCable = /cable/i.test(rawName);
                    var cleanTitle = isBolsa ? 'Bolsa protectora' : (isCable ? 'Cableado adicional' : rawName);

                    var block = document.createElement('div');
                    block.className = 'eco-cfg-block eco-cfg-addon-block';
                    block.innerHTML =
                        '<div class="eco-cfg-label-row"><span class="eco-cfg-label">' + stepNum + '. ' + cleanTitle + '</span><span class="eco-cfg-sub eco-cfg-addon-state">Opcional</span></div>' +
                        '<div class="eco-cfg-addon-grid"></div>';
                    stepNum++;
                    var grid = block.querySelector('.eco-cfg-addon-grid');
                    var stateEl = block.querySelector('.eco-cfg-addon-state');
                    var btns = [];

                    Array.from(sel.options).forEach(function(opt) {
                        var rawTxt = opt.textContent.trim();
                        var isNone = (opt.value === '' || rawTxt.toLowerCase() === 'none' || rawTxt.toLowerCase() === 'ninguna' || rawTxt.toLowerCase() === 'sin seleccionar');
                        var baseTxt = rawTxt;
                        var priceSub = '';
                        var mPrice = rawTxt.match(/\(\s*\+\s*([^)]+)\)/);
                        if (!isNone && mPrice) {
                            baseTxt = rawTxt.replace(mPrice[0], '').trim();
                            priceSub = '+' + mPrice[1].trim();
                        }
                        var labelMain = fmtAddonLabel(baseTxt, isBolsa, isCable, isNone);
                        var b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'eco-cfg-addon-btn';
                        b.dataset.val = opt.value;
                        b.dataset.cleanLabel = labelMain;
                        b.dataset.priceSub = priceSub;
                        b.innerHTML = '<span class="eco-addon-main">' + labelMain + '</span>' + (priceSub ? '<span class="eco-addon-fee">' + priceSub + '</span>' : '<span class="eco-addon-fee is-muted">Incluido</span>');
                        b.addEventListener('click', function() {
                            sel.value = opt.value;
                            if (window.jQuery) {
                                jQuery(sel).trigger('change');
                            } else {
                                sel.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                            syncUI();
                        });
                        grid.appendChild(b);
                        btns.push(b);
                    });

                    ac.parentNode.insertBefore(block, ac);
                    ac.classList.add('eco-sr-select-host');

                    addonSyncers.push({
                        sel: sel,
                        isBolsa: isBolsa,
                        isCable: isCable,
                        title: isBolsa ? 'Bolsa' : (isCable ? 'Cable' : rawName),
                        stateEl: stateEl,
                        btns: btns
                    });
                });

                // D) Live Configuration Summary Breakdown right above Add-to-Cart row
                var summaryEl = document.createElement('div');
                summaryEl.className = 'eco-cfg-summary';
                summaryEl.setAttribute('aria-live', 'polite');
                summaryEl.innerHTML =
                    '<div class="eco-cfg-summary__left">' +
                        '<strong class="eco-cfg-sum-main">Selecciona una capacidad</strong>' +
                        '<div class="eco-cfg-sum-extras">Celdas LG 21700 · BMS Daly inteligente</div>' +
                    '</div>' +
                    '<div class="eco-cfg-summary__right">' +
                        '<span class="eco-cfg-sum-tag">Total configurado</span>' +
                        '<strong class="eco-cfg-sum-price">—</strong>' +
                        '<span class="eco-cfg-sum-tax">IVA incluido</span>' +
                    '</div>';
                var atcWrap = form.querySelector('.woocommerce-variation-add-to-cart');
                if (atcWrap) {
                    atcWrap.parentNode.insertBefore(summaryEl, atcWrap);
                }

                // E) Tactile Quantity Stepper (- 1 +) flush with dynamic CTA
                var qtyBox = form.querySelector('.quantity');
                var qtyInput = qtyBox ? qtyBox.querySelector('input.qty') : form.querySelector('input.qty');
                if (qtyBox && qtyInput && qtyBox.dataset.ecoQtyStepped !== '1') {
                    qtyBox.dataset.ecoQtyStepped = '1';
                    qtyBox.classList.add('eco-cfg-qty');

                    var minusBtn = document.createElement('button');
                    minusBtn.type = 'button';
                    minusBtn.className = 'eco-cfg-qty__btn';
                    minusBtn.textContent = '−';
                    minusBtn.setAttribute('aria-label', 'Disminuir cantidad');

                    var plusBtn = document.createElement('button');
                    plusBtn.type = 'button';
                    plusBtn.className = 'eco-cfg-qty__btn';
                    plusBtn.textContent = '+';
                    plusBtn.setAttribute('aria-label', 'Aumentar cantidad');

                    qtyBox.insertBefore(minusBtn, qtyInput);
                    qtyBox.appendChild(plusBtn);

                    function stepQty(delta) {
                        var cur = parseInt(qtyInput.value, 10) || 1;
                        var min = parseInt(qtyInput.min, 10) || 1;
                        var max = qtyInput.max ? parseInt(qtyInput.max, 10) : 99;
                        var next = Math.max(min, Math.min(isFinite(max) ? max : 99, cur + delta));
                        if (next === cur) return;
                        qtyInput.value = String(next);
                        qtyInput.dispatchEvent(new Event('input', { bubbles: true }));
                        qtyInput.dispatchEvent(new Event('change', { bubbles: true }));
                        if (window.jQuery) jQuery(qtyInput).trigger('change');
                        syncUI();
                    }
                    minusBtn.addEventListener('click', function() { stepQty(-1); });
                    plusBtn.addEventListener('click', function() { stepQty(1); });
                }

                var submitBtn = form.querySelector('button.single_add_to_cart_button');
                var baseSubmitText = submitBtn ? (submitBtn.textContent || 'Añadir al carrito').trim() : 'Añadir al carrito';

                var sumMain = summaryEl.querySelector('.eco-cfg-sum-main');
                var sumExtras = summaryEl.querySelector('.eco-cfg-sum-extras');
                var sumPrice = summaryEl.querySelector('.eco-cfg-sum-price');

                var topPriceEl = null;
                var anc = form.parentElement;
                while (anc && anc !== document.body) {
                    var foundPrice = anc.querySelector('.elementor-widget-woocommerce-product-price .price');
                    if (foundPrice) {
                        topPriceEl = foundPrice;
                        break;
                    }
                    anc = anc.parentElement;
                }

                function parseOptFee(opt) {
                    if (!opt || !opt.value) return 0;
                    var dp = opt.getAttribute('data-price');
                    if (dp && !isNaN(parseFloat(dp))) return parseFloat(dp);
                    var m = opt.textContent.match(/\+\s*€?\s*([\d.,]+)/);
                    if (m) return parseFloat(m[1].replace('.', '').replace(',', '.')) || 0;
                    return 0;
                }

                function syncUI() {
                    var curAmp = ampSelect.value;
                    var cleanAmp = curAmp ? fmtAmpLabel(curAmp) : '';
                    capButtons.forEach(function(b) {
                        b.classList.toggle('is-selected', b.dataset.val === curAmp);
                    });
                    if (cleanAmp) {
                        capHint.textContent = cleanAmp;
                        capHint.classList.add('is-active');
                    } else {
                        capHint.textContent = 'Elige una capacidad';
                        capHint.classList.remove('is-active');
                    }

                    // Live Pack Engineering Telemetry
                    var tel = computeTelemetry(curAmp);
                    if (capTelemetry) {
                        capTelemetry.innerHTML =
                            '<span><strong>' + tel.matrix + '</strong> · ' + tel.cells + '</span>' +
                            '<span><strong>' + tel.energy + '</strong> · ' + tel.charge + '</span>';
                    }
                    updateMediaTelemetry(curAmp);

                    var extrasHtmlParts = [];
                    var extrasCost = 0;
                    addonSyncers.forEach(function(as) {
                        var v = as.sel.value;
                        var activeBtn = null;
                        as.btns.forEach(function(b) {
                            var match = (b.dataset.val === v);
                            b.classList.toggle('is-selected', match);
                            if (match) activeBtn = b;
                        });
                        var selOpt = as.sel.options[as.sel.selectedIndex];
                        if (selOpt && selOpt.value) {
                            var fee = parseOptFee(selOpt);
                            extrasCost += fee;
                            var lbl = activeBtn ? activeBtn.dataset.cleanLabel : selOpt.textContent.trim();
                            var pSub = activeBtn && activeBtn.dataset.priceSub ? activeBtn.dataset.priceSub : ('+' + fmtEUR(fee));
                            if (as.stateEl) {
                                as.stateEl.textContent = pSub;
                                as.stateEl.classList.add('is-active');
                            }
                            extrasHtmlParts.push('<span class="eco-sum-extra-item">' + lbl + ' <em class="eco-sum-extra-fee">(' + pSub + ')</em></span>');
                        } else if (as.stateEl) {
                            as.stateEl.textContent = 'Opcional';
                            as.stateEl.classList.remove('is-active');
                        }
                    });

                    var vInfo = curAmp ? varMap[curAmp] : null;
                    var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
                    if (vInfo) {
                        var baseP = parseFloat(vInfo.display_price) || 0;
                        var regP = parseFloat(vInfo.display_regular_price) || baseP;
                        var isOnSale = regP > baseP;
                        var total = (baseP + extrasCost) * qty;
                        var regTotal = (regP + extrasCost) * qty;
                        sumMain.textContent = 'Batería ' + curVolt + ' · ' + cleanAmp + (qty > 1 ? (' × ' + qty) : '');
                        sumExtras.innerHTML = extrasHtmlParts.length
                            ? extrasHtmlParts.join('<span class="eco-sum-sep">·</span>')
                            : 'Sin accesorios adicionales · Celdas LG 21700 + BMS Daly';
                        if (isOnSale) {
                            sumPrice.innerHTML = '<del class="eco-sum-del">' + fmtEUR(regTotal) + '</del> ' + fmtEUR(total);
                        } else {
                            sumPrice.textContent = fmtEUR(total);
                        }
                        summaryEl.classList.add('is-ready');

                        if (submitBtn) {
                            submitBtn.textContent = baseSubmitText + ' · ' + fmtEUR(total);
                        }

                        if (topPriceEl) {
                            if (isOnSale) {
                                topPriceEl.innerHTML =
                                    '<del aria-hidden="true"><span class="woocommerce-Price-amount amount"><bdi>' + fmtEUR(regP) + '</bdi></span></del> ' +
                                    '<ins><span class="woocommerce-Price-amount amount"><bdi>' + fmtEUR(baseP) + '</bdi></span></ins>';
                            } else {
                                topPriceEl.innerHTML =
                                    '<span class="woocommerce-Price-amount amount"><bdi>' + fmtEUR(baseP) + '</bdi></span>';
                            }
                        }
                    } else {
                        sumMain.textContent = 'Elige la capacidad en amperios';
                        sumExtras.innerHTML = extrasHtmlParts.length
                            ? extrasHtmlParts.join('<span class="eco-sum-sep">·</span>')
                            : 'Celdas LG 21700 · BMS Daly inteligente';
                        sumPrice.textContent = '—';
                        summaryEl.classList.remove('is-ready');
                        if (submitBtn) {
                            submitBtn.textContent = 'Selecciona capacidad';
                        }
                    }
                }

                ampSelect.addEventListener('change', syncUI);
                if (qtyInput) qtyInput.addEventListener('change', syncUI);
                if (qtyInput) qtyInput.addEventListener('input', syncUI);
                addonSyncers.forEach(function(as) { as.sel.addEventListener('change', syncUI); });

                if (!ampSelect.value && capButtons.length > 0) {
                    capButtons[0].click();
                } else {
                    syncUI();
                }
            });
        }
    })();
    </script>
    <?php
}, 110);

// 4. Minimalist Luxury Stylesheet for:
//    - Home Large Featured Batteries Card
//    - /categoria-producto/baterias/ Selector & Cards
//    - Standard Battery Interactive Configurator & Crisp Specs Table
add_action('wp_head', function () {
    ?>
    <style id="ecolitio-baterias-premium">
        /* =====================================================================
           1. HOME (2197) — LARGE FEATURED BATTERIES CARD (MATCHES 3 CARDS BELOW)
           ===================================================================== */
        .eco-min-featured-card {
            display: grid;
            grid-template-columns: 1.18fr 0.82fr;
            background: #0C0C0F;
            border: 1px solid #1F1F24;
            border-radius: 12px;
            overflow: hidden;
            text-decoration: none !important;
            margin-bottom: 22px;
            transition: border-color 0.24s ease, transform 0.24s ease, box-shadow 0.24s ease;
        }
        .eco-min-featured-card:hover {
            border-color: #3A3A44;
            transform: translateY(-3px);
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.48);
        }
        .eco-min-featured-card__copy {
            padding: 38px 42px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .eco-min-featured-card__kicker {
            color: #71717A;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .eco-min-featured-card__copy h3 {
            color: #FFFFFF;
            font-size: clamp(1.55rem, 2.4vw, 2.15rem);
            font-weight: 700;
            letter-spacing: -0.025em;
            line-height: 1.15;
            margin: 0 0 14px;
        }
        .eco-min-featured-card__copy p {
            color: #A1A1AA;
            font-size: 0.96rem;
            line-height: 1.62;
            max-width: 540px;
            margin: 0 0 22px;
        }
        .eco-min-volt-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 26px;
        }
        .eco-min-volt-chips span {
            background: #141419;
            border: 1px solid #2A2A32;
            border-radius: 6px;
            color: #E4E4E7;
            font-size: 12.5px;
            font-weight: 600;
            padding: 5px 11px;
            line-height: 1.2;
        }
        .eco-min-volt-chips span.eco-min-volt-chips__custom {
            border-color: rgba(182, 233, 37, 0.35);
            color: #B6E925;
        }
        .eco-min-featured-card__cta {
            color: #B6E925;
            font-size: 14.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .eco-min-featured-card__media {
            background: #000000;
            border-left: 1px solid #1F1F24;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px;
            min-height: 310px;
            overflow: hidden;
        }
        .eco-min-featured-card__media img {
            width: 100%;
            max-width: 280px;
            max-height: 270px;
            object-fit: contain;
            display: block;
            transition: transform 0.35s ease;
        }
        .eco-min-featured-card:hover .eco-min-featured-card__media img {
            transform: scale(1.045);
        }
        @media (max-width: 900px) {
            .eco-min-featured-card {
                grid-template-columns: 1fr;
            }
            .eco-min-featured-card__media {
                order: -1;
                border-left: 0;
                border-bottom: 1px solid #1F1F24;
                min-height: 230px;
                padding: 22px;
            }
            .eco-min-featured-card__media img {
                max-height: 210px;
            }
            .eco-min-featured-card__copy {
                padding: 24px 22px 26px;
            }
        }

        /* =====================================================================
           2. /categoria-producto/baterias/ — ARCHITECTURAL SELECTOR & CARDS
           ===================================================================== */
        body.eco-baterias-archive .elementor-2481 .elementor-element-57e07be {
            max-width: 1380px !important;
            margin-left: auto !important;
            margin-right: auto !important;
            padding: 36px 24px 64px !important;
            box-sizing: border-box !important;
        }
        .eco-bat-arch-header {
            width: 100%;
            font-family: "Poppins", sans-serif;
            margin-bottom: 32px;
        }
        .eco-bat-arch-header__top {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
            padding-bottom: 24px;
            border-bottom: 1px solid #1F1F24;
        }
        .eco-bat-arch-kicker {
            color: #71717A;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            margin: 0 0 10px;
        }
        .eco-bat-arch-title {
            color: #FFFFFF;
            font-size: clamp(2rem, 3.3vw, 2.85rem);
            font-weight: 700;
            letter-spacing: -0.03em;
            line-height: 1.1;
            margin: 0 0 10px;
        }
        .eco-bat-arch-lead {
            color: #A1A1AA;
            font-size: 0.98rem;
            line-height: 1.6;
            max-width: 660px;
            margin: 0;
        }
        .eco-bat-arch-custom-cta {
            display: inline-flex;
            align-items: center;
            padding: 11px 20px;
            background: transparent;
            border: 1px solid #3A3A44;
            border-radius: 8px;
            color: #FFFFFF !important;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none !important;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .eco-bat-arch-custom-cta:hover {
            border-color: #B6E925;
            color: #B6E925 !important;
        }
        .eco-bat-arch-specs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            padding: 20px 0;
            border-bottom: 1px solid #1F1F24;
        }
        .eco-bat-arch-specs strong {
            display: block;
            color: #FFFFFF;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .eco-bat-arch-specs span {
            display: block;
            color: #71717A;
            font-size: 12.5px;
        }
        .eco-bat-filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 22px;
        }
        .eco-bat-filter-btn {
            margin: 0 !important;
            background: #0F0F13 !important;
            border: 1px solid #26262E !important;
            border-radius: 8px !important;
            color: #D4D4D8 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            padding: 9px 16px !important;
            cursor: pointer !important;
            transition: all 0.18s ease !important;
        }
        .eco-bat-filter-btn:hover {
            border-color: #52525B !important;
            color: #FFFFFF !important;
        }
        .eco-bat-filter-btn.is-active {
            background: #B6E925 !important;
            border-color: #B6E925 !important;
            color: #000000 !important;
            font-weight: 700 !important;
        }
        /* Voltage Corner Badge & Micro Spec on Battery Cards */
        .eco-card-volt-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 5;
            background: rgba(12, 12, 15, 0.92);
            border: 1px solid #2E2E38;
            color: #B6E925;
            font-family: "Poppins", sans-serif;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.04em;
            padding: 4px 10px;
            border-radius: 6px;
            line-height: 1.2;
            pointer-events: none;
        }
        .eco-card-volt-badge.is-custom {
            background: #B6E925;
            border-color: #B6E925;
            color: #000000;
        }
        .eco-card-is-custom {
            border-color: rgba(182, 233, 37, 0.32) !important;
        }
        body.eco-baterias-archive .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
            min-height: auto !important;
        }
        .eco-card-micro-spec {
            color: #71717A;
            font-family: "Poppins", sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
        }
        /* Bottom Assistance CTA */
        .eco-bat-arch-footer-cta {
            margin-top: 44px;
            padding: 32px 36px;
            background: #0C0C0F;
            border: 1px solid #1F1F24;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
            font-family: "Poppins", sans-serif;
        }
        .eco-bat-arch-footer-cta__copy h3 {
            color: #FFFFFF;
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0 0 6px;
        }
        .eco-bat-arch-footer-cta__copy p {
            color: #A1A1AA;
            font-size: 0.92rem;
            line-height: 1.55;
            max-width: 600px;
            margin: 0;
        }
        .eco-bat-arch-footer-cta__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        @media (max-width: 767px) {
            body.eco-baterias-archive .elementor-2481 .elementor-element-57e07be {
                padding: 20px 14px 48px !important;
            }
            .eco-bat-arch-specs {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .eco-bat-filter-bar {
                gap: 6px;
            }
            .eco-bat-filter-btn {
                padding: 7px 12px !important;
                font-size: 12px !important;
            }
            .eco-card-volt-badge {
                top: 8px;
                right: 8px;
                font-size: 10px;
                padding: 3px 7px;
            }
            .eco-card-micro-spec {
                font-size: 11px;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            .eco-bat-arch-footer-cta {
                padding: 22px 18px;
            }
        }

        /* =====================================================================
           3. STANDARD BATTERY PDP ('ELEGIR OPCIONES') — PREMIUM CONFIGURATOR
           ===================================================================== */
        body.eco-std-battery-pdp .eco-sr-select-host {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
        }
        /* Hide duplicate variation price box since our live summary bar shows exact price cleanly */
        body.eco-std-battery-pdp .woocommerce-variation-price {
            display: none !important;
        }
        .eco-cfg-block {
            width: 100%;
            margin-bottom: 18px;
            font-family: "Poppins", sans-serif;
        }
        .eco-cfg-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .eco-cfg-label {
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.01em;
        }
        .eco-cfg-sub {
            color: #71717A;
            font-size: 12px;
            font-weight: 500;
        }
        .eco-cfg-sub.is-active {
            color: #B6E925;
            font-weight: 600;
        }
        /* Step 1: Voltage Quick-Switcher Strip */
        .eco-cfg-volt-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .eco-cfg-volt-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 14px;
            background: #121217;
            border: 1px solid #26262E;
            border-radius: 8px;
            color: #D4D4D8 !important;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none !important;
            transition: all 0.18s ease;
        }
        .eco-cfg-volt-pill:hover {
            border-color: #52525B;
            color: #FFFFFF !important;
        }
        .eco-cfg-volt-pill.is-active {
            background: #B6E925;
            border-color: #B6E925;
            color: #000000 !important;
            font-weight: 700;
        }
        .eco-cfg-volt-pill--custom {
            margin-left: auto;
            color: #A1A1AA !important;
            font-weight: 500;
        }
        .eco-cfg-volt-pill--custom:hover {
            border-color: #B6E925;
            color: #B6E925 !important;
        }

        /* Step 2: Capacity (Amperios) Architectural Grid */
        .eco-cfg-cap-grid {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 10px !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .eco-cfg-cap-grid > *,
        .eco-cfg-cap-btn,
        form.cart .eco-cfg-cap-btn {
            margin: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            justify-content: center !important;
            gap: 3px !important;
            padding: 12px 13px !important;
            background: #121217 !important;
            border: 1px solid #26262E !important;
            border-radius: 9px !important;
            cursor: pointer !important;
            text-align: left !important;
            width: 100% !important;
            box-sizing: border-box !important;
            transition: border-color 0.18s ease, background-color 0.18s ease, transform 0.15s ease !important;
        }
        .eco-cfg-cap-btn:hover,
        form.cart .eco-cfg-cap-btn:hover {
            border-color: #52525B !important;
            background: #17171E !important;
        }
        .eco-cfg-cap-btn.is-selected,
        form.cart .eco-cfg-cap-btn.is-selected {
            background: rgba(182, 233, 37, 0.08) !important;
            border: 1.5px solid #B6E925 !important;
        }
        .eco-cap-val {
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.2;
        }
        .eco-cfg-cap-btn.is-selected .eco-cap-val {
            color: #B6E925;
        }
        .eco-cap-price {
            color: #A1A1AA;
            font-size: 12px;
            font-weight: 500;
            font-variant-numeric: tabular-nums;
        }
        .eco-cfg-cap-btn.is-selected .eco-cap-price {
            color: #FFFFFF;
        }
        .eco-cap-price-wrap {
            display: flex;
            align-items: baseline;
            gap: 5px;
            font-size: 11.5px;
        }
        .eco-cap-price-wrap del {
            color: #71717A;
            font-size: 11px;
        }
        .eco-cap-price-wrap ins {
            background: transparent;
            color: #B6E925;
            font-weight: 700;
            text-decoration: none;
        }

        /* Step 3: Optional Bolsa & Cable Cards */
        .eco-cfg-addon-grid {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 9px !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .eco-cfg-addon-grid > *,
        .eco-cfg-addon-btn,
        form.cart .eco-cfg-addon-btn {
            margin: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 8px !important;
            padding: 11px 13px !important;
            background: #121217 !important;
            border: 1px solid #26262E !important;
            border-radius: 9px !important;
            cursor: pointer !important;
            text-align: left !important;
            width: 100% !important;
            box-sizing: border-box !important;
            transition: border-color 0.18s ease, background-color 0.18s ease !important;
        }
        .eco-cfg-addon-btn:hover,
        form.cart .eco-cfg-addon-btn:hover {
            border-color: #52525B !important;
            background: #17171E !important;
        }
        .eco-cfg-addon-btn.is-selected,
        form.cart .eco-cfg-addon-btn.is-selected {
            background: rgba(182, 233, 37, 0.08) !important;
            border: 1.5px solid #B6E925 !important;
        }
        .eco-addon-main {
            color: #E4E4E7;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.25;
        }
        .eco-cfg-addon-btn.is-selected .eco-addon-main {
            color: #FFFFFF;
            font-weight: 600;
        }
        .eco-addon-fee {
            color: #B6E925;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .eco-addon-fee.is-muted {
            color: #71717A;
            font-weight: 400;
        }

        /* Live Configuration Summary Strip */
        .eco-cfg-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 15px 18px;
            background: #111115;
            border: 1px solid #24242C;
            border-radius: 10px;
            margin: 4px 0 8px;
            font-family: "Poppins", sans-serif;
        }
        .eco-cfg-summary.is-ready {
            border-color: rgba(182, 233, 37, 0.35);
        }
        .eco-cfg-summary__left strong {
            display: block;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .eco-cfg-summary__left span {
            display: block;
            color: #A1A1AA;
            font-size: 12px;
            line-height: 1.4;
        }
        .eco-cfg-summary__right {
            text-align: right;
            flex-shrink: 0;
        }
        .eco-cfg-sum-tag {
            display: block;
            color: #71717A;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .eco-cfg-sum-price {
            display: block;
            color: #B6E925;
            font-size: 22px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .eco-sum-del {
            color: #71717A;
            font-size: 14px;
            font-weight: 400;
            margin-right: 4px;
        }

        /* Right Showcase Card Technical Highlights Strip */
        .eco-pdp-media-specs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #1F1F24;
            font-family: "Poppins", sans-serif;
        }
        .eco-pdp-media-specs strong {
            display: block;
            color: #FFFFFF;
            font-size: 12.5px;
            font-weight: 600;
        }
        .eco-pdp-media-specs span {
            display: block;
            color: #71717A;
            font-size: 11.5px;
        }

        /* =====================================================================
           3B. PUBLIC STD BATTERY PDP V2 — TELEMETRY, STEPPER, STICKY & TABLET
           ===================================================================== */
        body.eco-std-battery-pdp form.cart,
        body.eco-std-battery-pdp .eco-cfg-cap-grid,
        body.eco-std-battery-pdp .eco-cfg-addon-grid,
        body.eco-std-battery-pdp .woocommerce-variation-add-to-cart {
            --button-spacing: 0px !important;
        }
        body.eco-std-battery-pdp form.cart button:where(:not(:first-child)) {
            margin-inline-start: 0 !important;
        }
        body.eco-std-battery-pdp .eco-cfg-cap-grid {
            grid-auto-rows: 1fr !important;
        }
        body.eco-std-battery-pdp .eco-cfg-addon-grid {
            grid-auto-rows: 1fr !important;
        }
        /* Live Pack Engineering Telemetry Micro-Bar inside Configurator */
        .eco-cfg-telemetry {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px 16px;
            margin-top: 10px;
            padding: 9px 13px;
            background: rgba(182, 233, 37, 0.045);
            border: 1px solid rgba(182, 233, 37, 0.20);
            border-radius: 8px;
            font-size: 12px;
            color: #A1A1AA;
            line-height: 1.35;
        }
        .eco-cfg-telemetry strong {
            color: #E4E4E7;
            font-weight: 600;
        }
        /* 4-cell Engineering Spec Strip inside Right Showcase Card */
        body.eco-std-battery-pdp .eco-pdp-media-specs {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 12px 16px !important;
            margin-top: 18px !important;
            padding-top: 18px !important;
            border-top: 1px solid #1F1F24 !important;
        }
        body.eco-std-battery-pdp .eco-ms-item {
            background: #121217;
            border: 1px solid #1F1F26;
            border-radius: 8px;
            padding: 10px 12px;
        }
        body.eco-std-battery-pdp .eco-ms-k {
            display: block !important;
            color: #71717A !important;
            font-size: 10.5px !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.08em !important;
            margin-bottom: 3px !important;
        }
        body.eco-std-battery-pdp .eco-pdp-media-specs strong {
            color: #FFFFFF !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            line-height: 1.25 !important;
            margin-bottom: 2px !important;
        }
        body.eco-std-battery-pdp .eco-pdp-media-specs .eco-ms-matrix,
        body.eco-std-battery-pdp .eco-pdp-media-specs .eco-ms-energy {
            color: #B6E925 !important;
        }
        /* Summary Extras Non-Breaking Fee Styling & IVA incluido */
        .eco-cfg-sum-extras {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px 6px;
            color: #A1A1AA;
            font-size: 12px;
            line-height: 1.45;
        }
        .eco-sum-extra-item {
            color: #D4D4D8;
        }
        .eco-sum-extra-fee {
            font-style: normal;
            color: #B6E925;
            font-weight: 600;
            white-space: nowrap;
        }
        .eco-sum-sep {
            color: #52525B;
        }
        .eco-cfg-sum-tax {
            display: block;
            color: #71717A;
            font-size: 11px;
            font-weight: 500;
            margin-top: 2px;
        }
        /* Tactile Quantity Stepper (- 1 +) flush with CTA */
        body.eco-std-battery-pdp .elementor-2553 .woocommerce-variation-add-to-cart {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: stretch !important;
            gap: 12px !important;
        }
        body.eco-std-battery-pdp .elementor-2553 .quantity.eco-cfg-qty {
            display: inline-flex !important;
            align-items: stretch !important;
            background: #121217 !important;
            border: 1px solid #2A2A34 !important;
            border-radius: 9px !important;
            overflow: hidden !important;
            height: 48px !important;
            flex-shrink: 0 !important;
        }
        body.eco-std-battery-pdp .elementor-2553 .eco-cfg-qty__btn {
            width: 38px !important;
            height: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
            border: 0 !important;
            background: transparent !important;
            color: #E4E4E7 !important;
            font-family: "Poppins", sans-serif !important;
            font-size: 17px !important;
            font-weight: 600 !important;
            cursor: pointer !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            transition: background-color 0.16s ease, color 0.16s ease !important;
        }
        body.eco-std-battery-pdp .elementor-2553 .eco-cfg-qty__btn:hover {
            background: #1E1E26 !important;
            color: #B6E925 !important;
        }
        body.eco-std-battery-pdp .elementor-2553 .quantity.eco-cfg-qty input.qty {
            width: 44px !important;
            height: 100% !important;
            border: 0 !important;
            border-left: 1px solid #22222B !important;
            border-right: 1px solid #22222B !important;
            border-radius: 0 !important;
            background: transparent !important;
            color: #FFFFFF !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            padding: 0 !important;
            -moz-appearance: textfield !important;
        }
        body.eco-std-battery-pdp .elementor-2553 .quantity.eco-cfg-qty input.qty::-webkit-outer-spin-button,
        body.eco-std-battery-pdp .elementor-2553 .quantity.eco-cfg-qty input.qty::-webkit-inner-spin-button {
            -webkit-appearance: none !important;
            margin: 0 !important;
        }
        body.eco-std-battery-pdp .elementor-2553 button.single_add_to_cart_button {
            height: 48px !important;
            border-radius: 9px !important;
            font-size: 14.5px !important;
            font-weight: 700 !important;
            letter-spacing: -0.01em !important;
            white-space: nowrap !important;
        }
        /* Desktop Sticky Showcase Column (keeps battery + live telemetry visible beside spec table) */
        @media (min-width: 1025px) {
            body.eco-std-battery-pdp .elementor-2553 .eco-pdp-root,
            body.eco-std-battery-pdp .elementor-2553 .eco-pdp-root > .e-con-inner {
                overflow: visible !important;
                align-items: flex-start !important;
            }
            body.eco-std-battery-pdp .elementor-2553 .eco-pdp-media-col {
                position: sticky !important;
                top: 96px !important;
                align-self: flex-start !important;
            }
        }
        /* Tablet (768px - 1024px): Prevent 72px squished 4-col capacity cards & wrapped add-ons */
        @media (max-width: 1024px) {
            body.eco-std-battery-pdp .eco-cfg-cap-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px !important;
            }
            body.eco-std-battery-pdp .eco-cfg-addon-grid {
                grid-template-columns: 1fr !important;
                gap: 8px !important;
            }
            body.eco-std-battery-pdp .eco-cfg-volt-pill--custom {
                margin-left: 0 !important;
            }
            body.eco-std-battery-pdp .eco-cfg-summary {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            body.eco-std-battery-pdp .eco-cfg-summary__right {
                text-align: left;
            }
        }
        @media (max-width: 520px) {
            body.eco-std-battery-pdp .elementor-2553 .woocommerce-variation-add-to-cart {
                flex-wrap: wrap !important;
            }
            body.eco-std-battery-pdp .elementor-2553 .quantity.eco-cfg-qty {
                width: 124px !important;
            }
            body.eco-std-battery-pdp .elementor-2553 button.single_add_to_cart_button {
                flex: 1 1 100% !important;
            }
            body.eco-std-battery-pdp .eco-pdp-media-specs {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px !important;
            }
        }

        /* Crisp Dark Technical Spec Table inside Description (#eco-col-description) */
        .elementor-2553 #eco-col-description p {
            color: #A1A1AA !important;
            font-size: 0.94rem !important;
            line-height: 1.68 !important;
        }
        .elementor-2553 #eco-col-description strong {
            color: #F4F4F5 !important;
        }
        .elementor-2553 #eco-col-description table {
            width: 100% !important;
            border-collapse: collapse !important;
            margin-top: 22px !important;
            border: 1px solid #1F1F24 !important;
            border-radius: 10px !important;
            overflow: hidden !important;
            font-family: "Poppins", sans-serif !important;
        }
        .elementor-2553 #eco-col-description table th {
            background: #121217 !important;
            color: #71717A !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.08em !important;
            padding: 12px 16px !important;
            border-bottom: 1px solid #1F1F24 !important;
            text-align: left !important;
        }
        .elementor-2553 #eco-col-description table td {
            padding: 12px 16px !important;
            font-size: 13.5px !important;
            color: #E4E4E7 !important;
            border-bottom: 1px solid #18181E !important;
            background: transparent !important;
        }
        .elementor-2553 #eco-col-description table td:first-child {
            color: #A1A1AA !important;
            font-weight: 500 !important;
        }
        .elementor-2553 #eco-col-description table tr:nth-child(even) td {
            background: rgba(255, 255, 255, 0.025) !important;
        }
        .elementor-2553 #eco-col-description table tr:last-child td {
            border-bottom: 0 !important;
        }

        @media (max-width: 767px) {
            body.eco-baterias-archive .elementor-2484 .elementor-element.elementor-element-777723e {
                padding: 11px 11px 8px !important;
                gap: 6px !important;
            }
            body.eco-baterias-archive .elementor-2484 .elementor-element.elementor-element-84441c3 {
                padding: 0 11px 11px !important;
            }
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price {
                gap: 2px 4px !important;
            }
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price span,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price .woocommerce-Price-amount,
            .elementor-2484 .elementor-element.elementor-element-eco9prc .price bdi {
                font-size: 12.5px !important;
                line-height: 1.28 !important;
            }
            .elementor-2484 .eco-card-action-btn {
                padding: 9px 10px !important;
                font-size: 12px !important;
                gap: 4px !important;
                white-space: nowrap !important;
            }
            .elementor-2484 .eco-card-action-btn svg {
                width: 13px !important;
                height: 13px !important;
            }
            .eco-cfg-cap-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px !important;
            }
            .eco-cfg-addon-grid {
                grid-template-columns: 1fr !important;
                gap: 8px !important;
            }
            .eco-cfg-volt-pill {
                margin: 0 !important;
                padding: 7px 11px;
                font-size: 12.5px;
            }
            .eco-cfg-volt-pill--custom {
                margin-left: 0 !important;
            }
            .eco-cfg-summary {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                padding: 14px;
            }
            .eco-cfg-summary__right {
                text-align: left;
            }
            .eco-pdp-media-specs {
                grid-template-columns: 1fr;
                gap: 10px;
                margin-top: 12px;
                padding-top: 12px;
            }
        }
    </style>
    <?php
}, 1015);
/* ECOLITIO_BATERIAS_PREMIUM_END */

/* ECOLITIO_HOME_ARCHITECTURAL_V2_START */
/**
 * EcoLitio Home (2197) — Architectural Industrial Luxury UI/UX (V3)
 * Palette: #0B0D11 · #111318 · #171A21 · #3A3A3A · #F4F5F7 · #FFFFFF · #B6E925
 * Strictly scoped to front page for public shoppers (inner pages & B2B 100% untouched).
 */
add_action('wp_head', function () {
    if (!is_front_page()) return;
    if (function_exists('ecolitio_is_public_shopper') && !ecolitio_is_public_shopper()) return;
    ?>
    <style id="ecolitio-home-architectural-v2">
        html {
            scroll-behavior: smooth;
        }

        /* 0. HEADER FROSTED OBSIDIAN GLASS VIA ::before (Preserves unclipped fixed mini-cart!) */
        body.home .elementor-2540 .eco-public-header-bar {
            position: relative !important;
            background: transparent !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            transition: border-color 0.25s ease !important;
        }
        body.home .elementor-2540 .eco-public-header-bar > * {
            position: relative;
            z-index: 2;
        }
        body.home .elementor-2540 .eco-public-header-bar::before {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(9, 11, 15, 0.86);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            z-index: 1;
            pointer-events: none;
        }
        body.home.eco-scrolled .elementor-2540 .eco-public-header-bar {
            border-bottom-color: rgba(255, 255, 255, 0.14) !important;
        }
        body.home.eco-scrolled .elementor-2540 .eco-public-header-bar::before {
            background: rgba(9, 11, 15, 0.95);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        }

        /* 1. DIMENSIONAL ARCHITECTURAL HERO + TECHNICAL SPEC STAGE */
        body.home .eco-min-hero {
            position: relative !important;
            padding: 122px 24px 0 !important;
            background-color: #0B0D11 !important;
            background-image:
                radial-gradient(ellipse 56% 64% at 76% 44%, rgba(182, 233, 37, 0.14) 0%, rgba(182, 233, 37, 0.035) 42%, transparent 72%),
                radial-gradient(ellipse 50% 56% at 14% 16%, rgba(255, 255, 255, 0.055) 0%, transparent 64%),
                linear-gradient(180deg, #10131A 0%, #0A0C10 100%) !important;
            border-bottom: 1px solid #20242C !important;
            overflow: hidden !important;
        }
        body.home .eco-min-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.032) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.032) 1px, transparent 1px);
            background-size: 64px 64px;
            mask-image: radial-gradient(ellipse 80% 75% at 50% 42%, #000 20%, transparent 82%);
            -webkit-mask-image: radial-gradient(ellipse 80% 75% at 50% 42%, #000 20%, transparent 82%);
            pointer-events: none;
            z-index: 0;
        }
        body.home .eco-min-hero__grid {
            position: relative;
            z-index: 1;
            max-width: 1340px;
            grid-template-columns: 1.08fr 0.92fr;
            gap: 48px;
            padding-bottom: 52px;
        }
        body.home .eco-min-kicker {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: #A1A7B3 !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            letter-spacing: 0.22em !important;
            margin: 0 0 18px !important;
        }
        body.home .eco-min-kicker__bar {
            display: inline-block;
            width: 24px;
            height: 2px;
            background: #B6E925;
            border-radius: 2px;
        }
        body.home .eco-min-hero__title {
            font-size: clamp(2.35rem, 4.1vw, 3.7rem) !important;
            line-height: 1.06 !important;
            letter-spacing: -0.035em !important;
            margin: 0 0 20px !important;
        }
        body.home .eco-min-hero__lead {
            color: #C4C7CE !important;
            font-size: 1.03rem !important;
            line-height: 1.66 !important;
            max-width: 530px !important;
            margin: 0 0 28px !important;
        }
        body.home .eco-min-btn {
            gap: 9px;
            padding: 13px 24px !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
            transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease !important;
        }
        body.home .eco-min-btn svg {
            transition: transform 0.2s ease;
        }
        body.home .eco-min-btn:hover svg {
            transform: translateX(3px);
        }
        body.home .eco-min-btn--primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 26px rgba(182, 233, 37, 0.22);
        }
        body.home .eco-min-btn--outline {
            background: rgba(255, 255, 255, 0.03) !important;
            border-color: rgba(255, 255, 255, 0.18) !important;
        }
        body.home .eco-min-btn--outline:hover {
            background: rgba(255, 255, 255, 0.08) !important;
            border-color: rgba(255, 255, 255, 0.42) !important;
        }

        /* Hero Quick-Jump Navigation */
        body.home .eco-hero-quicknav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 26px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }
        body.home .eco-hero-quicknav__label {
            color: #717784;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            margin-right: 4px;
        }
        body.home .eco-hero-quicknav a {
            color: #D1D5DB !important;
            font-size: 12.5px;
            font-weight: 500;
            padding: 5px 11px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.09);
            text-decoration: none !important;
            transition: border-color 0.2s ease, color 0.2s ease, background-color 0.2s ease;
        }
        body.home .eco-hero-quicknav a:hover {
            border-color: #B6E925;
            color: #FFFFFF !important;
            background: rgba(182, 233, 37, 0.1);
        }

        /* Hero Right Precision Technical Stage */
        body.home .eco-min-hero__visual {
            position: relative;
        }
        body.home .eco-min-hero__visual::before {
            display: none;
        }
        body.home .eco-hero-stage {
            position: relative;
            width: 100%;
            max-width: 470px;
            aspect-ratio: 1 / 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        body.home .eco-hero-stage__ring {
            position: absolute;
            width: 82%;
            height: 82%;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.08);
            background: radial-gradient(circle, rgba(182, 233, 37, 0.14) 0%, rgba(182, 233, 37, 0.03) 48%, transparent 74%);
            pointer-events: none;
        }
        body.home .eco-hero-stage__ring::after {
            content: "";
            position: absolute;
            inset: 14%;
            border-radius: 50%;
            border: 1px dashed rgba(255, 255, 255, 0.07);
        }
        body.home .eco-hero-stage__cross {
            position: absolute;
            inset: 8%;
            pointer-events: none;
            background:
                linear-gradient(to right, transparent calc(50% - 0.5px), rgba(255, 255, 255, 0.05) 50%, transparent calc(50% + 0.5px)),
                linear-gradient(to bottom, transparent calc(50% - 0.5px), rgba(255, 255, 255, 0.05) 50%, transparent calc(50% + 0.5px));
        }
        body.home .eco-hero-stage img {
            position: relative;
            z-index: 2;
            width: 88%;
            max-width: 410px;
            height: auto;
            filter: drop-shadow(0 30px 44px rgba(0, 0, 0, 0.62));
            transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }
        body.home .eco-hero-stage:hover img {
            transform: translateY(-4px) scale(1.015);
        }
        body.home .eco-hero-tag {
            position: absolute;
            z-index: 3;
            background: rgba(15, 18, 24, 0.84);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            padding: 10px 14px;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.42);
            font-family: "Poppins", sans-serif;
        }
        body.home .eco-hero-tag span {
            display: block;
            color: #9CA3AF;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        body.home .eco-hero-tag strong {
            display: block;
            color: #FFFFFF;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        body.home .eco-hero-tag--tl {
            top: 12%;
            left: 2%;
            border-left: 2px solid #B6E925;
        }
        body.home .eco-hero-tag--br {
            bottom: 12%;
            right: 2%;
            border-left: 2px solid rgba(255, 255, 255, 0.35);
        }

        /* Hero Bottom Spec Bar with Hairline SVG Icons + Dividers */
        body.home .eco-min-specs {
            position: relative;
            z-index: 1;
            max-width: 1340px;
            border-top: 1px solid rgba(255, 255, 255, 0.09) !important;
            padding: 24px 0 !important;
            gap: 0 !important;
        }
        body.home .eco-min-specs__item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 4px 24px 4px 0;
        }
        body.home .eco-min-specs__item + .eco-min-specs__item {
            padding-left: 24px;
            border-left: 1px solid rgba(255, 255, 255, 0.08);
        }
        body.home .eco-spec-icon {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            border-radius: 9px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #B6E925;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        body.home .eco-min-specs__item strong {
            color: #FFFFFF !important;
            font-size: 14px !important;
        }
        body.home .eco-min-specs__item span {
            color: #9CA3AF !important;
            font-size: 12.5px !important;
        }

        /* UNIFIED EDITORIAL BAND HEADERS (Bands 3, 4, 5, 6) */
        body.home .eco-band-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px;
            font-family: "Poppins", sans-serif;
            width: 100%;
        }
        body.home .eco-band-head__eyebrow {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin: 0 0 6px;
        }
        body.home .eco-band-head__title {
            font-size: clamp(1.65rem, 2.5vw, 2.15rem);
            font-weight: 700;
            letter-spacing: -0.025em;
            line-height: 1.15;
            margin: 0;
        }
        body.home .eco-band-head__sub {
            font-size: 0.93rem;
            line-height: 1.55;
            margin: 8px 0 0;
            max-width: 560px;
        }
        body.home .eco-band-head__link,
        body.home .eco-min-link--pill {
            display: inline-flex !important;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.2s ease !important;
        }
        body.home .eco-band-head__link svg,
        body.home .eco-min-link--pill svg {
            transition: transform 0.2s ease;
        }
        body.home .eco-band-head__link:hover svg,
        body.home .eco-min-link--pill:hover svg {
            transform: translateX(3px);
        }
        /* Dark Band Header Variant */
        body.home .eco-band-head--dark .eco-band-head__eyebrow { color: #B6E925; }
        body.home .eco-band-head--dark .eco-band-head__title { color: #FFFFFF; }
        body.home .eco-band-head--dark .eco-band-head__sub { color: #9CA3AF; }
        body.home .eco-band-head--dark .eco-band-head__link {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #FFFFFF !important;
        }
        body.home .eco-band-head--dark .eco-band-head__link:hover {
            background: #B6E925;
            border-color: #B6E925;
            color: #000000 !important;
        }
        /* Light Band Header Variant */
        body.home .eco-band-head--light .eco-band-head__eyebrow { color: #6B7280; }
        body.home .eco-band-head--light .eco-band-head__title { color: #0B0D11; }
        body.home .eco-band-head--light .eco-band-head__sub { color: #52525B; }
        body.home .eco-band-head--light .eco-band-head__link,
        body.home .eco-min-link--pill {
            background: #FFFFFF;
            border: 1px solid #D9DCE3;
            color: #0B0D11 !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        body.home .eco-band-head--light .eco-band-head__link:hover,
        body.home .eco-min-link--pill:hover {
            background: #0B0D11;
            border-color: #0B0D11;
            color: #FFFFFF !important;
        }

        /* 2. BAND 2: SOLUCIONES — DARK MINIMALIST STUDIO GRAPHITE (#0D1017) + SEAMLESS BATTERY STAGE */
        body.home .elementor-2197 .elementor-element-7629ae9 {
            background:
                radial-gradient(ellipse 68% 44% at 50% 0%, rgba(255, 255, 255, 0.045) 0%, transparent 72%),
                linear-gradient(180deg, #0E1118 0%, #0B0D13 100%) !important;
            border-bottom: 1px solid #1E222B !important;
            padding-bottom: 72px !important;
        }
        body.home .eco-min-section--solutions {
            padding-top: 76px !important;
            padding-bottom: 16px !important;
        }

        /* Flagship Minimalist Dark Batteries Showcase (Seamless Blended Studio Photo!) */
        body.home .eco-min-featured-card--minimal {
            display: grid !important;
            grid-template-columns: 1.12fr 0.88fr !important;
            align-items: stretch !important;
            background: #0A0D12 !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 18px !important;
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.48) !important;
            margin-bottom: 28px !important;
            overflow: hidden !important;
            position: relative;
            transition: border-color 0.25s ease, box-shadow 0.25s ease !important;
        }
        body.home .eco-min-featured-card--minimal:hover {
            border-color: rgba(182, 233, 37, 0.38) !important;
            box-shadow: 0 32px 72px rgba(0, 0, 0, 0.6) !important;
            transform: none !important;
        }
        body.home .eco-min-featured-card--minimal .eco-min-featured-card__copy {
            position: relative;
            z-index: 2;
            padding: 46px 36px 46px 46px !important;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: linear-gradient(90deg, #0A0D12 78%, rgba(10, 13, 18, 0.92) 94%, rgba(10, 13, 18, 0) 100%);
        }
        body.home .eco-fc-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #9CA3AF !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            letter-spacing: 0.2em !important;
            text-transform: uppercase;
            margin: 0 0 14px !important;
        }
        body.home .eco-fc-eyebrow__bar {
            width: 20px;
            height: 2px;
            background: #B6E925;
            border-radius: 2px;
        }
        body.home .eco-min-featured-card--minimal h3 {
            margin: 0 0 14px !important;
            font-size: clamp(1.65rem, 2.4vw, 2.25rem) !important;
            line-height: 1.12 !important;
            letter-spacing: -0.028em !important;
        }
        body.home .eco-fc-title-link {
            color: #FFFFFF !important;
            font-weight: 700 !important;
            text-decoration: none !important;
        }
        body.home .eco-min-featured-card--minimal .eco-min-featured-card__copy p {
            color: #B6BDC9 !important;
            font-size: 0.95rem !important;
            line-height: 1.62 !important;
            max-width: 530px !important;
            margin: 0 0 26px !important;
        }

        /* Minimalist Interactive Voltage Direct-Jump Grid */
        body.home .eco-fc-volt-block {
            margin-bottom: 26px;
        }
        body.home .eco-fc-volt-label {
            display: block;
            color: #7D8594;
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        body.home .eco-fc-volt-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
        }
        body.home .eco-fc-volt-btn {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            padding: 10px 11px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.038);
            border: 1px solid rgba(255, 255, 255, 0.11);
            text-decoration: none !important;
            transition: transform 0.18s ease, border-color 0.18s ease, background-color 0.18s ease;
        }
        body.home .eco-fc-volt-btn strong {
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }
        body.home .eco-fc-volt-btn span {
            color: #8F96A4;
            font-size: 11px;
            font-weight: 500;
            margin-top: 2px;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        body.home .eco-fc-volt-btn:hover {
            transform: translateY(-2px);
            border-color: #B6E925;
            background: rgba(182, 233, 37, 0.11);
        }
        body.home .eco-fc-volt-btn:hover strong {
            color: #B6E925;
        }
        body.home .eco-fc-volt-btn--custom {
            background: rgba(182, 233, 37, 0.08);
            border-color: rgba(182, 233, 37, 0.34);
        }
        body.home .eco-fc-volt-btn--custom strong {
            color: #B6E925;
            font-size: 13px;
        }
        body.home .eco-fc-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
        }
        body.home .eco-fc-note {
            color: #8F96A4;
            font-size: 12.5px;
            font-weight: 500;
            letter-spacing: 0.02em;
        }

        /* Seamless Blended Studio Photography Panel */
        body.home .eco-fc-studio-media {
            position: relative;
            display: block;
            overflow: hidden;
            background: #0A0D12;
            min-height: 390px;
            text-decoration: none !important;
        }
        body.home .eco-fc-studio-media::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            background:
                linear-gradient(90deg, #0A0D12 0%, rgba(10, 13, 18, 0.52) 18%, rgba(10, 13, 18, 0) 42%),
                linear-gradient(180deg, rgba(10, 13, 18, 0.25) 0%, transparent 20%, transparent 82%, rgba(10, 13, 18, 0.55) 100%);
        }
        body.home .eco-fc-studio-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 58% 54%;
            display: block;
            transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }
        body.home .eco-min-featured-card--minimal:hover .eco-fc-studio-media img {
            transform: scale(1.035);
        }

        /* 3 Supporting Pillars: DARK PREMIUM BODY + CRISP WHITE STUDIO STAGE FOR MAXIMUM CONTRAST */
        body.home .eco-min-section--solutions .eco-min-card--dark-premium {
            background: linear-gradient(180deg, #141822 0%, #0F121A 100%) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 16px !important;
            box-shadow: 0 18px 42px rgba(0, 0, 0, 0.38) !important;
            overflow: hidden !important;
            transition: transform 0.24s ease, border-color 0.24s ease, box-shadow 0.24s ease !important;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium:hover {
            border-color: rgba(182, 233, 37, 0.48) !important;
            transform: translateY(-5px) !important;
            box-shadow: 0 26px 54px rgba(0, 0, 0, 0.55) !important;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium .eco-min-card__media--light {
            position: relative;
            height: 235px !important;
            background: #FFFFFF !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            padding: 36px 24px 20px !important;
        }
        body.home .eco-card-idx {
            position: absolute;
            top: 14px;
            left: 16px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.14em;
            color: #0B0D11;
            background: #F4F5F7;
            border: 1px solid #E2E5EC;
            padding: 4px 9px;
            border-radius: 6px;
            z-index: 2;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium .eco-min-card__media--light img {
            max-height: 175px;
            transition: transform 0.35s ease;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium .eco-min-card__media--zoom img {
            transform: scale(1.22);
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium:hover .eco-min-card__media--light img {
            transform: scale(1.04);
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium:hover .eco-min-card__media--zoom img {
            transform: scale(1.27);
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium .eco-min-card__body {
            padding: 26px 26px 28px !important;
            background: transparent !important;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium .eco-min-card__body h3 {
            color: #FFFFFF !important;
            font-weight: 700 !important;
            font-size: 1.2rem !important;
            letter-spacing: -0.015em !important;
            margin: 0 0 10px !important;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium .eco-min-card__body p {
            color: #A1A7B3 !important;
            font-size: 0.91rem !important;
            line-height: 1.58 !important;
            margin: 0 0 22px !important;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium .eco-min-card__cta {
            color: #B6E925 !important;
            font-weight: 600 !important;
            font-size: 13.5px !important;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            width: fit-content;
            padding-bottom: 3px;
            border-bottom: 1.5px solid rgba(182, 233, 37, 0.38);
            transition: gap 0.2s ease, border-color 0.2s ease;
        }
        body.home .eco-min-section--solutions .eco-min-card--dark-premium:hover .eco-min-card__cta {
            gap: 11px;
            border-bottom-color: #B6E925;
        }

        /* 3. BAND 3 (CELDAS, #F4F5F7) & BAND 5 (EQUIPAMIENTO, #FFFFFF) — ULTRA-MINIMALIST ARCHITECTURAL PRODUCT CARDS */
        body.home .elementor-2197 .elementor-element-332a62a {
            background-color: #F4F5F7 !important;
            padding-top: 50px !important;
            padding-bottom: 58px !important;
            border-bottom: 1px solid #E4E6EB !important;
        }
        body.home .elementor-2197 .elementor-element-3464fe4 {
            background-color: #FFFFFF !important;
            padding-top: 50px !important;
            padding-bottom: 58px !important;
            border-bottom: 1px solid #E4E6EB !important;
        }
        body.home .elementor-2197 .elementor-element-332a62a .elementor-loop-container.elementor-grid,
        body.home .elementor-2197 .elementor-element-3464fe4 .elementor-loop-container.elementor-grid {
            gap: 22px !important;
            align-items: stretch !important;
        }
        body.home .elementor-2197 .elementor-element-332a62a .e-loop-item,
        body.home .elementor-2197 .elementor-element-3464fe4 .e-loop-item {
            display: flex !important;
            margin: 0 !important;
        }
        /* Crisp Light Architectural Product Cards (Compact Studio Stage — Full Card Visible on 1366x768 Laptop!) */
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-66b5993 {
            background-color: #FFFFFF !important;
            border: 1px solid #E3E6ED !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.045) !important;
            overflow: hidden !important;
            transition: transform 0.24s ease, border-color 0.24s ease, box-shadow 0.24s ease !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-66b5993:hover {
            border-color: #0B0D11 !important;
            transform: translateY(-4px) !important;
            box-shadow: 0 22px 44px rgba(15, 23, 42, 0.1) !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-9a29317 {
            aspect-ratio: 16 / 9.4 !important;
            background: radial-gradient(circle at 50% 48%, #FFFFFF 0%, #EFF1F6 100%) !important;
            border-bottom: 1px solid #ECEFF4 !important;
            padding: 18px 22px !important;
            box-sizing: border-box !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-9a29317 img {
            border-bottom: 0 !important;
            mix-blend-mode: multiply !important;
            filter: drop-shadow(0 12px 18px rgba(15, 23, 42, 0.14)) !important;
            transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1) !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-66b5993:hover .elementor-element.elementor-element-9a29317 img {
            transform: scale(1.055) !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-777723e {
            padding: 16px 20px 10px !important;
            gap: 6px !important;
            background: #FFFFFF !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title,
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-b8c190b a {
            color: #0B0D11 !important;
            font-weight: 600 !important;
            font-size: 14.5px !important;
            line-height: 1.38 !important;
            min-height: 2.76em !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-66b5993:hover .elementor-element-b8c190b a {
            color: #000000 !important;
        }
        body.home .elementor-2197 .elementor-2484 .eco-card-price,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price span,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price bdi,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price .woocommerce-Price-amount,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price .woocommerce-Price-currencySymbol,
        body.home .elementor-2197 .elementor-2484 .elementor-element-eco9prc .price,
        body.home .elementor-2197 .elementor-2484 .elementor-element-eco9prc .price span,
        body.home .elementor-2197 .elementor-2484 .elementor-element-eco9prc .price bdi {
            color: #0B0D11 !important;
            font-size: 18px !important;
            font-weight: 700 !important;
            line-height: 1.25 !important;
        }
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price del,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price del span,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price del bdi {
            color: #71717A !important;
            font-size: 13.5px !important;
            font-weight: 400 !important;
        }
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price ins,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price ins span,
        body.home .elementor-2197 .elementor-2484 .eco-card-price .price ins bdi {
            color: #0B0D11 !important;
            background: rgba(182, 233, 37, 0.36) !important;
            padding: 1px 5px !important;
            border-radius: 5px !important;
            font-weight: 700 !important;
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-84441c3 {
            padding: 4px 20px 18px !important;
            background: #FFFFFF !important;
        }
        body.home .elementor-2197 .elementor-2484 .eco-card-action-btn {
            background: #F4F5F7 !important;
            border: 1px solid #E2E5EC !important;
            border-radius: 10px !important;
            color: #0B0D11 !important;
            font-weight: 600 !important;
            padding: 10px 14px !important;
        }
        @media (max-width: 767px) {
            body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-777723e {
                padding: 12px 12px 6px !important;
            }
            body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-84441c3 {
                padding: 4px 12px 12px !important;
            }
            body.home .elementor-2197 .elementor-2484 .eco-card-price .price,
            body.home .elementor-2197 .elementor-2484 .eco-card-price .price span,
            body.home .elementor-2197 .elementor-2484 .eco-card-price .price bdi {
                font-size: 14px !important;
            }
            body.home .elementor-2197 .elementor-2484 .eco-card-action-btn {
                padding: 9px 10px !important;
                font-size: 11.5px !important;
                white-space: nowrap !important;
            }
        }
        body.home .elementor-2197 .elementor-2484 .elementor-element.elementor-element-66b5993:hover .eco-card-action-btn,
        body.home .elementor-2197 .elementor-2484 .eco-card-action-btn:hover {
            background: #0B0D11 !important;
            border-color: #0B0D11 !important;
            color: #B6E925 !important;
        }
        /* Clean Light Architectural Pagination Pills */
        body.home .elementor-2197 .elementor-pagination {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 8px !important;
            margin-top: 30px !important;
        }
        body.home .elementor-2197 .elementor-pagination .page-numbers {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-width: 38px !important;
            height: 38px !important;
            padding: 0 14px !important;
            border-radius: 8px !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            line-height: 1 !important;
            background: #FFFFFF !important;
            border: 1px solid #D9DCE3 !important;
            color: #18181B !important;
            text-decoration: none !important;
            transition: all 0.2s ease !important;
        }
        body.home .elementor-2197 .elementor-pagination .page-numbers:hover {
            border-color: #0B0D11 !important;
            color: #0B0D11 !important;
        }
        body.home .elementor-2197 .elementor-pagination .page-numbers.current {
            background: #0B0D11 !important;
            border-color: #0B0D11 !important;
            color: #B6E925 !important;
        }

        /* 4. BAND 4: CATEGORÍAS CAROUSEL (191cfe3) — DARK STUDIO GRAPHITE + UNIFIED DARK-PREMIUM CARDS */
        body.home .elementor-2197 .elementor-element-191cfe3 {
            background:
                radial-gradient(ellipse 68% 48% at 50% 0%, rgba(182, 233, 37, 0.055) 0%, transparent 68%),
                linear-gradient(180deg, #0F1219 0%, #0B0D13 100%) !important;
            padding-top: 68px !important;
            padding-bottom: 68px !important;
            border-bottom: 1px solid #1E222B !important;
        }
        body.home .elementor-2197 .elementor-element-191cfe3 .swiper {
            padding: 10px 4px 20px !important;
            margin: -10px -4px 0 !important;
        }
        /* Unified Dark-Premium Category Card (Pure White Studio Frame Flush Top + Integrated Obsidian Footer) */
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-ce844de {
            background: linear-gradient(180deg, #161A24 0%, #10131B 100%) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 16px !important;
            overflow: hidden !important;
            gap: 0 !important;
            --gap: 0px !important;
            --row-gap: 0px !important;
            padding: 0 !important;
            --padding-top: 0px !important;
            --padding-right: 0px !important;
            --padding-bottom: 0px !important;
            --padding-left: 0px !important;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.36) !important;
            transition: transform 0.24s ease, border-color 0.24s ease, box-shadow 0.24s ease !important;
        }
        body.home .elementor-2197 .elementor-2500:hover .elementor-element.elementor-element-ce844de {
            border-color: rgba(182, 233, 37, 0.55) !important;
            transform: translateY(-4px) !important;
            box-shadow: 0 22px 44px rgba(0, 0, 0, 0.55) !important;
        }
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-ddbd9f1,
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-ddbd9f1 > .elementor-widget-container,
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-ddbd9f1 a {
            background-color: #FFFFFF !important;
            border: 0 !important;
            border-radius: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            aspect-ratio: 4 / 3 !important;
            transform: none !important;
        }
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-ddbd9f1 img {
            padding: 16px !important;
            transition: transform 0.35s ease !important;
        }
        body.home .elementor-2197 .elementor-2500:hover .elementor-element.elementor-element-ddbd9f1 img {
            transform: scale(1.06) !important;
        }
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-670a196 {
            padding: 14px 12px 15px !important;
            margin: 0 !important;
            border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-670a196 .elementor-heading-title {
            margin: 0 !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            letter-spacing: -0.01em !important;
        }
        body.home .elementor-2197 .elementor-2500 .elementor-element.elementor-element-670a196 .elementor-heading-title a {
            color: #F4F4F5 !important;
            font-weight: 600 !important;
            transition: color 0.2s ease !important;
        }
        body.home .elementor-2197 .elementor-2500:hover .elementor-element.elementor-element-670a196 .elementor-heading-title a {
            color: #B6E925 !important;
        }
        /* Sleek Dark-Glass Circular Arrows & Lime Active Pill */
        body.home .elementor-2197 .elementor-element-191cfe3 .elementor-swiper-button {
            width: 42px !important;
            height: 42px !important;
            border-radius: 50% !important;
            background: rgba(17, 21, 29, 0.92) !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.45) !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            transition: all 0.2s ease !important;
        }
        body.home .elementor-2197 .elementor-element-191cfe3 .elementor-swiper-button svg {
            width: 16px !important;
            height: 16px !important;
            fill: #FFFFFF !important;
        }
        body.home .elementor-2197 .elementor-element-191cfe3 .elementor-swiper-button:hover {
            background: #B6E925 !important;
            border-color: #B6E925 !important;
        }
        body.home .elementor-2197 .elementor-element-191cfe3 .elementor-swiper-button:hover svg {
            fill: #000000 !important;
        }
        body.home .elementor-2197 .elementor-element-191cfe3 .swiper-pagination-bullet {
            background: rgba(255, 255, 255, 0.24) !important;
            opacity: 1 !important;
            transition: width 0.2s ease, background-color 0.2s ease !important;
        }
        body.home .elementor-2197 .elementor-element-191cfe3 .swiper-pagination-bullet-active {
            background: #B6E925 !important;
            width: 20px !important;
            border-radius: 999px !important;
        }

        /* 5. BAND 6: POWERCYCLE + REPARACIÓN EDITORIAL SPLIT + TRUST GRID (7358a56) */
        body.home .site-content,
        body.home .site-content > .col-full,
        body.home #primary,
        body.home #main,
        body.home .site-main,
        body.home .hentry,
        body.home article.page,
        body.home .entry-content,
        body.home .elementor-2197 {
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
        }
        body.home .elementor-2197 .elementor-element-7358a56 {
            background-color: #F4F5F7 !important;
            padding-top: 16px !important;
            padding-bottom: 72px !important;
            margin-bottom: 0 !important;
            border-bottom: 1px solid #E4E6EB !important;
        }
        body.home .eco-min-section--editorial {
            padding-top: 56px !important;
            padding-bottom: 0 !important;
        }
        body.home .eco-min-split {
            align-items: stretch;
        }
        body.home .elementor-2197 .eco-min-panel--light {
            background: #FFFFFF !important;
            border: 1px solid #E4E6EB !important;
            border-radius: 16px !important;
            padding: 36px !important;
            justify-content: flex-start !important;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.05) !important;
        }
        body.home .eco-pc-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid #ECEEF2;
        }
        body.home .eco-min-pc-logo {
            max-width: 178px !important;
            margin: 0 !important;
        }
        body.home .eco-pc-tag {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #18181B;
            background: #F4F5F7;
            border: 1px solid #E4E6EB;
            padding: 5px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }
        body.home .eco-min-panel--light h3 {
            color: #0B0D11 !important;
            font-size: clamp(1.5rem, 2.2vw, 1.9rem) !important;
            font-weight: 700 !important;
            letter-spacing: -0.025em !important;
            margin: 0 0 12px !important;
        }
        body.home .eco-min-metrics {
            border-top: 0 !important;
            padding: 4px 0 28px !important;
            gap: 12px !important;
        }
        body.home .eco-pc-stat {
            background: #F8F9FB;
            border: 1px solid #E6E8EE;
            border-radius: 10px;
            padding: 14px 14px;
        }
        body.home .eco-pc-stat strong {
            font-size: 14.5px !important;
            margin-bottom: 2px;
        }
        body.home .eco-pc-stat span {
            font-size: 12px !important;
            color: #52525B !important;
        }
        body.home .eco-min-panel__footer {
            margin-top: auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid #ECEEF2;
        }
        body.home .eco-pc-subnote {
            color: #6B7280;
            font-size: 12.5px;
            font-weight: 500;
        }

        body.home .elementor-2197 .eco-min-panel--dark {
            background: linear-gradient(180deg, #13161D 0%, #0B0D11 100%) !important;
            border: 1px solid #232732 !important;
            border-radius: 16px !important;
            box-shadow: 0 16px 38px rgba(11, 13, 17, 0.14) !important;
        }
        body.home .eco-min-panel__photo {
            position: relative;
            height: 220px !important;
        }
        body.home .eco-min-panel__photo::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(11, 13, 17, 0.08) 0%, rgba(19, 22, 29, 0.72) 100%);
            pointer-events: none;
        }
        body.home .eco-lab-photo-tag {
            position: absolute;
            top: 16px;
            left: 16px;
            z-index: 2;
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #FFFFFF;
            background: rgba(11, 13, 17, 0.78);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.16);
            padding: 5px 10px;
            border-radius: 999px;
        }
        body.home .eco-min-panel__content {
            padding: 28px 32px 32px !important;
        }
        body.home .eco-min-panel__content p {
            margin-bottom: 20px !important;
        }
        body.home .eco-lab-steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 24px;
        }
        body.home .eco-lab-step {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 10px;
            padding: 11px 12px;
        }
        body.home .eco-lab-step span {
            display: block;
            color: #B6E925;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.1em;
            margin-bottom: 2px;
        }
        body.home .eco-lab-step strong {
            display: block;
            color: #F4F4F5;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.3;
        }
        body.home .eco-lab-b2b {
            color: #D4D4D8 !important;
            font-weight: 600 !important;
        }

        /* 3-Column Engineering Trust Strip */
        body.home .eco-trust-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-top: 24px;
        }
        body.home .eco-trust-card {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            background: #FFFFFF;
            border: 1px solid #E4E6EB;
            border-radius: 14px;
            padding: 22px 24px;
            text-decoration: none !important;
            transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }
        body.home .eco-trust-card--link:hover {
            border-color: #0B0D11;
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.07);
        }
        body.home .eco-trust-card__num {
            flex-shrink: 0;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #0B0D11;
            color: #B6E925;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        body.home .eco-trust-card h4 {
            color: #0B0D11;
            font-size: 14.5px;
            font-weight: 700;
            margin: 0 0 4px;
        }
        body.home .eco-trust-card p {
            color: #52525B;
            font-size: 13px;
            line-height: 1.55;
            margin: 0;
        }

        /* 6. BAND 7: FAQ ON HOME — EDITORIAL 2-COLUMN STICKY LAYOUT (#FFFFFF) */
        body.home section#preguntas-frecuentes {
            background-color: #FFFFFF !important;
            border-top: 0 !important;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
            padding: 80px 24px !important;
        }
        body.home section#preguntas-frecuentes .eco-faq-shell {
            max-width: 1340px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 0.38fr 0.62fr;
            gap: 48px;
            align-items: start;
        }
        body.home section#preguntas-frecuentes .eco-faq-aside {
            position: sticky;
            top: 98px;
            text-align: left;
        }
        body.home section#preguntas-frecuentes p {
            background-color: transparent !important;
        }
        body.home section#preguntas-frecuentes .eco-faq-aside__eyebrow {
            color: #6B7280 !important;
            background: transparent !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            letter-spacing: 0.2em !important;
            text-transform: uppercase !important;
            margin: 0 0 8px !important;
        }
        body.home section#preguntas-frecuentes .eco-faq-aside h2 {
            color: #0B0D11 !important;
            font-size: clamp(1.75rem, 2.5vw, 2.25rem) !important;
            font-weight: 700 !important;
            text-align: left !important;
            margin: 0 0 12px !important;
            letter-spacing: -0.025em !important;
        }
        body.home section#preguntas-frecuentes .eco-faq-aside__lead {
            color: #52525B !important;
            background: transparent !important;
            font-size: 0.94rem !important;
            line-height: 1.65 !important;
            margin: 0 0 24px !important;
        }
        body.home .eco-faq-support-card {
            background: linear-gradient(145deg, #11141B 0%, #0B0D11 100%);
            border: 1px solid #222631;
            border-radius: 16px;
            padding: 26px;
            color: #FFFFFF;
        }
        body.home .eco-faq-support-card strong {
            display: block;
            color: #FFFFFF;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.35;
            margin-bottom: 8px;
        }
        body.home .eco-faq-support-card p {
            color: #A1A7B3 !important;
            background: transparent !important;
            font-size: 13px !important;
            line-height: 1.55 !important;
            margin: 0 0 18px !important;
        }
        body.home .eco-faq-support-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        body.home .eco-faq-support-actions a {
            width: 100%;
            box-sizing: border-box;
        }

        body.home section#preguntas-frecuentes .max-w-4xl,
        body.home section#preguntas-frecuentes .bg-white {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            background: #FFFFFF !important;
            border: 1px solid #E4E6EB !important;
            border-radius: 16px !important;
            overflow: hidden !important;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.045) !important;
        }
        body.home section#preguntas-frecuentes #acordeon-wrapper {
            border-color: #E4E6EB !important;
        }
        body.home section#preguntas-frecuentes #acordeon-wrapper h4 {
            background-color: #FFFFFF !important;
            border-bottom: 1px solid #ECEEF2 !important;
            border-left: 3px solid transparent !important;
            color: #0B0D11 !important;
            padding: 20px 24px !important;
            transition: background-color 0.18s ease, border-left-color 0.18s ease !important;
        }
        body.home section#preguntas-frecuentes #acordeon-wrapper h4:hover {
            background-color: #F8F9FB !important;
            border-left-color: #B6E925 !important;
        }
        body.home section#preguntas-frecuentes #acordeon-wrapper h4 span {
            color: #0B0D11 !important;
            font-weight: 600 !important;
            font-size: 15px !important;
        }
        body.home section#preguntas-frecuentes #acordeon-wrapper h4 svg {
            color: #0B0D11 !important;
            flex-shrink: 0 !important;
        }
        body.home section#preguntas-frecuentes #acordeon-wrapper div[id^="content-"],
        body.home section#preguntas-frecuentes #acordeon-wrapper > div > div {
            color: #3F4652 !important;
            background-color: #F8F9FB !important;
            border-left: 3px solid #B6E925 !important;
            padding: 18px 24px !important;
        }
        body.home section#preguntas-frecuentes #acordeon-wrapper p {
            color: #3F4652 !important;
            background-color: transparent !important;
            font-size: 14px !important;
            line-height: 1.68 !important;
            margin: 0 !important;
        }

        /* SUBTLE HARDWARE-ACCELERATED SCROLL REVEAL */
        @media (prefers-reduced-motion: no-preference) {
            body.home.eco-motion-ready .eco-reveal {
                opacity: 0;
                transform: translateY(14px);
                transition: opacity 0.52s cubic-bezier(0.22, 1, 0.36, 1), transform 0.52s cubic-bezier(0.22, 1, 0.36, 1);
            }
            body.home.eco-motion-ready .eco-reveal.is-visible {
                opacity: 1;
                transform: none;
            }
        }

        /* RESPONSIVE TABLET & MOBILE */
        @media (max-width: 1120px) {
            body.home .eco-min-hero__grid {
                grid-template-columns: 1fr !important;
                gap: 32px !important;
                padding-bottom: 36px !important;
            }
            body.home .eco-min-featured-card--minimal {
                grid-template-columns: 1fr !important;
            }
            body.home .eco-min-featured-card--minimal .eco-fc-studio-media {
                order: -1;
                min-height: 270px;
            }
            body.home .eco-min-featured-card--minimal .eco-fc-studio-media::before {
                background: linear-gradient(180deg, transparent 50%, #0A0D12 100%);
            }
            body.home .eco-min-featured-card--minimal .eco-min-featured-card__copy {
                background: #0A0D12 !important;
            }
            body.home .eco-fc-volt-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            body.home section#preguntas-frecuentes .eco-faq-shell {
                grid-template-columns: 1fr;
                gap: 28px;
            }
            body.home section#preguntas-frecuentes .eco-faq-aside {
                position: static;
            }
        }
        @media (max-width: 900px) {
            body.home .eco-min-specs {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 16px !important;
            }
            body.home .eco-min-specs__item + .eco-min-specs__item {
                padding-left: 0;
                border-left: 0;
            }
            body.home .eco-trust-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 767px) {
            body.home .eco-min-hero {
                padding: 96px 18px 0 !important;
            }
            body.home .eco-hero-stage {
                max-width: 310px;
                margin: 0 auto;
            }
            body.home .eco-hero-tag {
                padding: 7px 10px;
            }
            body.home .eco-hero-tag strong {
                font-size: 11px;
            }
            body.home .eco-hero-tag--tl {
                top: 4%;
                left: 0;
            }
            body.home .eco-hero-tag--br {
                bottom: 4%;
                right: 0;
            }
            body.home .eco-min-specs {
                grid-template-columns: 1fr !important;
                gap: 14px !important;
            }
            body.home .eco-band-head,
            body.home .eco-min-section--solutions .eco-min-head {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
            }
            body.home .eco-min-section--solutions {
                padding-top: 48px !important;
            }
            body.home .eco-min-featured-card--minimal .eco-min-featured-card__copy {
                padding: 26px 20px !important;
            }
            body.home .eco-fc-volt-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            body.home .eco-fc-media-stage img {
                max-height: 220px;
            }
            body.home .elementor-2197 .elementor-element-332a62a,
            body.home .elementor-2197 .elementor-element-191cfe3,
            body.home .elementor-2197 .elementor-element-3464fe4 {
                padding-top: 48px !important;
                padding-bottom: 48px !important;
            }
            body.home .elementor-2197 .eco-min-panel--light,
            body.home .eco-min-panel__content {
                padding: 24px 20px !important;
            }
            body.home .eco-lab-steps {
                grid-template-columns: 1fr;
            }
            body.home section#preguntas-frecuentes {
                padding: 52px 16px !important;
            }
            body.home section#preguntas-frecuentes #acordeon-wrapper h4 {
                padding: 16px 18px !important;
            }
        }
    </style>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (!document.body.classList.contains('home')) return;

        // 1. Header elevation on scroll
        var onScroll = function () {
            if (window.scrollY > 24) document.body.classList.add('eco-scrolled');
            else document.body.classList.remove('eco-scrolled');
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        // 2. Progressive 2-column sticky editorial layout for Home FAQ (preserves all click listeners!)
        var faqSec = document.querySelector('section#preguntas-frecuentes');
        if (faqSec && !faqSec.querySelector('.eco-faq-shell')) {
            var h2 = faqSec.querySelector('h2');
            var acc = faqSec.querySelector('#acordeon-wrapper');
            var box = acc ? (acc.closest('.bg-white') || acc.parentElement) : null;
            if (h2 && box) {
                var shell = document.createElement('div');
                shell.className = 'eco-faq-shell';

                var aside = document.createElement('div');
                aside.className = 'eco-faq-aside';

                var eyebrow = document.createElement('p');
                eyebrow.className = 'eco-faq-aside__eyebrow';
                eyebrow.textContent = '06 / SOPORTE TÉCNICO';

                var lead = document.createElement('p');
                lead.className = 'eco-faq-aside__lead';
                lead.textContent = 'Resolvemos las dudas técnicas más frecuentes sobre formatos 18650 y 21700, celdas PowerCycle, packs estándar y servicio de laboratorio.';

                var card = document.createElement('div');
                card.className = 'eco-faq-support-card';
                card.innerHTML =
                    '<strong>¿Necesitas una batería a medida o diagnóstico técnico?</strong>' +
                    '<p>Nuestro equipo en España te orienta sobre voltaje, capacidad y compatibilidad antes de fabricar tu pack.</p>' +
                    '<div class="eco-faq-support-actions">' +
                    '<a href="https://ecolitio.com/producto/bateria-medida/" class="eco-min-btn eco-min-btn--primary">Configurar batería a medida</a>' +
                    '<a href="https://ecolitio.com/producto/reparaciones/" class="eco-min-btn eco-min-btn--outline">Consultar con laboratorio</a>' +
                    '</div>';

                aside.appendChild(eyebrow);
                aside.appendChild(h2);
                aside.appendChild(lead);
                aside.appendChild(card);

                var mainCol = document.createElement('div');
                mainCol.className = 'eco-faq-main';
                mainCol.appendChild(box);

                shell.appendChild(aside);
                shell.appendChild(mainCol);
                Array.prototype.slice.call(faqSec.children).forEach(function (ch) {
                    if (ch !== shell) ch.remove();
                });
                faqSec.appendChild(shell);
            }
        }

        // 3. Subtle IntersectionObserver reveal (never hides already-in-view content)
        if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var els = Array.prototype.slice.call(document.querySelectorAll('.eco-reveal'));
            document.body.classList.add('eco-motion-ready');
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
            els.forEach(function (el) {
                var r = el.getBoundingClientRect();
                if (r.top < window.innerHeight * 0.95) el.classList.add('is-visible');
                else io.observe(el);
            });
            // Safety fallback so nothing ever stays hidden
            setTimeout(function () {
                els.forEach(function (el) { el.classList.add('is-visible'); });
            }, 1400);
        }
    });
    </script>
    <?php
}, 1020);
/* ECOLITIO_HOME_ARCHITECTURAL_V2_END */

/* ECOLITIO_TIENDA_MINIMAL_START */
/**
 * EcoLitio Public Tienda (/tienda/, Template 2681) — Editorial Minimalist Storefront
 *
 * Strictly isolated from B2B taller roles via ecolitio_is_public_shopper():
 *   - Adds `eco-public-tienda` body class ONLY on public WooCommerce shop archive.
 *   - Provides 4 modular shortcodes embedded in Elementor template 2681:
 *       [ecolitio_tienda_hero]
 *       [ecolitio_tienda_cats_head]
 *       [ecolitio_tienda_products_toolbar]
 *       [ecolitio_tienda_bottom_cta]
 *   - All shortcodes return an empty string for B2B roles (taller_sabway,
 *     taller_del_patinete, taller_ecolife), preserving B2B shop views untouched.
 *
 * @package Ecolitio
 * @since   1.1.0
 */

/**
 * Determine whether the current request is the public /tienda/ shop archive.
 *
 * @return bool
 */
function ecolitio_is_public_tienda_view()
{
    return function_exists('is_shop')
        && is_shop()
        && function_exists('ecolitio_is_public_shopper')
        && ecolitio_is_public_shopper();
}

/**
 * Add dedicated `eco-public-tienda` body class strictly for public shoppers on /tienda/.
 */
add_filter('body_class', 'ecolitio_add_public_tienda_body_class', 25);
function ecolitio_add_public_tienda_body_class($classes)
{
    if (ecolitio_is_public_tienda_view()) {
        $classes[] = 'eco-public-tienda';
    }
    return $classes;
}

/**
 * Shortcode [ecolitio_tienda_hero]:
 * Balanced 2-column dark minimalist editorial hero matching EcoLitio's Home visual system:
 *   - Left: Brand kicker, lime-accented headline, concise lead, primary/secondary CTAs & quiet search.
 *   - Right: Seamless radial-feathered matte-black/brushed-steel/lime studio stage + 2 glass callouts.
 */
add_shortcode('ecolitio_tienda_hero', 'ecolitio_render_tienda_hero_shortcode');
function ecolitio_render_tienda_hero_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    global $wp_query;
    $total      = isset($wp_query->found_posts) ? (int) $wp_query->found_posts : 0;
    $ref_label  = $total > 0 ? sprintf('%d referencias · 10 familias', $total) : 'Catálogo técnico completo';
    $home_url   = esc_url(home_url('/'));
    $search_val = isset($_GET['s']) ? esc_attr(wp_unslash($_GET['s'])) : '';
    $hero_img   = esc_url(home_url('/wp-content/uploads/2026/11/ecolitio-tienda-catalogo-estudio.jpg'));

    ob_start();
    ?>
    <header class="eco-shop-hero" aria-label="Tienda oficial EcoLitio">
        <div class="eco-tienda-wrap eco-shop-hero__grid">
            <div class="eco-shop-hero__copy">
                <h1 class="eco-shop-hero__title">
                    Catálogo oficial de <span class="eco-lime-text">energía en litio.</span>
                </h1>
                <p class="eco-shop-hero__lead">
                    Baterías estándar y a medida, celdas PowerCycle verificadas una a una, electrónica BMS Daly y componentes técnicos de taller.
                </p>
                <div class="eco-shop-hero__actions">
                    <a href="#eco-tienda-catalogo" class="eco-min-btn eco-min-btn--primary">
                        <span>Explorar catálogo</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                    </a>
                    <a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-min-btn eco-min-btn--outline">
                        <span>Batería a medida</span>
                    </a>
                </div>

                <form class="eco-shop-search-inline" role="search" method="get" action="<?php echo $home_url; ?>">
                    <input type="hidden" name="post_type" value="product">
                    <label class="screen-reader-text" for="eco-tienda-search-input">Buscar productos en la tienda</label>
                    <span class="eco-shop-search-inline__icon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    </span>
                    <input
                        id="eco-tienda-search-input"
                        class="eco-shop-search-inline__input"
                        type="search"
                        name="s"
                        value="<?php echo $search_val; ?>"
                        placeholder="Buscar baterías, celdas 21700, BMS Daly, níquel..."
                        autocomplete="off"
                    >
                    <button type="submit" class="eco-shop-search-inline__btn" aria-label="Buscar">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </form>
            </div>

            <div class="eco-shop-hero__visual">
                <div class="eco-shop-stage">
                    <div class="eco-shop-stage__photo">
                        <img
                            src="<?php echo $hero_img; ?>"
                            alt="Pack de litio negro mate con acento verde EcoLitio, celdas 21700 en acero cepillado, níquel y BMS"
                            width="1200"
                            height="896"
                            fetchpriority="high"
                            decoding="async"
                        >
                    </div>
                    <div class="eco-shop-tag eco-shop-tag--tl">
                        <span>CATÁLOGO ACTIVO</span>
                        <strong><?php echo esc_html($ref_label); ?></strong>
                    </div>
                    <div class="eco-shop-tag eco-shop-tag--br">
                        <span>CONTROL Y ENVÍO</span>
                        <strong>Stock real · 24/48h</strong>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_tienda_cats_head]:
 * Restrained section header for the Categorías gallery.
 */
add_shortcode('ecolitio_tienda_cats_head', 'ecolitio_render_tienda_cats_head_shortcode');
function ecolitio_render_tienda_cats_head_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    ob_start();
    ?>
    <div class="eco-shop-sec-head eco-shop-sec-head--cats">
        <div class="eco-shop-sec-head__left">
            <h2 class="eco-shop-sec-head__title">Categorías</h2>
            <span class="eco-shop-sec-head__count">10 familias</span>
        </div>
        <a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-shop-sec-head__link">
            <span>Configurar batería a medida</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </a>
        <span class="eco-shop-swipe-hint" aria-hidden="true">Desliza →</span>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_tienda_products_toolbar]:
 * Clean products section header + live WooCommerce count + native ?orderby= sort selector.
 */
add_shortcode('ecolitio_tienda_products_toolbar', 'ecolitio_render_tienda_products_toolbar_shortcode');
function ecolitio_render_tienda_products_toolbar_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    global $wp_query;

    $total     = isset($wp_query->found_posts) ? (int) $wp_query->found_posts : 0;
    $per_page  = isset($wp_query->query_vars['posts_per_page']) ? (int) $wp_query->query_vars['posts_per_page'] : 12;
    $paged     = max(1, (int) get_query_var('paged', 1));
    $max_pages = isset($wp_query->max_num_pages) ? max(1, (int) $wp_query->max_num_pages) : 1;

    if ($per_page <= 0) {
        $per_page = 12;
    }

    $first = $total > 0 ? (($paged - 1) * $per_page) + 1 : 0;
    $last  = $total > 0 ? min($total, $paged * $per_page) : 0;

    $current_orderby = isset($_GET['orderby']) ? sanitize_text_field(wp_unslash($_GET['orderby'])) : 'menu_order';
    $orderby_options = array(
        'menu_order' => 'Destacados',
        'price'      => 'Precio: menor a mayor',
        'price-desc' => 'Precio: mayor a menor',
        'date'       => 'Novedades',
        'popularity' => 'Más populares',
    );
    if (!array_key_exists($current_orderby, $orderby_options)) {
        $current_orderby = 'menu_order';
    }

    $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/tienda/');

    if ($total > 0) {
        $summary_text = sprintf('Mostrando %d–%d de %d artículos', $first, $last, $total);
        if ($max_pages > 1) {
            $summary_text .= sprintf(' · Página %d de %d', $paged, $max_pages);
        }
    } else {
        $summary_text = 'Catálogo general';
    }

    ob_start();
    ?>
    <div id="eco-tienda-catalogo" class="eco-shop-toolbar">
        <div class="eco-shop-toolbar__left">
            <h2 class="eco-shop-toolbar__title">Productos</h2>
            <p class="eco-tienda-result-count"><?php echo esc_html($summary_text); ?></p>
        </div>

        <form class="eco-tienda-sort-form" method="get" action="<?php echo esc_url($shop_url); ?>#eco-tienda-catalogo">
            <label for="eco-tienda-orderby" class="eco-tienda-sort-label">Ordenar</label>
            <select id="eco-tienda-orderby" name="orderby" class="eco-tienda-sort-select" aria-label="Ordenar productos de la tienda">
                <?php foreach ($orderby_options as $val => $label) : ?>
                    <option value="<?php echo esc_attr($val); ?>" <?php selected($current_orderby, $val); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($current_orderby !== 'menu_order') : ?>
                <a href="<?php echo esc_url($shop_url); ?>#eco-tienda-catalogo" class="eco-tienda-reset-link">Restablecer</a>
            <?php endif; ?>
        </form>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_tienda_bottom_cta]:
 * Restrained matte obsidian editorial strip for custom batteries & laboratory repairs.
 */
add_shortcode('ecolitio_tienda_bottom_cta', 'ecolitio_render_tienda_bottom_cta_shortcode');
function ecolitio_render_tienda_bottom_cta_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    ob_start();
    ?>
    <section class="eco-shop-custom-band" aria-label="Baterías a medida y reparación">
        <div class="eco-tienda-wrap">
            <div class="eco-shop-custom-card">
                <div class="eco-shop-custom-card__copy">
                    <h2>¿Necesitas una batería a medida?</h2>
                    <p>Ensamblamos packs de 24V a 72V adaptados a las medidas de tu vehículo y diagnosticamos baterías en nuestro taller en España.</p>
                </div>
                <div class="eco-shop-custom-card__actions">
                    <a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-min-btn eco-min-btn--primary">
                        <span>Configurar a medida</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                    <a href="<?php echo esc_url(home_url('/producto/reparaciones/')); ?>" class="eco-min-btn eco-min-btn--outline">
                        <span>Reparar batería</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

add_action('wp_head', function () {
    if (!ecolitio_is_public_tienda_view()) {
        return;
    }
    ?>
    <style id="ecolitio-public-tienda-css">
/**
 * EcoLitio Public Tienda (/tienda/, Template 2681) — Editorial Minimalist Storefront
 *
 * Scoped 100% under `body.eco-public-tienda` (applied ONLY when is_shop() &&
 * ecolitio_is_public_shopper()) so B2B workshop portals (taller_sabway,
 * taller_del_patinete, taller_ecolife) remain 100% untouched.
 *
 * Visual Architecture (Zero clutter, zero glow/grid effects, pure gallery clarity):
 *   1. Crisp Obsidian Sticky Header (#09090B)
 *   2. Pure White Gallery Masthead (#FFFFFF) — Breadcrumb + Typographic H1 + Quiet Search
 *   3. Seamless Categories Gallery (#FFFFFF) — 5x2 Soft Stone Plinths (#F4F5F7, multiply blend)
 *   4. Platinum Catalog Surface (#F4F5F7) — Clean Toolbar + 4-Col Pure White Product Cards
 *   5. Matte Obsidian Custom-Pack Strip (#111318) -> Obsidian Footer (#070709)
 *
 * @package Ecolitio
 * @since   1.1.0
 */

body.eco-public-tienda {
    scroll-behavior: smooth;
    background-color: #FFFFFF !important;
}

/* ============================================================================
   0. CLEAN OBSIDIAN STICKY HEADER VIA ::before (Preserves unclipped mini-cart)
   ============================================================================ */
body.eco-public-tienda .elementor-2540 .eco-public-header-bar {
    position: relative !important;
    background: transparent !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
    transition: border-color 0.22s ease !important;
}

body.eco-public-tienda .elementor-2540 .eco-public-header-bar > * {
    position: relative;
    z-index: 2;
}

body.eco-public-tienda .elementor-2540 .eco-public-header-bar::before {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(5, 9, 11, 0.86);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    z-index: 1;
    pointer-events: none;
    transition: background-color 0.22s ease, box-shadow 0.22s ease;
}

body.eco-public-tienda.eco-scrolled .elementor-2540 .eco-public-header-bar {
    border-bottom-color: rgba(255, 255, 255, 0.12) !important;
}

body.eco-public-tienda.eco-scrolled .elementor-2540 .eco-public-header-bar::before {
    background: rgba(5, 9, 11, 0.96);
    box-shadow: 0 8px 26px rgba(0, 0, 0, 0.36);
}

/* ============================================================================
   1. FULL-BLEED RESET ON TEMPLATE 2681 & HIDE LEGACY RAW HEADINGS (PUBLIC ONLY)
   ============================================================================ */
body.eco-public-tienda .site-content,
body.eco-public-tienda .site-content > .col-full,
body.eco-public-tienda #primary,
body.eco-public-tienda #main,
body.eco-public-tienda .site-main,
body.eco-public-tienda .elementor-2681 {
    margin: 0 !important;
    padding: 0 !important;
    max-width: 100% !important;
    width: 100% !important;
    background-color: #FFFFFF !important;
}

body.eco-public-tienda .elementor-2681 > .elementor-element.elementor-element-7a4bb7f9 {
    width: 100% !important;
    max-width: 100% !important;
    --content-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    --padding-top: 0px !important;
    --padding-right: 0px !important;
    --padding-bottom: 0px !important;
    --padding-left: 0px !important;
    --gap: 0px !important;
    gap: 0 !important;
}

body.eco-public-tienda .elementor-2681 > .elementor-element.elementor-element-7a4bb7f9 > .e-con-inner {
    width: 100% !important;
    max-width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
    gap: 0 !important;
    --gap: 0px !important;
    --row-gap: 0px !important;
}

body.eco-public-tienda .elementor-2681 .elementor-element-eb50a12,
body.eco-public-tienda .elementor-2681 .elementor-element-c321685,
body.eco-public-tienda .elementor-2681 .elementor-element-cd537d5 {
    display: none !important;
}

body.eco-public-tienda .elementor-2681 .elementor-widget-shortcode,
body.eco-public-tienda .elementor-2681 .elementor-widget-shortcode > .elementor-widget-container,
body.eco-public-tienda .elementor-2681 .elementor-widget-shortcode .elementor-shortcode {
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
}

body.eco-public-tienda .eco-tienda-wrap {
    max-width: 1340px;
    width: 100%;
    margin: 0 auto;
    padding: 0 24px;
    box-sizing: border-box;
}

/* ============================================================================
   2. BALANCED 2-COLUMN DARK STUDIO HERO (MATCHING HOME VISUAL SYSTEM)
   ============================================================================ */
body.eco-public-tienda .eco-shop-hero {
    position: relative;
    width: 100%;
    padding: 98px 0 38px;
    font-family: "Poppins", sans-serif;
    background-color: #0A0C10;
    background-image:
        radial-gradient(ellipse 46% 68% at 73% 50%, rgba(182, 233, 37, 0.085) 0%, rgba(182, 233, 37, 0.02) 44%, transparent 72%),
        radial-gradient(ellipse 44% 52% at 14% 18%, rgba(255, 255, 255, 0.04) 0%, transparent 62%),
        linear-gradient(180deg, #0E1117 0%, #090B0E 100%);
    border-bottom: 1px solid #1B2028;
    overflow: hidden;
    box-sizing: border-box;
}

body.eco-public-tienda .eco-shop-hero__grid {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: 1.04fr 0.96fr;
    gap: 44px;
    align-items: center;
}

body.eco-public-tienda .eco-shop-hero__copy {
    max-width: 560px;
}

body.eco-public-tienda .eco-shop-kicker {
    display: inline-flex;
    align-items: center;
    gap: 11px;
    color: #9CA3AF;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    margin: 0 0 14px;
}

body.eco-public-tienda .eco-shop-kicker__bar {
    display: inline-block;
    width: 22px;
    height: 2px;
    background: #B6E925;
    border-radius: 2px;
    flex-shrink: 0;
}

body.eco-public-tienda .eco-shop-hero__title {
    color: #FFFFFF;
    font-size: clamp(2.15rem, 3.35vw, 3.1rem);
    font-weight: 700;
    letter-spacing: -0.035em;
    line-height: 1.07;
    margin: 0 0 14px;
}

body.eco-public-tienda .eco-shop-hero__lead {
    color: #B4BCC8;
    font-size: 0.96rem;
    font-weight: 400;
    line-height: 1.62;
    max-width: 500px;
    margin: 0 0 24px;
}

body.eco-public-tienda .eco-shop-hero__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}

body.eco-public-tienda .eco-shop-hero__actions .eco-min-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 9px !important;
    padding: 12px 22px !important;
    font-size: 14px !important;
}

body.eco-public-tienda .eco-shop-hero__actions .eco-min-btn:hover svg {
    transform: translateY(2px);
}

/* Understated Inline Store Search */
body.eco-public-tienda .eco-shop-search-inline {
    display: flex;
    align-items: center;
    width: 100%;
    max-width: 455px;
    height: 44px;
    margin-top: 22px;
    padding: 0 5px 0 14px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.11);
    border-radius: 10px;
    box-sizing: border-box;
    transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
}

body.eco-public-tienda .eco-shop-search-inline:focus-within {
    background: rgba(255, 255, 255, 0.06);
    border-color: rgba(182, 233, 37, 0.72);
    box-shadow: 0 0 0 3px rgba(182, 233, 37, 0.12);
}

body.eco-public-tienda .eco-shop-search-inline__icon {
    color: #848B98;
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
    margin-right: 9px;
}

body.eco-public-tienda .eco-shop-search-inline__input {
    flex: 1 1 auto;
    min-width: 0;
    background: transparent !important;
    border: 0 !important;
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13px !important;
    font-weight: 400 !important;
    height: 38px !important;
    padding: 0 6px 0 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
}

body.eco-public-tienda .eco-shop-search-inline__input::placeholder {
    color: #747B89 !important;
}

body.eco-public-tienda .eco-shop-search-inline__btn {
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 7px;
    background: rgba(255, 255, 255, 0.09) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    color: #FFFFFF !important;
    padding: 0 !important;
    cursor: pointer;
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
}

body.eco-public-tienda .eco-shop-search-inline__btn:hover {
    background: #B6E925 !important;
    border-color: #B6E925 !important;
    color: #000000 !important;
}

/* Right Studio Hardware Stage (Seamless Radial Feather + Signature Glass Tags) */
body.eco-public-tienda .eco-shop-hero__visual {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

body.eco-public-tienda .eco-shop-stage {
    position: relative;
    width: 100%;
    max-width: 560px;
    display: flex;
    align-items: center;
    justify-content: center;
}

body.eco-public-tienda .eco-shop-stage__photo {
    width: 100%;
    aspect-ratio: 4 / 2.85;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    -webkit-mask-image: radial-gradient(ellipse 73% 72% at 50% 52%, #000 46%, rgba(0, 0, 0, 0.58) 70%, transparent 92%);
    mask-image: radial-gradient(ellipse 73% 72% at 50% 52%, #000 46%, rgba(0, 0, 0, 0.58) 70%, transparent 92%);
}

body.eco-public-tienda .eco-shop-stage__photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: 50% 56%;
    display: block;
    transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
}

body.eco-public-tienda .eco-shop-stage:hover .eco-shop-stage__photo img {
    transform: scale(1.03);
}

body.eco-public-tienda .eco-shop-tag {
    position: absolute;
    z-index: 3;
    background: rgba(13, 16, 22, 0.84);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 10px;
    padding: 9px 13px;
    box-shadow: 0 14px 32px rgba(0, 0, 0, 0.44);
    font-family: "Poppins", sans-serif;
}

body.eco-public-tienda .eco-shop-tag span {
    display: block;
    color: #9CA3AF;
    font-size: 9.5px;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    margin-bottom: 2px;
}

body.eco-public-tienda .eco-shop-tag strong {
    display: block;
    color: #FFFFFF;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

body.eco-public-tienda .eco-shop-tag--tl {
    top: 4%;
    left: -1%;
    border-left: 2px solid #B6E925;
}

body.eco-public-tienda .eco-shop-tag--br {
    bottom: 4%;
    right: -1%;
    border-left: 2px solid rgba(255, 255, 255, 0.35);
}

/* ============================================================================
   3. CATEGORÍAS GALLERY (8f629a8, #FFFFFF + SOFT STONE STUDIO PLINTHS)
   ============================================================================ */
body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-8f629a8 {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 32px 0 44px !important;
    align-items: stretch !important;
    gap: 0 !important;
    --gap: 0px !important;
    --row-gap: 0px !important;
    background: #FFFFFF !important;
    border-bottom: 1px solid #E6E8EE !important;
    box-sizing: border-box !important;
}

body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-8f629a8 > .e-con-inner,
body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-8f629a8 > .elementor-widget {
    max-width: 1340px !important;
    width: 100% !important;
    margin-left: auto !important;
    margin-right: auto !important;
    padding-left: 24px !important;
    padding-right: 24px !important;
    box-sizing: border-box !important;
}

body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-8f629a8 > .e-con-inner > .elementor-widget {
    padding-left: 0 !important;
    padding-right: 0 !important;
}

body.eco-public-tienda .eco-shop-sec-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 18px;
    font-family: "Poppins", sans-serif;
}

body.eco-public-tienda .eco-shop-sec-head__left {
    display: flex;
    align-items: baseline;
    gap: 12px;
}

body.eco-public-tienda .eco-shop-sec-head__title {
    color: #0B0D11;
    font-size: 1.15rem;
    font-weight: 600;
    letter-spacing: -0.02em;
    margin: 0;
}

body.eco-public-tienda .eco-shop-sec-head__count {
    color: #8A8F9B;
    font-size: 13px;
    font-weight: 500;
}

body.eco-public-tienda .eco-shop-sec-head__link {
    display: inline-flex !important;
    align-items: center;
    gap: 6px;
    color: #0B0D11 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    padding-bottom: 2px;
    border-bottom: 1.5px solid #B6E925;
    transition: gap 0.18s ease, opacity 0.18s ease;
}

body.eco-public-tienda .eco-shop-sec-head__link:hover {
    gap: 9px;
}

body.eco-public-tienda .eco-shop-swipe-hint {
    display: none;
    color: #52525B;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

/* 5x2 Seamless Category Tiles (Template 2500 — objects float on #F4F5F7 plinths!) */
body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-ffcb656 .elementor-loop-container.elementor-grid {
    display: grid !important;
    grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    gap: 14px !important;
    align-items: stretch !important;
}

body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-ffcb656 .e-loop-item {
    display: flex !important;
    width: 100% !important;
    margin: 0 !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 {
    width: 100% !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-ce844de {
    width: 100% !important;
    height: 100% !important;
    background: #F4F5F7 !important;
    border: 1px solid #ECEEF2 !important;
    border-radius: 14px !important;
    overflow: hidden !important;
    gap: 0 !important;
    --gap: 0px !important;
    --row-gap: 0px !important;
    padding: 0 !important;
    --padding-top: 0px !important;
    --padding-right: 0px !important;
    --padding-bottom: 0px !important;
    --padding-left: 0px !important;
    box-shadow: none !important;
    transition: transform 0.22s ease, border-color 0.22s ease, background-color 0.22s ease, box-shadow 0.22s ease !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-ce844de > .e-con-inner {
    padding: 0 !important;
    gap: 0 !important;
    --gap: 0px !important;
    width: 100% !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500:hover .elementor-element.elementor-element-ce844de {
    background: #FFFFFF !important;
    border-color: #0B0D11 !important;
    transform: translateY(-3px) !important;
    box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08) !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-ddbd9f1,
body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-ddbd9f1 > .elementor-widget-container,
body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-ddbd9f1 a {
    background-color: transparent !important;
    border: 0 !important;
    border-radius: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    box-shadow: none !important;
    aspect-ratio: 16 / 9.5 !important;
    width: 100% !important;
    min-height: 0 !important;
    transform: none !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-ddbd9f1 img {
    padding: 14px 18px 4px !important;
    background-color: transparent !important;
    object-fit: contain !important;
    mix-blend-mode: multiply !important;
    filter: none !important;
    transition: transform 0.34s cubic-bezier(0.22, 1, 0.36, 1) !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500:hover .elementor-element.elementor-element-ddbd9f1 img {
    transform: scale(1.06) !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-670a196 {
    padding: 8px 12px 13px !important;
    margin: 0 !important;
    border-top: 0 !important;
    background: transparent !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-670a196 .elementor-heading-title {
    margin: 0 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    letter-spacing: -0.015em !important;
    line-height: 1.3 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-670a196 .elementor-heading-title a {
    color: #18181B !important;
    font-weight: 600 !important;
    transition: color 0.18s ease !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2500:hover .elementor-element.elementor-element-670a196 .elementor-heading-title a {
    color: #000000 !important;
}

/* ============================================================================
   4. PRODUCTOS CATALOG (6cce55f, SOFT PLATINUM #F4F5F7 + 4-COL WHITE CARDS)
   ============================================================================ */
body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-6cce55f {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 46px 0 42px !important;
    align-items: stretch !important;
    gap: 0 !important;
    --gap: 0px !important;
    --row-gap: 0px !important;
    background-color: #F4F5F7 !important;
    box-sizing: border-box !important;
}

body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-6cce55f > .e-con-inner,
body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-6cce55f > .elementor-widget {
    max-width: 1340px !important;
    width: 100% !important;
    margin-left: auto !important;
    margin-right: auto !important;
    padding-left: 24px !important;
    padding-right: 24px !important;
    box-sizing: border-box !important;
}

body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-6cce55f > .e-con-inner > .elementor-widget {
    padding-left: 0 !important;
    padding-right: 0 !important;
}

body.eco-public-tienda #eco-tienda-catalogo {
    scroll-margin-top: 92px;
}

body.eco-public-tienda .eco-shop-toolbar {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    padding-bottom: 18px;
    border-bottom: 1px solid #E2E5EC;
    margin-bottom: 26px;
    font-family: "Poppins", sans-serif;
}

body.eco-public-tienda .eco-shop-toolbar__title {
    color: #0B0D11;
    font-size: clamp(1.45rem, 2.1vw, 1.8rem);
    font-weight: 700;
    letter-spacing: -0.028em;
    line-height: 1.15;
    margin: 0 0 4px;
}

body.eco-public-tienda .eco-tienda-result-count {
    color: #6B7280;
    font-size: 13px;
    font-weight: 500;
    margin: 0;
}

body.eco-public-tienda .eco-tienda-sort-form {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

body.eco-public-tienda .eco-tienda-sort-label {
    color: #52525B;
    font-size: 12.5px;
    font-weight: 600;
    white-space: nowrap;
}

body.eco-public-tienda select.eco-tienda-sort-select {
    color-scheme: light !important;
    width: auto !important;
    min-width: 210px !important;
    min-height: 40px !important;
    background-color: #FFFFFF !important;
    color: #0B0D11 !important;
    border: 1px solid #D5D9E2 !important;
    border-radius: 9px !important;
    padding: 8px 36px 8px 14px !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03) !important;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%230B0D11' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
    background-repeat: no-repeat !important;
    background-position: right 12px center !important;
    background-size: 13px 13px !important;
}

body.eco-public-tienda select.eco-tienda-sort-select:hover,
body.eco-public-tienda select.eco-tienda-sort-select:focus {
    background-color: #FFFFFF !important;
    border-color: #0B0D11 !important;
    box-shadow: 0 0 0 3px rgba(11, 13, 17, 0.07) !important;
}

body.eco-public-tienda select.eco-tienda-sort-select option {
    background-color: #FFFFFF !important;
    color: #0B0D11 !important;
}

body.eco-public-tienda .eco-tienda-reset-link {
    color: #52525B !important;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: underline !important;
    text-underline-offset: 3px;
    white-space: nowrap;
}

body.eco-public-tienda .eco-tienda-reset-link:hover {
    color: #0B0D11 !important;
}

/* 4-Column Product Grid (4247e4ea) */
body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-4247e4ea .elementor-loop-container.elementor-grid {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 20px !important;
    align-items: stretch !important;
}

body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-4247e4ea .e-loop-item {
    display: flex !important;
    margin: 0 !important;
}

/* Pure White Architectural Product Cards (Loop Item 2484) */
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-66b5993 {
    position: relative !important;
    background-color: #FFFFFF !important;
    border: 1px solid #E5E8EF !important;
    border-radius: 15px !important;
    box-shadow: 0 3px 14px rgba(15, 23, 42, 0.035) !important;
    overflow: hidden !important;
    transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-eco9bdg {
    position: absolute !important;
    top: 12px !important;
    left: 12px !important;
    width: auto !important;
    max-width: none !important;
    z-index: 6 !important;
    margin: 0 !important;
    padding: 0 !important;
    pointer-events: none !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-eco9bdg .elementor-shortcode {
    width: auto !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-66b5993:hover {
    border-color: #0B0D11 !important;
    transform: translateY(-4px) !important;
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.09) !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-9a29317 {
    aspect-ratio: 16 / 10.8 !important;
    background: #F8F9FB !important;
    border-bottom: 1px solid #EEF0F5 !important;
    padding: 18px 20px !important;
    box-sizing: border-box !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-9a29317 img {
    border: 0 !important;
    mix-blend-mode: multiply !important;
    filter: none !important;
    transition: transform 0.36s cubic-bezier(0.22, 1, 0.36, 1) !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-66b5993:hover .elementor-element-9a29317 img {
    transform: scale(1.05) !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-777723e {
    padding: 16px 18px 10px !important;
    gap: 6px !important;
    background: #FFFFFF !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-b8c190b a {
    color: #0B0D11 !important;
    font-weight: 600 !important;
    font-size: 14px !important;
    line-height: 1.38 !important;
    min-height: 2.76em !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-66b5993:hover .elementor-element-b8c190b a {
    color: #000000 !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price span,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price bdi,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price .woocommerce-Price-amount,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price .woocommerce-Price-currencySymbol,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price span,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price bdi {
    color: #0B0D11 !important;
    font-size: 17px !important;
    font-weight: 700 !important;
    line-height: 1.25 !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price del,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price del span,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price del bdi,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price del,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price del span,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price del bdi {
    color: #71717A !important;
    font-size: 13px !important;
    font-weight: 400 !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price ins,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price ins {
    display: inline-flex !important;
    align-items: center !important;
    color: #0B0D11 !important;
    background: rgba(182, 233, 37, 0.34) !important;
    padding: 3px 7px !important;
    border-radius: 6px !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
    text-decoration: none !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price ins span,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price ins bdi,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price ins span,
body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price ins bdi {
    color: #0B0D11 !important;
    background: transparent !important;
    padding: 0 !important;
    border-radius: 0 !important;
    font-weight: 700 !important;
    text-decoration: none !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-84441c3 {
    padding: 4px 18px 18px !important;
    background: #FFFFFF !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-action-btn {
    background: #F4F5F7 !important;
    border: 1px solid #E5E8EF !important;
    border-radius: 9px !important;
    color: #0B0D11 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    padding: 10px 14px !important;
}

body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-66b5993:hover .eco-card-action-btn,
body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-action-btn:hover {
    background: #0B0D11 !important;
    border-color: #0B0D11 !important;
    color: #B6E925 !important;
}

/* Minimalist Pagination */
body.eco-public-tienda .elementor-2681 .elementor-pagination {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    margin-top: 38px !important;
}

body.eco-public-tienda .elementor-2681 .elementor-pagination .page-numbers {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 40px !important;
    height: 40px !important;
    padding: 0 15px !important;
    border-radius: 9px !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    line-height: 1 !important;
    background: #FFFFFF !important;
    border: 1px solid #DCE0E8 !important;
    color: #18181B !important;
    text-decoration: none !important;
    transition: all 0.18s ease !important;
}

body.eco-public-tienda .elementor-2681 .elementor-pagination .page-numbers:hover {
    border-color: #0B0D11 !important;
    color: #0B0D11 !important;
}

body.eco-public-tienda .elementor-2681 .elementor-pagination .page-numbers.current {
    background: #0B0D11 !important;
    border-color: #0B0D11 !important;
    color: #B6E925 !important;
}

body.eco-public-tienda .elementor-2681 .elementor-pagination .page-numbers.disabled {
    opacity: 0.45 !important;
    pointer-events: none !important;
}

/* ============================================================================
   5. MATTE OBSIDIAN BOTTOM CUSTOM-PACK STRIP (Zero glows, pure restraint)
   ============================================================================ */
body.eco-public-tienda .eco-shop-custom-band {
    width: 100%;
    background-color: #F4F5F7;
    padding: 10px 0 64px;
    font-family: "Poppins", sans-serif;
    box-sizing: border-box;
}

body.eco-public-tienda .eco-shop-custom-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 32px;
    padding: 34px 40px;
    border-radius: 16px;
    background: #111318;
    border: 1px solid #20242E;
}

body.eco-public-tienda .eco-shop-custom-card__copy {
    max-width: 620px;
}

body.eco-public-tienda .eco-shop-custom-card__copy h2 {
    color: #FFFFFF;
    font-size: clamp(1.3rem, 2vw, 1.65rem);
    font-weight: 600;
    letter-spacing: -0.022em;
    line-height: 1.2;
    margin: 0 0 8px;
}

body.eco-public-tienda .eco-shop-custom-card__copy p {
    color: #A1A7B3;
    font-size: 0.92rem;
    line-height: 1.58;
    margin: 0;
}

body.eco-public-tienda .eco-shop-custom-card__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}

body.eco-public-tienda .eco-shop-custom-card__actions .eco-min-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 10px !important;
    white-space: nowrap;
}

/* ============================================================================
   6. RESPONSIVE BREAKPOINTS (LAPTOP, TABLET & MOBILE)
   ============================================================================ */
@media (max-width: 1180px) {
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-4247e4ea .elementor-loop-container.elementor-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    }

    body.eco-public-tienda .eco-shop-custom-card {
        flex-direction: column;
        align-items: flex-start;
        padding: 28px;
    }
}

@media (max-width: 1024px) {
    body.eco-public-tienda .eco-shop-hero {
        padding: 86px 0 32px;
    }

    body.eco-public-tienda .eco-shop-hero__grid {
        grid-template-columns: 1fr;
        gap: 28px;
    }

    body.eco-public-tienda .eco-shop-hero__copy {
        max-width: 100%;
    }

    body.eco-public-tienda .eco-shop-search-inline {
        max-width: 100%;
    }

    body.eco-public-tienda .eco-shop-stage {
        max-width: 480px;
        margin: 0 auto;
    }

    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-ffcb656 .elementor-loop-container.elementor-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 12px !important;
    }
}

@media (max-width: 819px) {
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-4247e4ea .elementor-loop-container.elementor-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px !important;
    }
}

@media (max-width: 767px) {
    body.eco-public-tienda .eco-tienda-wrap,
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-8f629a8 > .e-con-inner,
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-8f629a8 > .elementor-widget,
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-6cce55f > .e-con-inner,
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-6cce55f > .elementor-widget {
        padding-left: 16px !important;
        padding-right: 16px !important;
    }

    body.eco-public-tienda .eco-shop-hero {
        padding: 78px 0 26px;
    }

    body.eco-public-tienda .eco-shop-hero__grid {
        gap: 20px;
    }

    body.eco-public-tienda .eco-shop-hero__visual {
        order: -1;
    }

    body.eco-public-tienda .eco-shop-stage {
        max-width: 340px;
    }

    body.eco-public-tienda .eco-shop-stage__photo {
        aspect-ratio: 4 / 2.6;
    }

    body.eco-public-tienda .eco-shop-tag {
        padding: 6px 10px;
    }

    body.eco-public-tienda .eco-shop-tag span {
        font-size: 8.5px;
    }

    body.eco-public-tienda .eco-shop-tag strong {
        font-size: 10.5px;
    }

    body.eco-public-tienda .eco-shop-tag--tl {
        top: 0;
        left: 0;
    }

    body.eco-public-tienda .eco-shop-tag--br {
        bottom: -6px;
        right: 0;
    }

    body.eco-public-tienda .eco-shop-hero__title {
        font-size: 1.9rem;
        margin-bottom: 10px;
    }

    body.eco-public-tienda .eco-shop-hero__lead {
        font-size: 0.88rem;
        margin-bottom: 18px;
    }

    body.eco-public-tienda .eco-shop-hero__actions {
        gap: 10px;
    }

    body.eco-public-tienda .eco-shop-hero__actions .eco-min-btn {
        padding: 11px 16px !important;
        font-size: 13px !important;
        flex: 1 1 auto;
    }

    body.eco-public-tienda .eco-shop-search-inline {
        margin-top: 16px;
    }

    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-8f629a8 {
        padding: 22px 0 26px !important;
    }

    body.eco-public-tienda .eco-shop-sec-head__link,
    body.eco-public-tienda .eco-shop-sec-head__count {
        display: none !important;
    }

    body.eco-public-tienda .eco-shop-swipe-hint {
        display: inline-block;
    }

    /* Mobile Categories: Horizontal Touch Carousel */
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-ffcb656 .elementor-loop-container.elementor-grid {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        scroll-snap-type: x mandatory !important;
        -webkit-overflow-scrolling: touch !important;
        scrollbar-width: none !important;
        gap: 10px !important;
        padding-bottom: 2px !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-ffcb656 .elementor-loop-container.elementor-grid::-webkit-scrollbar {
        display: none !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-ffcb656 .e-loop-item {
        flex: 0 0 134px !important;
        width: 134px !important;
        scroll-snap-align: start !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-ddbd9f1 img {
        padding: 10px 12px 2px !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-670a196 {
        padding: 6px 8px 10px !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2500 .elementor-element.elementor-element-670a196 .elementor-heading-title {
        font-size: 12px !important;
    }

    /* Mobile Products & Sort Toolbar */
    body.eco-public-tienda .elementor-2681 .elementor-element.elementor-element-6cce55f {
        padding: 28px 0 28px !important;
    }

    body.eco-public-tienda .eco-shop-toolbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        padding-bottom: 14px;
        margin-bottom: 16px;
    }

    body.eco-public-tienda .eco-tienda-sort-form {
        width: 100%;
    }

    body.eco-public-tienda select.eco-tienda-sort-select {
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-9a29317 {
        aspect-ratio: 1 / 1 !important;
        padding: 12px !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-777723e {
        padding: 12px 12px 8px !important;
        gap: 5px !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title,
    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-b8c190b a {
        font-size: 12.5px !important;
        line-height: 1.35 !important;
        min-height: 2.7em !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price,
    body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price span,
    body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-price .price bdi,
    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price,
    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price span,
    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element-eco9prc .price bdi {
        font-size: 14px !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2484 .elementor-element.elementor-element-84441c3 {
        padding: 2px 12px 12px !important;
    }

    body.eco-public-tienda .elementor-2681 .elementor-2484 .eco-card-action-btn {
        padding: 8px 10px !important;
        font-size: 12px !important;
    }

    body.eco-public-tienda .eco-shop-custom-band {
        padding: 6px 0 40px;
    }

    body.eco-public-tienda .eco-shop-custom-card {
        padding: 24px 20px;
        gap: 18px;
    }

    body.eco-public-tienda .eco-shop-custom-card__actions {
        width: 100%;
    }

    body.eco-public-tienda .eco-shop-custom-card__actions a {
        width: 100%;
        box-sizing: border-box;
    }
}
    </style>
    <?php
}, 1025);

add_action('wp_footer', function () {
    if (!ecolitio_is_public_tienda_view()) {
        return;
    }
    ?>
    <script id="ecolitio-public-tienda-js">
/**
 * EcoLitio Public Tienda (/tienda/) Interactions
 *
 * Conditionally enqueued ONLY on is_shop() for public shoppers.
 *   - Frosted sticky header elevation on scroll (`body.eco-scrolled`)
 *   - Instant sort select navigation preserving catalog anchor
 *   - Clean Spanish accessibility labels on Elementor pagination
 *
 * @package Ecolitio
 * @since   1.1.0
 */
(function () {
    'use strict';

    function boot() {
        if (!document.body.classList.contains('eco-public-tienda')) {
            return;
        }

        // 1. Frosted obsidian sticky header elevation on scroll
        var onScroll = function () {
            if (window.scrollY > 20) {
                document.body.classList.add('eco-scrolled');
            } else {
                document.body.classList.remove('eco-scrolled');
            }
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        // 2. Auto-submit sort selector cleanly preserving #eco-tienda-catalogo anchor
        var sortSelect = document.getElementById('eco-tienda-orderby');
        if (sortSelect && sortSelect.form) {
            sortSelect.addEventListener('change', function () {
                var val = sortSelect.value;
                var base = sortSelect.form.getAttribute('action') || window.location.pathname;
                var hashIdx = base.indexOf('#');
                var cleanBase = hashIdx !== -1 ? base.slice(0, hashIdx) : base;
                var hash = hashIdx !== -1 ? base.slice(hashIdx) : '#eco-tienda-catalogo';
                if (!val || val === 'menu_order') {
                    window.location.href = cleanBase + hash;
                } else {
                    var sep = cleanBase.indexOf('?') !== -1 ? '&' : '?';
                    window.location.href = cleanBase + sep + 'orderby=' + encodeURIComponent(val) + hash;
                }
            });
        }

        // 3. Clean English screen-reader "Page" prefix in Elementor pagination
        document.querySelectorAll('.elementor-2681 .elementor-pagination .screen-reader-text').forEach(function (el) {
            if (el.textContent && el.textContent.trim().toLowerCase() === 'page') {
                el.textContent = 'Página ';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
    </script>
    <?php
}, 1025);
/* ECOLITIO_TIENDA_MINIMAL_END */

/* ECOLITIO_MEDIDA_MINIMAL_START */
/**
 * EcoLitio Public Batería a Medida (/producto/bateria-medida/, Product 4616, Template 3913)
 *
 * Strictly isolated from B2B taller roles via ecolitio_is_public_shopper():
 *   - Adds `eco-public-medida` body class ONLY on Product 4616 for public shoppers.
 *   - Provides 3 modular shortcodes embedded in Elementor template 3913:
 *       [ecolitio_medida_hero]
 *       [ecolitio_medida_live_panel]
 *       [ecolitio_medida_specs_section]
 *   - All shortcodes return an empty string for B2B roles (taller_sabway,
 *     taller_del_patinete, taller_ecolife), preserving B2B configurator views 100% untouched.
 *   - Preserves 100% of [sabway_battery_form product_id="4616" battery_type="medida"]
 *     DOM IDs, field names, pricing matrix AJAX, slider sync, and WooCommerce cart hooks.
 *
 * @package Ecolitio
 * @since   1.1.0
 */

/**
 * Determine whether the current request is the public /producto/bateria-medida/ product view.
 *
 * @return bool
 */
function ecolitio_is_public_medida_view()
{
    if (!function_exists('is_singular') || !is_singular('product')) {
        return false;
    }

    if (!function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return false;
    }

    $product_id = (int) get_queried_object_id();
    if ($product_id === 4616) {
        return true;
    }

    $post = get_post($product_id);
    return ($post && isset($post->post_name) && $post->post_name === 'bateria-medida');
}

/**
 * Add dedicated `eco-public-medida` body class strictly for public shoppers on Product 4616.
 */
add_filter('body_class', 'ecolitio_add_public_medida_body_class', 25);
function ecolitio_add_public_medida_body_class($classes)
{
    if (ecolitio_is_public_medida_view()) {
        $classes[] = 'eco-public-medida';
    }
    return $classes;
}

/**
 * Resolve minimum published variation price for Product 4616 dynamically from WooCommerce.
 *
 * @return string Formatted EUR price string (e.g. "50,20 €")
 */
function ecolitio_get_medida_min_price_label()
{
    if (function_exists('wc_get_product')) {
        $product = wc_get_product(4616);
        if ($product && method_exists($product, 'get_variation_price')) {
            $min_price = (float) $product->get_variation_price('min', true);
            if ($min_price > 0) {
                return number_format($min_price, 2, ',', '.') . ' €';
            }
        }
    }
    return '50,20 €';
}

/**
 * Shortcode [ecolitio_medida_hero]:
 * Distinct Centered Studio Configurator Masthead + 4-Metric Horizontal Spec Bar
 * (intentionally distinct from the 2-column split heroes on Inicio and Tienda,
 * with zero eyebrows/breadcrumbs above the title, placing the interactive split
 * studio configurator immediately above the fold).
 */
add_shortcode('ecolitio_medida_hero', 'ecolitio_render_medida_hero_shortcode');
function ecolitio_render_medida_hero_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    $min_price = ecolitio_get_medida_min_price_label();

    ob_start();
    ?>
    <header class="eco-medida-masthead" aria-label="Configurador de batería de litio a medida EcoLitio">
        <div class="eco-medida-wrap">
            <div class="eco-medida-masthead__head">
                <h1 class="eco-medida-masthead__title">
                    Batería de litio <span class="eco-lime-text">a medida.</span>
                </h1>
                <p class="eco-medida-masthead__lead">
                    Selecciona voltaje, capacidad, dimensiones y conectores en tiempo real. Fabricada bajo pedido en España con celdas LG 21700 verificadas y níquel puro.
                </p>
            </div>

            <div class="eco-medida-metrics" role="list" aria-label="Parámetros técnicos base">
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>12V – 60V</strong>
                    <span>Voltajes disponibles</span>
                </div>
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>5 Ah – 40 Ah</strong>
                    <span>Capacidad a elección</span>
                </div>
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>LG 21700</strong>
                    <span>Celda base certificada</span>
                </div>
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>Desde <?php echo esc_html($min_price); ?></strong>
                    <span>Cálculo instantáneo</span>
                </div>
            </div>
        </div>
    </header>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_medida_live_panel]:
 * Left-column Sticky Studio Showcase & Live Configuration Ledger synced with form inputs.
 * Includes dual-layer crossfade studio stage + real-time connector preview dock.
 */
add_shortcode('ecolitio_medida_live_panel', 'ecolitio_render_medida_live_panel_shortcode');
function ecolitio_render_medida_live_panel_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    $uploads_base = trailingslashit(home_url('/wp-content/uploads/2026/11'));
    $theme_assets = trailingslashit(get_stylesheet_directory_uri() . '/assets');

    $studio_media = array(
        'initial'  => esc_url($uploads_base . 'ecolitio-tienda-catalogo-estudio.jpg'),
        'v12'      => esc_url($uploads_base . 'ecolitio-medida-pack-compacto.jpg'),
        'v24'      => esc_url($uploads_base . 'ecolitio-medida-pack-24v.jpg'),
        'v36'      => esc_url($uploads_base . 'ecolitio-bateria-medida-estudio.jpg'),
        'v48'      => esc_url($uploads_base . 'ecolitio-medida-pack-48v.jpg'),
        'v52'      => esc_url($uploads_base . 'ecolitio-medida-pack-52v.jpg'),
        'v60'      => esc_url($uploads_base . 'ecolitio-medida-pack-alta-capacidad.jpg'),
        'internal' => esc_url($uploads_base . 'ecolitio-medida-ubicacion-interna.jpg'),
        'external' => esc_url($uploads_base . 'ecolitio-medida-ubicacion-externa.jpg'),
    );

    $min_price = ecolitio_get_medida_min_price_label();

    ob_start();
    ?>
    <aside
        class="eco-medida-summary"
        aria-label="Resumen en vivo de tu batería a medida"
        data-media-initial="<?php echo $studio_media['initial']; ?>"
        data-media-v12="<?php echo $studio_media['v12']; ?>"
        data-media-v24="<?php echo $studio_media['v24']; ?>"
        data-media-v36="<?php echo $studio_media['v36']; ?>"
        data-media-v48="<?php echo $studio_media['v48']; ?>"
        data-media-v52="<?php echo $studio_media['v52']; ?>"
        data-media-v60="<?php echo $studio_media['v60']; ?>"
        data-media-internal="<?php echo $studio_media['internal']; ?>"
        data-media-external="<?php echo $studio_media['external']; ?>"
        data-assets-base="<?php echo esc_url($theme_assets); ?>"
    >
        <div class="eco-medida-summary__visual" id="eco-medida-dynamic-stage">
            <img
                id="eco-stage-img-a"
                class="eco-stage-img is-visible"
                src="<?php echo $studio_media['initial']; ?>"
                alt="Vista previa en estudio de tu batería de litio a medida EcoLitio"
                width="1200"
                height="896"
                fetchpriority="high"
                decoding="async"
            >
            <img
                id="eco-stage-img-b"
                class="eco-stage-img"
                src="<?php echo $studio_media['initial']; ?>"
                alt=""
                aria-hidden="true"
                width="1200"
                height="896"
                decoding="async"
            >

            <div class="eco-medida-stage-hud">
                <span id="eco-medida-stage-caption" class="eco-medida-stage-caption">
                    Pack a medida · Celdas LG 21700
                </span>

                <div id="eco-medida-connector-dock" class="eco-medida-connector-dock" hidden>
                    <div id="eco-dock-discharge" class="eco-dock-chip" hidden>
                        <span class="eco-dock-chip__thumb eco-dock-chip__thumb--dark">
                            <img id="eco-dock-discharge-img" src="" alt="">
                        </span>
                        <span id="eco-dock-discharge-txt" class="eco-dock-chip__txt"></span>
                    </div>
                    <div id="eco-dock-charge" class="eco-dock-chip" hidden>
                        <span class="eco-dock-chip__thumb eco-dock-chip__thumb--light">
                            <img id="eco-dock-charge-img" src="" alt="">
                        </span>
                        <span id="eco-dock-charge-txt" class="eco-dock-chip__txt"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="eco-medida-summary__body">
            <div class="eco-medida-summary__price-head">
                <div>
                    <span class="eco-medida-summary__label">Precio estimado</span>
                    <div
                        id="eco-medida-live-price"
                        class="eco-medida-summary__price is-placeholder"
                        data-base-price="<?php echo esc_attr($min_price); ?>"
                    >
                        Desde <?php echo esc_html($min_price); ?>
                    </div>
                </div>
                <span id="eco-medida-live-step-pill" class="eco-medida-summary__step">Paso 1 de 4</span>
            </div>
            <p id="eco-medida-live-price-note" class="eco-medida-summary__price-note">
                Selecciona voltaje y amperaje para calcular el importe exacto · IVA incl.
            </p>

            <dl class="eco-medida-summary__list">
                <div class="eco-medida-summary__row" data-summary-row="voltage">
                    <dt>Voltaje</dt>
                    <dd data-summary-val="voltage">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="amperage">
                    <dt>Capacidad</dt>
                    <dd data-summary-val="amperage">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="autonomy">
                    <dt>Autonomía est.</dt>
                    <dd data-summary-val="autonomy">—</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="location">
                    <dt>Ubicación</dt>
                    <dd data-summary-val="location">Externa</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="dimensions" hidden>
                    <dt>Cajón (Al×An×La)</dt>
                    <dd data-summary-val="dimensions">—</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="motors">
                    <dt>Motorización</dt>
                    <dd data-summary-val="motors">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="model" hidden>
                    <dt>Patinete</dt>
                    <dd data-summary-val="model">—</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="connector">
                    <dt>Descarga</dt>
                    <dd data-summary-val="connector">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="charge">
                    <dt>Carga</dt>
                    <dd data-summary-val="charge">Pendiente</dd>
                </div>
            </dl>

            <div class="eco-medida-summary__foot">
                <p class="eco-medida-summary__assurance">
                    Ensamblaje en España · Celdas LG 21700 emparejadas · Garantía técnica EcoLitio
                </p>
                <a
                    href="https://wa.me/34603971543?text=Hola%20EcoLitio%2C%20necesito%20asesoramiento%20para%20configurar%20una%20bater%C3%ADa%20a%20medida"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="eco-medida-summary__help"
                >
                    <span>¿Dudas con medidas o BMS? Consulta al laboratorio</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </aside>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_medida_specs_section]:
 * Crisp Light Platinum (#F4F5F7) technical specs (LG 21700 cell table) +
 * 3-step Spanish workshop assembly process + matte obsidian bridge strip.
 */
add_shortcode('ecolitio_medida_specs_section', 'ecolitio_render_medida_specs_section_shortcode');
function ecolitio_render_medida_specs_section_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    $baterias_url = esc_url(home_url('/categoria-producto/baterias/'));
    $repara_url   = esc_url(home_url('/producto/reparaciones/'));

    ob_start();
    ?>
    <section id="eco-medida-specs" class="eco-medida-light-band" aria-label="Especificaciones técnicas y proceso de fabricación">
        <div class="eco-medida-wrap">
            <div class="eco-medida-light-grid">
                <article class="eco-medida-card">
                    <h2 class="eco-medida-card__title">Especificaciones de celda base LG 21700</h2>
                    <p class="eco-medida-card__lead">
                        Cada pack personalizado se construye con celdas <strong>LG 21700</strong> originales emparejadas por resistencia interna, cinta de níquel puro y BMS calibrado para el consumo real de tu vehículo.
                    </p>

                    <dl class="eco-medida-spec-table">
                        <div class="eco-medida-spec-table__row">
                            <dt>Formato de celda</dt>
                            <dd>21700</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Química</dt>
                            <dd>Li-ion (LG original)</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Capacidad nominal por celda</dt>
                            <dd>5.000 mAh (5 Ah)</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Voltaje nominal / máx. carga</dt>
                            <dd>3,6 V / 4,2 V</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Descarga continua por celda</dt>
                            <dd>14,4 A</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Voltaje de corte de descarga</dt>
                            <dd>2,5 V</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Peso aprox. por celda</dt>
                            <dd>70 g</dd>
                        </div>
                    </dl>
                </article>

                <article class="eco-medida-card">
                    <h2 class="eco-medida-card__title">Cómo fabricamos tu batería</h2>
                    <p class="eco-medida-card__lead">
                        Sin intermediarios ni packs genéricos. Cada batería se verifica individualmente antes de salir de nuestro taller técnico.
                    </p>

                    <ol class="eco-medida-process">
                        <li class="eco-medida-process__item">
                            <span class="eco-medida-process__num">01</span>
                            <div>
                                <h3>Validación técnica y emparejamiento</h3>
                                <p>Revisamos el espacio del cajón, la potencia de tus motores y seleccionamos celdas LG 21700 equilibradas por voltaje y resistencia interna.</p>
                            </div>
                        </li>
                        <li class="eco-medida-process__item">
                            <span class="eco-medida-process__num">02</span>
                            <div>
                                <h3>Soldadura en níquel puro y BMS</h3>
                                <p>Ensamblamos la matriz por puntos con níquel de alta conductividad, doble aislamiento técnico (papel cebada y Kapton) y BMS dimensionado.</p>
                            </div>
                        </li>
                        <li class="eco-medida-process__item">
                            <span class="eco-medida-process__num">03</span>
                            <div>
                                <h3>Test de carga y envío protegido</h3>
                                <p>Realizamos prueba real de carga, descarga y balanceo antes de encapsular el pack y enviarlo con embalaje técnico y garantía EcoLitio.</p>
                            </div>
                        </li>
                    </ol>
                </article>
            </div>

            <div class="eco-medida-bridge">
                <div class="eco-medida-bridge__copy">
                    <h2>¿Prefieres una batería estándar o reparar tu pack actual?</h2>
                    <p>Explora nuestros packs de 24V a 60V listos para envío o solicita diagnóstico gratuito en nuestro taller de reparación.</p>
                </div>
                <div class="eco-medida-bridge__actions">
                    <a href="<?php echo $baterias_url; ?>" class="eco-min-btn eco-min-btn--primary">
                        <span>Ver baterías estándar</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                    <a href="<?php echo $repara_url; ?>" class="eco-min-btn eco-min-btn--outline">
                        <span>Reparar batería</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

add_action('wp_head', function () {
    if (!ecolitio_is_public_medida_view()) {
        return;
    }
    ?>
    <style id="ecolitio-public-bateria-medida-css">
/**
 * EcoLitio Public Batería a Medida (/producto/bateria-medida/, Product 4616, Template 3913)
 *
 * Scoped 100% under `body.eco-public-medida` (applied ONLY on Product 4616 when
 * ecolitio_is_public_shopper() is true), preserving B2B workshop portals
 * (taller_sabway, taller_del_patinete, taller_ecolife) 100% untouched.
 *
 * Visual Architecture (Purpose-built Studio Configurator — distinct from Inicio & Tienda):
 *   0. Frosted Obsidian Sticky Header (#05090B via ::before, preserves unclipped mini-cart)
 *   1. Centered Architectural Masthead + 4-Metric Horizontal Spec Strip (#0A0C10)
 *        (Zero eyebrows/breadcrumbs above main titles, zero split-hero repetition)
 *   2. Immediate Split Studio Configurator Workspace (#0A0C10, above the fold)
 *        - Left (Desktop): Sticky Studio Hardware Stage + Live Price & Spec Ledger (#11141C)
 *        - Right (Desktop): Direct Step-1 Interactive Configurator Console (#11141C),
 *          pure typographic headings (zero emojis / decorative step icons)
 *   3. Light Platinum Engineering Specs & Workshop Process Band (#F4F5F7 -> #FFFFFF cards)
 *        + Matte Obsidian Bridge Strip (#111318) -> Obsidian Footer (#070709)
 *
 * @package Ecolitio
 * @since   1.1.0
 */

body.eco-public-medida {
    scroll-behavior: smooth;
    background-color: #0A0C10 !important;
    overflow-x: clip;
}

/* ============================================================================
   0. FROSTED OBSIDIAN STICKY HEADER VIA ::before (Preserves unclipped mini-cart)
   ============================================================================ */
body.eco-public-medida .elementor-2540 .eco-public-header-bar {
    position: relative !important;
    background: transparent !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
    transition: border-color 0.22s ease !important;
}

body.eco-public-medida .elementor-2540 .eco-public-header-bar > * {
    position: relative;
    z-index: 2;
}

body.eco-public-medida .elementor-2540 .eco-public-header-bar::before {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(5, 9, 11, 0.86);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    z-index: 1;
    pointer-events: none;
    transition: background-color 0.22s ease, box-shadow 0.22s ease;
}

body.eco-public-medida.eco-scrolled .elementor-2540 .eco-public-header-bar {
    border-bottom-color: rgba(255, 255, 255, 0.12) !important;
}

body.eco-public-medida.eco-scrolled .elementor-2540 .eco-public-header-bar::before {
    background: rgba(5, 9, 11, 0.96);
    box-shadow: 0 8px 26px rgba(0, 0, 0, 0.36);
}

/* ============================================================================
   1. FULL-BLEED RESET ON TEMPLATE 3913 & HIDE LEGACY CLUTTER (PUBLIC ONLY)
   ============================================================================ */
body.eco-public-medida .site-content,
body.eco-public-medida .site-content > .col-full,
body.eco-public-medida #primary,
body.eco-public-medida #main,
body.eco-public-medida .site-main,
body.eco-public-medida .elementor-3913 {
    margin: 0 !important;
    padding: 0 !important;
    max-width: 100% !important;
    width: 100% !important;
    background-color: #0A0C10 !important;
}

/* Hide muddy Vector.png glow blobs, legacy blue gallery + emoji zoom, legacy inner table & empty related block */
body.eco-public-medida .elementor-3913 .elementor-element-45e3619d,
body.eco-public-medida .elementor-3913 .elementor-element-188d8845,
body.eco-public-medida .elementor-3913 .elementor-element-1a8eb1d,
body.eco-public-medida .elementor-3913 .elementor-element-2501e859,
body.eco-public-medida .elementor-3913 .elementor-element-6de18a11,
body.eco-public-medida .elementor-3913 .elementor-element-7760b791 {
    display: none !important;
}

/* Full-bleed wrapper containers for Masthead and Specs shortcodes */
body.eco-public-medida .elementor-3913 > .e-con:first-of-type,
body.eco-public-medida .elementor-3913 > .elementor-element-eco9mh0c,
body.eco-public-medida .elementor-3913 > .elementor-element-eco9ms0c {
    width: 100% !important;
    max-width: 100% !important;
    --content-width: 100% !important;
    margin: 0 !important;
    margin-top: 0 !important;
    padding: 0 !important;
    --padding-top: 0px !important;
    --padding-right: 0px !important;
    --padding-bottom: 0px !important;
    --padding-left: 0px !important;
    gap: 0 !important;
    --gap: 0px !important;
}

body.eco-public-medida .elementor-3913 > .elementor-element-eco9mh0c > .e-con-inner,
body.eco-public-medida .elementor-3913 > .elementor-element-eco9ms0c > .e-con-inner,
body.eco-public-medida .elementor-3913 .elementor-widget-shortcode,
body.eco-public-medida .elementor-3913 .elementor-widget-shortcode > .elementor-widget-container,
body.eco-public-medida .elementor-3913 .elementor-widget-shortcode .elementor-shortcode {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
}

body.eco-public-medida .eco-medida-wrap {
    max-width: 1340px;
    width: 100%;
    margin: 0 auto;
    padding: 0 24px;
    box-sizing: border-box;
}

body.eco-public-medida .eco-lime-text {
    color: #B6E925;
}

/* Shared architectural button primitives */
body.eco-public-medida .eco-min-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 9px !important;
    padding: 12px 22px !important;
    border-radius: 10px !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    line-height: 1.2 !important;
    text-decoration: none !important;
    cursor: pointer !important;
    transition: transform 0.18s ease, background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease !important;
}

body.eco-public-medida .eco-min-btn--primary {
    background: #B6E925 !important;
    color: #0B0D11 !important;
    border: 1px solid #B6E925 !important;
}

body.eco-public-medida .eco-min-btn--primary:hover {
    background: #C4F23A !important;
    border-color: #C4F23A !important;
    color: #0B0D11 !important;
    transform: translateY(-1px);
    box-shadow: 0 10px 26px rgba(182, 233, 37, 0.22);
}

body.eco-public-medida .eco-min-btn--outline {
    background: rgba(255, 255, 255, 0.04) !important;
    color: #FFFFFF !important;
    border: 1px solid rgba(255, 255, 255, 0.16) !important;
}

body.eco-public-medida .eco-min-btn--outline:hover {
    background: rgba(255, 255, 255, 0.09) !important;
    border-color: rgba(255, 255, 255, 0.34) !important;
    color: #FFFFFF !important;
}

/* ============================================================================
   2. DISTINCT CENTERED STUDIO CONFIGURATOR MASTHEAD + 4-METRIC BAR
   ============================================================================ */
body.eco-public-medida .eco-medida-masthead {
    position: relative;
    width: 100%;
    padding: 104px 0 28px;
    font-family: "Poppins", sans-serif;
    background:
        radial-gradient(ellipse 62% 55% at 50% 0%, rgba(182, 233, 37, 0.06) 0%, transparent 68%),
        linear-gradient(180deg, #0E1117 0%, #0A0C10 100%);
    box-sizing: border-box;
}

body.eco-public-medida .eco-medida-masthead__head {
    max-width: 720px;
    margin: 0 auto 26px;
    text-align: center;
}

body.eco-public-medida .eco-medida-masthead__title {
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: clamp(2.1rem, 3.3vw, 2.95rem) !important;
    font-weight: 700 !important;
    letter-spacing: -0.035em !important;
    line-height: 1.08 !important;
    margin: 0 0 12px !important;
}

body.eco-public-medida .eco-medida-masthead__lead {
    color: #A7B0BF;
    font-size: 0.96rem;
    font-weight: 400;
    line-height: 1.6;
    max-width: 620px;
    margin: 0 auto;
}

body.eco-public-medida .eco-medida-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    background: #11141C;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    overflow: hidden;
}

body.eco-public-medida .eco-medida-metrics__item {
    padding: 16px 20px;
    text-align: center;
    border-right: 1px solid rgba(255, 255, 255, 0.07);
}

body.eco-public-medida .eco-medida-metrics__item:last-child {
    border-right: 0;
}

body.eco-public-medida .eco-medida-metrics__item strong {
    display: block;
    color: #FFFFFF;
    font-size: 14.5px;
    font-weight: 600;
    letter-spacing: -0.01em;
    margin-bottom: 2px;
    font-variant-numeric: tabular-nums;
}

body.eco-public-medida .eco-medida-metrics__item span {
    display: block;
    color: #848C9A;
    font-size: 12px;
    font-weight: 400;
}

/* ============================================================================
   3. SPLIT STUDIO CONFIGURATOR WORKSPACE (LEFT VISUAL + LIVE LEDGER | RIGHT CONSOLE)
   ============================================================================ */
body.eco-public-medida .elementor-3913 > .elementor-element-2c716415 {
    width: 100% !important;
    max-width: 100% !important;
    --content-width: 100% !important;
    margin: 0 !important;
    padding: 8px 0 74px !important;
    --padding-top: 8px !important;
    --padding-right: 0px !important;
    --padding-bottom: 74px !important;
    --padding-left: 0px !important;
    background: #0A0C10 !important;
    border-bottom: 1px solid #1B2028 !important;
    overflow: visible !important;
    box-sizing: border-box !important;
    scroll-margin-top: 76px;
}

body.eco-public-medida .elementor-3913 > .elementor-element-2c716415 > .e-con-inner {
    display: grid !important;
    grid-template-columns: minmax(340px, 0.82fr) minmax(0, 1.18fr) !important;
    gap: 28px !important;
    align-items: start !important;
    max-width: 1340px !important;
    width: 100% !important;
    margin: 0 auto !important;
    padding: 0 24px !important;
    overflow: visible !important;
    box-sizing: border-box !important;
}

/* Left Studio Showcase & Sticky Live Ledger (77807aaf placed in column 1 on desktop) */
body.eco-public-medida .elementor-3913 .elementor-element-77807aaf {
    grid-column: 1 !important;
    grid-row: 1 !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    position: sticky !important;
    top: 90px !important;
    align-self: start !important;
}

/* Right Interactive Configurator Console (1a1aaeda placed in column 2 on desktop) */
body.eco-public-medida .elementor-3913 .elementor-element-1a1aaeda {
    grid-column: 2 !important;
    grid-row: 1 !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    background: #11141C !important;
    border: 1px solid rgba(255, 255, 255, 0.09) !important;
    border-radius: 18px !important;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.42) !important;
    overflow: hidden !important;
}

body.eco-public-medida .elementor-3913 .elementor-element-222257a8 {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
}

/* ============================================================================
   4. BATTERY CONFIGURATOR FORM OVERRIDES (ZERO EMOJIS/ICONS, 100% LIME ACCENT)
   ============================================================================ */
body.eco-public-medida form.sabway-form[data-battery-type="medida"],
body.eco-public-medida form.sabway-form {
    --battery-color: #B6E925 !important;
    --battery-color-rgb: 182, 233, 37 !important;
    --battery-text-color: rgba(255, 255, 255, 0.16) !important;
    --color-blue-eco: #B6E925 !important;
    --color-blue-eco-clarisimo: rgba(182, 233, 37, 0.38) !important;
    background: transparent !important;
    border-radius: 0 !important;
    padding: 26px 32px 30px !important;
    margin: 0 !important;
    font-family: "Poppins", sans-serif !important;
    color: #E4E4E7 !important;
    box-sizing: border-box !important;
    width: 100% !important;
}

/* Completely eliminate ALL decorative step icons / iconify badges inside configurator */
body.eco-public-medida form.sabway-form iconify-icon,
body.eco-public-medida form.sabway-form .ec-icon {
    display: none !important;
}

/* Unified Minimalist Stepper Bar */
body.eco-public-medida .eco-medida-stepper {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    margin: 0 0 24px;
    padding-bottom: 18px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

body.eco-public-medida .eco-medida-stepper__btn {
    display: flex !important;
    align-items: center !important;
    gap: 9px !important;
    padding: 10px 12px !important;
    background: #171B25 !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 10px !important;
    color: #9CA3AF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 12px !important;
    font-weight: 500 !important;
    text-align: left !important;
    cursor: pointer !important;
    transition: border-color 0.18s ease, background-color 0.18s ease, color 0.18s ease !important;
    min-width: 0;
}

body.eco-public-medida .eco-medida-stepper__btn:hover {
    border-color: rgba(182, 233, 37, 0.45) !important;
    color: #FFFFFF !important;
}

body.eco-public-medida .eco-medida-stepper__num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.07);
    color: #9CA3AF;
    font-size: 11px;
    font-weight: 700;
    flex-shrink: 0;
}

body.eco-public-medida .eco-medida-stepper__label {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

body.eco-public-medida .eco-medida-stepper__btn.is-active {
    background: rgba(182, 233, 37, 0.1) !important;
    border-color: rgba(182, 233, 37, 0.65) !important;
    color: #FFFFFF !important;
}

body.eco-public-medida .eco-medida-stepper__btn.is-active .eco-medida-stepper__num {
    background: #B6E925;
    color: #0B0D11;
}

body.eco-public-medida .eco-medida-stepper__btn.is-done {
    border-color: rgba(182, 233, 37, 0.25) !important;
    color: #E4E4E7 !important;
}

body.eco-public-medida .eco-medida-stepper__btn.is-done .eco-medida-stepper__num {
    background: rgba(182, 233, 37, 0.2);
    color: #B6E925;
}

/* Hide legacy duplicate progress bars inside slides */
body.eco-public-medida form.sabway-form .sab-progress-bar,
body.eco-public-medida form.sabway-form .progress-bar,
body.eco-public-medida form.sabway-form .eco-progress-bar {
    display: none !important;
}

/* Keep Swiper clean and strictly unclipped horizontally */
body.eco-public-medida form.sabway-form .swiper-sab-batery {
    width: 100% !important;
    max-width: 100% !important;
    overflow: hidden !important;
}

body.eco-public-medida form.sabway-form .swiper-slide {
    box-sizing: border-box !important;
    padding: 2px 2px 6px !important;
    overflow: hidden !important;
    min-width: 0 !important;
}

/* Hide Back button on Step 0 and Step 1 (since Step 1 is now the immediate initial step) */
body.eco-public-medida form.sabway-form .swiper-slide:first-child .sab-back-button,
body.eco-public-medida form.sabway-form .swiper-slide:nth-child(2) .sab-back-button {
    display: none !important;
}

/* Pure Typographic Step Headings (No left-side icon/emoji badge) */
body.eco-public-medida form.sabway-form .step {
    display: flex !important;
    flex-direction: column !important;
    gap: 20px !important;
    min-width: 0 !important;
}

body.eco-public-medida form.sabway-form .step > div:first-child {
    display: block;
}

body.eco-public-medida form.sabway-form #sab-step-0 h3,
body.eco-public-medida form.sabway-form .step h2,
body.eco-public-medida form.sabway-form .step h3 {
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: clamp(1.3rem, 1.8vw, 1.58rem) !important;
    font-weight: 700 !important;
    letter-spacing: -0.025em !important;
    line-height: 1.2 !important;
    margin: 0 !important;
}

/* Step 1 — Price Banner */
body.eco-public-medida form.sabway-form .price-display-section {
    background: #161A24 !important;
    border: 1px solid rgba(255, 255, 255, 0.1) !important;
    border-left: 3px solid #B6E925 !important;
    border-radius: 12px !important;
    padding: 15px 18px !important;
    margin: 0 !important;
    display: grid;
    grid-template-columns: 1fr auto;
    align-items: center;
    gap: 4px 16px;
}

body.eco-public-medida form.sabway-form .price-display-section h5 {
    color: #D4D8E1 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    letter-spacing: 0 !important;
    text-transform: none !important;
    margin: 0 !important;
    grid-column: 1;
}

body.eco-public-medida form.sabway-form .price-display-section #dynamic-price-display {
    color: #B6E925 !important;
    font-size: 1.7rem !important;
    font-weight: 700 !important;
    letter-spacing: -0.025em !important;
    font-variant-numeric: tabular-nums;
    line-height: 1.1 !important;
    grid-column: 2;
    grid-row: 1 / span 2;
    text-align: right;
}

body.eco-public-medida form.sabway-form .price-display-section #dynamic-price-display.is-placeholder {
    color: #FFFFFF !important;
    font-size: 1.2rem !important;
    font-weight: 600 !important;
}

body.eco-public-medida form.sabway-form .price-display-section > p {
    color: #8F98A8 !important;
    font-size: 12.5px !important;
    line-height: 1.45 !important;
    margin: 0 !important;
    grid-column: 1;
}

/* Helper copy & inline anchor link in Step 1 */
body.eco-public-medida form.sabway-form #sab-form-energy-advanced > p {
    color: #A1A9B8 !important;
    font-size: 13.5px !important;
    line-height: 1.55 !important;
    margin: 0 0 20px !important;
}

body.eco-public-medida form.sabway-form .eco-medida-inline-link {
    color: #B6E925 !important;
    text-decoration: none !important;
    font-weight: 600;
    border-bottom: 1px solid rgba(182, 233, 37, 0.45);
    padding-bottom: 1px;
    transition: border-color 0.18s ease, opacity 0.18s ease;
}

body.eco-public-medida form.sabway-form .eco-medida-inline-link:hover {
    border-bottom-color: #B6E925;
    opacity: 0.9;
}

/* Field Section Headings */
body.eco-public-medida form.sabway-form .voltage,
body.eco-public-medida form.sabway-form .amperage {
    margin-bottom: 20px !important;
}

body.eco-public-medida form.sabway-form .voltage h5,
body.eco-public-medida form.sabway-form .amperage h5,
body.eco-public-medida form.sabway-form .tipo-de-conector h4,
body.eco-public-medida form.sabway-form .conector-de-carga h4,
body.eco-public-medida form.sabway-form #sab-step-2 span.font-semibold,
body.eco-public-medida form.sabway-form #sab-step-2 span.\!font-semibold {
    color: #FFFFFF !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    letter-spacing: 0.01em !important;
    margin: 0 0 10px !important;
    padding: 0 !important;
    display: block !important;
}

/* Radio Pill Controls */
body.eco-public-medida form.sabway-form .label-container,
body.eco-public-medida form.sabway-form #sab-step-2 .flex.flex-row.gap-4 {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 10px !important;
}

body.eco-public-medida form.sabway-form label {
    position: relative !important;
    margin: 0 !important;
    cursor: pointer !important;
    -webkit-tap-highlight-color: transparent;
}

/* Native full-hitbox radio overlay: guarantees 100% instant first-click selection even with mouse jitter */
body.eco-public-medida form.sabway-form label > input[type="radio"] {
    position: absolute !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    margin: 0 !important;
    opacity: 0 !important;
    z-index: 3 !important;
    cursor: pointer !important;
    pointer-events: auto !important;
    appearance: none !important;
    -webkit-appearance: none !important;
}

body.eco-public-medida form.sabway-form label figure,
body.eco-public-medida form.sabway-form label figure img,
body.eco-public-medida form.sabway-form label > span {
    user-select: none;
    -webkit-user-drag: none;
}

body.eco-public-medida form.sabway-form .voltage label > span,
body.eco-public-medida form.sabway-form .amperage label > span,
body.eco-public-medida form.sabway-form #sab-step-2 label > input[type="radio"] + span,
body.eco-public-medida form.sabway-form .conector-de-carga label > input[type="radio"] + span {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 82px !important;
    padding: 10px 18px !important;
    border-radius: 10px !important;
    background: #171B25 !important;
    border: 1px solid rgba(255, 255, 255, 0.13) !important;
    color: #E4E4E7 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    line-height: 1.2 !important;
    cursor: pointer !important;
    user-select: none;
    transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease !important;
}

body.eco-public-medida form.sabway-form .voltage label:hover > span,
body.eco-public-medida form.sabway-form .amperage label:hover > span,
body.eco-public-medida form.sabway-form #sab-step-2 label:hover > input[type="radio"] + span,
body.eco-public-medida form.sabway-form .conector-de-carga label:hover > input[type="radio"] + span {
    background: #1E2432 !important;
    border-color: rgba(182, 233, 37, 0.6) !important;
    color: #FFFFFF !important;
}

body.eco-public-medida form.sabway-form .voltage label > input[type="radio"]:checked + span,
body.eco-public-medida form.sabway-form .amperage label > input[type="radio"]:checked + span,
body.eco-public-medida form.sabway-form #sab-step-2 label > input[type="radio"]:checked + span,
body.eco-public-medida form.sabway-form .conector-de-carga label > input[type="radio"]:checked + span {
    background: #B6E925 !important;
    border-color: #B6E925 !important;
    color: #0B0D11 !important;
    font-weight: 700 !important;
    box-shadow: 0 6px 18px rgba(182, 233, 37, 0.22) !important;
}

body.eco-public-medida form.sabway-form label > input[type="radio"]:focus-visible + span,
body.eco-public-medida form.sabway-form label > input[type="radio"]:focus-visible + figure {
    outline: 2px solid #B6E925 !important;
    outline-offset: 2px !important;
}

/* Range Slider */
body.eco-public-medida form.sabway-form .eco-slider-pack {
    background: #161A24;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 16px 18px;
    gap: 8px;
}

body.eco-public-medida form.sabway-form .eco-slider-pack > p:first-child {
    color: #E4E4E7 !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    margin: 0 0 6px !important;
}

body.eco-public-medida form.sabway-form #sab-distance-range.custom-range {
    -webkit-appearance: none !important;
    appearance: none !important;
    width: 100% !important;
    height: 6px !important;
    border-radius: 999px !important;
    background: linear-gradient(
        to right,
        #B6E925 0%,
        #B6E925 var(--eco-range-pct, 15%),
        #262C3A var(--eco-range-pct, 15%),
        #262C3A 100%
    ) !important;
    outline: none !important;
    cursor: pointer !important;
    margin: 6px 0 !important;
}

body.eco-public-medida form.sabway-form #sab-distance-range.custom-range::-webkit-slider-runnable-track {
    height: 6px !important;
    border-radius: 999px !important;
    background: transparent !important;
}

body.eco-public-medida form.sabway-form #sab-distance-range.custom-range::-webkit-slider-thumb {
    -webkit-appearance: none !important;
    appearance: none !important;
    width: 20px !important;
    height: 20px !important;
    margin-top: -7px !important;
    border-radius: 50% !important;
    background: #B6E925 !important;
    border: 3px solid #0B0D11 !important;
    box-shadow: 0 0 0 2px rgba(182, 233, 37, 0.35) !important;
    transition: transform 0.15s ease, box-shadow 0.15s ease !important;
}

body.eco-public-medida form.sabway-form #sab-distance-range.custom-range::-webkit-slider-thumb:hover {
    transform: scale(1.1);
    box-shadow: 0 0 0 5px rgba(182, 233, 37, 0.24) !important;
}

body.eco-public-medida form.sabway-form #sab-distance-range.custom-range::-moz-range-track {
    height: 6px !important;
    border-radius: 999px !important;
    background: #262C3A !important;
    border: 0 !important;
}

body.eco-public-medida form.sabway-form #sab-distance-range.custom-range::-moz-range-progress {
    height: 6px !important;
    border-radius: 999px !important;
    background: #B6E925 !important;
}

body.eco-public-medida form.sabway-form #sab-distance-range.custom-range::-moz-range-thumb {
    width: 20px !important;
    height: 20px !important;
    border-radius: 50% !important;
    background: #B6E925 !important;
    border: 3px solid #0B0D11 !important;
    box-shadow: 0 0 0 2px rgba(182, 233, 37, 0.35) !important;
}

body.eco-public-medida form.sabway-form #progress-minval,
body.eco-public-medida form.sabway-form #progress-maxval {
    color: #848C9A !important;
    font-size: 11.5px !important;
    font-weight: 500 !important;
}

body.eco-public-medida form.sabway-form .eco-slider-pack > p:last-child {
    color: #B4BCC8 !important;
    font-size: 13.5px !important;
    margin: 4px 0 0 !important;
    display: flex;
    align-items: baseline;
    gap: 8px;
}

body.eco-public-medida form.sabway-form .eco-distance-for-slider {
    color: #B6E925 !important;
    font-size: 1.15rem !important;
    font-weight: 700 !important;
}

/* Step 2 — Scooter Preview Stage & Clean Dark Inputs */
body.eco-public-medida form.sabway-form #sab-step-2 > .relative {
    background: #07090C;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 180px;
}

body.eco-public-medida form.sabway-form #image-patinete-interior,
body.eco-public-medida form.sabway-form #image-patinete-exterior {
    width: 100%;
    margin: 0 !important;
}

body.eco-public-medida form.sabway-form #image-patinete-interior img,
body.eco-public-medida form.sabway-form #image-patinete-exterior img {
    width: 100%;
    max-height: 235px;
    object-fit: contain;
    display: block;
    margin: 0 auto;
}

body.eco-public-medida form.sabway-form .battery-dimensions-text {
    color: #A1A9B8 !important;
    font-size: 13px !important;
    line-height: 1.55 !important;
    margin: 0 !important;
}

body.eco-public-medida form.sabway-form #dimensions-container {
    background: #161A24;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 16px 18px;
    gap: 14px !important;
}

body.eco-public-medida form.sabway-form #dimensions-container.collapsed {
    display: none !important;
}

body.eco-public-medida form.sabway-form input[type="number"],
body.eco-public-medida form.sabway-form input[type="text"] {
    width: 100% !important;
    background: #0D1017 !important;
    border: 1px solid rgba(255, 255, 255, 0.14) !important;
    border-radius: 10px !important;
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14px !important;
    padding: 11px 14px !important;
    box-sizing: border-box !important;
    transition: border-color 0.18s ease, box-shadow 0.18s ease !important;
}

body.eco-public-medida form.sabway-form input[type="number"]::placeholder,
body.eco-public-medida form.sabway-form input[type="text"]::placeholder {
    color: #6E7685 !important;
}

body.eco-public-medida form.sabway-form input[type="number"]:focus,
body.eco-public-medida form.sabway-form input[type="text"]:focus {
    outline: none !important;
    border-color: #B6E925 !important;
    box-shadow: 0 0 0 3px rgba(182, 233, 37, 0.14) !important;
}

/* Step 3 — Discharge & Charging Connector Tiles */
body.eco-public-medida form.sabway-form .tipo-de-conector .label-container {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: 12px !important;
}

body.eco-public-medida form.sabway-form .tipo-de-conector label {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 10px !important;
    background: #171B25 !important;
    border: 1px solid rgba(255, 255, 255, 0.1) !important;
    border-radius: 14px !important;
    padding: 12px !important;
    cursor: pointer !important;
    transition: border-color 0.18s ease, background-color 0.18s ease, transform 0.18s ease !important;
}

body.eco-public-medida form.sabway-form .tipo-de-conector label:hover {
    border-color: rgba(182, 233, 37, 0.55) !important;
    transform: translateY(-1px);
}

body.eco-public-medida form.sabway-form .tipo-de-conector label:has(input:checked) {
    background: rgba(182, 233, 37, 0.08) !important;
    border-color: #B6E925 !important;
    box-shadow: 0 0 0 1px #B6E925 !important;
}

body.eco-public-medida form.sabway-form .tipo-de-conector label figure {
    width: 100% !important;
    aspect-ratio: 4 / 3;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 10px !important;
    background: #06070A !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 8px !important;
    overflow: hidden !important;
    box-sizing: border-box !important;
}

body.eco-public-medida form.sabway-form .tipo-de-conector label figure img {
    max-width: 100% !important;
    max-height: 92px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
}

body.eco-public-medida form.sabway-form .tipo-de-conector label > span {
    padding: 0 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #E4E4E7 !important;
    background: transparent !important;
    border: 0 !important;
    text-align: center !important;
}

body.eco-public-medida form.sabway-form .tipo-de-conector label:has(input:checked) > span {
    color: #B6E925 !important;
}

body.eco-public-medida form.sabway-form .tipo-de-conector label[for="input-connector-OTROS"] {
    min-height: 152px;
}

body.eco-public-medida form.sabway-form .eco-otros-sub {
    font-size: 11.5px;
    font-weight: 400;
    color: #848C9A;
    margin-top: -4px;
}

body.eco-public-medida form.sabway-form #custom-connector-container {
    margin-top: 14px !important;
    padding: 14px 16px;
    background: #161A24;
    border: 1px solid rgba(182, 233, 37, 0.25);
    border-radius: 12px;
}

/* Charging Connectors — Soft Stone Plinths */
body.eco-public-medida form.sabway-form .conector-de-carga {
    margin-top: 10px;
}

body.eco-public-medida form.sabway-form .conector-de-carga .label-container {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: 12px !important;
}

body.eco-public-medida form.sabway-form .conector-de-carga label:has(figure) {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    gap: 9px !important;
    background: #171B25 !important;
    border: 1px solid rgba(255, 255, 255, 0.1) !important;
    border-radius: 14px !important;
    padding: 10px 10px 12px !important;
    cursor: pointer !important;
    transition: border-color 0.18s ease, background-color 0.18s ease, transform 0.18s ease !important;
}

body.eco-public-medida form.sabway-form .conector-de-carga label:has(figure):hover {
    border-color: rgba(182, 233, 37, 0.55) !important;
    transform: translateY(-1px);
}

body.eco-public-medida form.sabway-form .conector-de-carga label:has(figure):has(input:checked) {
    background: rgba(182, 233, 37, 0.1) !important;
    border-color: #B6E925 !important;
    box-shadow: 0 0 0 1px #B6E925 !important;
}

body.eco-public-medida form.sabway-form .conector-de-carga label figure {
    width: 100% !important;
    aspect-ratio: 4 / 3;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 10px !important;
    background: #F4F5F7 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 10px !important;
    overflow: hidden !important;
    box-sizing: border-box !important;
}

body.eco-public-medida form.sabway-form .conector-de-carga label figure img {
    max-width: 100% !important;
    max-height: 82px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
    mix-blend-mode: multiply;
}

body.eco-public-medida form.sabway-form .eco-charge-caption {
    font-size: 12px;
    font-weight: 600;
    color: #E4E4E7;
    text-align: center;
    line-height: 1.25;
}

body.eco-public-medida form.sabway-form .conector-de-carga label:has(input:checked) .eco-charge-caption {
    color: #B6E925;
}

body.eco-public-medida form.sabway-form .conector-de-carga label:not(:has(figure)) {
    grid-column: 1 / -1;
}

body.eco-public-medida form.sabway-form .conector-de-carga label:not(:has(figure)) > span {
    width: 100% !important;
    box-sizing: border-box !important;
}

/* Step 4 — Zero-Redundancy Engineering Readiness & Order Closing Panel
   (Hides the duplicate raw attribute <ul> since selections already appear live in the left panel) */
body.eco-public-medida form.sabway-form #sab-step-4 > ul {
    display: none !important;
}

body.eco-public-medida .eco-step4-panel {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

/* Live Configuration Readiness Banner */
body.eco-public-medida .eco-step4-status {
    padding: 15px 18px;
    border-radius: 12px;
    background: #161A24;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-left: 3px solid #F59E0B;
}

body.eco-public-medida .eco-step4-status.is-ready {
    border-left-color: #B6E925;
    background: rgba(182, 233, 37, 0.06);
    border-color: rgba(182, 233, 37, 0.28);
}

body.eco-public-medida .eco-step4-status__head {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #FFFFFF;
    font-size: 13.5px;
    font-weight: 600;
    margin: 0;
}

body.eco-public-medida .eco-step4-status__dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #F59E0B;
    flex-shrink: 0;
}

body.eco-public-medida .eco-step4-status.is-ready .eco-step4-status__dot {
    background: #B6E925;
    box-shadow: 0 0 0 4px rgba(182, 233, 37, 0.16);
}

body.eco-public-medida .eco-step4-status__sub {
    color: #9CA3AF;
    font-size: 12.5px;
    line-height: 1.5;
    margin: 5px 0 0;
}

body.eco-public-medida .eco-step4-missing {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 11px;
}

body.eco-public-medida .eco-step4-missing[hidden] {
    display: none !important;
}

body.eco-public-medida .eco-step4-jump {
    display: inline-flex !important;
    align-items: center;
    gap: 6px;
    padding: 6px 12px !important;
    border-radius: 8px !important;
    background: rgba(255, 255, 255, 0.06) !important;
    border: 1px solid rgba(255, 255, 255, 0.14) !important;
    color: #E4E4E7 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 12px !important;
    font-weight: 500 !important;
    cursor: pointer !important;
    transition: border-color 0.16s ease, color 0.16s ease, background-color 0.16s ease !important;
}

body.eco-public-medida .eco-step4-jump:hover {
    border-color: #B6E925 !important;
    color: #B6E925 !important;
    background: rgba(182, 233, 37, 0.08) !important;
}

/* 2x2 Computed Engineering Architecture Grid (Unique technical data not in left summary) */
body.eco-public-medida .eco-step4-eng-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

body.eco-public-medida .eco-step4-eng-card {
    padding: 15px 16px;
    border-radius: 12px;
    background: #161A24;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

body.eco-public-medida .eco-step4-eng-card span {
    display: block;
    color: #8B93A3;
    font-size: 12px;
    font-weight: 400;
    margin-bottom: 4px;
}

body.eco-public-medida .eco-step4-eng-card strong {
    display: block;
    color: #FFFFFF;
    font-size: 14.5px;
    font-weight: 600;
    letter-spacing: -0.01em;
    font-variant-numeric: tabular-nums;
}

body.eco-public-medida .eco-step4-eng-card small {
    display: block;
    color: #7D8595;
    font-size: 11.5px;
    margin-top: 3px;
}

/* Included in Manufacture Box */
body.eco-public-medida .eco-step4-included {
    padding: 16px 18px;
    border-radius: 12px;
    background: #141821;
    border: 1px solid rgba(255, 255, 255, 0.07);
}

body.eco-public-medida .eco-step4-included__title {
    color: #FFFFFF !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    margin: 0 0 10px !important;
}

body.eco-public-medida .eco-step4-included__list {
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

body.eco-public-medida .eco-step4-included__list li {
    position: relative;
    padding: 0 0 0 16px !important;
    border: 0 !important;
    color: #B4BCC8 !important;
    font-size: 12.5px !important;
    line-height: 1.5 !important;
    display: block !important;
}

body.eco-public-medida .eco-step4-included__list li::before {
    content: "";
    position: absolute;
    left: 0;
    top: 7px;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #B6E925;
}

/* Total Order Bar inside Step 4 */
body.eco-public-medida .eco-step4-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 15px 18px;
    border-radius: 12px;
    background: #161A24;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

body.eco-public-medida .eco-step4-total__label {
    display: block;
    color: #FFFFFF;
    font-size: 13.5px;
    font-weight: 600;
}

body.eco-public-medida .eco-step4-total__note {
    display: block;
    color: #848C9A;
    font-size: 11.5px;
    margin-top: 2px;
}

body.eco-public-medida .eco-step4-total__amount {
    color: #B6E925;
    font-size: 1.55rem;
    font-weight: 700;
    letter-spacing: -0.025em;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

body.eco-public-medida .eco-step4-total__amount.is-placeholder {
    color: #E4E4E7;
    font-size: 1.15rem;
}

/* Step 5 — Confirmation Ledger after submission */
body.eco-public-medida form.sabway-form #sab-step-5 ul {
    list-style: none !important;
    margin: 0 !important;
    padding: 4px 20px !important;
    background: #161A24;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
}

body.eco-public-medida form.sabway-form #sab-step-5 ul li {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 16px !important;
    padding: 13px 0 !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    font-size: 14px !important;
}

body.eco-public-medida form.sabway-form #sab-step-5 ul li:last-child {
    border-bottom: 0 !important;
}

body.eco-public-medida form.sabway-form #sab-step-5 ul li strong {
    color: #9CA3AF !important;
    font-weight: 500 !important;
}

body.eco-public-medida form.sabway-form #sab-step-5 ul li p {
    color: #FFFFFF !important;
    font-weight: 600 !important;
    text-align: right !important;
    margin: 0 !important;
}

/* Navigation Controls Bar */
body.eco-public-medida form.sabway-form #sab-form-controls {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;
    margin-top: 24px !important;
    padding-top: 18px !important;
    border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
    width: 100% !important;
    box-sizing: border-box !important;
}

body.eco-public-medida form.sabway-form .sab-back-button,
body.eco-public-medida form.sabway-form #reset-form-button {
    position: static !important;
    margin: 0 !important;
    height: auto !important;
    width: auto !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    padding: 12px 22px !important;
    border-radius: 10px !important;
    background: rgba(255, 255, 255, 0.04) !important;
    border: 1px solid rgba(255, 255, 255, 0.14) !important;
    color: #E4E4E7 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    opacity: 1 !important;
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease !important;
}

body.eco-public-medida form.sabway-form .sab-back-button:hover:not(.swiper-button-disabled),
body.eco-public-medida form.sabway-form #reset-form-button:hover {
    background: rgba(255, 255, 255, 0.09) !important;
    border-color: rgba(255, 255, 255, 0.32) !important;
    color: #FFFFFF !important;
}

body.eco-public-medida form.sabway-form .sab-next-button,
body.eco-public-medida form.sabway-form #sab-submit-button {
    position: static !important;
    margin: 0 0 0 auto !important;
    height: auto !important;
    width: auto !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    padding: 12px 28px !important;
    border-radius: 10px !important;
    background: #B6E925 !important;
    border: 1px solid #B6E925 !important;
    color: #0B0D11 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    cursor: pointer !important;
    transition: transform 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease !important;
}

body.eco-public-medida form.sabway-form .sab-next-button:hover,
body.eco-public-medida form.sabway-form #sab-submit-button:hover {
    background: #C5F33C !important;
    border-color: #C5F33C !important;
    color: #0B0D11 !important;
    transform: translateY(-1px);
    box-shadow: 0 10px 24px rgba(182, 233, 37, 0.24) !important;
}

body.eco-public-medida form.sabway-form .sab-back-button::after,
body.eco-public-medida form.sabway-form .sab-next-button::after {
    display: none !important;
}

body.eco-public-medida form.sabway-form .sabway-form-feedback {
    margin-top: 18px !important;
    border-radius: 12px !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    white-space: pre-line;
}

/* ============================================================================
   5. LEFT STUDIO SHOWCASE & STICKY LIVE CONFIGURATION LEDGER
   ============================================================================ */
body.eco-public-medida .eco-medida-summary {
    background: #11141C;
    border: 1px solid rgba(255, 255, 255, 0.09);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.42);
    font-family: "Poppins", sans-serif;
}

body.eco-public-medida .eco-medida-summary__visual {
    position: relative;
    width: 100%;
    aspect-ratio: 4 / 2.95;
    background: #0A0C10;
    overflow: hidden;
}

body.eco-public-medida .eco-medida-summary__visual .eco-stage-img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: 50% 50%;
    display: block;
    opacity: 0;
    transform: scale(1.02);
    transition: opacity 0.36s cubic-bezier(0.22, 1, 0.36, 1), transform 0.48s cubic-bezier(0.22, 1, 0.36, 1);
    will-change: opacity, transform;
}

body.eco-public-medida .eco-medida-summary__visual .eco-stage-img.is-visible {
    opacity: 1;
    transform: scale(1);
    z-index: 1;
}

body.eco-public-medida .eco-medida-summary__visual::after {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 2;
    background: linear-gradient(180deg, rgba(17, 20, 28, 0) 48%, rgba(17, 20, 28, 0.72) 82%, #11141C 100%);
    pointer-events: none;
}

/* Dynamic Studio Caption & Real-Time Connector Thumbnail Dock */
body.eco-public-medida .eco-medida-stage-hud {
    position: absolute;
    left: 16px;
    right: 16px;
    bottom: 12px;
    z-index: 3;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    pointer-events: none;
}

body.eco-public-medida .eco-medida-stage-caption {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 11px;
    border-radius: 8px;
    background: rgba(10, 12, 16, 0.78);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.11);
    color: #E4E4E7;
    font-size: 11.5px;
    font-weight: 500;
    line-height: 1.25;
}

body.eco-public-medida .eco-medida-stage-caption::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #B6E925;
    flex-shrink: 0;
}

body.eco-public-medida .eco-medida-connector-dock {
    display: flex;
    align-items: center;
    gap: 6px;
}

body.eco-public-medida .eco-medida-connector-dock[hidden],
body.eco-public-medida .eco-dock-chip[hidden] {
    display: none !important;
}

body.eco-public-medida .eco-dock-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 4px 9px 4px 5px;
    border-radius: 8px;
    background: rgba(10, 12, 16, 0.84);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(182, 233, 37, 0.32);
    color: #FFFFFF;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.2;
}

body.eco-public-medida .eco-dock-chip__thumb {
    width: 24px;
    height: 24px;
    border-radius: 5px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    padding: 2px;
    box-sizing: border-box;
}

body.eco-public-medida .eco-dock-chip__thumb--dark {
    background: #06070A;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

body.eco-public-medida .eco-dock-chip__thumb--light {
    background: #F4F5F7;
}

body.eco-public-medida .eco-dock-chip__thumb img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    display: block;
}

body.eco-public-medida .eco-dock-chip__thumb--light img {
    mix-blend-mode: multiply;
}

/* Prominent Connector Spotlight Mode when actively selecting connectors on Paso 3 */
body.eco-public-medida .eco-medida-summary__visual.is-step-connectors .eco-dock-chip {
    padding: 7px 12px 7px 7px;
    border-radius: 12px;
    background: rgba(10, 12, 16, 0.92);
    border-color: #B6E925;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.55);
    font-size: 12px;
}

body.eco-public-medida .eco-medida-summary__visual.is-step-connectors .eco-dock-chip__thumb {
    width: 46px;
    height: 46px;
    border-radius: 8px;
    padding: 4px;
}

body.eco-public-medida .eco-medida-summary__body {
    padding: 4px 24px 24px;
}

body.eco-public-medida .eco-medida-summary__price-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

body.eco-public-medida .eco-medida-summary__label {
    display: block;
    color: #9CA3AF;
    font-size: 12.5px;
    font-weight: 500;
    margin-bottom: 3px;
}

body.eco-public-medida .eco-medida-summary__price {
    color: #B6E925;
    font-size: 1.75rem;
    font-weight: 700;
    letter-spacing: -0.025em;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

body.eco-public-medida .eco-medida-summary__price.is-placeholder {
    color: #FFFFFF;
    font-size: 1.42rem;
}

body.eco-public-medida .eco-medida-summary__step {
    padding: 5px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #D4D4D8;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

body.eco-public-medida .eco-medida-summary__price-note {
    color: #848C9A;
    font-size: 12px;
    line-height: 1.45;
    margin: 8px 0 16px;
}

body.eco-public-medida .eco-medida-summary__list {
    margin: 0;
    padding: 0;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

body.eco-public-medida .eco-medida-summary__row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 9px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    font-size: 13px;
}

body.eco-public-medida .eco-medida-summary__row[hidden] {
    display: none;
}

body.eco-public-medida .eco-medida-summary__row dt {
    color: #8B93A3;
    font-weight: 400;
    margin: 0;
}

body.eco-public-medida .eco-medida-summary__row dd {
    color: #6B7280;
    font-weight: 500;
    margin: 0;
    text-align: right;
}

body.eco-public-medida .eco-medida-summary__row.is-filled dd {
    color: #FFFFFF;
    font-weight: 600;
}

body.eco-public-medida .eco-medida-summary__foot {
    margin-top: 16px;
}

body.eco-public-medida .eco-medida-summary__assurance {
    color: #848C9A;
    font-size: 11.5px;
    line-height: 1.5;
    margin: 0 0 10px;
}

body.eco-public-medida .eco-medida-summary__help {
    display: inline-flex !important;
    align-items: center;
    gap: 7px;
    color: #B6E925 !important;
    font-size: 12.5px !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    transition: gap 0.18s ease, opacity 0.18s ease;
}

body.eco-public-medida .eco-medida-summary__help:hover {
    gap: 10px;
    opacity: 0.92;
}

/* ============================================================================
   6. LIGHT PLATINUM TECHNICAL SPECS & PROCESS BAND (#F4F5F7 -> #FFFFFF)
   ============================================================================ */
body.eco-public-medida .eco-medida-light-band {
    width: 100%;
    padding: 68px 0 76px;
    background: #F4F5F7;
    color: #0B0D11;
    font-family: "Poppins", sans-serif;
    box-sizing: border-box;
    scroll-margin-top: 76px;
}

body.eco-public-medida .eco-medida-light-grid {
    display: grid;
    grid-template-columns: 1.05fr 0.95fr;
    gap: 28px;
    align-items: stretch;
}

body.eco-public-medida .eco-medida-card {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 18px;
    padding: 34px 36px;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.04);
    box-sizing: border-box;
}

body.eco-public-medida .eco-medida-card__title {
    color: #0B0D11 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 1.42rem !important;
    font-weight: 700 !important;
    letter-spacing: -0.025em !important;
    line-height: 1.2 !important;
    margin: 0 0 10px !important;
}

body.eco-public-medida .eco-medida-card__lead {
    color: #525866;
    font-size: 14px;
    line-height: 1.62;
    margin: 0 0 24px;
}

body.eco-public-medida .eco-medida-card__lead strong {
    color: #0B0D11;
}

body.eco-public-medida .eco-medida-spec-table {
    margin: 0;
    padding: 0;
    border-top: 1px solid #E5E7EB;
}

body.eco-public-medida .eco-medida-spec-table__row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 13px 0;
    border-bottom: 1px solid #ECEEF2;
    font-size: 14px;
}

body.eco-public-medida .eco-medida-spec-table__row:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

body.eco-public-medida .eco-medida-spec-table__row dt {
    color: #525866;
    font-weight: 400;
    margin: 0;
}

body.eco-public-medida .eco-medida-spec-table__row dd {
    color: #0B0D11;
    font-weight: 600;
    margin: 0;
    text-align: right;
    font-variant-numeric: tabular-nums;
}

/* 3-Step Swiss Editorial Process List */
body.eco-public-medida .eco-medida-process {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

body.eco-public-medida .eco-medida-process__item {
    display: grid;
    grid-template-columns: 38px 1fr;
    gap: 16px;
    align-items: start;
    padding-top: 18px;
    border-top: 1px solid #ECEEF2;
}

body.eco-public-medida .eco-medida-process__num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #0E1117;
    color: #B6E925;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.04em;
    flex-shrink: 0;
}

body.eco-public-medida .eco-medida-process__item h3 {
    color: #0B0D11 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 15px !important;
    font-weight: 600 !important;
    margin: 0 0 5px !important;
    line-height: 1.3 !important;
}

body.eco-public-medida .eco-medida-process__item p {
    color: #525866;
    font-size: 13.5px;
    line-height: 1.58;
    margin: 0;
}

/* Bottom Matte Obsidian Bridge Strip */
body.eco-public-medida .eco-medida-bridge {
    margin-top: 32px;
    background: #111318;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 18px;
    padding: 32px 38px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 28px;
}

body.eco-public-medida .eco-medida-bridge__copy h2 {
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 1.38rem !important;
    font-weight: 700 !important;
    letter-spacing: -0.025em !important;
    margin: 0 0 6px !important;
    line-height: 1.25 !important;
}

body.eco-public-medida .eco-medida-bridge__copy p {
    color: #A1A9B8;
    font-size: 14px;
    line-height: 1.55;
    margin: 0;
    max-width: 580px;
}

body.eco-public-medida .eco-medida-bridge__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}

/* ============================================================================
   7. RESPONSIVE BREAKPOINTS (LAPTOP, TABLET & MOBILE 390px)
   ============================================================================ */
@media (max-width: 1120px) {
    body.eco-public-medida .elementor-3913 > .elementor-element-2c716415 > .e-con-inner {
        grid-template-columns: minmax(300px, 0.8fr) minmax(0, 1.2fr) !important;
        gap: 22px !important;
    }

    body.eco-public-medida form.sabway-form {
        padding: 24px !important;
    }
}

@media (max-width: 960px) {
    body.eco-public-medida .eco-medida-masthead {
        padding: 90px 0 22px;
    }

    body.eco-public-medida .eco-medida-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    body.eco-public-medida .eco-medida-metrics__item:nth-child(2) {
        border-right: 0;
    }

    body.eco-public-medida .eco-medida-metrics__item:nth-child(1),
    body.eco-public-medida .eco-medida-metrics__item:nth-child(2) {
        border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    }

    body.eco-public-medida .eco-medida-light-grid {
        grid-template-columns: 1fr;
        gap: 24px;
    }

    body.eco-public-medida .elementor-3913 > .elementor-element-2c716415 > .e-con-inner {
        grid-template-columns: 1fr !important;
        gap: 22px !important;
    }

    /* On mobile/tablet, put interactive configurator first, live summary right below */
    body.eco-public-medida .elementor-3913 .elementor-element-1a1aaeda {
        grid-column: 1 !important;
        grid-row: 1 !important;
    }

    body.eco-public-medida .elementor-3913 .elementor-element-77807aaf {
        grid-column: 1 !important;
        grid-row: 2 !important;
        position: static !important;
    }

    body.eco-public-medida .eco-medida-bridge {
        flex-direction: column;
        align-items: flex-start;
        padding: 26px 24px;
    }
}

@media (max-width: 640px) {
    body.eco-public-medida .eco-medida-wrap,
    body.eco-public-medida .elementor-3913 > .elementor-element-2c716415 > .e-con-inner {
        padding-left: 16px !important;
        padding-right: 16px !important;
    }

    body.eco-public-medida .eco-medida-masthead {
        padding: 82px 0 18px;
    }

    body.eco-public-medida .eco-medida-masthead__head {
        margin-bottom: 18px;
    }

    body.eco-public-medida .eco-medida-masthead__title {
        font-size: 1.88rem !important;
    }

    body.eco-public-medida .eco-medida-metrics__item {
        padding: 12px 12px;
    }

    body.eco-public-medida .eco-medida-metrics__item strong {
        font-size: 13.5px;
    }

    body.eco-public-medida .eco-medida-metrics__item span {
        font-size: 11px;
    }

    body.eco-public-medida .elementor-3913 > .elementor-element-2c716415 {
        padding: 6px 0 48px !important;
    }

    body.eco-public-medida form.sabway-form {
        padding: 18px 14px 20px !important;
    }

    body.eco-public-medida .eco-medida-stepper {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
        margin-bottom: 18px;
        padding-bottom: 14px;
    }

    body.eco-public-medida form.sabway-form .price-display-section {
        grid-template-columns: 1fr;
        gap: 4px;
    }

    body.eco-public-medida form.sabway-form .price-display-section #dynamic-price-display {
        grid-column: 1;
        grid-row: auto;
        text-align: left;
        font-size: 1.5rem !important;
    }

    body.eco-public-medida form.sabway-form .voltage label > span,
    body.eco-public-medida form.sabway-form .amperage label > span {
        min-width: 70px !important;
        padding: 9px 12px !important;
        font-size: 13px !important;
    }

    body.eco-public-medida form.sabway-form .tipo-de-conector .label-container,
    body.eco-public-medida form.sabway-form .conector-de-carga .label-container {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 10px !important;
    }

    body.eco-public-medida .eco-step4-eng-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    body.eco-public-medida .eco-step4-total {
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
    }

    body.eco-public-medida form.sabway-form #sab-form-controls {
        flex-wrap: nowrap !important;
        gap: 8px !important;
    }

    body.eco-public-medida form.sabway-form .sab-back-button,
    body.eco-public-medida form.sabway-form .sab-next-button,
    body.eco-public-medida form.sabway-form #sab-submit-button {
        padding: 11px 14px !important;
        font-size: 13px !important;
        white-space: nowrap !important;
    }

    body.eco-public-medida .eco-medida-light-band {
        padding: 44px 0 56px;
    }

    body.eco-public-medida .eco-medida-card {
        padding: 24px 20px;
    }

    body.eco-public-medida .eco-medida-bridge__actions,
    body.eco-public-medida .eco-medida-bridge__actions .eco-min-btn {
        width: 100%;
    }
}
    </style>
    <?php
}, 1030);

add_action('wp_footer', function () {
    if (!ecolitio_is_public_medida_view()) {
        return;
    }
    ?>
    <script id="ecolitio-public-bateria-medida-js">
/**
 * EcoLitio Public Batería a Medida (/producto/bateria-medida/)
 *
 * Non-destructive UX layer layered over the existing Vite formController & Swiper:
 *   - Guarantees 100% first-click reliability on every radio pill, connector card, slider, and button
 *     by disabling Swiper's `preventClicks` / `simulateTouch` suppression, marking interactive controls
 *     `swiper-no-swiping`, and adding a pointer-jitter safeguard on radio labels.
 *   - Drives the 9-state Dynamic Studio Stage (initial kit, 12V, 24V, 36V, 48V, 52V, 60V, Interna, Externa)
 *     plus prominent live Connector Spotlight thumbnails so every button group visibly updates the viewer.
 *   - Starts directly on Paso 1, renders the unified 4-step rail, and syncs the Sticky Live Ledger.
 *
 * Strictly scoped to `body.eco-public-medida` (zero effect on B2B taller forms).
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-medida')) {
        return;
    }

    // 1. Sticky Header Scroll State
    function syncHeaderScroll() {
        document.body.classList.toggle('eco-scrolled', window.scrollY > 18);
    }
    syncHeaderScroll();
    window.addEventListener('scroll', syncHeaderScroll, { passive: true });

    var configSection = document.querySelector('.elementor-3913 > .elementor-element-2c716415');
    if (configSection && !configSection.id) {
        configSection.id = 'eco-medida-configurador';
    }

    var form = document.querySelector('form.sabway-form[data-battery-type="medida"]') || document.querySelector('form.sabway-form');
    if (!form) {
        return;
    }

    var summaryAside = document.querySelector('.eco-medida-summary');
    var STUDIO_MEDIA = summaryAside ? {
        initial: summaryAside.dataset.mediaInitial || '',
        v12: summaryAside.dataset.mediaV12 || '',
        v24: summaryAside.dataset.mediaV24 || '',
        v36: summaryAside.dataset.mediaV36 || '',
        v48: summaryAside.dataset.mediaV48 || '',
        v52: summaryAside.dataset.mediaV52 || '',
        v60: summaryAside.dataset.mediaV60 || '',
        internal: summaryAside.dataset.mediaInternal || '',
        external: summaryAside.dataset.mediaExternal || ''
    } : {};
    var ASSETS_BASE = summaryAside ? (summaryAside.dataset.assetsBase || '') : '';

    // Preload all 9 lightweight studio JPEGs on idle for instant 0ms crossfades
    function preloadStudioMedia() {
        Object.keys(STUDIO_MEDIA).forEach(function (k) {
            if (STUDIO_MEDIA[k]) {
                var img = new Image();
                img.src = STUDIO_MEDIA[k];
            }
        });
    }
    if (window.requestIdleCallback) {
        window.requestIdleCallback(preloadStudioMedia);
    } else {
        setTimeout(preloadStudioMedia, 450);
    }

    var SERIES_MAP = {
        '12V': 3,
        '24V': 7,
        '36V': 10,
        '48V': 13,
        '52V': 14,
        '60V': 16
    };

    var VOLT_KEY_MAP = {
        '12V': 'v12',
        '24V': 'v24',
        '36V': 'v36',
        '48V': 'v48',
        '52V': 'v52',
        '60V': 'v60'
    };

    var CHARGE_LABELS = {
        'conector-de-carga-1': 'GX16 · 3 pines',
        'conector-de-carga-2': 'Puerto RCA / Xiaomi',
        'conector-de-carga-3': 'Jack DC 5.5×2.1',
        'conector-de-carga-Sin conector de carga': 'Sin conector de carga'
    };

    var CHARGE_IMG_MAP = {
        'conector-de-carga-1': '1.png',
        'conector-de-carga-2': '2.png',
        'conector-de-carga-3': '3.png'
    };

    function formatChargeLabel(raw) {
        if (!raw) return '';
        if (CHARGE_LABELS[raw]) return CHARGE_LABELS[raw];
        return raw.replace(/^conector-de-carga-/, 'Conector ');
    }

    // Track user interaction intent so the studio viewer always reflects the button just clicked
    var userTouchedLocation = false;
    var lastVisualIntent = 'electrical'; // 'electrical' | 'location'
    var lastElecAxis = 'voltage';        // 'voltage' | 'amperage'

    var currentStageUrl = STUDIO_MEDIA.initial || '';
    var activeLayer = 'a';

    function crossfadeStudioImage(nextUrl, altText) {
        if (!nextUrl || nextUrl === currentStageUrl) return;
        var imgA = document.getElementById('eco-stage-img-a');
        var imgB = document.getElementById('eco-stage-img-b');
        if (!imgA || !imgB) return;

        currentStageUrl = nextUrl;
        var incoming = activeLayer === 'a' ? imgB : imgA;
        var outgoing = activeLayer === 'a' ? imgA : imgB;
        activeLayer = activeLayer === 'a' ? 'b' : 'a';

        var applySwap = function () {
            if (altText) incoming.alt = altText;
            incoming.classList.add('is-visible');
            outgoing.classList.remove('is-visible');
        };

        incoming.src = nextUrl;
        if (incoming.complete) {
            applySwap();
        } else {
            incoming.onload = applySwap;
        }
    }

    function ampToMediaKey(aNum) {
        if (aNum <= 5) return 'v12';
        if (aNum <= 10) return 'v24';
        if (aNum <= 15) return 'v36';
        if (aNum <= 20) return 'v48';
        if (aNum <= 30) return 'v52';
        return 'v60';
    }

    // Resolve exact studio image key + caption for Voltage & Amperage buttons
    function computeElectricalProfile(voltStr, ampStr) {
        var vNum = voltStr ? parseFloat(voltStr) : 0;
        var aNum = ampStr ? parseFloat(ampStr.replace(',', '.')) : 0;

        if (!vNum && !aNum) {
            return {
                mediaKey: 'initial',
                caption: 'Selecciona voltaje y capacidad'
            };
        }

        if (vNum && !aNum) {
            var sOnly = SERIES_MAP[voltStr] || Math.round(vNum / 3.6);
            return {
                mediaKey: VOLT_KEY_MAP[voltStr] || 'v36',
                caption: 'Arquitectura ' + voltStr + ' (' + sOnly + 'S · Celdas LG 21700)'
            };
        }

        if (!vNum && aNum) {
            var pOnly = Math.max(1, Math.round(aNum / 5));
            return {
                mediaKey: ampToMediaKey(aNum),
                caption: 'Capacidad ' + ampStr + ' (' + pOnly + 'P · Celdas LG 21700)'
            };
        }

        var sCount = SERIES_MAP[voltStr] || Math.max(3, Math.round(vNum / 3.6));
        var pCount = Math.max(1, Math.round(aNum / 5));
        var totalCells = sCount * pCount;
        var wh = Math.round(vNum * aNum);

        // Reflect whichever button group the user just clicked (Voltage vs Amperage) so every click responds visually
        var mediaKey = lastElecAxis === 'amperage' ? ampToMediaKey(aNum) : (VOLT_KEY_MAP[voltStr] || 'v36');

        return {
            mediaKey: mediaKey,
            caption: voltStr + ' · ' + ampStr + ' — ' + sCount + 'S' + pCount + 'P (' + totalCells + ' celdas · ' + wh + ' Wh)'
        };
    }

    function syncDynamicStudioStage() {
        var activeSlide = getActiveSlideIndex();
        var stageBox = document.getElementById('eco-medida-dynamic-stage');
        if (stageBox) {
            stageBox.classList.toggle('is-step-connectors', activeSlide === 3);
        }

        var voltage = form.querySelector('input[name="voltage"]:checked');
        var amperage = form.querySelector('input[name="amperage"]:checked');
        var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
        var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
        var charge = form.querySelector('input[name="conector-de-carga"]:checked');

        var voltVal = voltage ? voltage.value : '';
        var ampVal = amperage ? amperage.value : '';
        var locVal = location ? location.value : 'Externa';
        var elec = computeElectricalProfile(voltVal, ampVal);

        var targetKey = elec.mediaKey;
        var captionText = elec.caption;

        var showLocationVisual = (activeSlide === 2) || (activeSlide >= 3 && userTouchedLocation) || (lastVisualIntent === 'location' && activeSlide !== 1);

        if (showLocationVisual) {
            if (locVal === 'Interna') {
                targetKey = 'internal';
                var h = ((document.getElementById('alto-bateria') || {}).value || '').trim();
                var w = ((document.getElementById('ancho-bateria') || {}).value || '').trim();
                var l = ((document.getElementById('largo-bateria') || {}).value || '').trim();
                if (h && w && l) {
                    captionText = 'Batería interna · ' + h + ' × ' + w + ' × ' + l + ' cm';
                } else {
                    captionText = 'Batería interna · Alojamiento en cajón';
                }
            } else {
                targetKey = 'external';
                captionText = 'Batería externa · Bolsa rígida de anclaje';
            }
        }

        var nextImgUrl = STUDIO_MEDIA[targetKey] || STUDIO_MEDIA.v36 || STUDIO_MEDIA.initial;
        crossfadeStudioImage(nextImgUrl, captionText);

        var captionEl = document.getElementById('eco-medida-stage-caption');
        if (captionEl) {
            captionEl.textContent = captionText;
        }

        // Real-time Connector Preview Dock
        var dock = document.getElementById('eco-medida-connector-dock');
        var disChip = document.getElementById('eco-dock-discharge');
        var disImg = document.getElementById('eco-dock-discharge-img');
        var disTxt = document.getElementById('eco-dock-discharge-txt');
        var chgChip = document.getElementById('eco-dock-charge');
        var chgImg = document.getElementById('eco-dock-charge-img');
        var chgTxt = document.getElementById('eco-dock-charge-txt');

        var hasDis = false;
        if (connector && disChip && disTxt) {
            hasDis = true;
            var cVal = connector.value;
            var thumbWrapD = disImg ? disImg.parentElement : null;
            if (cVal === 'OTROS') {
                var customName = ((document.getElementById('text-input-conector') || {}).value || '').trim();
                disTxt.textContent = customName || 'Otro conector';
                if (thumbWrapD) thumbWrapD.style.display = 'none';
            } else {
                disTxt.textContent = cVal.replace('Conector ', '');
                if (disImg && ASSETS_BASE) {
                    disImg.src = ASSETS_BASE + 'conectores/' + encodeURIComponent(cVal) + '.png';
                    disImg.alt = cVal;
                }
                if (thumbWrapD) thumbWrapD.style.display = '';
            }
            disChip.hidden = false;
        } else if (disChip) {
            disChip.hidden = true;
        }

        var hasChg = false;
        if (charge && chgChip && chgTxt) {
            hasChg = true;
            var chgVal = charge.value;
            var thumbWrapC = chgImg ? chgImg.parentElement : null;
            var chgFile = CHARGE_IMG_MAP[chgVal] || '';
            if (chgFile && chgImg && ASSETS_BASE) {
                chgImg.src = ASSETS_BASE + 'conectores-de-carga/' + chgFile;
                chgImg.alt = formatChargeLabel(chgVal);
                if (thumbWrapC) thumbWrapC.style.display = '';
                chgTxt.textContent = formatChargeLabel(chgVal).split(' · ')[0];
            } else {
                if (thumbWrapC) thumbWrapC.style.display = 'none';
                chgTxt.textContent = 'Sin puerto carga';
            }
            chgChip.hidden = false;
        } else if (chgChip) {
            chgChip.hidden = true;
        }

        if (dock) {
            dock.hidden = !(hasDis || hasChg);
        }
    }

    // 2. Strip conflicting Tailwind v4 `!` utility classes, mark controls `swiper-no-swiping`,
    //    and attach first-click pointer safeguard so jittery clicks NEVER fail to select
    function sanitizeAndHardenClickability() {
        var stripClasses = [
            '!bg-black', '!bg-black-eco', '!bg-transparent', '!rounded-lg', '!rounded-full',
            '!px-4', '!py-6', '!px-9', '!py-2', '!px-14', '!py-3', '!p-4', '!p-2', '!mb-6',
            '!flex', '!flex-row', '!flex-col', '!justify-around', '!justify-between', '!justify-end',
            '!w-fit', '!border', '!border-white-eco', '!border-red-sabway', '!border-b',
            '!gap-y-6', '!gap-y-10', '!text-3xl', '!text-2xl', '!text-white-eco', '!text-black-eco',
            '!text-blue-eco-dark', '!h-fit', '!mb-0',
            'peer-checked:!text-white-eco', 'peer-checked:!font-bold', 'peer-checked:!bg-[var(--battery-color)]'
        ];

        var targets = [form].concat(Array.prototype.slice.call(form.querySelectorAll('*')));
        targets.forEach(function (el) {
            if (!el.classList || el.classList.length === 0) return;
            stripClasses.forEach(function (cls) {
                if (el.classList.contains(cls)) {
                    el.classList.remove(cls);
                }
            });
        });

        form.querySelectorAll('iconify-icon').forEach(function (ic) {
            ic.remove();
        });

        // Mark all interactive containers as `swiper-no-swiping` so Swiper never intercepts pointer/mouse events
        form.querySelectorAll('label, input, button, select, textarea, .label-container, .eco-slider-pack, #sab-form-controls').forEach(function (el) {
            el.classList.add('swiper-no-swiping');
        });

        // Prevent native image dragging inside connector cards
        form.querySelectorAll('label img').forEach(function (img) {
            img.setAttribute('draggable', 'false');
        });

        var spans = form.querySelectorAll('label > input[type="radio"] + span');
        spans.forEach(function (span) {
            span.removeAttribute('onmouseover');
            span.removeAttribute('onmouseout');
            span.style.removeProperty('background-color');
            span.style.removeProperty('color');
            span.style.removeProperty('border-color');
            span.style.removeProperty('font-weight');
        });

        form.querySelectorAll('.sab-next-button, #sab-submit-button, .price-display-section, #sab-step-4 li').forEach(function (el) {
            el.style.removeProperty('background-color');
            el.style.removeProperty('border-color');
            el.style.removeProperty('border');
            el.style.removeProperty('color');
        });

        // Belt-and-suspenders pointer safeguard on every radio <label>:
        // Even if the user moves their mouse 2–20px while clicking, releasing inside the same label immediately selects the radio
        form.querySelectorAll('label').forEach(function (label) {
            var radio = label.querySelector('input[type="radio"]');
            if (!radio || label.dataset.ecoClickGuard === '1') return;
            label.dataset.ecoClickGuard = '1';

            var downX = 0;
            var downY = 0;
            var isDown = false;

            label.addEventListener('pointerdown', function (e) {
                if (e.button !== undefined && e.button !== 0) return;
                downX = e.clientX;
                downY = e.clientY;
                isDown = true;
            });

            label.addEventListener('pointerup', function (e) {
                if (!isDown) return;
                isDown = false;
                var dx = Math.abs(e.clientX - downX);
                var dy = Math.abs(e.clientY - downY);
                if (dx < 28 && dy < 28 && !radio.checked) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    }

    // 3. Polish Spanish copy, fix dead `#` link, add charging connector captions & clean initial `$0`
    function polishFormCopyAndCaptions() {
        var priceEl = document.getElementById('dynamic-price-display');
        var livePriceEl = document.getElementById('eco-medida-live-price');
        var basePrice = livePriceEl && livePriceEl.dataset.basePrice ? livePriceEl.dataset.basePrice : '50,20 €';
        if (priceEl && /^\s*\$?0([.,]00)?\s*$/.test(priceEl.textContent || '')) {
            priceEl.textContent = 'Desde ' + basePrice;
            priceEl.classList.add('is-placeholder');
        }

        var energyIntro = form.querySelector('#sab-form-energy-advanced > p');
        if (energyIntro) {
            energyIntro.innerHTML =
                'El voltaje y el amperaje determinan la potencia y la autonomía real del pack. ' +
                '<a href="#eco-medida-specs" class="eco-medida-inline-link">Ver especificaciones LG 21700</a>';
        }

        var sliderPrompt = form.querySelector('.eco-slider-pack > p:first-child');
        if (sliderPrompt) {
            sliderPrompt.textContent = '¿Cuántos kilómetros de autonomía estimada buscas?';
        }
        var autonomyLabel = form.querySelector('.eco-slider-pack > p:last-child strong');
        if (autonomyLabel) {
            autonomyLabel.textContent = 'Autonomía estimada: ';
        }

        form.querySelectorAll('#sab-step-2 span').forEach(function (el) {
            if (el.textContent && el.textContent.indexOf('Cuantos motores') !== -1) {
                el.textContent = '¿Cuántos motores lleva tu patinete eléctrico?';
            }
        });

        form.querySelectorAll('.conector-de-carga label').forEach(function (label) {
            var input = label.querySelector('input[type="radio"]');
            var fig = label.querySelector('figure');
            if (input && fig && !label.querySelector('.eco-charge-caption')) {
                var caption = document.createElement('span');
                caption.className = 'eco-charge-caption';
                caption.textContent = formatChargeLabel(input.value);
                label.appendChild(caption);
            }
        });

        var otrosLabel = form.querySelector('label[for="input-connector-OTROS"]');
        var otrosSpan = otrosLabel ? otrosLabel.querySelector(':scope > span') : null;
        if (otrosLabel && otrosSpan && !otrosLabel.querySelector('.eco-otros-sub')) {
            otrosSpan.textContent = 'Otro conector';
            var sub = document.createElement('small');
            sub.className = 'eco-otros-sub';
            sub.textContent = 'Especificar modelo';
            otrosLabel.appendChild(sub);
        }

        var step4Title = form.querySelector('#sab-step-4 h2, #sab-step-4 h3');
        if (step4Title) {
            step4Title.textContent = 'Paso 4: Ficha de fabricación y cierre';
        }

        var step5Title = form.querySelector('#sab-step-5 h2, #sab-step-5 h3');
        if (step5Title && step5Title.textContent.indexOf('Gracias!') !== -1) {
            step5Title.textContent = 'Configuración añadida al carrito';
        }
    }

    // 3b. Build Non-Redundant Step 4 Engineering & Readiness Panel (Replaces duplicate <ul>)
    function buildStep4EngineeringPanel() {
        var step4 = document.getElementById('sab-step-4');
        if (!step4 || step4.querySelector('.eco-step4-panel')) return;

        var controls = step4.querySelector('#sab-form-controls');
        var panel = document.createElement('div');
        panel.className = 'eco-step4-panel swiper-no-swiping';
        panel.innerHTML =
            '<div id="eco-step4-status" class="eco-step4-status">' +
                '<p class="eco-step4-status__head">' +
                    '<span class="eco-step4-status__dot" aria-hidden="true"></span>' +
                    '<span id="eco-step4-status-title">Revisión de parámetros pendientes</span>' +
                '</p>' +
                '<p id="eco-step4-status-sub" class="eco-step4-status__sub">' +
                    'Completa las opciones marcadas para habilitar el ensamblaje a medida.' +
                '</p>' +
                '<div id="eco-step4-missing" class="eco-step4-missing"></div>' +
            '</div>' +
            '<div class="eco-step4-eng-grid" aria-label="Especificaciones calculadas del pack">' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Arquitectura interna</span>' +
                    '<strong id="eco-eng-matrix">Pendiente V / Ah</strong>' +
                    '<small id="eco-eng-cells">Celdas LG 21700 emparejadas</small>' +
                '</div>' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Energía y tensión de carga</span>' +
                    '<strong id="eco-eng-energy">— Wh</strong>' +
                    '<small id="eco-eng-charger">Selecciona voltaje en el Paso 1</small>' +
                '</div>' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Corriente continua admisible</span>' +
                    '<strong id="eco-eng-discharge">— A</strong>' +
                    '<small id="eco-eng-bms">BMS inteligente integrado</small>' +
                '</div>' +
                '<div class="eco-step4-eng-card">' +
                    '<span>Peso estimado del pack</span>' +
                    '<strong id="eco-eng-weight">— kg</strong>' +
                    '<small>Celdas + níquel puro + BMS</small>' +
                '</div>' +
            '</div>' +
            '<div class="eco-step4-included">' +
                '<h4 class="eco-step4-included__title">Qué incluye tu fabricación a medida</h4>' +
                '<ul class="eco-step4-included__list">' +
                    '<li>Ensamblaje en España con celdas originales LG 21700 y soldadura en níquel puro</li>' +
                    '<li>BMS calibrado con protección térmica, cortocircuito, sobrecarga y balanceo</li>' +
                    '<li>Doble aislamiento (papel cebada y Kapton), test de carga real y garantía EcoLitio</li>' +
                '</ul>' +
            '</div>' +
            '<div class="eco-step4-total">' +
                '<div>' +
                    '<span class="eco-step4-total__label">Importe total del pack</span>' +
                    '<span class="eco-step4-total__note">Fabricación bajo pedido · IVA incluido</span>' +
                '</div>' +
                '<div id="eco-step4-total-amount" class="eco-step4-total__amount is-placeholder">Desde 50,20 €</div>' +
            '</div>';

        if (controls) {
            step4.insertBefore(panel, controls);
        } else {
            step4.appendChild(panel);
        }

        panel.addEventListener('click', function (e) {
            var btn = e.target.closest('.eco-step4-jump');
            if (!btn) return;
            var slideIdx = parseInt(btn.dataset.gotoSlide, 10);
            var swiperEl = form.querySelector('.swiper-sab-batery');
            if (swiperEl && swiperEl.swiper && !isNaN(slideIdx)) {
                swiperEl.swiper.slideTo(slideIdx);
            }
        });
    }

    function syncStep4EngineeringPanel() {
        var statusBox = document.getElementById('eco-step4-status');
        if (!statusBox) return;

        var voltage = form.querySelector('input[name="voltage"]:checked');
        var amperage = form.querySelector('input[name="amperage"]:checked');
        var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
        var motors = form.querySelector('input[name="cantidad-motores"]:checked');
        var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
        var charge = form.querySelector('input[name="conector-de-carga"]:checked');

        var missingSteps = [];
        if (!voltage || !amperage) {
            missingSteps.push({ slide: 1, label: '01 · Elegir voltaje y amperaje' });
        }

        var isInternal = location && location.value === 'Interna';
        var hVal = parseFloat(((document.getElementById('alto-bateria') || {}).value || '').trim());
        var wVal = parseFloat(((document.getElementById('ancho-bateria') || {}).value || '').trim());
        var lVal = parseFloat(((document.getElementById('largo-bateria') || {}).value || '').trim());
        var dimsOk = !isInternal || (hVal > 0 && wVal > 0 && lVal > 0);

        if (!location || !motors || !dimsOk) {
            missingSteps.push({
                slide: 2,
                label: !dimsOk ? '02 · Indicar medidas del cajón (cm)' : '02 · Completar ubicación / motores'
            });
        }

        var customConnOk = true;
        if (connector && connector.value === 'OTROS') {
            var cTxt = ((document.getElementById('text-input-conector') || {}).value || '').trim();
            customConnOk = cTxt.length > 0;
        }
        if (!connector || !charge || !customConnOk) {
            missingSteps.push({ slide: 3, label: '03 · Seleccionar conectores' });
        }

        var titleEl = document.getElementById('eco-step4-status-title');
        var subEl = document.getElementById('eco-step4-status-sub');
        var missWrap = document.getElementById('eco-step4-missing');

        if (missingSteps.length === 0) {
            if (!statusBox.classList.contains('is-ready')) statusBox.classList.add('is-ready');
            if (titleEl) titleEl.textContent = 'Configuración completa y verificada para taller';
            if (subEl) subEl.textContent = 'Revisa tus elecciones en tu resumen y pulsa Finalizar Pedido para añadir al carrito.';
            if (missWrap && !missWrap.hidden) {
                missWrap.innerHTML = '';
                missWrap.hidden = true;
            }
        } else {
            if (statusBox.classList.contains('is-ready')) statusBox.classList.remove('is-ready');
            if (titleEl) titleEl.textContent = 'Faltan ' + missingSteps.length + (missingSteps.length === 1 ? ' paso por completar' : ' pasos por completar');
            if (subEl) subEl.textContent = 'Pulsa directamente para completar los datos necesarios antes de añadir al carrito:';
            if (missWrap) {
                var nextHtml = missingSteps.map(function (m) {
                    return '<button type="button" class="eco-step4-jump" data-goto-slide="' + m.slide + '">' + m.label + ' →</button>';
                }).join('');
                if (missWrap.innerHTML !== nextHtml) missWrap.innerHTML = nextHtml;
                missWrap.hidden = false;
            }
        }

        // Compute real electrical & physical specifications from selected V & Ah
        var vStr = voltage ? voltage.value : '';
        var aStr = amperage ? amperage.value : '';
        var vNum = vStr ? parseFloat(vStr) : 0;
        var aNum = aStr ? parseFloat(aStr.replace(',', '.')) : 0;

        var matEl = document.getElementById('eco-eng-matrix');
        var cellsEl = document.getElementById('eco-eng-cells');
        var engEl = document.getElementById('eco-eng-energy');
        var chgEl = document.getElementById('eco-eng-charger');
        var disEl = document.getElementById('eco-eng-discharge');
        var bmsEl = document.getElementById('eco-eng-bms');
        var wgtEl = document.getElementById('eco-eng-weight');

        var sCount = vStr ? (SERIES_MAP[vStr] || Math.max(3, Math.round(vNum / 3.6))) : 0;
        var pCount = aNum ? Math.max(1, Math.round(aNum / 5)) : 0;

        if (sCount && pCount) {
            var totalCells = sCount * pCount;
            var wh = Math.round(vNum * aNum);
            var maxChargeV = (sCount * 4.2).toFixed(1).replace('.', ',');
            var cutoffV = (sCount * 2.5).toFixed(1).replace('.', ',');
            var maxDisA = (pCount * 14.4).toFixed(1).replace('.', ',');
            var estKg = (totalCells * 0.070 * 1.12).toFixed(2).replace('.', ',');

            if (matEl) matEl.textContent = sCount + 'S' + pCount + 'P · ' + totalCells + ' celdas';
            if (cellsEl) cellsEl.textContent = sCount + ' en serie × ' + pCount + ' en paralelo (LG 21700)';
            if (engEl) engEl.textContent = wh + ' Wh nominales';
            if (chgEl) chgEl.textContent = 'Carga máx. ' + maxChargeV + ' V · Corte ' + cutoffV + ' V';
            if (disEl) disEl.textContent = 'Hasta ' + maxDisA + ' A';
            if (bmsEl) bmsEl.textContent = motors ? ('BMS dimensionado para ' + motors.value) : 'BMS inteligente integrado';
            if (wgtEl) wgtEl.textContent = '~' + estKg + ' kg';
        } else {
            if (matEl) matEl.textContent = sCount ? (sCount + 'S · falta capacidad') : 'Pendiente V / Ah';
            if (cellsEl) cellsEl.textContent = 'Celdas LG 21700 emparejadas';
            if (engEl) engEl.textContent = '— Wh';
            if (chgEl) chgEl.textContent = sCount ? ('Tensión máx. carga: ' + (sCount * 4.2).toFixed(1).replace('.', ',') + ' V') : 'Selecciona voltaje en el Paso 1';
            if (disEl) disEl.textContent = pCount ? ('Hasta ' + (pCount * 14.4).toFixed(1).replace('.', ',') + ' A') : '— A';
            if (bmsEl) bmsEl.textContent = 'BMS inteligente integrado';
            if (wgtEl) wgtEl.textContent = '— kg';
        }

        // Mirror final EUR price into Step 4 total box
        var dynPrice = document.getElementById('dynamic-price-display');
        var livePrice = document.getElementById('eco-medida-live-price');
        var step4Amount = document.getElementById('eco-step4-total-amount');
        if (step4Amount && dynPrice) {
            var raw = (dynPrice.textContent || '').trim();
            var isPh = raw === '' || raw.indexOf('Desde') === 0 || /^\$?0([.,]00)?$/.test(raw);
            if (isPh) {
                var bp = livePrice && livePrice.dataset.basePrice ? livePrice.dataset.basePrice : '50,20 €';
                step4Amount.textContent = 'Desde ' + bp;
                if (!step4Amount.classList.contains('is-placeholder')) step4Amount.classList.add('is-placeholder');
            } else {
                step4Amount.textContent = raw;
                if (step4Amount.classList.contains('is-placeholder')) step4Amount.classList.remove('is-placeholder');
            }
        }
    }

    // 4. Range Slider Lime Fill Sync
    var rangeInput = document.getElementById('sab-distance-range');
    function syncRangeTrack() {
        if (!rangeInput) return;
        var min = parseFloat(rangeInput.min) || 2;
        var max = parseFloat(rangeInput.max) || 317;
        var val = parseFloat(rangeInput.value) || min;
        var pct = max > min ? ((val - min) / (max - min)) * 100 : 0;
        pct = Math.max(0, Math.min(100, pct));
        rangeInput.style.setProperty('--eco-range-pct', pct.toFixed(1) + '%');
    }

    // 5. Unified 4-Step Interactive Stepper Bar
    var STEP_META = [
        { slide: 1, num: '01', label: 'Eléctrica', pill: 'Paso 1 de 4' },
        { slide: 2, num: '02', label: 'Dimensiones', pill: 'Paso 2 de 4' },
        { slide: 3, num: '03', label: 'Conectores', pill: 'Paso 3 de 4' },
        { slide: 4, num: '04', label: 'Pedido', pill: 'Paso 4 de 4' }
    ];

    var stepperEl = null;
    function buildUnifiedStepper() {
        var swiperEl = form.querySelector('.swiper-sab-batery');
        if (!swiperEl || form.querySelector('.eco-medida-stepper')) return;

        stepperEl = document.createElement('nav');
        stepperEl.className = 'eco-medida-stepper';
        stepperEl.setAttribute('aria-label', 'Pasos del configurador');

        STEP_META.forEach(function (item) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'eco-medida-stepper__btn';
            btn.dataset.targetSlide = String(item.slide);
            btn.innerHTML =
                '<span class="eco-medida-stepper__num">' + item.num + '</span>' +
                '<span class="eco-medida-stepper__label">' + item.label + '</span>';

            btn.addEventListener('click', function () {
                var sw = swiperEl.swiper;
                if (sw && typeof sw.slideTo === 'function') {
                    sw.slideTo(item.slide);
                }
            });
            stepperEl.appendChild(btn);
        });

        swiperEl.parentNode.insertBefore(stepperEl, swiperEl);
    }

    function getActiveSlideIndex() {
        var swiperEl = form.querySelector('.swiper-sab-batery');
        if (swiperEl && swiperEl.swiper && typeof swiperEl.swiper.activeIndex === 'number') {
            return swiperEl.swiper.activeIndex;
        }
        var slides = Array.prototype.slice.call(form.querySelectorAll('.swiper-slide'));
        var idx = slides.findIndex(function (s) {
            return s.classList.contains('swiper-slide-active');
        });
        return idx >= 0 ? idx : 1;
    }

    function syncStepperState() {
        var activeIdx = getActiveSlideIndex();
        var stepPill = document.getElementById('eco-medida-live-step-pill');

        if (stepperEl) {
            stepperEl.querySelectorAll('.eco-medida-stepper__btn').forEach(function (btn) {
                var sIdx = parseInt(btn.dataset.targetSlide, 10);
                btn.classList.toggle('is-active', activeIdx === sIdx);
                btn.classList.toggle('is-done', activeIdx > sIdx);
            });
        }

        if (stepPill) {
            if (activeIdx >= 1 && activeIdx <= 4) {
                stepPill.textContent = 'Paso ' + activeIdx + ' de 4';
            } else if (activeIdx > 4) {
                stepPill.textContent = 'Completado';
            } else {
                stepPill.textContent = 'Paso 1 de 4';
            }
        }
    }

    // 6. Live Sticky Configuration Summary Sync + Dynamic Studio Stage
    function setSummaryField(key, text, isFilled) {
        var row = document.querySelector('[data-summary-row="' + key + '"]');
        var valEl = document.querySelector('[data-summary-val="' + key + '"]');
        if (valEl) {
            valEl.textContent = text;
        }
        if (row) {
            row.classList.toggle('is-filled', !!isFilled);
        }
    }

    function syncLiveSummary() {
        var voltage = form.querySelector('input[name="voltage"]:checked');
        var amperage = form.querySelector('input[name="amperage"]:checked');
        var location = form.querySelector('input[name="ubicacion-de-bateria"]:checked');
        var motors = form.querySelector('input[name="cantidad-motores"]:checked');
        var connector = form.querySelector('input[name="tipo-de-conector"]:checked');
        var charge = form.querySelector('input[name="conector-de-carga"]:checked');
        var distSpan = form.querySelector('.eco-distance-for-slider');

        setSummaryField('voltage', voltage ? voltage.value : 'Pendiente', !!voltage);
        setSummaryField('amperage', amperage ? amperage.value : 'Pendiente', !!amperage);

        var hasElec = !!(voltage && amperage);
        var distText = hasElec && distSpan ? distSpan.textContent.trim().replace(/km$/i, ' km') : '—';
        setSummaryField('autonomy', distText, hasElec);

        var locVal = location ? location.value : 'Externa';
        setSummaryField('location', locVal, !!location);

        var dimRow = document.querySelector('[data-summary-row="dimensions"]');
        if (dimRow) {
            var isInternal = locVal === 'Interna';
            dimRow.hidden = !isInternal;
            if (isInternal) {
                var h = (document.getElementById('alto-bateria') || {}).value || '';
                var w = (document.getElementById('ancho-bateria') || {}).value || '';
                var l = (document.getElementById('largo-bateria') || {}).value || '';
                var hasDims = !!(h && w && l);
                setSummaryField('dimensions', hasDims ? h + ' × ' + w + ' × ' + l + ' cm' : 'Pendiente', hasDims);
            }
        }

        setSummaryField('motors', motors ? motors.value : 'Pendiente', !!motors);

        var modelRow = document.querySelector('[data-summary-row="model"]');
        var modelVal = ((document.getElementById('modelo-patinete') || {}).value || '').trim();
        if (modelRow) {
            modelRow.hidden = !modelVal;
            if (modelVal) {
                setSummaryField('model', modelVal, true);
            }
        }

        var connText = 'Pendiente';
        var connFilled = false;
        if (connector) {
            if (connector.value === 'OTROS') {
                var customVal = ((document.getElementById('text-input-conector') || {}).value || '').trim();
                connText = customVal || 'Otro conector';
            } else {
                connText = connector.value;
            }
            connFilled = true;
        }
        setSummaryField('connector', connText, connFilled);

        var chargeText = charge ? formatChargeLabel(charge.value) : 'Pendiente';
        setSummaryField('charge', chargeText, !!charge);

        var step4Charge = form.querySelector('#sab-step-4 .final-check-conector-de-carga p');
        if (step4Charge && charge && step4Charge.textContent.indexOf('conector-de-carga-') === 0) {
            step4Charge.textContent = formatChargeLabel(charge.value);
        }

        var dynPrice = document.getElementById('dynamic-price-display');
        var livePrice = document.getElementById('eco-medida-live-price');
        var liveNote = document.getElementById('eco-medida-live-price-note');
        if (dynPrice && livePrice) {
            var rawText = (dynPrice.textContent || '').trim();
            var isPlaceholder =
                rawText === '' ||
                rawText.indexOf('Desde') === 0 ||
                /^\$?0([.,]00)?$/.test(rawText);

            if (dynPrice.classList.contains('is-placeholder') !== isPlaceholder) {
                dynPrice.classList.toggle('is-placeholder', isPlaceholder);
            }

            if (isPlaceholder) {
                var baseP = livePrice.dataset.basePrice || '50,20 €';
                livePrice.textContent = 'Desde ' + baseP;
                livePrice.classList.add('is-placeholder');
                if (liveNote) {
                    liveNote.textContent = 'Selecciona voltaje y amperaje para calcular el importe exacto · IVA incl.';
                }
            } else {
                livePrice.textContent = rawText;
                livePrice.classList.remove('is-placeholder');
                if (liveNote) {
                    liveNote.textContent = 'Precio calculado para tu configuración · IVA incluido';
                }
            }
        }

        syncDynamicStudioStage();
        syncStep4EngineeringPanel();
    }

    // 7. Swiper Instance Hardening & Smooth Scroll Lock
    var initialJumpDone = false;
    function scrollToConfiguratorSmooth() {
        var target = document.getElementById('eco-medida-configurador');
        if (!target) return;
        var y = target.getBoundingClientRect().top + window.scrollY - 88;
        if (y < 0) y = 0;
        window.scrollTo({ top: y, behavior: 'smooth' });
    }

    function bindSwiperHooks() {
        var swiperEl = form.querySelector('.swiper-sab-batery');
        if (!swiperEl) return;

        var attachToInstance = function (sw) {
            if (!sw || sw._ecoMedidaBound) return;
            sw._ecoMedidaBound = true;

            // CRITICAL FIX: Disable Swiper's click-swallowing on pointer jitter inside slides
            if (sw.params) {
                sw.params.preventClicks = false;
                sw.params.preventClicksPropagation = false;
                sw.params.touchStartPreventDefault = false;
                sw.params.simulateTouch = false;
                sw.params.noSwiping = true;
            }
            sw.allowTouchMove = false;
            sw.allowClick = true;

            swiperEl.scrollLeft = 0;

            if (sw.activeIndex === 0 && typeof sw.slideTo === 'function') {
                sw.slideTo(1, 0, false);
                window.scrollTo(0, 0);
            }
            if (typeof sw.update === 'function') {
                sw.update();
            }
            if (typeof sw.updateAutoHeight === 'function') {
                sw.updateAutoHeight(0);
            }
            initialJumpDone = true;
            syncStepperState();
            syncDynamicStudioStage();

            sw.on('touchStart', function () {
                sw.allowClick = true;
            });
            sw.on('touchMove', function () {
                sw.allowClick = true;
            });

            sw.on('slideChange', function () {
                swiperEl.scrollLeft = 0;
                if (sw.activeIndex === 0 && initialJumpDone) {
                    sw.slideTo(1, 0, false);
                    return;
                }
                if (sw.activeIndex === 2) {
                    userTouchedLocation = true;
                }
                syncStepperState();
                syncLiveSummary();
                if (initialJumpDone) {
                    setTimeout(scrollToConfiguratorSmooth, 45);
                }
            });
            sw.on('slideChangeTransitionEnd', function () {
                swiperEl.scrollLeft = 0;
                syncStepperState();
                syncLiveSummary();
                if (typeof sw.updateAutoHeight === 'function') {
                    sw.updateAutoHeight(200);
                }
            });

            var resetBtn = document.getElementById('reset-form-button');
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    userTouchedLocation = false;
                    lastVisualIntent = 'electrical';
                    lastElecAxis = 'voltage';
                    setTimeout(function () {
                        sw.slideTo(1, 0, false);
                        syncStepperState();
                        syncLiveSummary();
                    }, 30);
                });
            }
        };

        if (swiperEl.swiper) {
            attachToInstance(swiperEl.swiper);
        } else {
            var tries = 0;
            var timer = setInterval(function () {
                tries++;
                if (swiperEl.swiper) {
                    attachToInstance(swiperEl.swiper);
                    clearInterval(timer);
                } else if (tries > 25) {
                    clearInterval(timer);
                }
            }, 100);
        }

        var wrapper = swiperEl.querySelector('.swiper-wrapper');
        if (wrapper && window.MutationObserver) {
            new MutationObserver(function (mutations) {
                var slideChanged = mutations.some(function (m) {
                    return m.target && m.target.classList && m.target.classList.contains('swiper-slide');
                });
                if (!slideChanged) return;
                syncStepperState();
                syncLiveSummary();
            }).observe(wrapper, { attributes: true, subtree: true, attributeFilter: ['class'] });
        }
    }

    var priceNode = document.getElementById('dynamic-price-display');
    if (priceNode && window.MutationObserver) {
        new MutationObserver(function () {
            syncLiveSummary();
        }).observe(priceNode, { childList: true, characterData: true, subtree: true });
    }

    form.addEventListener('change', function (e) {
        var nm = e.target && e.target.name ? e.target.name : '';
        if (nm === 'ubicacion-de-bateria' || nm === 'alto-bateria' || nm === 'ancho-bateria' || nm === 'largo-bateria') {
            userTouchedLocation = true;
            lastVisualIntent = 'location';
        } else if (nm === 'voltage') {
            lastVisualIntent = 'electrical';
            lastElecAxis = 'voltage';
        } else if (nm === 'amperage' || nm === 'sab-distance-range') {
            lastVisualIntent = 'electrical';
            lastElecAxis = 'amperage';
        }
        syncRangeTrack();
        setTimeout(syncLiveSummary, 20);
    });

    form.addEventListener('input', function (e) {
        var id = e.target && e.target.id ? e.target.id : '';
        if (id === 'alto-bateria' || id === 'ancho-bateria' || id === 'largo-bateria') {
            userTouchedLocation = true;
            lastVisualIntent = 'location';
        } else if (id === 'sab-distance-range') {
            lastVisualIntent = 'electrical';
            lastElecAxis = 'amperage';
        }
        syncRangeTrack();
        syncLiveSummary();
    });

    var submitBtn = document.getElementById('sab-submit-button');
    if (submitBtn && window.MutationObserver) {
        new MutationObserver(function () {
            submitBtn.querySelectorAll('iconify-icon').forEach(function (ic) {
                ic.remove();
            });
        }).observe(submitBtn, { childList: true });
    }

    sanitizeAndHardenClickability();
    polishFormCopyAndCaptions();
    buildStep4EngineeringPanel();
    buildUnifiedStepper();
    syncRangeTrack();
    syncStepperState();
    syncLiveSummary();
    bindSwiperHooks();
})();
    </script>
    <?php
}, 1030);
/* ECOLITIO_MEDIDA_MINIMAL_END */

/* ECOLITIO_CLEAN_TITLES_NO_EMOJIS_START */
add_action('wp_head', function () {
    if (!function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return;
    }
    ?>
    <style id="ecolitio-clean-titles-no-emojis-css">
    /* Remove uppercase eyebrows/kickers & breadcrumbs above main titles across all public pages */
    body.home .eco-min-kicker,
    body.home .eco-band-head__eyebrow,
    body.home .eco-fc-eyebrow,
    body.home section#preguntas-frecuentes .eco-faq-aside__eyebrow,
    body.eco-public-tienda .eco-shop-kicker,
    .eco-bat-arch-kicker,
    .elementor-2553 .woocommerce-breadcrumb,
    .elementor-2553 .storefront-breadcrumb,
    .elementor-2553 .elementor-widget-woocommerce-breadcrumb,
    /* Remove raw WooCommerce zoom emoji (🔍) and decorative step/spec icon badges */
    body.ecolitio-theme .woocommerce-product-gallery__trigger,
    body.home .eco-spec-icon {
        display: none !important;
    }
    </style>
    <?php
}, 1035);
/* ECOLITIO_CLEAN_TITLES_NO_EMOJIS_END */

/* ECOLITIO_CELDAS_MINIMAL_START */
/**
 * EcoLitio Public Celdas PowerCycle (/categoria-producto/celdas/, Template 2481)
 *
 * Ultra-clean, quiet minimalist showcase strictly isolated from B2B taller roles
 * via ecolitio_is_public_shopper():
 *   - Open editorial header with seamless feathered studio photography (zero boxes/clutter).
 *   - Immediate 4-column spacious cell gallery (zero redundant filter/sort bars or inner boxes).
 *   - Quiet 3-column hairline footer note with custom battery link.
 *
 * @package Ecolitio
 * @since   1.2.1
 */

/**
 * Determine whether the current request is the public /categoria-producto/celdas/ archive.
 *
 * @return bool
 */
function ecolitio_is_public_celdas_view()
{
    return function_exists('is_product_category')
        && is_product_category('celdas')
        && function_exists('ecolitio_is_public_shopper')
        && ecolitio_is_public_shopper();
}

/**
 * Add dedicated `eco-public-celdas` body class strictly for public shoppers on /categoria-producto/celdas/.
 */
add_filter('body_class', 'ecolitio_add_public_celdas_body_class', 25);
function ecolitio_add_public_celdas_body_class($classes)
{
    if (ecolitio_is_public_celdas_view()) {
        $classes[] = 'eco-public-celdas';
    }
    return $classes;
}

/**
 * Concise card metadata for the 4 flagship PowerCycle cells.
 *
 * @return array<int, array<string, string>>
 */
function ecolitio_get_celdas_catalog_specs()
{
    return array(
        2131 => array(
            'format'    => '18650',
            'cleanName' => 'LG MH1 · 3,2 Ah',
            'specLine'  => '3.200 mAh · 10 A continuos · 3,6 V',
        ),
        2122 => array(
            'format'    => '21700',
            'cleanName' => 'Samsung 48X · 4,8 Ah',
            'specLine'  => '4.800 mAh · 10 A continuos · 3,6 V',
        ),
        2127 => array(
            'format'    => '21700',
            'cleanName' => 'Molicel P42A · 4,2 Ah',
            'specLine'  => '4.200 mAh · 45 A alta descarga · 3,6 V',
        ),
        2129 => array(
            'format'    => '21700',
            'cleanName' => 'Molicel P45B · 4,5 Ah',
            'specLine'  => '4.500 mAh · 45 A alta descarga · 3,6 V',
        ),
    );
}

/**
 * Build localized JS configuration passed to js/public-celdas.js.
 *
 * @return array<string, mixed>
 */
function ecolitio_get_celdas_js_config()
{
    return array(
        'cells' => ecolitio_get_celdas_catalog_specs(),
    );
}

/**
 * Order /categoria-producto/celdas/ cleanly: LG 18650 -> Samsung 48X -> Molicel P42A -> Molicel P45B.
 */
add_filter('posts_orderby', 'ecolitio_order_celdas_archive', 25, 2);
function ecolitio_order_celdas_archive($orderby, $query)
{
    if (is_admin() || !ecolitio_is_public_celdas_view()) {
        return $orderby;
    }

    if ($query->get('post_type') === 'product' || $query->is_main_query()) {
        global $wpdb;
        return "FIELD({$wpdb->posts}.ID, 2131, 2122, 2127, 2129) ASC, {$wpdb->posts}.menu_order ASC";
    }

    return $orderby;
}

/**
 * Render the open, airy minimalist PowerCycle header right above the 4-card gallery.
 *
 * @return string
 */
function ecolitio_render_celdas_top_html()
{
    $hero_img = esc_url(home_url('/wp-content/uploads/2026/11/ecolitio-celdas-powercycle-estudio.jpg'));

    ob_start();
    ?>
    <header class="eco-celdas-intro" aria-label="Celdas de litio PowerCycle">
        <div class="eco-celdas-intro__copy">
            <h1 class="eco-celdas-intro__title">
                Celdas <span class="eco-lime-text">PowerCycle.</span>
            </h1>
            <p class="eco-celdas-intro__lead">
                Celdas originales 18650 y 21700 de LG, Samsung y Molicel, verificadas individualmente con más del 80&nbsp;% de capacidad útil y 12 meses de garantía.
            </p>
            <p class="eco-celdas-intro__meta">
                Formatos 18650 y 21700 <span>·</span> 10 A a 45 A continuos <span>·</span> Impedancia emparejada en laboratorio
            </p>
        </div>

        <div class="eco-celdas-intro__media">
            <img
                src="<?php echo $hero_img; ?>"
                alt="Celdas cilíndricas 18650 y 21700 PowerCycle en estudio oscuro"
                width="1200"
                height="896"
                fetchpriority="high"
                decoding="async"
            >
        </div>
    </header>
    <?php
    return ob_get_clean();
}

/**
 * Render the quiet, open 3-column architectural note below the 4 cells.
 *
 * @return string
 */
function ecolitio_render_celdas_bottom_html()
{
    $custom_url = esc_url(home_url('/producto/bateria-medida/'));

    ob_start();
    ?>
    <footer class="eco-celdas-foot" aria-label="Garantía PowerCycle y fabricación a medida">
        <div class="eco-celdas-foot__item">
            <strong>Capacidad real comprobada</strong>
            <p>Ensayo individual de carga y descarga con más del 80&nbsp;% de vida útil garantizada y 12 meses de respaldo.</p>
        </div>
        <div class="eco-celdas-foot__item">
            <strong>Lotes equilibrados en mΩ</strong>
            <p>Agrupamos las unidades por resistencia interna y voltaje para montajes estables en serie y paralelo.</p>
        </div>
        <div class="eco-celdas-foot__item eco-celdas-foot__item--cta">
            <strong>¿Prefieres el pack ya ensamblado?</strong>
            <p>Fabricamos tu batería completa soldada con níquel puro y BMS a tus medidas exactas.</p>
            <a href="<?php echo $custom_url; ?>" class="eco-celdas-foot__link">Configurar batería a medida →</a>
        </div>
    </footer>
    <?php
    return ob_get_clean();
}

/**
 * Inject the clean intro & quiet footer note around Elementor Loop Grid (`9f02267`)
 * ONLY on public /categoria-producto/celdas/ requests.
 */
add_filter('elementor/widget/render_content', 'ecolitio_inject_celdas_archive_sections', 20, 2);
function ecolitio_inject_celdas_archive_sections($widget_content, $widget)
{
    if (!ecolitio_is_public_celdas_view() || !is_object($widget) || !method_exists($widget, 'get_id')) {
        return $widget_content;
    }

    if ($widget->get_id() !== '9f02267') {
        return $widget_content;
    }

    if (strpos($widget_content, 'eco-celdas-intro') !== false) {
        return $widget_content;
    }

    return ecolitio_render_celdas_top_html() . $widget_content . ecolitio_render_celdas_bottom_html();
}

/**
 * Technical SEO Title & Meta Description for /categoria-producto/celdas/.
 */
add_filter('pre_get_document_title', 'ecolitio_celdas_seo_title', 100);
add_filter('aioseo_title', 'ecolitio_celdas_seo_title', 100);
function ecolitio_celdas_seo_title($title)
{
    if (ecolitio_is_public_celdas_view()) {
        return 'Celdas PowerCycle 18650 y 21700 | LG, Samsung y Molicel · EcoLitio';
    }
    return $title;
}

add_filter('aioseo_description', 'ecolitio_celdas_seo_description', 100);
function ecolitio_celdas_seo_description($desc)
{
    if (ecolitio_is_public_celdas_view()) {
        return 'Celdas cilíndricas de litio 18650 y 21700 PowerCycle (LG MH1, Samsung 48X, Molicel P42A y P45B) verificadas en laboratorio con 12 meses de garantía.';
    }
    return $desc;
}

add_action('wp_head', function () {
    if (!ecolitio_is_public_celdas_view()) {
        return;
    }
    ?>
    <style id="ecolitio-public-celdas-css">
/**
 * EcoLitio Public Celdas PowerCycle (/categoria-producto/celdas/, Template 2481)
 *
 * Ultra-clean, quiet minimalist showcase strictly scoped to `body.eco-public-celdas`.
 * Generous negative space, pure typography, zero cluttered boxes or redundant controls.
 *
 * @package Ecolitio
 * @since   1.2.1
 */

/* ============================================================================
   1. CANVAS & HIDE DEFAULT UNSTYLED HEADING / BREADCRUMBS
   ============================================================================ */
body.eco-public-celdas {
    background-color: #0A0C10 !important;
    color: #F4F5F7;
}

body.eco-public-celdas .elementor-2481 .elementor-element-3076e35,
body.eco-public-celdas .woocommerce-breadcrumb,
body.eco-public-celdas .storefront-breadcrumb {
    display: none !important;
}

body.eco-public-celdas .elementor-2481 .elementor-element-57e07be {
    max-width: 1320px !important;
    width: 100% !important;
    margin-left: auto !important;
    margin-right: auto !important;
    padding: 36px 28px 84px !important;
    box-sizing: border-box !important;
}

body.eco-public-celdas .elementor-2481 .elementor-element-57e07be > .e-con-inner {
    max-width: 100% !important;
    padding: 0 !important;
    gap: 0 !important;
}

body.eco-public-celdas .elementor-2481 .elementor-element-9f02267 {
    width: 100% !important;
}

body.eco-public-celdas .eco-lime-text {
    color: #B6E925;
}

/* ============================================================================
   2. OPEN EDITORIAL INTRO (BORDERLESS, SEAMLESS STUDIO STAGE)
   ============================================================================ */
.eco-celdas-intro {
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
    align-items: center;
    gap: 44px;
    padding: 8px 0 42px;
    margin-bottom: 44px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    font-family: "Poppins", sans-serif;
}

.eco-celdas-intro__title {
    font-family: "Poppins", sans-serif !important;
    font-size: clamp(2.35rem, 3.6vw, 3.25rem) !important;
    font-weight: 700 !important;
    letter-spacing: -0.035em !important;
    line-height: 1.06 !important;
    color: #FFFFFF !important;
    margin: 0 0 16px !important;
}

.eco-celdas-intro__lead {
    font-size: 1.02rem;
    line-height: 1.68;
    color: #A1A8B5;
    max-width: 540px;
    margin: 0 0 20px;
}

.eco-celdas-intro__meta {
    font-size: 13px;
    font-weight: 400;
    line-height: 1.5;
    color: #6E7685;
    margin: 0;
}

.eco-celdas-intro__meta span {
    color: #B6E925;
    margin: 0 8px;
}

.eco-celdas-intro__media {
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.eco-celdas-intro__media img {
    width: 100%;
    max-width: 480px;
    height: auto;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    display: block;
    -webkit-mask-image: radial-gradient(ellipse 72% 68% at 50% 50%, #000000 38%, rgba(0, 0, 0, 0.55) 68%, transparent 96%);
    mask-image: radial-gradient(ellipse 72% 68% at 50% 50%, #000000 38%, rgba(0, 0, 0, 0.55) 68%, transparent 96%);
}

/* ============================================================================
   3. SPACIOUS 4-COLUMN GALLERY & CLEAN MINIMALIST CARDS
   ============================================================================ */
body.eco-public-celdas .elementor-2481 .elementor-element-9f02267 .elementor-loop-container {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 22px !important;
    width: 100% !important;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-66b5993 {
    background-color: #0E1117 !important;
    border: 1px solid rgba(255, 255, 255, 0.065) !important;
    border-radius: 16px !important;
    transition: border-color 0.24s ease, transform 0.24s ease, box-shadow 0.24s ease !important;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-66b5993:hover {
    border-color: rgba(182, 233, 37, 0.32) !important;
    transform: translateY(-3px) !important;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.45) !important;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-9a29317 {
    position: relative !important;
    background: radial-gradient(circle at 50% 52%, #131824 0%, #090B10 76%) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
    padding: 34px 28px 26px !important;
}

/* Single Whisper-Quiet Format Tag */
.eco-celda-fmt {
    position: absolute;
    top: 14px;
    left: 14px;
    z-index: 5;
    font-family: "Poppins", sans-serif;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 0.04em;
    color: #9CA3AF;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 6px;
    padding: 3px 9px;
    line-height: 1.25;
    pointer-events: none;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-777723e {
    padding: 20px 22px 16px !important;
    gap: 6px !important;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
    display: block !important;
    -webkit-line-clamp: unset !important;
    overflow: visible !important;
    font-size: 16.5px !important;
    font-weight: 600 !important;
    letter-spacing: -0.015em !important;
    line-height: 1.32 !important;
    min-height: 0 !important;
    color: #FFFFFF !important;
    margin: 0 !important;
}

.eco-celda-spec-line {
    font-family: "Poppins", sans-serif;
    font-size: 13px;
    font-weight: 400;
    line-height: 1.45;
    color: #8B93A1;
    margin: 0 0 10px;
}

body.eco-public-celdas .elementor-2484 .eco-card-price .price,
body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price {
    font-size: 19.5px !important;
    font-weight: 600 !important;
    color: #FFFFFF !important;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price span,
body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price .woocommerce-Price-amount,
body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price bdi {
    font-size: 19.5px !important;
    font-weight: 600 !important;
}

.eco-celda-unit-suffix {
    font-size: 13px !important;
    font-weight: 400 !important;
    color: #6E7685 !important;
    margin-left: 3px;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-84441c3 {
    padding: 0 22px 22px !important;
}

body.eco-public-celdas .eco-card-action-btn {
    background: #12161F !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 10px !important;
    padding: 11px 16px !important;
    font-size: 13.5px !important;
    color: #E5E7EB !important;
}

body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-66b5993:hover .eco-card-action-btn,
body.eco-public-celdas .eco-card-action-btn:hover {
    background: #B6E925 !important;
    border-color: #B6E925 !important;
    color: #0A0C10 !important;
}

/* ============================================================================
   4. QUIET 3-COLUMN ARCHITECTURAL FOOTER STRIP (BORDERLESS, AIRY)
   ============================================================================ */
.eco-celdas-foot {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 40px;
    margin-top: 64px;
    padding-top: 36px;
    border-top: 1px solid rgba(255, 255, 255, 0.07);
    font-family: "Poppins", sans-serif;
}

.eco-celdas-foot__item strong {
    display: block;
    font-size: 14.5px;
    font-weight: 600;
    color: #FFFFFF;
    margin-bottom: 6px;
    letter-spacing: -0.01em;
}

.eco-celdas-foot__item p {
    font-size: 13.5px;
    line-height: 1.62;
    color: #8B93A1;
    margin: 0;
}

.eco-celdas-foot__link {
    display: inline-block;
    margin-top: 10px;
    font-size: 13.5px;
    font-weight: 600;
    color: #B6E925 !important;
    text-decoration: none !important;
    transition: opacity 0.18s ease;
}

.eco-celdas-foot__link:hover {
    opacity: 0.85;
    text-decoration: underline !important;
}

/* ============================================================================
   5. RESPONSIVE BREAKPOINTS (TABLET & MOBILE 390px)
   ============================================================================ */
@media (max-width: 1080px) {
    body.eco-public-celdas .elementor-2481 .elementor-element-9f02267 .elementor-loop-container {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 18px !important;
    }
}

@media (max-width: 860px) {
    .eco-celdas-intro {
        grid-template-columns: 1fr;
        gap: 24px;
        padding: 4px 0 32px;
        margin-bottom: 32px;
    }

    .eco-celdas-intro__media img {
        max-width: 100%;
        max-height: 240px;
    }

    .eco-celdas-foot {
        grid-template-columns: 1fr;
        gap: 24px;
        margin-top: 48px;
        padding-top: 28px;
    }
}

@media (max-width: 640px) {
    body.eco-public-celdas .elementor-2481 .elementor-element-57e07be {
        padding: 20px 16px 60px !important;
    }

    .eco-celdas-intro__lead {
        font-size: 0.94rem;
        margin-bottom: 14px;
    }

    .eco-celdas-intro__meta {
        font-size: 12px;
    }

    body.eco-public-celdas .elementor-2481 .elementor-element-9f02267 .elementor-loop-container {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px !important;
    }

    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-9a29317 {
        padding: 28px 14px 16px !important;
    }

    .eco-celda-fmt {
        top: 9px;
        left: 9px;
        font-size: 10px;
        padding: 2px 7px;
    }

    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-777723e {
        padding: 14px 13px 12px !important;
        gap: 5px !important;
    }

    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
        font-size: 13.5px !important;
        line-height: 1.32 !important;
    }

    .eco-celda-spec-line {
        font-size: 11.5px;
        line-height: 1.38;
        margin-bottom: 6px;
    }

    body.eco-public-celdas .elementor-2484 .eco-card-price .price,
    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price,
    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price span,
    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price .woocommerce-Price-amount,
    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-eco9prc .price bdi {
        font-size: 16.5px !important;
    }

    .eco-celda-unit-suffix {
        font-size: 11.5px !important;
    }

    body.eco-public-celdas .elementor-2484 .elementor-element.elementor-element-84441c3 {
        padding: 0 13px 14px !important;
    }

    body.eco-public-celdas .eco-card-action-btn {
        padding: 9px 12px !important;
        font-size: 12.5px !important;
    }
}
    </style>
    <?php
}, 1032);

add_action('wp_footer', function () {
    if (!ecolitio_is_public_celdas_view()) {
        return;
    }
    ?>
    <script id="ecolitio-public-celdas-cfg">
    window.ecoCeldasConfig = <?php echo wp_json_encode(ecolitio_get_celdas_js_config()); ?>;
    </script>
    <script id="ecolitio-public-celdas-js">
/**
 * EcoLitio Public Celdas PowerCycle (/categoria-producto/celdas/)
 *
 * Quiet minimalist card refinement scoped strictly to `body.eco-public-celdas`:
 *   - Adds a single subtle format tag (`18650` / `21700`) per card.
 *   - Formats concise product titles (`Samsung 48X · 4,8 Ah`) and a single clean
 *     electrical spec line (`4.800 mAh · 10 A continuos · 3,6 V`) + `/ ud.` suffix.
 *
 * @package Ecolitio
 * @since   1.2.1
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-celdas')) {
        return;
    }

    var cfg = window.ecoCeldasConfig || {};
    var cellsMap = cfg.cells || {};

    function extractProductId(el) {
        if (!el || !el.className) return 0;
        var m = el.className.match(/\bpost-(\d+)\b/) || el.className.match(/\be-loop-item-(\d+)\b/);
        return m ? parseInt(m[1], 10) : 0;
    }

    var items = document.querySelectorAll('.elementor-2481 .elementor-element-9f02267 .e-loop-item');

    items.forEach(function (item) {
        var pid = extractProductId(item);
        var spec = cellsMap[pid] || cellsMap[String(pid)];
        if (!spec) return;

        // 1. Single subtle format tag (`18650` / `21700`)
        var imgBox = item.querySelector('.elementor-element-9a29317');
        if (imgBox && spec.format && !imgBox.querySelector('.eco-celda-fmt')) {
            var fmt = document.createElement('span');
            fmt.className = 'eco-celda-fmt';
            fmt.textContent = spec.format;
            imgBox.appendChild(fmt);
        }

        // 2. Concise, easy-to-scan title
        var titleLink = item.querySelector('.elementor-element-b8c190b a');
        if (titleLink && spec.cleanName) {
            titleLink.textContent = spec.cleanName;
        }

        // 3. Single quiet technical line (no inner boxes)
        var priceWrap = item.querySelector('.elementor-element-eco9prc, .eco-card-price, .elementor-widget-woocommerce-product-price');
        if (priceWrap && priceWrap.parentNode && spec.specLine && !item.querySelector('.eco-celda-spec-line')) {
            var line = document.createElement('p');
            line.className = 'eco-celda-spec-line';
            line.textContent = spec.specLine;
            priceWrap.parentNode.insertBefore(line, priceWrap);
        }

        // 4. Subtle `/ ud.` unit tag
        var priceEl = item.querySelector('.price');
        if (priceEl && !priceEl.querySelector('.eco-celda-unit-suffix')) {
            var unitSpan = document.createElement('span');
            unitSpan.className = 'eco-celda-unit-suffix';
            unitSpan.textContent = '/ ud.';
            priceEl.appendChild(unitSpan);
        }
    });
})();
    </script>
    <?php
}, 1032);
/* ECOLITIO_CELDAS_MINIMAL_END */

/* ECOLITIO_MAKEPARTS_MINIMAL_START */
/**
 * EcoLitio Public Makeparts (/categoria-producto/makeparts/, Template 2481)
 *
 * Clean, airy minimalist workshop components catalog strictly isolated from B2B taller roles
 * via ecolitio_is_public_shopper():
 *   - Displays all Makeparts references seamlessly on one page (posts_per_page = 24)
 *     ordered logically by engineering family (BMS & Cableado -> Níquel -> Aislamiento -> Equipos -> Accesorios).
 *   - Open editorial header with seamless radial-feathered studio photography (zero boxes/kickers/emojis).
 *   - Single quiet row of family filter pills above a balanced 4-column gallery.
 *   - Quiet 3-column hairline footer strip with links to PowerCycle and Batería a medida.
 *
 * @package Ecolitio
 * @since   1.2.2
 */

/**
 * Determine whether the current request is the public /categoria-producto/makeparts/ archive.
 *
 * @return bool
 */
function ecolitio_is_public_makeparts_view()
{
    return function_exists('is_product_category')
        && is_product_category('makeparts')
        && function_exists('ecolitio_is_public_shopper')
        && ecolitio_is_public_shopper();
}

/**
 * Add dedicated `eco-public-makeparts` body class strictly for public shoppers on /categoria-producto/makeparts/.
 */
add_filter('body_class', 'ecolitio_add_public_makeparts_body_class', 25);
function ecolitio_add_public_makeparts_body_class($classes)
{
    if (ecolitio_is_public_makeparts_view()) {
        $classes[] = 'eco-public-makeparts';
    }
    return $classes;
}

/**
 * Show up to 28 Makeparts items per page so all 19 references display cleanly in one view
 * without splitting into a secondary page.
 */
add_action('pre_get_posts', 'ecolitio_makeparts_archive_per_page', 30);
function ecolitio_makeparts_archive_per_page($query)
{
    if (is_admin() || !$query->is_main_query() || !ecolitio_is_public_makeparts_view()) {
        return;
    }
    $query->set('posts_per_page', 28);
}

add_filter('loop_shop_per_page', 'ecolitio_makeparts_loop_per_page', 30);
function ecolitio_makeparts_loop_per_page($cols)
{
    if (ecolitio_is_public_makeparts_view()) {
        return 28;
    }
    return $cols;
}

/**
 * Curated engineering order:
 * BMS & Cableado -> Níquel Puro -> Aislamiento -> Equipos & Soldadura -> Seguridad & Bolsas.
 */
add_filter('posts_orderby', 'ecolitio_order_makeparts_archive', 25, 2);
function ecolitio_order_makeparts_archive($orderby, $query)
{
    if (is_admin() || !ecolitio_is_public_makeparts_view()) {
        return $orderby;
    }

    if ($query->get('post_type') === 'product' || $query->is_main_query()) {
        global $wpdb;
        $ordered_ids = '2181, 2178, 2133, 2145, 2189, 2146, 2155, 2169, 2161, 2168, 2152, 2193, 2233, 2226, 2236, 2230, 2148, 2222, 2216';
        return "FIELD({$wpdb->posts}.ID, {$ordered_ids}) ASC, {$wpdb->posts}.menu_order ASC";
    }

    return $orderby;
}

/**
 * Render the open, airy Makeparts header & single quiet row of family filter pills.
 *
 * @return string
 */
function ecolitio_render_makeparts_top_html()
{
    $hero_img = esc_url(home_url('/wp-content/uploads/2026/11/ecolitio-makeparts-componentes-estudio.jpg'));

    ob_start();
    ?>
    <header class="eco-mp-intro" aria-label="Componentes Makeparts">
        <div class="eco-mp-intro__copy">
            <h1 class="eco-mp-intro__title">
                Componentes <span class="eco-lime-text">Makeparts.</span>
            </h1>
            <p class="eco-mp-intro__lead">
                Electrónica BMS, níquel puro, aislamiento térmico e instrumentación de precisión para fabricar y reparar baterías de litio con estándar de laboratorio.
            </p>
            <p class="eco-mp-intro__meta">
                BMS Daly <span>·</span> Níquel 18650 y 21700 <span>·</span> Aislamiento Kapton y cebada <span>·</span> Equipos de taller
            </p>
        </div>

        <div class="eco-mp-intro__media">
            <img
                src="<?php echo $hero_img; ?>"
                alt="Componentes técnicos Makeparts: módulo BMS, níquel puro, cableado AWG y aislamiento en estudio oscuro"
                width="1200"
                height="896"
                fetchpriority="high"
                decoding="async"
            >
        </div>
    </header>

    <nav class="eco-mp-filters" aria-label="Filtrar componentes por familia">
        <button type="button" class="eco-mp-filter-btn is-active" data-mp-filter="all">Todos</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="bms-cables">BMS y cableado</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="niquel">Níquel puro</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="aislamiento">Aislamiento</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="taller">Equipos y soldadura</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="seguridad">Seguridad y bolsas</button>
    </nav>
    <?php
    return ob_get_clean();
}

/**
 * Render the quiet, open 3-column hairline footer strip below the Makeparts grid.
 *
 * @return string
 */
function ecolitio_render_makeparts_bottom_html()
{
    $celdas_url = esc_url(home_url('/categoria-producto/celdas/'));
    $custom_url = esc_url(home_url('/producto/bateria-medida/'));

    ob_start();
    ?>
    <footer class="eco-mp-foot" aria-label="Calidad Makeparts y servicios EcoLitio">
        <div class="eco-mp-foot__item">
            <strong>Grado de taller verificado</strong>
            <p>Seleccionamos exactamente los mismos consumibles, BMS y equipos que empleamos a diario en nuestro laboratorio en España.</p>
        </div>
        <div class="eco-mp-foot__item">
            <strong>Formatos 18650 y 21700</strong>
            <p>Tiras de níquel puro, anillos positivos, fundas y electrónica compatibles con configuraciones desde 3S hasta 20S.</p>
        </div>
        <div class="eco-mp-foot__item">
            <strong>¿Buscas celdas o un pack terminado?</strong>
            <p>Combina tus materiales con celdas verificadas PowerCycle o encarga tu batería ya ensamblada a medida.</p>
            <div class="eco-mp-foot__links">
                <a href="<?php echo $celdas_url; ?>">Celdas PowerCycle →</a>
                <a href="<?php echo $custom_url; ?>">Batería a medida →</a>
            </div>
        </div>
    </footer>
    <?php
    return ob_get_clean();
}

/**
 * Inject the clean Makeparts header, filter row, and quiet footer around Loop Grid (`9f02267`)
 * ONLY on public /categoria-producto/makeparts/ requests.
 */
add_filter('elementor/widget/render_content', 'ecolitio_inject_makeparts_archive_sections', 20, 2);
function ecolitio_inject_makeparts_archive_sections($widget_content, $widget)
{
    if (!ecolitio_is_public_makeparts_view() || !is_object($widget) || !method_exists($widget, 'get_id')) {
        return $widget_content;
    }

    if ($widget->get_id() !== '9f02267') {
        return $widget_content;
    }

    if (strpos($widget_content, 'eco-mp-intro') !== false) {
        return $widget_content;
    }

    return ecolitio_render_makeparts_top_html() . $widget_content . ecolitio_render_makeparts_bottom_html();
}

/**
 * Technical SEO Title & Meta Description for /categoria-producto/makeparts/.
 */
add_filter('pre_get_document_title', 'ecolitio_makeparts_seo_title', 100);
add_filter('aioseo_title', 'ecolitio_makeparts_seo_title', 100);
function ecolitio_makeparts_seo_title($title)
{
    if (ecolitio_is_public_makeparts_view()) {
        return 'Makeparts · BMS Daly, Níquel Puro, Aislamiento y Equipos de Litio | EcoLitio';
    }
    return $title;
}

add_filter('aioseo_description', 'ecolitio_makeparts_seo_description', 100);
function ecolitio_makeparts_seo_description($desc)
{
    if (ecolitio_is_public_makeparts_view()) {
        return 'Componentes profesionales Makeparts para fabricar y reparar baterías de litio: BMS Daly, níquel puro 18650/21700, Kapton, papel cebada, cables AWG y soldadoras.';
    }
    return $desc;
}

add_action('wp_head', function () {
    if (!ecolitio_is_public_makeparts_view()) {
        return;
    }
    ?>
    <style id="ecolitio-public-makeparts-css">
/**
 * EcoLitio Public Makeparts (/categoria-producto/makeparts/, Template 2481)
 *
 * Clean, airy minimalist workshop components showcase strictly scoped to `body.eco-public-makeparts`.
 * Generous negative space, single quiet filter strip, 4-column balanced cards, zero clutter.
 *
 * @package Ecolitio
 * @since   1.2.2
 */

/* ============================================================================
   1. CANVAS & HIDE DEFAULT UNSTYLED HEADING / BREADCRUMBS
   ============================================================================ */
body.eco-public-makeparts {
    background-color: #0A0C10 !important;
    color: #F4F5F7;
}

body.eco-public-makeparts .elementor-2481 .elementor-element-3076e35,
body.eco-public-makeparts .woocommerce-breadcrumb,
body.eco-public-makeparts .storefront-breadcrumb {
    display: none !important;
}

body.eco-public-makeparts .elementor-2481 .elementor-element-57e07be {
    max-width: 1320px !important;
    width: 100% !important;
    margin-left: auto !important;
    margin-right: auto !important;
    padding: 36px 28px 84px !important;
    box-sizing: border-box !important;
}

body.eco-public-makeparts .elementor-2481 .elementor-element-57e07be > .e-con-inner {
    max-width: 100% !important;
    padding: 0 !important;
    gap: 0 !important;
}

body.eco-public-makeparts .elementor-2481 .elementor-element-9f02267 {
    width: 100% !important;
}

body.eco-public-makeparts .eco-lime-text {
    color: #B6E925;
}

/* ============================================================================
   2. OPEN EDITORIAL INTRO (BORDERLESS, SEAMLESS STUDIO STAGE)
   ============================================================================ */
.eco-mp-intro {
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
    align-items: center;
    gap: 44px;
    padding: 8px 0 38px;
    margin-bottom: 28px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    font-family: "Poppins", sans-serif;
}

.eco-mp-intro__title {
    font-family: "Poppins", sans-serif !important;
    font-size: clamp(2.35rem, 3.6vw, 3.25rem) !important;
    font-weight: 700 !important;
    letter-spacing: -0.035em !important;
    line-height: 1.06 !important;
    color: #FFFFFF !important;
    margin: 0 0 16px !important;
}

.eco-mp-intro__lead {
    font-size: 1.02rem;
    line-height: 1.68;
    color: #A1A8B5;
    max-width: 550px;
    margin: 0 0 20px;
}

.eco-mp-intro__meta {
    font-size: 13px;
    font-weight: 400;
    line-height: 1.5;
    color: #6E7685;
    margin: 0;
}

.eco-mp-intro__meta span {
    color: #B6E925;
    margin: 0 8px;
}

.eco-mp-intro__media {
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.eco-mp-intro__media img {
    width: 100%;
    max-width: 480px;
    height: auto;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    display: block;
    -webkit-mask-image: radial-gradient(ellipse 72% 68% at 50% 50%, #000000 38%, rgba(0, 0, 0, 0.55) 68%, transparent 96%);
    mask-image: radial-gradient(ellipse 72% 68% at 50% 50%, #000000 38%, rgba(0, 0, 0, 0.55) 68%, transparent 96%);
}

/* ============================================================================
   3. SINGLE QUIET FAMILY FILTER PILL STRIP
   ============================================================================ */
.eco-mp-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 30px;
    font-family: "Poppins", sans-serif;
}

.eco-mp-filter-btn {
    margin: 0 !important;
    background: #0E1117 !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 999px !important;
    color: #9CA3AF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    line-height: 1.2 !important;
    padding: 9px 17px !important;
    cursor: pointer !important;
    transition: all 0.18s ease !important;
}

.eco-mp-filter-btn:hover {
    border-color: rgba(255, 255, 255, 0.22) !important;
    color: #FFFFFF !important;
    background: #141822 !important;
}

.eco-mp-filter-btn.is-active {
    background: #B6E925 !important;
    border-color: #B6E925 !important;
    color: #0A0C10 !important;
    font-weight: 600 !important;
}

/* ============================================================================
   4. SPACIOUS 4-COLUMN GALLERY & REFINED COMPONENT CARDS
   ============================================================================ */
body.eco-public-makeparts .elementor-2481 .elementor-element-9f02267 .elementor-loop-container {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 22px !important;
    width: 100% !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-66b5993 {
    background-color: #0E1117 !important;
    border: 1px solid rgba(255, 255, 255, 0.065) !important;
    border-radius: 16px !important;
    transition: border-color 0.24s ease, transform 0.24s ease, box-shadow 0.24s ease !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-66b5993:hover {
    border-color: rgba(182, 233, 37, 0.32) !important;
    transform: translateY(-3px) !important;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.45) !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-9a29317 {
    position: relative !important;
    background: radial-gradient(circle at 50% 52%, #131824 0%, #090B10 76%) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
    padding: 34px 24px 22px !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-9a29317 img {
    border-radius: 10px !important;
}

/* Single Whisper-Quiet Family Tag (top-left) */
.eco-mp-tag {
    position: absolute;
    top: 13px;
    left: 13px;
    z-index: 5;
    font-family: "Poppins", sans-serif;
    font-size: 10.5px;
    font-weight: 500;
    letter-spacing: 0.04em;
    color: #9CA3AF;
    background: rgba(10, 12, 16, 0.78);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 6px;
    padding: 3px 8px;
    line-height: 1.25;
    pointer-events: none;
}

/* Keep sale badge (`-45%`) cleanly on top-right inside image box with zero top bar offset */
body.eco-public-makeparts .elementor-2484 .elementor-element-9a29317 .eco-card-sale-badge {
    position: absolute !important;
    top: 13px !important;
    right: 13px !important;
    left: auto !important;
    z-index: 6 !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-777723e {
    padding: 18px 20px 14px !important;
    gap: 10px !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
    font-size: 14.5px !important;
    font-weight: 500 !important;
    line-height: 1.42 !important;
    color: #F4F5F7 !important;
}

body.eco-public-makeparts .elementor-2484 .eco-card-price .price,
body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price,
body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price span,
body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price .woocommerce-Price-amount,
body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price bdi {
    font-size: 17.5px !important;
    font-weight: 600 !important;
}

body.eco-public-makeparts .elementor-2484 .eco-card-price .price del,
body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price del,
body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price del span,
body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price del bdi {
    font-size: 13px !important;
    font-weight: 400 !important;
    color: #6E7685 !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-84441c3 {
    padding: 0 20px 20px !important;
}

body.eco-public-makeparts .eco-card-action-btn {
    background: #12161F !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 10px !important;
    padding: 10px 15px !important;
    font-size: 13.5px !important;
    color: #E5E7EB !important;
}

body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-66b5993:hover .eco-card-action-btn,
body.eco-public-makeparts .eco-card-action-btn:hover {
    background: #B6E925 !important;
    border-color: #B6E925 !important;
    color: #0A0C10 !important;
}

/* Fallback clean pagination styling if catalog ever exceeds 28 items */
body.eco-public-makeparts .elementor-pagination {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    margin-top: 40px !important;
    font-family: "Poppins", sans-serif !important;
}

body.eco-public-makeparts .elementor-pagination .page-numbers {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 38px !important;
    height: 38px !important;
    padding: 0 14px !important;
    border-radius: 9px !important;
    background: #0E1117 !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    color: #D1D5DB !important;
    text-decoration: none !important;
}

body.eco-public-makeparts .elementor-pagination .page-numbers.current {
    background: #B6E925 !important;
    border-color: #B6E925 !important;
    color: #0A0C10 !important;
    font-weight: 600 !important;
}

/* ============================================================================
   5. QUIET 3-COLUMN ARCHITECTURAL FOOTER STRIP
   ============================================================================ */
.eco-mp-foot {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 40px;
    margin-top: 64px;
    padding-top: 36px;
    border-top: 1px solid rgba(255, 255, 255, 0.07);
    font-family: "Poppins", sans-serif;
}

.eco-mp-foot__item strong {
    display: block;
    font-size: 14.5px;
    font-weight: 600;
    color: #FFFFFF;
    margin-bottom: 6px;
    letter-spacing: -0.01em;
}

.eco-mp-foot__item p {
    font-size: 13.5px;
    line-height: 1.62;
    color: #8B93A1;
    margin: 0;
}

.eco-mp-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    margin-top: 10px;
}

.eco-mp-foot__links a {
    font-size: 13.5px;
    font-weight: 600;
    color: #B6E925 !important;
    text-decoration: none !important;
    transition: opacity 0.18s ease;
}

.eco-mp-foot__links a:hover {
    opacity: 0.85;
    text-decoration: underline !important;
}

/* ============================================================================
   6. RESPONSIVE BREAKPOINTS (TABLET & MOBILE 390px)
   ============================================================================ */
@media (max-width: 1080px) {
    body.eco-public-makeparts .elementor-2481 .elementor-element-9f02267 .elementor-loop-container {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 18px !important;
    }
}

@media (max-width: 860px) {
    .eco-mp-intro {
        grid-template-columns: 1fr;
        gap: 24px;
        padding: 4px 0 30px;
        margin-bottom: 22px;
    }

    .eco-mp-intro__media img {
        max-width: 100%;
    }

    .eco-mp-foot {
        grid-template-columns: 1fr;
        gap: 24px;
        margin-top: 48px;
        padding-top: 28px;
    }
}

@media (max-width: 640px) {
    body.eco-public-makeparts .elementor-2481 .elementor-element-57e07be {
        padding: 20px 16px 60px !important;
    }

    .eco-mp-intro__lead {
        font-size: 0.94rem;
        margin-bottom: 14px;
    }

    .eco-mp-intro__meta {
        font-size: 12px;
    }

    .eco-mp-filters {
        flex-wrap: nowrap;
        overflow-x: auto;
        margin-bottom: 22px;
        padding-bottom: 6px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }

    .eco-mp-filters::-webkit-scrollbar {
        display: none;
    }

    .eco-mp-filter-btn {
        flex: 0 0 auto;
        white-space: nowrap;
        font-size: 12.5px !important;
        padding: 8px 14px !important;
    }

    body.eco-public-makeparts .elementor-2481 .elementor-element-9f02267 .elementor-loop-container {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px !important;
    }

    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-9a29317 {
        padding: 28px 12px 14px !important;
    }

    .eco-mp-tag {
        top: 8px;
        left: 8px;
        font-size: 9.5px;
        padding: 2px 6px;
    }

    body.eco-public-makeparts .elementor-2484 .elementor-element-9a29317 .eco-card-sale-badge {
        right: 8px !important;
        top: 8px !important;
        font-size: 10px !important;
        padding: 3px 7px !important;
    }

    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-777723e {
        padding: 13px 12px 10px !important;
        gap: 8px !important;
    }

    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-b8c190b .elementor-heading-title {
        font-size: 13px !important;
        line-height: 1.35 !important;
    }

    body.eco-public-makeparts .elementor-2484 .eco-card-price .price,
    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price,
    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price span,
    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price .woocommerce-Price-amount,
    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-eco9prc .price bdi {
        font-size: 15.5px !important;
    }

    body.eco-public-makeparts .elementor-2484 .elementor-element.elementor-element-84441c3 {
        padding: 0 12px 13px !important;
    }

    body.eco-public-makeparts .eco-card-action-btn {
        padding: 9px 11px !important;
        font-size: 12px !important;
    }
}
    </style>
    <?php
}, 1033);

add_action('wp_footer', function () {
    if (!ecolitio_is_public_makeparts_view()) {
        return;
    }
    ?>
    <script id="ecolitio-public-makeparts-js">
/**
 * EcoLitio Public Makeparts (/categoria-producto/makeparts/)
 *
 * Lightweight minimalist enhancements scoped strictly to `body.eco-public-makeparts`:
 *   - Reorders `.e-loop-item` cards into a curated engineering sequence.
 *   - Classifies each item by its WooCommerce category classes into 5 workshop families.
 *   - Adds a single subtle top-left family tag, docks any sale badge cleanly to top-right
 *     inside the image frame, forces eager image hydration, and powers 0ms pill filtering.
 *
 * @package Ecolitio
 * @since   1.2.2
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-makeparts')) {
        return;
    }

    var ORDER_RANK = {
        2178: 1,  // Cable Silicona Flexible AWG
        2133: 2,  // Rollo de Níquel Puro 1P
        2145: 3,  // Rollo de Níquel Inclinado 18650
        2146: 4,  // Rollo de Níquel Cuadrado 21700
        2189: 5,  // Rollo de Níquel Inclinado 21700
        2155: 6,  // Cinta Kapton 260 °C
        2169: 7,  // Papel Cebada Aislante
        2161: 8,  // Cinta Fibra de Vidrio
        2168: 9,  // Tubo Termorretráctil
        2236: 10, // Comprobador RC3563 (IR 4 hilos)
        2233: 11, // Soldadora por Puntos Heltec 12kW
        2230: 12, // Estación de Soldadura YIHUA
        2226: 13, // Probador de Capacidad 5V-120V
        2148: 14, // Estaño profesional
        2181: 15, // BMS DALY
        2152: 16, // Anillos Aislantes 21700
        2193: 17, // Anillos Aislantes 18650
        2222: 18, // Extintor Ecofire Litio
        2216: 19  // Bolsa Impermeable Wildman
    };

    function extractPid(cls) {
        var m = (cls || '').match(/\bpost-(\d+)\b/) || (cls || '').match(/\be-loop-item-(\d+)\b/);
        return m ? parseInt(m[1], 10) : 0;
    }

    function classifyItem(cls, title) {
        if (/\bproduct_cat-bms-daly\b/.test(cls) || /\bbms\b/i.test(title)) {
            return { group: 'bms-cables', tag: 'BMS' };
        }
        if (/\bproduct_cat-cables-awg\b/.test(cls) || /\bcable\b/i.test(title)) {
            return { group: 'bms-cables', tag: 'CABLEADO' };
        }
        if (/\bproduct_cat-niquel\b/.test(cls) || /n[ií]quel/i.test(title)) {
            return { group: 'niquel', tag: 'NÍQUEL' };
        }
        if (
            /\bproduct_cat-(kapton|papel-cebada|fibra-de-vidrio|termorretractil|positivos)\b/.test(cls) ||
            /(aislante|kapton|termorretr|cebada)/i.test(title)
        ) {
            return { group: 'aislamiento', tag: 'AISLAMIENTO' };
        }
        if (/\bproduct_cat-estano\b/.test(cls) || /esta[ñn]o|estaci[oó]n de soldadura/i.test(title)) {
            return { group: 'taller', tag: 'SOLDADURA' };
        }
        if (/\bproduct_cat-herramientas\b/.test(cls)) {
            return { group: 'taller', tag: 'EQUIPO' };
        }
        if (/extintor/i.test(title)) {
            return { group: 'seguridad', tag: 'SEGURIDAD' };
        }
        return { group: 'seguridad', tag: 'ACCESORIO' };
    }

    var loopContainer = document.querySelector('.elementor-2481 .elementor-element-9f02267 .elementor-loop-container');
    var items = loopContainer ? Array.prototype.slice.call(loopContainer.querySelectorAll('.e-loop-item')) : [];

    items.forEach(function (item) {
        var pid = extractPid(item.className);
        var titleEl = item.querySelector('.elementor-element-b8c190b .elementor-heading-title');
        var titleTxt = titleEl ? titleEl.textContent.trim() : '';
        var info = classifyItem(item.className || '', titleTxt);

        item.dataset.mpGroup = info.group;
        item.dataset.mpRank = String(ORDER_RANK[pid] || 99);

        var imgBox = item.querySelector('.elementor-element-9a29317');
        if (imgBox) {
            // Ensure eager image loading across all 19 cards
            imgBox.querySelectorAll('img').forEach(function (im) {
                im.loading = 'eager';
                im.removeAttribute('loading');
            });

            // Add subtle top-left family tag
            if (!imgBox.querySelector('.eco-mp-tag')) {
                var tag = document.createElement('span');
                tag.className = 'eco-mp-tag';
                tag.textContent = info.tag;
                imgBox.appendChild(tag);
            }

            // Dock any sale percentage badge inside image box top-right (eliminates extra top bar height)
            var saleBadge = item.querySelector('.eco-card-sale-badge');
            if (saleBadge && saleBadge.parentNode !== imgBox) {
                var oldHost = saleBadge.closest('.elementor-widget');
                imgBox.appendChild(saleBadge);
                if (oldHost && oldHost !== imgBox) {
                    oldHost.style.display = 'none';
                }
            }
        }
    });

    if (loopContainer && items.length > 1) {
        items
            .slice()
            .sort(function (a, b) {
                return (parseInt(a.dataset.mpRank, 10) || 99) - (parseInt(b.dataset.mpRank, 10) || 99);
            })
            .forEach(function (el) {
                loopContainer.appendChild(el);
            });
    }

    var filterBtns = Array.prototype.slice.call(document.querySelectorAll('.eco-mp-filter-btn'));
    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = btn.dataset.mpFilter || 'all';
            filterBtns.forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            items.forEach(function (item) {
                var show = target === 'all' || item.dataset.mpGroup === target;
                item.style.display = show ? '' : 'none';
            });
        });
    });
})();
    </script>
    <?php
}, 1033);
/* ECOLITIO_MAKEPARTS_MINIMAL_END */

/* ECOLITIO_CLIENTE_LOGIN_START */
/**
 * EcoLitio Public Client Login & Account Polish (/cliente-login/, Page ID 2448)
 *
 * Open, natural dark authentication experience faithful to EcoLitio's identity:
 *   - Replaces broken Elementor widget on Page 2448 (/cliente-login/) with an open,
 *     unboxed layout where Sparky (IcoSparky.svg) stands freely beside "Bienvenido de vuelta".
 *   - Fixes header overlap, field copy ("Correo electrónico o usuario"), Spanish
 *     "Mantener sesión iniciada", show/hide password toggle, inline password recovery,
 *     and clean active-session view when already logged in.
 *   - Provides secure AJAX authentication (`ecolitio_client_login`) & password reset
 *     (`ecolitio_client_lost_password`) + graceful non-JS POST fallback so errors stay
 *     inline in Spanish without ever dumping shoppers onto raw `/wp-login.php`.
 *   - Polishes public `/mi-cuenta/` contrast & Spanish navigation labels after login.
 *
 * @package Ecolitio
 * @since   1.3.0
 */

/**
 * Check whether the current request is the /cliente-login/ page (ID 2448).
 *
 * @return bool
 */
function ecolitio_is_cliente_login_page()
{
    return function_exists('is_page') && (is_page(2448) || is_page('cliente-login'));
}

/**
 * Check whether the current request should load client login / public My Account assets.
 *
 * @return bool
 */
function ecolitio_is_public_auth_context()
{
    if (ecolitio_is_cliente_login_page()) {
        return true;
    }

    if (
        function_exists('is_account_page')
        && is_account_page()
        && function_exists('ecolitio_is_public_shopper')
        && ecolitio_is_public_shopper()
    ) {
        return true;
    }

    return false;
}

/**
 * Add scoped body classes on /cliente-login/ and public /mi-cuenta/.
 */
add_filter('body_class', 'ecolitio_add_cliente_login_body_class', 25);
function ecolitio_add_cliente_login_body_class($classes)
{
    if (ecolitio_is_cliente_login_page()) {
        $classes[] = 'eco-public-login';
    } elseif (
        function_exists('is_account_page')
        && is_account_page()
        && function_exists('ecolitio_is_public_shopper')
        && ecolitio_is_public_shopper()
    ) {
        $classes[] = 'eco-public-myaccount';
    }
    return $classes;
}

/**
 * Resolve destination URL after successful authentication.
 *
 * @param WP_User $user          Authenticated user object.
 * @param string  $requested_url Optional redirect_to parameter.
 * @return string
 */
function ecolitio_resolve_post_login_redirect($user, $requested_url = '')
{
    $b2b_roles = array('taller_sabway', 'taller_del_patinete', 'taller_ecolife');
    if ($user && !empty($user->roles)) {
        foreach ($b2b_roles as $role) {
            if (in_array($role, (array) $user->roles, true)) {
                return home_url('/tienda/');
            }
        }
    }

    if (!empty($requested_url)) {
        $clean = wp_validate_redirect($requested_url, '');
        if (!empty($clean) && strpos($clean, 'cliente-login') === false && strpos($clean, 'wp-login.php') === false) {
            return $clean;
        }
    }

    return function_exists('wc_get_page_permalink')
        ? wc_get_page_permalink('myaccount')
        : home_url('/mi-cuenta/');
}

/**
 * Map WordPress authentication error codes to clear, polite Spanish messages.
 *
 * @param WP_Error $error WP_Error from wp_signon.
 * @return string
 */
function ecolitio_format_auth_error_message($error)
{
    if (!is_wp_error($error)) {
        return 'No se pudo iniciar sesión. Inténtalo de nuevo.';
    }

    $codes = $error->get_error_codes();

    if (in_array('empty_username', $codes, true) || in_array('empty_password', $codes, true)) {
        return 'Introduce tu correo electrónico (o usuario) y tu contraseña.';
    }

    if (
        in_array('invalid_username', $codes, true) ||
        in_array('invalid_email', $codes, true) ||
        in_array('incorrect_password', $codes, true)
    ) {
        return 'El correo electrónico o la contraseña no son correctos. Verifica tus datos e inténtalo de nuevo.';
    }

    if (in_array('too_many_retries', $codes, true)) {
        return 'Demasiados intentos fallidos. Espera unos minutos antes de volver a intentarlo.';
    }

    $raw = wp_strip_all_tags($error->get_error_message());
    return $raw !== '' ? $raw : 'No se pudo verificar tu cuenta. Inténtalo de nuevo.';
}

/**
 * AJAX Handler: Authenticate customer on /cliente-login/ without leaving the page on error.
 */
add_action('wp_ajax_nopriv_ecolitio_client_login', 'ecolitio_ajax_client_login');
add_action('wp_ajax_ecolitio_client_login', 'ecolitio_ajax_client_login');
function ecolitio_ajax_client_login()
{
    if (!check_ajax_referer('ecolitio_client_auth_nonce', 'nonce', false)) {
        wp_send_json_error(array(
            'message' => 'La sesión de seguridad ha caducado. Recarga la página e inténtalo de nuevo.',
        ), 403);
    }

    $login    = isset($_POST['log']) ? trim(sanitize_text_field(wp_unslash($_POST['log']))) : '';
    $password = isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '';
    $remember = !empty($_POST['rememberme']);
    $redirect = isset($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : '';

    if ($login === '' || $password === '') {
        wp_send_json_error(array(
            'message' => 'Introduce tu correo electrónico (o usuario) y tu contraseña.',
        ), 400);
    }

    // Resolve email to user_login cleanly across all WordPress setups
    if (is_email($login)) {
        $u_by_email = get_user_by('email', $login);
        if ($u_by_email) {
            $login = $u_by_email->user_login;
        }
    }

    $creds = array(
        'user_login'    => $login,
        'user_password' => $password,
        'remember'      => $remember,
    );

    $user = wp_signon($creds, is_ssl());

    if (is_wp_error($user)) {
        wp_send_json_error(array(
            'message' => ecolitio_format_auth_error_message($user),
        ), 401);
    }

    wp_set_current_user($user->ID);

    wp_send_json_success(array(
        'message'  => 'Acceso verificado. Redirigiendo a tu cuenta...',
        'redirect' => ecolitio_resolve_post_login_redirect($user, $redirect),
    ));
}

/**
 * AJAX Handler: Inline password reset request on /cliente-login/.
 */
add_action('wp_ajax_nopriv_ecolitio_client_lost_password', 'ecolitio_ajax_client_lost_password');
add_action('wp_ajax_ecolitio_client_lost_password', 'ecolitio_ajax_client_lost_password');
function ecolitio_ajax_client_lost_password()
{
    if (!check_ajax_referer('ecolitio_client_auth_nonce', 'nonce', false)) {
        wp_send_json_error(array(
            'message' => 'La sesión de seguridad ha caducado. Recarga la página e inténtalo de nuevo.',
        ), 403);
    }

    $user_login = isset($_POST['user_login']) ? trim(sanitize_text_field(wp_unslash($_POST['user_login']))) : '';

    if ($user_login === '') {
        wp_send_json_error(array(
            'message' => 'Introduce tu correo electrónico o nombre de usuario para recuperar el acceso.',
        ), 400);
    }

    $user_exists = strpos($user_login, '@') !== false
        ? get_user_by('email', $user_login)
        : get_user_by('login', $user_login);

    if ($user_exists) {
        // Trigger WordPress / WooCommerce password reset email silently
        retrieve_password($user_exists->user_login);
    }

    // Privacy-safe uniform confirmation message
    wp_send_json_success(array(
        'message' => 'Si existe una cuenta asociada a ese dato, recibirás en unos minutos un enlace seguro en tu correo para restablecer tu contraseña.',
    ));
}

/**
 * Graceful Non-JS Fallback: Handle standard POST submission right on /cliente-login/.
 */
add_action('template_redirect', 'ecolitio_handle_cliente_login_fallback_post', 15);
function ecolitio_handle_cliente_login_fallback_post()
{
    if (!ecolitio_is_cliente_login_page() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    if (empty($_POST['ecolitio_login_fallback']) || !isset($_POST['_eco_nonce'])) {
        return;
    }

    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_eco_nonce'])), 'ecolitio_client_auth_nonce')) {
        $GLOBALS['ecolitio_login_fallback_error'] = 'La sesión ha caducado. Vuelve a intentarlo.';
        return;
    }

    $login    = isset($_POST['log']) ? trim(sanitize_text_field(wp_unslash($_POST['log']))) : '';
    $password = isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '';
    $remember = !empty($_POST['rememberme']);
    $redirect = isset($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : '';

    if ($login === '' || $password === '') {
        $GLOBALS['ecolitio_login_fallback_error'] = 'Introduce tu correo electrónico (o usuario) y tu contraseña.';
        return;
    }

    if (is_email($login)) {
        $u_by_email = get_user_by('email', $login);
        if ($u_by_email) {
            $login = $u_by_email->user_login;
        }
    }

    $user = wp_signon(array(
        'user_login'    => $login,
        'user_password' => $password,
        'remember'      => $remember,
    ), is_ssl());

    if (is_wp_error($user)) {
        $GLOBALS['ecolitio_login_fallback_error'] = ecolitio_format_auth_error_message($user);
        return;
    }

    wp_safe_redirect(ecolitio_resolve_post_login_redirect($user, $redirect));
    exit;
}

/**
 * Localized JS configuration for js/public-cliente-login.js.
 *
 * @return array<string, string>
 */
function ecolitio_get_cliente_login_js_config()
{
    return array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('ecolitio_client_auth_nonce'),
    );
}

/**
 * Render the minimalist & premium /cliente-login/ experience (logged-out, recovery & active session).
 *
 * @return string
 */
function ecolitio_render_cliente_login_markup()
{
    $nonce        = wp_create_nonce('ecolitio_client_auth_nonce');
    $sparky_url   = esc_url(home_url('/wp-content/uploads/2025/09/IcoSparky.svg'));
    $tienda_url   = esc_url(home_url('/tienda/'));
    $taller_url   = esc_url(home_url('/talleres-afiliados/'));
    $account_url  = esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/mi-cuenta/'));
    $orders_url   = esc_url(trailingslashit($account_url) . 'orders/');
    $redirect_req = isset($_GET['redirect_to']) ? esc_attr(wp_unslash($_GET['redirect_to'])) : '';
    $logged_out   = isset($_GET['logged_out']) && $_GET['logged_out'] === '1';
    $init_view    = (isset($_GET['view']) && $_GET['view'] === 'recuperar') ? 'reset' : 'login';
    $fb_error     = isset($GLOBALS['ecolitio_login_fallback_error']) ? (string) $GLOBALS['ecolitio_login_fallback_error'] : '';
    $posted_log   = isset($_POST['log']) ? esc_attr(wp_unslash($_POST['log'])) : '';

    ob_start();
    ?>
    <section class="eco-auth-shell" aria-label="Acceso de clientes EcoLitio">
        <div class="eco-auth-wrap">
            <?php if (is_user_logged_in()) :
                $cur_user   = wp_get_current_user();
                $disp_name  = $cur_user->display_name ? $cur_user->display_name : $cur_user->user_login;
                $user_email = $cur_user->user_email;
                $dest_url   = esc_url(ecolitio_resolve_post_login_redirect($cur_user, ''));
                $logout_url = esc_url(wp_logout_url(home_url('/cliente-login/?logged_out=1')));
            ?>
                <div class="eco-auth-panel is-active">
                    <div class="eco-auth-head">
                        <img class="eco-auth-sparky" src="<?php echo $sparky_url; ?>" alt="EcoLitio" width="88" height="88" decoding="async">
                        <h1 class="eco-auth-title">Hola, <?php echo esc_html($disp_name); ?></h1>
                    </div>

                    <div class="eco-auth-user-pill">
                        <div class="eco-auth-user-pill__info">
                            <strong>Sesión iniciada</strong>
                            <?php if ($user_email) : ?>
                                <span><?php echo esc_html($user_email); ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="<?php echo $logout_url; ?>" class="eco-auth-logout-link">Cerrar sesión</a>
                    </div>

                    <div class="eco-auth-stack">
                        <a href="<?php echo $dest_url; ?>" class="eco-auth-btn eco-auth-btn--primary">Ir a mi cuenta</a>
                        <a href="<?php echo $orders_url; ?>" class="eco-auth-btn eco-auth-btn--secondary">Ver mis pedidos</a>
                    </div>
                </div>
            <?php else : ?>
                <!-- PANEL 1: LOGIN -->
                <div id="eco-auth-panel-login" class="eco-auth-panel <?php echo $init_view === 'login' ? 'is-active' : ''; ?>" <?php echo $init_view !== 'login' ? 'hidden' : ''; ?>>
                    <div class="eco-auth-head">
                        <img class="eco-auth-sparky" src="<?php echo $sparky_url; ?>" alt="EcoLitio" width="102" height="102" fetchpriority="high" decoding="async">
                        <h1 class="eco-auth-title">Bienvenido de vuelta</h1>
                    </div>

                    <div
                        id="eco-login-alert"
                        class="eco-auth-alert <?php echo $fb_error ? 'is-error' : ($logged_out ? 'is-success' : ''); ?>"
                        role="alert"
                        aria-live="polite"
                        <?php echo (!$fb_error && !$logged_out) ? 'hidden' : ''; ?>
                    >
                        <?php
                        if ($fb_error) {
                            echo esc_html($fb_error);
                        } elseif ($logged_out) {
                            echo 'Has cerrado sesión correctamente.';
                        }
                        ?>
                    </div>

                    <form id="eco-client-login-form" class="eco-auth-form" method="post" action="<?php echo esc_url(home_url('/cliente-login/')); ?>" novalidate>
                        <input type="hidden" name="ecolitio_login_fallback" value="1">
                        <input type="hidden" name="_eco_nonce" value="<?php echo esc_attr($nonce); ?>">
                        <input type="hidden" name="redirect_to" value="<?php echo $redirect_req; ?>">

                        <div class="eco-auth-field">
                            <label for="eco-login-user" class="eco-auth-label">Correo electrónico o usuario</label>
                            <input
                                type="text"
                                id="eco-login-user"
                                name="log"
                                class="eco-auth-input"
                                value="<?php echo $posted_log; ?>"
                                placeholder="tu@correo.com"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                required
                            >
                        </div>

                        <div class="eco-auth-field">
                            <div class="eco-auth-label-row">
                                <label for="eco-login-pass" class="eco-auth-label">Contraseña</label>
                                <button type="button" id="eco-open-reset-btn" class="eco-auth-inline-link">
                                    ¿Olvidaste tu contraseña?
                                </button>
                            </div>
                            <div class="eco-auth-pass-wrap">
                                <input
                                    type="password"
                                    id="eco-login-pass"
                                    name="pwd"
                                    class="eco-auth-input eco-auth-input--pass"
                                    placeholder="Introduce tu contraseña"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    type="button"
                                    id="eco-toggle-pass-btn"
                                    class="eco-auth-pass-toggle"
                                    aria-label="Mostrar contraseña"
                                    aria-pressed="false"
                                >
                                    <svg class="eco-eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg class="eco-eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                                        <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                        <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                        <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                        <path d="m2 2 20 20"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="eco-auth-remember">
                            <label class="eco-auth-check" for="eco-login-remember">
                                <input type="checkbox" id="eco-login-remember" name="rememberme" value="forever">
                                <span class="eco-auth-check__box" aria-hidden="true">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                </span>
                                <span class="eco-auth-check__text">Mantener sesión iniciada</span>
                            </label>
                        </div>

                        <button type="submit" id="eco-login-submit" class="eco-auth-btn eco-auth-btn--primary">
                            <span id="eco-login-submit-text">Iniciar sesión</span>
                        </button>
                    </form>
                </div>

                <!-- PANEL 2: INLINE PASSWORD RECOVERY -->
                <div id="eco-auth-panel-reset" class="eco-auth-panel <?php echo $init_view === 'reset' ? 'is-active' : ''; ?>" <?php echo $init_view !== 'reset' ? 'hidden' : ''; ?>>
                    <div class="eco-auth-head">
                        <img class="eco-auth-sparky" src="<?php echo $sparky_url; ?>" alt="EcoLitio" width="84" height="84" decoding="async">
                        <h2 class="eco-auth-title">Recuperar contraseña</h2>
                    </div>
                    <p class="eco-auth-subtitle">
                        Escribe tu correo electrónico o usuario para recibir el enlace de restablecimiento.
                    </p>

                    <div id="eco-reset-alert" class="eco-auth-alert" role="alert" aria-live="polite" hidden></div>

                    <form id="eco-client-reset-form" class="eco-auth-form" method="post" action="<?php echo esc_url(home_url('/mi-cuenta/lost-password/')); ?>" novalidate>
                        <div class="eco-auth-field">
                            <label for="eco-reset-user" class="eco-auth-label">Correo electrónico o usuario</label>
                            <input
                                type="text"
                                id="eco-reset-user"
                                name="user_login"
                                class="eco-auth-input"
                                placeholder="tu@correo.com"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                required
                            >
                        </div>

                        <button type="submit" id="eco-reset-submit" class="eco-auth-btn eco-auth-btn--primary">
                            <span id="eco-reset-submit-text">Enviar enlace</span>
                        </button>
                    </form>

                    <button type="button" id="eco-back-login-btn" class="eco-auth-back-btn">
                        Volver a iniciar sesión
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

/**
 * Replace Page 2448 (/cliente-login/) content cleanly after Elementor runs.
 */
add_filter('the_content', 'ecolitio_override_cliente_login_page_content', 99);
function ecolitio_override_cliente_login_page_content($content)
{
    if (!ecolitio_is_cliente_login_page() || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    return ecolitio_render_cliente_login_markup();
}

/**
 * Translate residual English WooCommerce My Account endpoint labels for public shoppers.
 */
add_filter('woocommerce_account_menu_items', 'ecolitio_spanish_myaccount_menu_items', 30);
function ecolitio_spanish_myaccount_menu_items($items)
{
    if (!function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return $items;
    }

    $map = array(
        'dashboard'       => 'Panel principal',
        'orders'          => 'Pedidos',
        'downloads'       => 'Descargas',
        'edit-address'    => 'Direcciones',
        'payment-methods' => 'Métodos de pago',
        'edit-account'    => 'Detalles de la cuenta',
        'customer-logout' => 'Cerrar sesión',
    );

    foreach ($map as $endpoint => $label) {
        if (isset($items[$endpoint])) {
            $items[$endpoint] = $label;
        }
    }

    return $items;
}

/**
 * Clean SEO Document Title for /cliente-login/.
 */
add_filter('pre_get_document_title', 'ecolitio_cliente_login_seo_title', 100);
add_filter('aioseo_title', 'ecolitio_cliente_login_seo_title', 100);
function ecolitio_cliente_login_seo_title($title)
{
    if (ecolitio_is_cliente_login_page()) {
        return 'Acceso de Clientes | EcoLitio';
    }
    return $title;
}

add_action('wp_head', function () {
    if (!ecolitio_is_public_auth_context()) {
        return;
    }
    ?>
    <style id="ecolitio-public-cliente-login-css">
/**
 * EcoLitio Public Client Login & My Account (/cliente-login/ & /mi-cuenta/)
 *
 * Open, natural, organic layout faithful to EcoLitio's original Sparky greeting,
 * refined with clean spacing, dark minimalist inputs, and crisp contrast.
 *
 * @package Ecolitio
 * @since   1.3.1
 */

/* ============================================================================
   1. /cliente-login/ OPEN CANVAS & HEADER CLEARANCE
   ============================================================================ */
body.eco-public-login {
    background-color: #0B0D11 !important;
    color: #F4F5F7;
}

body.eco-public-login .entry-header,
body.eco-public-login .woocommerce-breadcrumb,
body.eco-public-login .storefront-breadcrumb {
    display: none !important;
}

body.eco-public-login #content,
body.eco-public-login #content > .col-full,
body.eco-public-login #primary,
body.eco-public-login #main,
body.eco-public-login article.page,
body.eco-public-login .entry-content {
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

.eco-auth-shell {
    min-height: calc(100vh - 250px);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 118px 20px 92px;
    font-family: "Poppins", sans-serif;
    box-sizing: border-box;
}

/* ============================================================================
   2. OPEN NATURAL CONTAINER & FREE-STANDING SPARKY HEADER
   ============================================================================ */
.eco-auth-wrap {
    width: 100%;
    max-width: 520px;
    box-sizing: border-box;
}

.eco-auth-panel[hidden] {
    display: none !important;
}

.eco-auth-head {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    margin-bottom: 36px;
}

.eco-auth-sparky {
    width: 102px !important;
    height: auto !important;
    background: transparent !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    padding: 0 !important;
    flex-shrink: 0;
    display: block;
}

.eco-auth-title {
    font-family: "Poppins", sans-serif !important;
    font-size: clamp(1.8rem, 2.8vw, 2.2rem) !important;
    font-weight: 600 !important;
    letter-spacing: -0.02em !important;
    line-height: 1.18 !important;
    color: #FFFFFF !important;
    margin: 0 !important;
}

.eco-auth-subtitle {
    font-size: 14px;
    line-height: 1.58;
    color: #9CA3AF;
    text-align: center;
    margin: -14px 0 24px;
}

/* ============================================================================
   3. INLINE STATUS & ERROR BANNERS
   ============================================================================ */
.eco-auth-alert {
    border-radius: 10px;
    padding: 12px 15px;
    font-size: 13.5px;
    line-height: 1.5;
    margin-bottom: 20px;
    box-sizing: border-box;
}

.eco-auth-alert[hidden] {
    display: none !important;
}

.eco-auth-alert.is-error {
    background-color: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.28);
    color: #FCA5A5;
}

.eco-auth-alert.is-success {
    background-color: rgba(182, 233, 37, 0.1);
    border: 1px solid rgba(182, 233, 37, 0.3);
    color: #ECFCCB;
}

/* ============================================================================
   4. NATURAL FORM FIELDS, EYE TOGGLE & CHECKBOX
   ============================================================================ */
.eco-auth-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
    margin: 0;
}

.eco-auth-field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.eco-auth-label-row {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
}

.eco-auth-label {
    font-size: 14px;
    font-weight: 400;
    color: #E5E7EB;
    margin: 0;
}

.eco-auth-inline-link {
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13px !important;
    font-weight: 400 !important;
    color: #8B93A1 !important;
    cursor: pointer !important;
    transition: color 0.18s ease !important;
}

.eco-auth-inline-link:hover,
.eco-auth-inline-link:focus-visible {
    color: #B6E925 !important;
    text-decoration: underline;
}

body.eco-public-login .eco-auth-input {
    width: 100% !important;
    height: 48px !important;
    padding: 0 16px !important;
    background-color: #06080B !important;
    border: 1px solid #262B38 !important;
    border-radius: 9px !important;
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14.5px !important;
    font-weight: 400 !important;
    line-height: 46px !important;
    box-shadow: none !important;
    box-sizing: border-box !important;
    transition: border-color 0.18s ease !important;
}

body.eco-public-login .eco-auth-input::placeholder {
    color: #555D6D !important;
    opacity: 1 !important;
}

body.eco-public-login .eco-auth-input:hover {
    border-color: #384052 !important;
}

body.eco-public-login .eco-auth-input:focus {
    background-color: #080A0E !important;
    border-color: #B6E925 !important;
    box-shadow: none !important;
    outline: none !important;
}

body.eco-public-login .eco-auth-input:-webkit-autofill,
body.eco-public-login .eco-auth-input:-webkit-autofill:hover,
body.eco-public-login .eco-auth-input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0 1000px #06080B inset !important;
    -webkit-text-fill-color: #FFFFFF !important;
    caret-color: #FFFFFF !important;
    transition: background-color 9999s ease-in-out 0s;
}

.eco-auth-pass-wrap {
    position: relative;
    width: 100%;
}

body.eco-public-login .eco-auth-input--pass {
    padding-right: 46px !important;
}

.eco-auth-pass-toggle {
    position: absolute !important;
    right: 6px !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    width: 36px !important;
    height: 36px !important;
    margin: 0 !important;
    padding: 0 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: transparent !important;
    border: 0 !important;
    border-radius: 8px !important;
    color: #7E8694 !important;
    cursor: pointer !important;
    box-shadow: none !important;
    transition: color 0.18s ease !important;
}

.eco-auth-pass-toggle:hover {
    color: #FFFFFF !important;
}

.eco-auth-pass-toggle svg[hidden] {
    display: none !important;
}

.eco-auth-remember {
    margin-top: -2px;
}

.eco-auth-check {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
    margin: 0;
}

.eco-auth-check input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    width: 1px;
    height: 1px;
    pointer-events: none;
}

.eco-auth-check__box {
    width: 17px;
    height: 17px;
    border-radius: 4px;
    background-color: #06080B;
    border: 1px solid #353C4B;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: transparent;
    flex-shrink: 0;
    transition: all 0.16s ease;
}

.eco-auth-check input[type="checkbox"]:checked + .eco-auth-check__box {
    background-color: #B6E925;
    border-color: #B6E925;
    color: #0A0C10;
}

.eco-auth-check__text {
    font-size: 13.5px;
    color: #D1D5DB;
}

/* ============================================================================
   5. NATURAL BUTTONS & ACTIVE SESSION VIEW
   ============================================================================ */
.eco-auth-btn {
    height: 46px;
    margin-top: 4px;
    padding: 0 28px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 999px !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14.5px !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    cursor: pointer !important;
    box-sizing: border-box !important;
    transition: background-color 0.18s ease, border-color 0.18s ease, opacity 0.18s ease !important;
}

/* Natural left-aligned pill submit button matching the original design */
#eco-client-login-form .eco-auth-btn--primary {
    align-self: flex-start;
    min-width: 168px;
}

.eco-auth-btn--primary {
    background-color: #B6E925 !important;
    border: 1px solid #B6E925 !important;
    color: #0A0C10 !important;
}

.eco-auth-btn--primary:hover:not(:disabled) {
    background-color: #C5F438 !important;
    border-color: #C5F438 !important;
    color: #0A0C10 !important;
}

.eco-auth-btn--primary:disabled {
    opacity: 0.7 !important;
    cursor: wait !important;
}

.eco-auth-btn--secondary {
    background-color: transparent !important;
    border: 1px solid #2A303D !important;
    color: #F4F5F7 !important;
}

.eco-auth-btn--secondary:hover {
    border-color: #B6E925 !important;
    color: #B6E925 !important;
}

.eco-auth-back-btn {
    display: inline-block !important;
    margin: 22px 0 0 !important;
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 400 !important;
    color: #9CA3AF !important;
    cursor: pointer !important;
}

.eco-auth-back-btn:hover {
    color: #B6E925 !important;
    text-decoration: underline;
}

/* Active Session View */
.eco-auth-user-pill {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    background: #10131A;
    border: 1px solid #232834;
    border-radius: 10px;
    padding: 15px 18px;
    margin-bottom: 20px;
}

.eco-auth-user-pill__info strong {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #FFFFFF;
}

.eco-auth-user-pill__info span {
    display: block;
    font-size: 13px;
    color: #8B93A1;
    margin-top: 2px;
}

.eco-auth-stack {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.eco-auth-stack .eco-auth-btn {
    flex: 1 1 180px;
}

.eco-auth-logout-link {
    font-size: 13px;
    font-weight: 500;
    color: #F87171 !important;
    text-decoration: none !important;
    white-space: nowrap;
}

.eco-auth-logout-link:hover {
    text-decoration: underline !important;
}

/* ============================================================================
   6. PUBLIC /mi-cuenta/ POST-LOGIN DARK MINIMALIST POLISH
   ============================================================================ */
body.eco-public-myaccount {
    background-color: #0A0C10 !important;
    color: #F4F5F7 !important;
}

body.eco-public-myaccount .entry-header {
    display: none !important;
}

body.eco-public-myaccount .elementor-element {
    background-image: none !important;
}

body.eco-public-myaccount #primary {
    max-width: 1240px !important;
    margin: 0 auto !important;
    padding: 108px 24px 76px !important;
    box-sizing: border-box !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-navigation ul {
    list-style: none !important;
    margin: 0 !important;
    padding: 8px !important;
    background: #0E1117 !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 14px !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-navigation ul li {
    margin: 0 0 4px !important;
    border: 0 !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-navigation ul li:last-child {
    margin-bottom: 0 !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-navigation ul li a {
    display: block !important;
    padding: 11px 15px !important;
    border-radius: 9px !important;
    background: transparent !important;
    color: #D1D5DB !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    text-decoration: none !important;
    transition: all 0.16s ease !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-navigation ul li a:hover {
    background: #141822 !important;
    color: #FFFFFF !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-navigation ul li.is-active a {
    background: #B6E925 !important;
    color: #0A0C10 !important;
    font-weight: 600 !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-content {
    background: #0E1117 !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 16px !important;
    padding: 30px 32px !important;
    color: #E5E7EB !important;
    font-family: "Poppins", sans-serif !important;
    box-sizing: border-box !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-content p,
body.eco-public-myaccount .woocommerce-MyAccount-content label,
body.eco-public-myaccount .woocommerce-MyAccount-content h2,
body.eco-public-myaccount .woocommerce-MyAccount-content h3 {
    color: #E5E7EB !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-content strong {
    color: #FFFFFF !important;
    font-weight: 600 !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-content a:not(.button) {
    color: #B6E925 !important;
    text-decoration: none !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-content a:not(.button):hover {
    text-decoration: underline !important;
}

body.eco-public-myaccount .woocommerce-MyAccount-content .button,
body.eco-public-myaccount .woocommerce button.button {
    background-color: #B6E925 !important;
    border: 1px solid #B6E925 !important;
    border-radius: 9px !important;
    color: #0A0C10 !important;
    font-family: "Poppins", sans-serif !important;
    font-weight: 600 !important;
}

/* ============================================================================
   7. MOBILE RESPONSIVE (390px)
   ============================================================================ */
@media (max-width: 640px) {
    .eco-auth-shell {
        min-height: auto;
        padding: 96px 18px 68px;
    }

    .eco-auth-head {
        flex-direction: column;
        text-align: center;
        gap: 12px;
        margin-bottom: 28px;
    }

    .eco-auth-sparky {
        width: 82px !important;
    }

    body.eco-public-login .eco-auth-input {
        font-size: 16px !important;
    }

    #eco-client-login-form .eco-auth-btn--primary {
        width: 100%;
    }

    body.eco-public-myaccount #primary {
        padding: 92px 16px 56px !important;
    }

    body.eco-public-myaccount .woocommerce-MyAccount-content {
        padding: 22px 18px !important;
    }
}
    </style>
    <?php
}, 1034);

add_action('wp_footer', function () {
    if (!ecolitio_is_cliente_login_page()) {
        return;
    }
    ?>
    <script id="ecolitio-public-cliente-login-cfg">
    window.ecoClientLoginConfig = <?php echo wp_json_encode(ecolitio_get_cliente_login_js_config()); ?>;
    </script>
    <script id="ecolitio-public-cliente-login-js">
/**
 * EcoLitio Public Client Login (/cliente-login/)
 *
 * Handles interactive authentication UX on `body.eco-public-login`:
 *   1. Show / Hide password visibility toggle (`aria-pressed` & accessible labels).
 *   2. Instant inline view switch between "Acceso de clientes" and "Recuperar contraseña".
 *   3. Secure AJAX form submission (`ecolitio_client_login` & `ecolitio_client_lost_password`)
 *      with clear Spanish inline feedback, loading locks, and smooth redirect on success.
 *
 * @package Ecolitio
 * @since   1.3.0
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-login')) {
        return;
    }

    var cfg = window.ecoClientLoginConfig || {};
    var ajaxUrl = cfg.ajaxUrl || '/wp-admin/admin-ajax.php';
    var nonce = cfg.nonce || '';

    var loginPanel = document.getElementById('eco-auth-panel-login');
    var resetPanel = document.getElementById('eco-auth-panel-reset');
    var openResetBtn = document.getElementById('eco-open-reset-btn');
    var backLoginBtn = document.getElementById('eco-back-login-btn');

    var loginForm = document.getElementById('eco-client-login-form');
    var loginUser = document.getElementById('eco-login-user');
    var loginPass = document.getElementById('eco-login-pass');
    var loginRemember = document.getElementById('eco-login-remember');
    var loginAlert = document.getElementById('eco-login-alert');
    var loginSubmit = document.getElementById('eco-login-submit');
    var loginSubmitText = document.getElementById('eco-login-submit-text');

    var togglePassBtn = document.getElementById('eco-toggle-pass-btn');

    var resetForm = document.getElementById('eco-client-reset-form');
    var resetUser = document.getElementById('eco-reset-user');
    var resetAlert = document.getElementById('eco-reset-alert');
    var resetSubmit = document.getElementById('eco-reset-submit');
    var resetSubmitText = document.getElementById('eco-reset-submit-text');

    function showBanner(el, type, text) {
        if (!el) return;
        el.classList.remove('is-error', 'is-success');
        el.classList.add(type === 'success' ? 'is-success' : 'is-error');
        el.textContent = text;
        el.hidden = false;
    }

    function hideBanner(el) {
        if (!el) return;
        el.hidden = true;
        el.textContent = '';
    }

    // 1. Show / Hide Password Toggle
    if (togglePassBtn && loginPass) {
        togglePassBtn.addEventListener('click', function () {
            var isHidden = loginPass.type === 'password';
            loginPass.type = isHidden ? 'text' : 'password';
            togglePassBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            togglePassBtn.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');

            var openIcon = togglePassBtn.querySelector('.eco-eye-open');
            var closedIcon = togglePassBtn.querySelector('.eco-eye-closed');
            if (openIcon) openIcon.hidden = isHidden;
            if (closedIcon) closedIcon.hidden = !isHidden;
        });
    }

    // 2. Inline Switch Between Login & Password Recovery
    if (openResetBtn && loginPanel && resetPanel) {
        openResetBtn.addEventListener('click', function () {
            loginPanel.hidden = true;
            loginPanel.classList.remove('is-active');
            resetPanel.hidden = false;
            resetPanel.classList.add('is-active');
            hideBanner(resetAlert);
            if (resetUser && loginUser && loginUser.value.trim() && !resetUser.value.trim()) {
                resetUser.value = loginUser.value.trim();
            }
            if (resetUser) resetUser.focus();
        });
    }

    if (backLoginBtn && loginPanel && resetPanel) {
        backLoginBtn.addEventListener('click', function () {
            resetPanel.hidden = true;
            resetPanel.classList.remove('is-active');
            loginPanel.hidden = false;
            loginPanel.classList.add('is-active');
            if (loginUser) loginUser.focus();
        });
    }

    // 3. AJAX Client Login Submission
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            e.preventDefault();
            hideBanner(loginAlert);

            var userVal = loginUser ? loginUser.value.trim() : '';
            var passVal = loginPass ? loginPass.value : '';

            if (!userVal) {
                showBanner(loginAlert, 'error', 'Introduce tu correo electrónico o nombre de usuario.');
                if (loginUser) loginUser.focus();
                return;
            }
            if (!passVal) {
                showBanner(loginAlert, 'error', 'Introduce tu contraseña para continuar.');
                if (loginPass) loginPass.focus();
                return;
            }

            var fallbackNonceEl = loginForm.querySelector('input[name="_eco_nonce"]');
            var activeNonce = nonce || (fallbackNonceEl ? fallbackNonceEl.value : '');
            var redirectInput = loginForm.querySelector('input[name="redirect_to"]');

            var body = new URLSearchParams();
            body.append('action', 'ecolitio_client_login');
            body.append('nonce', activeNonce);
            body.append('log', userVal);
            body.append('pwd', passVal);
            if (loginRemember && loginRemember.checked) {
                body.append('rememberme', 'forever');
            }
            if (redirectInput && redirectInput.value) {
                body.append('redirect_to', redirectInput.value);
            }

            if (loginSubmit) loginSubmit.disabled = true;
            if (loginSubmitText) loginSubmitText.textContent = 'Verificando acceso...';

            fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: body.toString()
            })
                .then(function (res) {
                    return res.json();
                })
                .then(function (payload) {
                    if (payload && payload.success && payload.data && payload.data.redirect) {
                        showBanner(loginAlert, 'success', payload.data.message || 'Acceso verificado. Redirigiendo...');
                        window.location.href = payload.data.redirect;
                        return;
                    }

                    var errMsg =
                        (payload && payload.data && payload.data.message) ||
                        'El correo electrónico o la contraseña no son correctos.';
                    showBanner(loginAlert, 'error', errMsg);
                    if (loginSubmit) loginSubmit.disabled = false;
                    if (loginSubmitText) loginSubmitText.textContent = 'Iniciar sesión';
                })
                .catch(function () {
                    // Fallback to standard server-side POST on /cliente-login/ if network fetch fails
                    loginForm.submit();
                });
        });
    }

    // 4. AJAX Inline Password Recovery Submission
    if (resetForm) {
        resetForm.addEventListener('submit', function (e) {
            e.preventDefault();
            hideBanner(resetAlert);

            var uVal = resetUser ? resetUser.value.trim() : '';
            if (!uVal) {
                showBanner(resetAlert, 'error', 'Introduce tu correo electrónico o nombre de usuario.');
                if (resetUser) resetUser.focus();
                return;
            }

            var fallbackNonceEl = loginForm ? loginForm.querySelector('input[name="_eco_nonce"]') : null;
            var activeNonce = nonce || (fallbackNonceEl ? fallbackNonceEl.value : '');

            var body = new URLSearchParams();
            body.append('action', 'ecolitio_client_lost_password');
            body.append('nonce', activeNonce);
            body.append('user_login', uVal);

            if (resetSubmit) resetSubmit.disabled = true;
            if (resetSubmitText) resetSubmitText.textContent = 'Enviando enlace...';

            fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: body.toString()
            })
                .then(function (res) {
                    return res.json();
                })
                .then(function (payload) {
                    if (payload && payload.success) {
                        showBanner(
                            resetAlert,
                            'success',
                            (payload.data && payload.data.message) ||
                                'Revisa tu bandeja de entrada para restablecer tu contraseña.'
                        );
                        if (resetUser) resetUser.value = '';
                    } else {
                        showBanner(
                            resetAlert,
                            'error',
                            (payload && payload.data && payload.data.message) ||
                                'No se pudo procesar la solicitud. Inténtalo de nuevo.'
                        );
                    }
                    if (resetSubmit) resetSubmit.disabled = false;
                    if (resetSubmitText) resetSubmitText.textContent = 'Enviar enlace';
                })
                .catch(function () {
                    showBanner(resetAlert, 'error', 'Error de conexión. Inténtalo de nuevo en unos segundos.');
                    if (resetSubmit) resetSubmit.disabled = false;
                    if (resetSubmitText) resetSubmitText.textContent = 'Enviar enlace';
                });
        });
    }
})();
    </script>
    <?php
}, 1034);
/* ECOLITIO_CLIENTE_LOGIN_END */

/* ECOLITIO_PUBLIC_CARRITO_START */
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

add_action('wp_head', function () {
    if (!ecolitio_is_public_cart_view()) {
        return;
    }
    ?>
    <style id="ecolitio-public-carrito-css">
/**
 * EcoLitio Public Shopping Cart (/carrito/, Page ID 2115 & Empty Template 3101)
 *
 * Clean, natural, self-explanatory dark cart layout:
 *   1. Clear top bar ("Tu carrito · X artículos" + "Seguir comprando") & clean empty state
 *   2. Scannable product rows with structured variation chips & tactile − / + steppers
 *   3. Compact 2-row mobile item layout (eliminating repetitive vertical label walls)
 *   4. Self-explanatory "Resumen del pedido" with visible "Envío" heading, clear
 *      "Envío a domicilio" vs. "Recogida en tienda (Gratis)" options, full-width
 *      dividers, and transparent "IVA incluido" breakdown.
 *
 * Strictly scoped to `body.eco-public-cart` (100% B2B taller isolation).
 *
 * @package Ecolitio
 * @since   1.3.2
 */

/* ============================================================================
   1. PAGE CANVAS, HEADER CLEARANCE & TOP ORIENTATION BAR
   ============================================================================ */
body.eco-public-cart {
    background-color: #0A0C10 !important;
    color: #F4F5F7;
}

/* Hide Storefront raw entry-header & Elementor's static redundant "Carrito" heading */
body.eco-public-cart .entry-header,
body.eco-public-cart .woocommerce-breadcrumb,
body.eco-public-cart .storefront-breadcrumb,
body.eco-public-cart .elementor-2115 .elementor-element.elementor-element-623582d {
    display: none !important;
}

body.eco-public-cart .elementor-2115 .elementor-element.elementor-element-47f006e {
    padding-top: 102px !important;
    padding-bottom: 76px !important;
}

body.eco-public-cart .elementor-2115 .elementor-element.elementor-element-47f006e > .e-con-inner {
    max-width: 1260px !important;
    margin: 0 auto !important;
    padding-left: 24px !important;
    padding-right: 24px !important;
    gap: 0 !important;
}

/* Top Orientation Bar ("Tu carrito · X artículos" + "Seguir comprando") */
.eco-cart-topbar {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px 20px;
    margin: 0 0 24px;
    padding: 0 0 18px;
    border-bottom: 1px solid #1C202B;
    font-family: "Poppins", sans-serif;
}

.eco-cart-topbar[hidden] {
    display: none !important;
}

.eco-cart-topbar__title-group {
    display: flex;
    align-items: baseline;
    gap: 12px;
}

.eco-cart-topbar__title {
    font-family: "Poppins", sans-serif !important;
    font-size: clamp(1.65rem, 2.4vw, 2.05rem) !important;
    font-weight: 600 !important;
    letter-spacing: -0.02em !important;
    line-height: 1.2 !important;
    color: #FFFFFF !important;
    margin: 0 !important;
}

.eco-cart-topbar__count {
    font-size: 14px;
    font-weight: 400;
    color: #8B93A1;
}

.eco-cart-topbar__back {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 13.5px;
    font-weight: 500;
    color: #B8C0CC !important;
    text-decoration: none !important;
    transition: color 0.18s ease;
}

.eco-cart-topbar__back:hover {
    color: #B6E925 !important;
}

.eco-cart-topbar__back svg {
    flex-shrink: 0;
    transition: transform 0.18s ease;
}

.eco-cart-topbar__back:hover svg {
    transform: translateX(-2px);
}

/* Clean dark minimalist WooCommerce cart notices (replaces bright emerald Storefront bar) */
body.eco-public-cart .woocommerce-notices-wrapper .woocommerce-message,
body.eco-public-cart .woocommerce-notices-wrapper .wc-block-components-notice-banner.is-success {
    position: relative !important;
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    background-color: rgba(182, 233, 37, 0.08) !important;
    border: 1px solid rgba(182, 233, 37, 0.28) !important;
    border-left-width: 1px !important;
    border-radius: 10px !important;
    color: #ECFCCB !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    padding: 11px 16px 11px 42px !important;
    margin: 0 0 20px !important;
    box-shadow: none !important;
}

body.eco-public-cart .woocommerce-notices-wrapper .woocommerce-message::before {
    left: 15px !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    color: #B6E925 !important;
}

body.eco-public-cart .woocommerce-notices-wrapper .wc-block-components-notice-banner > svg {
    position: absolute !important;
    left: 13px !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    margin: 0 !important;
    fill: #B6E925 !important;
    background-color: transparent !important;
    flex-shrink: 0 !important;
}

body.eco-public-cart .woocommerce-notices-wrapper .wc-block-components-notice-banner > .wc-block-components-notice-banner__content {
    margin: 0 !important;
    padding: 0 !important;
}

body.eco-public-cart .woocommerce-notices-wrapper .woocommerce-error,
body.eco-public-cart .woocommerce-notices-wrapper .wc-block-components-notice-banner.is-error {
    position: relative !important;
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    background-color: rgba(239, 68, 68, 0.1) !important;
    border: 1px solid rgba(239, 68, 68, 0.3) !important;
    border-left-width: 1px !important;
    border-radius: 10px !important;
    color: #FCA5A5 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    padding: 11px 16px 11px 42px !important;
    margin: 0 0 20px !important;
    box-shadow: none !important;
}

/* ============================================================================
   2. TWO-COLUMN LAYOUT & PRODUCT TABLE
   ============================================================================ */
body.eco-public-cart .elementor-2115 .e-cart__container {
    display: grid !important;
    grid-template-columns: minmax(0, 1.68fr) minmax(330px, 1fr) !important;
    align-items: start !important;
    gap: 28px !important;
}

body.eco-public-cart .elementor-2115 .e-cart__column {
    width: 100% !important;
    min-width: 0 !important;
}

body.eco-public-cart .elementor-2115 .e-shop-table,
body.eco-public-cart .elementor-2115 .e-cart-totals {
    background-color: #0E1117 !important;
    border: 1px solid #1E2430 !important;
    border-radius: 14px !important;
    box-shadow: none !important;
    padding: 24px 26px !important;
    box-sizing: border-box !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart {
    width: 100% !important;
    border-collapse: collapse !important;
    margin: 0 !important;
    border: 0 !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart thead th {
    font-family: "Poppins", sans-serif !important;
    font-size: 12px !important;
    font-weight: 500 !important;
    text-transform: none !important;
    letter-spacing: 0.01em !important;
    color: #8B93A1 !important;
    background: transparent !important;
    border: 0 !important;
    border-bottom: 1px solid #1E2430 !important;
    padding: 0 10px 14px !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart thead th.product-name {
    text-align: left !important;
    padding-left: 0 !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart thead th.product-price {
    text-align: right !important;
    white-space: nowrap !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart thead th.product-quantity {
    text-align: center !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart thead th.product-subtotal {
    text-align: right !important;
    padding-right: 0 !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart tbody tr.cart_item td {
    background: transparent !important;
    border: 0 !important;
    border-bottom: 1px solid #191E28 !important;
    padding: 20px 10px !important;
    vertical-align: top !important;
    color: #E5E7EB !important;
    font-family: "Poppins", sans-serif !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart tbody tr.cart_item:last-of-type td {
    border-bottom: 0 !important;
}

/* Collapse empty WooCommerce update_cart row inside .e-shop-table while keeping form input intact */
body.eco-public-cart .elementor-2115 table.shop_table.cart tbody tr:not(.cart_item) td.actions {
    padding: 0 !important;
    border: 0 !important;
    height: 0 !important;
    line-height: 0 !important;
    overflow: hidden !important;
}

body.eco-public-cart .elementor-2115 table.shop_table.cart td.actions button[name="update_cart"] {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    margin: -1px !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    border: 0 !important;
}

/* Remove button */
body.eco-public-cart .elementor-2115 td.product-remove {
    width: 34px !important;
    padding-left: 0 !important;
    padding-right: 6px !important;
}

body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove,
body.eco-public-cart .elementor-2115 td.product-remove a.remove {
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 28px !important;
    height: 28px !important;
    padding: 0 !important;
    border-radius: 7px !important;
    border: 1px solid #262C3A !important;
    background: #090B10 !important;
    color: transparent !important;
    font-size: 0 !important;
    line-height: 0 !important;
    text-indent: 0 !important;
    text-decoration: none !important;
    overflow: hidden !important;
    transition: border-color 0.16s ease, background-color 0.16s ease !important;
}

body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove::before,
body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove::after,
body.eco-public-cart .elementor-2115 td.product-remove a.remove::before,
body.eco-public-cart .elementor-2115 td.product-remove a.remove::after {
    content: "" !important;
    position: absolute !important;
    top: 50% !important;
    left: 50% !important;
    right: auto !important;
    bottom: auto !important;
    width: 11px !important;
    height: 1.6px !important;
    margin: 0 !important;
    padding: 0 !important;
    font-size: 0 !important;
    line-height: 0 !important;
    color: transparent !important;
    border-radius: 2px !important;
    background-color: #8B93A1 !important;
    transition: background-color 0.16s ease !important;
}

body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove::before,
body.eco-public-cart .elementor-2115 td.product-remove a.remove::before {
    transform: translate(-50%, -50%) rotate(45deg) !important;
}

body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove::after,
body.eco-public-cart .elementor-2115 td.product-remove a.remove::after {
    transform: translate(-50%, -50%) rotate(-45deg) !important;
}

body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove:hover,
body.eco-public-cart .elementor-2115 td.product-remove a.remove:hover {
    border-color: rgba(239, 68, 68, 0.55) !important;
    background: rgba(239, 68, 68, 0.12) !important;
}

body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove:hover::before,
body.eco-public-cart .elementor-2115 .woocommerce table.shop_table.cart tbody tr.cart_item td.product-remove a.remove:hover::after,
body.eco-public-cart .elementor-2115 td.product-remove a.remove:hover::before,
body.eco-public-cart .elementor-2115 td.product-remove a.remove:hover::after {
    background-color: #FCA5A5 !important;
}

/* Thumbnail */
body.eco-public-cart .elementor-2115 td.product-thumbnail {
    width: 76px !important;
    padding-left: 4px !important;
    padding-right: 12px !important;
}

body.eco-public-cart .elementor-2115 td.product-thumbnail img {
    width: 66px !important;
    height: 66px !important;
    object-fit: contain !important;
    background: #06080B !important;
    border: 1px solid #222734 !important;
    border-radius: 10px !important;
    padding: 5px !important;
    display: block !important;
    box-sizing: border-box !important;
}

/* Product Title & Variation / Custom Battery Specs */
body.eco-public-cart .elementor-2115 td.product-name {
    padding-left: 0 !important;
}

body.eco-public-cart .elementor-2115 td.product-name a,
body.eco-public-cart .elementor-2115 td.product-name .eco-cart-item-link {
    font-size: 14.5px !important;
    font-weight: 500 !important;
    line-height: 1.42 !important;
    color: #FFFFFF !important;
    text-decoration: none !important;
    display: inline-block;
}

body.eco-public-cart .elementor-2115 td.product-name a:hover {
    color: #B6E925 !important;
}

.eco-cart-item-specs {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 7px;
}

.eco-cart-spec-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 9px;
    border-radius: 6px;
    background: #141822;
    border: 1px solid #242B39;
    font-size: 12px;
    line-height: 1.4;
    color: #9CA3AF;
    white-space: nowrap;
}

.eco-cart-spec-chip strong {
    color: #F3F4F6;
    font-weight: 500;
}

.eco-cart-spec-chip.is-primary {
    background: rgba(182, 233, 37, 0.11);
    border-color: rgba(182, 233, 37, 0.34);
    color: #D9F99D;
    font-weight: 600;
    letter-spacing: 0.01em;
}

/* Structured 2-column specification card for custom batteries / dl.variation */
body.eco-public-cart .elementor-2115 td.product-name dl.variation {
    display: grid !important;
    grid-template-columns: max-content minmax(0, 1fr) !important;
    column-gap: 16px !important;
    row-gap: 6px !important;
    align-items: baseline !important;
    margin: 10px 0 0 !important;
    padding: 10px 13px !important;
    background: #090C11 !important;
    border: 1px solid #1B212E !important;
    border-radius: 10px !important;
    max-width: 340px !important;
    font-size: 12.5px !important;
    line-height: 1.45 !important;
    color: #9CA3AF !important;
    box-sizing: border-box !important;
}

body.eco-public-cart .elementor-2115 td.product-name dl.variation dt {
    display: block !important;
    float: none !important;
    clear: none !important;
    margin: 0 !important;
    padding: 0 !important;
    font-weight: 400 !important;
    color: #7D8696 !important;
    white-space: nowrap !important;
}

body.eco-public-cart .elementor-2115 td.product-name dl.variation dd {
    display: block !important;
    float: none !important;
    margin: 0 !important;
    padding: 0 !important;
    font-weight: 500 !important;
    color: #F3F4F6 !important;
    word-break: normal !important;
    overflow-wrap: break-word !important;
}

body.eco-public-cart .elementor-2115 td.product-name dl.variation dd p {
    display: inline !important;
    margin: 0 !important;
}

/* Align remove button, price, qty stepper and subtotal naturally with top product line */
body.eco-public-cart .elementor-2115 td.product-remove a.remove {
    margin-top: 19px !important;
}

body.eco-public-cart .elementor-2115 td.product-price,
body.eco-public-cart .elementor-2115 td.product-subtotal {
    padding-top: 23px !important;
}

body.eco-public-cart .elementor-2115 td.product-quantity {
    padding-top: 16px !important;
}

/* Unit Price & Subtotal */
body.eco-public-cart .elementor-2115 td.product-price {
    text-align: right !important;
    white-space: nowrap !important;
    font-size: 14px !important;
    color: #B8C0CC !important;
    font-variant-numeric: tabular-nums !important;
}

body.eco-public-cart .elementor-2115 td.product-subtotal {
    text-align: right !important;
    padding-right: 0 !important;
    white-space: nowrap !important;
    font-size: 15px !important;
    font-weight: 600 !important;
    color: #FFFFFF !important;
    font-variant-numeric: tabular-nums !important;
}

.eco-cart-mob-unit-hint {
    display: none;
}

/* Tactile Quantity Stepper (− 1 +) */
body.eco-public-cart .elementor-2115 td.product-quantity {
    text-align: center !important;
    width: 120px !important;
}

body.eco-public-cart .elementor-2115 td.product-quantity .quantity {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 36px !important;
    background: #07090D !important;
    border: 1px solid #262D3C !important;
    border-radius: 8px !important;
    margin: 0 !important;
    overflow: hidden !important;
}

body.eco-public-cart .elementor-2115 td.product-quantity .eco-qty-btn {
    width: 32px !important;
    height: 34px !important;
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    color: #D1D5DB !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 16px !important;
    font-weight: 500 !important;
    line-height: 1 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
    user-select: none !important;
    transition: background-color 0.15s ease, color 0.15s ease !important;
}

body.eco-public-cart .elementor-2115 td.product-quantity .eco-qty-btn:hover:not(:disabled) {
    background: #141923 !important;
    color: #B6E925 !important;
}

body.eco-public-cart .elementor-2115 td.product-quantity .eco-qty-btn:disabled {
    opacity: 0.32 !important;
    cursor: default !important;
}

body.eco-public-cart .elementor-2115 td.product-quantity input.qty {
    width: 38px !important;
    height: 34px !important;
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
    border-left: 1px solid #1D2330 !important;
    border-right: 1px solid #1D2330 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    text-align: center !important;
    font-variant-numeric: tabular-nums !important;
    appearance: textfield !important;
    -moz-appearance: textfield !important;
}

body.eco-public-cart .elementor-2115 td.product-quantity input.qty::-webkit-outer-spin-button,
body.eco-public-cart .elementor-2115 td.product-quantity input.qty::-webkit-inner-spin-button {
    -webkit-appearance: none !important;
    margin: 0 !important;
}

/* ============================================================================
   3. COMPACT, CLEAR COUPON BAR (.coupon.e-cart-section)
   ============================================================================ */
body.eco-public-cart .elementor-2115 .coupon.e-cart-section {
    margin-top: 16px !important;
    padding: 15px 20px !important;
    background-color: #0E1117 !important;
    border: 1px solid #1E2430 !important;
    border-radius: 12px !important;
    box-shadow: none !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 12px 18px !important;
}

.eco-coupon-label {
    font-family: "Poppins", sans-serif;
    font-size: 13.5px;
    font-weight: 400;
    color: #9CA3AF;
    margin: 0;
}

body.eco-public-cart .elementor-2115 .coupon.e-cart-section .form-row.coupon-col {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    margin: 0 !important;
    padding: 0 !important;
    flex: 1 1 300px !important;
    justify-content: flex-end !important;
}

body.eco-public-cart .elementor-2115 .coupon.e-cart-section .coupon-col-start {
    flex: 1 1 190px !important;
    max-width: 260px !important;
    margin: 0 !important;
}

body.eco-public-cart .elementor-2115 .coupon.e-cart-section .coupon-col-end {
    flex: 0 0 auto !important;
    width: auto !important;
    margin: 0 !important;
}

body.eco-public-cart .elementor-2115 .coupon.e-cart-section input#coupon_code {
    width: 100% !important;
    height: 40px !important;
    padding: 0 13px !important;
    background: #07090D !important;
    border: 1px solid #262D3C !important;
    border-radius: 8px !important;
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13.5px !important;
    box-shadow: none !important;
    box-sizing: border-box !important;
}

body.eco-public-cart .elementor-2115 .coupon.e-cart-section input#coupon_code:focus {
    border-color: #B6E925 !important;
    outline: none !important;
}

body.eco-public-cart .elementor-2115 .coupon.e-cart-section button[name="apply_coupon"] {
    height: 40px !important;
    padding: 0 18px !important;
    width: auto !important;
    background: #151923 !important;
    border: 1px solid #2C3446 !important;
    border-radius: 8px !important;
    color: #E5E7EB !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    cursor: pointer !important;
    white-space: nowrap !important;
    transition: all 0.16s ease !important;
}

body.eco-public-cart .elementor-2115 .coupon.e-cart-section button[name="apply_coupon"]:hover {
    border-color: #B6E925 !important;
    color: #B6E925 !important;
    background: rgba(182, 233, 37, 0.06) !important;
}

/* ============================================================================
   4. ORDER SUMMARY ("Resumen del pedido" — Right Column)
   ============================================================================ */
body.eco-public-cart .elementor-2115 .cart_totals h2 {
    font-family: "Poppins", sans-serif !important;
    font-size: 18px !important;
    font-weight: 600 !important;
    color: #FFFFFF !important;
    margin: 0 0 8px !important;
    padding: 0 0 16px !important;
    border-bottom: 1px solid #1E2430 !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tbody {
    display: block !important;
    width: 100% !important;
    margin: 0 !important;
    border: 0 !important;
}

/* Standard summary rows (Subtotal, Coupons, Fees, Taxes) */
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.cart-subtotal,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.cart-discount,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.fee,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.tax-total,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.tax-rate {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    width: 100% !important;
    gap: 12px !important;
    padding: 14px 0 !important;
    border: 0 !important;
    border-bottom: 1px solid #1B202C !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr th,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr td {
    background: transparent !important;
    border: 0 !important;
    padding: 0 !important;
    font-family: "Poppins", sans-serif !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr td::before {
    display: none !important;
    content: none !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.cart-subtotal th,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.cart-discount th,
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.fee th {
    display: block !important;
    font-size: 14px !important;
    font-weight: 400 !important;
    color: #9CA3AF !important;
    text-align: left !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.cart-subtotal td {
    font-size: 15.5px !important;
    font-weight: 600 !important;
    color: #FFFFFF !important;
    text-align: right !important;
    font-variant-numeric: tabular-nums !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.cart-discount td {
    font-size: 14.5px !important;
    font-weight: 600 !important;
    color: #B6E925 !important;
    text-align: right !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.cart-discount td a.woocommerce-remove-coupon {
    color: #9CA3AF !important;
    font-size: 12px !important;
    font-weight: 400 !important;
    margin-left: 6px !important;
}

/* Shipping Row: Restore visible "Envío" heading & style clear option cards */
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.woocommerce-shipping-totals {
    display: flex !important;
    flex-direction: column !important;
    align-items: stretch !important;
    gap: 10px !important;
    padding: 16px 0 !important;
    border: 0 !important;
    border-bottom: 1px solid #1E2430 !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.woocommerce-shipping-totals th {
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
    position: static !important;
    width: 100% !important;
    height: auto !important;
    clip: auto !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    color: #D1D5DB !important;
    text-align: left !important;
    margin: 0 !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.woocommerce-shipping-totals td {
    display: block !important;
    width: 100% !important;
    text-align: left !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method {
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 8px !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method li {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    margin: 0 !important;
    padding: 11px 13px !important;
    background: #080A0E !important;
    border: 1px solid #232936 !important;
    border-radius: 10px !important;
    cursor: pointer !important;
    transition: border-color 0.16s ease, background-color 0.16s ease !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method li:hover {
    border-color: #363F52 !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method li:has(input:checked),
body.eco-public-cart .elementor-2115 ul#shipping_method li.is-selected {
    border-color: rgba(182, 233, 37, 0.55) !important;
    background: rgba(182, 233, 37, 0.05) !important;
}

/* Custom dark + lime radio dot (replaces browser default blue dot) */
body.eco-public-cart .elementor-2115 ul#shipping_method input[type="radio"].shipping_method {
    appearance: none !important;
    -webkit-appearance: none !important;
    width: 17px !important;
    height: 17px !important;
    margin: 0 !important;
    border-radius: 50% !important;
    border: 1.5px solid #4B5563 !important;
    background-color: #06080B !important;
    display: inline-grid !important;
    place-content: center !important;
    flex-shrink: 0 !important;
    cursor: pointer !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method input[type="radio"].shipping_method::before {
    content: "" !important;
    width: 8px !important;
    height: 8px !important;
    border-radius: 50% !important;
    background-color: #B6E925 !important;
    transform: scale(0) !important;
    transition: transform 0.14s ease-in-out !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method input[type="radio"].shipping_method:checked {
    border-color: #B6E925 !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method input[type="radio"].shipping_method:checked::before {
    transform: scale(1) !important;
}

body.eco-public-cart .elementor-2115 ul#shipping_method li label {
    flex: 1 1 auto !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    margin: 0 !important;
    cursor: pointer !important;
    font-size: 13.5px !important;
    color: #E5E7EB !important;
}

.eco-ship-option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    gap: 10px;
}

.eco-ship-option__name {
    font-size: 13.5px;
    font-weight: 400;
    color: #E5E7EB;
}

.eco-ship-option__cost,
.eco-ship-option__cost .woocommerce-Price-amount {
    font-size: 14px !important;
    font-weight: 600 !important;
    color: #FFFFFF !important;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.eco-ship-option__cost.is-free {
    color: #B6E925 !important;
    font-weight: 600 !important;
}

/* Destination & Shipping Calculator */
body.eco-public-cart .elementor-2115 p.woocommerce-shipping-destination {
    display: inline !important;
    font-size: 12.5px !important;
    color: #8B93A1 !important;
    margin: 10px 6px 0 0 !important;
}

body.eco-public-cart .elementor-2115 p.woocommerce-shipping-destination strong {
    color: #D1D5DB !important;
    font-weight: 500 !important;
}

body.eco-public-cart .elementor-2115 form.woocommerce-shipping-calculator {
    display: inline !important;
    margin: 10px 0 0 !important;
}

body.eco-public-cart .elementor-2115 a.shipping-calculator-button {
    display: inline-block !important;
    margin-top: 8px !important;
    font-size: 12.5px !important;
    font-weight: 500 !important;
    color: #9CA3AF !important;
    text-decoration: underline !important;
}

body.eco-public-cart .elementor-2115 a.shipping-calculator-button:hover {
    color: #B6E925 !important;
}

body.eco-public-cart .elementor-2115 .shipping-calculator-form {
    margin-top: 12px !important;
    padding: 14px !important;
    background: #080A0E !important;
    border: 1px solid #232936 !important;
    border-radius: 10px !important;
}

body.eco-public-cart .elementor-2115 .shipping-calculator-form input.input-text {
    width: 100% !important;
    height: 40px !important;
    padding: 0 12px !important;
    background: #0E1117 !important;
    border: 1px solid #2A3140 !important;
    border-radius: 8px !important;
    color: #FFFFFF !important;
    font-size: 13.5px !important;
    box-sizing: border-box !important;
}

body.eco-public-cart .elementor-2115 .shipping-calculator-form button[name="calc_shipping"] {
    width: 100% !important;
    height: 40px !important;
    margin-top: 6px !important;
    background: #161B26 !important;
    border: 1px solid #2E3648 !important;
    border-radius: 8px !important;
    color: #FFFFFF !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    cursor: pointer !important;
}

/* Order Total Row (Full-width clean alignment + IVA incluido note) */
body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.order-total {
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    width: 100% !important;
    gap: 12px !important;
    padding: 18px 0 16px !important;
    border: 0 !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.order-total th {
    display: block !important;
    font-size: 16px !important;
    font-weight: 600 !important;
    color: #FFFFFF !important;
    padding-top: 3px !important;
    border: 0 !important;
}

body.eco-public-cart .elementor-2115 .cart_totals table.shop_table tr.order-total td {
    border: 0 !important;
    text-align: right !important;
}

.eco-order-total-box {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 3px;
}

body.eco-public-cart .elementor-2115 .cart_totals tr.order-total td strong,
body.eco-public-cart .elementor-2115 .cart_totals tr.order-total .woocommerce-Price-amount {
    font-size: 23px !important;
    font-weight: 700 !important;
    line-height: 1.15 !important;
    color: #B6E925 !important;
    font-variant-numeric: tabular-nums !important;
}

.eco-order-tax-note {
    font-size: 12px;
    font-weight: 400;
    color: #8B93A1;
    line-height: 1.3;
}

/* Checkout CTA & Express Payment spacing */
body.eco-public-cart .elementor-2115 .wc-proceed-to-checkout {
    margin: 4px 0 0 !important;
    padding: 0 !important;
}

body.eco-public-cart .elementor-2115 a.checkout-button {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 100% !important;
    height: 50px !important;
    padding: 0 24px !important;
    background-color: #B6E925 !important;
    border: 1px solid #B6E925 !important;
    border-radius: 10px !important;
    color: #0A0C10 !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 15px !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    box-sizing: border-box !important;
    transition: background-color 0.18s ease, border-color 0.18s ease !important;
}

body.eco-public-cart .elementor-2115 a.checkout-button:hover {
    background-color: #C5F438 !important;
    border-color: #C5F438 !important;
    color: #0A0C10 !important;
}

body.eco-public-cart #wc-stripe-express-checkout-element:empty {
    display: none !important;
    margin: 0 !important;
}

/* ============================================================================
   5. EMPTY CART STATE (Template 3101)
   ============================================================================ */
body.eco-public-cart .elementor-3101 .elementor-element-c94d392 {
    min-height: 48vh !important;
    padding: 36px 16px !important;
}

body.eco-public-cart .elementor-3101 .elementor-element-9439460 {
    background-color: #0E1117 !important;
    border: 1px solid #1E2430 !important;
    border-radius: 14px !important;
    max-width: 480px !important;
    margin: 0 auto !important;
}

/* ============================================================================
   6. TABLET & MOBILE RESPONSIVE (Compact 2-Row Item Cards, Zero Clutter)
   ============================================================================ */
@media (max-width: 980px) {
    body.eco-public-cart .elementor-2115 .e-cart__container {
        grid-template-columns: 1fr !important;
        gap: 20px !important;
    }
}

@media (max-width: 767px) {
    body.eco-public-cart .elementor-2115 .elementor-element.elementor-element-47f006e {
        padding-top: 88px !important;
        padding-bottom: 56px !important;
    }

    body.eco-public-cart .elementor-2115 .elementor-element.elementor-element-47f006e > .e-con-inner {
        padding-left: 16px !important;
        padding-right: 16px !important;
    }

    .eco-cart-topbar {
        margin-bottom: 18px;
        padding-bottom: 14px;
    }

    body.eco-public-cart .elementor-2115 .e-shop-table,
    body.eco-public-cart .elementor-2115 .e-cart-totals {
        padding: 18px 16px !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table.cart thead {
        display: none !important;
    }

    /* Compact 2-Row Grid Card per Cart Item on Mobile */
    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item {
        display: grid !important;
        grid-template-columns: 64px minmax(0, 1fr) 30px !important;
        grid-template-areas:
            "thumb name remove"
            "qty   sub  sub" !important;
        align-items: center !important;
        gap: 12px 12px !important;
        padding: 16px 0 !important;
        border-bottom: 1px solid #1D2330 !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item:first-of-type {
        padding-top: 2px !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item:last-of-type {
        padding-bottom: 2px !important;
        border-bottom: 0 !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td {
        display: block !important;
        padding: 0 !important;
        border: 0 !important;
        width: auto !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td::before {
        display: none !important;
        content: none !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td.product-thumbnail {
        grid-area: thumb !important;
        align-self: start !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td.product-thumbnail img {
        width: 64px !important;
        height: 64px !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td.product-name {
        grid-area: name !important;
        align-self: start !important;
        text-align: left !important;
    }

    body.eco-public-cart .elementor-2115 td.product-name dl.variation {
        margin: 12px 0 0 -76px !important;
        width: calc(100% + 118px) !important;
        max-width: none !important;
        padding: 10px 12px !important;
        column-gap: 14px !important;
        row-gap: 5px !important;
        font-size: 12.5px !important;
    }

    body.eco-public-cart .elementor-2115 td.product-remove a.remove {
        margin-top: 0 !important;
    }

    body.eco-public-cart .elementor-2115 td.product-price,
    body.eco-public-cart .elementor-2115 td.product-subtotal,
    body.eco-public-cart .elementor-2115 td.product-quantity {
        padding-top: 0 !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td.product-remove {
        grid-area: remove !important;
        align-self: start !important;
        justify-self: end !important;
    }

    /* Hide separate unit price column on mobile; unit hint shows inside subtotal when qty > 1 */
    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td.product-price {
        display: none !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td.product-quantity {
        grid-area: qty !important;
        justify-self: start !important;
        text-align: left !important;
        grid-column: 1 / 3 !important;
    }

    body.eco-public-cart .elementor-2115 table.shop_table_responsive.cart tbody tr.cart_item td.product-subtotal {
        grid-area: sub !important;
        grid-column: 2 / 4 !important;
        justify-self: end !important;
        text-align: right !important;
    }

    .eco-cart-mob-unit-hint {
        display: block;
        font-size: 11.5px;
        font-weight: 400;
        color: #8B93A1;
        margin-top: 1px;
    }

    /* Mobile Coupon Bar */
    body.eco-public-cart .elementor-2115 .coupon.e-cart-section {
        padding: 14px 16px !important;
        gap: 10px !important;
    }

    body.eco-public-cart .elementor-2115 .coupon.e-cart-section .form-row.coupon-col {
        width: 100% !important;
        flex: 1 1 100% !important;
    }

    body.eco-public-cart .elementor-2115 .coupon.e-cart-section .coupon-col-start {
        max-width: none !important;
    }
}
    </style>
    <?php
}, 1036);

add_action('wp_footer', function () {
    if (!ecolitio_is_public_cart_view()) {
        return;
    }
    ?>
    <script id="ecolitio-public-carrito-js">
/**
 * EcoLitio Public Shopping Cart Interactions (/carrito/)
 *
 * Enhances WooCommerce + Elementor Cart on `body.eco-public-cart`:
 *   1. Tactile `−` / `+` quantity steppers with debounced auto-update.
 *   2. Mobile unit-price hint (`X,XX € / ud.`) when item quantity > 1.
 *   3. Clear coupon helper label ("¿Tienes un código promocional?").
 *   4. Whole-card click support & active highlight on shipping options.
 *   5. Collapses empty Stripe Express Checkout wrapper when no wallet is active.
 *   6. Re-hydrates cleanly after every WooCommerce AJAX cart/totals refresh.
 *
 * @package Ecolitio
 * @since   1.3.2
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-cart')) {
        return;
    }

    var qtyTimer = null;

    function triggerCartUpdate(input) {
        var form = input ? input.closest('form.woocommerce-cart-form') : null;
        if (form) {
            var updateBtn = form.querySelector('button[name="update_cart"]');
            if (updateBtn) {
                updateBtn.disabled = false;
                updateBtn.removeAttribute('disabled');
            }
        }

        if (qtyTimer) {
            clearTimeout(qtyTimer);
        }

        qtyTimer = setTimeout(function () {
            if (window.jQuery) {
                window.jQuery(input).trigger('change');
                setTimeout(function () {
                    var formEl = document.querySelector('form.woocommerce-cart-form');
                    if (formEl && !formEl.classList.contains('processing') && !formEl.querySelector('.blockOverlay')) {
                        var $btn = window.jQuery('form.woocommerce-cart-form button[name="update_cart"]');
                        if ($btn.length) {
                            $btn.prop('disabled', false).trigger('click');
                        }
                    }
                }, 80);
            } else {
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }, 280);
    }

    function enhanceQuantitySteppers() {
        var wrappers = document.querySelectorAll('.woocommerce-cart-form td.product-quantity .quantity');
        wrappers.forEach(function (wrap) {
            var input = wrap.querySelector('input.qty');
            if (!input) return;

            var minVal = parseFloat(input.getAttribute('min'));
            if (isNaN(minVal) || minVal < 1) {
                minVal = 1;
            }
            var maxAttr = input.getAttribute('max');
            var maxVal = maxAttr && maxAttr !== '' ? parseFloat(maxAttr) : Infinity;
            var stepVal = parseFloat(input.getAttribute('step')) || 1;

            var minusBtn = wrap.querySelector('.eco-qty-btn--minus');
            var plusBtn = wrap.querySelector('.eco-qty-btn--plus');

            if (!minusBtn) {
                minusBtn = document.createElement('button');
                minusBtn.type = 'button';
                minusBtn.className = 'eco-qty-btn eco-qty-btn--minus';
                minusBtn.setAttribute('aria-label', 'Reducir cantidad');
                minusBtn.textContent = '−';
                wrap.insertBefore(minusBtn, input);

                plusBtn = document.createElement('button');
                plusBtn.type = 'button';
                plusBtn.className = 'eco-qty-btn eco-qty-btn--plus';
                plusBtn.setAttribute('aria-label', 'Aumentar cantidad');
                plusBtn.textContent = '+';
                wrap.appendChild(plusBtn);

                minusBtn.addEventListener('click', function () {
                    var cur = parseFloat(input.value) || 1;
                    var next = Math.max(minVal, cur - stepVal);
                    if (next !== cur) {
                        input.value = String(next);
                        syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
                        triggerCartUpdate(input);
                    }
                });

                plusBtn.addEventListener('click', function () {
                    var cur = parseFloat(input.value) || 1;
                    var next = Math.min(maxVal, cur + stepVal);
                    if (next !== cur) {
                        input.value = String(next);
                        syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
                        triggerCartUpdate(input);
                    }
                });

                input.addEventListener('input', function () {
                    syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
                });
            }

            syncStepperState(input, minusBtn, plusBtn, minVal, maxVal);
        });
    }

    function syncStepperState(input, minusBtn, plusBtn, minVal, maxVal) {
        var cur = parseFloat(input.value) || 1;
        if (minusBtn) {
            minusBtn.disabled = cur <= minVal;
        }
        if (plusBtn) {
            plusBtn.disabled = isFinite(maxVal) && cur >= maxVal;
        }
    }

    function enhanceMobileUnitHints() {
        var rows = document.querySelectorAll('.woocommerce-cart-form tr.cart_item');
        rows.forEach(function (row) {
            var qtyInput = row.querySelector('input.qty');
            var priceCell = row.querySelector('td.product-price .woocommerce-Price-amount');
            var subCell = row.querySelector('td.product-subtotal');
            if (!qtyInput || !priceCell || !subCell) return;

            var existing = subCell.querySelector('.eco-cart-mob-unit-hint');
            var qty = parseFloat(qtyInput.value) || 1;

            if (qty > 1) {
                var unitTxt = priceCell.textContent.trim() + ' / ud.';
                if (!existing) {
                    existing = document.createElement('span');
                    existing.className = 'eco-cart-mob-unit-hint';
                    subCell.appendChild(existing);
                }
                existing.textContent = unitTxt;
            } else if (existing) {
                existing.remove();
            }
        });
    }

    function enhanceCouponBar() {
        var couponSec = document.querySelector('.elementor-2115 .coupon.e-cart-section');
        if (!couponSec) return;

        if (!couponSec.querySelector('.eco-coupon-label')) {
            var lbl = document.createElement('p');
            lbl.className = 'eco-coupon-label';
            lbl.textContent = '¿Tienes un código promocional?';
            couponSec.insertBefore(lbl, couponSec.firstChild);
        }

        var inp = couponSec.querySelector('input#coupon_code');
        if (inp) {
            inp.placeholder = 'Escribe tu código';
        }

        var btn = couponSec.querySelector('button[name="apply_coupon"]');
        if (btn && btn.textContent.trim().toLowerCase() === 'aplicar cupón') {
            btn.textContent = 'Aplicar';
        }
    }

    function enhanceShippingCards() {
        var items = document.querySelectorAll('ul#shipping_method li');
        items.forEach(function (li) {
            var radio = li.querySelector('input[type="radio"].shipping_method');
            if (!radio) return;

            li.classList.toggle('is-selected', !!radio.checked);

            if (!li.dataset.ecoBound) {
                li.dataset.ecoBound = '1';
                li.addEventListener('click', function (e) {
                    if (e.target === radio || e.target.closest('label')) {
                        return;
                    }
                    if (!radio.checked) {
                        radio.checked = true;
                        if (window.jQuery) {
                            window.jQuery(radio).trigger('change');
                        } else {
                            radio.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }
                });
            }
        });
    }

    function cleanEmptyExpressCheckout() {
        var express = document.getElementById('wc-stripe-express-checkout-element');
        if (!express) return;

        setTimeout(function () {
            var frames = express.querySelectorAll('iframe');
            var anyVisible = false;
            frames.forEach(function (fr) {
                var r = fr.getBoundingClientRect();
                var st = window.getComputedStyle(fr);
                var parentEl = fr.closest('.StripeElement');
                var pSt = parentEl ? window.getComputedStyle(parentEl) : null;
                if (
                    r.height > 8 &&
                    st.display !== 'none' &&
                    st.visibility !== 'hidden' &&
                    (!pSt || (pSt.display !== 'none' && pSt.visibility !== 'hidden'))
                ) {
                    anyVisible = true;
                }
            });
            if (!anyVisible && frames.length === 0) {
                express.style.display = 'none';
            }
        }, 1200);
    }

    function syncEmptyStateClass() {
        var isEmpty = !!document.querySelector('.elementor-3101') && !document.querySelector('.woocommerce-cart-form');
        document.body.classList.toggle('eco-cart-is-empty', isEmpty);

        var topbar = document.querySelector('.eco-cart-topbar');
        if (topbar) {
            topbar.hidden = isEmpty;
            var wcRoot = topbar.closest('.woocommerce');
            if (wcRoot && wcRoot.firstElementChild !== topbar) {
                wcRoot.insertBefore(topbar, wcRoot.firstElementChild);
            }
            if (!isEmpty) {
                var totalQty = 0;
                document.querySelectorAll('.woocommerce-cart-form input.qty').forEach(function (inp) {
                    totalQty += parseFloat(inp.value) || 0;
                });
                var countEl = topbar.querySelector('.eco-cart-topbar__count');
                if (countEl && totalQty > 0) {
                    countEl.textContent = totalQty === 1 ? '1 artículo' : (totalQty + ' artículos');
                }
            }
        }
    }

    function hydrateCart() {
        syncEmptyStateClass();
        enhanceQuantitySteppers();
        enhanceMobileUnitHints();
        enhanceCouponBar();
        enhanceShippingCards();
        cleanEmptyExpressCheckout();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hydrateCart);
    } else {
        hydrateCart();
    }

    if (window.jQuery) {
        window.jQuery(document.body).on(
            'updated_wc_div updated_cart_totals updated_shipping_method wc_fragments_refreshed',
            hydrateCart
        );
    }
})();
    </script>
    <?php
}, 1036);
/* ECOLITIO_PUBLIC_CARRITO_END */

/* ECOLITIO_PUBLIC_SELECTS_START */
add_action('wp_head', function () {
    if (is_admin() || (function_exists('ecolitio_is_public_shopper') && !ecolitio_is_public_shopper())) {
        return;
    }
    ?>
    <style id="ecolitio-public-selects-css">
/**
 * EcoLitio Public Custom Select Dropdowns (Global Storefront)
 *
 * Replaces harsh OS/browser native <select> popups (Windows baby-blue highlights,
 * square borders) with a cohesive, accessible dark studio dropdown matching
 * EcoLitio's minimalist palette (#0D0F14, #0E1117, #262C3A, #B6E925).
 *
 * Works across PDP variations, Product Add-Ons, Shop sorting, and Cart/Account
 * selects while keeping native <select> elements 100% synced for WooCommerce.
 *
 * @package Ecolitio
 * @since   1.3.3
 */

.eco-cselect {
    position: relative !important;
    display: block !important;
    width: 100% !important;
    font-family: "Poppins", sans-serif !important;
    box-sizing: border-box !important;
}

.eco-cselect.is-open {
    z-index: 950 !important;
}

/* Keep native <select> in DOM for WooCommerce & form submission without visible OS chrome */
.eco-cselect > select.eco-cselect__native {
    position: absolute !important;
    inset: 0 !important;
    width: 1px !important;
    height: 1px !important;
    min-height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    border: 0 !important;
    opacity: 0 !important;
    pointer-events: none !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
}

/* Trigger Button */
.eco-cselect__trigger {
    width: 100% !important;
    min-height: 46px !important;
    padding: 10px 14px !important;
    margin: 0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 10px !important;
    background-color: #0D0F14 !important;
    border: 1px solid #262C3A !important;
    border-radius: 9px !important;
    color: #FFFFFF !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14.5px !important;
    font-weight: 400 !important;
    line-height: 1.35 !important;
    text-align: left !important;
    cursor: pointer !important;
    box-shadow: none !important;
    box-sizing: border-box !important;
    transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease !important;
}

.eco-cselect__trigger:hover {
    border-color: #3B4458 !important;
    background-color: #11141C !important;
}

.eco-cselect.is-open .eco-cselect__trigger,
.eco-cselect__trigger:focus-visible {
    border-color: #B6E925 !important;
    background-color: #11141C !important;
    box-shadow: 0 0 0 2px rgba(182, 233, 37, 0.14) !important;
    outline: none !important;
}

.eco-cselect__value {
    display: inline-flex !important;
    align-items: center !important;
    gap: 9px !important;
    min-width: 0 !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
}

.eco-cselect__value.is-placeholder {
    color: #8B93A1 !important;
}

.eco-cselect__chevron {
    width: 15px !important;
    height: 15px !important;
    color: #B6E925 !important;
    flex-shrink: 0 !important;
    transition: transform 0.18s ease !important;
}

.eco-cselect.is-open .eco-cselect__chevron {
    transform: rotate(180deg) !important;
}

/* Dropdown Panel */
.eco-cselect__menu {
    position: absolute !important;
    top: calc(100% + 6px) !important;
    left: 0 !important;
    right: 0 !important;
    z-index: 9999 !important;
    margin: 0 !important;
    padding: 6px !important;
    list-style: none !important;
    background-color: #0E1117 !important;
    border: 1px solid #283040 !important;
    border-radius: 10px !important;
    box-shadow: 0 16px 38px rgba(0, 0, 0, 0.65) !important;
    max-height: 260px !important;
    overflow-y: auto !important;
    box-sizing: border-box !important;
    scrollbar-width: thin;
    scrollbar-color: #2B3344 transparent;
}

.eco-cselect.is-dropup .eco-cselect__menu {
    top: auto !important;
    bottom: calc(100% + 6px) !important;
}

.eco-cselect__menu[hidden] {
    display: none !important;
}

.eco-cselect__menu::-webkit-scrollbar {
    width: 6px;
}

.eco-cselect__menu::-webkit-scrollbar-track {
    background: transparent;
}

.eco-cselect__menu::-webkit-scrollbar-thumb {
    background-color: #2B3344;
    border-radius: 999px;
}

/* Option Items */
.eco-cselect__option {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 10px !important;
    padding: 10px 12px !important;
    margin: 0 !important;
    border-radius: 7px !important;
    font-family: "Poppins", sans-serif !important;
    font-size: 14px !important;
    font-weight: 400 !important;
    line-height: 1.35 !important;
    color: #E5E7EB !important;
    cursor: pointer !important;
    user-select: none !important;
    transition: background-color 0.14s ease, color 0.14s ease !important;
}

.eco-cselect__option-main {
    display: inline-flex !important;
    align-items: center !important;
    gap: 9px !important;
    min-width: 0 !important;
}

.eco-cselect__option.is-placeholder {
    color: #7B8494 !important;
}

.eco-cselect__option:hover:not(.is-disabled),
.eco-cselect__option.is-focused:not(.is-disabled) {
    background-color: #171C27 !important;
    color: #FFFFFF !important;
}

.eco-cselect__option.is-selected {
    background-color: rgba(182, 233, 37, 0.12) !important;
    color: #B6E925 !important;
    font-weight: 500 !important;
}

.eco-cselect__option.is-selected.is-placeholder {
    background-color: #151923 !important;
    color: #9CA3AF !important;
    font-weight: 400 !important;
}

.eco-cselect__option.is-disabled {
    opacity: 0.36 !important;
    cursor: not-allowed !important;
    pointer-events: none !important;
}

.eco-cselect__check {
    width: 15px !important;
    height: 15px !important;
    color: #B6E925 !important;
    flex-shrink: 0 !important;
    opacity: 0 !important;
}

.eco-cselect__option.is-selected:not(.is-placeholder) .eco-cselect__check {
    opacity: 1 !important;
}

/* Subtle color indicator dot when selecting color attributes (Negro, Rojo, etc.) */
.eco-cselect__swatch {
    width: 11px !important;
    height: 11px !important;
    border-radius: 50% !important;
    border: 1px solid rgba(255, 255, 255, 0.28) !important;
    flex-shrink: 0 !important;
    display: inline-block !important;
}

/* Compact variant (e.g. /tienda/ sorting bar) */
.eco-cselect.is-compact {
    display: inline-block !important;
    width: auto !important;
    min-width: 218px !important;
}

.eco-cselect.is-compact .eco-cselect__trigger {
    min-height: 40px !important;
    padding: 8px 13px !important;
    font-size: 13.5px !important;
}

.eco-cselect.is-compact .eco-cselect__option {
    padding: 8px 11px !important;
    font-size: 13.5px !important;
}

/* Prevent parent containers from clipping open dropdown menus on PDP variations */
body.ecolitio-theme .variations,
body.ecolitio-theme .variations td.value,
body.ecolitio-theme .wc-pao-addons-container .wc-pao-addon-wrap {
    overflow: visible !important;
}

/* Clean "Limpiar" (reset variations) link alignment */
body.ecolitio-theme .variations a.reset_variations {
    display: inline-block !important;
    margin-top: 8px !important;
    font-size: 12.5px !important;
    color: #8B93A1 !important;
    text-decoration: none !important;
}

body.ecolitio-theme .variations a.reset_variations:hover {
    color: #B6E925 !important;
    text-decoration: underline !important;
}
    </style>
    <?php
}, 1038);

add_action('wp_footer', function () {
    if (is_admin() || (function_exists('ecolitio_is_public_shopper') && !ecolitio_is_public_shopper())) {
        return;
    }
    ?>
    <script id="ecolitio-public-selects-js">
/**
 * EcoLitio Public Custom Select Dropdowns (Global Storefront)
 *
 * Progressively enhances native <select> elements across the public storefront
 * into accessible dark studio dropdowns synced two-way with WooCommerce
 * (`variations_form`, `wc-pao-addons`, `/tienda/` sort, shipping calculator).
 *
 * @package Ecolitio
 * @since   1.3.3
 */
(function () {
    'use strict';

    var COLOR_MAP = {
        negro: '#16181D',
        black: '#16181D',
        rojo: '#DC2626',
        red: '#DC2626',
        azul: '#2563EB',
        blue: '#2563EB',
        verde: '#22C55E',
        green: '#22C55E',
        blanco: '#F3F4F6',
        white: '#F3F4F6',
        amarillo: '#EAB308',
        yellow: '#EAB308',
        gris: '#6B7280',
        gray: '#6B7280',
        naranja: '#F97316',
        orange: '#F97316'
    };

    var instances = [];

    function shouldEnhance(select) {
        if (!select || select.dataset.ecoSelectBound === '1') return false;
        if (select.multiple || (select.size && select.size > 1)) return false;
        if (select.classList.contains('select2-hidden-accessible')) return false;
        if (select.hasAttribute('data-eco-native-select')) return false;
        // Skip hidden selects inside custom configurator forms that replace WooCommerce UI
        if (select.closest('#sabway-battery-form')) return false;
        if (document.body.classList.contains('eco-std-battery-pdp') && select.closest('form.variations_form.cart, form.cart')) return false;
        return true;
    }

    function isColorSelect(select) {
        var key = ((select.name || '') + ' ' + (select.id || '')).toLowerCase();
        return key.indexOf('color') !== -1;
    }

    function resolveSwatchColor(text) {
        if (!text) return null;
        var norm = text.trim().toLowerCase().split(/[\s,/(-]/)[0];
        return COLOR_MAP[norm] || null;
    }

    function closeAll(exceptInst) {
        instances.forEach(function (inst) {
            if (inst !== exceptInst && inst.isOpen) {
                inst.close(false);
            }
        });
    }

    function createSelectInstance(select) {
        select.dataset.ecoSelectBound = '1';

        var wrapper = document.createElement('div');
        wrapper.className = 'eco-cselect';
        if (select.classList.contains('eco-tienda-sort-select') || select.classList.contains('orderby')) {
            wrapper.classList.add('is-compact');
        }

        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.classList.add('eco-cselect__native');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');

        var listId = 'eco-cselect-list-' + Math.random().toString(36).slice(2, 9);

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'eco-cselect__trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', listId);

        var valueSpan = document.createElement('span');
        valueSpan.className = 'eco-cselect__value';
        trigger.appendChild(valueSpan);

        var chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('class', 'eco-cselect__chevron');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2.2');
        chevron.setAttribute('stroke-linecap', 'round');
        chevron.setAttribute('stroke-linejoin', 'round');
        chevron.setAttribute('aria-hidden', 'true');
        var poly = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
        poly.setAttribute('points', '6 9 12 15 18 9');
        chevron.appendChild(poly);
        trigger.appendChild(chevron);

        var menu = document.createElement('ul');
        menu.id = listId;
        menu.className = 'eco-cselect__menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        wrapper.appendChild(trigger);
        wrapper.appendChild(menu);

        var useColorSwatches = isColorSelect(select);
        var focusedIdx = -1;

        var inst = {
            select: select,
            wrapper: wrapper,
            trigger: trigger,
            menu: menu,
            isOpen: false,
            open: open,
            close: close,
            sync: sync
        };

        function buildOptionContent(text, isPlaceholder) {
            var frag = document.createDocumentFragment();
            if (useColorSwatches && !isPlaceholder) {
                var hex = resolveSwatchColor(text);
                if (hex) {
                    var dot = document.createElement('span');
                    dot.className = 'eco-cselect__swatch';
                    dot.style.backgroundColor = hex;
                    frag.appendChild(dot);
                }
            }
            var txt = document.createElement('span');
            txt.textContent = text;
            frag.appendChild(txt);
            return frag;
        }

        function sync() {
            var opts = Array.prototype.slice.call(select.options);
            var selectedOpt = select.options[select.selectedIndex] || opts[0];

            // Sync trigger display
            valueSpan.innerHTML = '';
            if (selectedOpt) {
                var isPh = selectedOpt.value === '';
                valueSpan.classList.toggle('is-placeholder', isPh);
                valueSpan.appendChild(buildOptionContent(selectedOpt.textContent.trim(), isPh));
            }
            trigger.disabled = !!select.disabled;

            // Rebuild listbox options
            menu.innerHTML = '';
            opts.forEach(function (opt, idx) {
                var li = document.createElement('li');
                var isPh = opt.value === '';
                var isSel = idx === select.selectedIndex;

                li.className = 'eco-cselect__option';
                if (isPh) li.classList.add('is-placeholder');
                if (isSel) li.classList.add('is-selected');
                if (opt.disabled) li.classList.add('is-disabled');

                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', isSel ? 'true' : 'false');
                li.dataset.index = String(idx);

                var main = document.createElement('span');
                main.className = 'eco-cselect__option-main';
                main.appendChild(buildOptionContent(opt.textContent.trim(), isPh));
                li.appendChild(main);

                var chk = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                chk.setAttribute('class', 'eco-cselect__check');
                chk.setAttribute('viewBox', '0 0 24 24');
                chk.setAttribute('fill', 'none');
                chk.setAttribute('stroke', 'currentColor');
                chk.setAttribute('stroke-width', '2.5');
                chk.setAttribute('stroke-linecap', 'round');
                chk.setAttribute('stroke-linejoin', 'round');
                chk.setAttribute('aria-hidden', 'true');
                var p = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
                p.setAttribute('points', '20 6 9 17 4 12');
                chk.appendChild(p);
                li.appendChild(chk);

                li.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (opt.disabled) return;
                    selectOption(idx);
                });

                menu.appendChild(li);
            });
        }

        function selectOption(idx) {
            var opt = select.options[idx];
            if (!opt || opt.disabled) return;

            var changed = select.selectedIndex !== idx;
            select.selectedIndex = idx;
            select.value = opt.value;

            sync();
            close(true);

            if (changed) {
                select.dispatchEvent(new Event('change', { bubbles: true }));
                if (window.jQuery) {
                    window.jQuery(select).trigger('change');
                }
            }
        }

        function setFocused(idx) {
            var items = menu.querySelectorAll('.eco-cselect__option');
            items.forEach(function (el) {
                el.classList.remove('is-focused');
            });
            if (idx >= 0 && idx < items.length) {
                focusedIdx = idx;
                items[idx].classList.add('is-focused');
                items[idx].scrollIntoView({ block: 'nearest' });
            }
        }

        function open() {
            if (select.disabled) return;
            closeAll(inst);
            sync();

            // Auto-flip upward if insufficient space below
            var rect = trigger.getBoundingClientRect();
            var spaceBelow = window.innerHeight - rect.bottom;
            wrapper.classList.toggle('is-dropup', spaceBelow < 220 && rect.top > 240);

            inst.isOpen = true;
            wrapper.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            menu.hidden = false;
            setFocused(select.selectedIndex >= 0 ? select.selectedIndex : 0);
        }

        function close(returnFocus) {
            inst.isOpen = false;
            wrapper.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            menu.hidden = true;
            focusedIdx = -1;
            if (returnFocus) {
                trigger.focus();
            }
        }

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (inst.isOpen) {
                close(false);
            } else {
                open();
            }
        });

        trigger.addEventListener('keydown', function (e) {
            var optsCount = select.options.length;
            if (!optsCount) return;

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!inst.isOpen) {
                    open();
                    return;
                }
                var dir = e.key === 'ArrowDown' ? 1 : -1;
                var next = focusedIdx;
                for (var tries = 0; tries < optsCount; tries++) {
                    next = (next + dir + optsCount) % optsCount;
                    if (!select.options[next].disabled) {
                        setFocused(next);
                        break;
                    }
                }
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (!inst.isOpen) {
                    open();
                } else if (focusedIdx >= 0) {
                    selectOption(focusedIdx);
                }
            } else if (e.key === 'Escape' && inst.isOpen) {
                e.preventDefault();
                close(true);
            } else if (e.key === 'Tab' && inst.isOpen) {
                close(false);
            }
        });

        // Two-way sync when WooCommerce or another script updates the native <select>
        select.addEventListener('change', sync);

        var mo = new MutationObserver(function () {
            sync();
        });
        mo.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        sync();
        instances.push(inst);
    }

    function scanSelects(root) {
        var scope = root || document;
        scope.querySelectorAll('select').forEach(function (sel) {
            if (shouldEnhance(sel)) {
                createSelectInstance(sel);
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.eco-cselect')) {
            closeAll(null);
        }
    });

    function boot() {
        scanSelects(document);

        if (window.jQuery) {
            window.jQuery(document.body).on(
                'woocommerce_update_variation_values reset_data updated_wc_div updated_cart_totals updated_checkout',
                function () {
                    scanSelects(document);
                    instances.forEach(function (inst) {
                        inst.sync();
                    });
                }
            );
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
    </script>
    <?php
}, 1038);
/* ECOLITIO_PUBLIC_SELECTS_END */

/* ECOLITIO_TDP_B2B_API_START */
/**
 * EcoLitio B2B Manufacturing API — Taller del Patinete Integration
 *
 * REST Namespace: /wp-json/ecolitio-b2b/v1
 *   - GET    /catalogo-opciones          -> Valid voltages, capacities, cable types, backpack & connectors
 *   - POST   /pedidos-bateria            -> Create custom/standard battery manufacturing order (JSON, Form, Multipart, XML)
 *   - GET    /pedidos-bateria            -> List Taller del Patinete orders & live production status (filters: estado/status, actualizado_desde, per_page <= 100)
 *   - GET    /pedidos-bateria/{id_o_ref} -> Retrieve order by EcoLitio ID or external Taller del Patinete reference (includes `envio`)
 *   - DELETE /pedidos-bateria/{id_o_ref} -> Cancel order while in `on-hold` ("En espera"); returns 409 Conflict if already in manufacturing/shipped
 *
 * Includes:
 *   - Secure HMAC-SHA256 API Key credential system (`X-API-Key` / `Authorization: Bearer` / Basic Auth)
 *   - Custom WooCommerce order status `wc-shipped` ("Enviado") + HPOS/CPT Shipping Tracking Metabox
 *   - Instant signed outbound webhooks (`X-EcoLitio-Firma: sha256=...`) on status/shipping updates with 2/5/15/60m retries
 *   - WP-Admin management screen (`WooCommerce -> API Taller Patinete`) for keys, webhook settings & delivery logs
 *   - Automatic wholesale product/variation & add-on pricing against Taller del Patinete's B2B catalog
 *   - Idempotency protection via `referencia_externa` so retried requests never duplicate orders
 *
 * @package Ecolitio
 * @since   1.5.0
 */

define('ECOLITIO_TDP_API_NAMESPACE', 'ecolitio-b2b/v1');
define('ECOLITIO_TDP_KEYS_OPTION', 'ecolitio_tdp_api_keys_v1');
define('ECOLITIO_TDP_WEBHOOK_OPTION', 'ecolitio_tdp_webhook_config_v1');
define('ECOLITIO_TDP_WEBHOOK_LOGS_OPTION', 'ecolitio_tdp_webhook_logs_v1');
define('ECOLITIO_TDP_WEBHOOK_RETRY_HOOK', 'ecolitio_tdp_retry_webhook_event');

/**
 * Map of Taller del Patinete dedicated B2B WooCommerce Product IDs by nominal voltage.
 *
 * @return array<string, int>
 */
function ecolitio_tdp_get_voltage_product_map()
{
    return array(
        '12V' => 4200,
        '24V' => 3919,
        '36V' => 3931,
        '48V' => 3941,
        '52V' => 2758,
        '60V' => 3843,
        '72V' => 4846,
    );
}

/**
 * Resolve the primary WordPress User ID for Taller del Patinete B2B orders.
 *
 * @param int $preferred_id Optional preferred user ID stored on the API key.
 * @return int
 */
function ecolitio_tdp_resolve_b2b_user_id($preferred_id = 0)
{
    if ($preferred_id > 0 && get_userdata($preferred_id)) {
        return (int) $preferred_id;
    }

    // Prefer User ID 7 (TallerPatineteAdmin) if present with taller_del_patinete role
    $u7 = get_userdata(7);
    if ($u7 && in_array('taller_del_patinete', (array) $u7->roles, true)) {
        return 7;
    }

    $users = get_users(array(
        'role'    => 'taller_del_patinete',
        'orderby' => 'ID',
        'order'   => 'ASC',
        'number'  => 1,
        'fields'  => 'ID',
    ));

    if (!empty($users)) {
        return (int) $users[0];
    }

    return 0;
}

// =============================================================================
// 1. API KEY CREDENTIAL MANAGEMENT (HMAC-SHA256)
// =============================================================================

/**
 * Compute HMAC-SHA256 hash of a raw API token.
 *
 * @param string $raw_token Plaintext token.
 * @return string
 */
function ecolitio_tdp_hash_token($raw_token)
{
    return hash_hmac('sha256', trim((string) $raw_token), wp_salt('auth'));
}

/**
 * Retrieve all stored Taller del Patinete API key metadata records.
 *
 * @return array<int, array<string, mixed>>
 */
function ecolitio_tdp_get_api_keys()
{
    $keys = get_option(ECOLITIO_TDP_KEYS_OPTION, array());
    return is_array($keys) ? array_values($keys) : array();
}

/**
 * Generate and store a new API key for Taller del Patinete (general or per worker).
 *
 * @param string $label   Descriptive name (e.g. "Credencial General - Taller del Patinete").
 * @param int    $user_id Optional B2B user ID to link orders to.
 * @return array{plain_key: string, record: array<string, mixed>}
 */
function ecolitio_tdp_create_api_key($label, $user_id = 0)
{
    $clean_label = sanitize_text_field($label);
    if ($clean_label === '') {
        $clean_label = 'Taller del Patinete - General';
    }

    $resolved_uid = ecolitio_tdp_resolve_b2b_user_id($user_id);
    $plain_key    = 'eco_tdp_' . bin2hex(random_bytes(20));
    $key_id       = 'tdpk_' . substr(bin2hex(random_bytes(6)), 0, 10);

    $record = array(
        'id'           => $key_id,
        'label'        => $clean_label,
        'prefix'       => substr($plain_key, 0, 14) . '...',
        'token_hash'   => ecolitio_tdp_hash_token($plain_key),
        'user_id'      => $resolved_uid,
        'active'       => true,
        'created_at'   => current_time('mysql'),
        'last_used_at' => '',
        'last_ip'      => '',
        'orders_count' => 0,
    );

    $keys   = ecolitio_tdp_get_api_keys();
    $keys[] = $record;
    update_option(ECOLITIO_TDP_KEYS_OPTION, $keys, false);

    return array(
        'plain_key' => $plain_key,
        'record'    => $record,
    );
}

/**
 * Extract raw API token from HTTP headers (X-API-Key, Bearer, Basic) or HTTPS body/query fallback.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return string
 */
function ecolitio_tdp_extract_token_from_request($request)
{
    $x_key = $request->get_header('x_api_key');
    if (!empty($x_key)) {
        return trim((string) $x_key);
    }

    $auth = $request->get_header('authorization');
    if (!empty($auth)) {
        if ( stripos($auth, 'Bearer ') === 0 ) {
            return trim(substr($auth, 7));
        }
        if ( stripos($auth, 'Basic ') === 0 ) {
            $decoded = base64_decode(trim(substr($auth, 6)), true);
            if (is_string($decoded) && $decoded !== '') {
                $parts = explode(':', $decoded, 2);
                if (!empty($parts[0]) && strpos($parts[0], 'eco_tdp_') === 0) {
                    return trim($parts[0]);
                }
                if (!empty($parts[1]) && strpos($parts[1], 'eco_tdp_') === 0) {
                    return trim($parts[1]);
                }
            }
        }
    }

    // Fallback for simple webhook/form tools over HTTPS
    if (is_ssl()) {
        $param_key = $request->get_param('api_key');
        if (is_string($param_key) && $param_key !== '') {
            return trim($param_key);
        }
    }

    return '';
}

/**
 * REST Permission Callback: Validate API credential & enforce rate limit.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return bool|WP_Error
 */
function ecolitio_tdp_permission_check($request)
{
    $raw_token = ecolitio_tdp_extract_token_from_request($request);
    if ($raw_token === '') {
        return new WP_Error(
            'missing_api_key',
            'Credencial requerida. Envía la cabecera X-API-Key o Authorization: Bearer <tu_credencial>.',
            array('status' => 401)
        );
    }

    $candidate_hash = ecolitio_tdp_hash_token($raw_token);
    $keys           = ecolitio_tdp_get_api_keys();
    $matched_index  = -1;

    foreach ($keys as $idx => $rec) {
        if (!empty($rec['token_hash']) && hash_equals((string) $rec['token_hash'], $candidate_hash)) {
            if (empty($rec['active'])) {
                return new WP_Error(
                    'revoked_api_key',
                    'Esta credencial ha sido desactivada en EcoLitio. Solicita una clave activa al administrador.',
                    array('status' => 403)
                );
            }
            $matched_index = $idx;
            break;
        }
    }

    if ($matched_index < 0) {
        return new WP_Error(
            'invalid_api_key',
            'Credencial API no válida.',
            array('status' => 401)
        );
    }

    // Per-key rate limit (120 req / 60s)
    $key_id    = $keys[$matched_index]['id'];
    $rl_key    = 'eco_tdp_rl_' . md5($key_id);
    $req_count = (int) get_transient($rl_key);
    if ($req_count >= 120) {
        return new WP_Error(
            'rate_limit_exceeded',
            'Demasiadas peticiones por minuto. Espera unos segundos antes de reintentar.',
            array('status' => 429)
        );
    }
    set_transient($rl_key, $req_count + 1, 60);

    // Update usage telemetry lightly
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $keys[$matched_index]['last_used_at'] = current_time('mysql');
    $keys[$matched_index]['last_ip']      = $ip;
    update_option(ECOLITIO_TDP_KEYS_OPTION, $keys, false);

    $GLOBALS['ecolitio_tdp_active_key'] = $keys[$matched_index];
    return true;
}

/**
 * Increment order count on the authenticated API key record.
 *
 * @param string $key_id Key record ID.
 */
function ecolitio_tdp_increment_key_order_count($key_id)
{
    if (!$key_id) {
        return;
    }
    $keys = ecolitio_tdp_get_api_keys();
    foreach ($keys as $idx => $rec) {
        if (isset($rec['id']) && $rec['id'] === $key_id) {
            $keys[$idx]['orders_count'] = ((int) ($rec['orders_count'] ?? 0)) + 1;
            update_option(ECOLITIO_TDP_KEYS_OPTION, $keys, false);
            break;
        }
    }
}

// =============================================================================
// 2. MULTI-FORMAT PAYLOAD PARSER & BATTERY NORMALIZER
// =============================================================================

/**
 * Parse incoming payload from JSON, raw body JSON, URL-encoded form, multipart form, or simple XML.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return array<string, mixed>
 */
function ecolitio_tdp_parse_universal_payload($request)
{
    $data = array();

    // 1. Standard query & form params
    $body_params = $request->get_body_params();
    if (is_array($body_params) && !empty($body_params)) {
        $data = array_merge($data, $body_params);
    }

    // 2. JSON params (when Content-Type: application/json)
    $json_params = $request->get_json_params();
    if (is_array($json_params) && !empty($json_params)) {
        $data = array_merge($data, $json_params);
    }

    // 3. Fallback raw body parser (JSON without Content-Type header, XML, or URL-encoded string)
    $raw_body = trim((string) $request->get_body());
    if ($raw_body !== '' && empty($json_params) && empty($body_params)) {
        if ($raw_body[0] === '{' || $raw_body[0] === '[') {
            $decoded = json_decode($raw_body, true);
            if (is_array($decoded)) {
                $data = isset($decoded[0]) ? array('items' => $decoded) : $decoded;
            }
        } elseif ($raw_body[0] === '<' && function_exists('simplexml_load_string')) {
            $prev = libxml_use_internal_errors(true);
            $xml  = simplexml_load_string($raw_body, 'SimpleXMLElement', LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            if ($xml !== false) {
                $xml_arr = json_decode(wp_json_encode($xml), true);
                if (is_array($xml_arr)) {
                    $data = $xml_arr;
                }
            }
        } else {
            $parsed_str = array();
            wp_parse_str($raw_body, $parsed_str);
            if (is_array($parsed_str) && !empty($parsed_str)) {
                $data = $parsed_str;
            }
        }
    }

    // If 'payload' or 'data' wrapper string was sent inside form-data, unpack it cleanly
    foreach (array('payload', 'data', 'json') as $wrap_key) {
        if (isset($data[$wrap_key]) && is_string($data[$wrap_key])) {
            $unpacked = json_decode(wp_unslash($data[$wrap_key]), true);
            if (is_array($unpacked)) {
                unset($data[$wrap_key]);
                $data = array_merge($unpacked, $data);
            }
        }
    }

    return $data;
}

/**
 * Helper: Return first non-empty value from an array given candidate keys.
 *
 * @param array<string, mixed> $src  Source associative array.
 * @param array<int, string>   $keys Candidate field aliases.
 * @param mixed                $default Default value if none present.
 * @return mixed
 */
function ecolitio_tdp_pick($src, $keys, $default = null)
{
    foreach ($keys as $k) {
        if (array_key_exists($k, $src) && $src[$k] !== '' && $src[$k] !== null) {
            return $src[$k];
        }
    }
    return $default;
}

/**
 * Normalize country input ("España" / "Spain" / "es") to ISO-2 code.
 *
 * @param string $raw_country Raw country value.
 * @return string
 */
function ecolitio_tdp_normalize_country($raw_country)
{
    $c = trim((string) $raw_country);
    if ($c === '') {
        return 'ES';
    }
    $norm = strtoupper(remove_accents($c));
    $map  = array(
        'ES' => 'ES', 'ESP' => 'ES', 'ESPANA' => 'ES', 'SPAIN' => 'ES',
        'PT' => 'PT', 'PRT' => 'PT', 'PORTUGAL' => 'PT',
        'AD' => 'AD', 'AND' => 'AD', 'ANDORRA' => 'AD',
        'FR' => 'FR', 'FRA' => 'FR', 'FRANCIA' => 'FR', 'FRANCE' => 'FR',
        'IT' => 'IT', 'ITA' => 'IT', 'ITALIA' => 'IT', 'ITALY' => 'IT',
        'DE' => 'DE', 'DEU' => 'DE', 'ALEMANIA' => 'DE', 'GERMANY' => 'DE',
    );
    if (isset($map[$norm])) {
        return $map[$norm];
    }
    if (preg_match('/^[A-Z]{2}$/', $norm)) {
        return $norm;
    }
    return sanitize_text_field($c);
}

/**
 * Resolve WooCommerce state/province code (e.g. "Madrid" -> "M", or CP "41001" -> "SE")
 * so GLS / WooCommerce shipping labels always show the exact official province.
 */
function ecolitio_tdp_resolve_wc_state($raw_state, $postcode = '', $country = 'ES')
{
    $s         = trim((string) $raw_state);
    $wc_states = (function_exists('WC') && WC()->countries) ? WC()->countries->get_states($country) : array();

    if ($s !== '' && is_array($wc_states) && !empty($wc_states)) {
        $up = strtoupper($s);
        if (isset($wc_states[$up])) {
            return $up;
        }
        $clean = strtolower(trim(preg_replace('/[^a-z0-9\s\/]+/i', ' ', remove_accents($s))));
        $clean = preg_replace('/\s+/', ' ', $clean);

        if ($country === 'ES') {
            $es_aliases = array(
                'la coruna' => 'C', 'a coruna' => 'C', 'coruna' => 'C',
                'orense' => 'OR', 'ourense' => 'OR',
                'gerona' => 'GI', 'girona' => 'GI',
                'lerida' => 'L', 'lleida' => 'L',
                'vizcaya' => 'BI', 'bizkaia' => 'BI',
                'guipuzcoa' => 'SS', 'gipuzkoa' => 'SS',
                'alava' => 'VI', 'araba' => 'VI', 'araba/alava' => 'VI',
                'baleares' => 'PM', 'islas baleares' => 'PM', 'illes balears' => 'PM', 'balears' => 'PM', 'mallorca' => 'PM', 'menorca' => 'PM', 'ibiza' => 'PM', 'eivissa' => 'PM',
                'las palmas' => 'GC', 'gran canaria' => 'GC',
                'santa cruz de tenerife' => 'TF', 'tenerife' => 'TF',
                'castellon' => 'CS', 'castello' => 'CS',
                'alicante' => 'A', 'alacant' => 'A',
                'valencia' => 'V',
                'navarra' => 'NA', 'nafarroa' => 'NA',
                'la rioja' => 'LO', 'rioja' => 'LO',
                'asturias' => 'O', 'principado de asturias' => 'O',
                'cantabria' => 'S',
                'murcia' => 'MU', 'region de murcia' => 'MU',
                'comunidad de madrid' => 'M', 'madrid' => 'M',
            );
            if (isset($es_aliases[$clean])) {
                return $es_aliases[$clean];
            }
        }

        foreach ($wc_states as $code => $label) {
            $norm_lbl = strtolower(trim(preg_replace('/[^a-z0-9\s\/]+/i', ' ', remove_accents(wp_strip_all_tags((string) $label)))));
            $norm_lbl = preg_replace('/\s+/', ' ', $norm_lbl);
            if ($norm_lbl === $clean) {
                return (string) $code;
            }
        }
    }

    if ($country === 'ES') {
        $cp_digits = preg_replace('/\D+/', '', (string) $postcode);
        if (strlen($cp_digits) === 5) {
            $prefix = substr($cp_digits, 0, 2);
            $cp_map = array(
                '01' => 'VI', '02' => 'AB', '03' => 'A',  '04' => 'AL', '05' => 'AV',
                '06' => 'BA', '07' => 'PM', '08' => 'B',  '09' => 'BU', '10' => 'CC',
                '11' => 'CA', '12' => 'CS', '13' => 'CR', '14' => 'CO', '15' => 'C',
                '16' => 'CU', '17' => 'GI', '18' => 'GR', '19' => 'GU', '20' => 'SS',
                '21' => 'H',  '22' => 'HU', '23' => 'J',  '24' => 'LE', '25' => 'L',
                '26' => 'LO', '27' => 'LU', '28' => 'M',  '29' => 'MA', '30' => 'MU',
                '31' => 'NA', '32' => 'OR', '33' => 'O',  '34' => 'P',  '35' => 'GC',
                '36' => 'PO', '37' => 'SA', '38' => 'TF', '39' => 'S',  '40' => 'SG',
                '41' => 'SE', '42' => 'SO', '43' => 'T',  '44' => 'TE', '45' => 'TO',
                '46' => 'V',  '47' => 'VA', '48' => 'BI', '49' => 'ZA', '50' => 'Z',
                '51' => 'CE', '52' => 'ML',
            );
            if (isset($cp_map[$prefix])) {
                return $cp_map[$prefix];
            }
        }
    }

    return sanitize_text_field($s);
}

/**
 * Build clean default B2B billing array for Taller del Patinete (Customer 7).
 */
function ecolitio_tdp_get_default_b2b_billing($b2b_user_id)
{
    $u_obj = $b2b_user_id ? get_userdata($b2b_user_id) : null;
    $city  = ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_city', true) : '') ?: 'Tarragona';
    $city  = trim(preg_replace('/,\s*Espa(?:ñ|n)a$/iu', '', (string) $city)) ?: 'Tarragona';
    $cp    = ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_postcode', true) : '') ?: '43006';
    $state = ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_state', true) : '') ?: 'T';
    if (strpos(trim((string) $cp), '43') === 0 && strtoupper(trim((string) $state)) === 'B') {
        $state = 'T';
    }

    return array(
        'first_name' => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_first_name', true) : '') ?: 'Raul',
        'last_name'  => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_last_name', true) : '') ?: 'Gaya Molina',
        'company'    => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_company', true) : '') ?: 'Taller del Patinete',
        'email'      => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_email', true) : '') ?: ($u_obj ? $u_obj->user_email : 'Tallerdelpatinete@gmail.com'),
        'phone'      => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_phone', true) : '') ?: '679190653',
        'address_1'  => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_address_1', true) : '') ?: 'Camí Vell de Salou, 2',
        'address_2'  => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_address_2', true) : '') ?: 'Nave 4B GAMO',
        'city'       => $city,
        'state'      => $state,
        'postcode'   => $cp,
        'country'    => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_country', true) : '') ?: 'ES',
    );
}

/**
 * Extract optional end-customer shipping address from API payload.
 * Supports Spanish and WooCommerce keys under nested objects (`cliente`, `datos_envio`,
 * `envio_cliente`, `direccion_envio`, `shipping`, `destinatario`, `datos_cliente`, `envio`, `customer`)
 * or flat root keys (`cliente_*`, `envio_*`, `shipping_*`).
 * When absent or empty, cleanly falls back to Taller del Patinete default B2B address.
 * When present, validates essential delivery fields (`nombre`, `direccion`, `codigo_postal`, `ciudad`)
 * and normalizes Spanish WooCommerce province codes (`Madrid` -> `M`, CP `41001` -> `SE`).
 */
function ecolitio_tdp_resolve_shipping_override($payload, $default_billing)
{
    $default_shipping = $default_billing;
    unset($default_shipping['email']);

    // Allow explicit opt-out ("tipo_envio": "taller" or "al_cliente": false)
    $tipo_envio = strtolower(trim((string) ecolitio_tdp_pick($payload, array('tipo_envio', 'destino_envio', 'shipping_target'), '')));
    $al_cliente_raw = ecolitio_tdp_pick($payload, array('al_cliente', 'enviar_al_cliente', 'envio_directo'), null);
    if (
        in_array($tipo_envio, array('taller', 'taller_del_patinete', 'defecto', 'default'), true)
        || (!is_array($al_cliente_raw) && ($al_cliente_raw === false || in_array(strtolower(trim((string) $al_cliente_raw)), array('false', '0', 'no', 'off', 'taller'), true)))
    ) {
        return array(
            'target'         => 'taller',
            'valid'          => true,
            'errors'         => array(),
            'address'        => $default_shipping,
            'email'          => '',
            'shipping_notes' => '',
        );
    }

    $forced_direct = (
        in_array($tipo_envio, array('cliente', 'cliente_final', 'directo'), true)
        || (!is_array($al_cliente_raw) && ($al_cliente_raw === true || in_array(strtolower(trim((string) $al_cliente_raw)), array('true', '1', 'si', 'sí', 'yes', 'cliente'), true)))
    );

    // 1. Collect candidate object from nested aliases
    $raw_ship = null;
    foreach (array('cliente', 'datos_envio', 'datos_cliente', 'envio_cliente', 'direccion_envio', 'shipping', 'destinatario', 'customer', 'envio') as $k) {
        if (isset($payload[$k]) && is_array($payload[$k]) && !empty($payload[$k])) {
            if ($k === 'envio') {
                // Only treat `envio` as recipient address if it contains recipient/address keys (not carrier tracking)
                $is_addr = false;
                foreach (array('nombre', 'nombre_completo', 'first_name', 'direccion', 'address_1', 'codigo_postal', 'cp', 'postcode') as $ak) {
                    if (!empty($payload['envio'][$ak])) {
                        $is_addr = true;
                        break;
                    }
                }
                if (!$is_addr) {
                    continue;
                }
            }
            $raw_ship = $payload[$k];
            break;
        }
    }

    // 2. Also support flat root keys (`cliente_nombre`, `envio_direccion`, `shipping_address_1`, etc.)
    if (!is_array($raw_ship)) {
        $raw_ship = array();
    }
    $flat_map = array(
        'first_name' => array('cliente_nombre', 'cliente_nombre_completo', 'envio_nombre', 'shipping_first_name', 'destinatario_nombre'),
        'last_name'  => array('cliente_apellidos', 'envio_apellidos', 'shipping_last_name', 'destinatario_apellidos'),
        'company'    => array('cliente_empresa', 'envio_empresa', 'shipping_company'),
        'address_1'  => array('cliente_direccion', 'cliente_direccion_1', 'envio_direccion', 'envio_direccion_1', 'shipping_address_1', 'destinatario_direccion'),
        'address_2'  => array('cliente_direccion_2', 'envio_direccion_2', 'shipping_address_2', 'envio_piso', 'cliente_piso'),
        'city'       => array('cliente_ciudad', 'cliente_localidad', 'envio_ciudad', 'envio_localidad', 'shipping_city'),
        'state'      => array('cliente_provincia', 'envio_provincia', 'shipping_state'),
        'postcode'   => array('cliente_cp', 'cliente_codigo_postal', 'envio_cp', 'envio_codigo_postal', 'shipping_postcode'),
        'country'    => array('cliente_pais', 'envio_pais', 'shipping_country'),
        'phone'      => array('cliente_telefono', 'envio_telefono', 'shipping_phone', 'destinatario_telefono'),
        'email'      => array('cliente_email', 'envio_email', 'shipping_email', 'destinatario_email'),
        'notes'      => array('notas_envio', 'observaciones_envio', 'instrucciones_entrega', 'shipping_notes'),
    );
    foreach ($flat_map as $norm_k => $aliases) {
        if (!array_key_exists($norm_k, $raw_ship) || $raw_ship[$norm_k] === '' || $raw_ship[$norm_k] === null) {
            $v = ecolitio_tdp_pick($payload, $aliases, '');
            if ($v !== '' && $v !== null) {
                $raw_ship[$norm_k] = $v;
            }
        }
    }

    // 3. Read normalized fields supporting Spanish & English aliases (NEVER inherit Taller del Patinete data!)
    $first_name = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('first_name', 'nombre', 'nombre_completo', 'full_name', 'name', 'destinatario'), ''));
    $last_name  = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('last_name', 'apellidos', 'apellido'), ''));
    if ($first_name !== '' && $last_name === '' && strpos($first_name, ' ') !== false) {
        $parts      = preg_split('/\s+/', $first_name, 2);
        $first_name = trim((string) ($parts[0] ?? ''));
        $last_name  = trim((string) ($parts[1] ?? ''));
    }

    $company    = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('company', 'empresa', 'razon_social'), ''));
    $address_1  = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('address_1', 'direccion_1', 'direccion', 'address', 'calle', 'domicilio'), ''));
    $address_2  = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('address_2', 'direccion_2', 'piso', 'puerta', 'bloque', 'escalera', 'complemento'), ''));
    $city       = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('city', 'ciudad', 'localidad', 'poblacion', 'población', 'municipio'), ''));
    $raw_state  = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('state', 'provincia', 'estado'), ''));
    $postcode   = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('postcode', 'codigo_postal', 'cp', 'postal_code', 'zip'), ''));
    $country    = ecolitio_tdp_normalize_country((string) ecolitio_tdp_pick($raw_ship, array('country', 'pais', 'país'), ''));
    $state      = ecolitio_tdp_resolve_wc_state($raw_state, $postcode, $country);
    $phone      = sanitize_text_field((string) ecolitio_tdp_pick($raw_ship, array('phone', 'telefono', 'teléfono', 'tel', 'movil', 'móvil'), ''));
    $email      = sanitize_email((string) ecolitio_tdp_pick($raw_ship, array('email', 'correo', 'correo_electronico', 'mail'), ''));
    $ship_notes = sanitize_textarea_field((string) ecolitio_tdp_pick($raw_ship, array('notas', 'notas_envio', 'observaciones', 'observaciones_envio', 'notes', 'instrucciones'), ''));

    // If no customer shipping fields were provided (and direct shipping was not forced), use Taller del Patinete default
    $has_customer_data = ($first_name !== '' || $last_name !== '' || $company !== '' || $address_1 !== '' || $address_2 !== '' || $city !== '' || $raw_state !== '' || $postcode !== '' || $phone !== '' || $email !== '');
    if (!$has_customer_data && !$forced_direct) {
        return array(
            'target'         => 'taller',
            'valid'          => true,
            'errors'         => array(),
            'address'        => $default_shipping,
            'email'          => '',
            'shipping_notes' => '',
        );
    }

    // Validate mandatory delivery fields when direct customer shipping is active
    $errors = array();
    if ($first_name === '') {
        $errors[] = 'Envío directo al cliente: falta el campo obligatorio "nombre" (en "cliente" o "datos_envio").';
    }
    if ($address_1 === '') {
        $errors[] = 'Envío directo al cliente: falta el campo obligatorio "direccion" (en "cliente" o "datos_envio").';
    }
    if ($postcode === '') {
        $errors[] = 'Envío directo al cliente: falta el campo obligatorio "codigo_postal" o "cp" (en "cliente" o "datos_envio").';
    }
    if ($city === '') {
        $errors[] = 'Envío directo al cliente: falta el campo obligatorio "ciudad" (en "cliente" o "datos_envio").';
    }

    return array(
        'target'         => 'cliente',
        'valid'          => empty($errors),
        'errors'         => $errors,
        'address'        => array(
            'first_name' => $first_name,
            'last_name'  => $last_name,
            'company'    => $company,
            'address_1'  => $address_1,
            'address_2'  => $address_2,
            'city'       => $city,
            'state'      => $state,
            'postcode'   => $postcode,
            'country'    => $country,
            'phone'      => $phone,
        ),
        'email'          => $email,
        'shipping_notes' => $ship_notes,
    );
}

/**
 * Validate and normalize a single battery specification item.
 *
 * Required core fields:
 *   1. voltaje   (e.g. "36V", "48V", 48)
 *   2. amperaje  (e.g. "15Ah", "19.2Ah", 20)
 *   3. cableado  ("conmutado" | "serie" | "paralelo" | "sin_cable")
 *   4. mochila   (bool / "con_mochila" / "sin_mochila" / "2L" / "3L" / "5L")
 *
 * @param array<string, mixed> $raw   Raw item input.
 * @param int                  $index Item index for error reporting.
 * @return array{valid: bool, errors: array<int, string>, spec?: array<string, mixed>}
 */
function ecolitio_tdp_normalize_battery_item($raw, $index = 0)
{
    $errors = array();
    $prefix = $index > 0 ? sprintf('Batería #%d: ', $index + 1) : '';

    // 1. Voltaje (required)
    $raw_volt = ecolitio_tdp_pick($raw, array('voltaje', 'voltage', 'voltios', 'v'));
    $volt_num = 0.0;
    if ($raw_volt === null) {
        $errors[] = $prefix . 'El campo "voltaje" es obligatorio (ej. "36V", "48V", "52V", "60V").';
    } else {
        $v_clean = str_replace(',', '.', trim((string) $raw_volt));
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:v|volt|voltios)?$/i', $v_clean, $m)) {
            $volt_num = (float) $m[1];
        }
        if ($volt_num < 10 || $volt_num > 120) {
            $errors[] = $prefix . sprintf('Valor de "voltaje" no válido ("%s"). Indica un voltaje entre 12V y 96V.', sanitize_text_field((string) $raw_volt));
        }
    }
    $volt_label = $volt_num > 0
        ? ((floor($volt_num) == $volt_num ? (int) $volt_num : $volt_num) . 'V')
        : '';

    // 2. Amperaje / Capacidad (required)
    $raw_amp = ecolitio_tdp_pick($raw, array('amperaje', 'amperage', 'amperios', 'capacidad', 'capacidad_ah', 'ah'));
    $amp_num = 0.0;
    if ($raw_amp === null) {
        $errors[] = $prefix . 'El campo "amperaje" es obligatorio (ej. "10Ah", "15Ah", "20Ah").';
    } else {
        $a_clean = str_replace(',', '.', trim((string) $raw_amp));
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:ah|a|amp|amperios|h)?$/i', $a_clean, $m)) {
            $amp_num = (float) $m[1];
        }
        if ($amp_num <= 0 || $amp_num > 200) {
            $errors[] = $prefix . sprintf('Valor de "amperaje" no válido ("%s"). Indica los amperios entre 1Ah y 200Ah.', sanitize_text_field((string) $raw_amp));
        }
    }
    $amp_label = $amp_num > 0
        ? ((floor($amp_num) == $amp_num ? (string) (int) $amp_num : rtrim(rtrim(number_format($amp_num, 2, '.', ''), '0'), '.')) . 'Ah')
        : '';

    // 3. Cableado (required: conmutado | serie | paralelo | sin_cable)
    $raw_cable  = ecolitio_tdp_pick($raw, array('cableado', 'cable', 'tipo_cable', 'cable_type'));
    $cable_code = '';
    $cable_name = '';
    $cable_fee  = 0.0;

    if ($raw_cable === null) {
        $errors[] = $prefix . 'El campo "cableado" es obligatorio. Valores admitidos: "conmutado", "serie", "paralelo" o "sin_cable".';
    } else {
        if (is_bool($raw_cable) && $raw_cable === false) {
            $c_norm = 'sin_cable';
        } else {
            $c_norm = function_exists('mb_strtolower')
                ? mb_strtolower(trim((string) $raw_cable), 'UTF-8')
                : strtolower(trim((string) $raw_cable));
            $c_norm = str_replace(array('-', '  '), array('_', ' '), $c_norm);
        }

        if (strpos($c_norm, 'conmutado') !== false || $c_norm === 'switch') {
            $cable_code = 'conmutado';
            $cable_name = 'Cable conmutado';
            $cable_fee  = 6.50;
        } elseif (strpos($c_norm, 'serie') !== false || $c_norm === 'series') {
            $cable_code = 'serie';
            $cable_name = 'Cable en serie';
            $cable_fee  = 4.50;
        } elseif (strpos($c_norm, 'paralelo') !== false || $c_norm === 'parallel') {
            $cable_code = 'paralelo';
            $cable_name = 'Cable en paralelo';
            $cable_fee  = 5.95;
        } elseif (in_array($c_norm, array('sin_cable', 'sin cable', 'ninguno', 'no', 'false', '0', 'none', 'estandar', 'estándar', 'solo_bateria'), true)) {
            $cable_code = 'sin_cable';
            $cable_name = 'Sin cableado adicional';
            $cable_fee  = 0.00;
        } else {
            $errors[] = $prefix . sprintf(
                'Valor de "cableado" no reconocido ("%s"). Usa "conmutado", "serie", "paralelo" o "sin_cable".',
                sanitize_text_field((string) $raw_cable)
            );
        }
    }

    // 4. Mochila / Bolsa (required: boolean or "con_mochila" / "sin_mochila" / "2L" / "3L" / "5L")
    $has_bag_key = false;
    $raw_bag     = null;
    foreach (array('mochila', 'con_mochila', 'bolsa', 'with_backpack', 'backpack') as $bk) {
        if (array_key_exists($bk, $raw) && $raw[$bk] !== '' && $raw[$bk] !== null) {
            $has_bag_key = true;
            $raw_bag     = $raw[$bk];
            break;
        }
    }

    $with_bag = false;
    $bag_size = '';
    $bag_name = 'Sin mochila';
    $bag_fee  = 0.0;

    if (!$has_bag_key) {
        $errors[] = $prefix . 'El campo "mochila" es obligatorio (true / false, "con_mochila" / "sin_mochila", o tamaño "2L" / "3L" / "5L").';
    } else {
        $explicit_size = ecolitio_tdp_pick($raw, array('tamano_mochila', 'litros_mochila', 'bag_size'), '');

        if (is_bool($raw_bag)) {
            $with_bag = $raw_bag;
        } else {
            $b_norm = function_exists('mb_strtolower')
                ? mb_strtolower(trim((string) $raw_bag), 'UTF-8')
                : strtolower(trim((string) $raw_bag));

            if (in_array($b_norm, array('1', 'true', 'si', 'sí', 'yes', 'con_mochila', 'con mochila', 'con_bolsa', 'con bolsa'), true)) {
                $with_bag = true;
            } elseif (in_array($b_norm, array('0', 'false', 'no', 'none', 'ninguna', 'sin_mochila', 'sin mochila', 'sin_bolsa', 'sin bolsa'), true)) {
                $with_bag = false;
            } elseif (preg_match('/^([2345])\s*(?:l|lt|litros?)?$/i', $b_norm, $bm)) {
                $with_bag      = true;
                $explicit_size = $bm[1] . 'L';
            } else {
                $errors[] = $prefix . sprintf(
                    'Valor de "mochila" no reconocido ("%s"). Usa true, false, "con_mochila", "sin_mochila", "2L", "3L" o "5L".',
                    sanitize_text_field((string) $raw_bag)
                );
            }
        }

        if ($with_bag) {
            $sz_str = strtolower(trim((string) $explicit_size));
            if (strpos($sz_str, '2') !== false) {
                $bag_size = '2 lt';
                $bag_fee  = 7.86;
            } elseif (strpos($sz_str, '5') !== false) {
                $bag_size = '5 lt';
                $bag_fee  = 8.56;
            } elseif (strpos($sz_str, '3') !== false || strpos($sz_str, '4') !== false) {
                $bag_size = '3 lt';
                $bag_fee  = 8.33;
            } else {
                // Smart automatic bag size by capacity when only `mochila: true` is sent
                if ($amp_num <= 10) {
                    $bag_size = '2 lt';
                    $bag_fee  = 7.86;
                } elseif ($amp_num <= 20) {
                    $bag_size = '3 lt';
                    $bag_fee  = 8.33;
                } else {
                    $bag_size = '5 lt';
                    $bag_fee  = 8.56;
                }
            }
            $bag_name = 'Con mochila (' . $bag_size . ')';
        }
    }

    if (!empty($errors)) {
        return array('valid' => false, 'errors' => $errors);
    }

    // 5. Optional "Batería a medida" & scooter fields
    $dims_src  = (isset($raw['dimensiones_cm']) && is_array($raw['dimensiones_cm'])) ? $raw['dimensiones_cm'] : $raw;
    $alto_cm   = (float) str_replace(',', '.', (string) ecolitio_tdp_pick($dims_src, array('alto_cm', 'height_cm', 'alto'), 0));
    $ancho_cm  = (float) str_replace(',', '.', (string) ecolitio_tdp_pick($dims_src, array('ancho_cm', 'width_cm', 'ancho'), 0));
    $largo_cm  = (float) str_replace(',', '.', (string) ecolitio_tdp_pick($dims_src, array('largo_cm', 'length_cm', 'largo'), 0));
    $has_dims  = ($alto_cm > 0 && $ancho_cm > 0 && $largo_cm > 0);

    $raw_loc = strtolower(trim((string) ecolitio_tdp_pick($raw, array('ubicacion', 'battery_location', 'tipo_instalacion'), '')));
    if (strpos($raw_loc, 'int') !== false) {
        $ubicacion = 'Interna';
    } elseif (strpos($raw_loc, 'ext') !== false) {
        $ubicacion = 'Externa';
    } else {
        $ubicacion = ($with_bag || !$has_dims) ? 'Externa' : 'Interna';
    }

    $scooter_model = sanitize_text_field((string) ecolitio_tdp_pick($raw, array('modelo_patinete', 'patinete', 'scooter_model'), ''));
    $conn_discharge = sanitize_text_field((string) ecolitio_tdp_pick($raw, array('conector_descarga', 'conector', 'connector_type'), ''));
    $conn_charge    = sanitize_text_field((string) ecolitio_tdp_pick($raw, array('conector_carga', 'charging_connector_type'), ''));
    $motors_raw     = ecolitio_tdp_pick($raw, array('cantidad_motores', 'motores', 'motors_count'), '');
    $motors_count   = $motors_raw !== '' ? max(1, min(4, (int) $motors_raw)) : 0;
    $qty            = max(1, min(100, (int) ecolitio_tdp_pick($raw, array('unidades', 'cantidad', 'quantity', 'qty'), 1)));

    $raw_voltmeter  = ecolitio_tdp_pick($raw, array('voltimetro', 'voltmeter'), false);
    $with_voltmeter = in_array(strtolower(trim((string) $raw_voltmeter)), array('1', 'true', 'si', 'sí', 'yes', 'con_voltimetro'), true) || $raw_voltmeter === true;
    $item_notes     = sanitize_textarea_field((string) ecolitio_tdp_pick($raw, array('notas_bateria', 'item_notes'), ''));

    return array(
        'valid'  => true,
        'errors' => array(),
        'spec'   => array(
            'voltaje'           => $volt_label,
            'voltaje_num'       => $volt_num,
            'amperaje'          => $amp_label,
            'amperaje_num'      => $amp_num,
            'cableado_codigo'   => $cable_code,
            'cableado_etiqueta' => $cable_name,
            'cableado_supl_net' => $cable_fee,
            'con_mochila'       => $with_bag,
            'mochila_tamano'    => $bag_size,
            'mochila_etiqueta'  => $bag_name,
            'mochila_supl_net'  => $bag_fee,
            'con_voltimetro'    => $with_voltmeter,
            'voltimetro_net'    => $with_voltmeter ? 6.20 : 0.0,
            'ubicacion'         => $ubicacion,
            'alto_cm'           => $alto_cm > 0 ? round($alto_cm, 2) : null,
            'ancho_cm'          => $ancho_cm > 0 ? round($ancho_cm, 2) : null,
            'largo_cm'          => $largo_cm > 0 ? round($largo_cm, 2) : null,
            'dimensiones_texto' => $has_dims ? sprintf('%s × %s × %s cm', $alto_cm, $ancho_cm, $largo_cm) : '',
            'modelo_patinete'   => $scooter_model,
            'conector_descarga' => $conn_discharge,
            'conector_carga'    => $conn_charge,
            'cantidad_motores'  => $motors_count > 0 ? $motors_count : null,
            'unidades'          => $qty,
            'notas_bateria'     => $item_notes,
        ),
    );
}

// =============================================================================
// 3. WHOLESALE PRODUCT & VARIATION RESOLVER FOR TALLER DEL PATINETE
// =============================================================================

/**
 * Extract numeric float from an attribute option like "15AH", "10H", "5H", "19,2AH".
 *
 * @param string $str Option string.
 * @return float
 */
function ecolitio_tdp_extract_number($str)
{
    $clean = str_replace(',', '.', trim((string) $str));
    if (preg_match('/(\d+(?:\.\d+)?)/', $clean, $m)) {
        return (float) $m[1];
    }
    return 0.0;
}

/**
 * Match a normalized battery spec to Taller del Patinete's B2B WooCommerce catalog
 * and calculate the exact net unit price (base variation + cableado + mochila + voltímetro).
 *
 * Never blocks custom specifications: if an exact capacity variation doesn't exist,
 * interpolates/falls back cleanly onto Product 3870 ("Bateria Taller del patinete").
 *
 * @param array<string, mixed> $spec Normalized battery spec.
 * @return array{product: WC_Product, base_net: float, addons_net: float, unit_net: float, exact_match: bool, pricing_mode: string}
 */
function ecolitio_tdp_resolve_product_and_price($spec)
{
    $volt_label = $spec['voltaje'];
    $volt_num   = (float) $spec['voltaje_num'];
    $amp_num    = (float) $spec['amperaje_num'];
    $is_custom  = ($spec['ubicacion'] === 'Interna' || !empty($spec['dimensiones_texto']));
    $v_map      = ecolitio_tdp_get_voltage_product_map();

    $matched_variation = null;
    $exact_match       = false;
    $base_net          = 0.0;
    $pricing_mode      = 'tarifa_b2b_exacta';

    // 1. Try dedicated voltage B2B product first (when standard external) or Product 3870 (when custom/internal)
    $candidate_pids = array();
    if ($is_custom) {
        $candidate_pids[] = 3870; // Bateria Taller del patinete (custom matrix)
        if (isset($v_map[$volt_label])) {
            $candidate_pids[] = $v_map[$volt_label];
        }
    } else {
        if (isset($v_map[$volt_label])) {
            $candidate_pids[] = $v_map[$volt_label];
        }
        $candidate_pids[] = 3870;
    }

    $nearest_var  = null;
    $nearest_diff = 999999.0;

    foreach ($candidate_pids as $pid) {
        $parent = wc_get_product($pid);
        if (!$parent || !$parent->is_type('variable')) {
            continue;
        }

        foreach ($parent->get_children() as $vid) {
            $var = wc_get_product($vid);
            if (!$var) {
                continue;
            }
            $attrs = $var->get_attributes();

            // Check voltage attribute if variation carries one (e.g. Product 3870)
            $var_v_raw = $attrs['voltios'] ?? ($attrs['pa_voltios'] ?? '');
            if ($var_v_raw !== '') {
                $var_v_num = ecolitio_tdp_extract_number($var_v_raw);
                if (abs($var_v_num - $volt_num) > 0.1) {
                    continue;
                }
            }

            $var_a_raw = $attrs['amperios'] ?? ($attrs['pa_amperios'] ?? '');
            $var_a_num = ecolitio_tdp_extract_number($var_a_raw);
            if ($var_a_num <= 0) {
                continue;
            }

            $diff = abs($var_a_num - $amp_num);
            if ($diff < 0.05) {
                $matched_variation = $var;
                $exact_match       = true;
                break 2;
            }

            if ($diff < $nearest_diff) {
                $nearest_diff = $diff;
                $nearest_var  = $var;
            }
        }
    }

    if ($matched_variation) {
        $product_obj  = $matched_variation;
        $base_net     = (float) $matched_variation->get_price('edit');
        $pricing_mode = 'tarifa_b2b_exacta';
    } elseif ($nearest_var) {
        // Proportional capacity estimate from nearest same-voltage B2B variation
        $product_obj  = $nearest_var;
        $near_attrs   = $nearest_var->get_attributes();
        $near_ah      = ecolitio_tdp_extract_number($near_attrs['amperios'] ?? ($near_attrs['pa_amperios'] ?? '1'));
        $near_price   = (float) $nearest_var->get_price('edit');
        $base_net     = $near_ah > 0 ? round($near_price * ($amp_num / $near_ah), 4) : $near_price;
        $pricing_mode = 'estimado_a_medida_revisar';
    } else {
        // Fallback parent product (3870 or 4616) so custom voltages never fail
        $product_obj  = wc_get_product(3870) ?: wc_get_product(4616);
        $base_net     = 0.0;
        $pricing_mode = 'a_medida_pendiente_cotizar';
    }

    $addons_net = (float) $spec['cableado_supl_net'] + (float) $spec['mochila_supl_net'] + (float) $spec['voltimetro_net'];
    $unit_net   = round($base_net + $addons_net, 4);

    return array(
        'product'      => $product_obj,
        'base_net'     => $base_net,
        'addons_net'   => $addons_net,
        'unit_net'     => $unit_net,
        'exact_match'  => $exact_match,
        'pricing_mode' => $pricing_mode,
    );
}

// =============================================================================
// 4. CUSTOM STATUS ("ENVIADO" / wc-shipped), TRACKING METABOX & WEBHOOKS
// =============================================================================

/**
 * Map WooCommerce order status slug to Spanish API label.
 *
 * @param string $status_slug Status slug without `wc-` prefix.
 * @return string
 */
function ecolitio_tdp_get_status_label($status_slug)
{
    $slug       = preg_replace('/^wc-/', '', strtolower(trim((string) $status_slug)));
    $status_map = array(
        'pending'       => 'Pendiente',
        'received'      => 'Recibido',
        'on-hold'       => 'En espera',
        'processing'    => 'En fabricación (Procesando)',
        'awaiting-ship' => 'En espera de envío',
        'manufacturing' => 'En fabricación',
        'repairing'     => 'En reparación',
        'shipped'       => 'En tránsito',
        'completed'     => 'Completado / Listo',
        'cancelled'     => 'Anulado',
        'refunded'      => 'Reembolsado',
        'failed'        => 'Fallido',
    );
    return $status_map[$slug] ?? ucfirst($slug);
}

/**
 * Register custom WooCommerce order statuses:
 * - `wc-received` ("Recibido")
 * - `wc-awaiting-ship` ("En espera de envío")
 * - `wc-shipped` ("Enviado")
 */
add_action('init', 'ecolitio_tdp_register_shipped_order_status', 10);
function ecolitio_tdp_register_shipped_order_status()
{
    register_post_status('wc-received', array(
        'label'                     => 'Recibido',
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        /* translators: %s: order count */
        'label_count'               => _n_noop('Recibido <span class="count">(%s)</span>', 'Recibidos <span class="count">(%s)</span>', 'ecolitio'),
    ));

    register_post_status('wc-awaiting-ship', array(
        'label'                     => 'En espera de envío',
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        /* translators: %s: order count */
        'label_count'               => _n_noop('En espera de envío <span class="count">(%s)</span>', 'En espera de envío <span class="count">(%s)</span>', 'ecolitio'),
    ));

    register_post_status('wc-shipped', array(
        'label'                     => 'Enviado',
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        /* translators: %s: order count */
        'label_count'               => _n_noop('Enviado <span class="count">(%s)</span>', 'Enviados <span class="count">(%s)</span>', 'ecolitio'),
    ));
}

add_filter('wc_order_statuses', 'ecolitio_tdp_add_shipped_to_wc_statuses', 20);
function ecolitio_tdp_add_shipped_to_wc_statuses($order_statuses)
{
    $updated        = array();
    $added_received = false;
    $added_shipping = false;
    foreach ($order_statuses as $key => $label) {
        $updated[$key] = $label;
        if ($key === 'wc-pending') {
            $updated['wc-received'] = 'Recibido';
            $added_received         = true;
        }
        if ($key === 'wc-processing') {
            $updated['wc-awaiting-ship'] = 'En espera de envío';
            $updated['wc-shipped']       = 'Enviado';
            $added_shipping              = true;
        }
    }
    if (!$added_received) {
        $updated['wc-received'] = 'Recibido';
    }
    if (!$added_shipping) {
        $updated['wc-awaiting-ship'] = 'En espera de envío';
        $updated['wc-shipped']       = 'Enviado';
    }
    return $updated;
}

add_filter('woocommerce_order_is_paid_statuses', 'ecolitio_tdp_include_shipped_paid_status');
function ecolitio_tdp_include_shipped_paid_status($statuses)
{
    foreach (array('received', 'awaiting-ship', 'shipped') as $st) {
        if (!in_array($st, $statuses, true)) {
            $statuses[] = $st;
        }
    }
    return $statuses;
}

add_filter('woocommerce_reports_order_statuses', 'ecolitio_tdp_include_shipped_reports_status');
function ecolitio_tdp_include_shipped_reports_status($statuses)
{
    if (is_array($statuses)) {
        foreach (array('received', 'awaiting-ship', 'shipped') as $st) {
            if (!in_array($st, $statuses, true)) {
                $statuses[] = $st;
            }
        }
    }
    return $statuses;
}

// Acciones en lote compatibles con HPOS y Legacy CPT para Recibido, En espera de envío y Enviado
add_filter('bulk_actions-woocommerce_page_wc-orders', 'ecolitio_tdp_add_custom_statuses_bulk_actions');
add_filter('bulk_actions-edit-shop_order', 'ecolitio_tdp_add_custom_statuses_bulk_actions');
function ecolitio_tdp_add_custom_statuses_bulk_actions($actions)
{
    $actions['mark_received']      = 'Cambiar estado a Recibido';
    $actions['mark_awaiting_ship'] = 'Cambiar estado a En espera de envío';
    $actions['mark_shipped']       = 'Cambiar estado a Enviado';
    return $actions;
}

add_filter('handle_bulk_actions-woocommerce_page_wc-orders', 'ecolitio_tdp_handle_custom_statuses_bulk_actions', 10, 3);
add_filter('handle_bulk_actions-edit-shop_order', 'ecolitio_tdp_handle_custom_statuses_bulk_actions', 10, 3);
function ecolitio_tdp_handle_custom_statuses_bulk_actions($redirect_to, $action, $ids)
{
    $map = array(
        'mark_received'      => array('received', 'Estado cambiado a Recibido en lote.'),
        'mark_awaiting_ship' => array('awaiting-ship', 'Estado cambiado a En espera de envío en lote.'),
        'mark_shipped'       => array('shipped', 'Estado cambiado a Enviado en lote.'),
    );
    if (!isset($map[$action]) || empty($ids)) {
        return $redirect_to;
    }
    list($new_status, $note) = $map[$action];
    foreach ((array) $ids as $oid) {
        $ord = wc_get_order((int) $oid);
        if ($ord && is_a($ord, 'WC_Order')) {
            $ord->update_status($new_status, $note);
        }
    }
    return $redirect_to;
}

add_action('admin_head', 'ecolitio_tdp_shipped_status_admin_css');
function ecolitio_tdp_shipped_status_admin_css()
{
    ?>
    <style>
        .order-status.status-received {
            background: #ccfbf1 !important;
            color: #0f766e !important;
            font-weight: 700;
        }
        .order-status.status-awaiting-ship {
            background: #fef3c7 !important;
            color: #b45309 !important;
            font-weight: 700;
        }
        .order-status.status-shipped {
            background: #dbeafe !important;
            color: #1d4ed8 !important;
            font-weight: 700;
        }
    </style>
    <?php
}

// Tarjetas informativas en "Mi Cuenta -> Ver Pedido" para "Recibido" y "En espera de envío"
add_action('woocommerce_order_details_before_order_table', 'ecolitio_render_customer_custom_status_box', 9, 1);
function ecolitio_render_customer_custom_status_box($order)
{
    if (!is_a($order, 'WC_Order')) {
        return;
    }
    $st = $order->get_status();
    if ($st === 'received') {
        ?>
        <div id="ecolitio-customer-received-card" style="background:#11161d;color:#ffffff;border:1.5px solid #b6e925;border-radius:14px;padding:18px 22px;margin:0 0 22px 0;box-shadow:0 10px 26px rgba(0,0,0,0.28);">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                <span style="display:inline-block;background:#b6e925;color:#0b0f14;font-size:11px;font-weight:900;letter-spacing:0.8px;text-transform:uppercase;padding:4px 10px;border-radius:999px;">RECIBIDO</span>
                <strong style="font-size:16px;letter-spacing:0.2px;color:#ffffff;">Hemos recibido tu pedido</strong>
            </div>
            <p style="margin:0;font-size:14px;line-height:1.5;color:#cbd5e1;">Nuestro equipo técnico ya tiene registrado tu pedido y lo revisará para pasar a preparación y fabricación. Podrás consultar cualquier actualización directamente desde aquí.</p>
        </div>
        <?php
    } elseif ($st === 'awaiting-ship') {
        ?>
        <div id="ecolitio-customer-awaiting-ship-card" style="background:#11161d;color:#ffffff;border:1.5px solid #b6e925;border-radius:14px;padding:18px 22px;margin:0 0 22px 0;box-shadow:0 10px 26px rgba(0,0,0,0.28);">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                <span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:11px;font-weight:900;letter-spacing:0.8px;text-transform:uppercase;padding:4px 10px;border-radius:999px;">EN ESPERA DE ENVÍO</span>
                <strong style="font-size:16px;letter-spacing:0.2px;color:#ffffff;">Tu pedido está listo para salir</strong>
            </div>
            <p style="margin:0;font-size:14px;line-height:1.5;color:#cbd5e1;">Tu pedido ya está fabricado y preparado en nuestras instalaciones, a la espera de recogida por parte de la agencia de transporte.</p>
        </div>
        <?php
    }
}

/**
 * Retrieve normalized shipping/tracking object for a WC_Order, or null if not yet populated.
 *
 * @param WC_Order $order Order instance.
 * @return array<string, string>|null
 */
function ecolitio_tdp_get_order_shipping_data($order)
{
    if (!is_a($order, 'WC_Order')) {
        return null;
    }
    $carrier  = trim((string) $order->get_meta('_tdp_shipping_carrier', true));
    $tracking = trim((string) $order->get_meta('_tdp_shipping_tracking', true));
    $url      = trim((string) $order->get_meta('_tdp_shipping_url', true));
    $date_iso = trim((string) $order->get_meta('_tdp_shipping_date', true));

    if ($carrier === '' && $tracking === '' && $url === '' && $date_iso === '') {
        return null;
    }

    return array(
        'transportista'      => $carrier,
        'numero_seguimiento' => $tracking,
        'url_seguimiento'    => $url,
        'fecha_salida'       => $date_iso,
    );
}

/**
 * Retrieve outbound webhook settings for Taller del Patinete.
 *
 * @return array{enabled: bool, url: string, secret: string}
 */
function ecolitio_tdp_get_webhook_config()
{
    $cfg = get_option(ECOLITIO_TDP_WEBHOOK_OPTION, array());
    if (!is_array($cfg)) {
        $cfg = array();
    }
    return array(
        'enabled' => !empty($cfg['enabled']),
        'url'     => isset($cfg['url']) ? trim((string) $cfg['url']) : '',
        'secret'  => isset($cfg['secret']) ? trim((string) $cfg['secret']) : '',
    );
}

/**
 * Retry delays in seconds when webhook endpoint does not respond with HTTP 2xx:
 * 2 min, 5 min, 15 min, 60 min.
 *
 * @return array<int, int>
 */
function ecolitio_tdp_get_webhook_retry_delays()
{
    return array(120, 300, 900, 3600);
}

/**
 * Build the exact webhook JSON payload agreed with Taller del Patinete.
 *
 * @param WC_Order $order  Order instance.
 * @param string   $evento "estado" | "envio".
 * @return array<string, mixed>
 */
function ecolitio_tdp_build_webhook_payload($order, $evento = 'estado')
{
    $status_slug = $order->get_status();
    return array(
        'evento'             => ($evento === 'envio') ? 'envio' : 'estado',
        'referencia_externa' => (string) $order->get_meta('_tdp_external_ref', true),
        'ecolitio_order_id'  => $order->get_id(),
        'estado_codigo'      => $status_slug,
        'estado_etiqueta'    => ecolitio_tdp_get_status_label($status_slug),
        'envio'              => ecolitio_tdp_get_order_shipping_data($order),
        'fecha'              => wp_date('c'),
    );
}

/**
 * Append a delivery entry to the webhook log option (keeps latest 30 entries).
 *
 * @param array<string, mixed> $entry Log entry.
 */
function ecolitio_tdp_append_webhook_log($entry)
{
    $logs = get_option(ECOLITIO_TDP_WEBHOOK_LOGS_OPTION, array());
    if (!is_array($logs)) {
        $logs = array();
    }
    array_unshift($logs, $entry);
    if (count($logs) > 30) {
        $logs = array_slice($logs, 0, 30);
    }
    update_option(ECOLITIO_TDP_WEBHOOK_LOGS_OPTION, $logs, false);
}

/**
 * Dispatch a signed webhook POST to Taller del Patinete, scheduling retries (2, 5, 15, 60m) on non-2xx.
 *
 * @param int                       $order_id Order ID.
 * @param string                    $evento   "estado" | "envio".
 * @param int                       $attempt  0-based attempt counter.
 * @param array<string, mixed>|null $payload  Optional pre-built payload (preserved across retries).
 * @param array<string, mixed>|null $override Optional override config (`url`, `secret`) for testing.
 * @return array<string, mixed>
 */
function ecolitio_tdp_dispatch_webhook($order_id, $evento = 'estado', $attempt = 0, $payload = null, $override = null)
{
    $order = wc_get_order((int) $order_id);
    if (!$order || !is_a($order, 'WC_Order')) {
        return array('ok' => false, 'skipped' => true, 'reason' => 'order_not_found');
    }

    if ($override === null) {
        if ($order->get_meta('_tdp_api_order', true) !== '1') {
            return array('ok' => false, 'skipped' => true, 'reason' => 'not_tdp_api_order');
        }
        if ($order->get_meta('_tdp_silent_test', true) === '1') {
            return array('ok' => false, 'skipped' => true, 'reason' => 'silent_test_order');
        }
    }

    $cfg    = is_array($override) ? $override : ecolitio_tdp_get_webhook_config();
    $url    = isset($cfg['url']) ? trim((string) $cfg['url']) : '';
    $secret = isset($cfg['secret']) ? trim((string) $cfg['secret']) : '';

    if ($override === null && (empty($cfg['enabled']) || $url === '')) {
        return array('ok' => false, 'skipped' => true, 'reason' => 'webhook_disabled');
    }
    if ($url === '') {
        return array('ok' => false, 'skipped' => true, 'reason' => 'empty_url');
    }

    if (!is_array($payload) || empty($payload)) {
        $payload = ecolitio_tdp_build_webhook_payload($order, $evento);
    }

    $raw_body  = wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $signature = 'sha256=' . hash_hmac('sha256', (string) $raw_body, $secret);

    $response = wp_remote_post($url, array(
        'timeout'     => 10,
        'redirection' => 2,
        'blocking'    => true,
        'headers'     => array(
            'Content-Type'     => 'application/json; charset=utf-8',
            'X-EcoLitio-Firma' => $signature,
            'User-Agent'       => 'EcoLitio-B2B-Webhook/1.5',
        ),
        'body'        => $raw_body,
    ));

    $http_code = 0;
    $err_msg   = '';
    $resp_body = '';

    if (is_wp_error($response)) {
        $err_msg = $response->get_error_message();
    } else {
        $http_code = (int) wp_remote_retrieve_response_code($response);
        $resp_body = substr(trim((string) wp_remote_retrieve_body($response)), 0, 240);
        if ($http_code < 200 || $http_code >= 300) {
            $err_msg = sprintf('HTTP %d %s', $http_code, $resp_body);
        }
    }

    $ok            = ($http_code >= 200 && $http_code < 300 && $err_msg === '');
    $delays        = ecolitio_tdp_get_webhook_retry_delays();
    $next_retry_in = 0;

    if (!$ok && $override === null) {
        if ($attempt < count($delays)) {
            $delay         = (int) $delays[$attempt];
            $next_retry_in = $delay;
            $next_attempt  = $attempt + 1;
            if (function_exists('as_schedule_single_action')) {
                as_schedule_single_action(
                    time() + $delay,
                    ECOLITIO_TDP_WEBHOOK_RETRY_HOOK,
                    array((int) $order_id, (string) $evento, $next_attempt, $payload),
                    'ecolitio-tdp-webhooks'
                );
            } else {
                wp_schedule_single_event(
                    time() + $delay,
                    ECOLITIO_TDP_WEBHOOK_RETRY_HOOK,
                    array((int) $order_id, (string) $evento, $next_attempt, $payload)
                );
            }
        } else {
            $order->add_order_note(
                sprintf(
                    'Aviso webhook Taller del Patinete (%s) falló tras %d intentos. Último error: %s',
                    $evento,
                    $attempt + 1,
                    $err_msg ?: 'Sin respuesta 2xx'
                ),
                0,
                false
            );
        }
    }

    if ($override === null) {
        ecolitio_tdp_append_webhook_log(array(
            'time'       => current_time('mysql'),
            'order_id'   => (int) $order_id,
            'ref'        => (string) ($payload['referencia_externa'] ?? ''),
            'evento'     => (string) $evento,
            'estado'     => (string) ($payload['estado_codigo'] ?? ''),
            'attempt'    => $attempt + 1,
            'http_code'  => $http_code,
            'ok'         => $ok,
            'next_retry' => $next_retry_in > 0 ? sprintf('+%d min', (int) ($next_retry_in / 60)) : '',
            'error'      => $err_msg,
        ));
    }

    return array(
        'ok'           => $ok,
        'http_code'    => $http_code,
        'attempt'      => $attempt + 1,
        'next_retry_s' => $next_retry_in,
        'error'        => $err_msg,
        'signature'    => $signature,
        'payload'      => $payload,
    );
}

add_action(ECOLITIO_TDP_WEBHOOK_RETRY_HOOK, 'ecolitio_tdp_handle_scheduled_webhook_retry', 10, 4);
function ecolitio_tdp_handle_scheduled_webhook_retry($order_id, $evento, $attempt, $payload = null)
{
    ecolitio_tdp_dispatch_webhook((int) $order_id, (string) $evento, (int) $attempt, is_array($payload) ? $payload : null);
}

/**
 * Trigger outbound webhook whenever a Taller del Patinete API order changes status.
 */
add_action('woocommerce_order_status_changed', 'ecolitio_tdp_on_order_status_changed', 25, 4);
function ecolitio_tdp_on_order_status_changed($order_id, $old_status, $new_status, $order = null)
{
    if (!empty($GLOBALS['ecolitio_tdp_suppress_status_webhook'][$order_id])) {
        return;
    }
    if ($old_status === $new_status) {
        return;
    }
    if (!$order || !is_a($order, 'WC_Order')) {
        $order = wc_get_order((int) $order_id);
    }
    if (!$order || $order->get_meta('_tdp_api_order', true) !== '1') {
        return;
    }
    // If the tracking metabox is also being submitted in this same admin POST with new tracking data,
    // let the metabox save hook fire the combined 'envio' webhook once so we don't send duplicates.
    if (
        is_admin()
        && !empty($_POST['_eco_tdp_ship_nonce'])
        && !empty($_POST['tdp_shipping_tracking'])
    ) {
        return;
    }

    ecolitio_tdp_dispatch_webhook((int) $order_id, 'estado', 0);
}

/**
 * Register Shipping / Tracking Metabox on WooCommerce Orders (supports both HPOS and Legacy CPT).
 */
add_action('add_meta_boxes', 'ecolitio_tdp_register_shipping_metabox', 30);
function ecolitio_tdp_register_shipping_metabox()
{
    $screens = array('shop_order');
    if (function_exists('wc_get_page_screen_id')) {
        $hpos_screen = wc_get_page_screen_id('shop-order');
        if ($hpos_screen && !in_array($hpos_screen, $screens, true)) {
            $screens[] = $hpos_screen;
        }
    }
    foreach ($screens as $screen) {
        add_meta_box(
            'ecolitio_tdp_shipping_tracking_box',
            'Envío y Seguimiento · API Taller del Patinete',
            'ecolitio_tdp_render_shipping_metabox',
            $screen,
            'side',
            'high'
        );
    }
}

/**
 * Render the Shipping / Tracking Metabox inside a WooCommerce Order.
 *
 * @param WP_Post|WC_Order $post_or_order Current order or post object.
 */
function ecolitio_tdp_render_shipping_metabox($post_or_order)
{
    $order = is_a($post_or_order, 'WC_Order')
        ? $post_or_order
        : (is_object($post_or_order) && !empty($post_or_order->ID) ? wc_get_order((int) $post_or_order->ID) : null);

    if (!$order || !is_a($order, 'WC_Order')) {
        echo '<p>Pedido no disponible.</p>';
        return;
    }

    $is_tdp      = ($order->get_meta('_tdp_api_order', true) === '1');
    $ext_ref     = (string) $order->get_meta('_tdp_external_ref', true);
    $ship_target = (string) $order->get_meta('_tdp_shipping_target', true);
    $cli_email   = (string) $order->get_meta('_tdp_client_email', true);
    $carrier  = (string) $order->get_meta('_tdp_shipping_carrier', true);
    $tracking = (string) $order->get_meta('_tdp_shipping_tracking', true);
    $url      = (string) $order->get_meta('_tdp_shipping_url', true);
    $date_iso = (string) $order->get_meta('_tdp_shipping_date', true);

    $date_local = '';
    if ($date_iso !== '') {
        $ts = strtotime($date_iso);
        if ($ts) {
            $date_local = wp_date('Y-m-d\TH:i', $ts);
        }
    }

    wp_nonce_field('ecolitio_tdp_save_shipping_meta', '_eco_tdp_ship_nonce');
    ?>
    <?php if ($is_tdp) : ?>
        <p style="margin:0 0 10px;padding:6px 8px;background:#f0fdf4;border-left:3px solid #16a34a;font-size:12px;">
            <strong>Pedido API Taller del Patinete</strong><?php echo $ext_ref ? '<br>Ref.: <code>' . esc_html($ext_ref) . '</code>' : ''; ?>
            <?php if ($ship_target === 'cliente') : ?>
                <br><span style="color:#b45309;font-weight:700;">Envío directo al cliente final</span>
                <?php if ($cli_email !== '') : ?>
                    <br>Email cliente: <code><?php echo esc_html($cli_email); ?></code>
                <?php endif; ?>
            <?php else : ?>
                <br><span>Destino: Taller del Patinete</span>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <p style="margin:0 0 8px;">
        <label for="tdp_shipping_carrier"><strong>Transportista</strong></label><br>
        <input type="text" id="tdp_shipping_carrier" name="tdp_shipping_carrier" list="tdp-carrier-list" value="<?php echo esc_attr($carrier); ?>" style="width:100%;" placeholder="Ej. CTT Express">
        <datalist id="tdp-carrier-list">
            <option value="CTT Express"></option>
            <option value="Correos Express"></option>
            <option value="MRW"></option>
            <option value="GLS"></option>
            <option value="SEUR"></option>
            <option value="Nacex"></option>
            <option value="UPS"></option>
            <option value="DHL"></option>
        </datalist>
    </p>
    <p style="margin:0 0 8px;">
        <label for="tdp_shipping_tracking"><strong>Número de seguimiento</strong></label><br>
        <input type="text" id="tdp_shipping_tracking" name="tdp_shipping_tracking" value="<?php echo esc_attr($tracking); ?>" style="width:100%;" placeholder="Ej. 008291038492">
    </p>
    <p style="margin:0 0 8px;">
        <label for="tdp_shipping_url"><strong>URL de seguimiento</strong></label><br>
        <input type="url" id="tdp_shipping_url" name="tdp_shipping_url" value="<?php echo esc_attr($url); ?>" style="width:100%;" placeholder="https://www.cttexpress.com/...">
    </p>
    <p style="margin:0 0 10px;">
        <label for="tdp_shipping_date"><strong>Fecha de salida</strong></label><br>
        <input type="datetime-local" id="tdp_shipping_date" name="tdp_shipping_date" value="<?php echo esc_attr($date_local); ?>" style="width:100%;">
        <span style="font-size:11px;color:#646970;">Si se deja vacío al guardar el seguimiento, se usa la hora actual.</span>
    </p>
    <?php if (in_array($order->get_status(), array('on-hold', 'pending', 'received', 'processing', 'manufacturing', 'repairing', 'awaiting-ship'), true)) : ?>
        <p style="margin:0 0 6px;">
            <label>
                <input type="checkbox" name="tdp_mark_as_shipped" value="1" <?php checked($tracking === ''); ?>>
                Marcar como <strong>En tránsito</strong> al guardar seguimiento
            </label>
        </p>
    <?php endif; ?>
    <?php if ($is_tdp) : ?>
        <p style="margin:6px 0 0;font-size:11.5px;color:#50575e;">
            Al guardar, EcoLitio enviará el aviso automático (webhook) a Taller del Patinete.
        </p>
    <?php endif; ?>
    <?php
}

/**
 * Save Shipping / Tracking Metabox fields & dispatch `envio` webhook if changed.
 */
add_action('woocommerce_admin_order_data_after_shipping_address', 'ecolitio_tdp_render_admin_shipping_extras', 20, 1);
function ecolitio_tdp_render_admin_shipping_extras($order)
{
    if (!is_a($order, 'WC_Order') || $order->get_meta('_tdp_api_order', true) !== '1') {
        return;
    }
    $target     = (string) $order->get_meta('_tdp_shipping_target', true);
    $cli_email  = (string) $order->get_meta('_tdp_client_email', true);
    $ship_notes = (string) $order->get_meta('_tdp_shipping_notes', true);
    if ($target === 'cliente') {
        echo '<p style="margin-top:8px;"><strong>Destino B2B:</strong> <span style="color:#b45309;font-weight:700;">Envío directo al cliente final</span></p>';
    }
    if ($cli_email !== '') {
        echo '<p><strong>Email del destinatario:</strong><br><a href="mailto:' . esc_attr($cli_email) . '">' . esc_html($cli_email) . '</a></p>';
    }
    if ($ship_notes !== '') {
        echo '<p><strong>Indicaciones de entrega:</strong><br>' . esc_html($ship_notes) . '</p>';
    }
}

add_action('woocommerce_process_shop_order_meta', 'ecolitio_tdp_save_shipping_metabox', 60, 2);
function ecolitio_tdp_save_shipping_metabox($order_id, $order_or_post = null)
{
    if (empty($_POST['_eco_tdp_ship_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_eco_tdp_ship_nonce'])), 'ecolitio_tdp_save_shipping_meta')) {
        return;
    }
    if (!current_user_can('edit_shop_orders') && !current_user_can('manage_woocommerce')) {
        return;
    }

    $order = is_a($order_or_post, 'WC_Order') ? $order_or_post : wc_get_order((int) $order_id);
    if (!$order || !is_a($order, 'WC_Order')) {
        return;
    }

    $old_carrier  = (string) $order->get_meta('_tdp_shipping_carrier', true);
    $old_tracking = (string) $order->get_meta('_tdp_shipping_tracking', true);
    $old_url      = (string) $order->get_meta('_tdp_shipping_url', true);
    $old_date     = (string) $order->get_meta('_tdp_shipping_date', true);

    $carrier  = isset($_POST['tdp_shipping_carrier']) ? sanitize_text_field(wp_unslash($_POST['tdp_shipping_carrier'])) : '';
    $tracking = isset($_POST['tdp_shipping_tracking']) ? sanitize_text_field(wp_unslash($_POST['tdp_shipping_tracking'])) : '';
    $url      = isset($_POST['tdp_shipping_url']) ? esc_url_raw(wp_unslash($_POST['tdp_shipping_url'])) : '';
    $raw_date = isset($_POST['tdp_shipping_date']) ? sanitize_text_field(wp_unslash($_POST['tdp_shipping_date'])) : '';

    $date_iso = '';
    if ($raw_date !== '') {
        try {
            $dt       = new DateTimeImmutable($raw_date, wp_timezone());
            $date_iso = $dt->format('c');
        } catch (Exception $e) {
            $date_iso = wp_date('c');
        }
    } elseif ($tracking !== '' || $carrier !== '') {
        $date_iso = $old_date !== '' ? $old_date : wp_date('c');
    }

    $changed = ($carrier !== $old_carrier || $tracking !== $old_tracking || $url !== $old_url || $date_iso !== $old_date);
    if (!$changed) {
        return;
    }

    $order->update_meta_data('_tdp_shipping_carrier', $carrier);
    $order->update_meta_data('_tdp_shipping_tracking', $tracking);
    $order->update_meta_data('_tdp_shipping_url', $url);
    $order->update_meta_data('_tdp_shipping_date', $date_iso);

    $should_mark_shipped = !empty($_POST['tdp_mark_as_shipped']) && $tracking !== '' && $order->get_status() !== 'shipped';
    if ($should_mark_shipped) {
        $GLOBALS['ecolitio_tdp_suppress_status_webhook'][$order->get_id()] = true;
        $order->set_status('shipped', sprintf('Seguimiento añadido (%s · %s).', $carrier ?: 'Transportista', $tracking));
    }

    $order->save();

    if ($should_mark_shipped) {
        unset($GLOBALS['ecolitio_tdp_suppress_status_webhook'][$order->get_id()]);
    }

    if ($order->get_meta('_tdp_api_order', true) === '1' && ($tracking !== '' || $carrier !== '')) {
        $fresh_order = wc_get_order($order->get_id()) ?: $order;
        ecolitio_tdp_dispatch_webhook($fresh_order->get_id(), 'envio', 0);
    }
}

// =============================================================================
// 4B. SERIALIZE ORDER FOR API RESPONSES
// =============================================================================

/**
 * Format a WC_Order into a clean, consistent JSON structure for Taller del Patinete.
 *
 * @param WC_Order $order           Order instance.
 * @param bool     $idempotent_hit  Whether this response came from an existing external_ref.
 * @return array<string, mixed>
 */
function ecolitio_tdp_serialize_order($order, $idempotent_hit = false)
{
    $status_slug = $order->get_status();

    $items_out = array();
    foreach ($order->get_items() as $item_id => $item) {
        if (!is_a($item, 'WC_Order_Item_Product')) {
            continue;
        }
        $spec_arr = $item->get_meta('_tdp_spec_data', true);
        if (!is_array($spec_arr) || empty($spec_arr)) {
            $raw_spec = $item->get_meta('_tdp_spec_json', true);
            $spec_arr = (is_string($raw_spec) && $raw_spec !== '') ? json_decode($raw_spec, true) : null;
        }

        $items_out[] = array(
            'line_item_id' => $item_id,
            'nombre'       => $item->get_name(),
            'unidades'     => $item->get_quantity(),
            'subtotal_net' => round((float) $item->get_total(), 2),
            'impuestos'    => round((float) $item->get_total_tax(), 2),
            'total_linea'  => round((float) $item->get_total() + (float) $item->get_total_tax(), 2),
            'ficha_tecnica'=> is_array($spec_arr) ? $spec_arr : array(
                'voltaje'  => $item->get_meta('Voltaje', true),
                'amperaje' => $item->get_meta('Amperaje', true),
                'cableado' => $item->get_meta('Cableado', true),
                'mochila'  => $item->get_meta('Mochila / Bolsa', true),
            ),
        );
    }

    $ship_target = (string) $order->get_meta('_tdp_shipping_target', true);
    if ($ship_target === '') {
        $ship_target = 'taller';
    }
    $shipping_address_out = array(
        'nombre'        => $order->get_shipping_first_name(),
        'apellidos'     => $order->get_shipping_last_name(),
        'empresa'       => $order->get_shipping_company(),
        'direccion_1'   => $order->get_shipping_address_1(),
        'direccion_2'   => $order->get_shipping_address_2(),
        'ciudad'        => $order->get_shipping_city(),
        'provincia'     => $order->get_shipping_state(),
        'codigo_postal' => $order->get_shipping_postcode(),
        'pais'          => $order->get_shipping_country(),
        'telefono'      => method_exists($order, 'get_shipping_phone') ? $order->get_shipping_phone() : (string) $order->get_meta('_shipping_phone', true),
        'email'         => (string) $order->get_meta('_tdp_client_email', true),
    );

    return array(
        'ecolitio_order_id'  => $order->get_id(),
        'order_number'       => $order->get_order_number(),
        'referencia_externa' => (string) $order->get_meta('_tdp_external_ref', true),
        'trabajador'         => (string) $order->get_meta('_tdp_worker_name', true),
        'estado_codigo'      => $status_slug,
        'estado_etiqueta'    => ecolitio_tdp_get_status_label($status_slug),
        'idempotent_replay'  => $idempotent_hit,
        'destino_envio'      => $ship_target,
        'direccion_envio'    => $shipping_address_out,
        'envio'              => ecolitio_tdp_get_order_shipping_data($order),
        'moneda'             => $order->get_currency(),
        'importes'           => array(
            'subtotal_sin_iva' => round((float) $order->get_subtotal(), 2),
            'iva_total'        => round((float) $order->get_total_tax(), 2),
            'total_con_iva'    => round((float) $order->get_total(), 2),
        ),
        'baterias'           => $items_out,
        'notas'              => $order->get_customer_note(),
        'fecha_creacion'     => $order->get_date_created() ? $order->get_date_created()->date('c') : '',
        'fecha_actualizacion'=> $order->get_date_modified() ? $order->get_date_modified()->date('c') : '',
    );
}

/**
 * Ensure `_tdp_external_ref` lookups work identically on both WooCommerce HPOS and Legacy CPT storage.
 */
add_filter('woocommerce_order_data_store_cpt_get_orders_query', 'ecolitio_tdp_support_cpt_external_ref_query', 10, 2);
function ecolitio_tdp_support_cpt_external_ref_query($query, $query_vars)
{
    if (!empty($query_vars['_tdp_external_ref'])) {
        $query['meta_query'][] = array(
            'key'     => '_tdp_external_ref',
            'value'   => esc_attr((string) $query_vars['_tdp_external_ref']),
            'compare' => '=',
        );
    }
    return $query;
}

/**
 * Find an existing Taller del Patinete order by its external reference (`_tdp_external_ref`).
 *
 * @param string $external_ref External order reference from Taller del Patinete.
 * @return WC_Order|null
 */
function ecolitio_tdp_find_order_by_external_ref($external_ref, $include_cancelled = false)
{
    $clean_ref = trim((string) $external_ref);
    if ($clean_ref === '' || !function_exists('wc_get_orders')) {
        return null;
    }

    $statuses = array('wc-pending', 'wc-received', 'wc-on-hold', 'wc-processing', 'wc-manufacturing', 'wc-repairing', 'wc-awaiting-ship', 'wc-shipped', 'wc-completed');
    if ($include_cancelled) {
        $statuses[] = 'wc-cancelled';
        $statuses[] = 'wc-refunded';
        $statuses[] = 'wc-failed';
    }

    $candidates = wc_get_orders(array(
        'limit'             => 5,
        '_tdp_external_ref' => $clean_ref,
        'meta_key'          => '_tdp_external_ref',
        'meta_value'        => $clean_ref,
        'meta_query'        => array(
            array(
                'key'     => '_tdp_external_ref',
                'value'   => $clean_ref,
                'compare' => '=',
            ),
        ),
        'status'            => $statuses,
    ));

    foreach ($candidates as $cand) {
        if (is_a($cand, 'WC_Order') && (string) $cand->get_meta('_tdp_external_ref', true) === $clean_ref) {
            return $cand;
        }
    }

    return null;
}

// =============================================================================
// 5. REST API ENDPOINT HANDLERS (/wp-json/ecolitio-b2b/v1)
// =============================================================================

add_action('rest_api_init', 'ecolitio_tdp_register_rest_routes');
function ecolitio_tdp_register_rest_routes()
{
    register_rest_route(ECOLITIO_TDP_API_NAMESPACE, '/catalogo-opciones', array(
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'ecolitio_tdp_rest_get_catalog_options',
        'permission_callback' => 'ecolitio_tdp_permission_check',
    ));

    register_rest_route(ECOLITIO_TDP_API_NAMESPACE, '/pedidos-bateria', array(
        array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => 'ecolitio_tdp_rest_create_battery_order',
            'permission_callback' => 'ecolitio_tdp_permission_check',
        ),
        array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => 'ecolitio_tdp_rest_list_battery_orders',
            'permission_callback' => 'ecolitio_tdp_permission_check',
        ),
    ));

    register_rest_route(ECOLITIO_TDP_API_NAMESPACE, '/pedidos-bateria/(?P<ref>[a-zA-Z0-9_.-]+)', array(
        array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => 'ecolitio_tdp_rest_get_single_battery_order',
            'permission_callback' => 'ecolitio_tdp_permission_check',
        ),
        array(
            'methods'             => WP_REST_Server::DELETABLE,
            'callback'            => 'ecolitio_tdp_rest_cancel_battery_order',
            'permission_callback' => 'ecolitio_tdp_permission_check',
        ),
    ));
}

/**
 * GET /catalogo-opciones: Return valid configuration options & field schema.
 */
function ecolitio_tdp_rest_get_catalog_options()
{
    return new WP_REST_Response(array(
        'success'            => true,
        'cliente_b2b'        => 'Taller del Patinete',
        'campos_obligatorios'=> array('voltaje', 'amperaje', 'cableado', 'mochila'),
        'voltajes_estandar'  => array('12V', '24V', '36V', '48V', '52V', '60V', '72V'),
        'amperajes_estandar' => array('5Ah', '10Ah', '15Ah', '20Ah', '25Ah', '30Ah', '35Ah', '40Ah'),
        'admite_medida_libre'=> true,
        'opciones_cableado'  => array(
            array('codigo' => 'conmutado', 'etiqueta' => 'Cable conmutado'),
            array('codigo' => 'serie',     'etiqueta' => 'Cable en serie'),
            array('codigo' => 'paralelo',  'etiqueta' => 'Cable en paralelo'),
            array('codigo' => 'sin_cable', 'etiqueta' => 'Sin cableado adicional'),
        ),
        'opciones_mochila'   => array(
            array('valor' => true,  'descripcion' => 'Con mochila (selección automática 2L / 3L / 5L según Ah, o envía "2L", "3L", "5L")'),
            array('valor' => false, 'descripcion' => 'Sin mochila'),
        ),
        'conectores_habituales' => array(
            'descarga' => array('XT60', 'XT90', 'XT30', 'T-Plug / T-Dean', 'Anderson', 'Otros'),
            'carga'    => array('GX16', 'DC 5.5x2.1', 'RCA', 'XLR', 'Sin conector de carga'),
        ),
        'campos_opcionales'  => array(
            'referencia_externa',
            'trabajador',
            'ubicacion ("externa" | "interna")',
            'alto_cm, ancho_cm, largo_cm',
            'modelo_patinete',
            'conector_descarga',
            'conector_carga',
            'cantidad_motores (1 | 2)',
            'voltimetro (true | false)',
            'unidades (por defecto 1)',
            'notas',
            'tipo_envio ("taller" por defecto | "cliente")',
            'cliente / direccion_envio (objeto opcional con nombre, apellidos, empresa, direccion, direccion_2, ciudad, provincia, codigo_postal, pais, telefono, email; si se omite se usa Taller del Patinete)',
        ),
        'esquema_envio_cliente' => array(
            'nombre'        => 'string (opcional; si falta junto con direccion se usa Taller del Patinete)',
            'apellidos'     => 'string',
            'empresa'       => 'string (opcional)',
            'direccion'     => 'string (calle y número)',
            'direccion_2'   => 'string (piso, puerta, etc.)',
            'ciudad'        => 'string',
            'provincia'     => 'string',
            'codigo_postal' => 'string',
            'pais'          => 'string (por defecto "ES")',
            'telefono'      => 'string',
            'email'         => 'string (opcional, útil para seguimiento de agencia)',
        ),
    ), 200);
}

/**
 * POST /pedidos-bateria: Create a battery manufacturing order in WooCommerce.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response|WP_Error
 */
function ecolitio_tdp_rest_create_battery_order($request)
{
    if (!function_exists('wc_create_order')) {
        return new WP_Error('woocommerce_unavailable', 'WooCommerce no está disponible.', array('status' => 503));
    }

    $payload = ecolitio_tdp_parse_universal_payload($request);
    if (empty($payload)) {
        return new WP_Error(
            'empty_payload',
            'No se recibieron datos en la petición. Envía los campos en JSON, x-www-form-urlencoded o form-data.',
            array('status' => 400)
        );
    }

    $active_key  = $GLOBALS['ecolitio_tdp_active_key'] ?? array();
    $b2b_user_id = ecolitio_tdp_resolve_b2b_user_id((int) ($active_key['user_id'] ?? 0));

    $external_ref = sanitize_text_field((string) ecolitio_tdp_pick($payload, array(
        'referencia_externa', 'external_order_id', 'pedido_origen', 'order_ref', 'referencia',
    ), ''));

    // Idempotency guard: prevent duplicate orders if external_ref was already processed
    if ($external_ref !== '') {
        $existing_order = ecolitio_tdp_find_order_by_external_ref($external_ref);
        if ($existing_order) {
            return new WP_REST_Response(array(
                'success' => true,
                'message' => 'Esta referencia externa ya había sido registrada previamente; se devuelve el pedido existente.',
                'pedido'  => ecolitio_tdp_serialize_order($existing_order, true),
            ), 200);
        }
    }

    // Support either batch `items` / `baterias` array or single battery at root
    $raw_items = null;
    foreach (array('items', 'baterias', 'batteries') as $arr_k) {
        if (isset($payload[$arr_k]) && is_array($payload[$arr_k])) {
            $raw_items = array_values($payload[$arr_k]);
            break;
        }
    }
    if ($raw_items === null) {
        $raw_items = array($payload);
    }

    if (empty($raw_items)) {
        return new WP_Error('empty_items', 'Debes incluir al menos una batería a fabricar.', array('status' => 422));
    }

    // Validate & normalize all battery items BEFORE creating the WooCommerce order
    $normalized_specs = array();
    $all_errors       = array();
    foreach ($raw_items as $idx => $raw_item) {
        if (!is_array($raw_item)) {
            $all_errors[] = sprintf('Batería #%d: formato de objeto inválido.', $idx + 1);
            continue;
        }
        $res = ecolitio_tdp_normalize_battery_item($raw_item, count($raw_items) > 1 ? $idx : 0);
        if (!$res['valid']) {
            $all_errors = array_merge($all_errors, $res['errors']);
        } else {
            $normalized_specs[] = $res['spec'];
        }
    }

    $default_billing = ecolitio_tdp_get_default_b2b_billing($b2b_user_id);
    $ship_resolved   = ecolitio_tdp_resolve_shipping_override($payload, $default_billing);
    if (empty($ship_resolved['valid'])) {
        $all_errors = array_merge($all_errors, $ship_resolved['errors']);
    }

    if (!empty($all_errors)) {
        return new WP_Error(
            'validation_failed',
            'Faltan campos obligatorios o algún valor no es válido.',
            array(
                'status' => 422,
                'errors' => $all_errors,
            )
        );
    }

    $worker_name  = sanitize_text_field((string) ecolitio_tdp_pick($payload, array('trabajador', 'worker', 'worker_name', 'operario'), ''));
    if ($worker_name === '' && !empty($active_key['label'])) {
        $worker_name = (string) $active_key['label'];
    }
    $global_notes = sanitize_textarea_field((string) ecolitio_tdp_pick($payload, array('notas', 'observaciones', 'notes'), ''));

    // Create real WooCommerce Order
    $order = wc_create_order(array(
        'customer_id' => $b2b_user_id,
    ));

    if (is_wp_error($order)) {
        return new WP_Error('order_creation_failed', 'No se pudo crear el pedido en WooCommerce.', array('status' => 500));
    }

    $note_blocks = array();

    foreach ($normalized_specs as $idx => $spec) {
        $resolved = ecolitio_tdp_resolve_product_and_price($spec);
        $prod_obj = $resolved['product'];
        $qty      = (int) $spec['unidades'];
        $line_net = round($resolved['unit_net'] * $qty, 4);

        $custom_line_name = sprintf(
            'Batería Litio %s %s — Taller del Patinete',
            $spec['voltaje'],
            $spec['amperaje']
        );

        $line_item = new WC_Order_Item_Product();
        if ($prod_obj && is_a($prod_obj, 'WC_Product')) {
            $line_item->set_product($prod_obj);
        }
        $line_item->set_name($custom_line_name);
        $line_item->set_quantity($qty);
        $line_item->set_subtotal($line_net);
        $line_item->set_total($line_net);

        // Visible manufacturing metadata in WP-Admin -> WooCommerce -> Pedidos
        $line_item->add_meta_data('Voltaje', $spec['voltaje'], true);
        $line_item->add_meta_data('Amperaje', $spec['amperaje'], true);
        $line_item->add_meta_data('Cableado', $spec['cableado_etiqueta'], true);
        $line_item->add_meta_data('Mochila / Bolsa', $spec['mochila_etiqueta'], true);
        $line_item->add_meta_data('Ubicación', $spec['ubicacion'], true);

        if (!empty($spec['dimensiones_texto'])) {
            $line_item->add_meta_data('Dimensiones', $spec['dimensiones_texto'], true);
        }
        if (!empty($spec['modelo_patinete'])) {
            $line_item->add_meta_data('Modelo Patinete', $spec['modelo_patinete'], true);
        }
        if (!empty($spec['conector_descarga'])) {
            $line_item->add_meta_data('Conector descarga', $spec['conector_descarga'], true);
        }
        if (!empty($spec['conector_carga'])) {
            $line_item->add_meta_data('Conector carga', $spec['conector_carga'], true);
        }
        if (!empty($spec['cantidad_motores'])) {
            $line_item->add_meta_data('Motores', $spec['cantidad_motores'] . ($spec['cantidad_motores'] > 1 ? ' motores' : ' motor'), true);
        }
        if (!empty($spec['con_voltimetro'])) {
            $line_item->add_meta_data('Voltímetro', 'Con voltímetro', true);
        }
        if (!empty($spec['notas_bateria'])) {
            $line_item->add_meta_data('Nota batería', $spec['notas_bateria'], true);
        }
        if ($resolved['pricing_mode'] !== 'tarifa_b2b_exacta') {
            $line_item->add_meta_data('Modo tarifa', 'A medida (revisar cotización final)', true);
        }

        $spec_with_pricing                 = $spec;
        $spec_with_pricing['pricing_mode'] = $resolved['pricing_mode'];
        $line_item->add_meta_data('_tdp_spec_data', $spec_with_pricing, true);

        $order->add_item($line_item);

        $note_lines = array(
            sprintf('BATERÍA #%d (%d ud.): %s · %s', $idx + 1, $qty, $spec['voltaje'], $spec['amperaje']),
            '  - Cableado: ' . $spec['cableado_etiqueta'],
            '  - Mochila: ' . $spec['mochila_etiqueta'],
            '  - Ubicación: ' . $spec['ubicacion'],
        );
        if (!empty($spec['dimensiones_texto'])) {
            $note_lines[] = '  - Dimensiones: ' . $spec['dimensiones_texto'];
        }
        if (!empty($spec['modelo_patinete'])) {
            $note_lines[] = '  - Modelo patinete: ' . $spec['modelo_patinete'];
        }
        if (!empty($spec['conector_descarga'])) {
            $note_lines[] = '  - Conector descarga: ' . $spec['conector_descarga'];
        }
        if (!empty($spec['conector_carga'])) {
            $note_lines[] = '  - Conector carga: ' . $spec['conector_carga'];
        }
        if (!empty($spec['cantidad_motores'])) {
            $note_lines[] = '  - Motores: ' . $spec['cantidad_motores'];
        }
        if (!empty($spec['notas_bateria'])) {
            $note_lines[] = '  - Nota: ' . $spec['notas_bateria'];
        }
        $note_blocks[] = implode("\n", $note_lines);
    }

    // Populate B2B Billing (always Taller del Patinete) & Shipping (validated above via $ship_resolved)
    $billing = $default_billing;
    $order->set_address($billing, 'billing');
    $ship_target    = $ship_resolved['target'];
    $shipping       = $ship_resolved['address'];
    $client_email   = $ship_resolved['email'];
    $shipping_notes = $ship_resolved['shipping_notes'];

    $order->set_address($shipping, 'shipping');
    if (method_exists($order, 'set_shipping_phone')) {
        $order->set_shipping_phone((string) ($shipping['phone'] ?? ''));
    }
    $order->update_meta_data('_tdp_shipping_target', $ship_target);
    if ($client_email !== '') {
        $order->update_meta_data('_tdp_client_email', $client_email);
        $order->update_meta_data('_shipping_email', $client_email);
    }
    if ($shipping_notes !== '') {
        $order->update_meta_data('_tdp_shipping_notes', $shipping_notes);
    }

    if ($global_notes !== '') {
        $order->set_customer_note($global_notes);
    }

    // Order tracking metadata
    $order->update_meta_data('_tdp_api_order', '1');
    $order->update_meta_data('_tdp_external_ref', $external_ref);
    $order->update_meta_data('_tdp_worker_name', $worker_name);
    $order->update_meta_data('_tdp_api_key_id', (string) ($active_key['id'] ?? ''));
    $order->update_meta_data('_sabway_order_source', 'api_taller_del_patinete');
    $order->update_meta_data('_wc_order_origin', 'api_taller_del_patinete');

    $order->set_payment_method('bacs');
    $order->set_payment_method_title('Facturación B2B · Taller del Patinete');

    // Calculate taxes & totals cleanly
    $order->calculate_totals(true);

    // Build workshop manufacturing note
    $header_lines = array(
        'ORDEN DE FABRICACIÓN RECIBIDA VÍA API — TALLER DEL PATINETE',
        '-----------------------------------------------------------',
    );
    if ($external_ref !== '') {
        $header_lines[] = 'Referencia Taller del Patinete: ' . $external_ref;
    }
    if ($worker_name !== '') {
        $header_lines[] = 'Enviado por: ' . $worker_name;
    }
    if ($ship_target === 'cliente') {
        $header_lines[] = 'ENVÍO DIRECTO AL CLIENTE FINAL: ' . trim(($shipping['first_name'] ?? '') . ' ' . ($shipping['last_name'] ?? ''))
            . ' | ' . trim(($shipping['address_1'] ?? '') . ' ' . ($shipping['address_2'] ?? ''))
            . ' | ' . trim(($shipping['postcode'] ?? '') . ' ' . ($shipping['city'] ?? ''))
            . (!empty($shipping['phone']) ? ' | Tel: ' . $shipping['phone'] : '')
            . ($client_email !== '' ? ' | Email: ' . $client_email : '');
        if ($shipping_notes !== '') {
            $header_lines[] = 'Indicaciones entrega: ' . $shipping_notes;
        }
    } else {
        $header_lines[] = 'Envío: Taller del Patinete (por defecto)';
    }
    if ($global_notes !== '') {
        $header_lines[] = 'Observaciones: ' . $global_notes;
    }
    $full_note = implode("\n", $header_lines) . "\n\n" . implode("\n\n", $note_blocks);
    $order->add_order_note($full_note, 0, false);

    // Move to 'on-hold' ("En espera") so Taller del Patinete can still cancel via DELETE before manufacturing starts
    $suppress_emails = !empty($payload['_test_silent']);
    if ($suppress_emails) {
        $order->update_meta_data('_tdp_silent_test', '1');
        add_filter('woocommerce_email_enabled_new_order', '__return_false', 999);
        add_filter('woocommerce_email_enabled_customer_on_hold_order', '__return_false', 999);
        add_filter('woocommerce_email_enabled_customer_processing_order', '__return_false', 999);
    }

    // Suppress outbound webhook on initial POST creation (they already receive the 201 response directly)
    $GLOBALS['ecolitio_tdp_suppress_status_webhook'][$order->get_id()] = true;
    $order->set_status('on-hold', 'Orden de fabricación registrada desde API Taller del Patinete (En espera).');
    $order->save();
    unset($GLOBALS['ecolitio_tdp_suppress_status_webhook'][$order->get_id()]);

    if (!$suppress_emails && function_exists('WC')) {
        $mailer = WC()->mailer();
        $mails  = $mailer ? $mailer->get_emails() : array();
        if (!empty($mails['WC_Email_New_Order'])) {
            $mails['WC_Email_New_Order']->trigger($order->get_id(), $order);
        }
    }

    ecolitio_tdp_increment_key_order_count((string) ($active_key['id'] ?? ''));

    $fresh_order = wc_get_order($order->get_id()) ?: $order;

    return new WP_REST_Response(array(
        'success' => true,
        'message' => 'Orden de fabricación registrada correctamente en EcoLitio.',
        'pedido'  => ecolitio_tdp_serialize_order($fresh_order, false),
    ), 201);
}

/**
 * GET /pedidos-bateria: List orders created by Taller del Patinete.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response
 */
function ecolitio_tdp_rest_list_battery_orders($request)
{
    $active_key  = $GLOBALS['ecolitio_tdp_active_key'] ?? array();
    $b2b_user_id = ecolitio_tdp_resolve_b2b_user_id((int) ($active_key['user_id'] ?? 0));

    $per_page = max(1, min(100, (int) ($request->get_param('per_page') ?: 20)));
    $page     = max(1, (int) ($request->get_param('page') ?: 1));
    $status   = sanitize_text_field((string) ($request->get_param('estado') ?: ($request->get_param('status') ?: '')));
    $since    = sanitize_text_field((string) ($request->get_param('actualizado_desde') ?: ''));

    $query_args = array(
        'limit'    => $per_page,
        'page'     => $page,
        'paginate' => true,
        'orderby'  => 'date',
        'order'    => 'DESC',
        'customer' => $b2b_user_id,
    );

    if ($status !== '') {
        $status_parts = array_filter(array_map('trim', explode(',', $status)));
        $query_args['status'] = count($status_parts) > 1 ? $status_parts : $status_parts[0];
    }

    if ($since !== '') {
        $since_ts = strtotime($since);
        if ($since_ts) {
            $query_args['date_modified'] = '>=' . $since_ts;
        }
    }

    $results = wc_get_orders($query_args);
    $orders  = isset($results->orders) && is_array($results->orders) ? $results->orders : array();

    $serialized = array();
    foreach ($orders as $ord) {
        if (is_a($ord, 'WC_Order')) {
            $serialized[] = ecolitio_tdp_serialize_order($ord, false);
        }
    }

    return new WP_REST_Response(array(
        'success'       => true,
        'pagina'        => $page,
        'por_pagina'    => $per_page,
        'max_per_page'  => 100,
        'total'         => isset($results->total) ? (int) $results->total : count($serialized),
        'total_paginas' => isset($results->max_num_pages) ? (int) $results->max_num_pages : 1,
        'pedidos'       => $serialized,
    ), 200);
}

/**
 * Helper: Resolve a single Taller del Patinete order by numeric ID or external reference.
 *
 * @param string $ref         Numeric EcoLitio order ID or external reference.
 * @param int    $b2b_user_id Primary B2B customer ID.
 * @return WC_Order|null
 */
function ecolitio_tdp_resolve_owned_order($ref, $b2b_user_id)
{
    $found_order = null;
    if (ctype_digit($ref)) {
        $candidate = wc_get_order((int) $ref);
        if (
            $candidate
            && ((int) $candidate->get_customer_id() === $b2b_user_id || $candidate->get_meta('_tdp_api_order') === '1')
        ) {
            $found_order = $candidate;
        }
    }
    if (!$found_order) {
        $found_order = ecolitio_tdp_find_order_by_external_ref($ref, true);
    }
    return $found_order;
}

/**
 * GET /pedidos-bateria/{ref}: Retrieve a single order by EcoLitio ID or external reference.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response|WP_Error
 */
function ecolitio_tdp_rest_get_single_battery_order($request)
{
    $ref         = sanitize_text_field((string) $request->get_param('ref'));
    $active_key  = $GLOBALS['ecolitio_tdp_active_key'] ?? array();
    $b2b_user_id = ecolitio_tdp_resolve_b2b_user_id((int) ($active_key['user_id'] ?? 0));

    $found_order = ecolitio_tdp_resolve_owned_order($ref, $b2b_user_id);

    if (!$found_order) {
        return new WP_Error(
            'order_not_found',
            sprintf('No se encontró ningún pedido de Taller del Patinete con identificador o referencia "%s".', $ref),
            array('status' => 404)
        );
    }

    return new WP_REST_Response(array(
        'success' => true,
        'pedido'  => ecolitio_tdp_serialize_order($found_order, false),
    ), 200);
}

/**
 * DELETE /pedidos-bateria/{ref}: Cancel an order while it is still "En espera" (`on-hold` / `pending`).
 * Returns HTTP 200 with `estado_codigo: "cancelled"` on success, or HTTP 409 Conflict if already in manufacturing/shipped/completed.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response|WP_Error
 */
function ecolitio_tdp_rest_cancel_battery_order($request)
{
    $ref         = sanitize_text_field((string) $request->get_param('ref'));
    $active_key  = $GLOBALS['ecolitio_tdp_active_key'] ?? array();
    $b2b_user_id = ecolitio_tdp_resolve_b2b_user_id((int) ($active_key['user_id'] ?? 0));

    $order = ecolitio_tdp_resolve_owned_order($ref, $b2b_user_id);
    if (!$order) {
        return new WP_Error(
            'order_not_found',
            sprintf('No se encontró ningún pedido de Taller del Patinete con identificador o referencia "%s".', $ref),
            array('status' => 404)
        );
    }

    $current_status = $order->get_status();
    $current_label  = ecolitio_tdp_get_status_label($current_status);

    if ($current_status === 'cancelled') {
        return new WP_REST_Response(array(
            'success'         => true,
            'message'         => 'El pedido ya se encontraba anulado.',
            'estado_codigo'   => 'cancelled',
            'estado_etiqueta' => 'Anulado',
            'pedido'          => ecolitio_tdp_serialize_order($order, false),
        ), 200);
    }

    // Only cancellable while waiting to enter production ("on-hold" or "pending")
    if (!in_array($current_status, array('on-hold', 'pending'), true)) {
        $reason_map = array(
            'processing' => 'No se puede anular el pedido porque ya está en fabricación.',
            'shipped'    => 'No se puede anular el pedido porque ya ha sido enviado.',
            'completed'  => 'No se puede anular el pedido porque ya está completado.',
            'refunded'   => 'No se puede anular el pedido porque ya fue reembolsado.',
            'failed'     => 'El pedido ya se encuentra en estado fallido.',
        );
        $msg = $reason_map[$current_status] ?? sprintf('No se puede anular el pedido en su estado actual (%s).', $current_label);

        return new WP_Error(
            'order_cannot_be_cancelled',
            $msg,
            array(
                'status'          => 409,
                'motivo'          => $msg,
                'estado_codigo'   => $current_status,
                'estado_etiqueta' => $current_label,
            )
        );
    }

    $payload = ecolitio_tdp_parse_universal_payload($request);
    $motivo  = sanitize_textarea_field((string) ecolitio_tdp_pick($payload, array('motivo', 'reason', 'notas'), (string) $request->get_param('motivo')));
    $note    = 'Pedido anulado vía API por Taller del Patinete.' . ($motivo !== '' ? ' Motivo: ' . $motivo : '');

    // Suppress echo webhook when Taller del Patinete themselves initiated the cancellation via DELETE
    $GLOBALS['ecolitio_tdp_suppress_status_webhook'][$order->get_id()] = true;
    $order->set_status('cancelled', $note);
    $order->save();
    unset($GLOBALS['ecolitio_tdp_suppress_status_webhook'][$order->get_id()]);

    $fresh = wc_get_order($order->get_id()) ?: $order;

    return new WP_REST_Response(array(
        'success'         => true,
        'message'         => 'Pedido anulado correctamente.',
        'estado_codigo'   => 'cancelled',
        'estado_etiqueta' => 'Anulado',
        'pedido'          => ecolitio_tdp_serialize_order($fresh, false),
    ), 200);
}

// =============================================================================
// 6. WP-ADMIN MANAGEMENT PANEL (WooCommerce -> API Taller Patinete)
// =============================================================================

add_action('admin_menu', 'ecolitio_tdp_register_admin_menu', 60);
function ecolitio_tdp_register_admin_menu()
{
    add_submenu_page(
        'woocommerce',
        'API Taller del Patinete — EcoLitio',
        'API Taller Patinete',
        'manage_woocommerce',
        'ecolitio-api-taller-patinete',
        'ecolitio_tdp_render_admin_page'
    );
}

add_action('admin_init', 'ecolitio_tdp_handle_admin_actions');
function ecolitio_tdp_handle_admin_actions()
{
    if (!is_admin() || !isset($_POST['ecolitio_tdp_action'])) {
        return;
    }

    if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) {
        return;
    }

    check_admin_referer('ecolitio_tdp_admin_nonce', '_eco_tdp_nonce');

    $action = sanitize_text_field(wp_unslash($_POST['ecolitio_tdp_action']));
    $keys   = ecolitio_tdp_get_api_keys();

    if ($action === 'create_key') {
        $label   = isset($_POST['key_label']) ? sanitize_text_field(wp_unslash($_POST['key_label'])) : '';
        $created = ecolitio_tdp_create_api_key($label);
        set_transient(
            'ecolitio_tdp_flash_key_' . get_current_user_id(),
            $created,
            180
        );
    } elseif ($action === 'toggle_key' && !empty($_POST['key_id'])) {
        $target_id = sanitize_text_field(wp_unslash($_POST['key_id']));
        foreach ($keys as $idx => $rec) {
            if ($rec['id'] === $target_id) {
                $keys[$idx]['active'] = empty($rec['active']);
                break;
            }
        }
        update_option(ECOLITIO_TDP_KEYS_OPTION, $keys, false);
    } elseif ($action === 'delete_key' && !empty($_POST['key_id'])) {
        $target_id = sanitize_text_field(wp_unslash($_POST['key_id']));
        $keys      = array_values(array_filter($keys, function ($rec) use ($target_id) {
            return $rec['id'] !== $target_id;
        }));
        update_option(ECOLITIO_TDP_KEYS_OPTION, $keys, false);
    } elseif ($action === 'save_webhook') {
        $wh_enabled = !empty($_POST['webhook_enabled']);
        $wh_url     = isset($_POST['webhook_url']) ? esc_url_raw(trim(wp_unslash($_POST['webhook_url']))) : '';
        $wh_secret  = isset($_POST['webhook_secret']) ? trim(sanitize_text_field(wp_unslash($_POST['webhook_secret']))) : '';
        update_option(ECOLITIO_TDP_WEBHOOK_OPTION, array(
            'enabled' => $wh_enabled,
            'url'     => $wh_url,
            'secret'  => $wh_secret,
        ), false);
        set_transient('ecolitio_tdp_flash_msg_' . get_current_user_id(), 'Configuración de webhook guardada correctamente.', 60);
    } elseif ($action === 'clear_webhook_logs') {
        delete_option(ECOLITIO_TDP_WEBHOOK_LOGS_OPTION);
        set_transient('ecolitio_tdp_flash_msg_' . get_current_user_id(), 'Registro de webhooks limpiado.', 60);
    }

    wp_safe_redirect(admin_url('admin.php?page=ecolitio-api-taller-patinete'));
    exit;
}

/**
 * Render the WP-Admin credentials & documentation panel.
 */
function ecolitio_tdp_render_admin_page()
{
    if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) {
        wp_die('No tienes permisos para acceder a esta página.');
    }

    $keys      = ecolitio_tdp_get_api_keys();
    $wh_cfg    = ecolitio_tdp_get_webhook_config();
    $wh_logs   = get_option(ECOLITIO_TDP_WEBHOOK_LOGS_OPTION, array());
    if (!is_array($wh_logs)) {
        $wh_logs = array();
    }
    $flash_key = get_transient('ecolitio_tdp_flash_key_' . get_current_user_id());
    if ($flash_key) {
        delete_transient('ecolitio_tdp_flash_key_' . get_current_user_id());
    }
    $flash_msg = get_transient('ecolitio_tdp_flash_msg_' . get_current_user_id());
    if ($flash_msg) {
        delete_transient('ecolitio_tdp_flash_msg_' . get_current_user_id());
    }

    $base_api = esc_url(rest_url(ECOLITIO_TDP_API_NAMESPACE));
    ?>
    <style>
        .woocommerce_page_ecolitio-api-taller-patinete .notice:not(.eco-tdp-own-notice),
        .woocommerce_page_ecolitio-api-taller-patinete .update-nag {
            display: none !important;
        }
    </style>
    <div class="wrap">
        <h1>API B2B · Taller del Patinete</h1>
        <p style="max-width:860px;font-size:14px;color:#3c434a;">
            Conexión bidireccional con <strong>Taller del Patinete</strong>: recepción de órdenes de fabricación (<code>JSON</code>, <code>x-www-form-urlencoded</code>, <code>multipart/form-data</code> y <code>XML</code>), estado <strong>Enviado</strong> (<code>shipped</code>) con seguimiento de transportista, anulación <code>DELETE</code> mientras esté <em>En espera</em> y notificaciones automáticas por <strong>Webhook firmado</strong> (<code>X-EcoLitio-Firma</code>).
        </p>

        <?php if (!empty($flash_msg)) : ?>
            <div class="notice notice-success eco-tdp-own-notice is-dismissible"><p><?php echo esc_html($flash_msg); ?></p></div>
        <?php endif; ?>

        <?php if (!empty($flash_key['plain_key'])) : ?>
            <div class="notice notice-success eco-tdp-own-notice" style="padding:16px 20px;border-left-width:4px;">
                <p style="margin:0 0 8px;font-size:14px;"><strong>Nueva credencial generada (<?php echo esc_html($flash_key['record']['label']); ?>):</strong> Cópiala ahora; por seguridad solo se muestra completa una vez.</p>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <code id="eco-tdp-new-key" style="font-size:15px;padding:8px 12px;background:#1d2327;color:#b6e925;border-radius:4px;user-select:all;"><?php echo esc_html($flash_key['plain_key']); ?></code>
                    <button type="button" class="button button-primary" onclick="navigator.clipboard.writeText(document.getElementById('eco-tdp-new-key').textContent);this.textContent='Copiada';">Copiar credencial</button>
                </div>
            </div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:minmax(0, 1.5fr) minmax(300px, 1fr);gap:24px;margin-top:20px;align-items:start;">
            <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:20px;">
                <h2 style="margin-top:0;">Credenciales activas e históricas</h2>
                <table class="widefat striped" style="margin-top:12px;">
                    <thead>
                        <tr>
                            <th>Identificador / Trabajador</th>
                            <th>Prefijo clave</th>
                            <th>Estado</th>
                            <th>Pedidos</th>
                            <th>Último uso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($keys)) : ?>
                            <tr><td colspan="6">Aún no hay credenciales creadas. Genera una a la derecha.</td></tr>
                        <?php else : ?>
                            <?php foreach ($keys as $rec) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html($rec['label']); ?></strong></td>
                                    <td><code><?php echo esc_html($rec['prefix']); ?></code></td>
                                    <td>
                                        <?php if (!empty($rec['active'])) : ?>
                                            <span style="color:#007017;font-weight:600;">Activa</span>
                                        <?php else : ?>
                                            <span style="color:#b32d2e;font-weight:600;">Revocada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo (int) ($rec['orders_count'] ?? 0); ?></td>
                                    <td><?php echo !empty($rec['last_used_at']) ? esc_html($rec['last_used_at']) : '—'; ?></td>
                                    <td style="display:flex;gap:6px;">
                                        <form method="post" style="margin:0;">
                                            <?php wp_nonce_field('ecolitio_tdp_admin_nonce', '_eco_tdp_nonce'); ?>
                                            <input type="hidden" name="ecolitio_tdp_action" value="toggle_key">
                                            <input type="hidden" name="key_id" value="<?php echo esc_attr($rec['id']); ?>">
                                            <button type="submit" class="button button-small">
                                                <?php echo !empty($rec['active']) ? 'Desactivar' : 'Reactivar'; ?>
                                            </button>
                                        </form>
                                        <form method="post" style="margin:0;" onsubmit="return confirm('¿Eliminar definitivamente esta credencial?');">
                                            <?php wp_nonce_field('ecolitio_tdp_admin_nonce', '_eco_tdp_nonce'); ?>
                                            <input type="hidden" name="ecolitio_tdp_action" value="delete_key">
                                            <input type="hidden" name="key_id" value="<?php echo esc_attr($rec['id']); ?>">
                                            <button type="submit" class="button button-small button-link-delete">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:20px;">
                <h2 style="margin-top:0;">Generar nueva credencial</h2>
                <p style="color:#50575e;font-size:13px;">Puedes crear una clave general para su web o claves individuales por trabajador.</p>
                <form method="post">
                    <?php wp_nonce_field('ecolitio_tdp_admin_nonce', '_eco_tdp_nonce'); ?>
                    <input type="hidden" name="ecolitio_tdp_action" value="create_key">
                    <p>
                        <label for="eco-tdp-label"><strong>Nombre / Etiqueta de la credencial</strong></label><br>
                        <input type="text" id="eco-tdp-label" name="key_label" class="regular-text" style="width:100%;margin-top:6px;" placeholder="Ej. API General Taller del Patinete" required>
                    </p>
                    <button type="submit" class="button button-primary">Generar credencial API</button>
                </form>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:minmax(0, 1fr) minmax(0, 1.35fr);gap:24px;margin-top:24px;align-items:start;">
            <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:20px;">
                <h2 style="margin-top:0;">Webhook automático (EcoLitio &rarr; Taller del Patinete)</h2>
                <p style="color:#50575e;font-size:13px;">
                    Envía un <code>POST</code> JSON firmado con cabecera <code>X-EcoLitio-Firma: sha256=...</code> al cambiar el estado o añadir datos de envío. Si el destino no devuelve <code>2xx</code>, reintenta a los <strong>2, 5, 15 y 60 minutos</strong>.
                </p>
                <form method="post">
                    <?php wp_nonce_field('ecolitio_tdp_admin_nonce', '_eco_tdp_nonce'); ?>
                    <input type="hidden" name="ecolitio_tdp_action" value="save_webhook">
                    <p>
                        <label>
                            <input type="checkbox" name="webhook_enabled" value="1" <?php checked(!empty($wh_cfg['enabled'])); ?>>
                            <strong>Activar avisos automáticos por webhook</strong>
                        </label>
                    </p>
                    <p>
                        <label for="eco-tdp-wh-url"><strong>Endpoint del Webhook (URL)</strong></label><br>
                        <input type="url" id="eco-tdp-wh-url" name="webhook_url" value="<?php echo esc_attr($wh_cfg['url']); ?>" style="width:100%;margin-top:4px;" placeholder="https://tallerdelpatinete.es/wp-json/tdp-baterias/v1/ecolitio">
                    </p>
                    <p>
                        <label for="eco-tdp-wh-secret"><strong>Secreto compartido (HMAC-SHA256)</strong></label><br>
                        <input type="text" id="eco-tdp-wh-secret" name="webhook_secret" value="<?php echo esc_attr($wh_cfg['secret']); ?>" style="width:100%;margin-top:4px;font-family:monospace;" placeholder="Clave secreta compartida">
                    </p>
                    <button type="submit" class="button button-primary">Guardar webhook</button>
                </form>
            </div>

            <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:20px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <h2 style="margin:0;">Registro reciente de webhooks enviados</h2>
                    <?php if (!empty($wh_logs)) : ?>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('ecolitio_tdp_admin_nonce', '_eco_tdp_nonce'); ?>
                            <input type="hidden" name="ecolitio_tdp_action" value="clear_webhook_logs">
                            <button type="submit" class="button button-small">Limpiar registro</button>
                        </form>
                    <?php endif; ?>
                </div>
                <table class="widefat striped" style="margin-top:12px;font-size:12.5px;">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Pedido</th>
                            <th>Ref.</th>
                            <th>Evento</th>
                            <th>Estado</th>
                            <th>HTTP</th>
                            <th>Intento / Reintento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($wh_logs)) : ?>
                            <tr><td colspan="7">Todavía no se han disparado webhooks.</td></tr>
                        <?php else : ?>
                            <?php foreach (array_slice($wh_logs, 0, 12) as $lg) : ?>
                                <tr>
                                    <td><?php echo esc_html((string) ($lg['time'] ?? '')); ?></td>
                                    <td>#<?php echo (int) ($lg['order_id'] ?? 0); ?></td>
                                    <td><code><?php echo esc_html((string) ($lg['ref'] ?? '—')); ?></code></td>
                                    <td><code><?php echo esc_html((string) ($lg['evento'] ?? '')); ?></code></td>
                                    <td><?php echo esc_html((string) ($lg['estado'] ?? '')); ?></td>
                                    <td>
                                        <?php if (!empty($lg['ok'])) : ?>
                                            <span style="color:#007017;font-weight:600;"><?php echo (int) ($lg['http_code'] ?? 200); ?> OK</span>
                                        <?php else : ?>
                                            <span style="color:#b32d2e;font-weight:600;"><?php echo esc_html((string) ($lg['error'] ?: ('HTTP ' . (int) ($lg['http_code'] ?? 0)))); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>#<?php echo (int) ($lg['attempt'] ?? 1); ?><?php echo !empty($lg['next_retry']) ? ' &rarr; ' . esc_html($lg['next_retry']) : ''; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:20px;margin-top:24px;">
            <h2 style="margin-top:0;">Rutas y ejemplo rápido para Taller del Patinete</h2>
            <ul>
                <li><strong>Crear pedido (POST):</strong> <code><?php echo $base_api; ?>/pedidos-bateria</code> <em>(entra en estado <code>on-hold</code> / En espera)</em></li>
                <li><strong>Listar pedidos (GET):</strong> <code><?php echo $base_api; ?>/pedidos-bateria</code> <em>(admite <code>estado</code>, <code>actualizado_desde</code>, <code>per_page</code> hasta 100)</em></li>
                <li><strong>Consultar pedido por ID o referencia (GET):</strong> <code><?php echo $base_api; ?>/pedidos-bateria/{id_o_referencia}</code> <em>(incluye objeto <code>envio</code> y estado <code>shipped</code>)</em></li>
                <li><strong>Anular pedido mientras esté En espera (DELETE):</strong> <code><?php echo $base_api; ?>/pedidos-bateria/{id_o_referencia}</code> <em>(200 <code>cancelled</code> o 409 si ya está en fabricación)</em></li>
                <li><strong>Catálogo de opciones válidas (GET):</strong> <code><?php echo $base_api; ?>/catalogo-opciones</code></li>
            </ul>
            <pre style="background:#1d2327;color:#f0f0f1;padding:14px;border-radius:6px;overflow-x:auto;font-size:12.5px;">curl -X POST "<?php echo $base_api; ?>/pedidos-bateria" \
  -H "X-API-Key: TU_CREDENCIAL_AQUI" \
  -H "Content-Type: application/json" \
  -d '{
    "referencia_externa": "TDP-2026-001",
    "trabajador": "Operario Taller",
    "voltaje": "48V",
    "amperaje": "20Ah",
    "cableado": "conmutado",
    "mochila": true,
    "modelo_patinete": "Smartgyro Speedway",
    "conector_descarga": "XT60",
    "notas": "Fabricación prioritaria",
    "cliente": {
      "nombre": "Nombre del cliente",
      "apellidos": "Apellidos",
      "direccion": "Calle Ejemplo 12, 3º B",
      "ciudad": "Madrid",
      "provincia": "Madrid",
      "codigo_postal": "28001",
      "pais": "ES",
      "telefono": "600123456",
      "email": "cliente@ejemplo.com"
    }
  }'</pre>
            <p style="color:#50575e;font-size:13px;margin:8px 0 0;"><strong>Nota sobre envío directo al cliente:</strong> el bloque <code>cliente</code> (también válido como <code>direccion_envio</code> o <code>shipping</code>) es totalmente <strong>opcional</strong>. Si no se envía o llega vacío, el pedido se registra automáticamente con la dirección de <strong>Taller del Patinete</strong> por defecto. La facturación B2B siempre se mantiene a nombre de Taller del Patinete.</p>
        </div>
    </div>
    <?php
}
/* ECOLITIO_TDP_B2B_API_END */

/* ECOLITIO_EXTENDED_STATUSES_AND_NOTIFICATIONS_START */
/**
 * EcoLitio — Estados "En fabricación" (wc-manufacturing), "En reparación" (wc-repairing),
 * renombrado visible de wc-shipped -> "En tránsito" (conservando slug 'shipped' para API B2B)
 * + Motor unificado de notificaciones por Correo HTML y WhatsApp (API Meta Cloud / Webhook + Botón 1 clic wa.me)
 * para los 5 estados clave:
 *   - Recibido           (wc-received)
 *   - En fabricación     (wc-manufacturing)
 *   - En reparación      (wc-repairing)
 *   - En espera de envío (wc-awaiting-ship)
 *   - En tránsito        (wc-shipped)
 */

define('ECOLITIO_WA_CONFIG_OPTION', 'ecolitio_wa_notifications_cfg_v1');
define('ECOLITIO_WA_LOGS_OPTION', 'ecolitio_wa_notifications_logs_v1');

// 1. Registrar "En fabricación" (wc-manufacturing) y "En reparación" (wc-repairing)
add_action('init', 'ecolitio_register_manufacturing_repairing_statuses', 10);
function ecolitio_register_manufacturing_repairing_statuses()
{
    register_post_status('wc-manufacturing', array(
        'label'                     => 'En fabricación',
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        'label_count'               => _n_noop('En fabricación <span class="count">(%s)</span>', 'En fabricación <span class="count">(%s)</span>', 'ecolitio'),
    ));

    register_post_status('wc-repairing', array(
        'label'                     => 'En reparación',
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        'label_count'               => _n_noop('En reparación <span class="count">(%s)</span>', 'En reparación <span class="count">(%s)</span>', 'ecolitio'),
    ));
}

// Actualizar etiqueta del contador de wc-shipped -> "En tránsito"
add_action('init', function () {
    global $wp_post_statuses;
    if (isset($wp_post_statuses['wc-shipped'])) {
        $wp_post_statuses['wc-shipped']->label       = 'En tránsito';
        $wp_post_statuses['wc-shipped']->label_count = _n_noop('En tránsito <span class="count">(%s)</span>', 'En tránsito <span class="count">(%s)</span>', 'ecolitio');
    }
}, 30);

// 2. Ordenar todos los estados en WooCommerce y renombrar wc-shipped -> "En tránsito"
add_filter('wc_order_statuses', 'ecolitio_arrange_and_rename_order_statuses', 30);
function ecolitio_arrange_and_rename_order_statuses($statuses)
{
    if (isset($statuses['wc-shipped'])) {
        $statuses['wc-shipped'] = 'En tránsito';
    }
    $new   = array();
    $added = false;
    foreach ($statuses as $key => $label) {
        if (in_array($key, array('wc-manufacturing', 'wc-repairing'), true)) {
            continue;
        }
        $new[$key] = $label;
        if ($key === 'wc-processing') {
            $new['wc-manufacturing'] = 'En fabricación';
            $new['wc-repairing']     = 'En reparación';
            $added                   = true;
        }
    }
    if (!$added) {
        $new['wc-manufacturing'] = 'En fabricación';
        $new['wc-repairing']     = 'En reparación';
    }
    return $new;
}

add_filter('woocommerce_order_is_paid_statuses', function ($statuses) {
    foreach (array('manufacturing', 'repairing') as $st) {
        if (!in_array($st, $statuses, true)) {
            $statuses[] = $st;
        }
    }
    return $statuses;
});

add_filter('woocommerce_reports_order_statuses', function ($statuses) {
    if (is_array($statuses)) {
        foreach (array('manufacturing', 'repairing') as $st) {
            if (!in_array($st, $statuses, true)) {
                $statuses[] = $st;
            }
        }
    }
    return $statuses;
});

// Acciones en lote HPOS + CPT
add_filter('bulk_actions-woocommerce_page_wc-orders', 'ecolitio_add_mfg_rep_bulk_actions', 25);
add_filter('bulk_actions-edit-shop_order', 'ecolitio_add_mfg_rep_bulk_actions', 25);
function ecolitio_add_mfg_rep_bulk_actions($actions)
{
    $actions['mark_manufacturing'] = 'Cambiar estado a En fabricación';
    $actions['mark_repairing']     = 'Cambiar estado a En reparación';
    if (isset($actions['mark_shipped'])) {
        $actions['mark_shipped'] = 'Cambiar estado a En tránsito';
    }
    return $actions;
}

add_filter('handle_bulk_actions-woocommerce_page_wc-orders', 'ecolitio_handle_mfg_rep_bulk_actions', 10, 3);
add_filter('handle_bulk_actions-edit-shop_order', 'ecolitio_handle_mfg_rep_bulk_actions', 10, 3);
function ecolitio_handle_mfg_rep_bulk_actions($redirect_to, $action, $ids)
{
    $map = array(
        'mark_manufacturing' => array('manufacturing', 'Estado cambiado a En fabricación en lote.'),
        'mark_repairing'     => array('repairing', 'Estado cambiado a En reparación en lote.'),
    );
    if (!isset($map[$action]) || empty($ids)) {
        return $redirect_to;
    }
    list($st, $note) = $map[$action];
    foreach ((array) $ids as $oid) {
        $ord = wc_get_order((int) $oid);
        if ($ord && is_a($ord, 'WC_Order')) {
            $ord->update_status($st, $note);
        }
    }
    return $redirect_to;
}

// Estilos badges WP-Admin + botón 1 clic WhatsApp
add_action('admin_head', function () {
    ?>
    <style>
        .order-status.status-manufacturing {
            background: #e0e7ff !important;
            color: #4338ca !important;
            font-weight: 700;
        }
        .order-status.status-repairing {
            background: #f3e8ff !important;
            color: #7e22ce !important;
            font-weight: 700;
        }
        .ecolitio-wa-btn-1click {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: #16a34a;
            color: #ffffff !important;
            text-decoration: none;
            font-weight: 700;
            font-size: 12.5px;
            padding: 8px 12px;
            border-radius: 6px;
            width: 100%;
            box-sizing: border-box;
            text-align: center;
        }
        .ecolitio-wa-btn-1click:hover {
            background: #15803d;
            color: #ffffff !important;
        }
    </style>
    <?php
});

// Tarjetas en Mi Cuenta -> Ver Pedido para En fabricación, En reparación y En tránsito
add_action('woocommerce_order_details_before_order_table', 'ecolitio_render_customer_extended_status_cards', 9, 1);
function ecolitio_render_customer_extended_status_cards($order)
{
    if (!is_a($order, 'WC_Order')) {
        return;
    }
    $st = $order->get_status();
    $cards = array(
        'manufacturing' => array(
            'id'     => 'ecolitio-customer-manufacturing-card',
            'pill'   => 'EN FABRICACIÓN',
            'bg'     => '#e0e7ff',
            'color'  => '#3730a3',
            'title'  => 'Tu batería está en fabricación',
            'body'   => 'Nuestro laboratorio técnico ya está ensamblando y probando tu batería con celdas de alta calidad y control BMS.',
        ),
        'repairing' => array(
            'id'     => 'ecolitio-customer-repairing-card',
            'pill'   => 'EN REPARACIÓN',
            'bg'     => '#f3e8ff',
            'color'  => '#6b21a8',
            'title'  => 'Tu batería está en reparación',
            'body'   => 'Nuestro servicio técnico está trabajando en el diagnóstico y reparación de tu batería en laboratorio.',
        ),
        'shipped' => array(
            'id'     => 'ecolitio-customer-transit-card',
            'pill'   => 'EN TRÁNSITO',
            'bg'     => '#dbeafe',
            'color'  => '#1d4ed8',
            'title'  => 'Tu pedido está en tránsito',
            'body'   => 'Tu pedido ya ha salido de nuestras instalaciones con la agencia de transporte.',
        ),
    );
    if (!isset($cards[$st])) {
        return;
    }
    $c = $cards[$st];
    $trk_html = '';
    if ($st === 'shipped' && function_exists('ecolitio_tdp_get_order_shipping_data')) {
        $sh = ecolitio_tdp_get_order_shipping_data($order);
        if ($sh) {
            $trk_html .= '<div style="margin-top:10px;font-size:13.5px;color:#e2e8f0;">';
            if (!empty($sh['transportista'])) $trk_html .= '<strong>Transportista:</strong> ' . esc_html($sh['transportista']) . ' &nbsp;·&nbsp; ';
            if (!empty($sh['numero_seguimiento'])) $trk_html .= '<strong>Seguimiento:</strong> <code style="background:#1e293b;color:#b6e925;padding:2px 8px;border-radius:5px;">' . esc_html($sh['numero_seguimiento']) . '</code>';
            if (!empty($sh['url_seguimiento'])) $trk_html .= '<br><a href="' . esc_url($sh['url_seguimiento']) . '" target="_blank" rel="noopener noreferrer" style="display:inline-block;margin-top:8px;background:#b6e925;color:#0b0f14;padding:7px 14px;border-radius:6px;font-weight:800;text-decoration:none;">Seguir envío &rarr;</a>';
            $trk_html .= '</div>';
        }
    }
    ?>
    <div id="<?php echo esc_attr($c['id']); ?>" style="background:#11161d;color:#ffffff;border:1.5px solid #b6e925;border-radius:14px;padding:18px 22px;margin:0 0 22px 0;box-shadow:0 10px 26px rgba(0,0,0,0.28);">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
            <span style="display:inline-block;background:<?php echo esc_attr($c['bg']); ?>;color:<?php echo esc_attr($c['color']); ?>;font-size:11px;font-weight:900;letter-spacing:0.8px;text-transform:uppercase;padding:4px 10px;border-radius:999px;"><?php echo esc_html($c['pill']); ?></span>
            <strong style="font-size:16px;letter-spacing:0.2px;color:#ffffff;"><?php echo esc_html($c['title']); ?></strong>
        </div>
        <p style="margin:0;font-size:14px;line-height:1.5;color:#cbd5e1;"><?php echo esc_html($c['body']); ?></p>
        <?php echo $trk_html; ?>
    </div>
    <?php
}

// =============================================================================
// 3. MOTOR DE NOTIFICACIONES (CORREO HTML + WHATSAPP API / 1 CLIC) — ECOLITIO
// =============================================================================

function ecolitio_get_wa_config()
{
    $defaults = array(
        'enabled'           => false,
        'provider'          => 'meta_cloud',
        'default_cc'        => '34',
        'meta_phone_id'     => '',
        'meta_token'        => '',
        'meta_api_version'  => 'v21.0',
        'meta_use_template' => false,
        'meta_template'     => '',
        'meta_lang'         => 'es',
        'webhook_url'       => '',
        'webhook_token'     => '',
        'statuses'          => array('received', 'manufacturing', 'repairing', 'awaiting-ship', 'shipped'),
    );
    $saved = get_option(ECOLITIO_WA_CONFIG_OPTION, array());
    return is_array($saved) ? array_merge($defaults, $saved) : $defaults;
}

function ecolitio_normalize_phone_e164($raw_phone, $default_cc = '34')
{
    $raw = trim((string) $raw_phone);
    if ($raw === '') {
        return '';
    }
    $has_plus = (strpos($raw, '+') === 0);
    $digits   = preg_replace('/\D+/', '', $raw);
    if ($digits === '') {
        return '';
    }
    if (strpos($digits, '00') === 0) {
        $digits   = substr($digits, 2);
        $has_plus = true;
    }
    if (!$has_plus) {
        $cc = preg_replace('/\D+/', '', (string) $default_cc) ?: '34';
        if (strlen($digits) === 9 && $cc === '34') {
            $digits = '34' . $digits;
        } elseif (strlen($digits) <= 10 && strpos($digits, $cc) !== 0) {
            $digits = $cc . ltrim($digits, '0');
        }
    }
    return $digits;
}

function ecolitio_get_notifiable_status_specs()
{
    return array(
        'received' => array(
            'label'       => 'Recibido',
            'badge_bg'    => '#ccfbf1',
            'badge_color' => '#0f766e',
            'subject'     => 'Hemos recibido tu pedido #{order_num} en EcoLitio',
            'subhead'     => 'Confirmación de recepción en laboratorio EcoLitio',
            'intro'       => 'Te confirmamos que ya hemos recibido tu pedido <strong>#{order_num}</strong> en EcoLitio y nuestro equipo técnico lo tiene registrado para gestión.',
            'wa_text'     => "Hola {first_name}, te confirmamos desde *EcoLitio* que hemos *recibido* tu pedido *#{order_num}* (Total: {total}).\n\nConsulta el estado aquí: {order_url}",
        ),
        'manufacturing' => array(
            'label'       => 'En fabricación',
            'badge_bg'    => '#e0e7ff',
            'badge_color' => '#3730a3',
            'subject'     => 'Tu pedido #{order_num} está en fabricación · EcoLitio',
            'subhead'     => 'Ensamblaje y pruebas de tu batería en laboratorio',
            'intro'       => 'Tu pedido <strong>#{order_num}</strong> ya se encuentra <strong>En fabricación</strong>. Nuestro laboratorio técnico está ensamblando tu batería con celdas seleccionadas y verificación completa de BMS.',
            'wa_text'     => "Hola {first_name}, tu pedido *#{order_num}* de *EcoLitio* ya está *en fabricación* en nuestro laboratorio.\n\nTe avisaremos cuando pase a envío. Estado: {order_url}",
        ),
        'repairing' => array(
            'label'       => 'En reparación',
            'badge_bg'    => '#f3e8ff',
            'badge_color' => '#6b21a8',
            'subject'     => 'Tu pedido #{order_num} está en reparación · EcoLitio',
            'subhead'     => 'Diagnóstico y reparación en taller técnico EcoLitio',
            'intro'       => 'Te informamos que tu pedido <strong>#{order_num}</strong> se encuentra actualmente <strong>En reparación</strong> en nuestro taller especializado de baterías de litio.',
            'wa_text'     => "Hola {first_name}, tu pedido *#{order_num}* de *EcoLitio* se encuentra *en reparación* en nuestro taller técnico.\n\nSeguimiento del estado: {order_url}",
        ),
        'awaiting-ship' => array(
            'label'       => 'En espera de envío',
            'badge_bg'    => '#fef3c7',
            'badge_color' => '#92400e',
            'subject'     => 'Tu pedido #{order_num} está listo y en espera de envío · EcoLitio',
            'subhead'     => 'Control de calidad superado · Esperando recogida',
            'intro'       => 'Tu pedido <strong>#{order_num}</strong> ha superado las pruebas de calidad y se encuentra <strong>En espera de envío</strong>, listo para ser recogido por la agencia de transporte.',
            'wa_text'     => "Hola {first_name}, tu pedido *#{order_num}* de *EcoLitio* ya está listo y *en espera de envío* (pendiente de recogida por el transportista).\n\nVer pedido: {order_url}",
        ),
        'shipped' => array(
            'label'       => 'En tránsito',
            'badge_bg'    => '#dbeafe',
            'badge_color' => '#1d4ed8',
            'subject'     => 'Tu pedido #{order_num} de EcoLitio está en tránsito',
            'subhead'     => 'Tu pedido ya va de camino con la agencia de transporte',
            'intro'       => 'Te confirmamos que tu pedido <strong>#{order_num}</strong> ya ha salido de nuestras instalaciones y se encuentra <strong>En tránsito</strong>.',
            'wa_text'     => "Hola {first_name}, ¡tu pedido *#{order_num}* de *EcoLitio* ya está *en tránsito*!{tracking_line}\n\nDetalles del pedido: {order_url}",
        ),
    );
}

function ecolitio_build_whatsapp_message_text($order, $status_slug)
{
    $specs = ecolitio_get_notifiable_status_specs();
    $st    = preg_replace('/^wc-/', '', strtolower(trim((string) $status_slug)));
    if (!isset($specs[$st])) {
        return '';
    }
    $first_name = trim((string) $order->get_billing_first_name()) ?: 'cliente';
    $order_num  = $order->get_order_number();
    $total_txt  = html_entity_decode(wp_strip_all_tags(wc_price((float) $order->get_total())), ENT_QUOTES, 'UTF-8');
    $order_url  = $order->get_view_order_url();
    $trk_line   = '';
    if (function_exists('ecolitio_tdp_get_order_shipping_data')) {
        $sh = ecolitio_tdp_get_order_shipping_data($order);
        if ($sh) {
            if (!empty($sh['transportista'])) $trk_line .= "\nTransportista: *" . $sh['transportista'] . '*';
            if (!empty($sh['numero_seguimiento'])) $trk_line .= "\nN.º seguimiento: `" . $sh['numero_seguimiento'] . '`';
            if (!empty($sh['url_seguimiento'])) $trk_line .= "\nSeguir envío: " . $sh['url_seguimiento'];
        }
    }
    return strtr($specs[$st]['wa_text'], array(
        '{first_name}'    => $first_name,
        '{order_num}'     => $order_num,
        '{total}'         => $total_txt,
        '{order_url}'     => $order_url,
        '{tracking_line}' => $trk_line,
    ));
}

function ecolitio_get_wa_click_to_chat_url($order, $status_slug = '')
{
    $cfg   = ecolitio_get_wa_config();
    $phone = ecolitio_normalize_phone_e164($order->get_billing_phone(), $cfg['default_cc']);
    if ($phone === '') {
        return '';
    }
    $st  = $status_slug !== '' ? $status_slug : $order->get_status();
    $msg = ecolitio_build_whatsapp_message_text($order, $st);
    if ($msg === '') {
        $msg = sprintf('Hola %s, te escribimos desde EcoLitio respecto a tu pedido #%s.', trim((string) $order->get_billing_first_name()) ?: 'cliente', $order->get_order_number());
    }
    return 'https://wa.me/' . rawurlencode($phone) . '?text=' . rawurlencode($msg);
}

function ecolitio_append_notification_log($entry)
{
    $logs = get_option(ECOLITIO_WA_LOGS_OPTION, array());
    if (!is_array($logs)) {
        $logs = array();
    }
    array_unshift($logs, $entry);
    if (count($logs) > 30) {
        $logs = array_slice($logs, 0, 30);
    }
    update_option(ECOLITIO_WA_LOGS_OPTION, $logs, false);
}

function ecolitio_build_status_email_html($order, $status_slug)
{
    $specs = ecolitio_get_notifiable_status_specs();
    $st    = preg_replace('/^wc-/', '', strtolower(trim((string) $status_slug)));
    if (!isset($specs[$st])) {
        return '';
    }
    $sp         = $specs[$st];
    $order_num  = $order->get_order_number();
    $first_name = trim((string) $order->get_billing_first_name());
    $greeting   = $first_name !== '' ? '¡Hola ' . esc_html($first_name) . '!' : '¡Hola!';
    $order_url  = $order->get_view_order_url();
    $order_date = $order->get_date_created() ? wp_date('d/m/Y', $order->get_date_created()->getTimestamp()) : wp_date('d/m/Y');
    $intro_html = str_replace('{order_num}', esc_html($order_num), $sp['intro']);

    $trk_html = '';
    if ($st === 'shipped' && function_exists('ecolitio_tdp_get_order_shipping_data')) {
        $sh = ecolitio_tdp_get_order_shipping_data($order);
        if ($sh) {
            $trk_html .= '<div style="background:#0b0f14;border:1.5px solid #b6e925;border-radius:12px;padding:16px 18px;margin:18px 0;color:#ffffff;">';
            $trk_html .= '<div style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:#b6e925;margin-bottom:8px;">SEGUIMIENTO DE TU ENVÍO</div>';
            if (!empty($sh['transportista'])) $trk_html .= '<p style="margin:0 0 6px;font-size:14px;color:#e2e8f0;"><strong style="color:#ffffff;">Transportista:</strong> ' . esc_html($sh['transportista']) . '</p>';
            if (!empty($sh['numero_seguimiento'])) $trk_html .= '<p style="margin:0 0 12px;font-size:14.5px;color:#e2e8f0;"><strong style="color:#ffffff;">N.º de seguimiento:</strong> <span style="background:#1e293b;color:#b6e925;padding:3px 9px;border-radius:5px;font-family:monospace;font-weight:700;">' . esc_html($sh['numero_seguimiento']) . '</span></p>';
            if (!empty($sh['url_seguimiento'])) $trk_html .= '<a href="' . esc_url($sh['url_seguimiento']) . '" target="_blank" style="display:inline-block;background:#b6e925;color:#0b0f14;text-decoration:none;font-weight:800;font-size:13.5px;padding:10px 18px;border-radius:8px;">Seguir mi envío &rarr;</a>';
            $trk_html .= '</div>';
        }
    }

    $rows_html = '';
    foreach ($order->get_items() as $item) {
        if (!is_a($item, 'WC_Order_Item_Product')) {
            continue;
        }
        $line_total = (float) $item->get_total() + (float) $item->get_total_tax();
        $rows_html .= '<tr>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #e2e8f0;font-size:13.5px;color:#0f172a;">' . esc_html($item->get_name()) . '</td>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #e2e8f0;font-size:13.5px;color:#334155;text-align:center;">' . (int) $item->get_quantity() . '</td>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #e2e8f0;font-size:13.5px;color:#0f172a;font-weight:700;text-align:right;">' . wp_kses_post(wc_price($line_total)) . '</td>'
            . '</tr>';
    }
    $grand_tot = (float) $order->get_total();

    $summary_html = '<div style="margin:20px 0 18px;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">'
        . '<div style="background:#f8fafc;padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:12px;font-weight:800;letter-spacing:0.6px;text-transform:uppercase;color:#334155;">RESUMEN DEL PEDIDO #' . esc_html($order_num) . ' · ' . esc_html($order_date) . '</div>'
        . '<table style="width:100%;border-collapse:collapse;">'
        . '<thead><tr style="background:#ffffff;">'
        . '<th style="padding:8px;border-bottom:1px solid #e2e8f0;font-size:11.5px;text-transform:uppercase;color:#64748b;text-align:left;">Producto</th>'
        . '<th style="padding:8px;border-bottom:1px solid #e2e8f0;font-size:11.5px;text-transform:uppercase;color:#64748b;text-align:center;">Ud.</th>'
        . '<th style="padding:8px;border-bottom:1px solid #e2e8f0;font-size:11.5px;text-transform:uppercase;color:#64748b;text-align:right;">Importe</th>'
        . '</tr></thead><tbody>' . $rows_html . '</tbody>'
        . '<tfoot><tr style="background:#f8fafc;"><td colspan="2" style="padding:11px 8px;font-size:15px;color:#0f172a;text-align:right;font-weight:800;">Total:</td>'
        . '<td style="padding:11px 8px;font-size:15px;color:#0f172a;text-align:right;font-weight:900;">' . wp_kses_post(wc_price($grand_tot)) . '</td></tr></tfoot></table></div>';

    return '<!DOCTYPE html><html lang="es"><body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
        . '<div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">'
        . '<div style="background:#0b0f14;padding:22px 24px;border-bottom:3px solid #b6e925;text-align:center;">'
        . '<div style="font-size:21px;font-weight:900;letter-spacing:0.6px;color:#ffffff;">ECO<span style="color:#b6e925;">LITIO</span></div>'
        . '<div style="font-size:12px;color:#cbd5e1;margin-top:4px;">' . esc_html($sp['subhead']) . '</div>'
        . '</div>'
        . '<div style="padding:26px 24px;">'
        . '<div style="margin-bottom:14px;"><span style="display:inline-block;background:' . esc_attr($sp['badge_bg']) . ';color:' . esc_attr($sp['badge_color']) . ';font-size:11.5px;font-weight:800;letter-spacing:0.6px;text-transform:uppercase;padding:5px 12px;border-radius:999px;">' . esc_html($sp['label']) . '</span></div>'
        . '<h2 style="margin:0 0 10px;font-size:20px;color:#0f172a;">' . $greeting . '</h2>'
        . '<p style="margin:0 0 14px;font-size:14.5px;line-height:1.58;color:#334155;">' . $intro_html . '</p>'
        . $trk_html
        . $summary_html
        . '<p style="margin:12px 0 20px;"><a href="' . esc_url($order_url) . '" style="display:inline-block;background:#0b0f14;color:#b6e925;text-decoration:none;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:8px;">Ver estado de mi pedido #' . esc_html($order_num) . ' &rarr;</a></p>'
        . '<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">'
        . '<p style="margin:0;font-size:12px;color:#64748b;">EcoLitio · Laboratorio de Baterías de Litio · <a href="https://ecolitio.com" style="color:#0f172a;">ecolitio.com</a></p>'
        . '</div></div></body></html>';
}

function ecolitio_dispatch_whatsapp_notification($order, $status_slug, $force = false)
{
    if (!is_a($order, 'WC_Order')) {
        $order = wc_get_order((int) $order);
    }
    if (!$order || !is_a($order, 'WC_Order')) {
        return array('ok' => false, 'mode' => 'invalid_order');
    }
    if ($order->get_meta('_tdp_silent_test', true) === '1' && $order->get_meta('_ecolitio_force_test_notify', true) !== '1') {
        return array('ok' => false, 'mode' => 'silent_test');
    }

    $st       = preg_replace('/^wc-/', '', strtolower(trim((string) $status_slug)));
    $meta_key = '_ecolitio_notified_wa_' . $st;
    if (!$force && $order->get_meta($meta_key, true)) {
        return array('ok' => true, 'mode' => 'already_sent');
    }

    $cfg   = ecolitio_get_wa_config();
    $phone = ecolitio_normalize_phone_e164($order->get_billing_phone(), $cfg['default_cc']);
    $text  = ecolitio_build_whatsapp_message_text($order, $st);
    $specs = ecolitio_get_notifiable_status_specs();
    $label = $specs[$st]['label'] ?? $st;

    if ($phone === '' || $text === '') {
        return array('ok' => false, 'mode' => 'missing_phone_or_template');
    }

    if (empty($cfg['enabled'])) {
        ecolitio_append_notification_log(array(
            'time'     => current_time('mysql'),
            'order_id' => $order->get_id(),
            'channel'  => 'whatsapp',
            'status'   => $label,
            'target'   => '+' . $phone,
            'ok'       => false,
            'detail'   => 'API WhatsApp desactivada (disponible envío 1 clic en el pedido)',
        ));
        return array('ok' => false, 'mode' => 'api_disabled', 'wa_me' => ecolitio_get_wa_click_to_chat_url($order, $st));
    }

    $ok     = false;
    $detail = '';
    if ($cfg['provider'] === 'meta_cloud' && !empty($cfg['meta_phone_id']) && !empty($cfg['meta_token'])) {
        $ver = preg_replace('/[^a-zA-Z0-9\.]/', '', (string) $cfg['meta_api_version']) ?: 'v21.0';
        $url = 'https://graph.facebook.com/' . $ver . '/' . rawurlencode($cfg['meta_phone_id']) . '/messages';
        if (!empty($cfg['meta_use_template']) && !empty($cfg['meta_template'])) {
            $body = array(
                'messaging_product' => 'whatsapp',
                'to'                => $phone,
                'type'              => 'template',
                'template'          => array(
                    'name'       => $cfg['meta_template'],
                    'language'   => array('code' => $cfg['meta_lang'] ?: 'es'),
                    'components' => array(
                        array(
                            'type'       => 'body',
                            'parameters' => array(
                                array('type' => 'text', 'text' => trim((string) $order->get_billing_first_name()) ?: 'cliente'),
                                array('type' => 'text', 'text' => (string) $order->get_order_number()),
                                array('type' => 'text', 'text' => $label),
                            ),
                        ),
                    ),
                ),
            );
        } else {
            $body = array(
                'messaging_product' => 'whatsapp',
                'recipient_type'    => 'individual',
                'to'                => $phone,
                'type'              => 'text',
                'text'              => array('preview_url' => true, 'body' => $text),
            );
        }
        $resp = wp_remote_post($url, array(
            'timeout' => 12,
            'headers' => array(
                'Authorization' => 'Bearer ' . $cfg['meta_token'],
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode($body),
        ));
        if (is_wp_error($resp)) {
            $detail = $resp->get_error_message();
        } else {
            $code   = (int) wp_remote_retrieve_response_code($resp);
            $ok     = ($code >= 200 && $code < 300);
            $detail = 'Meta HTTP ' . $code . ($ok ? ' OK' : ' ' . substr(wp_remote_retrieve_body($resp), 0, 140));
        }
    } elseif ($cfg['provider'] === 'webhook' && !empty($cfg['webhook_url'])) {
        $hdrs = array('Content-Type' => 'application/json; charset=utf-8');
        if (!empty($cfg['webhook_token'])) {
            $hdrs['Authorization'] = 'Bearer ' . $cfg['webhook_token'];
        }
        $resp = wp_remote_post($cfg['webhook_url'], array(
            'timeout' => 12,
            'headers' => $hdrs,
            'body'    => wp_json_encode(array(
                'site'       => 'ecolitio.com',
                'order_id'   => $order->get_id(),
                'order_num'  => $order->get_order_number(),
                'status'     => $st,
                'status_lbl' => $label,
                'phone'      => '+' . $phone,
                'phone_raw'  => $phone,
                'message'    => $text,
            )),
        ));
        if (is_wp_error($resp)) {
            $detail = $resp->get_error_message();
        } else {
            $code   = (int) wp_remote_retrieve_response_code($resp);
            $ok     = ($code >= 200 && $code < 300);
            $detail = 'Webhook HTTP ' . $code;
        }
    } else {
        $detail = 'Faltan credenciales del proveedor WhatsApp';
    }

    if ($ok) {
        $now = current_time('d/m/Y H:i');
        $order->update_meta_data($meta_key, $now);
        $order->add_order_note(sprintf('WhatsApp automático enviado al cliente (+%s) por estado «%s».', $phone, $label), 0, false);
        $order->save();
    }

    ecolitio_append_notification_log(array(
        'time'     => current_time('mysql'),
        'order_id' => $order->get_id(),
        'channel'  => 'whatsapp',
        'status'   => $label,
        'target'   => '+' . $phone,
        'ok'       => $ok,
        'detail'   => $detail,
    ));

    return array('ok' => $ok, 'detail' => $detail, 'phone' => '+' . $phone);
}

function ecolitio_dispatch_status_email($order, $status_slug, $force = false)
{
    if (!is_a($order, 'WC_Order')) {
        $order = wc_get_order((int) $order);
    }
    if (!$order || !is_a($order, 'WC_Order')) {
        return false;
    }
    if ($order->get_meta('_tdp_silent_test', true) === '1' && $order->get_meta('_ecolitio_force_test_notify', true) !== '1') {
        return false;
    }

    $st    = preg_replace('/^wc-/', '', strtolower(trim((string) $status_slug)));
    $specs = ecolitio_get_notifiable_status_specs();
    if (!isset($specs[$st])) {
        return false;
    }

    $meta_key = '_ecolitio_notified_email_' . $st;
    if (!$force && $order->get_meta($meta_key, true)) {
        return false;
    }

    $to = trim((string) $order->get_billing_email());
    if (!is_email($to)) {
        return false;
    }

    $subject = str_replace('{order_num}', $order->get_order_number(), $specs[$st]['subject']);
    $body    = ecolitio_build_status_email_html($order, $st);
    $headers = array('Content-Type: text/html; charset=UTF-8');
    $sent    = wp_mail($to, $subject, $body, $headers);

    if ($sent) {
        $now = current_time('d/m/Y H:i');
        $order->update_meta_data($meta_key, $now);
        $order->add_order_note(sprintf('Correo automático de estado «%s» enviado a %s.', $specs[$st]['label'], $to), 0, false);
        $order->save();
    }

    ecolitio_append_notification_log(array(
        'time'     => current_time('mysql'),
        'order_id' => $order->get_id(),
        'channel'  => 'email',
        'status'   => $specs[$st]['label'],
        'target'   => $to,
        'ok'       => (bool) $sent,
        'detail'   => $sent ? 'Enviado vía SMTP' : 'Error wp_mail',
    ));

    return (bool) $sent;
}

add_action('woocommerce_order_status_changed', 'ecolitio_on_order_status_changed_notify', 30, 4);
function ecolitio_on_order_status_changed_notify($order_id, $old_status, $new_status, $order = null)
{
    if ($old_status === $new_status) {
        return;
    }
    $st = preg_replace('/^wc-/', '', strtolower(trim((string) $new_status)));
    if (!in_array($st, array('received', 'manufacturing', 'repairing', 'awaiting-ship', 'shipped'), true)) {
        return;
    }
    $ord = is_a($order, 'WC_Order') ? $order : wc_get_order((int) $order_id);
    if (!$ord) {
        return;
    }
    ecolitio_dispatch_status_email($ord, $st, false);
    ecolitio_dispatch_whatsapp_notification($ord, $st, false);
}

// 4. Metabox lateral "Notificaciones · Correo y WhatsApp" en pedidos de EcoLitio
add_action('add_meta_boxes', 'ecolitio_register_wa_notifications_metabox', 35);
function ecolitio_register_wa_notifications_metabox()
{
    $screens = array('shop_order');
    if (function_exists('wc_get_page_screen_id')) {
        $hpos = wc_get_page_screen_id('shop-order');
        if ($hpos && !in_array($hpos, $screens, true)) {
            $screens[] = $hpos;
        }
    }
    foreach ($screens as $scr) {
        add_meta_box(
            'ecolitio_wa_notifications_box',
            'Notificaciones · Correo y WhatsApp',
            'ecolitio_render_wa_notifications_metabox',
            $scr,
            'side',
            'default'
        );
    }
}

function ecolitio_render_wa_notifications_metabox($post_or_order)
{
    $order = is_a($post_or_order, 'WC_Order')
        ? $post_or_order
        : (is_object($post_or_order) && !empty($post_or_order->ID) ? wc_get_order((int) $post_or_order->ID) : null);
    if (!$order) {
        return;
    }
    $cfg    = ecolitio_get_wa_config();
    $st     = $order->get_status();
    $phone  = ecolitio_normalize_phone_e164($order->get_billing_phone(), $cfg['default_cc']);
    $wa_url = ecolitio_get_wa_click_to_chat_url($order, $st);
    $specs  = ecolitio_get_notifiable_status_specs();

    echo '<p style="margin:0 0 8px;font-size:12px;color:#334155;"><strong>Teléfono cliente:</strong> ' . ($phone ? '<code>+' . esc_html($phone) . '</code>' : '<span style="color:#b91c1c;">Sin teléfono</span>') . '</p>';
    echo '<p style="margin:0 0 10px;font-size:11.5px;color:#475569;"><strong>API WhatsApp:</strong> ' . (!empty($cfg['enabled']) ? '<span style="color:#15803d;font-weight:700;">Activa (' . esc_html($cfg['provider']) . ')</span>' : '<span style="color:#b45309;font-weight:600;">Pendiente de token</span> · <a href="' . esc_url(admin_url('admin.php?page=ecolitio-notificaciones-wa')) . '">Configurar</a>') . '</p>';

    if ($wa_url) {
        echo '<p style="margin:0 0 10px;"><a class="ecolitio-wa-btn-1click" href="' . esc_attr($wa_url) . '" target="_blank" rel="noopener noreferrer">Enviar WhatsApp (1 clic) &rarr;</a></p>';
    }

    echo '<div style="border-top:1px solid #e2e8f0;padding-top:8px;font-size:11.5px;color:#475569;"><strong>Historial de avisos:</strong><ul style="margin:6px 0 0 16px;">';
    foreach ($specs as $slug => $sp) {
        $em_dt = $order->get_meta('_ecolitio_notified_email_' . $slug, true);
        $wa_dt = $order->get_meta('_ecolitio_notified_wa_' . $slug, true);
        echo '<li><strong>' . esc_html($sp['label']) . ':</strong> '
            . ($em_dt ? '<span style="color:#15803d;">Email &#10003;</span>' : '<span style="color:#94a3b8;">Email —</span>')
            . ' · '
            . ($wa_dt ? '<span style="color:#15803d;">WA &#10003;</span>' : '<span style="color:#94a3b8;">WA —</span>')
            . '</li>';
    }
    echo '</ul></div>';
}

// 5. Panel WP-Admin: WooCommerce -> Notificaciones WA
add_action('admin_menu', function () {
    add_submenu_page(
        'woocommerce',
        'Notificaciones Correo y WhatsApp · EcoLitio',
        'Notificaciones WA',
        'manage_woocommerce',
        'ecolitio-notificaciones-wa',
        'ecolitio_render_wa_settings_page'
    );
}, 65);

add_action('admin_init', function () {
    if (!is_admin() || empty($_POST['ecolitio_wa_save_nonce'])) {
        return;
    }
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ecolitio_wa_save_nonce'])), 'ecolitio_wa_save_cfg')) {
        return;
    }
    $cfg = array(
        'enabled'           => !empty($_POST['wa_enabled']),
        'provider'          => in_array($_POST['wa_provider'] ?? 'meta_cloud', array('meta_cloud', 'webhook'), true) ? sanitize_text_field(wp_unslash($_POST['wa_provider'])) : 'meta_cloud',
        'default_cc'        => preg_replace('/\D+/', '', (string) ($_POST['wa_default_cc'] ?? '34')) ?: '34',
        'meta_phone_id'     => sanitize_text_field(wp_unslash($_POST['wa_meta_phone_id'] ?? '')),
        'meta_token'        => trim(sanitize_text_field(wp_unslash($_POST['wa_meta_token'] ?? ''))),
        'meta_api_version'  => sanitize_text_field(wp_unslash($_POST['wa_meta_api_version'] ?? 'v21.0')),
        'meta_use_template' => !empty($_POST['wa_meta_use_template']),
        'meta_template'     => sanitize_text_field(wp_unslash($_POST['wa_meta_template'] ?? '')),
        'meta_lang'         => sanitize_text_field(wp_unslash($_POST['wa_meta_lang'] ?? 'es')),
        'webhook_url'       => esc_url_raw(trim(wp_unslash($_POST['wa_webhook_url'] ?? ''))),
        'webhook_token'     => trim(sanitize_text_field(wp_unslash($_POST['wa_webhook_token'] ?? ''))),
        'statuses'          => array('received', 'manufacturing', 'repairing', 'awaiting-ship', 'shipped'),
    );
    update_option(ECOLITIO_WA_CONFIG_OPTION, $cfg, false);
    wp_safe_redirect(admin_url('admin.php?page=ecolitio-notificaciones-wa&saved=1'));
    exit;
});

function ecolitio_render_wa_settings_page()
{
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Sin permisos.');
    }
    $cfg  = ecolitio_get_wa_config();
    $logs = get_option(ECOLITIO_WA_LOGS_OPTION, array());
    ?>
    <div class="wrap">
        <h1>Notificaciones Automáticas (Correo + WhatsApp) · EcoLitio</h1>
        <?php if (!empty($_GET['saved'])) : ?>
            <div class="notice notice-success is-dismissible"><p>Configuración guardada correctamente.</p></div>
        <?php endif; ?>
        <p style="max-width:820px;font-size:13.5px;color:#334155;">
            Al cambiar un pedido a <strong>Recibido</strong>, <strong>En fabricación</strong>, <strong>En reparación</strong>, <strong>En espera de envío</strong> o <strong>En tránsito</strong>, WooCommerce envía automáticamente un correo HTML de marca EcoLitio (vía Easy WP SMTP) y dispara el aviso de WhatsApp si la API está activa abajo. Mientras no haya token de API, cada pedido dispone del botón <strong>Enviar WhatsApp (1 clic)</strong> con el mensaje listo.
        </p>
        <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);gap:24px;margin-top:18px;align-items:start;">
            <form method="post" style="background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:20px;">
                <?php wp_nonce_field('ecolitio_wa_save_cfg', 'ecolitio_wa_save_nonce'); ?>
                <h2 style="margin-top:0;">Conector WhatsApp API</h2>
                <p><label><input type="checkbox" name="wa_enabled" value="1" <?php checked(!empty($cfg['enabled'])); ?>> <strong>Activar envío automático por API de WhatsApp</strong></label></p>
                <p>
                    <label><strong>Proveedor</strong></label><br>
                    <select name="wa_provider" style="width:100%;">
                        <option value="meta_cloud" <?php selected($cfg['provider'], 'meta_cloud'); ?>>Meta WhatsApp Cloud API (Oficial)</option>
                        <option value="webhook" <?php selected($cfg['provider'], 'webhook'); ?>>Webhook JSON (Evolution API / UltraMsg / n8n / Make)</option>
                    </select>
                </p>
                <p><label><strong>Prefijo país por defecto</strong></label><br><input type="text" name="wa_default_cc" value="<?php echo esc_attr($cfg['default_cc']); ?>" style="width:120px;"></p>
                <hr>
                <h3 style="margin:10px 0 8px;">Meta WhatsApp Cloud API</h3>
                <p><label>Phone Number ID</label><br><input type="text" name="wa_meta_phone_id" value="<?php echo esc_attr($cfg['meta_phone_id']); ?>" style="width:100%;" placeholder="Ej. 123456789012345"></p>
                <p><label>Permanent Access Token</label><br><input type="password" name="wa_meta_token" value="<?php echo esc_attr($cfg['meta_token']); ?>" style="width:100%;" placeholder="EAA..."></p>
                <p><label>Versión Graph API</label><br><input type="text" name="wa_meta_api_version" value="<?php echo esc_attr($cfg['meta_api_version']); ?>" style="width:120px;"></p>
                <p><label><input type="checkbox" name="wa_meta_use_template" value="1" <?php checked(!empty($cfg['meta_use_template'])); ?>> Usar plantilla aprobada de Meta</label></p>
                <p><label>Nombre de plantilla Meta (3 variables: nombre, pedido, estado)</label><br><input type="text" name="wa_meta_template" value="<?php echo esc_attr($cfg['meta_template']); ?>" style="width:100%;" placeholder="ecolitio_estado_pedido"></p>
                <p><label>Idioma plantilla</label><br><input type="text" name="wa_meta_lang" value="<?php echo esc_attr($cfg['meta_lang']); ?>" style="width:100px;"></p>
                <hr>
                <h3 style="margin:10px 0 8px;">Modo Webhook JSON (Alternativo)</h3>
                <p><label>URL del Webhook</label><br><input type="url" name="wa_webhook_url" value="<?php echo esc_attr($cfg['webhook_url']); ?>" style="width:100%;" placeholder="https://..."></p>
                <p><label>Bearer Token (opcional)</label><br><input type="password" name="wa_webhook_token" value="<?php echo esc_attr($cfg['webhook_token']); ?>" style="width:100%;"></p>
                <button type="submit" class="button button-primary">Guardar configuración</button>
            </form>
            <div style="background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:20px;">
                <h2 style="margin-top:0;">Últimos avisos enviados (Correo y WhatsApp)</h2>
                <table class="widefat striped" style="font-size:12px;">
                    <thead><tr><th>Fecha</th><th>Pedido</th><th>Canal</th><th>Estado</th><th>Destino</th><th>Resultado</th></tr></thead>
                    <tbody>
                    <?php if (empty($logs)) : ?>
                        <tr><td colspan="6">Todavía no hay envíos registrados.</td></tr>
                    <?php else : ?>
                        <?php foreach (array_slice((array) $logs, 0, 20) as $lg) : ?>
                            <tr>
                                <td><?php echo esc_html((string) ($lg['time'] ?? '')); ?></td>
                                <td>#<?php echo (int) ($lg['order_id'] ?? 0); ?></td>
                                <td><code><?php echo esc_html((string) ($lg['channel'] ?? '')); ?></code></td>
                                <td><?php echo esc_html((string) ($lg['status'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($lg['target'] ?? '')); ?></td>
                                <td style="color:<?php echo !empty($lg['ok']) ? '#15803d' : '#b45309'; ?>;font-weight:600;"><?php echo esc_html((string) ($lg['detail'] ?? '')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}
/* ECOLITIO_EXTENDED_STATUSES_AND_NOTIFICATIONS_END */

/* ECOLITIO_TALLERES_AFILIADOS_MINIMAL_START */
/**
 * Check whether the current request is the /talleres-afiliados/ page (ID 3763).
 *
 * @return bool
 */
function ecolitio_is_talleres_afiliados_page()
{
    return function_exists('is_page') && (is_page(3763) || is_page('talleres-afiliados'));
}

/**
 * Add scoped body class `eco-public-talleres` on /talleres-afiliados/.
 */
add_filter('body_class', 'ecolitio_add_talleres_afiliados_body_class', 25);
function ecolitio_add_talleres_afiliados_body_class($classes)
{
    if (ecolitio_is_talleres_afiliados_page()) {
        $classes[] = 'eco-public-talleres';
    }
    return $classes;
}

/**
 * Partner portal directory definitions.
 *
 * @return array<int, array<string, string>>
 */
function ecolitio_get_talleres_afiliados_partners()
{
    return array(
        array(
            'slug'       => 'sabway',
            'role'       => 'taller_sabway',
            'name'       => 'Sabway',
            'login_url'  => home_url('/sabway-login/'),
            'logo_url'   => home_url('/wp-content/uploads/2026/01/Logo-Sabway-Blanco.svg'),
            'card_class' => 'is-sabway',
        ),
        array(
            'slug'       => 'taller-del-patinete',
            'role'       => 'taller_del_patinete',
            'name'       => 'Taller del Patinete',
            'login_url'  => home_url('/taller-del-patinete-login/'),
            'logo_url'   => home_url('/wp-content/uploads/2026/02/Logo-TDP-394@3x.webp'),
            'card_class' => 'is-tdp',
        ),
        array(
            'slug'       => 'ecolife',
            'role'       => 'taller_ecolife',
            'name'       => 'EcoLife Scooters',
            'login_url'  => home_url('/taller-ecolife-login/'),
            'logo_url'   => home_url('/wp-content/uploads/2026/04/Logo-nuevo-ecolife-blanco-e1778774453770.png'),
            'card_class' => 'is-ecolife',
        ),
    );
}

/**
 * Render the refined centered /talleres-afiliados/ selector markup.
 *
 * @return string
 */
function ecolitio_render_talleres_afiliados_markup()
{
    $partners    = ecolitio_get_talleres_afiliados_partners();
    $account_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/mi-cuenta/');
    $active_role = '';
    $active_name = '';

    if (is_user_logged_in()) {
        $u = wp_get_current_user();
        if ($u && !empty($u->roles)) {
            foreach ($partners as $pt) {
                if (in_array($pt['role'], (array) $u->roles, true)) {
                    $active_role = $pt['role'];
                    $active_name = $pt['name'];
                    break;
                }
            }
        }
    }

    $wa_url = 'https://wa.me/34603971543?text=' . rawurlencode('Hola, quiero información para dar de alta mi taller como afiliado en EcoLitio.');

    ob_start();
    ?>
    <section class="eco-talleres-shell" aria-label="Talleres Afiliados EcoLitio">
        <div class="eco-talleres-wrap">
            <header class="eco-talleres-head">
                <h1 class="eco-talleres-title">Talleres <span class="eco-lime-text">Afiliados</span></h1>
                <span class="eco-talleres-rule" aria-hidden="true"></span>
                <p class="eco-talleres-lead">Selecciona tu taller para acceder a tu zona profesional</p>
            </header>

            <?php if ($active_role !== '') :
                $logout_url = wp_logout_url(home_url('/talleres-afiliados/'));
            ?>
                <div class="eco-talleres-session">
                    <div class="eco-talleres-session__info">
                        <span class="eco-talleres-session__dot" aria-hidden="true"></span>
                        <span>Sesión activa: <strong><?php echo esc_html($active_name); ?></strong></span>
                    </div>
                    <div class="eco-talleres-session__actions">
                        <a href="<?php echo esc_url($account_url); ?>" class="eco-talleres-session__btn">Ir a mi panel →</a>
                        <a href="<?php echo esc_url($logout_url); ?>" class="eco-talleres-session__logout">Cerrar sesión</a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="eco-talleres-grid">
                <?php foreach ($partners as $pt) :
                    $is_current = ($active_role === $pt['role']);
                    $href       = $is_current ? $account_url : $pt['login_url'];
                ?>
                    <a
                        href="<?php echo esc_url($href); ?>"
                        class="eco-taller-card <?php echo esc_attr($pt['card_class']); ?> <?php echo $is_current ? 'is-active-partner' : ''; ?>"
                        aria-label="Acceder a <?php echo esc_attr($pt['name']); ?>"
                    >
                        <div class="eco-taller-card__logo">
                            <img
                                src="<?php echo esc_url($pt['logo_url']); ?>"
                                alt="<?php echo esc_attr($pt['name']); ?>"
                                decoding="async"
                            >
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="eco-talleres-subfoot">
                <span>¿Quieres afiliar tu taller?</span>
                <a href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener noreferrer">Contactar con EcoLitio →</a>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

/**
 * Override Elementor content on /talleres-afiliados/ (Page 3763).
 */
add_filter('the_content', 'ecolitio_override_talleres_afiliados_content', 99);
function ecolitio_override_talleres_afiliados_content($content)
{
    if (!ecolitio_is_talleres_afiliados_page() || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    return ecolitio_render_talleres_afiliados_markup();
}

/**
 * Clean SEO Document Title for /talleres-afiliados/.
 */
add_filter('pre_get_document_title', 'ecolitio_talleres_afiliados_seo_title', 100);
add_filter('aioseo_title', 'ecolitio_talleres_afiliados_seo_title', 100);
function ecolitio_talleres_afiliados_seo_title($title)
{
    if (ecolitio_is_talleres_afiliados_page()) {
        return 'Talleres Afiliados | EcoLitio';
    }
    return $title;
}

add_action('wp_head', 'ecolitio_inline_talleres_afiliados_styles', 999);
function ecolitio_inline_talleres_afiliados_styles()
{
    if (!ecolitio_is_talleres_afiliados_page()) {
        return;
    }
    ?>
    <style id="ecolitio-talleres-afiliados-css">
/**
 * EcoLitio Talleres Afiliados / Zona Taller (/talleres-afiliados/, Page ID 3763)
 *
 * Faithful evolution of the original centered 3-brand-card gateway:
 *   - Clean centered heading with proper fixed-header clearance on desktop & mobile.
 *   - Brand-tinted refined dark studio cards (Sabway ruby/crimson, Taller del Patinete
 *     & EcoLife deep olive-lime glow) with zero extra text clutter.
 *
 * @package Ecolitio
 * @since   1.5.2
 */

body.eco-public-talleres {
    background-color: #0A0C10 !important;
    color: #F4F5F7;
}

body.eco-public-talleres #post-3763 > .entry-header,
body.eco-public-talleres .page-id-3763 .entry-header,
body.eco-public-talleres .woocommerce-breadcrumb,
body.eco-public-talleres .storefront-breadcrumb,
body.eco-public-talleres #secondary {
    display: none !important;
}

body.eco-public-talleres #primary,
body.eco-public-talleres .content-area,
body.eco-public-talleres .site-main,
body.eco-public-talleres #post-3763,
body.eco-public-talleres #post-3763 > .entry-content {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    float: none !important;
}

.eco-talleres-shell {
    width: 100%;
    min-height: calc(100vh - 220px);
    display: flex;
    align-items: center;
    justify-content: center;
    background:
        radial-gradient(ellipse 60% 42% at 50% 18%, rgba(182, 233, 37, 0.05) 0%, transparent 72%),
        #0A0C10;
    font-family: "Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

.eco-talleres-wrap {
    width: 100%;
    max-width: 1120px;
    margin: 0 auto;
    padding: 132px 28px 116px;
    box-sizing: border-box;
    text-align: center;
}

/* ============================================================================
   1. CENTERED CLEAN HEADER (FLAGSHIP ECOLITIO TYPOGRAPHY)
   ============================================================================ */
.eco-talleres-head {
    margin: 0 auto 46px;
    max-width: 640px;
}

.eco-talleres-title {
    font-family: "Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important;
    font-size: clamp(2.35rem, 3.8vw, 3.3rem) !important;
    font-weight: 700 !important;
    letter-spacing: -0.035em !important;
    line-height: 1.08 !important;
    color: #FFFFFF !important;
    margin: 0 !important;
    -webkit-font-smoothing: antialiased;
    text-rendering: optimizeLegibility;
}

.eco-talleres-title .eco-lime-text {
    color: #B6E925 !important;
    text-shadow: 0 0 34px rgba(182, 233, 37, 0.18);
}

.eco-talleres-rule {
    display: block;
    width: 52px;
    height: 2px;
    margin: 18px auto 16px;
    border-radius: 999px;
    background: linear-gradient(90deg, transparent 0%, #B6E925 50%, transparent 100%);
    opacity: 0.85;
}

.eco-talleres-lead {
    font-size: 0.96rem;
    font-weight: 400;
    line-height: 1.55;
    color: #8E97A8;
    margin: 0;
}

/* ============================================================================
   2. ACTIVE B2B SESSION BAR (ONLY WHEN ALREADY LOGGED IN AS A PARTNER)
   ============================================================================ */
.eco-talleres-session {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 14px 20px;
    padding: 11px 18px;
    margin: 0 auto 30px;
    background: rgba(182, 233, 37, 0.07);
    border: 1px solid rgba(182, 233, 37, 0.30);
    border-radius: 999px;
    font-size: 0.88rem;
    color: #E2E8F0;
}

.eco-talleres-session__info {
    display: inline-flex;
    align-items: center;
    gap: 9px;
}

.eco-talleres-session__dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #B6E925;
    box-shadow: 0 0 10px rgba(182, 233, 37, 0.75);
}

.eco-talleres-session__actions {
    display: inline-flex;
    align-items: center;
    gap: 14px;
}

.eco-talleres-session__btn {
    background: #B6E925;
    color: #0A0C10 !important;
    font-size: 0.80rem;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 999px;
    text-decoration: none !important;
}

.eco-talleres-session__logout {
    font-size: 0.80rem;
    color: #94A3B8 !important;
    text-decoration: none !important;
}

.eco-talleres-session__logout:hover {
    color: #FFFFFF !important;
}

/* ============================================================================
   3. 3 BRAND-TINTED CARDS (CLEAN, ICONIC, ZERO CLUTTER)
   ============================================================================ */
.eco-talleres-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}

.eco-taller-card {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 176px;
    padding: 28px 30px;
    border-radius: 16px;
    text-decoration: none !important;
    box-sizing: border-box;
    overflow: hidden;
    transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1),
                border-color 0.24s ease,
                box-shadow 0.24s ease,
                background 0.24s ease;
}

/* Subtle top specular edge */
.eco-taller-card::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.06) 0%, transparent 48%);
    pointer-events: none;
}

/* Brand 1: SABWAY — Deep Refined Crimson */
.eco-taller-card.is-sabway {
    background:
        radial-gradient(ellipse 85% 90% at 50% 45%, rgba(168, 29, 36, 0.42) 0%, rgba(46, 14, 17, 0.92) 72%, #1D0B0E 100%);
    border: 1px solid rgba(239, 68, 68, 0.28);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.38);
}

.eco-taller-card.is-sabway:hover,
.eco-taller-card.is-sabway:focus-visible {
    transform: translateY(-4px);
    border-color: rgba(248, 113, 113, 0.65);
    box-shadow: 0 22px 44px rgba(153, 27, 27, 0.32), 0 0 0 1px rgba(248, 113, 113, 0.18);
    outline: none;
}

/* Brand 2: TALLER DEL PATINETE — Deep Refined Lime-Olive */
.eco-taller-card.is-tdp {
    background:
        radial-gradient(ellipse 85% 90% at 50% 45%, rgba(110, 152, 24, 0.40) 0%, rgba(33, 44, 14, 0.92) 72%, #151C0B 100%);
    border: 1px solid rgba(163, 230, 53, 0.28);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.38);
}

.eco-taller-card.is-tdp:hover,
.eco-taller-card.is-tdp:focus-visible {
    transform: translateY(-4px);
    border-color: rgba(182, 233, 37, 0.72);
    box-shadow: 0 22px 44px rgba(101, 163, 13, 0.28), 0 0 0 1px rgba(182, 233, 37, 0.20);
    outline: none;
}

/* Brand 3: ECOLIFE SCOOTERS — Deep Electric Lime-Charcoal */
.eco-taller-card.is-ecolife {
    background:
        radial-gradient(ellipse 85% 90% at 50% 45%, rgba(122, 166, 20, 0.36) 0%, rgba(28, 39, 13, 0.93) 72%, #13190B 100%);
    border: 1px solid rgba(182, 233, 37, 0.26);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.38);
}

.eco-taller-card.is-ecolife:hover,
.eco-taller-card.is-ecolife:focus-visible {
    transform: translateY(-4px);
    border-color: rgba(182, 233, 37, 0.72);
    box-shadow: 0 22px 44px rgba(132, 204, 22, 0.28), 0 0 0 1px rgba(182, 233, 37, 0.20);
    outline: none;
}

.eco-taller-card.is-active-partner {
    box-shadow: 0 0 0 2px rgba(182, 233, 37, 0.75), 0 18px 36px rgba(0, 0, 0, 0.45);
}

.eco-taller-card__logo {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
}

.eco-taller-card:hover .eco-taller-card__logo {
    transform: scale(1.04);
}

.eco-taller-card__logo img {
    display: block;
    width: auto;
    height: auto;
    object-fit: contain;
    filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.35));
}

.eco-taller-card.is-sabway .eco-taller-card__logo img {
    max-height: 62px;
    max-width: 220px;
}

.eco-taller-card.is-tdp .eco-taller-card__logo img {
    max-height: 36px;
    max-width: 258px;
}

.eco-taller-card.is-ecolife .eco-taller-card__logo img {
    max-height: 30px;
    max-width: 248px;
}

/* ============================================================================
   4. QUIET CENTERED B2B CONTACT LINK
   ============================================================================ */
.eco-talleres-subfoot {
    margin-top: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 0.85rem;
    color: #6E7686;
}

.eco-talleres-subfoot a {
    color: #C8D0DC !important;
    font-weight: 500;
    text-decoration: none !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    padding-bottom: 1px;
    transition: color 0.18s ease, border-color 0.18s ease;
}

.eco-talleres-subfoot a:hover {
    color: #B6E925 !important;
    border-color: rgba(182, 233, 37, 0.6);
}

/* ============================================================================
   5. RESPONSIVE (TABLET & MOBILE — CLEAN HEADER CLEARANCE)
   ============================================================================ */
@media (max-width: 960px) {
    .eco-talleres-wrap {
        padding: 112px 22px 84px;
    }

    .eco-talleres-grid {
        grid-template-columns: 1fr;
        max-width: 440px;
        margin: 0 auto;
        gap: 16px;
    }

    .eco-taller-card {
        height: 146px;
        padding: 24px 24px;
    }

    .eco-talleres-head {
        margin-bottom: 34px;
    }
}

@media (max-width: 520px) {
    .eco-talleres-wrap {
        padding: 104px 18px 72px;
    }

    .eco-taller-card {
        height: 134px;
    }

    .eco-taller-card.is-sabway .eco-taller-card__logo img {
        max-height: 52px;
        max-width: 190px;
    }

    .eco-taller-card.is-tdp .eco-taller-card__logo img {
        max-height: 30px;
        max-width: 230px;
    }

    .eco-taller-card.is-ecolife .eco-taller-card__logo img {
        max-height: 25px;
        max-width: 225px;
    }
}
    </style>
    <?php
}
/* ECOLITIO_TALLERES_AFILIADOS_MINIMAL_END */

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

/* ECOLITIO_MEDIDA_DUAL_MOTOR_FIX_START */
add_action('wp_footer', 'ecolitio_patch_dual_motor_payload', 999);
function ecolitio_patch_dual_motor_payload()
{
    ?>
    <script id="ecolitio-medida-dual-motor-fix">
    (function () {
        if (!document.querySelector('.sabway-form') || !window.fetch || window.__ecoDualMotorPatched) {
            return;
        }
        window.__ecoDualMotorPatched = true;
        var origFetch = window.fetch.bind(window);
        window.fetch = function (input, init) {
            try {
                if (init && init.body instanceof FormData && init.body.get('action') === 'custom_batery_add_to_cart') {
                    var checked = document.querySelector('.sabway-form input[name="cantidad-motores"]:checked');
                    if (checked) {
                        var isDual = /dual/i.test(checked.value) || parseInt(checked.value, 10) === 2;
                        init.body.set('cantidad_motores', isDual ? '2' : '1');
                    }
                }
            } catch (e) {}
            return origFetch(input, init);
        };
    })();
    </script>
    <?php
}
/* ECOLITIO_MEDIDA_DUAL_MOTOR_FIX_END */

/* ECOLITIO_ECOLIFE_BRIDGE_API_START */
/**
 * EcoLitio <-> EcoLife Scooters — API REST & Webhook Bridge (Baterías Estándar PVP + Batería a Medida PVP)
 * Namespace: ecolitio-ecolife/v1
 * - GET  /catalogo-estandar        : Catálogo PVP en vivo (5 baterías estándar + bloque custom_battery a medida)
 * - GET  /catalogo-medida          : Catálogo específico de Batería a medida (#4616, 48 variaciones + opciones)
 * - POST /pedidos                  : Crea pedido de fábrica idempotente desde checkout de EcoLife (estándar y/o a medida)
 * - GET  /pedidos/(?P<ref>...)     : Consulta estado y seguimiento del pedido en EcoLitio
 * - POST /pedidos/(?P<ref>...)/cancelar : Cancela pedido si aún no está en tránsito/completado
 * - Webhook automático de vuelta hacia EcoLife al cambiar estado o tracking.
 */

if ( ! defined( 'ECOLITIO_ECOLIFE_API_NS' ) ) {
    define( 'ECOLITIO_ECOLIFE_API_NS', 'ecolitio-ecolife/v1' );
}
if ( ! defined( 'ECOLITIO_ECOLIFE_OPT_CONFIG' ) ) {
    define( 'ECOLITIO_ECOLIFE_OPT_CONFIG', 'ecolitio_ecolife_bridge_config' );
}
if ( ! defined( 'ECOLITIO_ECOLIFE_OPT_LOG' ) ) {
    define( 'ECOLITIO_ECOLIFE_OPT_LOG', 'ecolitio_ecolife_bridge_log' );
}

function ecolitio_ecolife_get_config() {
    $defaults = array(
        'enabled'                 => 1,
        'api_key_hash'            => '',
        'api_key_hint'            => '',
        'webhook_url'             => 'https://ecolifescooters.com/wp-json/ecolife-ecolitio/v1/webhook',
        'webhook_secret'          => '',
        'suppress_customer_email' => 1,
    );
    $cfg = get_option( ECOLITIO_ECOLIFE_OPT_CONFIG, array() );
    return wp_parse_args( is_array( $cfg ) ? $cfg : array(), $defaults );
}

function ecolitio_ecolife_append_log( $entry ) {
    $logs = get_option( ECOLITIO_ECOLIFE_OPT_LOG, array() );
    if ( ! is_array( $logs ) ) {
        $logs = array();
    }
    $entry['time'] = current_time( 'mysql' );
    array_unshift( $logs, $entry );
    if ( count( $logs ) > 50 ) {
        $logs = array_slice( $logs, 0, 50 );
    }
    update_option( ECOLITIO_ECOLIFE_OPT_LOG, $logs, false );
}

function ecolitio_ecolife_verify_request_auth( WP_REST_Request $request ) {
    $cfg = ecolitio_ecolife_get_config();
    if ( empty( $cfg['enabled'] ) || empty( $cfg['api_key_hash'] ) ) {
        return new WP_Error( 'bridge_disabled', 'Integración EcoLife desactivada o sin clave API configurada.', array( 'status' => 503 ) );
    }
    $token = trim( (string) $request->get_header( 'X-EcoLitio-Key' ) );
    if ( $token === '' ) {
        $auth = trim( (string) $request->get_header( 'Authorization' ) );
        if ( stripos( $auth, 'Bearer ' ) === 0 ) {
            $token = trim( substr( $auth, 7 ) );
        }
    }
    if ( $token === '' ) {
        return new WP_Error( 'missing_token', 'Falta cabecera X-EcoLitio-Key o Authorization Bearer.', array( 'status' => 401 ) );
    }
    $hash = hash( 'sha256', $token );
    if ( ! hash_equals( (string) $cfg['api_key_hash'], $hash ) ) {
        return new WP_Error( 'invalid_token', 'Clave API no válida.', array( 'status' => 403 ) );
    }
    return true;
}

/**
 * Devuelve los IDs de las baterías estándar públicas B2C (PVP) en EcoLitio.
 * Excluye explícitamente productos B2B (Sabway, Taller del Patinete, Ecolife B2B), Batería a medida y Reparación.
 */
function ecolitio_ecolife_get_standard_b2c_battery_ids() {
    $core_ids = array( 2317, 2329, 2340, 2351, 2362 ); // 24V, 36V, 48V, 52V, 60V PVP oficiales
    $valid = array();

    $q = wc_get_products( array(
        'status'   => 'publish',
        'type'     => 'variable',
        'category' => array( 'baterias' ),
        'limit'    => 100,
    ) );
    foreach ( $q as $prod ) {
        if ( ! is_a( $prod, 'WC_Product' ) ) {
            continue;
        }
        $pid     = $prod->get_id();
        $low     = strtolower( $prod->get_name() . ' ' . $prod->get_slug() );
        $cats    = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'slugs' ) );
        $cat_str = is_array( $cats ) ? strtolower( implode( ' ', $cats ) ) : '';

        if ( preg_match( '/sabway|taller|ecolife|medida|repara/i', $low . ' ' . $cat_str ) ) {
            continue;
        }
        if ( preg_match( '/\b(12|24|36|48|52|60|72)\s*v\b/i', $prod->get_name() ) || in_array( $pid, $core_ids, true ) ) {
            $valid[] = $pid;
        }
    }

    if ( empty( $valid ) ) {
        $valid = $core_ids;
    }

    usort( $valid, function( $a, $b ) {
        $pa = wc_get_product( $a );
        $pb = wc_get_product( $b );
        $va = ( $pa && preg_match( '/(\d{2})\s*V/i', $pa->get_name(), $ma ) ) ? (int) $ma[1] : 999;
        $vb = ( $pb && preg_match( '/(\d{2})\s*V/i', $pb->get_name(), $mb ) ) ? (int) $mb[1] : 999;
        return $va <=> $vb;
    } );

    return array_values( array_unique( $valid ) );
}

/**
 * Devuelve el ID del producto público B2C «Batería a medida» (#4616) en EcoLitio.
 * Excluye explícitamente versiones B2B (Sabway, Taller del Patinete, Ecolife B2B).
 */
function ecolitio_ecolife_get_custom_b2c_battery_id() {
    $primary = wc_get_product( 4616 );
    if ( $primary && $primary->get_status() === 'publish' && $primary->is_type( 'variable' ) ) {
        return 4616;
    }
    $q = wc_get_products( array(
        'status' => 'publish',
        'type'   => 'variable',
        'slug'   => 'bateria-medida',
        'limit'  => 5,
    ) );
    foreach ( $q as $prod ) {
        if ( ! is_a( $prod, 'WC_Product' ) ) {
            continue;
        }
        $low = strtolower( $prod->get_name() . ' ' . $prod->get_slug() );
        if ( ! preg_match( '/sabway|taller|ecolife/i', $low ) ) {
            return $prod->get_id();
        }
    }
    return 0;
}

/**
 * Serializa la ficha completa de «Batería a medida» (48 variaciones V x Ah, precios PVP exactos,
 * medios de estudio, conectores y opciones del configurador).
 */
function ecolitio_ecolife_build_custom_battery_payload( $pid = 0 ) {
    if ( ! $pid ) {
        $pid = ecolitio_ecolife_get_custom_b2c_battery_id();
    }
    if ( ! $pid ) {
        return null;
    }
    $product = wc_get_product( $pid );
    if ( ! $product || ! $product->is_type( 'variable' ) || $product->get_status() !== 'publish' ) {
        return null;
    }

    $uploads_base = trailingslashit( home_url( '/wp-content/uploads/2026/11' ) );
    $theme_assets = trailingslashit( get_stylesheet_directory_uri() . '/assets' );

    $studio_media = array(
        'initial'  => $uploads_base . 'ecolitio-bateria-medida-estudio.jpg',
        'v12'      => $uploads_base . 'ecolitio-medida-pack-compacto.jpg',
        'v24'      => $uploads_base . 'ecolitio-medida-pack-24v.jpg',
        'v36'      => $uploads_base . 'ecolitio-bateria-medida-estudio.jpg',
        'v48'      => $uploads_base . 'ecolitio-medida-pack-48v.jpg',
        'v52'      => $uploads_base . 'ecolitio-medida-pack-52v.jpg',
        'v60'      => $uploads_base . 'ecolitio-medida-pack-alta-capacidad.jpg',
        'internal' => $uploads_base . 'ecolitio-medida-ubicacion-interna.jpg',
        'external' => $uploads_base . 'ecolitio-medida-ubicacion-externa.jpg',
    );

    $featured_url = $studio_media['initial'];
    if ( $product->get_image_id() ) {
        $orig_img = wp_get_attachment_url( $product->get_image_id() );
        if ( ! $featured_url && $orig_img ) {
            $featured_url = $orig_img;
        }
    }

    $variations = array();
    $voltages   = array();
    $amperages  = array();

    foreach ( $product->get_children() as $vid ) {
        $var = wc_get_product( $vid );
        if ( ! $var || $var->get_status() !== 'publish' ) {
            continue;
        }
        $attrs = $var->get_attributes();
        $volt  = '';
        $amp   = '';
        foreach ( $attrs as $ak => $av ) {
            if ( stripos( $ak, 'volt' ) !== false ) {
                $volt = trim( (string) $av );
            } elseif ( stripos( $ak, 'amper' ) !== false ) {
                $amp = trim( (string) $av );
            }
        }
        $reg_p  = (float) $var->get_regular_price();
        $sale_p = $var->get_sale_price() !== '' ? (float) $var->get_sale_price() : null;
        $eff_p  = (float) $var->get_price();
        if ( $volt === '' || $amp === '' || $eff_p <= 0 ) {
            continue;
        }
        $volt_num = (int) preg_replace( '/\D+/', '', $volt );
        $amp_num  = (float) str_replace( ',', '.', preg_replace( '/[^0-9,\.]/', '', $amp ) );

        $sku_gen = $var->get_sku();
        if ( $sku_gen === '' ) {
            $sku_gen = 'ECOLITIO-MEDIDA-' . strtoupper( preg_replace( '/[^0-9A-Za-z]+/', '', $volt ) ) . '-' . strtoupper( preg_replace( '/[^0-9A-Za-z\.]+/', '', str_replace( ',', '.', $amp ) ) );
        }

        $voltages[ $volt_num ] = $volt;
        $amperages[ (string) $amp_num ] = $amp;

        $variations[] = array(
            'ecolitio_variation_id' => $vid,
            'voltios'               => $volt,
            'voltios_num'           => $volt_num,
            'amperios'              => $amp,
            'amperios_num'          => $amp_num,
            'price_pvp'             => round( $eff_p, 2 ),
            'regular_price_pvp'     => round( $reg_p > 0 ? $reg_p : $eff_p, 2 ),
            'sale_price_pvp'        => ( $sale_p !== null && $sale_p > 0 && $sale_p < $reg_p ) ? round( $sale_p, 2 ) : null,
            'stock_status'          => $var->get_stock_status() ?: 'instock',
            'sku'                   => $sku_gen,
        );
    }

    ksort( $voltages, SORT_NUMERIC );
    uksort( $amperages, function( $a, $b ) {
        return (float) $a <=> (float) $b;
    } );
    usort( $variations, function( $a, $b ) {
        if ( $a['voltios_num'] !== $b['voltios_num'] ) {
            return $a['voltios_num'] <=> $b['voltios_num'];
        }
        return $a['amperios_num'] <=> $b['amperios_num'];
    } );

    $discharge_connectors = array(
        array( 'value' => 'XT30', 'label' => 'XT30', 'image_url' => $theme_assets . 'conectores/XT30.png' ),
        array( 'value' => 'XT60', 'label' => 'XT60', 'image_url' => $theme_assets . 'conectores/XT60.png' ),
        array( 'value' => 'XT90', 'label' => 'XT90', 'image_url' => $theme_assets . 'conectores/XT90.png' ),
        array( 'value' => 'Conector T-Plug', 'label' => 'T-Plug (Deans)', 'image_url' => $theme_assets . 'conectores/Conector%20T-Plug.png' ),
        array( 'value' => 'OTROS', 'label' => 'Otro conector', 'image_url' => '' ),
    );

    $charge_connectors = array(
        array( 'value' => 'conector-de-carga-1', 'label' => 'GX16 · 3 pines', 'image_url' => $theme_assets . 'conectores-de-carga/1.png' ),
        array( 'value' => 'conector-de-carga-2', 'label' => 'Puerto RCA / Xiaomi', 'image_url' => $theme_assets . 'conectores-de-carga/2.png' ),
        array( 'value' => 'conector-de-carga-3', 'label' => 'Jack DC 5.5×2.1', 'image_url' => $theme_assets . 'conectores-de-carga/3.png' ),
        array( 'value' => 'conector-de-carga-Sin conector de carga', 'label' => 'Sin conector de carga', 'image_url' => '' ),
    );

    return array(
        'ecolitio_product_id' => $pid,
        'product_kind'        => 'custom_medida',
        'name'                => $product->get_name(),
        'slug'                => $product->get_slug(),
        'permalink'           => get_permalink( $pid ),
        'short_description'   => 'Batería de litio fabricada a medida por EcoLitio en España con celdas originales LG 21700, níquel puro y BMS inteligente calibrado según tus especificaciones de voltaje, amperaje, dimensiones y conectores.',
        'description'         => $product->get_description(),
        'image_url'           => $featured_url,
        'studio_media'        => $studio_media,
        'voltages'            => array_values( $voltages ),
        'amperages'           => array_values( $amperages ),
        'variations'          => $variations,
        'configurator_options' => array(
            'ubicacion'           => array( 'Externa', 'Interna' ),
            'motores'             => array( 'Single motor', 'Dual motor' ),
            'conectores_descarga' => $discharge_connectors,
            'conectores_carga'    => $charge_connectors,
        ),
    );
}

function ecolitio_ecolife_rest_get_standard_catalog( WP_REST_Request $request ) {
    $ids   = ecolitio_ecolife_get_standard_b2c_battery_ids();
    $items = array();

    foreach ( $ids as $pid ) {
        $product = wc_get_product( $pid );
        if ( ! $product || ! $product->is_type( 'variable' ) ) {
            continue;
        }

        $voltage = '';
        if ( preg_match( '/(\d{2})\s*V/i', $product->get_name(), $mv ) ) {
            $voltage = $mv[1] . 'V';
        }

        $img_url = $product->get_image_id() ? wp_get_attachment_url( $product->get_image_id() ) : '';
        $gallery = array();
        foreach ( $product->get_gallery_image_ids() as $gid ) {
            $u = wp_get_attachment_url( $gid );
            if ( $u ) {
                $gallery[] = $u;
            }
        }

        $variations = array();
        foreach ( $product->get_children() as $vid ) {
            $var = wc_get_product( $vid );
            if ( ! $var || $var->get_status() !== 'publish' ) {
                continue;
            }
            $attrs = $var->get_attributes();
            $amp   = '';
            foreach ( $attrs as $ak => $av ) {
                if ( stripos( $ak, 'amper' ) !== false || $amp === '' ) {
                    $amp = trim( (string) $av );
                }
            }
            $reg_p  = (float) $var->get_regular_price();
            $sale_p = $var->get_sale_price() !== '' ? (float) $var->get_sale_price() : null;
            $eff_p  = (float) $var->get_price();
            if ( $eff_p <= 0 ) {
                continue;
            }
            $amp_num = (float) str_replace( ',', '.', preg_replace( '/[^0-9,\.]/', '', $amp ) );
            $sku_gen = $var->get_sku();
            if ( $sku_gen === '' ) {
                $sku_gen = 'ECOLITIO-' . strtoupper( $voltage ?: ( 'P' . $pid ) ) . '-' . strtoupper( preg_replace( '/[^0-9A-Za-z\.]+/', '', str_replace( ',', '.', $amp ) ) );
            }
            $variations[] = array(
                'ecolitio_variation_id' => $vid,
                'amperios'              => $amp,
                'amperios_num'          => $amp_num,
                'price_pvp'             => round( $eff_p, 2 ),
                'regular_price_pvp'     => round( $reg_p > 0 ? $reg_p : $eff_p, 2 ),
                'sale_price_pvp'        => ( $sale_p !== null && $sale_p > 0 && $sale_p < $reg_p ) ? round( $sale_p, 2 ) : null,
                'stock_status'          => $var->get_stock_status() ?: 'instock',
                'sku'                   => $sku_gen,
            );
        }

        usort( $variations, function( $a, $b ) {
            return $a['amperios_num'] <=> $b['amperios_num'];
        } );

        $raw_addons = get_post_meta( $pid, '_product_addons', true );
        $addons     = is_array( $raw_addons ) ? array_values( $raw_addons ) : array();

        $items[] = array(
            'ecolitio_product_id' => $pid,
            'product_kind'        => 'standard',
            'voltage'             => $voltage,
            'name'                => $product->get_name(),
            'slug'                => $product->get_slug(),
            'permalink'           => get_permalink( $pid ),
            'short_description'   => $product->get_short_description(),
            'description'         => $product->get_description(),
            'image_url'           => $img_url,
            'gallery_urls'        => $gallery,
            'variations'          => $variations,
            'addons'              => $addons,
        );
    }

    $custom_battery = ecolitio_ecolife_build_custom_battery_payload();
    $hash           = hash( 'sha256', wp_json_encode( array( 'products' => $items, 'custom_battery' => $custom_battery ) ) );

    return new WP_REST_Response( array(
        'ok'             => true,
        'source'         => 'ecolitio.com',
        'currency'       => get_woocommerce_currency(),
        'tax_included'   => ( get_option( 'woocommerce_prices_include_tax' ) === 'yes' ),
        'count'          => count( $items ),
        'has_custom'     => ! empty( $custom_battery ),
        'catalog_hash'   => $hash,
        'updated_at'     => current_time( 'c' ),
        'products'       => $items,
        'custom_battery' => $custom_battery,
    ), 200 );
}

function ecolitio_ecolife_rest_get_custom_catalog( WP_REST_Request $request ) {
    $custom = ecolitio_ecolife_build_custom_battery_payload();
    if ( ! $custom ) {
        return new WP_Error( 'custom_not_found', 'No se encontró el producto público Batería a medida en EcoLitio.', array( 'status' => 404 ) );
    }
    return new WP_REST_Response( array(
        'ok'             => true,
        'source'         => 'ecolitio.com',
        'currency'       => get_woocommerce_currency(),
        'tax_included'   => ( get_option( 'woocommerce_prices_include_tax' ) === 'yes' ),
        'catalog_hash'   => hash( 'sha256', wp_json_encode( $custom ) ),
        'updated_at'     => current_time( 'c' ),
        'custom_battery' => $custom,
    ), 200 );
}

/**
 * Resuelve variación exacta por voltaje y amperaje en un producto variable (fallback si no llega variation_id).
 */
function ecolitio_ecolife_find_variation_by_va( $product_id, $volt, $amp ) {
    $parent = wc_get_product( (int) $product_id );
    if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
        return null;
    }
    $norm_v = strtoupper( preg_replace( '/\s+/', '', (string) $volt ) );
    $norm_a = strtoupper( str_replace( '.', ',', preg_replace( '/\s+/', '', (string) $amp ) ) );
    foreach ( $parent->get_children() as $cid ) {
        $child = wc_get_product( $cid );
        if ( ! $child ) {
            continue;
        }
        $attrs = $child->get_attributes();
        $cv    = '';
        $ca    = '';
        foreach ( $attrs as $ak => $av ) {
            if ( stripos( $ak, 'volt' ) !== false ) {
                $cv = strtoupper( preg_replace( '/\s+/', '', (string) $av ) );
            } elseif ( stripos( $ak, 'amper' ) !== false ) {
                $ca = strtoupper( str_replace( '.', ',', preg_replace( '/\s+/', '', (string) $av ) ) );
            }
        }
        if ( ( $norm_v === '' || $cv === $norm_v ) && $ca === $norm_a ) {
            return $child;
        }
    }
    return null;
}

function ecolitio_ecolife_find_order_by_ref( $ref, $include_cancelled = false ) {
    $ref = sanitize_text_field( (string) $ref );
    if ( $ref === '' || ! function_exists( 'wc_get_orders' ) ) {
        return null;
    }
    $statuses = array( 'wc-pending', 'wc-on-hold', 'wc-received', 'wc-processing', 'wc-manufacturing', 'wc-repairing', 'wc-awaiting-ship', 'wc-shipped', 'wc-completed' );
    if ( $include_cancelled ) {
        $statuses[] = 'wc-cancelled';
        $statuses[] = 'wc-refunded';
        $statuses[] = 'wc-failed';
    }
    $orders = wc_get_orders( array(
        'limit'      => 10,
        'orderby'    => 'date',
        'order'      => 'DESC',
        'status'     => $statuses,
        'meta_query' => array(
            array(
                'key'     => '_ecolitio_ecolife_ref',
                'value'   => $ref,
                'compare' => '=',
            ),
        ),
    ) );
    foreach ( $orders as $ord ) {
        if ( is_a( $ord, 'WC_Order' ) && (string) $ord->get_meta( '_ecolitio_ecolife_ref', true ) === $ref ) {
            return $ord;
        }
    }
    return null;
}

// Ocultar metadatos internos de pedido a medida en la tabla visual de artículos del admin
add_filter( 'woocommerce_hidden_order_itemmeta', function( $hidden ) {
    foreach ( array( '_sabway_custom_order', '_sabway_electrical_specs', '_sabway_physical_dimensions', '_sabway_specifications' ) as $mk ) {
        if ( ! in_array( $mk, $hidden, true ) ) {
            $hidden[] = $mk;
        }
    }
    return $hidden;
}, 20 );

// Evitar correos duplicados al cliente desde EcoLitio cuando el pedido vino del checkout de EcoLife
foreach ( array( 'customer_on_hold_order', 'customer_processing_order', 'customer_completed_order', 'customer_refunded_order' ) as $ec_mail_id ) {
    add_filter( 'woocommerce_email_enabled_' . $ec_mail_id, function( $enabled, $order ) {
        if ( ! $enabled || ! is_a( $order, 'WC_Order' ) ) {
            return $enabled;
        }
        if ( $order->get_meta( '_ecolitio_ecolife_origin', true ) === 'ecolifescooters.com' ) {
            $cfg = ecolitio_ecolife_get_config();
            if ( ! empty( $cfg['suppress_customer_email'] ) ) {
                return false;
            }
        }
        return $enabled;
    }, 20, 2 );
}

function ecolitio_ecolife_serialize_order( WC_Order $order, $idempotent_hit = false ) {
    $st_slug  = $order->get_status();
    $st_label = function_exists( 'ecolitio_tdp_get_status_label' ) ? ecolitio_tdp_get_status_label( $st_slug ) : wc_get_order_status_name( $st_slug );
    $ship     = function_exists( 'ecolitio_tdp_get_order_shipping_data' ) ? ecolitio_tdp_get_order_shipping_data( $order ) : array();
    return array(
        'ok'                 => true,
        'idempotent_hit'     => (bool) $idempotent_hit,
        'ecolitio_order_id'  => $order->get_id(),
        'ecolitio_order_num' => $order->get_order_number(),
        'referencia_externa' => (string) $order->get_meta( '_ecolitio_ecolife_ref', true ),
        'ecolife_order_id'   => (int) $order->get_meta( '_ecolitio_ecolife_order_id', true ),
        'entrega_tipo'       => (string) $order->get_meta( '_ecolitio_ecolife_delivery_mode', true ),
        'has_custom_battery' => ( $order->get_meta( '_ecolitio_ecolife_has_custom', true ) === 'yes' ),
        'status'             => $st_slug,
        'status_label'       => $st_label,
        'total'              => (float) $order->get_total(),
        'currency'           => $order->get_currency(),
        'shipping'           => $ship,
        'admin_url'          => $order->get_edit_order_url(),
        'created_at'         => $order->get_date_created() ? $order->get_date_created()->date( 'c' ) : '',
    );
}

function ecolitio_ecolife_rest_create_order( WP_REST_Request $request ) {
    $body = $request->get_json_params();
    if ( ! is_array( $body ) ) {
        return new WP_Error( 'invalid_json', 'Cuerpo JSON inválido.', array( 'status' => 400 ) );
    }

    $ref              = sanitize_text_field( (string) ( $body['referencia_externa'] ?? '' ) );
    $ecolife_order_id = (int) ( $body['ecolife_order_id'] ?? 0 );
    $ecolife_num      = sanitize_text_field( (string) ( $body['ecolife_order_number'] ?? $ecolife_order_id ) );
    $delivery_mode    = sanitize_text_field( (string) ( $body['entrega_tipo'] ?? 'envio_directo_cliente' ) );
    $is_silent_test   = ! empty( $body['silencioso_prueba'] );
    $items            = isset( $body['items'] ) && is_array( $body['items'] ) ? $body['items'] : array();
    $cliente          = isset( $body['cliente'] ) && is_array( $body['cliente'] ) ? $body['cliente'] : array();
    $pago             = isset( $body['pago'] ) && is_array( $body['pago'] ) ? $body['pago'] : array();

    if ( $ref === '' || empty( $items ) ) {
        return new WP_Error( 'missing_fields', 'Se requiere referencia_externa y al menos un ítem de batería.', array( 'status' => 400 ) );
    }

    // Idempotencia estricta: evitar duplicados si EcoLife reintenta
    $existing = ecolitio_ecolife_find_order_by_ref( $ref, false );
    if ( $existing ) {
        return new WP_REST_Response( ecolitio_ecolife_serialize_order( $existing, true ), 200 );
    }

    try {
        $order = wc_create_order();
        if ( is_wp_error( $order ) ) {
            return new WP_Error( 'order_create_failed', $order->get_error_message(), array( 'status' => 500 ) );
        }

        $cfg = ecolitio_ecolife_get_config();
        if ( ! empty( $cfg['suppress_customer_email'] ) || $is_silent_test ) {
            $order->update_meta_data( '_ecolitio_silent_test', '1' );
            $order->update_meta_data( '_tdp_silent_test', '1' );
        }

        $added_count    = 0;
        $has_custom     = false;
        $custom_summary = array();
        $notes_lines    = array();

        foreach ( $items as $it ) {
            $ep_id        = (int) ( $it['ecolitio_product_id'] ?? 0 );
            $ev_id        = (int) ( $it['ecolitio_variation_id'] ?? 0 );
            $qty          = max( 1, (int) ( $it['quantity'] ?? 1 ) );
            $amp          = sanitize_text_field( (string) ( $it['amperios'] ?? '' ) );
            $volt         = sanitize_text_field( (string) ( $it['voltage'] ?? '' ) );
            $line_t       = isset( $it['line_total'] ) ? (float) $it['line_total'] : null;
            $addons       = isset( $it['addons'] ) && is_array( $it['addons'] ) ? $it['addons'] : array();
            $custom_specs = isset( $it['custom_specs'] ) && is_array( $it['custom_specs'] ) ? $it['custom_specs'] : array();
            $is_custom    = ! empty( $it['is_custom'] ) || ! empty( $custom_specs ) || ( $ep_id === ecolitio_ecolife_get_custom_b2c_battery_id() && $ep_id > 0 );

            if ( $is_custom && $ep_id <= 0 ) {
                $ep_id = ecolitio_ecolife_get_custom_b2c_battery_id();
            }

            $target_prod = $ev_id > 0 ? wc_get_product( $ev_id ) : null;
            if ( ! $target_prod && $ep_id > 0 && $amp !== '' ) {
                $target_prod = ecolitio_ecolife_find_variation_by_va( $ep_id, $volt, $amp );
            }
            if ( ! $target_prod && $ep_id > 0 ) {
                $target_prod = wc_get_product( $ep_id );
            }
            if ( ! $target_prod ) {
                continue;
            }

            $order_item = new WC_Order_Item_Product();
            $order_item->set_product( $target_prod );
            $order_item->set_quantity( $qty );
            $final_line = ( $line_t !== null && $line_t > 0 ) ? round( $line_t, 2 ) : round( (float) $target_prod->get_price() * $qty, 2 );
            $order_item->set_subtotal( $final_line );
            $order_item->set_total( $final_line );
            $order_item->set_subtotal_tax( 0 );
            $order_item->set_total_tax( 0 );
            $order_item->set_taxes( array( 'total' => array(), 'subtotal' => array() ) );

            if ( $is_custom ) {
                $has_custom = true;
                $cs_volt    = sanitize_text_field( (string) ( $custom_specs['voltage'] ?? $volt ) );
                $cs_amp     = sanitize_text_field( (string) ( $custom_specs['amperage'] ?? $amp ) );
                $cs_km      = (int) ( $custom_specs['distance_range_km'] ?? 0 );
                $cs_loc     = sanitize_text_field( (string) ( $custom_specs['battery_location'] ?? 'Externa' ) );
                $cs_h       = isset( $custom_specs['height_cm'] ) ? (float) $custom_specs['height_cm'] : 0.0;
                $cs_w       = isset( $custom_specs['width_cm'] ) ? (float) $custom_specs['width_cm'] : 0.0;
                $cs_l       = isset( $custom_specs['length_cm'] ) ? (float) $custom_specs['length_cm'] : 0.0;
                $cs_mot_raw = sanitize_text_field( (string) ( $custom_specs['cantidad_motores'] ?? 'Single motor' ) );
                $cs_mot_num = ( stripos( $cs_mot_raw, 'dual' ) !== false || (int) $cs_mot_raw === 2 ) ? 2 : 1;
                $cs_mot_lbl = function_exists( 'ecolitio_format_motors_label' ) ? ecolitio_format_motors_label( $cs_mot_num ) : ( $cs_mot_num === 2 ? 'Dual motor' : 'Single motor' );
                $cs_model   = sanitize_text_field( (string) ( $custom_specs['scooter_model'] ?? '' ) );
                $cs_conn    = sanitize_text_field( (string) ( $custom_specs['connector_type'] ?? '' ) );
                $cs_chg_raw = sanitize_text_field( (string) ( $custom_specs['charging_connector_type'] ?? '' ) );
                $cs_chg_lbl = function_exists( 'ecolitio_format_charging_connector_label' ) ? ecolitio_format_charging_connector_label( $cs_chg_raw ) : $cs_chg_raw;

                // Compatibilidad 100% con metadatos nativos de EcoLitio Batería a medida
                $order_item->add_meta_data( '_sabway_custom_order', true, true );
                $order_item->add_meta_data( '_sabway_electrical_specs', array(
                    'voltage'           => $cs_volt,
                    'amperage'          => $cs_amp,
                    'distance_range_km' => $cs_km,
                ), true );
                $order_item->add_meta_data( '_sabway_physical_dimensions', array(
                    'height_cm' => $cs_h,
                    'width_cm'  => $cs_w,
                    'length_cm' => $cs_l,
                ), true );
                $order_item->add_meta_data( '_sabway_specifications', array(
                    'scooter_model'           => $cs_model,
                    'battery_location'        => $cs_loc,
                    'connector_type'          => $cs_conn,
                    'charging_connector_type' => $cs_chg_raw,
                    'cantidad_motores'        => $cs_mot_num,
                ), true );

                // Metadatos visibles limpios para taller/fábrica
                $order_item->add_meta_data( 'Tipo', 'Batería a medida (Tienda EcoLife)', true );
                if ( $cs_volt !== '' ) {
                    $order_item->add_meta_data( 'Voltaje', $cs_volt, true );
                }
                if ( $cs_amp !== '' ) {
                    $order_item->add_meta_data( 'Amperaje', $cs_amp, true );
                }
                if ( $cs_km > 0 ) {
                    $order_item->add_meta_data( 'Autonomía', '~' . $cs_km . ' km', true );
                }
                $order_item->add_meta_data( 'Ubicación', $cs_loc, true );
                $dims_txt = '';
                if ( strtolower( trim( $cs_loc ) ) === 'interna' && $cs_h > 0 && $cs_w > 0 && $cs_l > 0 ) {
                    $dims_txt = sprintf( '%s × %s × %s cm', $cs_h, $cs_w, $cs_l );
                    $order_item->add_meta_data( 'Dimensiones', $dims_txt, true );
                }
                $order_item->add_meta_data( 'Motorización', $cs_mot_lbl, true );
                if ( $cs_model !== '' ) {
                    $order_item->add_meta_data( 'Modelo Patinete', $cs_model, true );
                }
                if ( $cs_conn !== '' ) {
                    $order_item->add_meta_data( 'Conector de descarga', $cs_conn, true );
                }
                if ( $cs_chg_lbl !== '' ) {
                    $order_item->add_meta_data( 'Conector de carga', $cs_chg_lbl, true );
                }

                $spec_parts = array_filter( array(
                    trim( $cs_volt . ' ' . $cs_amp ),
                    $cs_loc . ( $dims_txt !== '' ? ' (' . $dims_txt . ')' : '' ),
                    $cs_mot_lbl,
                    $cs_conn !== '' ? 'Descarga: ' . $cs_conn : '',
                    $cs_chg_lbl !== '' ? 'Carga: ' . $cs_chg_lbl : '',
                    $cs_model !== '' ? 'Patinete: ' . $cs_model : '',
                ) );
                $custom_summary[] = implode( ' · ', $spec_parts );
                $notes_lines[] = sprintf( '- %dx Batería a medida [A MEDIDA]: %s', $qty, implode( ' · ', $spec_parts ) );
            } else {
                if ( $volt !== '' ) {
                    $order_item->add_meta_data( 'Voltaje', $volt, true );
                }
                if ( $amp !== '' ) {
                    $order_item->add_meta_data( 'Amperios', $amp, true );
                }
                $addon_txt = array();
                foreach ( $addons as $ad ) {
                    $aname  = sanitize_text_field( (string) ( $ad['name'] ?? 'Extra' ) );
                    $aval   = sanitize_text_field( (string) ( $ad['value'] ?? '' ) );
                    $aprice = isset( $ad['price'] ) ? (float) $ad['price'] : 0.0;
                    if ( $aval !== '' ) {
                        $label = $aval . ( $aprice > 0 ? ' (+' . number_format( $aprice, 2, ',', '.' ) . ' €)' : '' );
                        $order_item->add_meta_data( $aname, $label, true );
                        $addon_txt[] = $aname . ': ' . $label;
                    }
                }
                $notes_lines[] = sprintf(
                    '- %dx %s (%s%s)',
                    $qty,
                    $target_prod->get_name(),
                    $amp ?: 'Estándar',
                    ! empty( $addon_txt ) ? ' · ' . implode( ' · ', $addon_txt ) : ''
                );
            }

            $order->add_item( $order_item );
            $added_count++;
        }

        if ( $added_count === 0 ) {
            $order->delete( true );
            return new WP_Error( 'no_valid_items', 'Ningún producto/variación de EcoLitio válido en items.', array( 'status' => 400 ) );
        }

        // Dirección de facturación y envío
        $billing = array(
            'first_name' => sanitize_text_field( (string) ( $cliente['first_name'] ?? 'Cliente' ) ),
            'last_name'  => sanitize_text_field( (string) ( $cliente['last_name'] ?? 'EcoLife' ) ),
            'email'      => sanitize_email( (string) ( $cliente['email'] ?? '' ) ),
            'phone'      => sanitize_text_field( (string) ( $cliente['phone'] ?? '' ) ),
            'address_1'  => sanitize_text_field( (string) ( $cliente['address_1'] ?? '' ) ),
            'address_2'  => sanitize_text_field( (string) ( $cliente['address_2'] ?? '' ) ),
            'city'       => sanitize_text_field( (string) ( $cliente['city'] ?? '' ) ),
            'state'      => sanitize_text_field( (string) ( $cliente['state'] ?? '' ) ),
            'postcode'   => sanitize_text_field( (string) ( $cliente['postcode'] ?? '' ) ),
            'country'    => sanitize_text_field( (string) ( $cliente['country'] ?? 'ES' ) ),
        );
        $order->set_address( $billing, 'billing' );

        if ( $delivery_mode === 'taller_ecolife_conjunto' ) {
            $order->set_address( array(
                'first_name' => 'TALLER ECOLIFE (Envío conjunto)',
                'last_name'  => 'Pedido #' . $ecolife_num,
                'company'    => 'Ecolife Scooters · Para ' . trim( $billing['first_name'] . ' ' . $billing['last_name'] ),
                'address_1'  => 'Av. del Parc, 51',
                'city'       => 'Cornellà de Llobregat',
                'state'      => 'B',
                'postcode'   => '08940',
                'country'    => 'ES',
            ), 'shipping' );
        } else {
            $ship_in = isset( $cliente['shipping'] ) && is_array( $cliente['shipping'] ) ? $cliente['shipping'] : $billing;
            $order->set_address( array(
                'first_name' => sanitize_text_field( (string) ( $ship_in['first_name'] ?? $billing['first_name'] ) ),
                'last_name'  => sanitize_text_field( (string) ( $ship_in['last_name'] ?? $billing['last_name'] ) ),
                'address_1'  => sanitize_text_field( (string) ( $ship_in['address_1'] ?? $billing['address_1'] ) ),
                'address_2'  => sanitize_text_field( (string) ( $ship_in['address_2'] ?? $billing['address_2'] ) ),
                'city'       => sanitize_text_field( (string) ( $ship_in['city'] ?? $billing['city'] ) ),
                'state'      => sanitize_text_field( (string) ( $ship_in['state'] ?? $billing['state'] ) ),
                'postcode'   => sanitize_text_field( (string) ( $ship_in['postcode'] ?? $billing['postcode'] ) ),
                'country'    => sanitize_text_field( (string) ( $ship_in['country'] ?? $billing['country'] ) ),
            ), 'shipping' );
        }

        $pay_method_label = sanitize_text_field( (string) ( $pago['method_title'] ?? 'Checkout EcoLife' ) );
        $order->set_payment_method( 'ecolife_bridge' );
        $order->set_payment_method_title( 'Pagado en EcoLife (' . $pay_method_label . ')' );

        // Metadatos del puente EcoLife
        $order->update_meta_data( '_ecolitio_ecolife_origin', 'ecolifescooters.com' );
        $order->update_meta_data( '_ecolitio_ecolife_ref', $ref );
        $order->update_meta_data( '_ecolitio_ecolife_order_id', $ecolife_order_id );
        $order->update_meta_data( '_ecolitio_ecolife_order_num', $ecolife_num );
        $order->update_meta_data( '_ecolitio_ecolife_delivery_mode', $delivery_mode );
        $order->update_meta_data( '_ecolitio_ecolife_paid', ! empty( $pago['paid'] ) ? 'yes' : 'no' );
        $order->update_meta_data( '_ecolitio_ecolife_has_custom', $has_custom ? 'yes' : 'no' );
        if ( ! empty( $custom_summary ) ) {
            $order->update_meta_data( '_ecolitio_ecolife_custom_summary', $custom_summary );
        }
        if ( ! empty( $pago['transaction_id'] ) ) {
            $order->update_meta_data( '_ecolitio_ecolife_tx_id', sanitize_text_field( (string) $pago['transaction_id'] ) );
        }
        if ( ! empty( $body['ecolife_order_url'] ) ) {
            $order->update_meta_data( '_ecolitio_ecolife_admin_url', esc_url_raw( (string) $body['ecolife_order_url'] ) );
        }
        if ( ! empty( $body['nota_cliente'] ) ) {
            $order->set_customer_note( sanitize_textarea_field( (string) $body['nota_cliente'] ) );
        }

        $order->calculate_totals( false );

        $target_status = ! empty( $pago['paid'] ) ? 'received' : 'on-hold';
        $delivery_badge = ( $delivery_mode === 'taller_ecolife_conjunto' )
            ? 'ENTREGAR EN TALLER ECOLIFE (el cliente compró también un patinete en EcoLife #' . $ecolife_num . ')'
            : 'ENVÍO DIRECTO AL CLIENTE (solo batería desde EcoLife #' . $ecolife_num . ')';

        $order->set_status(
            $target_status,
            "Pedido recibido automáticamente desde Tienda EcoLife (#{$ecolife_num} · Ref: {$ref}).\n"
            . "Modo de entrega: {$delivery_badge}\n"
            . "Pago: {$pay_method_label}\n"
            . implode( "\n", $notes_lines )
        );
        $order->save();

        ecolitio_ecolife_append_log( array(
            'type'     => $has_custom ? 'order_created_custom' : 'order_created',
            'ok'       => true,
            'ref'      => $ref,
            'order_id' => $order->get_id(),
            'detail'   => ( $has_custom ? '[A MEDIDA] ' : '' ) . $delivery_mode . ' · ' . $added_count . ' línea(s) · €' . number_format( (float) $order->get_total(), 2, ',', '.' ),
        ) );

        return new WP_REST_Response( ecolitio_ecolife_serialize_order( $order, false ), 201 );
    } catch ( \Throwable $e ) {
        ecolitio_ecolife_append_log( array(
            'type'   => 'order_error',
            'ok'     => false,
            'ref'    => $ref,
            'detail' => $e->getMessage(),
        ) );
        return new WP_Error( 'order_exception', $e->getMessage(), array( 'status' => 500 ) );
    }
}

function ecolitio_ecolife_rest_get_order( WP_REST_Request $request ) {
    $ref   = sanitize_text_field( (string) $request->get_param( 'ref' ) );
    $order = ecolitio_ecolife_find_order_by_ref( $ref, true );
    if ( ! $order ) {
        return new WP_Error( 'not_found', 'No existe ningún pedido EcoLife con referencia ' . $ref, array( 'status' => 404 ) );
    }
    return new WP_REST_Response( ecolitio_ecolife_serialize_order( $order, false ), 200 );
}

function ecolitio_ecolife_rest_cancel_order( WP_REST_Request $request ) {
    $ref   = sanitize_text_field( (string) $request->get_param( 'ref' ) );
    $order = ecolitio_ecolife_find_order_by_ref( $ref, true );
    if ( ! $order ) {
        return new WP_Error( 'not_found', 'Pedido no encontrado: ' . $ref, array( 'status' => 404 ) );
    }
    $st = $order->get_status();
    if ( in_array( $st, array( 'shipped', 'completed' ), true ) ) {
        return new WP_Error( 'already_shipped', 'No se puede cancelar automáticamente porque el pedido ya está en estado: ' . $st, array( 'status' => 409 ) );
    }
    if ( $st !== 'cancelled' ) {
        $order->update_status( 'cancelled', 'Cancelado automáticamente desde EcoLife Scooters (Ref: ' . $ref . ').' );
    }
    ecolitio_ecolife_append_log( array(
        'type'     => 'order_cancelled',
        'ok'       => true,
        'ref'      => $ref,
        'order_id' => $order->get_id(),
        'detail'   => 'Cancelado desde EcoLife',
    ) );
    return new WP_REST_Response( ecolitio_ecolife_serialize_order( $order, false ), 200 );
}

add_action( 'rest_api_init', function() {
    register_rest_route( ECOLITIO_ECOLIFE_API_NS, '/catalogo-estandar', array(
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'ecolitio_ecolife_rest_get_standard_catalog',
        'permission_callback' => 'ecolitio_ecolife_verify_request_auth',
    ) );
    register_rest_route( ECOLITIO_ECOLIFE_API_NS, '/catalogo-medida', array(
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'ecolitio_ecolife_rest_get_custom_catalog',
        'permission_callback' => 'ecolitio_ecolife_verify_request_auth',
    ) );
    register_rest_route( ECOLITIO_ECOLIFE_API_NS, '/pedidos', array(
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => 'ecolitio_ecolife_rest_create_order',
        'permission_callback' => 'ecolitio_ecolife_verify_request_auth',
    ) );
    register_rest_route( ECOLITIO_ECOLIFE_API_NS, '/pedidos/(?P<ref>[a-zA-Z0-9_.-]+)', array(
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'ecolitio_ecolife_rest_get_order',
        'permission_callback' => 'ecolitio_ecolife_verify_request_auth',
    ) );
    register_rest_route( ECOLITIO_ECOLIFE_API_NS, '/pedidos/(?P<ref>[a-zA-Z0-9_.-]+)/cancelar', array(
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => 'ecolitio_ecolife_rest_cancel_order',
        'permission_callback' => 'ecolitio_ecolife_verify_request_auth',
    ) );
} );

// ===== WEBHOOK DE VUELTA (EcoLitio -> EcoLife) al cambiar estado o guardar tracking =====
function ecolitio_ecolife_dispatch_webhook( $order_id, $event = 'status_changed', $attempt = 0 ) {
    $order = wc_get_order( (int) $order_id );
    if ( ! $order || $order->get_meta( '_ecolitio_ecolife_origin', true ) !== 'ecolifescooters.com' ) {
        return false;
    }
    $cfg = ecolitio_ecolife_get_config();
    if ( empty( $cfg['enabled'] ) || empty( $cfg['webhook_url'] ) ) {
        return false;
    }

    $payload = ecolitio_ecolife_serialize_order( $order, false );
    $payload['event']     = $event;
    $payload['timestamp'] = current_time( 'c' );
    $body_json            = wp_json_encode( $payload );
    $sig                  = ! empty( $cfg['webhook_secret'] ) ? hash_hmac( 'sha256', $body_json, $cfg['webhook_secret'] ) : '';

    $resp = wp_remote_post( $cfg['webhook_url'], array(
        'timeout' => 15,
        'headers' => array(
            'Content-Type'         => 'application/json; charset=utf-8',
            'X-EcoLitio-Signature' => $sig,
            'X-EcoLitio-Event'     => $event,
        ),
        'body' => $body_json,
    ) );

    $code = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
    $ok   = ( ! is_wp_error( $resp ) && $code >= 200 && $code < 300 );
    $msg  = is_wp_error( $resp ) ? $resp->get_error_message() : ( 'HTTP ' . $code );

    ecolitio_ecolife_append_log( array(
        'type'     => 'webhook_' . $event,
        'ok'       => $ok,
        'ref'      => $payload['referencia_externa'],
        'order_id' => $order->get_id(),
        'detail'   => $payload['status_label'] . ' -> ' . $msg . ( $attempt > 0 ? ' (reintento #' . $attempt . ')' : '' ),
    ) );

    if ( ! $ok && $attempt < 3 ) {
        $delays = array( 60, 300, 900 );
        wp_schedule_single_event( time() + $delays[ $attempt ], 'ecolitio_ecolife_retry_webhook', array( (int) $order_id, $event, $attempt + 1 ) );
    }
    return $ok;
}
add_action( 'ecolitio_ecolife_retry_webhook', 'ecolitio_ecolife_dispatch_webhook', 10, 3 );

add_action( 'woocommerce_order_status_changed', function( $order_id, $old_status, $new_status, $order = null ) {
    if ( ! $order ) {
        $order = wc_get_order( $order_id );
    }
    if ( ! $order || $order->get_meta( '_ecolitio_ecolife_origin', true ) !== 'ecolifescooters.com' ) {
        return;
    }
    if ( $old_status === $new_status ) {
        return;
    }
    ecolitio_ecolife_dispatch_webhook( $order_id, 'status_changed', 0 );
}, 40, 4 );

add_action( 'woocommerce_process_shop_order_meta', function( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( $order && $order->get_meta( '_ecolitio_ecolife_origin', true ) === 'ecolifescooters.com' && ! empty( $_POST['ecolitio_tdp_tracking'] ) ) {
        ecolitio_ecolife_dispatch_webhook( $order_id, 'tracking_updated', 0 );
    }
}, 95 );

// ===== METABOX Y BADGE VISUAL EN PEDIDOS DE ECOLITIO =====
add_action( 'add_meta_boxes', function() {
    $screens = array( 'shop_order', 'woocommerce_page_wc-orders' );
    foreach ( $screens as $sc ) {
        add_meta_box(
            'ecolitio_ecolife_origin_box',
            'Origen: Tienda EcoLife Scooters',
            function( $post_or_order ) {
                $order = is_a( $post_or_order, 'WC_Order' ) ? $post_or_order : wc_get_order( $post_or_order->ID );
                if ( ! $order || $order->get_meta( '_ecolitio_ecolife_origin', true ) !== 'ecolifescooters.com' ) {
                    echo '<p style="color:#64748b;font-size:12px;margin:0;">Este pedido no proviene del puente de Tienda EcoLife.</p>';
                    return;
                }
                $ref        = $order->get_meta( '_ecolitio_ecolife_ref', true );
                $num        = $order->get_meta( '_ecolitio_ecolife_order_num', true );
                $mode       = $order->get_meta( '_ecolitio_ecolife_delivery_mode', true );
                $url        = $order->get_meta( '_ecolitio_ecolife_admin_url', true );
                $has_custom = ( $order->get_meta( '_ecolitio_ecolife_has_custom', true ) === 'yes' );
                $custom_sum = $order->get_meta( '_ecolitio_ecolife_custom_summary', true );
                $badge = ( $mode === 'taller_ecolife_conjunto' )
                    ? '<span style="display:inline-block;background:#fef3c7;color:#92400e;font-weight:700;padding:4px 8px;border-radius:6px;font-size:12px;">ENVÍO CONJUNTO · ENTREGAR EN TALLER ECOLIFE</span>'
                    : '<span style="display:inline-block;background:#dcfce7;color:#166534;font-weight:700;padding:4px 8px;border-radius:6px;font-size:12px;">ENVÍO DIRECTO AL CLIENTE</span>';
                echo '<div style="font-size:13px;line-height:1.5;">';
                echo '<p style="margin:0 0 8px;"><strong>Pedido EcoLife:</strong> #' . esc_html( $num ) . ' <code style="font-size:11px;">' . esc_html( $ref ) . '</code></p>';
                echo '<p style="margin:0 0 8px;">' . $badge . '</p>';
                if ( $has_custom ) {
                    echo '<p style="margin:0 0 8px;"><span style="display:inline-block;background:#0f172a;color:#ceff00;font-weight:800;padding:3px 8px;border-radius:6px;font-size:11px;letter-spacing:0.3px;">BATERÍA A MEDIDA · FABRICACIÓN BAJO PEDIDO</span></p>';
                    if ( is_array( $custom_sum ) && ! empty( $custom_sum ) ) {
                        echo '<div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px;padding:8px 10px;margin:0 0 10px;font-size:12px;color:#0f172a;">';
                        foreach ( $custom_sum as $cs_line ) {
                            echo '<div style="margin:2px 0;">• ' . esc_html( $cs_line ) . '</div>';
                        }
                        echo '</div>';
                    }
                }
                if ( $url ) {
                    echo '<p style="margin:0;"><a class="button button-secondary" target="_blank" href="' . esc_url( $url ) . '">Abrir pedido en EcoLife &rarr;</a></p>';
                }
                echo '</div>';
            },
            $sc,
            'side',
            'high'
        );
    }
} );

// ===== PANEL ADMIN EN ECOLITIO: WooCommerce -> Conexión EcoLife =====
add_action( 'admin_menu', function() {
    add_submenu_page(
        'woocommerce',
        'Conexión EcoLife (API Baterías)',
        'Conexión EcoLife',
        'manage_woocommerce',
        'ecolitio-conexion-ecolife',
        'ecolitio_ecolife_render_admin_page'
    );
}, 75 );

function ecolitio_ecolife_render_admin_page() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    $cfg    = ecolitio_ecolife_get_config();
    $notice = '';

    if ( ! empty( $_POST['ecolitio_ecolife_action'] ) && check_admin_referer( 'ecolitio_ecolife_admin_nonce' ) ) {
        $act = sanitize_text_field( wp_unslash( $_POST['ecolitio_ecolife_action'] ) );
        if ( $act === 'save_config' ) {
            $cfg['enabled']                 = ! empty( $_POST['enabled'] ) ? 1 : 0;
            $cfg['webhook_url']             = esc_url_raw( wp_unslash( $_POST['webhook_url'] ?? '' ) );
            $cfg['suppress_customer_email'] = ! empty( $_POST['suppress_customer_email'] ) ? 1 : 0;
            $new_secret                     = trim( (string) wp_unslash( $_POST['webhook_secret'] ?? '' ) );
            if ( $new_secret !== '' ) {
                $cfg['webhook_secret'] = $new_secret;
            }
            update_option( ECOLITIO_ECOLIFE_OPT_CONFIG, $cfg, false );
            $notice = 'Configuración guardada correctamente.';
        } elseif ( $act === 'rotate_key' ) {
            $raw = 'ecl_' . bin2hex( random_bytes( 24 ) );
            $cfg['api_key_hash'] = hash( 'sha256', $raw );
            $cfg['api_key_hint'] = substr( $raw, 0, 8 ) . '…' . substr( $raw, -4 );
            update_option( ECOLITIO_ECOLIFE_OPT_CONFIG, $cfg, false );
            $notice = 'Nueva clave API generada (cópiala ahora, solo se muestra una vez): <code>' . esc_html( $raw ) . '</code>';
        }
    }

    $logs       = get_option( ECOLITIO_ECOLIFE_OPT_LOG, array() );
    $std        = ecolitio_ecolife_get_standard_b2c_battery_ids();
    $custom_id  = ecolitio_ecolife_get_custom_b2c_battery_id();
    $custom_obj = $custom_id ? ecolitio_ecolife_build_custom_battery_payload( $custom_id ) : null;

    echo '<div class="wrap"><h1>Conexión EcoLife Scooters ↔ EcoLitio (API Baterías Estándar y a Medida)</h1>';
    if ( $notice ) {
        echo '<div class="notice notice-success"><p>' . wp_kses_post( $notice ) . '</p></div>';
    }
    echo '<p><strong>Endpoints activos:</strong> <code>' . esc_html( rest_url( ECOLITIO_ECOLIFE_API_NS . '/catalogo-estandar' ) ) . '</code> · <code>' . esc_html( rest_url( ECOLITIO_ECOLIFE_API_NS . '/catalogo-medida' ) ) . '</code> · <code>' . esc_html( rest_url( ECOLITIO_ECOLIFE_API_NS . '/pedidos' ) ) . '</code></p>';
    echo '<p><strong>Baterías estándar PVP expuestas:</strong> ' . count( $std ) . ' modelos (IDs: ' . esc_html( implode( ', ', $std ) ) . ').</p>';
    if ( $custom_obj ) {
        echo '<p><strong>Batería a medida PVP expuesta:</strong> #' . (int) $custom_id . ' (' . count( $custom_obj['variations'] ) . ' variaciones · ' . esc_html( implode( '/', $custom_obj['voltages'] ) ) . ').</p>';
    }

    echo '<form method="post" style="background:#fff;border:1px solid #dcdcde;padding:16px 20px;max-width:780px;margin-bottom:20px;">';
    wp_nonce_field( 'ecolitio_ecolife_admin_nonce' );
    echo '<input type="hidden" name="ecolitio_ecolife_action" value="save_config">';
    echo '<table class="form-table"><tbody>';
    echo '<tr><th>Estado</th><td><label><input type="checkbox" name="enabled" value="1" ' . checked( 1, (int) $cfg['enabled'], false ) . '> Activar puente API con EcoLife</label></td></tr>';
    echo '<tr><th>Clave API activa</th><td><code>' . esc_html( $cfg['api_key_hint'] ?: 'No configurada' ) . '</code></td></tr>';
    echo '<tr><th>Webhook URL (en EcoLife)</th><td><input type="url" name="webhook_url" class="regular-text" style="width:100%;" value="' . esc_attr( $cfg['webhook_url'] ) . '"></td></tr>';
    echo '<tr><th>Secreto Webhook</th><td><input type="text" name="webhook_secret" class="regular-text" placeholder="Dejar vacío para conservar el actual"></td></tr>';
    echo '<tr><th>Correos al cliente</th><td><label><input type="checkbox" name="suppress_customer_email" value="1" ' . checked( 1, (int) $cfg['suppress_customer_email'], false ) . '> Evitar correos duplicados desde EcoLitio (el cliente recibe las notificaciones desde EcoLife)</label></td></tr>';
    echo '</tbody></table>';
    submit_button( 'Guardar configuración' );
    echo '</form>';

    echo '<form method="post" style="margin-bottom:24px;">';
    wp_nonce_field( 'ecolitio_ecolife_admin_nonce' );
    echo '<input type="hidden" name="ecolitio_ecolife_action" value="rotate_key">';
    echo '<button type="submit" class="button" onclick="return confirm(\'¿Generar nueva clave API? Deberás actualizarla también en EcoLife.\');">Generar / Rotar clave API</button>';
    echo '</form>';

    echo '<h2>Registro reciente (API y Webhooks)</h2>';
    echo '<table class="widefat striped"><thead><tr><th>Fecha</th><th>Evento</th><th>Ref</th><th>Pedido</th><th>Resultado</th><th>Detalle</th></tr></thead><tbody>';
    if ( empty( $logs ) ) {
        echo '<tr><td colspan="6">Sin eventos registrados todavía.</td></tr>';
    } else {
        foreach ( array_slice( $logs, 0, 25 ) as $l ) {
            $ok_badge = ! empty( $l['ok'] ) ? '<span style="color:#15803d;font-weight:700;">OK</span>' : '<span style="color:#b91c1c;font-weight:700;">ERROR</span>';
            echo '<tr><td>' . esc_html( $l['time'] ?? '' ) . '</td><td><code>' . esc_html( $l['type'] ?? '' ) . '</code></td><td>' . esc_html( $l['ref'] ?? '' ) . '</td><td>' . ( ! empty( $l['order_id'] ) ? '#' . (int) $l['order_id'] : '—' ) . '</td><td>' . $ok_badge . '</td><td>' . esc_html( $l['detail'] ?? '' ) . '</td></tr>';
        }
    }
    echo '</tbody></table></div>';
}
/* ECOLITIO_ECOLIFE_BRIDGE_API_END */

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

/* ECOLITIO_AMBIENTACION_NAVIDENA_START */
/**
 * EcoLitio — Ambientación Navideña Artesanal (Hasta el 6 de enero)
 * - 100 % SVG artesanal, cero imágenes IA, cero banners intrusivos, cero edición en Elementor.
 * - Excluida automáticamente en Checkout, Admin, vista previa Elementor y portales B2B (.eco-b2b-portal).
 * - Apagado automático el 7 de enero a las 00:00 CET (PHP + salvaguarda JS anti-caché LiteSpeed).
 */

if ( ! defined( 'ECOLITIO_XMAS_END_DATE' ) ) {
	define( 'ECOLITIO_XMAS_END_DATE', '2027-01-07 00:00:00' );
}

function ecolitio_xmas_should_render() {
	if ( is_admin() || isset( $_GET['elementor-preview'] ) ) {
		return false;
	}
	if ( isset( $_GET['sin_navidad'] ) && '1' === $_GET['sin_navidad'] ) {
		return false;
	}
	if ( current_time( 'timestamp' ) >= strtotime( ECOLITIO_XMAS_END_DATE ) ) {
		return false;
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return false;
	}
	return true;
}

add_action( 'wp_head', function() {
	if ( ! ecolitio_xmas_should_render() ) {
		return;
	}
	?>
<style id="ecolitio-xmas-css">
/* === ECOLITIO_XMAS_CSS_START === */
:root {
  --el-xmas-header-h: 72px;
  --el-xmas-gold: #F5C542;
  --el-xmas-crimson: #B91C1C;
  --el-xmas-pine: #0C3F28;
}

body.eco-b2b-portal #ecolitio-xmas-header-garland,
body.eco-b2b-portal #ecolitio-xmas-footer-scene,
body.eco-b2b-portal #ecolitio-xmas-snow-canvas,
body.eco-b2b-portal .el-xmas-santa-hat {
  display: none !important;
}

#ecolitio-xmas-header-garland {
  position: fixed;
  top: var(--el-xmas-header-h, 72px);
  left: 0;
  width: 100%;
  height: 165px;
  overflow: hidden;
  pointer-events: none;
  z-index: 88;
  transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}

#ecolitio-xmas-header-garland.is-compact .el-xmas-garland-center {
  transform: translateY(-7px);
}

#ecolitio-xmas-header-garland.is-compact .el-xmas-bough {
  transform: translateY(-20px) scale(0.88);
}

.el-xmas-garland-center {
  position: absolute;
  top: -2px;
  left: 158px;
  right: 158px;
  height: 30px;
  background-repeat: repeat-x;
  background-position: top center;
  background-size: 174px 30px;
  filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.38));
  transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}

.el-xmas-bough {
  position: absolute;
  top: -3px;
  width: 222px;
  max-width: 23vw;
  height: auto;
  pointer-events: none;
  user-select: none;
  filter: drop-shadow(0 7px 14px rgba(0, 0, 0, 0.45));
  transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}

.el-xmas-bough--left { left: -4px; transform-origin: top left; }
.el-xmas-bough--right { right: -4px; transform-origin: top right; }
.el-xmas-bough svg { display: block; width: 100%; height: auto; overflow: visible; }

.el-xmas-logo-host {
  position: relative !important;
  display: inline-block !important;
  overflow: visible !important;
}

.el-xmas-santa-hat {
  position: absolute;
  top: -12px;
  left: -3px;
  width: 25px;
  height: auto;
  pointer-events: none;
  z-index: 25;
  transform: rotate(-13deg);
  transform-origin: 42% 82%;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.55));
}

.el-xmas-phys-orb { will-change: transform; }

.el-xmas-heading-crest {
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 7px auto 10px auto;
  pointer-events: none;
  line-height: 0;
}

.el-xmas-heading-crest--start {
  justify-content: flex-start;
  margin-left: 0;
  margin-right: 0;
}

.el-xmas-heading-crest svg {
  width: 210px;
  max-width: 68vw;
  height: auto;
  overflow: visible;
  filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.18));
}

.el-xmas-card-dressed {
  position: relative !important;
  overflow: visible !important;
  transition: transform 0.24s ease, box-shadow 0.24s ease !important;
}

.el-xmas-card-dressed:hover {
  box-shadow: 0 14px 32px rgba(0, 0, 0, 0.28), 0 0 0 1.5px rgba(245, 197, 66, 0.65) !important;
}

.el-xmas-card-sprig {
  position: absolute;
  top: -10px;
  right: -8px;
  width: 54px;
  height: 54px;
  pointer-events: none;
  z-index: 16;
  filter: drop-shadow(0 4px 7px rgba(0, 0, 0, 0.34));
}

.el-xmas-card-sprig svg { display: block; width: 100%; height: 100%; overflow: visible; }

.el-xmas-card-snowcap {
  position: absolute;
  top: -7px;
  left: 16px;
  width: 122px;
  height: 19px;
  pointer-events: none;
  z-index: 15;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.25));
}

.el-xmas-card-snowcap svg { display: block; width: 100%; height: 100%; }

.el-xmas-btn-snow-host {
  position: relative !important;
  overflow: visible !important;
}

.el-xmas-btn-snowcap {
  position: absolute;
  top: -7px;
  left: 10px;
  right: 10px;
  height: 15px;
  pointer-events: none;
  z-index: 12;
  filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.26));
}

.el-xmas-btn-snowcap svg { display: block; width: 100%; height: 100%; }

#ecolitio-xmas-footer-scene {
  position: relative;
  width: 100%;
  margin-top: -66px;
  margin-bottom: -2px;
  background: transparent;
  pointer-events: none;
  overflow: hidden;
  line-height: 0;
  z-index: 6;
}

#ecolitio-xmas-footer-scene svg.el-xmas-panorama-svg {
  display: block;
  width: 100%;
  height: 114px;
}

.el-xmas-footer-corners {
  position: relative;
  width: 100%;
  height: 0;
  overflow: visible;
  pointer-events: none;
  z-index: 9;
}

.el-xmas-footer-corner-bough {
  position: absolute;
  top: -4px;
  width: 150px;
  height: auto;
  pointer-events: none;
  filter: drop-shadow(0 5px 10px rgba(0, 0, 0, 0.5));
}

.el-xmas-footer-corner-bough--left { left: -4px; }
.el-xmas-footer-corner-bough--right { right: -4px; }

#ecolitio-xmas-snow-canvas {
  position: fixed;
  inset: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  z-index: 9999999990;
}

@media (prefers-reduced-motion: reduce) {
  #ecolitio-xmas-snow-canvas { display: none !important; }
}

@media (max-width: 1024px) {
  .el-xmas-bough { width: 172px; }
  .el-xmas-garland-center { left: 122px; right: 122px; height: 26px; background-size: 150px 26px; }
}

@media (max-width: 767px) {
  #ecolitio-xmas-header-garland { height: 102px; }
  .el-xmas-bough { width: 106px; max-width: 28vw; }
  .el-xmas-garland-center { left: 74px; right: 74px; height: 21px; background-size: 118px 21px; }
  .el-xmas-santa-hat { width: 20px; top: -10px; left: -2px; }
  .el-xmas-heading-crest svg { width: 168px; }
  .el-xmas-card-sprig { width: 42px; height: 42px; top: -7px; right: -6px; }
  #ecolitio-xmas-footer-scene { margin-top: -44px; }
  #ecolitio-xmas-footer-scene svg.el-xmas-panorama-svg { height: 74px; }
  .el-xmas-footer-corner-bough { width: 88px; }
}
/* === ECOLITIO_XMAS_CSS_END === */
</style>
	<?php
}, 99 );

add_action( 'wp_footer', function() {
	if ( ! ecolitio_xmas_should_render() ) {
		return;
	}
	?>
<script id="ecolitio-xmas-js">
/* === ECOLITIO_XMAS_JS_START === */
(function () {
  // Apagado automático exacto tras el 6 de enero (00:00 CET del 7 de enero) + exclusión B2B/checkout/preview
  if (
    new Date() >= new Date('2027-01-07T00:00:00+01:00') ||
    /[?&]sin_navidad=1(?:&|$)/.test(window.location.search) ||
    window.location.search.indexOf('elementor-preview=') !== -1 ||
    document.body.classList.contains('eco-b2b-portal') ||
    document.body.classList.contains('woocommerce-checkout')
  ) {
    const st = document.getElementById('ecolitio-xmas-css');
    if (st && st.parentNode) st.parentNode.removeChild(st);
    return;
  }
  if (document.getElementById('ecolitio-xmas-header-garland')) return;

  const SANTA_HAT_SVG =
    '<svg class="el-xmas-santa-hat" viewBox="0 0 68 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<defs>' +
        '<linearGradient id="elHatVelvet" x1="0%" y1="0%" x2="100%" y2="100%">' +
          '<stop offset="0%" stop-color="#EF4444"/><stop offset="55%" stop-color="#B91C1C"/><stop offset="100%" stop-color="#7F1D1D"/>' +
        '</linearGradient>' +
      '</defs>' +
      '<path d="M10 40 C13 18, 28 5, 50 10 C56 12, 60 17, 60 23 C50 19, 43 26, 44 40 Z" fill="url(#elHatVelvet)"/>' +
      '<path d="M12 39 C18 22, 30 12, 47 13 C37 18, 31 26, 30 39 Z" fill="#DC2626" opacity="0.65"/>' +
      '<rect x="5" y="35" width="43" height="12" rx="6" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1"/>' +
      '<path d="M9 39 Q26 37 44 39" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>' +
      '<circle cx="60" cy="24" r="6.5" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1"/>' +
    '</svg>';

  function buildCenterGarlandDataUri() {
    let darkN = '', midN = '', lightN = '';
    for (let arch = 0; arch < 2; arch++) {
      const xOff = arch * 110;
      for (let i = 0; i <= 10; i++) {
        const t = i / 10;
        const x = xOff + t * 110;
        const y = 3 + Math.sin(t * Math.PI) * 14.5;
        [-58, -28, 0, 28, 58].forEach(function (sp, idx) {
          const rad = ((88 + sp) * Math.PI) / 180;
          const L = idx === 2 ? 12.5 : (idx === 1 || idx === 3 ? 10.5 : 8.5);
          const seg = 'M' + x.toFixed(1) + ' ' + y.toFixed(1) + 'L' + (x + Math.cos(rad) * L).toFixed(1) + ' ' + (y + Math.sin(rad) * L).toFixed(1);
          if (idx === 0 || idx === 4) darkN += seg;
          else if (idx === 1 || idx === 3) midN += seg;
          else lightN += seg;
        });
      }
    }
    const bowAt = function (cx) {
      return '<g transform="translate(' + cx + ' 9)"><path d="M0 0 C-7 -6, -13 -3, -10 3 C-7 6, -3 3, 0 1 Z" fill="#DC2626"/><path d="M0 0 C7 -6, 13 -3, 10 3 C7 6, 3 3, 0 1 Z" fill="#B91C1C"/><path d="M-2 2 L-6 10 M2 2 L6 10" stroke="#DC2626" stroke-width="2.2" stroke-linecap="round"/><circle cx="0" cy="0.5" r="2.6" fill="#F5C542"/></g>';
    };
    const dropAt = function (cx, isGold) {
      const c1 = isGold ? '#FEF08A' : '#FCA5A5';
      const c2 = isGold ? '#D97706' : '#B91C1C';
      return '<line x1="' + cx + '" y1="19" x2="' + cx + '" y2="28" stroke="#F5C542" stroke-width="1.1"/><circle cx="' + cx + '" cy="33.5" r="5.4" fill="' + c2 + '"/><circle cx="' + (cx - 1.6) + '" cy="31.8" r="1.6" fill="' + c1 + '" opacity="0.85"/>';
    };
    const svg =
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 44" width="220" height="44">' +
        '<path d="M0 2 Q55 21 110 2 Q165 21 220 2" fill="none" stroke="#3E2717" stroke-width="2.6"/>' +
        '<path d="' + darkN + '" stroke="#072B1B" stroke-width="3.2" stroke-linecap="round"/>' +
        '<path d="' + midN + '" stroke="#125537" stroke-width="2.1" stroke-linecap="round"/>' +
        '<path d="' + lightN + '" stroke="#228558" stroke-width="1.25" stroke-linecap="round"/>' +
        '<path d="M0 1.5 Q27 6 55 4 Q82 7 110 1.5 Q138 6 165 4 Q192 7 220 1.5" fill="none" stroke="#F1F5F9" stroke-width="2.2" opacity="0.55" stroke-linecap="round"/>' +
        '<circle cx="28" cy="12" r="2.1" fill="#FEF08A" opacity="0.92"/><circle cx="82" cy="12" r="2.0" fill="#FDE68A" opacity="0.88"/>' +
        '<circle cx="138" cy="12" r="2.1" fill="#FEF08A" opacity="0.92"/><circle cx="192" cy="12" r="2.0" fill="#FDE68A" opacity="0.88"/>' +
        dropAt(55, false) + dropAt(165, true) + bowAt(110) + bowAt(0) + bowAt(220) +
      '</svg>';
    return 'url("data:image/svg+xml;utf8,' + encodeURIComponent(svg) + '")';
  }

  function buildFoliageMarkup(idPrefix) {
    const twigs = [
      { pts: [[0,3],[14,5],[30,8],[46,10],[64,12],[82,13],[102,14],[122,14],[142,13],[162,12],[182,10],[202,8],[222,6],[242,4],[260,2],[276,1]], len: 25, angleBase: 76 },
      { pts: [[2,12],[18,19],[35,26],[54,32],[74,37],[94,40],[114,41],[134,40],[154,36],[172,30]], len: 21, angleBase: 92 },
      { pts: [[6,2],[22,3],[40,4],[60,5],[82,5],[106,5],[132,4],[158,3],[186,2],[214,1]], len: 17, angleBase: 108 },
      { pts: [[4,8],[7,24],[9,42],[10,60],[9,78],[7,96],[4,112],[2,126]], len: 20, angleBase: 18 }
    ];
    let deepN = '', darkN = '', midN = '', lightN = '', frostN = '';
    twigs.forEach(function (tw, tIdx) {
      tw.pts.forEach(function (pt, i) {
        const x = pt[0], y = pt[1];
        const taper = 1 - (i / Math.max(1, tw.pts.length - 1)) * 0.44;
        const baseLen = tw.len * taper;
        [-64, -42, -22, 0, 22, 42, 64].forEach(function (delta, sIdx) {
          const jitter = ((i * 7 + sIdx * 13 + tIdx * 5) % 9) - 4;
          const rad = ((tw.angleBase + delta + jitter) * Math.PI) / 180;
          const lenMod = sIdx === 3 ? 1.12 : (sIdx === 2 || sIdx === 4 ? 1.0 : (sIdx === 1 || sIdx === 5 ? 0.88 : 0.72));
          const L = baseLen * lenMod;
          const seg = 'M' + x + ' ' + y + 'L' + (x + Math.cos(rad) * L).toFixed(1) + ' ' + (y + Math.sin(rad) * L).toFixed(1);
          if (sIdx === 0 || sIdx === 6) deepN += seg;
          else if (sIdx === 1 || sIdx === 5) darkN += seg;
          else if (sIdx === 2 || sIdx === 4) midN += seg;
          else lightN += seg;
        });
        if (i % 2 === 1) {
          const rF = ((tw.angleBase + 14) * Math.PI) / 180;
          frostN += 'M' + (x + Math.cos(rF) * baseLen * 0.56).toFixed(1) + ' ' + (y + Math.sin(rF) * baseLen * 0.56).toFixed(1) +
                    'L' + (x + Math.cos(rF) * baseLen * 1.06).toFixed(1) + ' ' + (y + Math.sin(rF) * baseLen * 1.06).toFixed(1);
        }
      });
    });
    return '' +
      '<path d="' + deepN + '" stroke="#062617" stroke-width="4.4" stroke-linecap="round"/>' +
      '<g stroke="#4A2E1B" stroke-linecap="round" fill="none" opacity="0.88"><path d="M-4 3 Q 115 17, 276 1" stroke-width="3.6"/><path d="M-2 13 Q 78 40, 172 30" stroke-width="2.8"/><path d="M4 6 Q 11 62, 2 126" stroke-width="2.8"/></g>' +
      '<path d="' + darkN + '" stroke="#0C4128" stroke-width="3.0" stroke-linecap="round"/>' +
      '<path d="' + midN + '" stroke="#166441" stroke-width="2.0" stroke-linecap="round"/>' +
      '<path d="' + lightN + '" stroke="#258F5F" stroke-width="1.25" stroke-linecap="round"/>' +
      '<path d="' + frostN + '" stroke="#E2E8F0" stroke-width="1.0" stroke-linecap="round" opacity="0.52"/>' +
      '<g transform="translate(82 14) rotate(22)"><path d="M0 0 C9 -8, 22 -7, 30 0 C22 3, 19 8, 12 7 C8 11, 3 7, 0 0 Z" fill="url(#' + idPrefix + 'Holly)" stroke="#22C55E" stroke-opacity="0.35" stroke-width="0.65"/></g>' +
      '<g transform="translate(34 28) rotate(32)"><ellipse cx="0" cy="0" rx="11" ry="15" fill="#3B2110"/><path d="M-8 -5 Q0 -11 8 -5 Q0 1 -8 -5 Z M-10 3 Q0 -3 10 3 Q0 9 -10 3 Z M-6 10 Q0 6 6 10 Q0 15 -6 10 Z" fill="url(#' + idPrefix + 'Cone)"/></g>' +
      '<g><circle cx="56" cy="20" r="4.0" fill="url(#' + idPrefix + 'Red)"/><circle cx="54.7" cy="18.6" r="1.1" fill="#FFF" opacity="0.82"/><circle cx="63.5" cy="24" r="3.6" fill="url(#' + idPrefix + 'Red)"/><circle cx="57" cy="27.5" r="3.3" fill="url(#' + idPrefix + 'Ruby)"/><circle cx="19" cy="49" r="3.4" fill="url(#' + idPrefix + 'Red)"/><circle cx="182" cy="14" r="3.2" fill="url(#' + idPrefix + 'Red)"/></g>';
  }

  function buildBaubleMarkup(cfg, idPrefix, isMirrored) {
    const x = cfg.x, yStart = cfg.yStart, yEnd = cfg.yEnd, r = cfg.r;
    const capW = Math.max(7, r * 0.56), capH = Math.max(4.5, r * 0.32);
    const capX = x - capW / 2, capY = yEnd - r - capH + 1.5;
    let o = '<g class="el-xmas-phys-orb" data-px="' + x + '" data-py="' + yStart + '" data-mirrored="' + (isMirrored ? '1' : '0') + '" style="transform-origin:' + x + 'px ' + yStart + 'px;">';
    o += '<line x1="' + x + '" y1="' + yStart + '" x2="' + x + '" y2="' + (capY - 2) + '" stroke="#F5C542" stroke-width="1.35" stroke-linecap="round"/>';
    o += '<circle cx="' + x + '" cy="' + (capY - 1.2) + '" r="2.2" fill="none" stroke="#FDE68A" stroke-width="1.15"/>';
    o += '<rect x="' + capX.toFixed(1) + '" y="' + capY.toFixed(1) + '" width="' + capW.toFixed(1) + '" height="' + capH.toFixed(1) + '" rx="1.6" fill="url(#' + idPrefix + 'Cap)" stroke="#78350F" stroke-width="0.5"/>';
    o += '<circle class="el-xmas-orb-ball" cx="' + x + '" cy="' + yEnd + '" r="' + r + '" fill="url(#' + idPrefix + cfg.color + ')"/>';
    if (r >= 15) {
      const band = cfg.color === 'Gold' ? 'rgba(185, 28, 28, 0.34)' : 'rgba(253, 230, 138, 0.44)';
      o += '<path d="M' + (x - r + 1.5).toFixed(1) + ' ' + (yEnd + 1) + ' Q ' + x + ' ' + (yEnd + r * 0.42).toFixed(1) + ' ' + (x + r - 1.5).toFixed(1) + ' ' + (yEnd + 1) + '" fill="none" stroke="' + band + '" stroke-width="1.6" stroke-linecap="round"/>';
    }
    o += '<ellipse cx="' + (x - r * 0.34).toFixed(1) + '" cy="' + (yEnd - r * 0.34).toFixed(1) + '" rx="' + (r * 0.27).toFixed(1) + '" ry="' + (r * 0.14).toFixed(1) + '" transform="rotate(-32 ' + (x - r * 0.34).toFixed(1) + ' ' + (yEnd - r * 0.34).toFixed(1) + ')" fill="#FFFFFF" opacity="0.64"/>';
    o += '</g>';
    return o;
  }

  function buildCornerSvg(idP, isRight, compact) {
    const defs =
      '<defs>' +
        '<radialGradient id="' + idP + 'Red" cx="32%" cy="28%" r="70%"><stop offset="0%" stop-color="#FFE4E6"/><stop offset="22%" stop-color="#EF4444"/><stop offset="68%" stop-color="#B91C1C"/><stop offset="100%" stop-color="#450A0A"/></radialGradient>' +
        '<radialGradient id="' + idP + 'Ruby" cx="32%" cy="28%" r="70%"><stop offset="0%" stop-color="#FECDD3"/><stop offset="28%" stop-color="#BE123C"/><stop offset="100%" stop-color="#4C0519"/></radialGradient>' +
        '<radialGradient id="' + idP + 'Gold" cx="32%" cy="28%" r="70%"><stop offset="0%" stop-color="#FEFCE8"/><stop offset="24%" stop-color="#FCD34D"/><stop offset="68%" stop-color="#D97706"/><stop offset="100%" stop-color="#78350F"/></radialGradient>' +
        '<linearGradient id="' + idP + 'Cap" x1="0%" y1="0%" x2="100%" y2="0%"><stop offset="0%" stop-color="#92400E"/><stop offset="35%" stop-color="#FEF08A"/><stop offset="70%" stop-color="#D97706"/><stop offset="100%" stop-color="#78350F"/></linearGradient>' +
        '<linearGradient id="' + idP + 'Cone" x1="0%" y1="0%" x2="0%" y2="100%"><stop offset="0%" stop-color="#9A663B"/><stop offset="100%" stop-color="#4A2B15"/></linearGradient>' +
        '<linearGradient id="' + idP + 'Holly" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#15803D"/><stop offset="100%" stop-color="#052E16"/></linearGradient>' +
      '</defs>';
    const baubles = compact
      ? (isRight ? [{x:78,yStart:28,yEnd:78,r:17,color:'Gold'},{x:162,yStart:16,yEnd:54,r:12.5,color:'Red'}] : [{x:78,yStart:28,yEnd:80,r:17.5,color:'Red'},{x:162,yStart:16,yEnd:52,r:12.5,color:'Gold'}])
      : (isRight ? [{x:74,yStart:30,yEnd:88,r:20,color:'Gold'},{x:152,yStart:18,yEnd:68,r:15.5,color:'Red'},{x:220,yStart:10,yEnd:40,r:10.5,color:'Gold'}] : [{x:74,yStart:30,yEnd:90,r:20.5,color:'Red'},{x:154,yStart:18,yEnd:66,r:15.5,color:'Gold'},{x:222,yStart:10,yEnd:40,r:10.5,color:'Ruby'}]);
    let bh = '';
    baubles.forEach(function (b) { bh += buildBaubleMarkup(b, idP, isRight); });
    const content = buildFoliageMarkup(idP) + bh;
    const wrapped = isRight ? '<g transform="translate(300 0) scale(-1 1)">' + content + '</g>' : content;
    return '<svg viewBox="0 0 300 155" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' + defs + wrapped + '</svg>';
  }

  function buildHeadingCrestSvg(uid, isDarkBg) {
    const lineCol = isDarkBg ? '#F5C542' : '#B45309';
    const starCol = isDarkBg ? '#FEF08A' : '#D97706';
    return '<svg viewBox="0 0 260 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<defs><linearGradient id="elCrest_' + uid + '" x1="0%" y1="0%" x2="100%" y2="0%"><stop offset="0%" stop-color="' + lineCol + '" stop-opacity="0"/><stop offset="35%" stop-color="' + lineCol + '" stop-opacity="0.85"/><stop offset="65%" stop-color="' + lineCol + '" stop-opacity="0.85"/><stop offset="100%" stop-color="' + lineCol + '" stop-opacity="0"/></linearGradient></defs>' +
      '<line x1="6" y1="16" x2="94" y2="16" stroke="url(#elCrest_' + uid + ')" stroke-width="1.5"/>' +
      '<line x1="166" y1="16" x2="254" y2="16" stroke="url(#elCrest_' + uid + ')" stroke-width="1.5"/>' +
      '<g stroke="#156440" stroke-width="2.1" stroke-linecap="round"><path d="M114 16 L84 9 M114 16 L80 16 M114 16 L86 23 M146 16 L176 9 M146 16 L180 16 M146 16 L174 23"/></g>' +
      '<path d="M124 16 C117 9, 107 9, 101 15 C108 17, 111 22, 117 20 C120 23, 123 19, 124 16 Z" fill="#15803D"/><path d="M136 16 C143 9, 153 9, 159 15 C152 17, 149 22, 143 20 C140 23, 137 19, 136 16 Z" fill="#15803D"/>' +
      '<circle cx="122" cy="12.5" r="3.1" fill="#DC2626"/><circle cx="138" cy="12.5" r="3.1" fill="#DC2626"/><circle cx="122" cy="19.5" r="2.8" fill="#B91C1C"/><circle cx="138" cy="19.5" r="2.8" fill="#B91C1C"/>' +
      '<polygon points="130,3 132.6,12.2 142,16 132.6,19.8 130,29 127.4,19.8 118,16 127.4,12.2" fill="' + starCol + '"/><circle cx="130" cy="16" r="2.2" fill="#FFFBEB"/>' +
    '</svg>';
  }

  const CARD_SPRIG_SVG =
    '<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<g stroke="#0C4128" stroke-width="2.6" stroke-linecap="round"><path d="M50 12 L14 8 M50 12 L18 18 M50 12 L28 27 M52 14 L56 48 M52 14 L45 44 M52 14 L36 36"/></g>' +
      '<g stroke="#228B5B" stroke-width="1.4" stroke-linecap="round"><path d="M50 12 L20 11 M50 12 L24 22 M52 14 L52 42 M52 14 L41 38"/></g>' +
      '<path d="M48 14 C38 6, 25 8, 19 16 C27 18, 30 24, 37 22 C41 25, 46 20, 48 14 Z" fill="#15803D" stroke="#052E16" stroke-width="0.7"/>' +
      '<path d="M50 15 C58 25, 56 38, 48 44 C46 36, 40 33, 42 26 C39 22, 44 17, 50 15 Z" fill="#166534" stroke="#052E16" stroke-width="0.7"/>' +
      '<g class="el-xmas-phys-orb" data-px="45" data-py="20" data-mirrored="0" style="transform-origin:45px 20px;">' +
        '<line x1="45" y1="20" x2="45" y2="33" stroke="#F5C542" stroke-width="1.3"/><rect x="42.5" y="32" width="5" height="2.8" rx="0.8" fill="#FEF08A"/>' +
        '<circle class="el-xmas-orb-ball" cx="45" cy="40" r="6.5" fill="#D97706"/><circle cx="45" cy="40" r="6.1" fill="#F5C542" opacity="0.85"/><circle cx="42.8" cy="37.8" r="1.9" fill="#FFFFFF" opacity="0.8"/>' +
      '</g>' +
      '<circle cx="49" cy="14" r="4.5" fill="#DC2626"/><circle cx="47.5" cy="12.5" r="1.2" fill="#FFF" opacity="0.85"/>' +
      '<circle cx="42" cy="17" r="3.9" fill="#B91C1C"/><circle cx="51" cy="21" r="3.8" fill="#EF4444"/>' +
    '</svg>';

  const CARD_SNOWCAP_SVG =
    '<svg viewBox="0 0 140 24" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<path d="M2 12 C12 3, 36 2, 58 5 C82 8, 108 2, 128 6 C136 8, 139 12, 137 15 C131 18, 122 14, 112 15 C100 16, 94 22, 86 21 C78 20, 74 14, 58 15 C42 16, 34 21, 24 19 C14 17, 6 16, 2 12 Z" fill="#CBD5E1"/>' +
      '<path d="M3 10.5 C13 2.5, 36 1.5, 58 4.2 C82 7, 108 1.5, 127 5.2 C135 7, 138 10.5, 135 13 C129 15.5, 121 12, 111 13 C99 14, 93 19.5, 86 18.5 C79 17.5, 74 12, 58 13 C42 14, 34 18.5, 24 16.5 C14 15, 7 14, 3 10.5 Z" fill="#FFFFFF"/>' +
    '</svg>';

  const BTN_SNOWCAP_SVG =
    '<svg viewBox="0 0 220 18" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<path d="M2 9 C18 2, 54 1, 92 4 C132 7, 174 1, 206 4.5 C215 5.5, 219 8.5, 217 11 C210 13.5, 194 10, 178 11.5 C162 13, 154 17, 145 16 C136 15, 128 10.5, 98 11.5 C68 12.5, 48 15.5, 32 13.5 C18 12, 6 12, 2 9 Z" fill="#CBD5E1"/>' +
      '<path d="M3 7.8 C19 1.5, 54 0.8, 92 3.3 C132 6, 174 0.8, 205 3.8 C214 4.8, 218 7.5, 215 9.6 C208 11.8, 193 8.8, 177 10 C161 11.2, 154 14.8, 145 14 C136 13, 128 9, 98 10 C68 11, 48 13.5, 32 11.8 C18 10.5, 7 10.5, 3 7.8 Z" fill="#FFFFFF"/>' +
    '</svg>';

  function buildFooterPanoramaSvg() {
    const trees = [[42,92,0.95],[88,96,0.75],[142,88,1.15],[205,95,0.82],[268,90,1.05],[340,97,0.72],[418,91,0.98],[495,98,0.68],[580,93,0.88],[670,99,0.64],[775,98,0.7],[860,92,0.94],[945,97,0.74],[1028,89,1.08],[1108,95,0.8],[1185,87,1.18],[1258,94,0.86],[1328,89,1.06],[1394,93,0.92]];
    let th = '';
    trees.forEach(function (t) {
      th += '<g transform="translate(' + t[0] + ' ' + t[1] + ') scale(' + t[2] + ')"><polygon points="0,-54 -18,-28 18,-28" fill="#0B3322"/><polygon points="0,-38 -23,-10 23,-10" fill="#092B1C"/><polygon points="0,-22 -28,8 28,8" fill="#062015"/><path d="M0,-54 L-11,-38 Q-4,-35 0,-39 Q4,-35 11,-38 Z" fill="#E2E8F0" opacity="0.88"/></g>';
    });
    return '<svg class="el-xmas-panorama-svg" viewBox="0 0 1440 124" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<g transform="translate(690 18) rotate(-4)">' +
        '<path d="M-90 14 Q-42 3 4 7" stroke="#D97706" stroke-width="1.3" stroke-dasharray="2.5 4" opacity="0.7" fill="none"/>' +
        '<path d="M0 10 C4 10, 7 4, 15 4 L28 4 C31 4, 33 8, 36 10 L3 10 Z" fill="#B91C1C"/>' +
        '<path d="M-3 13 C6 15, 29 15, 40 11 C43 10, 44 7, 41 7" stroke="#D97706" stroke-width="1.6" fill="none" stroke-linecap="round"/>' +
        '<g fill="#92400E"><ellipse cx="57" cy="7" rx="6.8" ry="3"/><path d="M62 6 L65 1 L67 2 L64 7 Z"/><ellipse cx="80" cy="5" rx="6.3" ry="2.8"/><path d="M85 4 L88 -1 L90 0 L87 5 Z"/><circle cx="90.5" cy="0.2" r="1.5" fill="#EF4444"/></g>' +
      '</g>' +
      '<path d="M0 94 C220 68, 470 104, 740 82 C1010 60, 1240 98, 1440 76 L1440 124 L0 124 Z" fill="#0D3323"/>' +
      th +
      '<path d="M0 99 C190 79, 410 110, 680 91 C950 72, 1210 106, 1440 86 L1440 124 L0 124 Z" fill="#CBD5E1"/>' +
      '<path d="M0 102 C190 83, 410 113, 680 94 C950 75, 1210 109, 1440 89 L1440 124 L0 124 Z" fill="#FFFFFF"/>' +
      '<path d="M0 111 C240 95, 510 122, 810 105 C1080 90, 1280 116, 1440 102 L1440 125 L0 125 Z" fill="#070709"/>' +
      '<path d="M0 111 C240 95, 510 122, 810 105 C1080 90, 1280 116, 1440 102" stroke="#F5C542" stroke-width="1.5" opacity="0.72" fill="none"/>' +
    '</svg>';
  }

  // Motor de desprendimiento sutil de nieve en botones + física real de péndulo en esferas 3D (cero chispas)
  const shedGrains = [];
  function spawnSnowShed(x, y, count) {
    for (let i = 0; i < count; i++) {
      shedGrains.push({
        x: x + (Math.random() - 0.5) * 24,
        y: y + Math.random() * 4,
        vx: (Math.random() - 0.5) * 0.42,
        vy: 0.45 + Math.random() * 0.68,
        r: 1.15 + Math.random() * 1.3,
        phase: Math.random() * Math.PI * 2,
        life: 1.0,
        decay: 0.014 + Math.random() * 0.009
      });
    }
  }
  function bindSnowShedOnHover(el) {
    if (!el || el.dataset.elSnowShed === '1') return;
    el.dataset.elSnowShed = '1';
    let lastMove = 0;
    el.addEventListener('mouseenter', function (e) {
      const r = el.getBoundingClientRect();
      const cx = (e && e.clientX >= r.left && e.clientX <= r.right) ? e.clientX : (r.left + r.width * 0.5);
      spawnSnowShed(cx, r.top + 3, 6);
    }, { passive: true });
    el.addEventListener('mousemove', function (e) {
      const now = performance.now();
      if (now - lastMove < 60) return;
      lastMove = now;
      const r = el.getBoundingClientRect();
      spawnSnowShed(e.clientX, r.top + 3, 2);
    }, { passive: true });
  }

  const orbRegistry = [];
  const seenOrbs = new WeakSet();
  function refreshPhysicsOrbs() {
    document.querySelectorAll('.el-xmas-phys-orb').forEach(function (gEl, idx) {
      if (seenOrbs.has(gEl)) return;
      seenOrbs.add(gEl);
      orbRegistry.push({
        el: gEl,
        ball: gEl.querySelector('.el-xmas-orb-ball') || gEl,
        mirrored: gEl.getAttribute('data-mirrored') === '1',
        angle: idx % 2 === 0 ? 0.8 : -0.8,
        vel: 0,
        phaseOffset: idx * 1.37
      });
    });
  }

  let prevMX = null, prevMY = null, prevMT = 0;
  window.addEventListener('mousemove', function (e) {
    const now = performance.now();
    const dt = Math.max(8, Math.min(60, now - prevMT));
    const vx = prevMX !== null ? ((e.clientX - prevMX) / dt) * 16 : 0;
    const vy = prevMY !== null ? ((e.clientY - prevMY) / dt) * 16 : 0;
    prevMX = e.clientX; prevMY = e.clientY; prevMT = now;
    if (Math.abs(vx) < 0.15 && Math.abs(vy) < 0.15) return;
    for (let i = 0; i < orbRegistry.length; i++) {
      const o = orbRegistry[i];
      const br = o.ball.getBoundingClientRect();
      if (br.width < 4 || br.bottom < 0 || br.top > window.innerHeight) continue;
      const dx = e.clientX - (br.left + br.width * 0.5);
      const dy = e.clientY - (br.top + br.height * 0.5);
      const hitR = Math.max(24, br.width * 0.9 + 18);
      const dSq = dx * dx + dy * dy;
      if (dSq <= hitR * hitR) {
        const falloff = 1 - Math.sqrt(dSq) / hitR;
        const sign = o.mirrored ? 1 : -1;
        const push = (sign * vx * 0.8 + (dx > 0 ? -sign : sign) * Math.abs(vy) * 0.18) * (0.45 + 0.55 * falloff);
        o.vel = Math.max(-6.6, Math.min(6.6, o.vel + push));
      }
    }
  }, { passive: true });

  // 1. Cenefa global bajo cabecera EcoLitio + Gorro en logo EL ECO-LITIO
  const headerGarland = document.createElement('div');
  headerGarland.id = 'ecolitio-xmas-header-garland';
  headerGarland.setAttribute('aria-hidden', 'true');
  headerGarland.innerHTML =
    '<div class="el-xmas-garland-center"></div>' +
    '<div class="el-xmas-bough el-xmas-bough--left">' + buildCornerSvg('elHdrL_', false, false) + '</div>' +
    '<div class="el-xmas-bough el-xmas-bough--right">' + buildCornerSvg('elHdrR_', true, false) + '</div>';
  document.body.appendChild(headerGarland);
  headerGarland.querySelector('.el-xmas-garland-center').style.backgroundImage = buildCenterGarlandDataUri();

  function syncHeaderPosition() {
    const logoImg = document.querySelector('header img.wp-image-4934, header img[src*="ecolitio-logo-header"]');
    let bar = null;
    if (logoImg) {
      let p = logoImg.parentElement;
      while (p && p !== document.body) {
        const st = window.getComputedStyle(p);
        const r = p.getBoundingClientRect();
        if ((st.position === 'fixed' || st.position === 'sticky') && r.height >= 48 && r.height <= 120) {
          bar = p;
          break;
        }
        if (r.width >= window.innerWidth * 0.9 && r.height >= 52 && r.height <= 115) {
          bar = p;
        }
        p = p.parentElement;
      }
    }
    const adminBar = document.getElementById('wpadminbar');
    const adminH = adminBar ? adminBar.offsetHeight : 0;
    const h = bar ? Math.round(bar.getBoundingClientRect().bottom) : (window.innerWidth < 768 ? 64 + adminH : 72 + adminH);
    document.documentElement.style.setProperty('--el-xmas-header-h', Math.max(52, h) + 'px');
    if (bar) {
      const hz = parseInt(window.getComputedStyle(bar).zIndex, 10);
      if (!isNaN(hz) && hz > 0) headerGarland.style.zIndex = String(Math.max(20, hz - 1));
    }
  }
  syncHeaderPosition();
  window.addEventListener('resize', syncHeaderPosition, { passive: true });
  window.addEventListener('load', syncHeaderPosition, { passive: true });
  window.addEventListener('scroll', function () {
    headerGarland.classList.toggle('is-compact', window.scrollY > 140);
  }, { passive: true });

  function alignEcoLitioHat() {
    document.querySelectorAll('header img.wp-image-4934, header img[src*="ecolitio-logo-header"]').forEach(function (img) {
      const host = img.closest('a') || img.parentElement;
      if (!host) return;
      if (!host.querySelector('.el-xmas-santa-hat')) {
        host.classList.add('el-xmas-logo-host');
        host.insertAdjacentHTML('afterbegin', SANTA_HAT_SVG);
      }
      const hat = host.querySelector('.el-xmas-santa-hat');
      const w = img.offsetWidth;
      const h = img.offsetHeight;
      if (hat && w > 20 && h > 10) {
        const hatW = Math.max(19, Math.min(27, Math.round(h * 0.96)));
        const hatH = hatW * (56 / 68);
        hat.style.width = hatW + 'px';
        // Logo ecolitio-logo-header-oscuro.png tiene la "E" de EL pegada arriba a la izquierda (x≈2px, y≈1.3px)
        hat.style.top = Math.round(img.offsetTop - hatH * 0.62) + 'px';
        hat.style.left = Math.round(img.offsetLeft - Math.round(hatW * 0.14)) + 'px';
      }
    });
  }
  alignEcoLitioHat();
  window.addEventListener('load', alignEcoLitioHat, { passive: true });
  window.addEventListener('resize', alignEcoLitioHat, { passive: true });

  // 2. Emblemas botánicos en títulos + tarjetas + botones nevados
  function decorateAll() {
    const headSelectors = [
      { sel: '.eco-band-head__title', align: 'start' },
      { sel: '.eco-shop-hero__title', align: 'start' },
      { sel: '.eco-shop-sec-head__title', align: 'start' },
      { sel: '.eco-shop-toolbar__title', align: 'start' },
      { sel: '.eco-bat-arch-title', align: 'start' },
      { sel: '.eco-medida-masthead__title', align: 'start' },
      { sel: '.eco-cart-topbar__title', align: 'start' },
      { sel: '.eco-auth-title', align: 'center' },
      { sel: 'section.related.products > h2', align: 'center' }
    ];
    headSelectors.forEach(function (cfg, idx) {
      document.querySelectorAll(cfg.sel).forEach(function (h, subIdx) {
        if (h.dataset.elXmasCrest === '1' || h.offsetHeight < 10) return;
        h.dataset.elXmasCrest = '1';
        const isDark = !!h.closest('.eco-band-head--dark, .eco-min-hero, .eco-shop-hero, .eco-medida-masthead, .eco-bat-arch-header') ||
          window.getComputedStyle(h).color.indexOf('255') !== -1;
        const crest = document.createElement('div');
        crest.className = 'el-xmas-heading-crest' + (cfg.align === 'start' ? ' el-xmas-heading-crest--start' : '');
        crest.setAttribute('aria-hidden', 'true');
        crest.innerHTML = buildHeadingCrestSvg('h' + idx + '_' + subIdx, isDark);
        h.insertAdjacentElement('afterend', crest);
      });
    });

    // Tarjetas de soluciones, productos, configurador y paneles
    document.querySelectorAll('.eco-min-featured-card, .eco-min-card, .e-loop-item, ul.products li.product, .eco-medida-summary, .cart_totals, .eco-auth-panel').forEach(function (card) {
      const w = card.offsetWidth, h = card.offsetHeight;
      if (w < 140 || h < 140 || card.dataset.elXmasCard === '1') return;
      card.dataset.elXmasCard = '1';
      card.classList.add('el-xmas-card-dressed');
      const sp = document.createElement('div');
      sp.className = 'el-xmas-card-sprig';
      sp.setAttribute('aria-hidden', 'true');
      sp.innerHTML = CARD_SPRIG_SVG;
      card.appendChild(sp);

      if (card.matches('.eco-min-featured-card, .eco-min-card--dark-premium, .eco-medida-summary, .eco-auth-panel')) {
        const cap = document.createElement('div');
        cap.className = 'el-xmas-card-snowcap';
        cap.setAttribute('aria-hidden', 'true');
        cap.innerHTML = CARD_SNOWCAP_SVG;
        card.appendChild(cap);
        bindSnowShedOnHover(card);
      }
    });

    // Botones CTA principales con manto de nieve y caída sutil al pasar el cursor
    const btnSel = [
      'a.eco-min-btn--primary',
      'a.eco-min-featured-card__cta',
      'button.single_add_to_cart_button',
      '.wc-proceed-to-checkout a.checkout-button',
      '.eco-auth-btn--primary',
      '.eco-bat-arch-custom-cta',
      '.eco-card-action-btn',
      '.eco-medida-summary button[type="submit"]'
    ].join(',');
    document.querySelectorAll(btnSel).forEach(function (btn) {
      if (btn.dataset.elXmasBtn === '1' || btn.offsetWidth < 95 || btn.offsetHeight < 30) return;
      btn.dataset.elXmasBtn = '1';
      btn.classList.add('el-xmas-btn-snow-host');
      const cap = document.createElement('span');
      cap.className = 'el-xmas-btn-snowcap';
      cap.setAttribute('aria-hidden', 'true');
      cap.innerHTML = BTN_SNOWCAP_SVG;
      btn.appendChild(cap);
      bindSnowShedOnHover(btn);
    });

    // Píldoras de filtro / acceso rápido con caída sutil de nieve
    document.querySelectorAll('.eco-bat-filter-btn, .eco-hero-quicknav a').forEach(function (pill) {
      bindSnowShedOnHover(pill);
    });

    refreshPhysicsOrbs();
  }

  decorateAll();
  document.addEventListener('DOMContentLoaded', decorateAll);
  setTimeout(decorateAll, 450);
  setTimeout(decorateAll, 1400);

  // 3. Panorama invernal nórdico sobre el Footer (#070709)
  const footer = document.querySelector('footer.elementor-location-footer, footer#colophon, footer');
  if (footer && !document.getElementById('ecolitio-xmas-footer-scene')) {
    const scene = document.createElement('div');
    scene.id = 'ecolitio-xmas-footer-scene';
    scene.setAttribute('aria-hidden', 'true');
    scene.innerHTML = buildFooterPanoramaSvg();
    footer.parentElement.insertBefore(scene, footer);

    footer.style.position = 'relative';
    footer.style.overflow = 'hidden';
    const fc = document.createElement('div');
    fc.className = 'el-xmas-footer-corners';
    fc.setAttribute('aria-hidden', 'true');
    fc.innerHTML =
      '<div class="el-xmas-footer-corner-bough el-xmas-footer-corner-bough--left">' + buildCornerSvg('elFtrL_', false, true) + '</div>' +
      '<div class="el-xmas-footer-corner-bough el-xmas-footer-corner-bough--right">' + buildCornerSvg('elFtrR_', true, true) + '</div>';
    footer.prepend(fc);
    refreshPhysicsOrbs();
  }

  // 4. Nevada suave a 60 fps + física de esferas + nieve desprendida de botones
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!prefersReduced && !document.getElementById('ecolitio-xmas-snow-canvas')) {
    const canvas = document.createElement('canvas');
    canvas.id = 'ecolitio-xmas-snow-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    const ctx = canvas.getContext('2d');
    let W = 0, H = 0;
    const resize = function () {
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      W = window.innerWidth; H = window.innerHeight;
      canvas.width = Math.floor(W * dpr); canvas.height = Math.floor(H * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };
    resize();
    window.addEventListener('resize', resize, { passive: true });

    const count = window.innerWidth < 768 ? 20 : 40;
    const flakes = [];
    for (let i = 0; i < count; i++) {
      const roll = i % 9;
      flakes.push({
        x: Math.random() * W, y: Math.random() * H,
        r: roll === 0 ? 4.4 + Math.random() * 1.6 : (roll === 1 ? 2.8 + Math.random() * 1.8 : 1.4 + Math.random() * 2.0),
        vy: 0.34 + Math.random() * 0.62, vx: -0.2 + Math.random() * 0.4,
        phase: Math.random() * Math.PI * 2, rot: Math.random() * Math.PI, vrot: (Math.random() - 0.5) * 0.011,
        alpha: 0.35 + Math.random() * 0.42, kind: roll === 0 ? 'crystal' : (roll === 1 ? 'gold' : 'dot')
      });
    }

    function drawCrystal(x, y, r, rot, alpha) {
      ctx.save(); ctx.translate(x, y); ctx.rotate(rot);
      ctx.strokeStyle = 'rgba(255,255,255,' + alpha.toFixed(2) + ')'; ctx.lineWidth = 1.1; ctx.lineCap = 'round';
      for (let a = 0; a < 3; a++) {
        ctx.beginPath(); ctx.moveTo(-r, 0); ctx.lineTo(r, 0); ctx.stroke();
        ctx.rotate(Math.PI / 3);
      }
      ctx.restore();
    }

    let t0 = performance.now();
    function tick(now) {
      const dt = Math.min(34, now - t0);
      t0 = now;
      const step = dt / 16.67;
      ctx.clearRect(0, 0, W, H);

      for (let i = 0; i < flakes.length; i++) {
        const f = flakes[i];
        f.y += f.vy * step;
        f.x += (f.vx + Math.sin(now * 0.0007 + f.phase) * 0.25) * step;
        f.rot += f.vrot * step;
        if (f.y > H + 12) { f.y = -10; f.x = Math.random() * W; }
        if (f.x > W + 12) f.x = -10;
        if (f.x < -12) f.x = W + 10;
        if (f.kind === 'crystal') {
          drawCrystal(f.x, f.y, f.r, f.rot, f.alpha);
        } else {
          ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
          ctx.fillStyle = f.kind === 'gold' ? 'rgba(253,230,138,' + (f.alpha * 0.72).toFixed(2) + ')' : 'rgba(255,255,255,' + f.alpha.toFixed(2) + ')';
          ctx.fill();
        }
      }

      for (let i = shedGrains.length - 1; i >= 0; i--) {
        const g = shedGrains[i];
        g.vy += 0.032 * step;
        g.x += (g.vx + Math.sin(now * 0.006 + g.phase) * 0.22) * step;
        g.y += g.vy * step;
        g.life -= g.decay * step;
        if (g.life <= 0) { shedGrains.splice(i, 1); continue; }
        ctx.beginPath(); ctx.arc(g.x, g.y, g.r, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(255,255,255,' + Math.min(0.95, g.life * 0.9).toFixed(2) + ')';
        ctx.fill();
      }

      for (let i = 0; i < orbRegistry.length; i++) {
        const o = orbRegistry[i];
        const breeze = Math.sin(now * 0.0014 + o.phaseOffset) * 1.15;
        const accel = -0.026 * (o.angle - breeze);
        o.vel = (o.vel + accel * step) * Math.pow(0.962, step);
        o.angle = Math.max(-28, Math.min(28, o.angle + o.vel * step));
        o.el.style.transform = 'rotate(' + o.angle.toFixed(2) + 'deg)';
      }

      requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
})();
/* === ECOLITIO_XMAS_JS_END === */
</script>
	<?php
}, 99 );
/* ECOLITIO_AMBIENTACION_NAVIDENA_END */
