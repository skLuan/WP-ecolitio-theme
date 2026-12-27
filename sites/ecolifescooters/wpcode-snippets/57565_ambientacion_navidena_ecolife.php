<?php
/**
 * EcoLife Scooters — Ambientación Navideña Integral V5 (Toda la Web + Opción 1 + Física Sutil)
 * --------------------------------------------------------------------------------------------
 *  1. Cabecera global en toda la web: guirnalda festoneada continua de abeto, escarcha, lazos
 *     y micro-destellos cálidos + ramas esquineras con piñas, acebo y esferas 3D + gorro en ES.
 *  2. Divisores de cresta nevada entre secciones y esquineras de abeto en bloques oscuros.
 *  3. Emblemas botánicos simétricos bajo títulos de sección, categorías, carrito y mi cuenta.
 *  4. Todas las tarjetas de producto + las 5 tarjetas de Categorías Principales + tarjetas de
 *     Reseñas de clientes decoradas con ramitas de abeto/acebo, mini esferas y nieve.
 *  5. Píldoras de filtro del catálogo (TODOS, ECOXTREM, SMARTGYRO, DUALTRON...), panel del
 *     Mega-Buscador inteligente y cajas de Carrito / Mi Cuenta vestidas de Navidad.
 *  6. Botones principales con manto de nieve esculpida ("Snow Caps").
 *  7. Panorama invernal nórdico sobre el Footer en todas las páginas.
 *  8. Nevada multicapa suave + LAS 2 MICRO-INTERACCIONES FÍSICAS:
 *     - Física real de péndulo en TODAS las esferas 3D según dirección y velocidad del cursor
 *       (cero chispas artificiales, oscilación pura amortiguada).
 *     - Desprendimiento sutil de granos de nieve blanca al pasar el cursor por botones/píldoras
 *       con nieve encima.
 *
 * 100 % REVERSIBLE:
 *  - Cero ediciones en Elementor, cero cambios en base de datos, cero imágenes de IA.
 *  - Apagado automático el 7 de enero (PHP + salvaguarda JS anti-caché LiteSpeed).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'ECOLIFE_XMAS_PREVIEW_ONLY' ) ) {
	define( 'ECOLIFE_XMAS_PREVIEW_ONLY', false );
}

if ( ! defined( 'ECOLIFE_XMAS_END_DATE' ) ) {
	define( 'ECOLIFE_XMAS_END_DATE', '2027-01-07 00:00:00' );
}

function ecolife_xmas_should_render() {
	if ( is_admin() || isset( $_GET['elementor-preview'] ) ) {
		return false;
	}
	if ( isset( $_GET['sin_navidad'] ) && '1' === $_GET['sin_navidad'] ) {
		return false;
	}
	if ( current_time( 'timestamp' ) >= strtotime( ECOLIFE_XMAS_END_DATE ) ) {
		return false;
	}
	if ( ECOLIFE_XMAS_PREVIEW_ONLY ) {
		return isset( $_GET['navidad_preview'] ) && '1' === $_GET['navidad_preview'];
	}
	return true;
}

add_action( 'wp_head', function() {
	if ( ! ecolife_xmas_should_render() ) {
		return;
	}
	?>
<style id="ecolife-xmas-css">
/* === ECOLIFE_XMAS_CSS_START === */
:root {
  --eco-xmas-header-h: 74px;
  --eco-xmas-gold: #F5C542;
  --eco-xmas-gold-soft: #FDE68A;
  --eco-xmas-crimson: #B91C1C;
  --eco-xmas-pine: #0C3F28;
}

/* --------------------------------------------------------------------------
 * 1. CENEFA GLOBAL PERSISTENTE BAJO LA CABECERA (VISIBLE EN TODA LA WEB)
 * -------------------------------------------------------------------------- */
#ecolife-xmas-header-garland {
  position: fixed;
  top: var(--eco-xmas-header-h, 74px);
  left: 0;
  width: 100%;
  height: 170px;
  overflow: hidden;
  pointer-events: none;
  z-index: 88;
  transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}

#ecolife-xmas-header-garland.is-compact .eco-xmas-garland-center {
  transform: translateY(-7px);
}

#ecolife-xmas-header-garland.is-compact .eco-xmas-bough {
  transform: translateY(-22px) scale(0.88);
}

.eco-xmas-garland-center {
  position: absolute;
  top: -2px;
  left: 160px;
  right: 160px;
  height: 32px;
  background-repeat: repeat-x;
  background-position: top center;
  background-size: 176px 32px;
  filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.34));
  transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}

.eco-xmas-bough {
  position: absolute;
  top: -3px;
  width: 230px;
  max-width: 24vw;
  height: auto;
  pointer-events: none;
  user-select: none;
  filter: drop-shadow(0 7px 14px rgba(0, 0, 0, 0.42));
  transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}

.eco-xmas-bough--left {
  left: -4px;
  transform-origin: top left;
}

.eco-xmas-bough--right {
  right: -4px;
  transform-origin: top right;
}

.eco-xmas-bough svg {
  display: block;
  width: 100%;
  height: auto;
  overflow: visible;
}

/* Respiro superior en páginas interiores (categorías, tienda, carrito y ficha de producto) */
body:not(.home) .elementor-page-title {
  padding-top: 26px !important;
}
body.single-product .elementor-location-single > .e-con:first-child,
body.single-product .ecolife-after-header > .e-con:first-child,
body.woocommerce-cart .ecolife-after-header > .e-con:first-child,
body.woocommerce-account .ecolife-after-header > .e-con:first-child {
  margin-top: 24px !important;
}

/* Gorro clásico de terciopelo sobre el logo ES */
.eco-xmas-logo-host {
  position: relative !important;
  display: inline-block !important;
  overflow: visible !important;
}

.eco-xmas-santa-hat {
  position: absolute;
  top: 15px;
  left: 14px;
  width: 31px;
  height: auto;
  pointer-events: none;
  z-index: 25;
  transform: rotate(-11deg);
  transform-origin: 40% 80%;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.55));
}

/* Esferas con pivote exacto en el enganche superior del cordón para física real */
.eco-xmas-phys-orb {
  will-change: transform;
}

/* --------------------------------------------------------------------------
 * 2. DIVISORES ESCÉNICOS DE NIEVE Y ESQUINERAS EN SECCIONES DEL SCROLL
 * -------------------------------------------------------------------------- */
.eco-xmas-section-framed {
  position: relative !important;
}

.eco-xmas-snow-ridge {
  position: absolute;
  top: -1px;
  left: 0;
  width: 100%;
  height: 36px;
  pointer-events: none;
  z-index: 14;
  overflow: hidden;
  line-height: 0;
}

.eco-xmas-snow-ridge svg {
  display: block;
  width: 100%;
  height: 100%;
}

.eco-xmas-sec-corners {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 135px;
  overflow: hidden;
  pointer-events: none;
  z-index: 12;
  border-top: 1px solid rgba(245, 197, 66, 0.38);
}

.eco-xmas-sec-bough {
  position: absolute;
  top: -2px;
  width: 155px;
  height: auto;
  filter: drop-shadow(0 5px 10px rgba(0, 0, 0, 0.45));
}

.eco-xmas-sec-bough--left {
  left: -4px;
}

.eco-xmas-sec-bough--right {
  right: -4px;
}

/* --------------------------------------------------------------------------
 * 3. EMBLEMAS BOTÁNICOS NAVIDEÑOS EN TÍTULOS DE SECCIÓN Y CATEGORÍAS
 * -------------------------------------------------------------------------- */
.eco-xmas-heading-crest {
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 8px auto 12px auto;
  pointer-events: none;
  line-height: 0;
}

.eco-xmas-heading-crest--start {
  justify-content: flex-start;
  margin-left: 0;
}

.eco-xmas-heading-crest svg {
  width: 228px;
  max-width: 72vw;
  height: auto;
  overflow: visible;
  filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.16));
}

/* --------------------------------------------------------------------------
 * 4. TARJETAS DE PRODUCTO, CATEGORÍAS PRINCIPALES Y RESEÑAS (OPCIÓN 1)
 * -------------------------------------------------------------------------- */
.eco-xmas-card-dressed {
  position: relative !important;
  overflow: visible !important;
  transition: transform 0.24s ease, box-shadow 0.24s ease !important;
}

.eco-xmas-card-dressed:hover {
  box-shadow: 0 14px 32px rgba(185, 28, 28, 0.15), 0 0 0 1.5px rgba(245, 197, 66, 0.72) !important;
}

.eco-xmas-card-sprig {
  position: absolute;
  top: -10px;
  right: -9px;
  width: 58px;
  height: 58px;
  pointer-events: none;
  z-index: 16;
  filter: drop-shadow(0 4px 7px rgba(0, 0, 0, 0.28));
}

.eco-xmas-card-sprig svg {
  display: block;
  width: 100%;
  height: 100%;
  overflow: visible;
}

.eco-xmas-card-snowcap {
  position: absolute;
  top: -8px;
  left: 14px;
  width: 124px;
  height: 20px;
  pointer-events: none;
  z-index: 15;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.22));
}

.eco-xmas-card-snowcap svg {
  display: block;
  width: 100%;
  height: 100%;
}

/* Tarjetas de Categorías Principales (5 bloques en portada: Vinilos, Recambios, Patinetes, Zona Racing, Bicicletas) */
.eco-xmas-cattile-dressed {
  position: relative !important;
  transition: transform 0.24s ease, box-shadow 0.24s ease !important;
}

.eco-xmas-cattile-dressed:hover {
  box-shadow: 0 14px 30px rgba(0, 0, 0, 0.26), 0 0 0 1.5px rgba(245, 197, 66, 0.8) !important;
}

.eco-xmas-cattile-drape {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 22px;
  pointer-events: none;
  z-index: 14;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.35));
}

.eco-xmas-cattile-drape svg {
  display: block;
  width: 100%;
  height: 100%;
}

.eco-xmas-cattile-sprig {
  position: absolute;
  top: -2px;
  right: -2px;
  width: 54px;
  height: 54px;
  pointer-events: none;
  z-index: 15;
  filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.4));
}

/* Tarjetas de Reseñas de Clientes en portada */
.eco-xmas-review-dressed {
  position: relative !important;
  overflow: visible !important;
  border: 1px solid rgba(217, 119, 6, 0.26) !important;
  transition: transform 0.22s ease, box-shadow 0.22s ease !important;
}

