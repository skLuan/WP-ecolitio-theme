# Public Storefront Architecture (`ecolitio-theme`)

This document describes the modular public storefront layer added on top of `ecolitio-theme` while keeping private B2B taller portals (`taller_sabway`, `taller_del_patinete`, `taller_ecolife`) 100% isolated.

## Module Map

### PHP (`inc/`)
Loaded from `functions.php` alongside the existing role and AJAX modules:

| File | Responsibility |
| :--- | :--- |
| `inc/public-storefront-core.php` | `ecolitio_is_public_shopper()` B2B guard, conditional CSS/JS enqueuing at priority `1010` with `filemtime()` cache busting, eager catalog image loading, Stripe Express 0 EUR service product guard, and SEO title/meta filters. |
| `inc/public-product-cards-cart.php` | Elementor Loop Item `2484` shortcodes (`[ecolitio_card_sale_badge]`, `[ecolitio_card_cta]`) and Spanish WooCommerce / Product Add-Ons label translations. |
| `inc/public-standard-batteries.php` | Standard batteries registry (`24V`–`60V`, IDs `2317, 2329, 2340, 2351, 2362`), ascending sort on `/categoria-producto/baterias/`, scoped body classes, and localized JS data (`ecoBatteriesConfig`). |
| `inc/public-tienda.php` | Public `/tienda/` (Template `2681`) body class (`eco-public-tienda`) and 4 modular shortcodes (`[ecolitio_tienda_hero]`, `[ecolitio_tienda_cats_head]`, `[ecolitio_tienda_products_toolbar]`, `[ecolitio_tienda_bottom_cta]`) returning empty string for B2B roles. |
| `inc/public-bateria-medida.php` | Public `/producto/bateria-medida/` (Product `4616`, Template `3913`) body class (`eco-public-medida`), dynamic WooCommerce minimum variation price helper, and 3 modular shortcodes (`[ecolitio_medida_hero]`, `[ecolitio_medida_live_panel]`, `[ecolitio_medida_specs_section]`) returning empty string for B2B roles. |

### Stylesheets (`css/`)
All public storefront CSS is enqueued externally at `wp_enqueue_scripts` priority `1010` (after `ecolitio_ensure_css_priority()` at `1000`) to avoid inline `<style>` bloat and allow full browser caching:

| File | Scope |
| :--- | :--- |
| `css/public-base.css` | Global tokens, single-bar header (`2540`) + search drawer, shared buttons, inner clearance, `Sobre nosotros` (`1070`), public `Batería a medida` (`4616`), compact WhatsApp button, footer (`2533`), and Storefront focus-visible fix. |
| `css/public-shop-cart.css` | Global dark `<select>`/`<option>`/Select2 contrast fix, product cards (`2484`), category cards (`2500`), single product (`2553`), unclipped `100dvh` mini-cart drawer (`eco9cart`), Cart (`2115`/`3101`), and Checkout polish. |
| `css/public-home.css` | **Front page only (`is_front_page()`, public shoppers).** Architectural minimalist Home (`2197`) alternating light/dark rhythm, studio Hero, dark Soluciones + interactive voltage selector, light minimalist `16:9.4` product cards, dark 6-card Categories carousel, PowerCycle/Lab split, and 2-column sticky FAQ. |
| `css/public-tienda.css` | **Shop archive only (`is_shop()`, public shoppers, scoped under `body.eco-public-tienda`).** Dark minimalist studio Hero (`#05090B`) featuring seamless studio hardware photography (`assets/images/ecolitio-tienda-studio-hero.jpg`), seamless `5×2` white-gallery Categories plinths (`mix-blend-mode: multiply`, horizontal swipe strip on mobile), Light Platinum `#F4F5F7` 4-column white product catalog with light-mode sort toolbar, minimalist pagination, and matte obsidian custom-pack footer bridge. |
| `css/public-bateria-medida.css` | **Custom Battery PDP only (`Product 4616`, public shoppers, scoped under `body.eco-public-medida`).** Compact 2-column dark engineering Hero (`assets/images/ecolitio-bateria-medida-estudio.jpg`), 2-column matte obsidian configurator workspace (`#11141C`) with unified 4-step rail, `#B6E925` lime active states (zero blue/red leakage), light-plinth charging connector tiles, sticky Live Configuration Summary panel, Light Platinum `#F4F5F7` LG 21700 cell specs & workshop process cards, and matte obsidian bridge strip. |
| `css/public-batteries.css` | **Battery archive & standard battery PDPs only (public shoppers).** `/categoria-producto/baterias/` header/filter/badges and 4-step visual configurator + dark specs table. |

