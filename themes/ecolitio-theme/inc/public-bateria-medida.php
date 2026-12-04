<?php
/**
 * EcoLitio Public Batería a Medida (/producto/bateria-medida/, Product 4616, Template 3913)
 *
 * Strictly isolated from B2B taller roles via ecolitio_is_public_shopper():
 *   - Adds `eco-public-medida` body class ONLY on Product 4616 for public shoppers.
 *   - Provides 3 modular shortcodes embedded in Elementor template 3913:
 *       [ecolitio_medida_hero]
 *       [ecolitio_medida_live_panel]
 *       [ecolitio_medida_specs_section]
 *   - All shortcodes return an empty string for B2B roles (taller_sabway,
 *     taller_del_patinete, taller_ecolife), preserving B2B configurator views 100% untouched.
 *   - Preserves 100% of [sabway_battery_form product_id="4616" battery_type="medida"]
 *     DOM IDs, field names, pricing matrix AJAX, slider sync, and WooCommerce cart hooks.
 *
 * @package Ecolitio
 * @since   1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Determine whether the current request is the public /producto/bateria-medida/ product view.
 *
 * @return bool
 */
function ecolitio_is_public_medida_view()
{
    if (!function_exists('is_singular') || !is_singular('product')) {
        return false;
    }

    if (!function_exists('ecolitio_is_public_shopper') || !ecolitio_is_public_shopper()) {
        return false;
    }

    $product_id = (int) get_queried_object_id();
    if ($product_id === 4616) {
        return true;
    }

    $post = get_post($product_id);
    return ($post && isset($post->post_name) && $post->post_name === 'bateria-medida');
}

/**
 * Add dedicated `eco-public-medida` body class strictly for public shoppers on Product 4616.
 */
add_filter('body_class', 'ecolitio_add_public_medida_body_class', 25);
function ecolitio_add_public_medida_body_class($classes)
{
    if (ecolitio_is_public_medida_view()) {
        $classes[] = 'eco-public-medida';
    }
    return $classes;
}

/**
 * Resolve minimum published variation price for Product 4616 dynamically from WooCommerce.
 *
 * @return string Formatted EUR price string (e.g. "50,20 €")
 */
function ecolitio_get_medida_min_price_label()
{
    if (function_exists('wc_get_product')) {
        $product = wc_get_product(4616);
        if ($product && method_exists($product, 'get_variation_price')) {
            $min_price = (float) $product->get_variation_price('min', true);
            if ($min_price > 0) {
                return number_format($min_price, 2, ',', '.') . ' €';
            }
        }
    }
    return '50,20 €';
}

/**
 * Shortcode [ecolitio_medida_hero]:
 * Distinct Centered Studio Configurator Masthead + 4-Metric Horizontal Spec Bar
 * (intentionally distinct from the 2-column split heroes on Inicio and Tienda,
 * with zero eyebrows/breadcrumbs above the title, placing the interactive split
 * studio configurator immediately above the fold).
 */
add_shortcode('ecolitio_medida_hero', 'ecolitio_render_medida_hero_shortcode');
function ecolitio_render_medida_hero_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    $min_price = ecolitio_get_medida_min_price_label();

    ob_start();
    ?>
    <header class="eco-medida-masthead" aria-label="Configurador de batería de litio a medida EcoLitio">
        <div class="eco-medida-wrap">
            <div class="eco-medida-masthead__head">
                <h1 class="eco-medida-masthead__title">
                    Batería de litio <span class="eco-lime-text">a medida.</span>
                </h1>
                <p class="eco-medida-masthead__lead">
                    Selecciona voltaje, capacidad, dimensiones y conectores en tiempo real. Fabricada bajo pedido en España con celdas LG 21700 verificadas y níquel puro.
                </p>
            </div>

            <div class="eco-medida-metrics" role="list" aria-label="Parámetros técnicos base">
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>12V – 60V</strong>
                    <span>Voltajes disponibles</span>
                </div>
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>5 Ah – 40 Ah</strong>
                    <span>Capacidad a elección</span>
                </div>
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>LG 21700</strong>
                    <span>Celda base certificada</span>
                </div>
                <div class="eco-medida-metrics__item" role="listitem">
                    <strong>Desde <?php echo esc_html($min_price); ?></strong>
                    <span>Cálculo instantáneo</span>
                </div>
            </div>
        </div>
    </header>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_medida_live_panel]:
 * Left-column Sticky Studio Showcase & Live Configuration Ledger synced with form inputs.
 * Includes dual-layer crossfade studio stage + real-time connector preview dock.
 */