.eco-xmas-review-dressed:hover {
  transform: translateY(-3px) !important;
  box-shadow: 0 12px 26px rgba(15, 23, 42, 0.1), 0 0 0 1px rgba(245, 197, 66, 0.65) !important;
}

.eco-xmas-review-sprig {
  position: absolute;
  top: -9px;
  right: -7px;
  width: 48px;
  height: 48px;
  pointer-events: none;
  z-index: 15;
  filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.22));
}

/* --------------------------------------------------------------------------
 * 5. PÍLDORAS DE MARCAS EN CATÁLOGO, MEGA-BUSCADOR Y CARRITO / MI CUENTA
 * -------------------------------------------------------------------------- */
.ecolife-recuadros-track {
  padding-top: 22px !important;
}

.ecolife-recuadro-card.eco-xmas-pill-dressed {
  overflow: visible !important;
}

.eco-xmas-pill-snowcap {
  position: absolute;
  top: -6px;
  left: 12px;
  right: 12px;
  height: 13px;
  pointer-events: none;
  z-index: 12;
  filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.35));
}

.eco-xmas-pill-snowcap svg {
  display: block;
  width: 100%;
  height: 100%;
}

/* Panel desplegable del Mega-Buscador inteligente */
.ecolife-search-panel.eco-xmas-search-dressed {
  border-color: rgba(245, 197, 66, 0.52) !important;
  box-shadow: 0 26px 64px rgba(0, 0, 0, 0.88), 0 0 28px rgba(245, 197, 66, 0.14) !important;
}

.eco-xmas-box-corners {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 110px;
  overflow: hidden;
  pointer-events: none;
  z-index: 25;
}

.eco-xmas-box-bough {
  position: absolute;
  top: -3px;
  width: 128px;
  height: auto;
  filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.38));
}

.eco-xmas-box-bough--left {
  left: -4px;
}

.eco-xmas-box-bough--right {
  right: -4px;
}

/* Cajas de Totales del Carrito (/carrito/) y Acceso / Mi Cuenta (/mi-cuenta/) */
.eco-xmas-panel-framed {
  position: relative !important;
  overflow: visible !important;
  border-top: 2px solid rgba(245, 197, 66, 0.7) !important;
  border-radius: 14px;
}

.eco-xmas-panel-framed > .eco-xmas-box-corners {
  border-radius: inherit;
}

/* --------------------------------------------------------------------------
 * 6. COPOS DE NIEVE ESCULPIDOS ("SNOW CAPS") EN BOTONES PRINCIPALES CTA
 * -------------------------------------------------------------------------- */
.eco-xmas-btn-snow-host {
  position: relative !important;
  overflow: visible !important;
}

.eco-xmas-btn-snowcap {
  position: absolute;
  top: -7px;
  left: 10px;
  right: 10px;
  height: 16px;
  pointer-events: none;
  z-index: 12;
  filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.22));
}

.eco-xmas-btn-snowcap svg {
  display: block;
  width: 100%;
  height: 100%;
}

/* --------------------------------------------------------------------------
 * 7. PANORAMA INVERNAL NÓRDICO EN EL FOOTER (EN TODAS LAS PÁGINAS)
 * -------------------------------------------------------------------------- */
#ecolife-xmas-footer-scene {
  position: relative;
  width: 100%;
  margin-top: -78px;
  margin-bottom: -2px;
  background: transparent;
  pointer-events: none;
  overflow: hidden;
  line-height: 0;
  z-index: 6;
}

#ecolife-xmas-footer-scene svg.eco-xmas-panorama-svg {
  display: block;
  width: 100%;
  height: 118px;
}

.eco-xmas-footer-corners {
  position: relative;
  width: 100%;
  height: 0;
  overflow: visible;
  pointer-events: none;
  z-index: 9;
}

.eco-xmas-footer-corner-bough {
  position: absolute;
  top: -4px;
  width: 155px;
  height: auto;
  pointer-events: none;
  filter: drop-shadow(0 5px 10px rgba(0, 0, 0, 0.5));
}

.eco-xmas-footer-corner-bough--left {
  left: -4px;
}

.eco-xmas-footer-corner-bough--right {
  right: -4px;
}

/* --------------------------------------------------------------------------
 * 8. NEVADA MULTICAPA SUAVE + NIEVE DESPRENDIDA DE BOTONES (CANVAS ÚNICO)
 * -------------------------------------------------------------------------- */
#ecolife-xmas-snow-canvas {
  position: fixed;
  inset: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  z-index: 9999999995;
}

@media (prefers-reduced-motion: reduce) {
  #ecolife-xmas-snow-canvas {
    display: none !important;
  }
}

@media (max-width: 1024px) {
  .eco-xmas-bough {
    width: 180px;
  }
  .eco-xmas-garland-center {
    left: 128px;
    right: 128px;
    height: 28px;
    background-size: 154px 28px;
  }
  .eco-xmas-sec-bough {
    width: 120px;
  }
}

@media (max-width: 767px) {
  #ecolife-xmas-header-garland {
    height: 105px;
  }
  .eco-xmas-bough {
    width: 108px;
    max-width: 29vw;
  }
  .eco-xmas-garland-center {
    left: 76px;
    right: 76px;
    height: 22px;
    background-size: 120px 22px;
  }
  .eco-xmas-santa-hat {
    top: 8px;
    left: 9px;
    width: 22px;
  }
  .eco-xmas-sec-bough {
    width: 86px;
  }
  .eco-xmas-box-bough {
    width: 88px;
  }
  .eco-xmas-heading-crest svg {
    width: 176px;
  }
  .eco-xmas-card-sprig {
    width: 44px;
    height: 44px;
    top: -7px;
    right: -6px;
  }
  #ecolife-xmas-footer-scene {
    margin-top: -48px;
  }
  #ecolife-xmas-footer-scene svg.eco-xmas-panorama-svg {
    height: 76px;
  }
  .eco-xmas-footer-corner-bough {
    width: 92px;
  }
}
/* === ECOLIFE_XMAS_CSS_END === */
</style>
	<?php
}, 99 );

