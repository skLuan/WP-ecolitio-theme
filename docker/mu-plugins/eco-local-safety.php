<?php
/**
 * Plugin Name: Eco Local Safety (solo Docker local)
 * Description: Bloquea emails y peticiones HTTP salientes en el entorno local. La BD local es una copia de staging con datos reales (clientes, SMTP, webhooks, pasarelas): nada debe salir de la máquina.
 * Version: 1.0.0
 *
 * Solo se monta desde sites/<tienda>/docker-compose.yml. NUNCA se despliega.
 *
 * Permitido: wordpress.org (instalar/actualizar plugins y temas) y localhost.
 * Para permitir otros hosts temporalmente: define('ECO_LOCAL_HTTP_ALLOW', 'api.ejemplo.com,otro.com');
 */

defined('ABSPATH') || exit;

// Doble seguro: solo actúa en entornos local/development.
if (!in_array(wp_get_environment_type(), array('local', 'development'), true)) {
    return;
}

/**
 * Emails: se registran en debug.log y no se envían (incluye SMTP de plugins).
 */
add_filter('pre_wp_mail', function ($return, $atts) {
    $to = is_array($atts['to']) ? implode(', ', $atts['to']) : (string) $atts['to'];
    error_log(sprintf('[eco-local-safety] Email bloqueado. Asunto: "%s" | Para: %s', $atts['subject'] ?? '', $to));
    return true; // "enviado" para no romper flujos (pedidos, registros)
}, PHP_INT_MAX, 2);

/**
 * HTTP saliente: solo wordpress.org y localhost.
 * Bloquea webhooks de WooCommerce, API de Odoo/partners, pasarelas, SMTP por API, etc.
 */
add_filter('pre_http_request', function ($preempt, $args, $url) {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if ($host === '') {
        return $preempt;
    }

    $allowed = array('localhost', '127.0.0.1', 'wordpress.org', 'api.wordpress.org', 'downloads.wordpress.org', 's.w.org');
    if (defined('ECO_LOCAL_HTTP_ALLOW') && ECO_LOCAL_HTTP_ALLOW) {
        $allowed = array_merge($allowed, array_map('trim', explode(',', strtolower(ECO_LOCAL_HTTP_ALLOW))));
    }

    foreach ($allowed as $ok) {
        if ($host === $ok || substr($host, -strlen('.' . $ok)) === '.' . $ok) {
            return $preempt;
        }
    }

    error_log(sprintf('[eco-local-safety] HTTP bloqueado: %s %s', $args['method'] ?? 'GET', $host));
    return new WP_Error('eco_local_http_blocked', 'HTTP saliente bloqueado en el entorno local: ' . $host);
}, PHP_INT_MAX, 3);

/**
 * Aviso visible en la barra de admin para no confundir local con staging.
 */
add_action('admin_bar_menu', function ($bar) {
    $bar->add_node(array(
        'id'    => 'eco-local-safety',
        'title' => 'LOCAL · emails y HTTP bloqueados',
        'meta'  => array('title' => 'eco-local-safety.php'),
    ));
}, 1);
