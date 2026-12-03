<?php
/**
 * EcoLitio Talleres Afiliados / Zona Taller (/talleres-afiliados/, Page ID 3763)
 *
 * Refined, centered B2B partner selector faithful to the original brand-tinted
 * 3-card identity (Sabway crimson, Taller del Patinete & EcoLife lime/emerald),
 * elevated with subtle dark studio gradients, balanced logo framing, proper
 * fixed-header clearance, and an optional active-session shortcut bar.
 *
 * @package Ecolitio
 * @since   1.5.2
 */

if (!defined('ABSPATH')) {
    exit;
}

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
                <span class="eco-talleres-kicker">Zona Taller · Red B2B</span>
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
                    $cta_text   = $is_current ? 'Ir a mi panel' : 'Acceder';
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
                        <span class="eco-taller-card__hint">
                            <?php echo esc_html($cta_text); ?> <span aria-hidden="true">→</span>
                        </span>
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