add_action( 'wp_footer', function() {
	if ( ! ecolife_xmas_should_render() ) {
		return;
	}
	?>
<script id="ecolife-xmas-js">
/* === ECOLIFE_XMAS_JS_START === */
(function () {
  // Salvaguarda anti-caché LiteSpeed: apagado automático exacto el 7 de enero (00:00 España) y exclusión del editor Elementor
  if (
    new Date() >= new Date('2027-01-07T00:00:00+01:00') ||
    /[?&]sin_navidad=1(?:&|$)/.test(window.location.search) ||
    window.location.search.indexOf('elementor-preview=') !== -1
  ) {
    const st = document.getElementById('ecolife-xmas-css');
    if (st && st.parentNode) st.parentNode.removeChild(st);
    return;
  }
  if (document.getElementById('ecolife-xmas-header-garland')) return;
  const IS_CHECKOUT = document.body.classList.contains('woocommerce-checkout');

  /* ==========================================================================
   * UTILIDADES VECTORIALES (100 % SVG ARTESANAL · CERO IA · CERO TEXTO)
   * ========================================================================== */

  const SANTA_HAT_SVG =
    '<svg class="eco-xmas-santa-hat" viewBox="0 0 68 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<defs>' +
        '<linearGradient id="ecoHatVelvet" x1="0%" y1="0%" x2="100%" y2="100%">' +
          '<stop offset="0%" stop-color="#EF4444"/><stop offset="55%" stop-color="#B91C1C"/><stop offset="100%" stop-color="#7F1D1D"/>' +
        '</linearGradient>' +
      '</defs>' +
      '<path d="M10 40 C13 18, 28 5, 50 10 C56 12, 60 17, 60 23 C50 19, 43 26, 44 40 Z" fill="url(#ecoHatVelvet)"/>' +
      '<path d="M12 39 C18 22, 30 12, 47 13 C37 18, 31 26, 30 39 Z" fill="#DC2626" opacity="0.65"/>' +
      '<rect x="5" y="35" width="43" height="12" rx="6" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1"/>' +
      '<path d="M9 39 Q26 37 44 39" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>' +
      '<circle cx="60" cy="24" r="6.5" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1"/>' +
    '</svg>';

  function buildCenterGarlandDataUri() {
    let darkN = '';
    let midN = '';
    let lightN = '';
    for (let arch = 0; arch < 2; arch++) {
      const xOff = arch * 110;
      for (let i = 0; i <= 10; i++) {
        const t = i / 10;
        const x = xOff + t * 110;
        const y = 3 + Math.sin(t * Math.PI) * 14.5;
        const spreads = [-58, -28, 0, 28, 58];
        spreads.forEach(function (sp, idx) {
          const rad = ((88 + sp) * Math.PI) / 180;
          const L = idx === 2 ? 12.5 : (idx === 1 || idx === 3 ? 10.5 : 8.5);
          const x2 = (x + Math.cos(rad) * L).toFixed(1);
          const y2 = (y + Math.sin(rad) * L).toFixed(1);
          const seg = 'M' + x.toFixed(1) + ' ' + y.toFixed(1) + 'L' + x2 + ' ' + y2;
          if (idx === 0 || idx === 4) darkN += seg;
          else if (idx === 1 || idx === 3) midN += seg;
          else lightN += seg;
        });
      }
    }

    const bowAt = function (cx) {
      return '' +
        '<g transform="translate(' + cx + ' 9)">' +
          '<path d="M0 0 C-7 -6, -13 -3, -10 3 C-7 6, -3 3, 0 1 Z" fill="#DC2626"/>' +
          '<path d="M0 0 C7 -6, 13 -3, 10 3 C7 6, 3 3, 0 1 Z" fill="#B91C1C"/>' +
          '<path d="M-2 2 L-6 10 M2 2 L6 10" stroke="#DC2626" stroke-width="2.2" stroke-linecap="round"/>' +
          '<circle cx="0" cy="0.5" r="2.6" fill="#F5C542"/>' +
        '</g>';
    };

    const dropAt = function (cx, isGold) {
      const c1 = isGold ? '#FEF08A' : '#FCA5A5';
      const c2 = isGold ? '#D97706' : '#B91C1C';
      return '' +
        '<line x1="' + cx + '" y1="19" x2="' + cx + '" y2="28" stroke="#F5C542" stroke-width="1.1"/>' +
        '<circle cx="' + cx + '" cy="33.5" r="5.4" fill="' + c2 + '"/>' +
        '<circle cx="' + (cx - 1.6) + '" cy="31.8" r="1.6" fill="' + c1 + '" opacity="0.85"/>';
    };

    const svg =
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 44" width="220" height="44">' +
        '<path d="M0 2 Q55 21 110 2 Q165 21 220 2" fill="none" stroke="#3E2717" stroke-width="2.6"/>' +
        '<path d="' + darkN + '" stroke="#072B1B" stroke-width="3.2" stroke-linecap="round"/>' +
        '<path d="' + midN + '" stroke="#125537" stroke-width="2.1" stroke-linecap="round"/>' +
        '<path d="' + lightN + '" stroke="#228558" stroke-width="1.25" stroke-linecap="round"/>' +
        '<path d="M0 1.5 Q27 6 55 4 Q82 7 110 1.5 Q138 6 165 4 Q192 7 220 1.5" fill="none" stroke="#F1F5F9" stroke-width="2.2" opacity="0.55" stroke-linecap="round"/>' +
        '<circle cx="28" cy="12" r="2.1" fill="#FEF08A" opacity="0.92"/>' +
        '<circle cx="82" cy="12" r="2.0" fill="#FDE68A" opacity="0.88"/>' +
        '<circle cx="138" cy="12" r="2.1" fill="#FEF08A" opacity="0.92"/>' +
        '<circle cx="192" cy="12" r="2.0" fill="#FDE68A" opacity="0.88"/>' +
        dropAt(55, false) +
        dropAt(165, true) +
        bowAt(110) +
        bowAt(0) +
        bowAt(220) +
      '</svg>';

    return 'url("data:image/svg+xml;utf8,' + encodeURIComponent(svg) + '")';
  }

  function buildFoliageMarkup(idPrefix) {
    const twigs = [
      {
        pts: [
          [0, 3], [14, 5], [30, 8], [46, 10], [64, 12], [82, 13], [102, 14],
          [122, 14], [142, 13], [162, 12], [182, 10], [202, 8], [222, 6],
          [242, 4], [260, 2], [276, 1]
        ],
        len: 25,
        angleBase: 76
      },
      {
        pts: [
          [2, 12], [18, 19], [35, 26], [54, 32], [74, 37], [94, 40],
          [114, 41], [134, 40], [154, 36], [172, 30]
        ],
        len: 21,
        angleBase: 92
      },
      {
        pts: [
          [6, 2], [22, 3], [40, 4], [60, 5], [82, 5], [106, 5], [132, 4], [158, 3], [186, 2], [214, 1]
        ],
        len: 17,
        angleBase: 108
      },
      {
        pts: [
          [4, 8], [7, 24], [9, 42], [10, 60], [9, 78], [7, 96], [4, 112], [2, 126]
        ],
        len: 20,
        angleBase: 18
      }
    ];

    let deepNeedles = '';
    let darkNeedles = '';
    let midNeedles = '';
    let lightNeedles = '';
    let frostNeedles = '';

    twigs.forEach(function (tw, tIdx) {
      tw.pts.forEach(function (pt, i) {
        const x = pt[0];
        const y = pt[1];
        const progress = i / Math.max(1, tw.pts.length - 1);
        const taper = 1 - progress * 0.44;
        const baseLen = tw.len * taper;
        const spreads = [-64, -42, -22, 0, 22, 42, 64];

        spreads.forEach(function (delta, sIdx) {
          const jitter = ((i * 7 + sIdx * 13 + tIdx * 5) % 9) - 4;
          const rad = ((tw.angleBase + delta + jitter) * Math.PI) / 180;
          const lenMod = sIdx === 3 ? 1.12 : (sIdx === 2 || sIdx === 4 ? 1.0 : (sIdx === 1 || sIdx === 5 ? 0.88 : 0.72));
          const L = baseLen * lenMod;
          const x2 = (x + Math.cos(rad) * L).toFixed(1);
          const y2 = (y + Math.sin(rad) * L).toFixed(1);
          const seg = 'M' + x + ' ' + y + 'L' + x2 + ' ' + y2;

          if (sIdx === 0 || sIdx === 6) deepNeedles += seg;
          else if (sIdx === 1 || sIdx === 5) darkNeedles += seg;
          else if (sIdx === 2 || sIdx === 4) midNeedles += seg;
          else lightNeedles += seg;

          if (sIdx >= 1 && sIdx <= 5) {
            const radBack = ((tw.angleBase + delta - 150 + jitter) * Math.PI) / 180;
            const Lb = baseLen * 0.68;
            const bx2 = (x + Math.cos(radBack) * Lb).toFixed(1);
            const by2 = (y + Math.sin(radBack) * Lb).toFixed(1);
            const bSeg = 'M' + x + ' ' + y + 'L' + bx2 + ' ' + by2;
            if (sIdx === 1 || sIdx === 5) deepNeedles += bSeg;
            else if (sIdx === 2 || sIdx === 4) darkNeedles += bSeg;
            else midNeedles += bSeg;
          }
        });

        if (i % 2 === 1) {
          const rF = ((tw.angleBase + 14) * Math.PI) / 180;
          const fx1 = (x + Math.cos(rF) * (baseLen * 0.56)).toFixed(1);
          const fy1 = (y + Math.sin(rF) * (baseLen * 0.56)).toFixed(1);
          const fx2 = (x + Math.cos(rF) * (baseLen * 1.06)).toFixed(1);
          const fy2 = (y + Math.sin(rF) * (baseLen * 1.06)).toFixed(1);
          frostNeedles += 'M' + fx1 + ' ' + fy1 + 'L' + fx2 + ' ' + fy2;
        }
      });
    });

    return '' +
      '<path d="' + deepNeedles + '" stroke="#062617" stroke-width="4.4" stroke-linecap="round"/>' +
      '<g stroke="#4A2E1B" stroke-linecap="round" fill="none" opacity="0.88">' +
        '<path d="M-4 3 Q 115 17, 276 1" stroke-width="3.6"/>' +
        '<path d="M-2 13 Q 78 40, 172 30" stroke-width="2.8"/>' +
        '<path d="M4 6 Q 11 62, 2 126" stroke-width="2.8"/>' +
      '</g>' +
      '<path d="' + darkNeedles + '" stroke="#0C4128" stroke-width="3.0" stroke-linecap="round"/>' +
      '<path d="' + midNeedles + '" stroke="#166441" stroke-width="2.0" stroke-linecap="round"/>' +
      '<path d="' + lightNeedles + '" stroke="#258F5F" stroke-width="1.25" stroke-linecap="round"/>' +
      '<path d="' + frostNeedles + '" stroke="#E2E8F0" stroke-width="1.0" stroke-linecap="round" opacity="0.52"/>' +
      '<g transform="translate(82 14) rotate(22)">' +
        '<path d="M0 0 C9 -8, 22 -7, 30 0 C22 3, 19 8, 12 7 C8 11, 3 7, 0 0 Z" fill="url(#' + idPrefix + 'Holly)" stroke="#22C55E" stroke-opacity="0.35" stroke-width="0.65"/>' +
        '<path d="M2 0 L24 0" stroke="#86EFAC" stroke-width="0.75" opacity="0.55"/>' +
      '</g>' +
      '<g transform="translate(14 58) rotate(68)">' +
        '<path d="M0 0 C8 -7, 19 -6, 26 0 C19 2.5, 16 7, 10 6 C7 9, 2 6, 0 0 Z" fill="url(#' + idPrefix + 'Holly)" stroke="#22C55E" stroke-opacity="0.35" stroke-width="0.65"/>' +
        '<path d="M2 0 L21 0" stroke="#86EFAC" stroke-width="0.7" opacity="0.55"/>' +
      '</g>' +
      '<g transform="translate(34 28) rotate(32)">' +
        '<ellipse cx="0" cy="0" rx="11.5" ry="15.5" fill="#3B2110"/>' +
        '<path d="M-7 -9 Q0 -14 7 -9 Q0 -3 -7 -9 Z" fill="url(#' + idPrefix + 'Cone)"/>' +
        '<path d="M-10 -3 Q-4 -8 3 -3 Q-4 2 -10 -3 Z M-3 -3 Q4 -8 10 -3 Q4 2 -3 -3 Z" fill="url(#' + idPrefix + 'Cone)"/>' +
        '<path d="M-11 3 Q-4 -2 4 3 Q-4 8 -11 3 Z M-2 3 Q5 -2 11 3 Q5 8 -2 3 Z" fill="url(#' + idPrefix + 'Cone)"/>' +
        '<path d="M-8 9 Q-2 4 4 9 Q-2 14 -8 9 Z M-1 9 Q5 4 9 9 Q5 13 -1 9 Z" fill="#6E4427"/>' +
        '<path d="M-4 14 Q0 11 4 14 Q0 17 -4 14 Z" fill="#8C5936"/>' +
      '</g>' +
      '<g>' +
        '<circle cx="56" cy="20" r="4.0" fill="url(#' + idPrefix + 'Red)"/><circle cx="54.7" cy="18.6" r="1.1" fill="#FFF" opacity="0.82"/>' +
        '<circle cx="63.5" cy="24" r="3.7" fill="url(#' + idPrefix + 'Red)"/><circle cx="62.4" cy="22.8" r="1.0" fill="#FFF" opacity="0.78"/>' +
        '<circle cx="57" cy="27.5" r="3.4" fill="url(#' + idPrefix + 'Ruby)"/><circle cx="56.0" cy="26.4" r="0.9" fill="#FFF" opacity="0.7"/>' +
        '<circle cx="19" cy="49" r="3.5" fill="url(#' + idPrefix + 'Red)"/><circle cx="17.9" cy="47.8" r="0.95" fill="#FFF" opacity="0.8"/>' +
        '<circle cx="25.5" cy="53.5" r="3.1" fill="url(#' + idPrefix + 'Ruby)"/><circle cx="24.6" cy="52.5" r="0.85" fill="#FFF" opacity="0.72"/>' +
        '<circle cx="182" cy="14" r="3.3" fill="url(#' + idPrefix + 'Red)"/><circle cx="181.0" cy="13.0" r="0.85" fill="#FFF" opacity="0.8"/>' +
        '<circle cx="188.5" cy="17.5" r="2.9" fill="url(#' + idPrefix + 'Ruby)"/><circle cx="187.6" cy="16.6" r="0.8" fill="#FFF" opacity="0.7"/>' +
      '</g>';
  }

  // Esfera 3D con pivote exacto en (x, yStart) para motor de física de péndulo
  function buildBaubleMarkup(cfg, idPrefix, isMirrored) {
    const x = cfg.x;
    const yStart = cfg.yStart;
    const yEnd = cfg.yEnd;
    const r = cfg.r;
    const fillGrad = idPrefix + cfg.color;
    const capW = Math.max(7, r * 0.56);
    const capH = Math.max(4.5, r * 0.32);
    const capX = x - capW / 2;
    const capY = yEnd - r - capH + 1.5;

    let ornament =
      '<g class="eco-xmas-phys-orb" data-px="' + x + '" data-py="' + yStart + '" data-mirrored="' + (isMirrored ? '1' : '0') + '" style="transform-origin:' + x + 'px ' + yStart + 'px;">';
    ornament += '<line x1="' + x + '" y1="' + yStart + '" x2="' + x + '" y2="' + (capY - 2) + '" stroke="#F5C542" stroke-width="1.35" stroke-linecap="round"/>';
    ornament += '<circle cx="' + x + '" cy="' + (capY - 1.2) + '" r="2.2" fill="none" stroke="#FDE68A" stroke-width="1.15"/>';
    ornament += '<rect x="' + capX.toFixed(1) + '" y="' + capY.toFixed(1) + '" width="' + capW.toFixed(1) + '" height="' + capH.toFixed(1) + '" rx="1.6" fill="url(#' + idPrefix + 'Cap)" stroke="#78350F" stroke-width="0.5"/>';
    ornament += '<circle class="eco-xmas-orb-ball" cx="' + x + '" cy="' + yEnd + '" r="' + r + '" fill="url(#' + fillGrad + ')"/>';
    if (r >= 15) {
      const bandColor = cfg.color === 'Gold' ? 'rgba(185, 28, 28, 0.34)' : 'rgba(253, 230, 138, 0.44)';
      ornament += '<path d="M' + (x - r + 1.5).toFixed(1) + ' ' + (yEnd + 1) + ' Q ' + x + ' ' + (yEnd + r * 0.42).toFixed(1) + ' ' + (x + r - 1.5).toFixed(1) + ' ' + (yEnd + 1) + '" fill="none" stroke="' + bandColor + '" stroke-width="1.6" stroke-linecap="round"/>';
      ornament += '<path d="M' + (x - r + 2.5).toFixed(1) + ' ' + (yEnd - 3) + ' Q ' + x + ' ' + (yEnd + r * 0.2).toFixed(1) + ' ' + (x + r - 2.5).toFixed(1) + ' ' + (yEnd - 3) + '" fill="none" stroke="' + bandColor + '" stroke-width="0.9" stroke-dasharray="2 3" stroke-linecap="round"/>';
    }
    ornament += '<ellipse cx="' + (x - r * 0.34).toFixed(1) + '" cy="' + (yEnd - r * 0.34).toFixed(1) + '" rx="' + (r * 0.27).toFixed(1) + '" ry="' + (r * 0.14).toFixed(1) + '" transform="rotate(-32 ' + (x - r * 0.34).toFixed(1) + ' ' + (yEnd - r * 0.34).toFixed(1) + ')" fill="#FFFFFF" opacity="0.64"/>';
    ornament += '<circle cx="' + (x - r * 0.48).toFixed(1) + '" cy="' + (yEnd - r * 0.12).toFixed(1) + '" r="' + (r * 0.08).toFixed(1) + '" fill="#FFFFFF" opacity="0.5"/>';
    ornament += '<path d="M' + (x - r * 0.45).toFixed(1) + ' ' + (yEnd + r * 0.72).toFixed(1) + ' Q ' + x + ' ' + (yEnd + r * 0.96).toFixed(1) + ' ' + (x + r * 0.45).toFixed(1) + ' ' + (yEnd + r * 0.72).toFixed(1) + '" fill="none" stroke="#FDE68A" stroke-width="1.1" opacity="0.36" stroke-linecap="round"/>';
    ornament += '</g>';
    return ornament;
  }

  function buildCornerSvg(idP, isRight, compact) {
    const defs =
      '<defs>' +
        '<radialGradient id="' + idP + 'Red" cx="32%" cy="28%" r="70%">' +
          '<stop offset="0%" stop-color="#FFE4E6"/><stop offset="22%" stop-color="#EF4444"/><stop offset="68%" stop-color="#B91C1C"/><stop offset="100%" stop-color="#450A0A"/>' +
        '</radialGradient>' +
        '<radialGradient id="' + idP + 'Ruby" cx="32%" cy="28%" r="70%">' +
          '<stop offset="0%" stop-color="#FECDD3"/><stop offset="28%" stop-color="#BE123C"/><stop offset="100%" stop-color="#4C0519"/>' +
        '</radialGradient>' +
        '<radialGradient id="' + idP + 'Gold" cx="32%" cy="28%" r="70%">' +
          '<stop offset="0%" stop-color="#FEFCE8"/><stop offset="24%" stop-color="#FCD34D"/><stop offset="68%" stop-color="#D97706"/><stop offset="100%" stop-color="#78350F"/>' +
        '</radialGradient>' +
        '<linearGradient id="' + idP + 'Cap" x1="0%" y1="0%" x2="100%" y2="0%">' +
          '<stop offset="0%" stop-color="#92400E"/><stop offset="35%" stop-color="#FEF08A"/><stop offset="70%" stop-color="#D97706"/><stop offset="100%" stop-color="#78350F"/>' +
        '</linearGradient>' +
        '<linearGradient id="' + idP + 'Cone" x1="0%" y1="0%" x2="0%" y2="100%">' +
          '<stop offset="0%" stop-color="#9A663B"/><stop offset="100%" stop-color="#4A2B15"/>' +
        '</linearGradient>' +
        '<linearGradient id="' + idP + 'Holly" x1="0%" y1="0%" x2="100%" y2="100%">' +
          '<stop offset="0%" stop-color="#15803D"/><stop offset="100%" stop-color="#052E16"/>' +
        '</linearGradient>' +
      '</defs>';

    const baubles = compact
      ? (isRight
          ? [
              { x: 78,  yStart: 28, yEnd: 78, r: 17.0, color: 'Gold' },
              { x: 162, yStart: 16, yEnd: 54, r: 12.5, color: 'Red' }
            ]
          : [
              { x: 78,  yStart: 28, yEnd: 80, r: 17.5, color: 'Red' },
              { x: 162, yStart: 16, yEnd: 52, r: 12.5, color: 'Gold' }
            ])
      : (isRight
          ? [
              { x: 74,  yStart: 30, yEnd: 88, r: 20.0, color: 'Gold' },
              { x: 152, yStart: 18, yEnd: 68, r: 15.5, color: 'Red' },
              { x: 220, yStart: 10, yEnd: 40, r: 10.5, color: 'Gold' }
            ]
          : [
              { x: 74,  yStart: 30, yEnd: 90, r: 20.5, color: 'Red' },
              { x: 154, yStart: 18, yEnd: 66, r: 15.5, color: 'Gold' },
              { x: 222, yStart: 10, yEnd: 40, r: 10.5, color: 'Ruby' }
            ]);

    let baublesHtml = '';
    baubles.forEach(function (b) {
      baublesHtml += buildBaubleMarkup(b, idP, isRight);
    });

    const content = buildFoliageMarkup(idP) + baublesHtml;
    const wrapped = isRight ? '<g transform="translate(300 0) scale(-1 1)">' + content + '</g>' : content;
    return '<svg viewBox="0 0 300 155" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' + defs + wrapped + '</svg>';
  }

  function buildHeadingCrestSvg(uid, isDarkBg) {
    const lineCol = isDarkBg ? '#F5C542' : '#B45309';
    const starCol = isDarkBg ? '#FEF08A' : '#D97706';
    return '' +
      '<svg viewBox="0 0 260 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
        '<defs>' +
          '<linearGradient id="crestLine_' + uid + '" x1="0%" y1="0%" x2="100%" y2="0%">' +
            '<stop offset="0%" stop-color="' + lineCol + '" stop-opacity="0"/>' +
            '<stop offset="35%" stop-color="' + lineCol + '" stop-opacity="0.85"/>' +
            '<stop offset="65%" stop-color="' + lineCol + '" stop-opacity="0.85"/>' +
            '<stop offset="100%" stop-color="' + lineCol + '" stop-opacity="0"/>' +
          '</linearGradient>' +
        '</defs>' +
        '<line x1="6" y1="16" x2="94" y2="16" stroke="url(#crestLine_' + uid + ')" stroke-width="1.5"/>' +
        '<line x1="166" y1="16" x2="254" y2="16" stroke="url(#crestLine_' + uid + ')" stroke-width="1.5"/>' +
        '<polygon points="44,16 48,13.5 52,16 48,18.5" fill="' + starCol + '" opacity="0.8"/>' +
        '<polygon points="208,16 212,13.5 216,16 212,18.5" fill="' + starCol + '" opacity="0.8"/>' +
        '<g stroke="#156440" stroke-width="2.1" stroke-linecap="round">' +
          '<path d="M114 16 L84 9 M114 16 L80 16 M114 16 L86 23 M98 13 L88 7 M98 19 L88 25"/>' +
          '<path d="M146 16 L176 9 M146 16 L180 16 M146 16 L174 23 M162 13 L172 7 M162 19 L172 25"/>' +
        '</g>' +
        '<g stroke="#249160" stroke-width="1.2" stroke-linecap="round">' +
          '<path d="M114 16 L90 11 M114 16 L90 21 M146 16 L170 11 M146 16 L170 21"/>' +
        '</g>' +
        '<path d="M124 16 C117 9, 107 9, 101 15 C108 17, 111 22, 117 20 C120 23, 123 19, 124 16 Z" fill="#15803D" stroke="#052E16" stroke-width="0.6"/>' +
        '<path d="M136 16 C143 9, 153 9, 159 15 C152 17, 149 22, 143 20 C140 23, 137 19, 136 16 Z" fill="#15803D" stroke="#052E16" stroke-width="0.6"/>' +
        '<circle cx="122" cy="12.5" r="3.2" fill="#DC2626"/><circle cx="121.1" cy="11.6" r="0.9" fill="#FFF" opacity="0.8"/>' +
        '<circle cx="138" cy="12.5" r="3.2" fill="#DC2626"/><circle cx="137.1" cy="11.6" r="0.9" fill="#FFF" opacity="0.8"/>' +
        '<circle cx="122" cy="19.5" r="2.9" fill="#B91C1C"/><circle cx="121.2" cy="18.7" r="0.8" fill="#FFF" opacity="0.75"/>' +
        '<circle cx="138" cy="19.5" r="2.9" fill="#B91C1C"/><circle cx="137.2" cy="18.7" r="0.8" fill="#FFF" opacity="0.75"/>' +
        '<polygon points="130,3 132.6,12.2 142,16 132.6,19.8 130,29 127.4,19.8 118,16 127.4,12.2" fill="' + starCol + '" stroke="#92400E" stroke-width="0.5"/>' +
        '<circle cx="130" cy="16" r="2.3" fill="#FFFBEB"/>' +
      '</svg>';
  }

  // Ramita de esquina con mini esfera dorada física también!
  const CARD_SPRIG_SVG =
    '<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<g stroke="#0C4128" stroke-width="2.6" stroke-linecap="round">' +
        '<path d="M50 12 L14 8 M50 12 L18 18 M50 12 L28 27 M52 14 L56 48 M52 14 L45 44 M52 14 L36 36"/>' +
      '</g>' +
      '<g stroke="#228B5B" stroke-width="1.4" stroke-linecap="round">' +
        '<path d="M50 12 L20 11 M50 12 L24 22 M52 14 L52 42 M52 14 L41 38"/>' +
      '</g>' +
      '<path d="M48 14 C38 6, 25 8, 19 16 C27 18, 30 24, 37 22 C41 25, 46 20, 48 14 Z" fill="#15803D" stroke="#052E16" stroke-width="0.7"/>' +
      '<path d="M50 15 C58 25, 56 38, 48 44 C46 36, 40 33, 42 26 C39 22, 44 17, 50 15 Z" fill="#166534" stroke="#052E16" stroke-width="0.7"/>' +
      '<g class="eco-xmas-phys-orb" data-px="45" data-py="20" data-mirrored="0" style="transform-origin:45px 20px;">' +
        '<line x1="45" y1="20" x2="45" y2="33" stroke="#F5C542" stroke-width="1.3"/>' +
        '<rect x="42.5" y="32" width="5" height="2.8" rx="0.8" fill="#FEF08A"/>' +
        '<circle class="eco-xmas-orb-ball" cx="45" cy="40" r="6.6" fill="#D97706"/>' +
        '<circle cx="45" cy="40" r="6.2" fill="#F5C542" opacity="0.85"/>' +
        '<circle cx="42.8" cy="37.8" r="1.9" fill="#FFFFFF" opacity="0.8"/>' +
      '</g>' +
      '<circle cx="49" cy="14" r="4.6" fill="#DC2626"/><circle cx="47.5" cy="12.5" r="1.3" fill="#FFF" opacity="0.85"/>' +
      '<circle cx="42" cy="17" r="4.0" fill="#B91C1C"/><circle cx="40.8" cy="15.7" r="1.1" fill="#FFF" opacity="0.8"/>' +
      '<circle cx="51" cy="21" r="3.9" fill="#EF4444"/><circle cx="49.8" cy="19.8" r="1.1" fill="#FFF" opacity="0.8"/>' +
    '</svg>';

  // Ramita delicada de acebo y abeto sin esfera colgante (para tarjetas de reseñas de clientes)
  const REVIEW_SPRIG_SVG =
    '<svg viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<g stroke="#0F4C2F" stroke-width="2.4" stroke-linecap="round">' +
        '<path d="M44 12 L12 9 M44 12 L18 19 M46 14 L49 44 M46 14 L38 38"/>' +
      '</g>' +
      '<g stroke="#228B5B" stroke-width="1.3" stroke-linecap="round">' +
        '<path d="M44 12 L19 12 M46 14 L45 38"/>' +
      '</g>' +
      '<path d="M43 13 C34 6, 22 8, 17 15 C24 17, 27 22, 33 20 C37 23, 41 18, 43 13 Z" fill="#15803D" stroke="#052E16" stroke-width="0.65"/>' +
      '<path d="M45 14 C52 23, 50 35, 43 40 C41 33, 36 30, 38 24 C35 20, 40 16, 45 14 Z" fill="#166534" stroke="#052E16" stroke-width="0.65"/>' +
      '<circle cx="44" cy="13" r="4.3" fill="#DC2626"/><circle cx="42.7" cy="11.7" r="1.2" fill="#FFF" opacity="0.85"/>' +
      '<circle cx="37.5" cy="16" r="3.7" fill="#B91C1C"/><circle cx="36.4" cy="14.9" r="1.0" fill="#FFF" opacity="0.8"/>' +
      '<circle cx="46" cy="19.8" r="3.6" fill="#EF4444"/><circle cx="44.9" cy="18.7" r="1.0" fill="#FFF" opacity="0.8"/>' +
    '</svg>';

  // Manto de nieve superior interior para las 5 tarjetas de Categorías Principales
  const CATTILE_DRAPE_SVG =
    '<svg viewBox="0 0 220 24" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<path d="M0 0 L220 0 L220 11 C202 16, 184 8, 162 13 C140 18, 124 9, 102 14 C78 20, 58 9, 36 15 C18 19, 8 12, 0 14 Z" fill="#CBD5E1"/>' +
      '<path d="M0 0 L220 0 L220 8.5 C202 13.5, 184 6, 162 10.5 C140 15.5, 124 7, 102 11.5 C78 17, 58 7, 36 12.2 C18 16, 8 9.5, 0 11.5 Z" fill="#FFFFFF"/>' +
    '</svg>';

  const CARD_SNOWCAP_SVG =
    '<svg viewBox="0 0 140 24" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<path d="M2 12 C12 3, 36 2, 58 5 C82 8, 108 2, 128 6 C136 8, 139 12, 137 15 C131 18, 122 14, 112 15 C100 16, 94 22, 86 21 C78 20, 74 14, 58 15 C42 16, 34 21, 24 19 C14 17, 6 16, 2 12 Z" fill="#CBD5E1"/>' +
      '<path d="M3 10.5 C13 2.5, 36 1.5, 58 4.2 C82 7, 108 1.5, 127 5.2 C135 7, 138 10.5, 135 13 C129 15.5, 121 12, 111 13 C99 14, 93 19.5, 86 18.5 C79 17.5, 74 12, 58 13 C42 14, 34 18.5, 24 16.5 C14 15, 7 14, 3 10.5 Z" fill="#FFFFFF"/>' +
    '</svg>';

  const BTN_SNOWCAP_SVG =
    '<svg viewBox="0 0 220 18" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<path d="M2 9 C18 2, 54 1, 92 4 C132 7, 174 1, 206 4.5 C215 5.5, 219 8.5, 217 11 C210 13.5, 194 10, 178 11.5 C162 13, 154 17, 145 16 C136 15, 128 10.5, 98 11.5 C68 12.5, 48 15.5, 32 13.5 C18 12, 6 12, 2 9 Z" fill="#CBD5E1"/>' +
      '<path d="M3 7.8 C19 1.5, 54 0.8, 92 3.3 C132 6, 174 0.8, 205 3.8 C214 4.8, 218 7.5, 215 9.6 C208 11.8, 193 8.8, 177 10 C161 11.2, 154 14.8, 145 14 C136 13, 128 9, 98 10 C68 11, 48 13.5, 32 11.8 C18 10.5, 7 10.5, 3 7.8 Z" fill="#FFFFFF"/>' +
    '</svg>';

  const SNOW_RIDGE_SVG =
    '<svg viewBox="0 0 1440 44" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      '<path d="M0 0 L1440 0 L1440 16 C1360 32, 1260 10, 1150 22 C1030 35, 920 12, 790 25 C660 38, 540 10, 410 24 C280 38, 140 12, 0 24 Z" fill="#0B1912" opacity="0.16"/>' +
      '<path d="M0 0 L1440 0 L1440 11 C1355 25, 1255 6, 1145 17 C1025 29, 915 8, 785 19 C655 30, 535 6, 405 18 C275 30, 138 8, 0 18 Z" fill="#0A0F0D"/>' +
      '<path d="M0 15 C138 6, 275 27, 405 16 C535 5, 655 27, 785 17 C915 7, 1025 26, 1145 15 C1255 5, 1355 22, 1440 9 L1440 20 C1355 33, 1255 15, 1145 25 C1025 36, 915 17, 785 27 C655 37, 535 15, 405 26 C275 37, 138 16, 0 25 Z" fill="#E2E8F0" opacity="0.7"/>' +
    '</svg>';

  function buildFooterPanoramaSvg() {
    const trees = [
      [42, 92, 0.95], [88, 96, 0.75], [142, 88, 1.15], [205, 95, 0.82], [268, 90, 1.05],
      [340, 97, 0.72], [418, 91, 0.98], [495, 98, 0.68], [580, 93, 0.88], [670, 99, 0.64],
      [775, 98, 0.7],  [860, 92, 0.94], [945, 97, 0.74], [1028, 89, 1.08], [1108, 95, 0.8],
      [1185, 87, 1.18], [1258, 94, 0.86], [1328, 89, 1.06], [1394, 93, 0.92]
    ];
    let treesHtml = '';
    trees.forEach(function (t) {
      treesHtml +=
        '<g transform="translate(' + t[0] + ' ' + t[1] + ') scale(' + t[2] + ')">' +
          '<polygon points="0,-54 -18,-28 18,-28" fill="#0B3322"/>' +
          '<polygon points="0,-38 -23,-10 23,-10" fill="#092B1C"/>' +
          '<polygon points="0,-22 -28,8 28,8" fill="#062015"/>' +
          '<path d="M0,-54 L-11,-38 Q-4,-35 0,-39 Q4,-35 11,-38 Z" fill="#E2E8F0" opacity="0.88"/>' +
          '<path d="M-12,-24 L-19,-14 Q-9,-11 0,-15 Q9,-11 19,-14 L12,-24 Q0,-19 -12,-24 Z" fill="#CBD5E1" opacity="0.72"/>' +
        '</g>';
    });

    return '' +
      '<svg class="eco-xmas-panorama-svg" viewBox="0 0 1440 124" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
        '<g transform="translate(690 18) rotate(-4)">' +
          '<path d="M-90 14 Q-42 3 4 7" stroke="#D97706" stroke-width="1.3" stroke-dasharray="2.5 4" opacity="0.7" fill="none"/>' +
          '<path d="M0 10 C4 10, 7 4, 15 4 L28 4 C31 4, 33 8, 36 10 L3 10 Z" fill="#B91C1C"/>' +
          '<path d="M-3 13 C6 15, 29 15, 40 11 C43 10, 44 7, 41 7" stroke="#D97706" stroke-width="1.6" fill="none" stroke-linecap="round"/>' +
          '<g fill="#92400E">' +
            '<ellipse cx="57" cy="7" rx="6.8" ry="3"/>' +
            '<path d="M62 6 L65 1 L67 2 L64 7 Z"/>' +
            '<path d="M65 1 L63 -3 M65 1 L68 -2" stroke="#B45309" stroke-width="1.1" stroke-linecap="round"/>' +
            '<path d="M52 9 L50 14 M55 9 L54 14 M60 9 L61 14 M62 9 L64 13" stroke="#92400E" stroke-width="1.2" stroke-linecap="round"/>' +
            '<ellipse cx="80" cy="5" rx="6.3" ry="2.8"/>' +
            '<path d="M85 4 L88 -1 L90 0 L87 5 Z"/>' +
            '<path d="M88 -1 L86 -5 M88 -1 L91 -4" stroke="#B45309" stroke-width="1.1" stroke-linecap="round"/>' +
            '<path d="M75 7 L73 12 M78 7 L77 12 M83 7 L84 12 M85 7 L87 11" stroke="#92400E" stroke-width="1.2" stroke-linecap="round"/>' +
            '<circle cx="90.5" cy="0.2" r="1.5" fill="#EF4444"/>' +
          '</g>' +
          '<path d="M36 7 Q47 9 55 7 M63 6 Q71 7 78 5" stroke="#D97706" stroke-width="0.9" opacity="0.8" fill="none"/>' +
        '</g>' +
        '<path d="M0 94 C220 68, 470 104, 740 82 C1010 60, 1240 98, 1440 76 L1440 124 L0 124 Z" fill="#0D3323"/>' +
        treesHtml +
        '<g>' +
          '<polygon points="305,80 320,69 335,80" fill="#1F2937"/><path d="M303,80 L320,68 L337,80" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>' +
          '<rect x="311" y="80" width="18" height="12" fill="#111827"/><rect x="317" y="83" width="6" height="5" rx="1" fill="#FBBF24"/>' +
          '<polygon points="1136,81 1150,71 1164,81" fill="#1F2937"/><path d="M1134,81 L1150,70 L1166,81" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>' +
          '<rect x="1142" y="81" width="16" height="11" fill="#111827"/><rect x="1147" y="84" width="6" height="4.5" rx="1" fill="#FBBF24"/>' +
        '</g>' +
        '<path d="M0 99 C190 79, 410 110, 680 91 C950 72, 1210 106, 1440 86 L1440 124 L0 124 Z" fill="#CBD5E1"/>' +
        '<path d="M0 102 C190 83, 410 113, 680 94 C950 75, 1210 109, 1440 89 L1440 124 L0 124 Z" fill="#FFFFFF"/>' +
        '<path d="M0 111 C240 95, 510 122, 810 105 C1080 90, 1280 116, 1440 102 L1440 125 L0 125 Z" fill="#1B1B1B"/>' +
        '<path d="M0 111 C240 95, 510 122, 810 105 C1080 90, 1280 116, 1440 102" stroke="#F5C542" stroke-width="1.5" opacity="0.72" fill="none"/>' +
      '</svg>';
  }

  /* ==========================================================================
   * MOTOR DE INTERACCIÓN 1 y 2:
   *  - Desprendimiento sutil de nieve blanca al pasar el cursor por botones nevados
   *  - Física real de péndulo en esferas 3D según dirección/velocidad del cursor
   * ========================================================================== */

  const shedGrains = [];

  function spawnSnowShed(x, y, count) {
    for (let i = 0; i < count; i++) {
      shedGrains.push({
        x: x + (Math.random() - 0.5) * 26,
        y: y + Math.random() * 4,
        vx: (Math.random() - 0.5) * 0.45,
        vy: 0.45 + Math.random() * 0.72,
        r: 1.15 + Math.random() * 1.35,
        phase: Math.random() * Math.PI * 2,
        life: 1.0,
        decay: 0.014 + Math.random() * 0.009
      });
    }
  }

  function bindSnowShedOnHover(el) {
    if (!el || el.dataset.ecoSnowShedBound === '1') return;
    el.dataset.ecoSnowShedBound = '1';

    let lastMoveSpawn = 0;
    el.addEventListener('mouseenter', function (e) {
      const r = el.getBoundingClientRect();
      const cx = (e && typeof e.clientX === 'number' && e.clientX >= r.left && e.clientX <= r.right)
        ? e.clientX
        : (r.left + r.width * 0.5);
      spawnSnowShed(cx, r.top + 3, 6);
    }, { passive: true });

    el.addEventListener('mousemove', function (e) {
      const now = performance.now();
      if (now - lastMoveSpawn < 60) return;
      lastMoveSpawn = now;
      const r = el.getBoundingClientRect();
      spawnSnowShed(e.clientX, r.top + 3, 2);
    }, { passive: true });
  }

  // Registro de esferas físicas activas (sin chispas, solo movimiento pendular según paso del cursor)
  const orbRegistry = [];
  const registeredOrbEls = new WeakSet();

  function refreshPhysicsOrbs() {
    document.querySelectorAll('.eco-xmas-phys-orb').forEach(function (gEl, idx) {
      if (registeredOrbEls.has(gEl)) return;
      registeredOrbEls.add(gEl);
      const ball = gEl.querySelector('.eco-xmas-orb-ball') || gEl;
      orbRegistry.push({
        el: gEl,
        ball: ball,
        mirrored: gEl.getAttribute('data-mirrored') === '1',
        angle: (idx % 2 === 0 ? 0.9 : -0.9),
        vel: 0,
        phaseOffset: idx * 1.37,
        inside: false
      });
    });
  }

  let prevMouseX = null;
  let prevMouseY = null;
  let prevMouseT = 0;

  window.addEventListener('mousemove', function (e) {
    const now = performance.now();
    const dt = Math.max(8, Math.min(60, now - prevMouseT));
    const mx = e.clientX;
    const my = e.clientY;
    const vx = prevMouseX !== null ? ((mx - prevMouseX) / dt) * 16 : 0;
    const vy = prevMouseY !== null ? ((my - prevMouseY) / dt) * 16 : 0;
    prevMouseX = mx;
    prevMouseY = my;
    prevMouseT = now;

    if (Math.abs(vx) < 0.15 && Math.abs(vy) < 0.15) return;

    for (let i = 0; i < orbRegistry.length; i++) {
      const o = orbRegistry[i];
      const br = o.ball.getBoundingClientRect();
      if (br.width < 4 || br.bottom < 0 || br.top > window.innerHeight) continue;
      const cx = br.left + br.width * 0.5;
      const cy = br.top + br.height * 0.5;
      const hitR = Math.max(24, br.width * 0.9 + 18);
      const dx = mx - cx;
      const dy = my - cy;
      const distSq = dx * dx + dy * dy;
      if (distSq <= hitR * hitR) {
        const falloff = 1 - Math.sqrt(distSq) / hitR;
        const dirSign = o.mirrored ? 1 : -1;
        const push = (dirSign * vx * 0.82 + (dx > 0 ? -dirSign : dirSign) * Math.abs(vy) * 0.18) * (0.45 + 0.55 * falloff);
        o.vel = Math.max(-6.8, Math.min(6.8, o.vel + push));
      }
    }
  }, { passive: true });

  /* ==========================================================================
   * INYECCIÓN EN TODA LA WEB (V4 + OPCIÓN 1 COMPLETA)
   * ========================================================================== */

  // 1. Cenefa global persistente bajo la cabecera + Gorro en logo ES
  const headerGarland = document.createElement('div');
  headerGarland.id = 'ecolife-xmas-header-garland';
  headerGarland.setAttribute('aria-hidden', 'true');
  headerGarland.innerHTML =
    '<div class="eco-xmas-garland-center"></div>' +
    '<div class="eco-xmas-bough eco-xmas-bough--left">' + buildCornerSvg('ecoHdrL_', false, false) + '</div>' +
    '<div class="eco-xmas-bough eco-xmas-bough--right">' + buildCornerSvg('ecoHdrR_', true, false) + '</div>';
  document.body.appendChild(headerGarland);
  headerGarland.querySelector('.eco-xmas-garland-center').style.backgroundImage = buildCenterGarlandDataUri();

  function syncHeaderPosition() {
    const headerBar =
      document.getElementById('main-header') ||
      document.querySelector('header.elementor-location-header > .e-con') ||
      document.querySelector('header.elementor-location-header > section') ||
      document.querySelector('header.elementor-location-header');
    const adminBar = document.getElementById('wpadminbar');
    const adminH = adminBar ? adminBar.offsetHeight : 0;
    if (headerBar) {
      const rect = headerBar.getBoundingClientRect();
      const h = Math.round(rect.height) || (window.innerWidth < 768 ? 64 : 74);
      document.documentElement.style.setProperty('--eco-xmas-header-h', Math.max(48, h + adminH) + 'px');
      const hz = parseInt(window.getComputedStyle(headerBar).zIndex, 10);
      if (!isNaN(hz) && hz > 0) {
        headerGarland.style.zIndex = String(Math.max(20, hz - 1));
      }
    }
  }
  syncHeaderPosition();
  window.addEventListener('resize', syncHeaderPosition, { passive: true });
  window.addEventListener('load', syncHeaderPosition, { passive: true });
  window.addEventListener('scroll', function () {
    if (window.scrollY > 150) {
      headerGarland.classList.add('is-compact');
    } else {
      headerGarland.classList.remove('is-compact');
    }
  }, { passive: true });

  function alignSantaHats() {
    document.querySelectorAll('header.elementor-location-header img.wp-image-56446, #main-header img[src*="Logo_ES"]').forEach(function (img) {
      const host = img.closest('a') || img.parentElement;
      if (!host) return;
      if (!host.querySelector('.eco-xmas-santa-hat')) {
        host.classList.add('eco-xmas-logo-host');
        host.insertAdjacentHTML('afterbegin', SANTA_HAT_SVG);
      }
      const hat = host.querySelector('.eco-xmas-santa-hat');
      const w = img.offsetWidth;
      const h = img.offsetHeight;
      if (hat && w > 10 && h > 10) {
        const isMob = window.innerWidth < 768;
        // Logo_ES.png es cuadrado con la barra superior de la "E" blanca en y≈37.5% y x≈18%..49%
        const hatW = Math.round(w * (isMob ? 0.39 : 0.35));
        const hatH = hatW * (56 / 68);
        hat.style.width = hatW + 'px';
        hat.style.top = Math.round(img.offsetTop + h * (isMob ? 0.40 : 0.39) - hatH * 0.78) + 'px';
        hat.style.left = Math.round(img.offsetLeft + w * (isMob ? 0.165 : 0.16)) + 'px';
      }
    });
  }
  alignSantaHats();
  window.addEventListener('load', alignSantaHats, { passive: true });
  window.addEventListener('resize', alignSantaHats, { passive: true });

  // 2 y 3. Divisores nevados, esquineras en bloques oscuros y emblemas en títulos (incluyendo Carrito y Mi Cuenta)
  function decorateSectionsAndHeadings() {
    const lightAfterDarkSelectors = [
      '#ecolife-novedades-section',
      '.elementor-element-623b395',
      '.elementor-element-3f05bbe',
      '.elementor-element-e2d19de',
      '.elementor-element-25641dd'
    ];
    lightAfterDarkSelectors.forEach(function (sel) {
      const sec = document.querySelector(sel);
      if (!sec || sec.querySelector('.eco-xmas-snow-ridge')) return;
      sec.classList.add('eco-xmas-section-framed');
      const ridge = document.createElement('div');
      ridge.className = 'eco-xmas-snow-ridge';
      ridge.setAttribute('aria-hidden', 'true');
      ridge.innerHTML = SNOW_RIDGE_SVG;
      sec.prepend(ridge);
    });

    const darkShowcaseSelectors = [
      '.elementor-element-35e7646',
      '.elementor-element-e4d35a7',
      '.elementor-element-bf40daf',
      '.elementor-element-4e3f1b9'
    ];
    darkShowcaseSelectors.forEach(function (sel, idx) {
      const sec = document.querySelector(sel);
      if (!sec || sec.querySelector('.eco-xmas-sec-corners')) return;
      sec.classList.add('eco-xmas-section-framed');
      const corners = document.createElement('div');
      corners.className = 'eco-xmas-sec-corners';
      corners.setAttribute('aria-hidden', 'true');
      corners.innerHTML =
        '<div class="eco-xmas-sec-bough eco-xmas-sec-bough--left">' + buildCornerSvg('ecoSecL' + idx + '_', false, true) + '</div>' +
        '<div class="eco-xmas-sec-bough eco-xmas-sec-bough--right">' + buildCornerSvg('ecoSecR' + idx + '_', true, true) + '</div>';
      sec.prepend(corners);
    });

    const headingConfigs = [
      { sel: '.eco-xt-heading', dark: true, align: 'center' },
      { sel: '.eco-nov-heading', dark: false, align: 'center' },
      { sel: '.elementor-element-ac95bec h2', dark: false, align: 'center' },
      { sel: '.elementor-element-b2467aa h2', dark: true, align: 'center' },
      { sel: '.elementor-element-2899798 h2', dark: false, align: 'center' },
      { sel: '.elementor-element-f97f37c h2', dark: true, align: 'center' },
      { sel: '.elementor-element-e07d767 h2', dark: false, align: 'center' },
      { sel: '.elementor-element-f65f362 h2', dark: true, align: 'center' },
      { sel: '.elementor-element-b29c84b h2', dark: false, align: 'start' },
      { sel: '.elementor-page-title h1', dark: false, align: 'center' },
      { sel: 'section.related.products > h2', dark: false, align: 'center' }
    ];
    headingConfigs.forEach(function (cfg, idx) {
      document.querySelectorAll(cfg.sel).forEach(function (h, subIdx) {
        if (h.dataset.ecoXmasCrest === '1') return;
        h.dataset.ecoXmasCrest = '1';
        const crest = document.createElement('div');
        crest.className = 'eco-xmas-heading-crest' + (cfg.align === 'start' ? ' eco-xmas-heading-crest--start' : '');
        crest.setAttribute('aria-hidden', 'true');
        crest.innerHTML = buildHeadingCrestSvg('hc' + idx + '_' + subIdx, cfg.dark);
        h.insertAdjacentElement('afterend', crest);
      });
    });

    // Títulos principales de páginas interiores como "TU CARRITO" o "MI CUENTA"
    document.querySelectorAll('h1, h2, h3, .elementor-heading-title').forEach(function (h, tIdx) {
      if (h.dataset.ecoXmasCrest === '1') return;
      if (h.children.length > 2) return;
      const txt = (h.textContent || '').replace(/\s+/g, ' ').trim().toUpperCase();
      if (txt === 'TU CARRITO' || txt === 'MI CUENTA' || txt === 'ACCEDER') {
        const host = h.closest('.elementor-widget-heading') || h;
        if (host.dataset.ecoXmasCrest === '1') return;
        h.dataset.ecoXmasCrest = '1';
        host.dataset.ecoXmasCrest = '1';
        const isDarkTitle = txt === 'TU CARRITO';
        const crest = document.createElement('div');
        crest.className = 'eco-xmas-heading-crest';
        crest.setAttribute('aria-hidden', 'true');
        crest.innerHTML = buildHeadingCrestSvg('hc_page_' + tIdx, isDarkTitle);
        host.insertAdjacentElement('afterend', crest);
      }
    });
  }

  // 4. Tarjetas de producto + OPCIÓN 1 (Categorías Principales, Reseñas, Píldoras de Marcas, Mega-Buscador, Carrito y Mi Cuenta)
  function dressAllCardsAndBlocks() {
    // 4A. Tarjetas de producto (Home, Categorías, Buscador y Relacionados)
    document.querySelectorAll('.eco-xt-card, .eco-nov-card, .e-loop-item, ul.products li.product').forEach(function (rawEl) {
      let card = rawEl;
      if (card.offsetWidth > 470) {
        const inner = card.querySelector(':scope > .elementor > .e-con, :scope > .e-con');
        if (inner && inner.offsetWidth >= 150 && inner.offsetWidth <= 470) {
          card = inner;
        }
      }
      const w = card.offsetWidth;
      const h = card.offsetHeight;
      if (w < 145 || w > 470 || h < 180) return;
      if (card.dataset.ecoXmasDressed === '1') return;
      card.dataset.ecoXmasDressed = '1';
      card.classList.add('eco-xmas-card-dressed');

      const sprig = document.createElement('div');
      sprig.className = 'eco-xmas-card-sprig';
      sprig.setAttribute('aria-hidden', 'true');
      sprig.innerHTML = CARD_SPRIG_SVG;
      card.appendChild(sprig);

      if (
        card.classList.contains('eco-xt-card') ||
        card.closest('#ecolife-semana-xtreme-section, .elementor-element-4e3f1b9, .elementor-element-bf40daf')
      ) {
        const cap = document.createElement('div');
        cap.className = 'eco-xmas-card-snowcap';
        cap.setAttribute('aria-hidden', 'true');
        cap.innerHTML = CARD_SNOWCAP_SVG;
        card.appendChild(cap);
        bindSnowShedOnHover(card);
      }
    });

    // 4B. Las 5 tarjetas grandes de "CATEGORÍAS PRINCIPALES" en portada (.elementor-element-d68a566 > .e-con.e-child)
    document.querySelectorAll('.elementor-element-d68a566 > .e-con.e-child').forEach(function (tile) {
      if (tile.dataset.ecoXmasCatTile === '1') return;
      if (tile.offsetWidth < 120 || tile.offsetHeight < 140) return;
      tile.dataset.ecoXmasCatTile = '1';
      tile.classList.add('eco-xmas-cattile-dressed');

      const drape = document.createElement('div');
      drape.className = 'eco-xmas-cattile-drape';
      drape.setAttribute('aria-hidden', 'true');
      drape.innerHTML = CATTILE_DRAPE_SVG;
      tile.appendChild(drape);

      const sprig = document.createElement('div');
      sprig.className = 'eco-xmas-cattile-sprig';
      sprig.setAttribute('aria-hidden', 'true');
      sprig.innerHTML = CARD_SPRIG_SVG;
      tile.appendChild(sprig);

      bindSnowShedOnHover(tile);
    });

    // 4C. Tarjetas de "QUÉ DICEN NUESTROS CLIENTES" (Reseñas en portada: .elementor-element-25641dd)
    document.querySelectorAll('.elementor-element-25641dd a.e-con.e-child, .elementor-element-25641dd .e-con.e-child').forEach(function (rev) {
      if (rev.dataset.ecoXmasRev === '1') return;
      const rw = rev.offsetWidth;
      const rh = rev.offsetHeight;
      const bg = window.getComputedStyle(rev).backgroundColor;
      if (rw < 220 || rw > 480 || rh < 160 || bg === 'rgba(0, 0, 0, 0)' || bg === 'rgb(224, 224, 224)') return;
      rev.dataset.ecoXmasRev = '1';
      rev.classList.add('eco-xmas-review-dressed');

      const rSprig = document.createElement('div');
      rSprig.className = 'eco-xmas-review-sprig';
      rSprig.setAttribute('aria-hidden', 'true');
      rSprig.innerHTML = REVIEW_SPRIG_SVG;
      rev.appendChild(rSprig);
    });

    // 4D. Píldoras de filtro de marcas y subcategorías en el catálogo (.ecolife-recuadro-card)
    document.querySelectorAll('.ecolife-recuadro-card').forEach(function (pill) {
      if (pill.dataset.ecoXmasPill === '1') return;
      pill.dataset.ecoXmasPill = '1';
      pill.classList.add('eco-xmas-pill-dressed');

      const pCap = document.createElement('span');
      pCap.className = 'eco-xmas-pill-snowcap';
      pCap.setAttribute('aria-hidden', 'true');
      pCap.innerHTML = BTN_SNOWCAP_SVG;
      pill.appendChild(pCap);

      bindSnowShedOnHover(pill);
    });

    // 4E. Panel desplegable del Mega-Buscador inteligente (.ecolife-search-panel y modal de búsqueda #elementor-popup-modal-54505)
    document.querySelectorAll('.ecolife-search-panel, #elementor-popup-modal-54505 .dialog-message').forEach(function (panel) {
      if (panel.dataset.ecoXmasSearch === '1') return;
      panel.dataset.ecoXmasSearch = '1';
      panel.classList.add('eco-xmas-search-dressed');

      const sSprig = document.createElement('div');
      sSprig.className = 'eco-xmas-cattile-sprig';
      sSprig.setAttribute('aria-hidden', 'true');
      sSprig.innerHTML = CARD_SPRIG_SVG;
      panel.appendChild(sSprig);
    });

    // 4F. Cajas de Totales del Carrito (/carrito/), Carrito Lateral y Acceso / Mi Cuenta (/mi-cuenta-2/)
    const summaryBoxes = new Set();
    document.querySelectorAll(
      '.cart_totals, .e-cart__column-end .e-cart__container, form.woocommerce-form-login, .ur-frontend-form'
    ).forEach(function (b) {
      summaryBoxes.add(b);
    });
    const chkBtn = document.querySelector('.wc-proceed-to-checkout a.checkout-button');
    if (chkBtn) {
      const parentCard = chkBtn.closest('.cart_totals, .cart-collaterals, .e-con');
      if (parentCard) summaryBoxes.add(parentCard);
    }
    summaryBoxes.forEach(function (box) {
      if (!box || box.dataset.ecoXmasBox === '1') return;
      if (box.offsetWidth < 200 || box.offsetWidth > 680) return;
      box.dataset.ecoXmasBox = '1';
      box.classList.add('eco-xmas-card-dressed');

      const bSprig = document.createElement('div');
      bSprig.className = 'eco-xmas-card-sprig';
      bSprig.setAttribute('aria-hidden', 'true');
      bSprig.innerHTML = CARD_SPRIG_SVG;
      box.appendChild(bSprig);
    });

    refreshPhysicsOrbs();
  }

  // 5. Botones CTA principales con manto de nieve + desprendimiento sutil de nieve al pasar el cursor
  function dressPrimaryButtons() {
    const btnSelectors = [
      'button.single_add_to_cart_button',
      '#ecolife-semana-xtreme-section a[href*="patinetes"], .eco-xt-cta',
      '.wc-proceed-to-checkout a.checkout-button',
      '.elementor-menu-cart__footer-buttons a.elementor-button--checkout',
      'body.woocommerce-cart .return-to-shop a.button',
      'button.woocommerce-form-login__submit',
      'button.ur-submit-button'
    ];
    document.querySelectorAll(btnSelectors.join(',')).forEach(function (btn) {
      if (btn.dataset.ecoXmasSnowBtn === '1') return;
      if (btn.offsetWidth < 100 || btn.offsetHeight < 30) return;
      btn.dataset.ecoXmasSnowBtn = '1';
      btn.classList.add('eco-xmas-btn-snow-host');
      const cap = document.createElement('span');
      cap.className = 'eco-xmas-btn-snowcap';
      cap.setAttribute('aria-hidden', 'true');
      cap.innerHTML = BTN_SNOWCAP_SVG;
      btn.appendChild(cap);

      bindSnowShedOnHover(btn);
    });
  }

  function runAllDecorations() {
    decorateSectionsAndHeadings();
    if (!IS_CHECKOUT) {
      dressAllCardsAndBlocks();
      dressPrimaryButtons();
    } else {
      refreshPhysicsOrbs();
    }
  }

  runAllDecorations();
  document.addEventListener('DOMContentLoaded', runAllDecorations);
  setTimeout(runAllDecorations, 450);
  setTimeout(runAllDecorations, 1200);
  setTimeout(runAllDecorations, 2600);

  // Detectar apertura perezosa del Mega-Buscador al hacer clic en la lupa o enfocar inputs
  document.addEventListener('click', function () {
    setTimeout(dressAllCardsAndBlocks, 120);
  }, { passive: true });
  document.addEventListener('focusin', function () {
    setTimeout(dressAllCardsAndBlocks, 120);
  }, { passive: true });

  // Re-decorar tras actualizaciones AJAX de carrito o filtros de catálogo
  if (window.jQuery) {
    window.jQuery(document.body).on('updated_cart_totals updated_wc_div wc_fragments_refreshed', function () {
      setTimeout(runAllDecorations, 120);
    });
  }

  // 6. Panorama Invernal Nórdico sobre el Footer en todas las páginas
  const footer =
    document.querySelector('footer.elementor-location-footer') ||
    document.querySelector('.elementor-location-footer') ||
    document.querySelector('.elementor-element-978cafc');
  if (footer && !document.getElementById('ecolife-xmas-footer-scene')) {
    const scene = document.createElement('div');
    scene.id = 'ecolife-xmas-footer-scene';
    scene.setAttribute('aria-hidden', 'true');
    scene.innerHTML = buildFooterPanoramaSvg();
    footer.parentElement.insertBefore(scene, footer);

    footer.style.position = 'relative';
    footer.style.overflow = 'hidden';
    const fCorners = document.createElement('div');
    fCorners.className = 'eco-xmas-footer-corners';
    fCorners.setAttribute('aria-hidden', 'true');
    fCorners.innerHTML =
      '<div class="eco-xmas-footer-corner-bough eco-xmas-footer-corner-bough--left">' + buildCornerSvg('ecoFtrL_', false, true) + '</div>' +
      '<div class="eco-xmas-footer-corner-bough eco-xmas-footer-corner-bough--right">' + buildCornerSvg('ecoFtrR_', true, true) + '</div>';
    footer.prepend(fCorners);
    refreshPhysicsOrbs();
  }

  // 7. Bucle maestro a 60 fps: Nevada ambiental + Nieve desprendida de botones + Física de esferas 3D
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!prefersReduced && !document.getElementById('ecolife-xmas-snow-canvas')) {
    const canvas = document.createElement('canvas');
    canvas.id = 'ecolife-xmas-snow-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    const ctx = canvas.getContext('2d');

    let W = 0;
    let H = 0;
    const resizeCanvas = function () {
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      W = window.innerWidth;
      H = window.innerHeight;
      canvas.width = Math.floor(W * dpr);
      canvas.height = Math.floor(H * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas, { passive: true });

    const count = IS_CHECKOUT ? 14 : (window.innerWidth < 768 ? 22 : 44);
    const flakes = [];
    for (let i = 0; i < count; i++) {
      const kindRoll = i % 9;
      flakes.push({
        x: Math.random() * W,
        y: Math.random() * H,
        r: kindRoll === 0 ? 4.8 + Math.random() * 1.8 : (kindRoll === 1 ? 3.2 + Math.random() * 2.0 : 1.5 + Math.random() * 2.1),
        vy: 0.35 + Math.random() * 0.65,
        vx: -0.22 + Math.random() * 0.44,
        phase: Math.random() * Math.PI * 2,
        rot: Math.random() * Math.PI,
        vrot: (Math.random() - 0.5) * 0.012,
        alpha: 0.38 + Math.random() * 0.45,
        kind: kindRoll === 0 ? 'crystal' : (kindRoll === 1 ? 'gold' : 'dot')
      });
    }

    function drawCrystal(x, y, r, rot, alpha) {
      ctx.save();
      ctx.translate(x, y);
      ctx.rotate(rot);
      ctx.strokeStyle = 'rgba(255, 255, 255, ' + alpha.toFixed(2) + ')';
      ctx.lineWidth = 1.15;
      ctx.lineCap = 'round';
      for (let a = 0; a < 3; a++) {
        ctx.beginPath();
        ctx.moveTo(-r, 0);
        ctx.lineTo(r, 0);
        const br = r * 0.55;
        const tip = r * 0.32;
        ctx.moveTo(br, 0);
        ctx.lineTo(br + tip * 0.7, -tip);
        ctx.moveTo(br, 0);
        ctx.lineTo(br + tip * 0.7, tip);
        ctx.moveTo(-br, 0);
        ctx.lineTo(-br - tip * 0.7, -tip);
        ctx.moveTo(-br, 0);
        ctx.lineTo(-br - tip * 0.7, tip);
        ctx.stroke();
        ctx.rotate(Math.PI / 3);
      }
      ctx.restore();
    }

    function tick(nowTs) {
      if (document.hidden) {
        requestAnimationFrame(tick);
        return;
      }
      ctx.clearRect(0, 0, W, H);

      // A) Integrar física de péndulo en esferas 3D (con brisa basal mínima + respuesta real al cursor)
      const breezeT = (nowTs || 0) * 0.0011;
      for (let i = 0; i < orbRegistry.length; i++) {
        const o = orbRegistry[i];
        const ambient = Math.sin(breezeT + o.phaseOffset) * 0.008;
        const spring = -0.036 * o.angle;
        o.vel = (o.vel + spring + ambient) * 0.968;
        o.angle = Math.max(-24, Math.min(24, o.angle + o.vel));
        if (Math.abs(o.angle) > 0.02 || Math.abs(o.vel) > 0.01) {
          o.el.style.transform = 'rotate(' + o.angle.toFixed(2) + 'deg)';
        }
      }

      // B) Nevada ambiental de fondo
      for (let i = 0; i < flakes.length; i++) {
        const f = flakes[i];
        f.phase += 0.014;
        f.y += f.vy;
        f.x += f.vx + Math.sin(f.phase) * 0.26;
        f.rot += f.vrot;

        if (f.y > H + 12) {
          f.y = -10;
          f.x = Math.random() * W;
        }
        if (f.x > W + 12) f.x = -10;
        if (f.x < -12) f.x = W + 10;

        if (f.kind === 'crystal') {
          drawCrystal(f.x, f.y, f.r, f.rot, f.alpha);
        } else if (f.kind === 'gold') {
          const g = ctx.createRadialGradient(f.x, f.y, 0, f.x, f.y, f.r * 1.9);
          g.addColorStop(0, 'rgba(254, 240, 138, ' + (f.alpha * 0.55).toFixed(2) + ')');
          g.addColorStop(1, 'rgba(245, 197, 66, 0)');
          ctx.fillStyle = g;
          ctx.beginPath();
          ctx.arc(f.x, f.y, f.r * 1.9, 0, Math.PI * 2);
          ctx.fill();
        } else {
          ctx.fillStyle = 'rgba(248, 250, 252, ' + f.alpha.toFixed(2) + ')';
          ctx.beginPath();
          ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
          ctx.fill();
        }
      }

      // C) Granos sutiles de nieve cayendo desde los botones nevados al pasar el cursor
      for (let j = shedGrains.length - 1; j >= 0; j--) {
        const sg = shedGrains[j];
        sg.phase += 0.09;
        sg.vy += 0.012;
        sg.y += sg.vy;
        sg.x += sg.vx + Math.sin(sg.phase) * 0.18;
        sg.life -= sg.decay;
        if (sg.life <= 0) {
          shedGrains.splice(j, 1);
          continue;
        }
        // Sombra suave gris-hielo para verse incluso sobre fondo blanco + núcleo blanco puro
        ctx.fillStyle = 'rgba(148, 163, 184, ' + (sg.life * 0.34).toFixed(2) + ')';
        ctx.beginPath();
        ctx.arc(sg.x, sg.y + 0.6, sg.r + 0.7, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = 'rgba(255, 255, 255, ' + (sg.life * 0.94).toFixed(2) + ')';
        ctx.beginPath();
        ctx.arc(sg.x, sg.y, sg.r, 0, Math.PI * 2);
        ctx.fill();
      }

      requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
})();
/* === ECOLIFE_XMAS_JS_END === */
</script>
	<?php
}, 99 );
