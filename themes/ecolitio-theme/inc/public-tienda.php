<?php
/**
 * EcoLitio Public Tienda (/tienda/, Template 2681) — Minimalist Industrial UI/UX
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

if (!defined('ABSPATH')) {
    exit;
}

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
 * Compact Architectural Carbon Hero with live WooCommerce product search,
 * quick family shortcuts, and hairline trust specs.
 */
add_shortcode('ecolitio_tienda_hero', 'ecolitio_render_tienda_hero_shortcode');
function ecolitio_render_tienda_hero_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    $home_url    = esc_url(home_url('/'));
    $search_val  = isset($_GET['s']) ? esc_attr(wp_unslash($_GET['s'])) : '';

    ob_start();
    ?>
    <section class="eco-tienda-hero" aria-label="Tienda oficial EcoLitio">
        <div class="eco-tienda-wrap">
            <div class="eco-tienda-hero__top">
                <div class="eco-tienda-hero__copy">
                    <p class="eco-tienda-kicker">
                        <span class="eco-tienda-kicker__bar" aria-hidden="true"></span>
                        CATÁLOGO OFICIAL · STOCK EN ESPAÑA
                    </p>
                    <h1 class="eco-tienda-hero__title">Tienda EcoLitio</h1>
                    <p class="eco-tienda-hero__lead">
                        Baterías de litio 24V–60V, celdas PowerCycle verificadas, electrónica BMS Daly y equipamiento de laboratorio.
                    </p>
                </div>

                <div class="eco-tienda-hero__search-col">
                    <form class="eco-tienda-search" role="search" method="get" action="<?php echo $home_url; ?>">
                        <input type="hidden" name="post_type" value="product">
                        <span class="eco-tienda-search__icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        </span>
                        <label class="screen-reader-text" for="eco-tienda-search-input">Buscar productos en EcoLitio</label>
                        <input
                            id="eco-tienda-search-input"
                            class="eco-tienda-search__input"
                            type="search"
                            name="s"
                            value="<?php echo $search_val; ?>"
                            placeholder="Buscar baterías, celdas 21700, BMS Daly, níquel..."
                            autocomplete="off"
                        >
                        <button type="submit" class="eco-tienda-search__btn">Buscar</button>
                    </form>
                    <p class="eco-tienda-search__hint">Envío rápido desde España · Celdas verificadas 1 a 1 · Garantía y taller propio</p>
                </div>
            </div>

            <nav class="eco-tienda-quickbar" aria-label="Accesos rápidos de tienda">
                <span class="eco-tienda-quickbar__label">Acceso rápido</span>
                <div class="eco-tienda-quickbar__pills">
                    <a href="#eco-tienda-catalogo" class="eco-tienda-pill eco-tienda-pill--active">Todo el catálogo</a>
                    <a href="<?php echo esc_url(home_url('/categoria-producto/baterias/')); ?>" class="eco-tienda-pill">Baterías 24V–60V</a>
                    <a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-tienda-pill eco-tienda-pill--accent">Batería a medida</a>
                    <a href="<?php echo esc_url(home_url('/categoria-producto/celdas/')); ?>" class="eco-tienda-pill">Celdas PowerCycle</a>
                    <a href="<?php echo esc_url(home_url('/categoria-producto/makeparts/bms-daly/')); ?>" class="eco-tienda-pill">BMS Daly</a>
                    <a href="<?php echo esc_url(home_url('/categoria-producto/makeparts/')); ?>" class="eco-tienda-pill">Makeparts</a>
                    <a href="<?php echo esc_url(home_url('/categoria-producto/herramientas/')); ?>" class="eco-tienda-pill">Herramientas</a>
                </div>
            </nav>

            <div class="eco-tienda-trust" role="list">
                <div class="eco-tienda-trust__item" role="listitem">
                    <span class="eco-tienda-trust__icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    </span>
                    <div>
                        <strong>Ensamblaje en España</strong>
                        <span>Control técnico en laboratorio propio</span>
                    </div>
                </div>
                <div class="eco-tienda-trust__item" role="listitem">
                    <span class="eco-tienda-trust__icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div>
                        <strong>Celdas certificadas</strong>
                        <span>LG, Samsung y Molicel verificadas</span>
                    </div>
                </div>
                <div class="eco-tienda-trust__item" role="listitem">
                    <span class="eco-tienda-trust__icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                    </span>
                    <div>
                        <strong>Stock real 24/48h</strong>
                        <span>Preparación directa desde almacén</span>
                    </div>
                </div>
                <div class="eco-tienda-trust__item" role="listitem">
                    <span class="eco-tienda-trust__icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    </span>
                    <div>
                        <strong>Soporte especialista</strong>
                        <span>Asesoría en voltaje, BMS y medidas</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_tienda_cats_head]:
 * Editorial dark section header for the Categorías grid inside Band 2.
 */
