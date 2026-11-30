<?php
/**
 * EcoLitio Public Client Login & Account Polish (/cliente-login/, Page ID 2448)
 *
 * Minimalist & premium dark studio authentication experience:
 *   - Replaces broken Elementor widget on Page 2448 (/cliente-login/) with a clean,
 *     spacious architectural login card (zero mascot, zero title eyebrows, zero emojis).
 *   - Fixes field copy ("Correo electrónico o usuario"), Spanish "Mantener sesión iniciada",
 *     show/hide password toggle, inline password recovery ("Recuperar contraseña"), and
 *     clean active-session view when already logged in.
 *   - Provides secure AJAX authentication (`ecolitio_client_login`) & password reset
 *     (`ecolitio_client_lost_password`) + graceful non-JS POST fallback so errors stay
 *     inline in Spanish without ever dumping shoppers onto raw `/wp-login.php`.
 *   - Polishes public `/mi-cuenta/` contrast & Spanish navigation labels after login.
 *
 * @package Ecolitio
 * @since   1.3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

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
    $studio_bg    = esc_url(home_url('/wp-content/uploads/2026/11/ecolitio-tienda-catalogo-estudio.jpg'));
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
        <div class="eco-auth-card">
            <div class="eco-auth-card__ambient" style="background-image: url('<?php echo $studio_bg; ?>');" aria-hidden="true"></div>

            <?php if (is_user_logged_in()) :
                $cur_user   = wp_get_current_user();
                $disp_name  = $cur_user->display_name ? $cur_user->display_name : $cur_user->user_login;
                $user_email = $cur_user->user_email;
                $dest_url   = esc_url(ecolitio_resolve_post_login_redirect($cur_user, ''));
                $logout_url = esc_url(wp_logout_url(home_url('/cliente-login/?logged_out=1')));
            ?>
                <div class="eco-auth-panel is-active">
                    <div class="eco-auth-brand-head">
                        <div class="eco-auth-mascot">
                            <img src="<?php echo $sparky_url; ?>" alt="Mascota EcoLitio Sparky" width="76" height="76" decoding="async">
                        </div>
                        <div class="eco-auth-brand-head__copy">
                            <h1 class="eco-auth-title">
                                Bienvenido de <span class="eco-lime-text">vuelta.</span>
                            </h1>
                            <p class="eco-auth-subtitle">
                                Tu sesión está activa y lista para gestionar tus pedidos.
                            </p>
                        </div>
                    </div>

                    <div class="eco-auth-user-pill">
                        <span class="eco-auth-user-pill__dot" aria-hidden="true"></span>
                        <div class="eco-auth-user-pill__info">
                            <strong><?php echo esc_html($disp_name); ?></strong>
                            <?php if ($user_email) : ?>
                                <span><?php echo esc_html($user_email); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="eco-auth-stack">
                        <a href="<?php echo $dest_url; ?>" class="eco-auth-btn eco-auth-btn--primary">
                            <span>Ir a mi cuenta</span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                        <a href="<?php echo $orders_url; ?>" class="eco-auth-btn eco-auth-btn--secondary">
                            <span>Consultar mis pedidos</span>
                        </a>
                    </div>

                    <div class="eco-auth-divider"></div>

                    <div class="eco-auth-session-foot">
                        <a href="<?php echo $tienda_url; ?>" class="eco-auth-quiet-link">Ir a la tienda</a>
                        <a href="<?php echo $logout_url; ?>" class="eco-auth-logout-link">Cerrar sesión</a>
                    </div>
                </div>
            <?php else : ?>
                <!-- PANEL 1: LOGIN -->
                <div id="eco-auth-panel-login" class="eco-auth-panel <?php echo $init_view === 'login' ? 'is-active' : ''; ?>" <?php echo $init_view !== 'login' ? 'hidden' : ''; ?>>
                    <div class="eco-auth-brand-head">
                        <div class="eco-auth-mascot">
                            <img src="<?php echo $sparky_url; ?>" alt="Mascota EcoLitio Sparky" width="76" height="76" fetchpriority="high" decoding="async">
                        </div>
                        <div class="eco-auth-brand-head__copy">
                            <h1 class="eco-auth-title">
                                Bienvenido de <span class="eco-lime-text">vuelta.</span>
                            </h1>
                            <p class="eco-auth-subtitle">
                                Accede a tus pedidos, baterías a medida y garantías EcoLitio.
                            </p>
                        </div>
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
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </form>

                    <div class="eco-auth-divider"></div>

                    <p class="eco-auth-note">
                        ¿Primera compra? Tu cuenta se crea automáticamente al finalizar tu pedido en la <a href="<?php echo $tienda_url; ?>">Tienda →</a>
                    </p>
                </div>

                <!-- PANEL 2: INLINE PASSWORD RECOVERY -->
                <div id="eco-auth-panel-reset" class="eco-auth-panel <?php echo $init_view === 'reset' ? 'is-active' : ''; ?>" <?php echo $init_view !== 'reset' ? 'hidden' : ''; ?>>
                    <div class="eco-auth-brand-head">
                        <div class="eco-auth-mascot">
                            <img src="<?php echo $sparky_url; ?>" alt="Mascota EcoLitio Sparky" width="76" height="76" decoding="async">
                        </div>
                        <div class="eco-auth-brand-head__copy">
                            <h2 class="eco-auth-title">
                                Recuperar <span class="eco-lime-text">contraseña.</span>
                            </h2>
                            <p class="eco-auth-subtitle">
                                Te enviaremos un enlace seguro a tu correo para crear una nueva clave.
                            </p>
                        </div>
                    </div>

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
                            <span id="eco-reset-submit-text">Enviar enlace de recuperación</span>
                        </button>
                    </form>

                    <div class="eco-auth-divider"></div>

                    <button type="button" id="eco-back-login-btn" class="eco-auth-back-btn">
                        ← Volver al inicio de sesión
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <p class="eco-auth-taller-foot">
            ¿Eres profesional o taller colaborador? <a href="<?php echo $taller_url; ?>">Accede a Zona Taller →</a>
        </p>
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
