<?php
/**
 * EcoLife Scooters — Fijación Sticky Limpia de la Galería en Fichas de Producto
 * -----------------------------------------------------------------------------
 * Corrige el fallo del sticky JS de Elementor (que fijaba la foto con top: 0px
 * metiendo el manillar y miniaturas debajo de la cabecera fija o desenganchándola
 * antes de tiempo cuando el configurador crecía dinámicamente).
 *
 * Solución:
 *  - Neutraliza el sticky jQuery heredado de Elementor en las columnas de galería
 *    (.elementor-element-0e2ad95, .elementor-element-1c59c4b8 y cualquier columna
 *    de imagen de producto) antes de que parpadee o salte.
 *  - Aplica CSS position: sticky nativo a 60 fps en escritorio/tablet (>= 769px)
 *    calculando dinámicamente la altura real de #main-header (+ barra admin / cenefa)
 *    para que la foto completa acompañe todo el scroll hasta "Añadir al carrito"
 *    y se detenga limpiamente al llegar a Características / Descripción.
 *  - En móvil (<= 768px) mantiene el comportamiento estático normal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', function() {
	if ( is_admin() || ! is_product() ) {
		return;
	}
	?>
<style id="ecolife-pdp-sticky-gallery-css">
@media screen and (min-width: 769px) {
  /* Evitar que contenedores ancestros con overflow:hidden rompan position:sticky en 769px-1024px y escritorio */
  html body.single-product,
  body.single-product .wrapper,
  body.single-product .wrapper_inner,
  body.single-product .content,
  body.single-product .content_inner,
  body.single-product .container,
  body.single-product .container_inner,
  body.single-product .elementor-location-single,
  body.single-product .ecolife-after-header {
    overflow: visible !important;
    overflow-x: clip !important;
  }

  /* Fila padre de las 2 columnas: align-items flex-start para que la galería deslice por toda la altura del configurador */
  body.single-product .e-con-inner:has(> .elementor-element-0e2ad95),
  body.single-product .e-con-inner:has(> .elementor-element-1c59c4b8),
  body.single-product .e-con:has(> .e-con.e-child.ecolife-pdp-gallery-col),
  body.single-product .e-con-inner:has(> .e-con.e-child.ecolife-pdp-gallery-col),
  body.single-product .e-con:has(> .e-con.e-child .elementor-widget-woocommerce-product-images),
  body.single-product .e-con-inner:has(> .e-con.e-child .elementor-widget-woocommerce-product-images) {
    align-items: flex-start !important;
    overflow: visible !important;
  }

  /* Columna de galería con sticky nativo justo debajo de la cabecera fija */
  body.single-product .elementor-element-0e2ad95,
  body.single-product .elementor-element-1c59c4b8,
  body.single-product .e-con.e-child.ecolife-pdp-gallery-col {
    position: -webkit-sticky !important;
    position: sticky !important;
    top: var(--ecolife-pdp-sticky-top, 134px) !important;
    bottom: auto !important;
    left: auto !important;
    right: auto !important;
    inset-inline-start: auto !important;
    inset-inline-end: auto !important;
    align-self: flex-start !important;
    height: fit-content !important;
    margin-top: 0 !important;
    transform: none !important;
    z-index: 12 !important;
  }

  /* Ocultar cualquier espaciador residual del sticky antiguo de Elementor */
  body.single-product .elementor-sticky__spacer {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
  }
}
</style>
	<?php
}, 999 );

// Prioridad 1 en wp_footer para limpiar data-settings ANTES de que elementor-pro frontend.min.js inicialice su sticky
add_action( 'wp_footer', function() {
	if ( is_admin() || ! is_product() ) {
		return;
	}
	?>
<script id="ecolife-pdp-sticky-gallery-js">
(function () {
  if (!document.body || !document.body.classList.contains('single-product')) return;

  function neutralizeElementorJsSticky(col) {
    if (!col) return;
    col.classList.add('ecolife-pdp-gallery-col');

    const rawSettings = col.getAttribute('data-settings');
    if (rawSettings && rawSettings.indexOf('sticky') !== -1) {
      try {
        const parsed = JSON.parse(rawSettings);
        delete parsed.sticky;
        delete parsed.sticky_on;
        delete parsed.sticky_offset;
        delete parsed.sticky_effects_offset;
        delete parsed.sticky_parent;
        col.setAttribute('data-settings', JSON.stringify(parsed));
      } catch (e) {
        col.removeAttribute('data-settings');
      }
    }

    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.sticky) {
      try {
        window.jQuery(col).sticky('destroy');
      } catch (e) {}
    }

    col.classList.remove(
      'elementor-sticky',
      'elementor-sticky--active',
      'elementor-sticky--effects',
      'elementor-section--handles-inside'
    );

    [
      'position',
      'top',
      'bottom',
      'left',
      'right',
      'width',
      'margin-top',
      'margin-bottom',
      'inset-inline-start',
      'inset-inline-end'
    ].forEach(function (prop) {
      col.style.removeProperty(prop);
    });

    if (col.parentElement) {
      col.parentElement.querySelectorAll('.elementor-sticky__spacer').forEach(function (sp) {
        sp.remove();
      });
    }
  }

  function syncStickyGallery() {
    if (window.innerWidth <= 768) return;

    const headerBar =
      document.getElementById('main-header') ||
      document.querySelector('header.elementor-location-header > .e-con') ||
      document.querySelector('header.elementor-location-header');
    const adminBar = document.getElementById('wpadminbar');
    const adminH = adminBar ? adminBar.offsetHeight : 0;
    const headerH = headerBar ? Math.round(headerBar.getBoundingClientRect().height) : 110;
    const hasXmas = !!document.getElementById('ecolife-xmas-header-garland');
    let topOffset = Math.max(80, headerH + adminH + (hasXmas ? 26 : 18));

    const cols = new Set();
    document.querySelectorAll('.elementor-element-0e2ad95, .elementor-element-1c59c4b8').forEach(function (el) {
      cols.add(el);
    });
    document
      .querySelectorAll('.elementor-widget-woocommerce-product-images, .woocommerce-product-gallery, .custom-product-gallery')
      .forEach(function (gal) {
        const c = gal.closest('.e-con.e-child');
        if (c) cols.add(c);
      });

    cols.forEach(function (col) {
      neutralizeElementorJsSticky(col);
      // En pantallas portátiles de poca altura vertical, ajustar ligeramente el margen para que quepa entera la foto
      const colH = col.offsetHeight || 0;
      if (colH > 300 && window.innerHeight < topOffset + colH + 10) {
        topOffset = Math.max(headerH + adminH + 8, window.innerHeight - colH - 12);
      }
    });

    document.documentElement.style.setProperty('--ecolife-pdp-sticky-top', Math.round(topOffset) + 'px');
  }

  syncStickyGallery();
  document.addEventListener('DOMContentLoaded', syncStickyGallery);
  window.addEventListener('load', syncStickyGallery, { passive: true });
  window.addEventListener('resize', syncStickyGallery, { passive: true });
  if (window.jQuery) {
    window.jQuery(window).on('elementor/frontend/init', function () {
      setTimeout(syncStickyGallery, 50);
    });
  }
  setTimeout(syncStickyGallery, 300);
  setTimeout(syncStickyGallery, 1100);
})();
</script>
	<?php
}, 1 );
