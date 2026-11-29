<?php
/**
 * EcoLitio Public Celdas PowerCycle (/categoria-producto/celdas/, Template 2481)
 *
 * Minimalist & premium laboratory cell catalog strictly isolated from B2B taller roles
 * via ecolitio_is_public_shopper():
 *   - Adds `eco-public-celdas` body class ONLY on public /categoria-producto/celdas/.
 *   - Orders flagship cells logically (LG 18650 -> Samsung 48X -> Molicel P42A -> Molicel P45B).
 *   - Server-side injects the framed PowerCycle Studio Hero + Interactive Filter/Sort Toolbar
 *     before the Loop Grid (`9f02267`) and the Interactive Pack Cell Calculator + Technical
 *     Comparison Matrix + Verification Protocol + Custom Pack CTA after the Loop Grid.
 *   - Provides localized technical cell telemetry (`window.ecoCeldasConfig`) to js/public-celdas.js.
 *
 * @package Ecolitio
 * @since   1.2.0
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
 * Structured technical specifications for the PowerCycle lithium cell lineup.
 *
 * @return array<int, array<string, mixed>>
 */
function ecolitio_get_celdas_catalog_specs()
{
    return array(
        2131 => array(
            'id'         => 2131,
            'shortName'  => 'LG MH1 18650',
            'fullName'   => 'Celda PowerCycle LG 18650 – 3,2Ah',
            'brand'      => 'LG Chem',
            'format'     => '18650',
            'dims'       => '18 × 65 mm',
            'ah'         => 3.2,
            'mahLabel'   => '3.200 mAh',
            'ahLabel'    => '3,2 Ah',
            'wh'         => 11.5,
            'whLabel'    => '11,5 Wh',
            'dischargeA' => 10,
            'ampLabel'   => '10 A',
            'nomV'       => 3.6,
            'maxV'       => 4.2,
            'price'      => 1.69,
            'badgeLeft'  => '18650 · LG',
            'badgeRight' => '10A CONT.',
            'highDrain'  => false,
            'highCap'    => false,
            'roleTag'    => 'Chasis compacto 18650 y movilidad urbana',
            'idealUse'   => 'Patinetes 18650 (Xiaomi/Ninebot), movilidad ligera y bricolaje electrónico',
            'rank'       => 1,
            'url'        => home_url('/producto/celda-powercycle-lg-18650-3-2ah/'),
        ),
        2122 => array(
            'id'         => 2122,
            'shortName'  => 'Samsung 48X 21700',
            'fullName'   => 'Celda PowerCycle Samsung 48X 21700 – 4,8Ah',
            'brand'      => 'Samsung SDI',
            'format'     => '21700',
            'dims'       => '21 × 70 mm',
            'ah'         => 4.8,
            'mahLabel'   => '4.800 mAh',
            'ahLabel'    => '4,8 Ah',
            'wh'         => 17.3,
            'whLabel'    => '17,3 Wh',
            'dischargeA' => 10,
            'ampLabel'   => '10 A',
            'nomV'       => 3.6,
            'maxV'       => 4.2,
            'price'      => 1.57,
            'badgeLeft'  => '21700 · SAMSUNG',
            'badgeRight' => '4,8Ah DENSIDAD',
            'highDrain'  => false,
            'highCap'    => true,
            'roleTag'    => 'Máxima autonomía y mejor relación €/Wh',
            'idealUse'   => 'Packs de gran autonomía, e-bikes, patinetes touring y almacenamiento',
            'rank'       => 2,
            'url'        => home_url('/producto/celda-powercycle-samsung-48x-21700-4-8ah/'),
        ),
        2127 => array(
            'id'         => 2127,
            'shortName'  => 'Molicel P42A 21700',
            'fullName'   => 'Celda PowerCycle Molicel P42A 21700 – 4,2Ah',
            'brand'      => 'Molicel',
            'format'     => '21700',
            'dims'       => '21 × 70 mm',
            'ah'         => 4.2,
            'mahLabel'   => '4.200 mAh',
            'ahLabel'    => '4,2 Ah',
            'wh'         => 15.1,
            'whLabel'    => '15,1 Wh',
            'dischargeA' => 45,
            'ampLabel'   => '45 A',
            'nomV'       => 3.6,
            'maxV'       => 4.2,
            'price'      => 2.78,
            'badgeLeft'  => '21700 · MOLICEL',
            'badgeRight' => '45A POTENCIA',
            'highDrain'  => true,
            'highCap'    => false,
            'roleTag'    => 'Alta descarga continua para Dual motor',
            'idealUse'   => 'Patinetes Dual motor, controladoras de alto amperaje y herramientas',
            'rank'       => 3,
            'url'        => home_url('/producto/celda-powercycle-molicel-p42a-21700-4-2ah/'),
        ),
        2129 => array(
            'id'         => 2129,
            'shortName'  => 'Molicel P45B 21700',
            'fullName'   => 'Celda PowerCycle Molicel P45B 21700 – 4,5Ah',
            'brand'      => 'Molicel',
            'format'     => '21700',
            'dims'       => '21 × 70 mm',
            'ah'         => 4.5,
            'mahLabel'   => '4.500 mAh',
            'ahLabel'    => '4,5 Ah',
            'wh'         => 16.2,
            'whLabel'    => '16,2 Wh',
            'dischargeA' => 45,
            'ampLabel'   => '45 A',
            'nomV'       => 3.6,
            'maxV'       => 4.2,
            'price'      => 3.03,
            'badgeLeft'  => '21700 · MOLICEL',
            'badgeRight' => '45A TOPE GAMA',
            'highDrain'  => true,
            'highCap'    => true,
            'roleTag'    => 'Potencia extrema 45A con mínima caída de tensión',
            'idealUse'   => 'Sistemas 60V–72V de alta demanda, competición y movilidad pesada',
            'rank'       => 4,
            'url'        => home_url('/producto/celda-powercycle-molicel-p45b-21700-4-5ah/'),
        ),
    );
}

