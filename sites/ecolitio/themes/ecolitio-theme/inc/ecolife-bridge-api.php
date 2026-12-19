<?php

if (!defined('ABSPATH')) {
    exit;
}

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
