<?php
/**
 * EcoLitio Public Makeparts (/categoria-producto/makeparts/, Template 2481)
 *
 * Clean, airy minimalist workshop components catalog strictly isolated from B2B taller roles
 * via ecolitio_is_public_shopper():
 *   - Displays all Makeparts references seamlessly on one page (posts_per_page = 24)
 *     ordered logically by engineering family (BMS & Cableado -> Níquel -> Aislamiento -> Equipos -> Accesorios).
 *   - Open editorial header with seamless radial-feathered studio photography (zero boxes/kickers/emojis).
 *   - Single quiet row of family filter pills above a balanced 4-column gallery.
 *   - Quiet 3-column hairline footer strip with links to PowerCycle and Batería a medida.
 *
 * @package Ecolitio
 * @since   1.2.2
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Determine whether the current request is the public /categoria-producto/makeparts/ archive.
 *
 * @return bool
 */
function ecolitio_is_public_makeparts_view()
{
    return function_exists('is_product_category')
        && is_product_category('makeparts')
        && function_exists('ecolitio_is_public_shopper')
        && ecolitio_is_public_shopper();
}

/**
 * Add dedicated `eco-public-makeparts` body class strictly for public shoppers on /categoria-producto/makeparts/.
 */
add_filter('body_class', 'ecolitio_add_public_makeparts_body_class', 25);
function ecolitio_add_public_makeparts_body_class($classes)
{
    if (ecolitio_is_public_makeparts_view()) {
        $classes[] = 'eco-public-makeparts';
    }
    return $classes;
}

/**
 * Show up to 28 Makeparts items per page so all 19 references display cleanly in one view
 * without splitting into a secondary page.
 */
add_action('pre_get_posts', 'ecolitio_makeparts_archive_per_page', 30);
function ecolitio_makeparts_archive_per_page($query)
{
    if (is_admin() || !$query->is_main_query() || !ecolitio_is_public_makeparts_view()) {
        return;
    }
    $query->set('posts_per_page', 28);
}

add_filter('loop_shop_per_page', 'ecolitio_makeparts_loop_per_page', 30);
function ecolitio_makeparts_loop_per_page($cols)
{
    if (ecolitio_is_public_makeparts_view()) {
        return 28;
    }
    return $cols;
}

/**
 * Curated engineering order:
 * BMS & Cableado -> Níquel Puro -> Aislamiento -> Equipos & Soldadura -> Seguridad & Bolsas.
 */
add_filter('posts_orderby', 'ecolitio_order_makeparts_archive', 25, 2);
function ecolitio_order_makeparts_archive($orderby, $query)
{
    if (is_admin() || !ecolitio_is_public_makeparts_view()) {
        return $orderby;
    }

    if ($query->get('post_type') === 'product' || $query->is_main_query()) {
        global $wpdb;
        $ordered_ids = '2181, 2178, 2133, 2145, 2189, 2146, 2155, 2169, 2161, 2168, 2152, 2193, 2233, 2226, 2236, 2230, 2148, 2222, 2216';
        return "FIELD({$wpdb->posts}.ID, {$ordered_ids}) ASC, {$wpdb->posts}.menu_order ASC";
    }

    return $orderby;
}

/**
 * Render the open, airy Makeparts header & single quiet row of family filter pills.
 *
 * @return string
 */
