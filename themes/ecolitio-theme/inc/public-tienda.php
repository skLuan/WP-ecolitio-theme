<?php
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
                <p class="eco-shop-kicker">
                    <span class="eco-shop-kicker__bar" aria-hidden="true"></span>
                    TIENDA OFICIAL · STOCK EN ESPAÑA
                </p>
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