add_shortcode('ecolitio_tienda_cats_head', 'ecolitio_render_tienda_cats_head_shortcode');
function ecolitio_render_tienda_cats_head_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    ob_start();
    ?>
    <div class="eco-tienda-head eco-tienda-head--dark">
        <div class="eco-tienda-head__left">
            <p class="eco-tienda-head__eyebrow">01 / EXPLORA POR FAMILIA</p>
            <h2 class="eco-tienda-head__title">Categorías</h2>
            <p class="eco-tienda-head__sub">Accede directamente a cada gama de baterías, celdas, materiales de ensamblaje y herramientas.</p>
        </div>
        <div class="eco-tienda-head__meta">
            <span class="eco-tienda-count-chip eco-tienda-count-chip--dark">10 colecciones</span>
            <span class="eco-tienda-swipe-hint" aria-hidden="true">Desliza →</span>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_tienda_products_toolbar]:
 * Editorial light section header + live WooCommerce result counter + native ?orderby= sort bar.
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
        $summary_text = sprintf('Mostrando %d–%d de %d productos', $first, $last, $total);
        if ($max_pages > 1) {
            $summary_text .= sprintf(' · Página %d de %d', $paged, $max_pages);
        }
    } else {
        $summary_text = 'Catálogo general EcoLitio';
    }

    ob_start();
    ?>
    <div id="eco-tienda-catalogo" class="eco-tienda-head eco-tienda-head--light eco-tienda-toolbar">
        <div class="eco-tienda-head__left">
            <p class="eco-tienda-head__eyebrow">02 / CATÁLOGO COMPLETO</p>
            <h2 class="eco-tienda-head__title">Productos</h2>
            <p class="eco-tienda-head__sub eco-tienda-result-count"><?php echo esc_html($summary_text); ?></p>
        </div>

        <form class="eco-tienda-sort-form" method="get" action="<?php echo esc_url($shop_url); ?>#eco-tienda-catalogo">
            <label for="eco-tienda-orderby" class="eco-tienda-sort-label">Ordenar por</label>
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
 * Compact Obsidian Conversion Bridge for custom packs & laboratory repairs.
 */
add_shortcode('ecolitio_tienda_bottom_cta', 'ecolitio_render_tienda_bottom_cta_shortcode');
function ecolitio_render_tienda_bottom_cta_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    ob_start();
    ?>
    <section class="eco-tienda-cta-band" aria-label="Baterías a medida y laboratorio">
        <div class="eco-tienda-wrap">
            <div class="eco-tienda-cta-card">
                <div class="eco-tienda-cta-card__copy">
                    <p class="eco-tienda-kicker">
                        <span class="eco-tienda-kicker__bar" aria-hidden="true"></span>
                        FABRICACIÓN Y LABORATORIO EN ESPAÑA
                    </p>
                    <h2>¿Buscas una configuración específica de voltaje o medidas?</h2>
                    <p>Ensamblamos baterías a medida de 24V a 72V con celdas originales LG, Samsung o Molicel y diagnosticamos cualquier pack en nuestro laboratorio.</p>
                </div>
                <div class="eco-tienda-cta-card__actions">
                    <a href="<?php echo esc_url(home_url('/producto/bateria-medida/')); ?>" class="eco-min-btn eco-min-btn--primary">
                        <span>Configurar batería a medida</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                    <a href="<?php echo esc_url(home_url('/producto/reparaciones/')); ?>" class="eco-min-btn eco-min-btn--outline">
                        <span>Reparar mi batería</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
