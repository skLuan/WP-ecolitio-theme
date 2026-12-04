<?php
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

if (!defined('ABSPATH')) {
    exit;
}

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
