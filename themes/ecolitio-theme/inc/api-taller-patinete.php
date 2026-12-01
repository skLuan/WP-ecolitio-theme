<?php
/**
 * EcoLitio B2B Manufacturing API — Taller del Patinete Integration
 *
 * REST Namespace: /wp-json/ecolitio-b2b/v1
 *   - GET  /catalogo-opciones          -> Valid voltages, capacities, cable types, backpack & connectors
 *   - POST /pedidos-bateria            -> Create custom/standard battery manufacturing order (JSON, Form, Multipart, XML)
 *   - GET  /pedidos-bateria            -> List Taller del Patinete orders & live production status
 *   - GET  /pedidos-bateria/{id_o_ref} -> Retrieve order by EcoLitio ID or external Taller del Patinete reference
 *
 * Includes:
 *   - Secure HMAC-SHA256 API Key credential system (`X-API-Key` / `Authorization: Bearer` / Basic Auth)
 *   - WP-Admin management screen (`WooCommerce -> API Taller Patinete`) to create/revoke worker or general keys
 *   - Automatic wholesale product/variation & add-on pricing against Taller del Patinete's B2B catalog
 *   - Idempotency protection via `referencia_externa` so retried webhooks never duplicate orders
 *
 * @package Ecolitio
 * @since   1.4.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ECOLITIO_TDP_API_NAMESPACE', 'ecolitio-b2b/v1');
define('ECOLITIO_TDP_KEYS_OPTION', 'ecolitio_tdp_api_keys_v1');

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
// 4. SERIALIZE ORDER FOR API RESPONSES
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
    $status_map  = array(
        'pending'    => 'Pendiente',
        'processing' => 'En fabricación (Procesando)',
        'on-hold'    => 'En espera',
        'completed'  => 'Completado / Listo',
        'cancelled'  => 'Cancelado',
        'refunded'   => 'Reembolsado',
        'failed'     => 'Fallido',
    );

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

    return array(
        'ecolitio_order_id'  => $order->get_id(),
        'order_number'       => $order->get_order_number(),
        'referencia_externa' => (string) $order->get_meta('_tdp_external_ref', true),
        'trabajador'         => (string) $order->get_meta('_tdp_worker_name', true),
        'estado_codigo'      => $status_slug,
        'estado_etiqueta'    => $status_map[$status_slug] ?? ucfirst($status_slug),
        'idempotent_replay'  => $idempotent_hit,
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
function ecolitio_tdp_find_order_by_external_ref($external_ref)
{
    $clean_ref = trim((string) $external_ref);
    if ($clean_ref === '' || !function_exists('wc_get_orders')) {
        return null;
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
        'status'            => array('wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed'),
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
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'ecolitio_tdp_rest_get_single_battery_order',
        'permission_callback' => 'ecolitio_tdp_permission_check',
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

    // Populate B2B Billing & Shipping from Customer 7 (Taller del Patinete) with defaults & optional shipping override
    $u_obj = $b2b_user_id ? get_userdata($b2b_user_id) : null;
    $billing = array(
        'first_name' => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_first_name', true) : '') ?: 'Raul',
        'last_name'  => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_last_name', true) : '') ?: 'Gaya Molina',
        'company'    => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_company', true) : '') ?: 'Taller del Patinete',
        'email'      => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_email', true) : '') ?: ($u_obj ? $u_obj->user_email : 'Tallerdelpatinete@gmail.com'),
        'phone'      => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_phone', true) : '') ?: '679190653',
        'address_1'  => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_address_1', true) : '') ?: 'Camí Vell de Salou, 2',
        'address_2'  => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_address_2', true) : '') ?: 'Nave 4B GAMO',
        'city'       => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_city', true) : '') ?: 'Tarragona',
        'state'      => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_state', true) : '') ?: 'T',
        'postcode'   => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_postcode', true) : '') ?: '43006',
        'country'    => ($b2b_user_id ? get_user_meta($b2b_user_id, 'billing_country', true) : '') ?: 'ES',
    );
    $order->set_address($billing, 'billing');

    $shipping = $billing;
    unset($shipping['email']);
    $ship_override = ecolitio_tdp_pick($payload, array('direccion_envio', 'shipping'), null);
    if (is_array($ship_override)) {
        foreach (array('first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone') as $sk) {
            if (!empty($ship_override[$sk])) {
                $shipping[$sk] = sanitize_text_field((string) $ship_override[$sk]);
            }
        }
    }
    $order->set_address($shipping, 'shipping');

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
    if ($global_notes !== '') {
        $header_lines[] = 'Observaciones: ' . $global_notes;
    }
    $full_note = implode("\n", $header_lines) . "\n\n" . implode("\n\n", $note_blocks);
    $order->add_order_note($full_note, 0, false);

    // Move to 'processing' ("En fabricación / Procesando") — triggers WC New Order notification automatically unless suppressed
    $suppress_emails = !empty($payload['_test_silent']);
    if ($suppress_emails) {
        add_filter('woocommerce_email_enabled_new_order', '__return_false', 999);
        add_filter('woocommerce_email_enabled_customer_processing_order', '__return_false', 999);
    }

    $order->set_status('processing', 'Orden de fabricación registrada desde API Taller del Patinete.');
    $order->save();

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

    $per_page = max(1, min(50, (int) ($request->get_param('per_page') ?: 20)));
    $page     = max(1, (int) ($request->get_param('page') ?: 1));
    $status   = sanitize_text_field((string) ($request->get_param('status') ?: ''));

    $query_args = array(
        'limit'    => $per_page,
        'page'     => $page,
        'paginate' => true,
        'orderby'  => 'date',
        'order'    => 'DESC',
        'customer' => $b2b_user_id,
    );

    if ($status !== '') {
        $query_args['status'] = $status;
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
        'success'     => true,
        'pagina'      => $page,
        'por_pagina'  => $per_page,
        'total'       => isset($results->total) ? (int) $results->total : count($serialized),
        'total_paginas'=> isset($results->max_num_pages) ? (int) $results->max_num_pages : 1,
        'pedidos'     => $serialized,
    ), 200);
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

    $found_order = null;

    // 1. Try numeric EcoLitio Order ID first (strictly verifying ownership by Taller del Patinete)
    if (ctype_digit($ref)) {
        $candidate = wc_get_order((int) $ref);
        if (
            $candidate
            && ((int) $candidate->get_customer_id() === $b2b_user_id || $candidate->get_meta('_tdp_api_order') === '1')
        ) {
            $found_order = $candidate;
        }
    }

    // 2. Fallback: lookup by external_order_id (`_tdp_external_ref`)
    if (!$found_order) {
        $found_order = ecolitio_tdp_find_order_by_external_ref($ref);
    }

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
    $flash_key = get_transient('ecolitio_tdp_flash_key_' . get_current_user_id());
    if ($flash_key) {
        delete_transient('ecolitio_tdp_flash_key_' . get_current_user_id());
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
            Conexión directa para recibir órdenes de fabricación de baterías desde <strong>Taller del Patinete</strong> o las herramientas de sus trabajadores (compatible con <code>JSON</code>, <code>x-www-form-urlencoded</code>, <code>multipart/form-data</code> y <code>XML</code>). Los pedidos entran automáticamente en <strong>WooCommerce → Pedidos</strong> asociados a Taller del Patinete.
        </p>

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

        <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:20px;margin-top:24px;">
            <h2 style="margin-top:0;">Rutas y ejemplo rápido para Taller del Patinete</h2>
            <ul>
                <li><strong>Crear pedido (POST):</strong> <code><?php echo $base_api; ?>/pedidos-bateria</code></li>
                <li><strong>Listar pedidos (GET):</strong> <code><?php echo $base_api; ?>/pedidos-bateria</code></li>
                <li><strong>Consultar pedido por ID o referencia externa (GET):</strong> <code><?php echo $base_api; ?>/pedidos-bateria/{id_o_referencia}</code></li>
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
    "notas": "Fabricación prioritaria"
  }'</pre>
        </div>
    </div>
    <?php
}