add_shortcode('ecolitio_medida_live_panel', 'ecolitio_render_medida_live_panel_shortcode');
function ecolitio_render_medida_live_panel_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    $uploads_base = trailingslashit(home_url('/wp-content/uploads/2026/11'));
    $theme_assets = trailingslashit(get_stylesheet_directory_uri() . '/assets');

    $studio_media = array(
        'initial'  => esc_url($uploads_base . 'ecolitio-tienda-catalogo-estudio.jpg'),
        'v12'      => esc_url($uploads_base . 'ecolitio-medida-pack-compacto.jpg'),
        'v24'      => esc_url($uploads_base . 'ecolitio-medida-pack-24v.jpg'),
        'v36'      => esc_url($uploads_base . 'ecolitio-bateria-medida-estudio.jpg'),
        'v48'      => esc_url($uploads_base . 'ecolitio-medida-pack-48v.jpg'),
        'v52'      => esc_url($uploads_base . 'ecolitio-medida-pack-52v.jpg'),
        'v60'      => esc_url($uploads_base . 'ecolitio-medida-pack-alta-capacidad.jpg'),
        'internal' => esc_url($uploads_base . 'ecolitio-medida-ubicacion-interna.jpg'),
        'external' => esc_url($uploads_base . 'ecolitio-medida-ubicacion-externa.jpg'),
    );

    $min_price = ecolitio_get_medida_min_price_label();

    ob_start();
    ?>
    <aside
        class="eco-medida-summary"
        aria-label="Resumen en vivo de tu batería a medida"
        data-media-initial="<?php echo $studio_media['initial']; ?>"
        data-media-v12="<?php echo $studio_media['v12']; ?>"
        data-media-v24="<?php echo $studio_media['v24']; ?>"
        data-media-v36="<?php echo $studio_media['v36']; ?>"
        data-media-v48="<?php echo $studio_media['v48']; ?>"
        data-media-v52="<?php echo $studio_media['v52']; ?>"
        data-media-v60="<?php echo $studio_media['v60']; ?>"
        data-media-internal="<?php echo $studio_media['internal']; ?>"
        data-media-external="<?php echo $studio_media['external']; ?>"
        data-assets-base="<?php echo esc_url($theme_assets); ?>"
    >
        <div class="eco-medida-summary__visual" id="eco-medida-dynamic-stage">
            <img
                id="eco-stage-img-a"
                class="eco-stage-img is-visible"
                src="<?php echo $studio_media['initial']; ?>"
                alt="Vista previa en estudio de tu batería de litio a medida EcoLitio"
                width="1200"
                height="896"
                fetchpriority="high"
                decoding="async"
            >
            <img
                id="eco-stage-img-b"
                class="eco-stage-img"
                src="<?php echo $studio_media['initial']; ?>"
                alt=""
                aria-hidden="true"
                width="1200"
                height="896"
                decoding="async"
            >

            <div class="eco-medida-stage-hud">
                <span id="eco-medida-stage-caption" class="eco-medida-stage-caption">
                    Pack a medida · Celdas LG 21700
                </span>

                <div id="eco-medida-connector-dock" class="eco-medida-connector-dock" hidden>
                    <div id="eco-dock-discharge" class="eco-dock-chip" hidden>
                        <span class="eco-dock-chip__thumb eco-dock-chip__thumb--dark">
                            <img id="eco-dock-discharge-img" src="" alt="">
                        </span>
                        <span id="eco-dock-discharge-txt" class="eco-dock-chip__txt"></span>
                    </div>
                    <div id="eco-dock-charge" class="eco-dock-chip" hidden>
                        <span class="eco-dock-chip__thumb eco-dock-chip__thumb--light">
                            <img id="eco-dock-charge-img" src="" alt="">
                        </span>
                        <span id="eco-dock-charge-txt" class="eco-dock-chip__txt"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="eco-medida-summary__body">
            <div class="eco-medida-summary__price-head">
                <div>
                    <span class="eco-medida-summary__label">Precio estimado</span>
                    <div
                        id="eco-medida-live-price"
                        class="eco-medida-summary__price is-placeholder"
                        data-base-price="<?php echo esc_attr($min_price); ?>"
                    >
                        Desde <?php echo esc_html($min_price); ?>
                    </div>
                </div>
                <span id="eco-medida-live-step-pill" class="eco-medida-summary__step">Paso 1 de 4</span>
            </div>
            <p id="eco-medida-live-price-note" class="eco-medida-summary__price-note">
                Selecciona voltaje y amperaje para calcular el importe exacto · IVA incl.
            </p>

            <dl class="eco-medida-summary__list">
                <div class="eco-medida-summary__row" data-summary-row="voltage">
                    <dt>Voltaje</dt>
                    <dd data-summary-val="voltage">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="amperage">
                    <dt>Capacidad</dt>
                    <dd data-summary-val="amperage">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="autonomy">
                    <dt>Autonomía est.</dt>
                    <dd data-summary-val="autonomy">—</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="location">
                    <dt>Ubicación</dt>
                    <dd data-summary-val="location">Externa</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="dimensions" hidden>
                    <dt>Cajón (Al×An×La)</dt>
                    <dd data-summary-val="dimensions">—</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="motors">
                    <dt>Motorización</dt>
                    <dd data-summary-val="motors">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="model" hidden>
                    <dt>Patinete</dt>
                    <dd data-summary-val="model">—</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="connector">
                    <dt>Descarga</dt>
                    <dd data-summary-val="connector">Pendiente</dd>
                </div>
                <div class="eco-medida-summary__row" data-summary-row="charge">
                    <dt>Carga</dt>
                    <dd data-summary-val="charge">Pendiente</dd>
                </div>
            </dl>

            <div class="eco-medida-summary__foot">
                <p class="eco-medida-summary__assurance">
                    Ensamblaje en España · Celdas LG 21700 emparejadas · Garantía técnica EcoLitio
                </p>
                <a
                    href="https://wa.me/34603971543?text=Hola%20EcoLitio%2C%20necesito%20asesoramiento%20para%20configurar%20una%20bater%C3%ADa%20a%20medida"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="eco-medida-summary__help"
                >
                    <span>¿Dudas con medidas o BMS? Consulta al laboratorio</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </aside>
    <?php
    return ob_get_clean();
}

