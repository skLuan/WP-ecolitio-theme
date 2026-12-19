<?php

if (!defined('ABSPATH')) {
    exit;
}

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