### JavaScript (`js/`)
Loaded in footer with `filemtime()` versioning:

| File | Scope |
| :--- | :--- |
| `js/public-ui.js` | Header search drawer toggle, Spanish label fallbacks (`Sin seleccionar`, `Código de cupón`, `Envío`), and Mini-Cart `Tu carrito` header row. |
| `js/public-home.js` | **Front page only.** Scroll header elevation (`.eco-scrolled`), progressive 2-column sticky FAQ wrapper (preserving accordion listeners), and `IntersectionObserver` scroll reveal respecting `prefers-reduced-motion`. |
| `js/public-tienda.js` | **Shop archive only (`is_shop()`, public shoppers).** Frosted sticky header elevation on scroll, instant native `?orderby=` sort navigation preserving catalog anchor, and Spanish accessibility labels on Elementor pagination. |
| `js/public-bateria-medida.js` | **Custom Battery PDP only (`Product 4616`, public shoppers).** Non-destructive UX layer over Vite `formController` & Swiper: strips conflicting Tailwind v4 `!` utility classes & inline hover handlers, renders unified clickable 4-step rail synced to Swiper, fixes initial `$0` placeholder/dead guide link/Spanish accents/charging connector labels, and mirrors live EUR pricing & specifications to the sticky summary panel. |
| `js/batteries-configurator.js` | **Battery archive & standard battery PDPs only.** Interactive voltage archive filter, 4-step visual configurator synced 2-way with WooCommerce variations & Product Add-Ons, live total summary bar, and live top price sync. |

### Static Assets (`assets/images/`)
- `assets/images/ecolitio-baterias-litio-estudio-minimal.jpg` — Optimized (`1200×896`, 66 KB) minimalist studio photograph used in the flagship Home Batteries section.
- `assets/images/ecolitio-tienda-studio-hero.jpg` — Optimized (`1200×896`, 90 KB) matte-black, brushed-steel and lime-accent studio hardware photograph used in the `/tienda/` 2-column dark Hero.
- `assets/images/ecolitio-medida-pack-compacto.jpg` — Optimized (`1200×896`, 54 KB) compact 12V / 5 Ah studio pack photograph (`/producto/bateria-medida/`).
- `assets/images/ecolitio-medida-pack-24v.jpg` — Optimized (`1200×896`, 74 KB) slim 24V / 10 Ah urban studio pack photograph (`/producto/bateria-medida/`).
- `assets/images/ecolitio-bateria-medida-estudio.jpg` — Optimized (`1200×896`, 70 KB) standard 36V / 15 Ah custom matte-black studio pack photograph (`/producto/bateria-medida/`).
- `assets/images/ecolitio-medida-pack-48v.jpg` — Optimized (`1200×896`, 69 KB) extended 48V / 20 Ah ribbed touring studio pack photograph (`/producto/bateria-medida/`).
- `assets/images/ecolitio-medida-pack-52v.jpg` — Optimized (`1200×896`, 73 KB) performance 52V / 25–30 Ah wide studio pack photograph (`/producto/bateria-medida/`).
- `assets/images/ecolitio-medida-pack-alta-capacidad.jpg` — Optimized (`1200×896`, 78 KB) high-capacity 60V / 35–40 Ah double-matrix studio pack photograph (`/producto/bateria-medida/`).
- `assets/images/ecolitio-medida-ubicacion-interna.jpg` — Optimized (`1200×896`, 64 KB) internal scooter deck-chassis battery module studio photograph (`/producto/bateria-medida/`).
- `assets/images/ecolitio-medida-ubicacion-externa.jpg` — Optimized (`1200×896`, 67 KB) external carbon-weave hard-shell battery case studio photograph (`/producto/bateria-medida/`).

## Core Fixes Applied Directly in `functions.php`
1. Updated public `medida` battery config color from `#0066cc` (`blue-eco`) to `#B6E925` (`green-eco-taller`).
2. Closed the missing CSS brace `}` on the `taller_sabway` focus outline rule.
3. Fixed `ecolitio_variation_short_description_swap()` so switching variations without custom descriptions restores `originalHtml` cleanly via `restoreOriginal()` instead of nesting/duplicating the specs table inside `<p>`.