/**
 * Shortcode [ecolitio_medida_specs_section]:
 * Crisp Light Platinum (#F4F5F7) technical specs (LG 21700 cell table) +
 * 3-step Spanish workshop assembly process + matte obsidian bridge strip.
 */
add_shortcode('ecolitio_medida_specs_section', 'ecolitio_render_medida_specs_section_shortcode');
function ecolitio_render_medida_specs_section_shortcode()
{
    if (!ecolitio_is_public_shopper()) {
        return '';
    }

    $baterias_url = esc_url(home_url('/categoria-producto/baterias/'));
    $repara_url   = esc_url(home_url('/producto/reparaciones/'));

    ob_start();
    ?>
    <section id="eco-medida-specs" class="eco-medida-light-band" aria-label="Especificaciones técnicas y proceso de fabricación">
        <div class="eco-medida-wrap">
            <div class="eco-medida-light-grid">
                <article class="eco-medida-card">
                    <h2 class="eco-medida-card__title">Especificaciones de celda base LG 21700</h2>
                    <p class="eco-medida-card__lead">
                        Cada pack personalizado se construye con celdas <strong>LG 21700</strong> originales emparejadas por resistencia interna, cinta de níquel puro y BMS calibrado para el consumo real de tu vehículo.
                    </p>

                    <dl class="eco-medida-spec-table">
                        <div class="eco-medida-spec-table__row">
                            <dt>Formato de celda</dt>
                            <dd>21700</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Química</dt>
                            <dd>Li-ion (LG original)</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Capacidad nominal por celda</dt>
                            <dd>5.000 mAh (5 Ah)</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Voltaje nominal / máx. carga</dt>
                            <dd>3,6 V / 4,2 V</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Descarga continua por celda</dt>
                            <dd>14,4 A</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Voltaje de corte de descarga</dt>
                            <dd>2,5 V</dd>
                        </div>
                        <div class="eco-medida-spec-table__row">
                            <dt>Peso aprox. por celda</dt>
                            <dd>70 g</dd>
                        </div>
                    </dl>
                </article>

                <article class="eco-medida-card">
                    <h2 class="eco-medida-card__title">Cómo fabricamos tu batería</h2>
                    <p class="eco-medida-card__lead">
                        Sin intermediarios ni packs genéricos. Cada batería se verifica individualmente antes de salir de nuestro taller técnico.
                    </p>

                    <ol class="eco-medida-process">
                        <li class="eco-medida-process__item">
                            <span class="eco-medida-process__num">01</span>
                            <div>
                                <h3>Validación técnica y emparejamiento</h3>
                                <p>Revisamos el espacio del cajón, la potencia de tus motores y seleccionamos celdas LG 21700 equilibradas por voltaje y resistencia interna.</p>
                            </div>
                        </li>
                        <li class="eco-medida-process__item">
                            <span class="eco-medida-process__num">02</span>
                            <div>
                                <h3>Soldadura en níquel puro y BMS</h3>
                                <p>Ensamblamos la matriz por puntos con níquel de alta conductividad, doble aislamiento técnico (papel cebada y Kapton) y BMS dimensionado.</p>
                            </div>
                        </li>
                        <li class="eco-medida-process__item">
                            <span class="eco-medida-process__num">03</span>
                            <div>
                                <h3>Test de carga y envío protegido</h3>
                                <p>Realizamos prueba real de carga, descarga y balanceo antes de encapsular el pack y enviarlo con embalaje técnico y garantía EcoLitio.</p>
                            </div>
                        </li>
                    </ol>
                </article>
            </div>

            <div class="eco-medida-bridge">
                <div class="eco-medida-bridge__copy">
                    <h2>¿Prefieres una batería estándar o reparar tu pack actual?</h2>
                    <p>Explora nuestros packs de 24V a 60V listos para envío o solicita diagnóstico gratuito en nuestro taller de reparación.</p>
                </div>
                <div class="eco-medida-bridge__actions">
                    <a href="<?php echo $baterias_url; ?>" class="eco-min-btn eco-min-btn--primary">
                        <span>Ver baterías estándar</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                    <a href="<?php echo $repara_url; ?>" class="eco-min-btn eco-min-btn--outline">
                        <span>Reparar batería</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