function ecolitio_render_makeparts_top_html()
{
    $hero_img = esc_url(home_url('/wp-content/uploads/2026/11/ecolitio-makeparts-componentes-estudio.jpg'));

    ob_start();
    ?>
    <header class="eco-mp-intro" aria-label="Componentes Makeparts">
        <div class="eco-mp-intro__copy">
            <h1 class="eco-mp-intro__title">
                Componentes <span class="eco-lime-text">Makeparts.</span>
            </h1>
            <p class="eco-mp-intro__lead">
                Electrónica BMS, níquel puro, aislamiento térmico e instrumentación de precisión para fabricar y reparar baterías de litio con estándar de laboratorio.
            </p>
            <p class="eco-mp-intro__meta">
                BMS Daly <span>·</span> Níquel 18650 y 21700 <span>·</span> Aislamiento Kapton y cebada <span>·</span> Equipos de taller
            </p>
        </div>

        <div class="eco-mp-intro__media">
            <img
                src="<?php echo $hero_img; ?>"
                alt="Componentes técnicos Makeparts: módulo BMS, níquel puro, cableado AWG y aislamiento en estudio oscuro"
                width="1200"
                height="896"
                fetchpriority="high"
                decoding="async"
            >
        </div>
    </header>

    <nav class="eco-mp-filters" aria-label="Filtrar componentes por familia">
        <button type="button" class="eco-mp-filter-btn is-active" data-mp-filter="all">Todos</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="bms-cables">BMS y cableado</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="niquel">Níquel puro</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="aislamiento">Aislamiento</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="taller">Equipos y soldadura</button>
        <button type="button" class="eco-mp-filter-btn" data-mp-filter="seguridad">Seguridad y bolsas</button>
    </nav>
    <?php
    return ob_get_clean();
}

/**
 * Render the quiet, open 3-column hairline footer strip below the Makeparts grid.
 *
 * @return string
 */
function ecolitio_render_makeparts_bottom_html()
{
    $celdas_url = esc_url(home_url('/categoria-producto/celdas/'));
    $custom_url = esc_url(home_url('/producto/bateria-medida/'));

    ob_start();
    ?>
    <footer class="eco-mp-foot" aria-label="Calidad Makeparts y servicios EcoLitio">
        <div class="eco-mp-foot__item">
            <strong>Grado de taller verificado</strong>
            <p>Seleccionamos exactamente los mismos consumibles, BMS y equipos que empleamos a diario en nuestro laboratorio en España.</p>
        </div>
        <div class="eco-mp-foot__item">
            <strong>Formatos 18650 y 21700</strong>
            <p>Tiras de níquel puro, anillos positivos, fundas y electrónica compatibles con configuraciones desde 3S hasta 20S.</p>
        </div>
        <div class="eco-mp-foot__item">
            <strong>¿Buscas celdas o un pack terminado?</strong>
            <p>Combina tus materiales con celdas verificadas PowerCycle o encarga tu batería ya ensamblada a medida.</p>
            <div class="eco-mp-foot__links">
                <a href="<?php echo $celdas_url; ?>">Celdas PowerCycle →</a>
                <a href="<?php echo $custom_url; ?>">Batería a medida →</a>
            </div>
        </div>
    </footer>
    <?php
    return ob_get_clean();
}

/**
 * Inject the clean Makeparts header, filter row, and quiet footer around Loop Grid (`9f02267`)
 * ONLY on public /categoria-producto/makeparts/ requests.
 */
add_filter('elementor/widget/render_content', 'ecolitio_inject_makeparts_archive_sections', 20, 2);
function ecolitio_inject_makeparts_archive_sections($widget_content, $widget)
{
    if (!ecolitio_is_public_makeparts_view() || !is_object($widget) || !method_exists($widget, 'get_id')) {
        return $widget_content;
    }

    if ($widget->get_id() !== '9f02267') {
        return $widget_content;
    }

    if (strpos($widget_content, 'eco-mp-intro') !== false) {
        return $widget_content;
    }

    return ecolitio_render_makeparts_top_html() . $widget_content . ecolitio_render_makeparts_bottom_html();
}

/**
 * Technical SEO Title & Meta Description for /categoria-producto/makeparts/.
 */
add_filter('pre_get_document_title', 'ecolitio_makeparts_seo_title', 100);
add_filter('aioseo_title', 'ecolitio_makeparts_seo_title', 100);
function ecolitio_makeparts_seo_title($title)
{
    if (ecolitio_is_public_makeparts_view()) {
        return 'Makeparts · BMS Daly, Níquel Puro, Aislamiento y Equipos de Litio | EcoLitio';
    }
    return $title;
}

add_filter('aioseo_description', 'ecolitio_makeparts_seo_description', 100);
function ecolitio_makeparts_seo_description($desc)
{
    if (ecolitio_is_public_makeparts_view()) {
        return 'Componentes profesionales Makeparts para fabricar y reparar baterías de litio: BMS Daly, níquel puro 18650/21700, Kapton, papel cebada, cables AWG y soldadoras.';
    }
    return $desc;
}
