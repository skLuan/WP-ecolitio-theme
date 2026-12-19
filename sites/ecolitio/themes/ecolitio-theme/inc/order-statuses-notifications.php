<?php

if (!defined('ABSPATH')) {
    exit;
}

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