/**
 * Sync live WooCommerce prices/URLs into the Celdas spec map so frontend data is always exact.
 *
 * @return array<int, array<string, mixed>>
 */
function ecolitio_get_live_celdas_specs()
{
    $specs = ecolitio_get_celdas_catalog_specs();

    if (function_exists('wc_get_product')) {
        foreach ($specs as $pid => &$row) {
            $prod = wc_get_product($pid);
            if ($prod) {
                $live_price = function_exists('wc_get_price_to_display')
                    ? (float) wc_get_price_to_display($prod)
                    : (float) $prod->get_price();
                if ($live_price > 0) {
                    $row['price'] = round($live_price, 2);
                }
                $perm = get_permalink($pid);
                if ($perm) {
                    $row['url'] = $perm;
                }
            }
        }
        unset($row);
    }

    return $specs;
}

/**
 * Build localized JS configuration passed to js/public-celdas.js.
 *
 * @return array<string, mixed>
 */
function ecolitio_get_celdas_js_config()
{
    return array(
        'cells'       => ecolitio_get_live_celdas_specs(),
        'cartBaseUrl' => home_url('/'),
        'customUrl'   => home_url('/producto/bateria-medida/'),
        'makepartsUrl'=> home_url('/categoria-producto/makeparts/'),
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
 * Render the framed PowerCycle Studio Hero Monolith & Interactive Filter/Sort Toolbar.
 *
 * Zero uppercase eyebrows/kickers above main titles and zero emojis.
 *
 * @return string
 */
function ecolitio_render_celdas_top_html()
{
    global $wp_query;
    $total    = isset($wp_query->found_posts) && $wp_query->found_posts > 0 ? (int) $wp_query->found_posts : 4;
    $hero_img = esc_url(home_url('/wp-content/uploads/2026/11/ecolitio-celdas-powercycle-estudio.jpg'));

    ob_start();
    ?>
    <header class="eco-celdas-hero" aria-label="Celdas de litio PowerCycle">
        <div class="eco-celdas-hero__main">
            <div class="eco-celdas-hero__copy">
                <h1 class="eco-celdas-hero__title">
                    Celdas de litio <span class="eco-lime-text">PowerCycle.</span>
                </h1>
                <p class="eco-celdas-hero__lead">
                    Celdas cilíndricas 18650 y 21700 originales de LG, Samsung y Molicel verificadas una a una en laboratorio. Certificamos capacidad real, impedancia interna en mΩ y más del 80&nbsp;% de vida útil con 12 meses de garantía directa.
                </p>
                <div class="eco-celdas-hero__actions">
                    <a href="#eco-celdas-catalogo" class="eco-min-btn eco-min-btn--primary">
                        <span>Explorar celdas</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                    </a>
                    <a href="#eco-celdas-calculadora" class="eco-min-btn eco-min-btn--outline">
                        <span>Calculadora de pack</span>
                    </a>
                    <a href="#eco-celdas-comparativa" class="eco-celdas-hero__text-link">
                        <span>Tabla comparativa</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <div class="eco-celdas-hero__stage">
                <img
                    src="<?php echo $hero_img; ?>"
                    alt="Celdas cilíndricas 18650 y 21700 en acero cepillado sobre bloque técnico anodizado junto a tira de níquel puro"
                    width="1200"
                    height="896"
                    fetchpriority="high"
                    decoding="async"
                >
            </div>
        </div>

        <div class="eco-celdas-hero__telemetry" aria-label="Parámetros técnicos de la gama PowerCycle">
            <div class="eco-celdas-metric">
                <strong>18650 y 21700</strong>
                <span>Formatos cilíndricos estándar</span>
            </div>
            <div class="eco-celdas-metric">
                <strong>3,2 Ah – 4,8 Ah</strong>
                <span>Capacidad nominal verificada</span>
            </div>
            <div class="eco-celdas-metric">
                <strong>Hasta 45 A</strong>
                <span>Descarga continua en gama Molicel</span>
            </div>
            <div class="eco-celdas-metric">
                <strong>&gt; 80&nbsp;% SOH · 12 meses</strong>
                <span>Salud certificada y garantía en España</span>
            </div>
        </div>
    </header>

    <div id="eco-celdas-catalogo" class="eco-celdas-toolbar">
        <div class="eco-celdas-toolbar__head">
            <div class="eco-celdas-toolbar__title-group">
                <h2 class="eco-celdas-sec-title">Gama disponible</h2>
                <span id="eco-celdas-live-count" class="eco-celdas-count"><?php echo esc_html(sprintf('%d referencias en stock', $total)); ?></span>
            </div>

            <div class="eco-celdas-sort">
                <label for="eco-celdas-sort-select" class="eco-celdas-sort__label">Ordenar</label>
                <select id="eco-celdas-sort-select" class="eco-celdas-sort__select" aria-label="Ordenar celdas PowerCycle">
                    <option value="rank">Gama técnica</option>
                    <option value="price-asc">Precio: menor a mayor</option>
                    <option value="price-desc">Precio: mayor a menor</option>
                    <option value="cap-desc">Mayor capacidad (Ah)</option>
                    <option value="amp-desc">Mayor descarga (A)</option>
                </select>
            </div>
        </div>

        <div class="eco-celdas-filters" role="tablist" aria-label="Filtrar celdas por formato o prestación">
            <button type="button" class="eco-celdas-filter-btn is-active" data-celda-filter="all">Todas</button>
            <button type="button" class="eco-celdas-filter-btn" data-celda-filter="21700">Formato 21700</button>
            <button type="button" class="eco-celdas-filter-btn" data-celda-filter="18650">Formato 18650</button>
            <button type="button" class="eco-celdas-filter-btn" data-celda-filter="high-drain">Alta descarga · 45 A</button>
            <button type="button" class="eco-celdas-filter-btn" data-celda-filter="high-cap">Alta densidad · ≥ 4,5 Ah</button>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Render the Interactive Pack Cell Calculator, Technical Comparison Matrix,
 * PowerCycle Quality Protocol, and Custom Pack / Makeparts CTA Strip.
 *
 * @return string
 */
function ecolitio_render_celdas_bottom_html()
{
    $specs         = ecolitio_get_live_celdas_specs();
    $custom_url    = esc_url(home_url('/producto/bateria-medida/'));
    $makeparts_url = esc_url(home_url('/categoria-producto/makeparts/'));

    ob_start();
    ?>
    <section id="eco-celdas-calculadora" class="eco-celdas-calc" aria-label="Calculadora de celdas para baterías">
        <div class="eco-celdas-calc__grid">
            <div class="eco-celdas-calc__controls">
                <h2 class="eco-celdas-sec-title">Calculadora de lote para tu pack</h2>
                <p class="eco-celdas-sec-desc">
                    Selecciona el modelo de celda, el voltaje nominal y las ramas en paralelo para conocer al instante cuántas unidades necesitas, la energía resultante y el coste exacto del lote.
                </p>

                <div class="eco-celdas-field">
                    <label for="eco-calc-cell">Celda seleccionada</label>
                    <select id="eco-calc-cell">
                        <?php foreach ($specs as $pid => $cell) : ?>
                            <option value="<?php echo esc_attr((string) $pid); ?>" <?php selected($pid, 2122); ?>>
                                <?php
                                echo esc_html(sprintf(
                                    '%s · %s · %s (%s € / ud.)',
                                    $cell['shortName'],
                                    $cell['ahLabel'],
                                    $cell['ampLabel'],
                                    number_format((float) $cell['price'], 2, ',', '.')
                                ));
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="eco-celdas-field-row">
                    <div class="eco-celdas-field">
                        <label>Voltaje del pack (Serie)</label>
                        <div class="eco-celdas-seg" id="eco-calc-series" role="radiogroup" aria-label="Voltaje del pack">
                            <button type="button" class="eco-celdas-seg__btn" data-series="7" data-volt="24V">24V · 7S</button>
                            <button type="button" class="eco-celdas-seg__btn is-active" data-series="10" data-volt="36V">36V · 10S</button>
                            <button type="button" class="eco-celdas-seg__btn" data-series="13" data-volt="48V">48V · 13S</button>
                            <button type="button" class="eco-celdas-seg__btn" data-series="14" data-volt="52V">52V · 14S</button>
                            <button type="button" class="eco-celdas-seg__btn" data-series="16" data-volt="60V">60V · 16S</button>
                            <button type="button" class="eco-celdas-seg__btn" data-series="20" data-volt="72V">72V · 20S</button>
                        </div>
                    </div>

                    <div class="eco-celdas-field">
                        <label>Ramas en paralelo (P)</label>
                        <div class="eco-celdas-seg eco-celdas-seg--p" id="eco-calc-parallel" role="radiogroup" aria-label="Ramas en paralelo">
                            <button type="button" class="eco-celdas-seg__btn" data-parallel="2">2P</button>
                            <button type="button" class="eco-celdas-seg__btn" data-parallel="3">3P</button>
                            <button type="button" class="eco-celdas-seg__btn is-active" data-parallel="4">4P</button>
                            <button type="button" class="eco-celdas-seg__btn" data-parallel="5">5P</button>
                            <button type="button" class="eco-celdas-seg__btn" data-parallel="6">6P</button>
                            <button type="button" class="eco-celdas-seg__btn" data-parallel="8">8P</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="eco-celdas-calc__result" aria-live="polite">
                <div class="eco-celdas-calc__result-head">
                    <div>
                        <span class="eco-celdas-calc__caption">Unidades requeridas</span>
                        <strong id="eco-calc-out-units" class="eco-celdas-calc__big">40 celdas</strong>
                    </div>
                    <span id="eco-calc-out-matrix" class="eco-celdas-calc__pill">Matriz 10S4P · 36V</span>
                </div>

                <div class="eco-celdas-calc__metrics">
                    <div class="eco-celdas-calc__mcard">
                        <span>Capacidad y energía</span>
                        <strong id="eco-calc-out-cap">19,2 Ah · 691 Wh</strong>
                        <small id="eco-calc-out-charge">Carga máx. 42,0 V · Corte 25,0 V</small>
                    </div>
                    <div class="eco-celdas-calc__mcard">
                        <span>Descarga máx. continua</span>
                        <strong id="eco-calc-out-amp">Hasta 40 A</strong>
                        <small id="eco-calc-out-format">Formato 21700 · Samsung SDI</small>
                    </div>
                </div>

                <div class="eco-celdas-calc__total">
                    <div>
                        <span>Importe del lote de celdas</span>
                        <small id="eco-calc-out-unit-note">40 uds. × 1,57 € · IVA incluido</small>
                    </div>
                    <strong id="eco-calc-out-price">62,80 €</strong>
                </div>

                <div class="eco-celdas-calc__actions">
                    <a id="eco-calc-add-btn" href="<?php echo esc_url(add_query_arg(array('add-to-cart' => 2122, 'quantity' => 40), home_url('/'))); ?>" class="eco-min-btn eco-min-btn--primary">
                        <span id="eco-calc-add-label">Añadir 40 celdas al carrito</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                    <a id="eco-calc-view-btn" href="<?php echo esc_url($specs[2122]['url']); ?>" class="eco-min-btn eco-min-btn--outline">
                        <span>Ver ficha técnica</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section id="eco-celdas-comparativa" class="eco-celdas-compare" aria-label="Comparativa técnica de celdas PowerCycle">
        <div class="eco-celdas-compare__head">
            <h2 class="eco-celdas-sec-title">Comparativa técnica PowerCycle</h2>
            <p class="eco-celdas-sec-desc">Especificaciones eléctricas reales verificadas por unidad para ayudarte a elegir entre densidad energética, tamaño compacto o máxima entrega de corriente.</p>
        </div>

        <div class="eco-celdas-table-wrap">
            <table class="eco-celdas-table">
                <thead>
                    <tr>
                        <th>Modelo</th>
                        <th>Formato</th>
                        <th>Capacidad</th>
                        <th>Energía</th>
                        <th>Descarga cont.</th>
                        <th>Tensión nom. / máx.</th>
                        <th>Aplicación principal</th>
                        <th>Precio / ud.</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($specs as $cell) : ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url($cell['url']); ?>" class="eco-celdas-table__model">
                                    <strong><?php echo esc_html($cell['shortName']); ?></strong>
                                    <span><?php echo esc_html($cell['brand']); ?></span>
                                </a>
                            </td>
                            <td>
                                <span class="eco-celdas-table__fmt"><?php echo esc_html($cell['format']); ?></span>
                                <small><?php echo esc_html($cell['dims']); ?></small>
                            </td>
                            <td><strong><?php echo esc_html($cell['ahLabel']); ?></strong><small><?php echo esc_html($cell['mahLabel']); ?></small></td>
                            <td><?php echo esc_html($cell['whLabel']); ?></td>
                            <td>
                                <span class="eco-celdas-table__amp <?php echo $cell['highDrain'] ? 'is-high' : ''; ?>">
                                    <?php echo esc_html($cell['ampLabel']); ?>
                                </span>
                            </td>
                            <td>3,6 V / 4,2 V</td>
                            <td class="eco-celdas-table__use"><?php echo esc_html($cell['idealUse']); ?></td>
                            <td class="eco-celdas-table__price"><?php echo esc_html(number_format((float) $cell['price'], 2, ',', '.') . ' €'); ?></td>
                            <td class="eco-celdas-table__cta">
                                <a href="<?php echo esc_url($cell['url']); ?>">Ver celda →</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="eco-celdas-protocol" aria-label="Estándar de verificación PowerCycle">
        <h2 class="eco-celdas-sec-title">Estándar de verificación PowerCycle</h2>
        <div class="eco-celdas-pillars">
            <article class="eco-celdas-pillar">
                <span class="eco-celdas-pillar__num">01</span>
                <h3>Capacidad útil certificada (&gt; 80&nbsp;% SOH)</h3>
                <p>Cada celda supera un ciclo completo de carga y descarga controlada en banco de pruebas para certificar su capacidad efectiva antes de salir del laboratorio.</p>
            </article>
            <article class="eco-celdas-pillar">
                <span class="eco-celdas-pillar__num">02</span>
                <h3>Emparejamiento por impedancia (mΩ)</h3>
                <p>Agrupamos los lotes por resistencia interna AC y tensión en reposo para asegurar que todas las ramas trabajen equilibradas y sin sobrecalentamiento.</p>
            </article>
            <article class="eco-celdas-pillar">
                <span class="eco-celdas-pillar__num">03</span>
                <h3>Garantía directa de 12 meses</h3>
                <p>Química original de LG Chem, Samsung SDI y Molicel revisada en España con trazabilidad de lote y soporte directo de ingeniería EcoLitio.</p>
            </article>
        </div>
    </section>

    <section class="eco-celdas-bottom-cta" aria-label="Fabricación a medida y materiales Makeparts">
        <div class="eco-celdas-bottom-cta__copy">
            <h2>¿Prefieres recibir la batería ya soldada y lista para instalar?</h2>
            <p>Ensamblamos packs completos de 12V a 72V con níquel puro, doble aislamiento y BMS calibrado, o te suministramos níquel, BMS Daly y aislantes en Makeparts.</p>
        </div>
        <div class="eco-celdas-bottom-cta__actions">
            <a href="<?php echo $custom_url; ?>" class="eco-min-btn eco-min-btn--primary">
                <span>Configurar batería a medida</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
            <a href="<?php echo $makeparts_url; ?>" class="eco-min-btn eco-min-btn--outline">
                <span>Ver BMS y materiales Makeparts</span>
            </a>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

/**
 * Inject top & bottom Celdas PowerCycle sections cleanly around Elementor Loop Grid (`9f02267`)
 * on public /categoria-producto/celdas/ requests (zero FOUC, zero impact on other categories).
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

    if (strpos($widget_content, 'eco-celdas-hero') !== false) {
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
        return 'Celdas de Litio 18650 y 21700 PowerCycle | LG, Samsung y Molicel · EcoLitio';
    }
    return $title;
}

add_filter('aioseo_description', 'ecolitio_celdas_seo_description', 100);
function ecolitio_celdas_seo_description($desc)
{
    if (ecolitio_is_public_celdas_view()) {
        return 'Celdas cilíndricas de ion-litio 18650 y 21700 PowerCycle (LG MH1, Samsung 48X, Molicel P42A y P45B) verificadas en laboratorio con >80% SOH y 12 meses de garantía.';
    }
    return $desc;
}
