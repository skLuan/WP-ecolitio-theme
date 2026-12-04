# Auditoría para el monorepo (Fase 0)

> Documento sin cambios de código. Base analizada: rama `developTemp` @ `a6d4517` (la más reciente).
> El PR de esta fase sale de `develop`, que está desactualizada (ver §6). Fecha: 2026-12-02.

## Resumen ejecutivo

1. **`develop` no sirve hoy como base.** Tiene 72 commits menos que `developTemp` y no incluye el rol `taller_ecolife`, la matriz de precios ni `ecos-stores-plugin`. Antes de mover carpetas (Fase 1) hay que sincronizar `develop` (§6 y plan, paso 0.5).
2. **Storefront es una copia limpia de la 4.6.1.** Los 168 archivos coinciden con la release oficial (solo cambian los finales de línea). Se puede sacar del repo e instalar con wp-cli.
3. **El tema reescribe 228 plantillas de WooCommerce y 212 son copias idénticas de WooCommerce 10.1.2.** Solo 14 están modificadas y 2 son propias. Las copias congelan las plantillas y van a quedar desactualizadas.
4. **`syncApp-ecolifecooters` solo conecta ecolifescooters.com con Odoo, no Ecolitio.** El contrato que no se puede romper está en la tienda B2C, que todavía no está en el repo. Las meta keys de Ecolitio se tratan como contrato interno y preventivo.
5. **Seguridad:** no hay secretos reales versionados. Sí hay 3 endpoints AJAX `nopriv` con riesgo, una función que expone la consumer key/secret de WooCommerce al navegador, y código muerto que parece activo (§5).
6. **Ecolife Scooters no está en ningún repo y el dev 2 subió cambios directo a producción.** El plan nuevo importa primero lo que hay en el servidor como línea base y encima los cambios locales del dev 2, para poder compararlos (§8).

---

## 1. Inventario de `functions.php` e `inc/`

Leyenda de destino: **tema** (presentación), **core** (`ecolitio-core`), **shared** (`ecolife-shared`). Ningún elemento cumple hoy la regla para ir a shared (código que usen las dos tiendas de forma idéntica), así que no se propone nada para shared.

### 1.1 `functions.php` (1064 líneas)

| Líneas | Elemento | Hook (prioridad) | Destino | Justificación / nota |
|---|---|---|---|---|
| 17–47 | `require_once inc/*.php` | — (carga del tema) | core (bootstrap) | Pasa al bootstrap del plugin. En el tema solo quedan los `require` de presentación. |
| 56–63 | Autoload de Composer + `use Idleberg\WordPress\ViteAssets\Assets` | — | tema | Dependencia de Vite. La clase `Assets` se importa pero **no se usa**: el manifest se lee a mano. |
| 72 | `ecolitio_theme_setup` | `after_setup_theme` (10) | tema | Soportes del tema. |
| 95 | `ecolitio_enqueue_styles` | `wp_enqueue_scripts` (5) | tema | Handles `parent-style`, `ecolitio-style`. |
| 124 | `ecolitio_enqueue_scripts` | `wp_enqueue_scripts` (15) | tema **+ core** | El enqueue de Vite queda en el tema. El bloque `wp_localize_script('ecolitio-main-js', 'ecolitioWcApi', …)` con consumer keys para `taller_sabway` es lógica de negocio y auth: va a core en `wp_enqueue_scripts` (16) si existe el handle. **Cambio de prioridad 15 → 16, documentado.** Ver §5 (S1). |
| 157 | `ecolitio_enqueue_vite_js` | (helper) | tema | Handles `ecolitio-main-js` y `ecolitio-main-js-fallback`. |
| 191 | `ecolitio_enqueue_vite_css` | (helper) | tema | Handles `ecolitio-main-css-N`. |
| 228 | `ecolitio_ensure_css_priority` | `wp_enqueue_scripts` (1000) | tema | Desencola `storefront-style`. |
| 274 | `ecolitio_is_woocommerce_active` | — | core | Lo usan core (AJAX) y el tema (`ecolitio_render_products_grid`). Necesita `function_exists()` en el tema. Candidato a shared cuando exista Ecolife. |
| 287 | `ecolitio_get_restricted_product_tags` (+ filtro `ecolitio_restricted_product_tags`) | — | core | Regla B2B. |
| 316 | `ecolitio_filter_restricted_products_for_normal_users` | `woocommerce_product_query_tax_query` (5, 2 args) | core | Restricción de catálogo por rol. |
| 358 | `ecolitio_render_products_grid` | — | tema | Renderiza `templates/products-grid`. No se llama desde ninguna plantilla (posible código muerto). |
| 411 | `ecolitio_get_battery_types_config` | — | core | Mezcla negocio (tags) y presentación (colores). Se mueve entero; se puede separar más adelante con un filtro. |
| 450 | `ecolitio_detect_battery_type_from_product` | — | core | |
| 475 | Shortcode `sabway_battery_form` → `ecolitio_sabway_battery_form_shortcode` | `add_shortcode` | tema | Es la vista del formulario (usa `get_template_part`). Depende de core (`ecolitio_get_battery_types_config`, `ecolitio_detect_battery_type_from_product`) y crea el nonce `ecolitio_sabway_form_nonce`, que core verifica. Necesita una guarda (§2). |
| 591 | `ecolitio_body_classes` | `body_class` (10) | tema | |
| 601 | `ecolitio_modify_products_per_page` | `ecolitio_products_per_page` (10) | tema | Parámetro de presentación. |
| 608 | `remove_action('storefront_sidebar')` | — | tema | **No hace nada**: `remove_action` necesita el callback. No se toca en las fases 1–3. |
| 616 | `ecolitio_development_info` | `wp_footer` (10, solo `WP_DEBUG`) | tema | |
| 637 | `generate_taller_sabway_consumer_keys` | — | core | Ver §5 (S1). |
| 662 | `get_taller_sabway_wc_auth_credentials` | — | core | Tiene **código inalcanzable** después del `return` (§5, S5). Se mueve tal cual. |
| 684–787 | Clase `Sabway_Form_Security` y `ecolitio_enqueue_sabway_form_security` (`wp_enqueue_scripts` 25) | **nunca se registran** | core (tal cual) | Están dentro de la función anterior, después del `return`. Ni la clase ni el hook existen en runtime. Mover sin "arreglar": activarlo cambiaría el comportamiento. |
| 793 | `ecolitio_display_custom_battery_data_cart` | `woocommerce_get_item_data` (10, 2) | core | Datos de batería en el carrito. |
| 891 | `ecolitio_save_custom_battery_data_order` | `woocommerce_checkout_create_order_line_item` (10, 4) | core | Meta de línea de pedido (contrato, §7). |
| 947 | `ecolitio_register_reparacion_form_action` (+ `inc/form-action.php`) | `elementor_pro/forms/actions/register` (10) | core | Acción de formulario de Elementor Pro. |
| 958 | `ecolitio_enqueue_reparacion_redirect_handler` | `wp_enqueue_scripts` (999) | core | JS inline sobre `elementor-pro-forms`, ligado a la acción anterior. |
| 984 | `ecolitio_show_reparacion_nota_in_cart` | `woocommerce_get_item_data` (10, 2) | core | **La nota no se guarda en el pedido** (no hay hook en `create_order_line_item`). Usa el text domain `ecolitio` en lugar de `ecolitio-theme`. No se toca en las fases 1–3. |
| 997 | Closure: meta `wc-logout-nonce` + `window.wcLogoutNonce` | `wp_head` (10) | tema | Ayuda de UX para el logout. Al ser closure no se puede desregistrar. Candidato a shared si Ecolife lo necesita. |
| 1009 | Closure: estilos según `taller_sabway` | `wp_head` (10) | tema | Visual. |
| 1027 | `ecolitio_variation_short_description_swap` | `wp_footer` (99) | tema | |

### 1.2 `inc/`

| Archivo | Elementos | Hooks | Destino | Notas |
|---|---|---|---|---|
| `custom-post-taxonomies.php` | `ecolitio_register_faq_post_type`, `ecolitio_register_faq_taxonomies` (CPT `faq`; taxonomías `faq_category`, `faq_tag`) | `init` (10) | core | Mismo hook y mismos slugs: no hace falta hacer flush de rewrites. |
| `ajax.php` | `ecolitio_enqueue_products_scripts` | **sin hook** | tema | Código muerto: `src/products-ajax.js` nunca se encola. |
| | `ecolitio_load_products_page` | `wp_ajax(_nopriv)_load_products_page` | tema | Renderiza plantillas del tema (paginación). Inactivo, porque su JS no carga. |
| | `taller_sabway_filter_products` | `wp_ajax(_nopriv)_taller_sabway_filter_products` | core | Verifica nonce y capability. Su JS (`js/taller-sabway.js`) no carga (ver `Taller_Role`). |
| | `taller_sabway_get_stats` | `wp_ajax_taller_sabway_get_stats` | core | Igual que el anterior. |
| | `ecolitio_sabway_submit_form` | `wp_ajax(_nopriv)_sabway_submit_form` | core | **Flujo antiguo**: el front actual usa el carrito. Sigue abierto a invitados y crea pedidos (§5, S2). |
| | `ecolitio_custom_batery_add_to_cart` | `wp_ajax(_nopriv)_custom_batery_add_to_cart` | core | **Flujo vivo** del formulario de batería. La acción se llama `batery` (sic): es contrato con el JS y no se renombra. |
| | `ecolitio_get_battery_pricing_matrix_ajax` | `wp_ajax(_nopriv)_get_battery_pricing_matrix` | core | Sin nonce ni capability (§5, S3). |
| | `validate_user_session`, `validate_sabway_form_data`, `send_sabway_order_emails` | — | core | Nombres globales sin prefijo: se conservan como wrappers. |
| `battery-variation-helpers.php` | `ecolitio_get_variation_id_by_sku`, `ecolitio_build_variation_sku(_for_product)`, `ecolitio_get_variation_id_for_specs`, `ecolitio_get_variation_by_sku`, `ecolitio_get_all_variations_for_product`, `ecolitio_get_battery_pricing_matrix`, `ecolitio_calculate_battery_price`, `ecolitio_get_variation_price`, `ecolitio_is_variation_in_stock`, `ecolitio_get_variation_stock`, `ecolitio_variation_exists`, `ecolitio_get_voltage_options`, `ecolitio_get_amperage_options(_for_voltage)` | — | core | Funciones puras de negocio. Definen el formato de SKU (§7). |
| `class-taller-role.php` | Clase `Taller_Role`; `assign_taller_role`, `remove_taller_role`, `user_has_taller_role`, `get_taller_users` | `init` (10), `wp_enqueue_scripts` (10), `woocommerce_product_query_tax_query` (10, 2) | core | `init` borra y recrea el rol en cada petición (§5, S4). El enqueue busca `css/taller-taller-sabway.css`, pero el archivo es `css/taller-sabway.css`: **nunca encola** `css/taller-sabway.css` ni `js/taller-sabway.js`. En el plugin debe seguir usando `get_stylesheet_directory()` para no cambiar nada. |
| `class-taller-sabway-role.php` | `Taller_Sabway_Role` + 4 helpers | (vía `Taller_Role`) | core | Rol `taller_sabway`, tag `sabway`, capabilities `view_sabway_products` y `access_sabway_zone`. Su `require_once get_stylesheet_directory()…` debe pasar a `__DIR__`. |
| `class-taller-del-patinete-role.php` | `Taller_Del_Patinete_Role` + 4 helpers | ídem | core | Rol `taller_del_patinete`, tag `taller-del-patinete`, prefijo `patinete`. |
| `class-taller-ecolife-role.php` | `Taller_Ecolife_Role` + 4 helpers | ídem | core | **4.º rol, no estaba en el brief:** `taller_ecolife`, tag `taller-ecolife`. Es la cuenta B2B de Ecolife dentro de Ecolitio. Sigue en Ecolitio, no va a shared. El archivo usa CRLF. |
| `form-action.php` | `ReparacionesAddtoCart extends Action_Base` | — | core | Redirección fija a `https://ecolitio.com/carrito/` (debería ser `wc_get_cart_url()`) y producto por defecto `2845`. No se toca en las fases 1–3. |

### 1.3 Fuera de `inc/`

| Elemento | Destino | Nota |
|---|---|---|
| `plugins/ecos-stores-plugin/` (solo en `developTemp`) | `sites/ecolitio/plugins/ecos-stores-plugin/` | Lógica B2B: aplica impuestos solo a `taller_sabway` y deja el resto exento. **No estaba en el brief.** Se mueve tal cual en la Fase 1. Integrarlo en `ecolitio-core` requiere desactivar un plugin y activar otro en producción, así que va en un PR aparte y con tu confirmación. |
| `src/main.js` L39 `baseUrl = "https://ecolitio.com/wp-content/themes/ecolitio-theme/"` | tema | URL fija: en local y en staging carga recursos de producción. |
| `css/taller-sabway.css`, `js/taller-sabway.js` | tema | Inactivos (ver `Taller_Role`). |

## 2. Dependencias cruzadas (tema → core)

Cuando la lógica pase a `ecolitio-core`, estos puntos se rompen si el plugin está desactivado:

| Dónde (tema) | Llama a (core) | Protección propuesta |
|---|---|---|
| `functions.php` → `ecolitio_sabway_battery_form_shortcode` | `ecolitio_get_battery_types_config()`, `ecolitio_detect_battery_type_from_product()` | Si `! function_exists()`, devolver el mismo `<div class="sabway-form-error">` que ya existe. |
| `functions.php` → `ecolitio_render_products_grid`, `ajax.php` → `ecolitio_load_products_page` | `ecolitio_is_woocommerce_active()` | `function_exists()` o `class_exists('WooCommerce')`. |
| `woocommerce/content-single-product-bateria-sabway.php` L79, `…-bateria-medida.php` L79 | `do_shortcode('[sabway_battery_form …]')` | El shortcode se queda en el tema, así que no se rompe. Si algún día pasa a core: `shortcode_exists()`. |
| `templates/sabway-battery-form.php` (nonce `ecolitio_sabway_form_nonce`) ↔ `ecolitio_custom_batery_add_to_cart` (core) | Contrato de nombre de nonce | Constante compartida o documentada; no se renombra. |
| `src/formController.js` | Acciones AJAX `custom_batery_add_to_cart` y `get_battery_pricing_matrix`. Lee `window.taller_sabway_ajax \|\| window.ecolitio_ajax`, y si no, usa `/wp-admin/admin-ajax.php` y el nonce del input `ecolitio_sabway_nonce` | Hoy **no existe ninguno de los dos globals**: funciona gracias al fallback. No se toca. |
| `js/taller-sabway.js` | `taller_sabway_filter_products`, `taller_sabway_get_stats` | Inactivo. |
| `ecolitio-core` → `Taller_Role::enqueue_scripts` | Assets del tema (`get_stylesheet_directory()`) | Dependencia inversa (core → tema). Se conserva para no cambiar nada y se limpia más adelante. |

Las 228 plantillas de `woocommerce/` **no llaman** a ninguna función del tema que se vaya a mover, salvo los dos `do_shortcode` de arriba.

**Orden de carga:** los plugins cargan antes que `functions.php`, así que todo lo que se registraba en `init`, `wp_enqueue_scripts` o en los hooks de WooCommerce y Elementor se seguirá registrando a tiempo. Cambios de momento previstos:
- La localización de `ecolitioWcApi` pasa de `wp_enqueue_scripts` 15 (dentro del enqueue) a 16 (callback propio de core).
- `ecolitio_filter_restricted_products_for_normal_users` (5) y `Taller_Role::filter_products_for_taller_role` (10) mantienen su prioridad. Sus `add_filter` se ejecutan antes, pero el orden relativo no cambia.

## 3. Storefront

- Versión en el repo: **4.6.1** (`themes/storefront/style.css`). Se añadió en `e12c243` y se tocó en `7e74830` ("fixed from production"), que solo cambió los finales de línea de SVGs.
- Comparada con `https://downloads.wordpress.org/theme/storefront.4.6.1.zip`: 168 archivos frente a 168, **0 diferencias** ignorando CRLF (1 diferencia sin ignorarlo).
- **Conclusión:** es una copia limpia. Propuesta para la Fase 1: sacarla del repo e instalarla con `wp theme install storefront --version=4.6.1` en Docker y en el despliegue. **Espero tu confirmación antes de borrarla** (regla 6).

### Plantillas de WooCommerce en el tema

Comparadas con `plugins/woocommerce` 10.1.2 (la instalación local): **212 idénticas, 14 modificadas y 2 propias.**
- Modificadas: `archive-product.php`, `cart/mini-cart.php`, `checkout/form-shipping.php`, `content-single-product.php`, `global/{breadcrumb,sidebar,wrapper-end,wrapper-start}.php`, `single-product.php`, `single-product/add-to-cart/{simple,variable,variation}.php`, `single-product/{price,title}.php`.
- Propias: `content-single-product-bateria-medida.php` y `content-single-product-bateria-sabway.php`.
- Recomendación para una fase posterior (no en la 1–3): borrar las 212 copias idénticas. Hoy no cambian nada, pero cuando WooCommerce se actualice quedarán desactualizadas. Antes hay que confirmar la versión de WooCommerce en producción.

## 4. Builds versionados

- `dist/` estuvo en Git entre el 11 y el 12 de octubre de 2025 (`7864857` → se quitó en `c4d4972`). **Hoy no hay nada de `dist/`, `vendor/` ni `node_modules/` versionado.** `.gitignore` ya ignora `dist/` y `vendor/`.
- Consecuencia: el despliegue tiene que ejecutar `npm ci && npm run build`. Si `dist/.vite/manifest.json` no existe, el tema carga `src/main.js` sin compilar, lo que rompe el sitio en silencio. El despliegue debería ejecutar también `composer install --no-dev`, aunque la clase de Vite no se use.

## 5. Seguridad

### Credenciales y secretos
- **No hay secretos reales versionados** en el árbol actual ni en el historial de ninguna rama. Busqué consumer keys de Woo, `sk_live`, tokens de GitHub, claves privadas y `DB_PASSWORD`. `.env` y `*.sql` están en `.gitignore` y nunca se commitearon.
- `docker-compose.yml`: `MYSQL_ROOT_PASSWORD: rootpassword` y `MYSQL_PASSWORD: ecolitio_pass`, del servicio `db` local, que el sitio no usa porque se conecta a staging. Riesgo bajo; en la Fase 1 pasan a `.env`.
- Los `tests/*.html` tienen valores de prueba (`ck_test_…`), no claves reales.
- **Para rotar o revisar (no se copian aquí):**
  - El `.env` local (no versionado) tiene, en un comentario, el usuario, el host y el puerto SSH del hosting. Conviene moverlo a un gestor de contraseñas.
  - Si producción define `TALLER_SABWAY_CONSUMER_KEY` y `TALLER_SABWAY_CONSUMER_SECRET` en `wp-config.php`, esas claves **se están enviando al navegador** (ver S1). Hay que rotarlas.
- Datos personales en el código: `send_sabway_order_emails` envía el aviso de admin a un **email personal fijo y mal escrito** (lleva un doble punto), y `sabway_submit_form` usa un email de relleno de `company.com` como fallback de facturación.

### Endpoints y capabilities
| Id | Hallazgo | Riesgo | Cuándo arreglar |
|---|---|---|---|
| S1 | `ecolitio_enqueue_scripts` + `generate_taller_sabway_consumer_keys` publican `consumerKey`/`consumerSecret` en `window.ecolitioWcApi` para `taller_sabway`. Sin constantes, son aleatorias y no sirven; con constantes, se filtran claves reales. | Alto si las constantes existen | PR de seguridad aparte (cambia el comportamiento) |
| S2 | `sabway_submit_form` (`nopriv`): cualquier visitante con el nonce de la página (que es público) puede crear pedidos `pending` de cualquier producto comprable. La comprobación de permisos (`read` o `taller_sabway`) no filtra nada. El front ya no lo usa. | Medio (spam de pedidos) | Proponer eliminarlo tras confirmar en los logs que no tiene uso |
| S3 | `get_battery_pricing_matrix` (`nopriv`, sin nonce) devuelve los precios de productos restringidos (`sabway`, `taller-del-patinete`, …) a cualquiera. | Medio (fuga de precios B2B) | PR de seguridad aparte |
| S4 | `Taller_Role::init` ejecuta `remove_role` + `add_role` **en cada petición** (escrituras en `wp_options`) y recorre todos los usuarios del rol para guardar claves en texto plano en `usermeta`. La inserción en `woocommerce_api_keys` nunca corre (`function_exists('WC_API')` siempre es falso). Los roles tienen `edit_shop_orders`, `publish_shop_orders` y `read_private_products`. | Medio (rendimiento, más permisos de los necesarios) | Fase posterior: crear el rol en la activación del plugin |
| S5 | `Sabway_Form_Security` y su hook están después de un `return`: nunca se ejecutan. Engañan al lector. | Bajo | Borrar más adelante, con confirmación |
| S6 | `sabway_submit_form` guarda `_sabway_*` como JSON (`wp_json_encode`), pero `send_sabway_order_emails` los lee como array. Los emails salen con "N/A" o con avisos de PHP. | Bajo (flujo antiguo) | Junto con S2 |
| — | `taller_sabway_filter_products` y `taller_sabway_get_stats` verifican nonce y capability. `load_products_page` verifica nonce y solo lee. | OK | — |

## 6. Estado de las ramas (contra `origin/develop`)

| Rama | Último commit | Commits que no están en `develop` | Commits de `develop` que le faltan | Lectura |
|---|---|---|---|---|
| `main` (origin) | 2026-04-21 | 50 | 2 | Recibió por cherry-pick o rebase los cambios de `developTemp` hasta abril. Tiene 2 commits **únicos** (`c5f0f55` imágenes y plantillas de email; `d53f2da` imágenes de conector 3). El `main` local está 98 commits por detrás de `origin/main`. |
| `develop` | 2025-12-09 | — | — | **Desactualizada**: casi un año. |
| `developTemp` | 2026-05-19 | 72 | 2 (`c9da154`, `a1b4c4b`: endpoint y dashboard de `taller-sabway`) | Es la rama de trabajo real: rol `taller_ecolife`, matriz de precios, SKU genérico y `ecos-stores-plugin`. |
| `complexUserSabway` | 2025-11-04 | **0** | 62 | Ya está integrada en `develop`. Se puede borrar (lo haces tú). |
| `sabway-form` (solo local, no está en origin) | 2025-11-06 | 2 | 58 | Refactor del `formController` (~7.000 líneas) que se abandonó y que `developTemp` ya superó. Propuesta: guardarla con un tag `archive/sabway-form` y borrarla. |

**Qué tiene producción de Ecolitio:** no se sabe. Hay commits "from server" y "fixed from production", así que antes hubo cambios hechos directo en el servidor. Por eso el plan incluye importar también el snapshot de Ecolitio y compararlo (§8, paso 0.6).

## 7. Contrato con `syncApp-ecolifecooters` y datos que no se tocan

Revisé el código de `skLuan/syncApp-ecolifecooters` (`src/sources/woo/*`, `src/core/processor.ts`, `.env.example`). **Solo apunta a `https://ecolifescooters.com`** (Elementor Pro + tema Bridge). No lee nada de Ecolitio.

### 7.1 Contrato de syncApp (aplica a Ecolife Scooters, Fase 5)
- Webhooks `order.created` y `order.updated` con firma `X-WC-Webhook-Signature`, calculada sobre el cuerpo crudo.
- Estados de pedido: `processing` y `completed` → confirmado; `cancelled` → cancelado (`SYNC_ORDER_STATUSES`). No se pueden renombrar ni sustituir por estados personalizados sin avisar.
- REST v3: `GET /orders`, `PUT /orders/{id}` (escribe la meta **`_odoo_id`**), `GET /products?sku=` y actualizaciones de stock en lote de productos y variaciones (`manage_stock`, `stock_quantity`).
- Campos que lee: `billing.email` (obligatorio), direcciones, `line_items[].sku`, `product_id`, `variation_id`, totales, `shipping_lines`, `fee_lines`, `coupon_lines`, `payment_method` (`stripe`, `viabill_official`, `ppcp-gateway`), `transaction_id` y `customer_note`.
- Meta del NIF/CIF: `_billing_nif`, `billing_nif`, `_billing_vat`, `billing_vat` (configurable con `WOO_VAT_META_KEYS`).
- **Los SKU de productos y variaciones** son la clave del stock con Odoo: no se cambian.

### 7.2 Contrato interno de Ecolitio (preventivo: no se renombra en las fases 1–3)
- **Meta de línea de pedido:** `_sabway_custom_order`, `_sabway_electrical_specs`, `_sabway_physical_dimensions` y `_sabway_specifications` (arrays), además de las meta visibles con etiqueta traducida: `Voltaje`, `Amperaje`, `Autonomía`, `Dimensiones`, `Modelo Patinete`, `Ubicación`, `Conector`, `Conector de carga` y `Cantidad de Motores`.
- **Meta de pedido** (flujo antiguo): `_sabway_electrical_specs`, `_sabway_physical_dimensions` y `_sabway_specifications` (JSON), `_sabway_order_type=battery_customization`, `_sabway_order_source=taller_sabway_form` y `_wc_order_origin=direct`.
- **Datos del carrito:** las mismas claves `_sabway_*` y `reparacion_nota`.
- **Atributos:** `voltios` y `amperios` (locales y `pa_voltios`/`pa_amperios`).
- **Formato de SKU de variación:** `{sku_padre}-{voltios}-{amperios}` en minúsculas y sin espacios (por ejemplo `eco-bame-24v-4,8ah`). El prefijo por defecto es `eco-bame`, y `eco-battery` cuando el padre no tiene SKU.
- **Tags de producto:** `sabway`, `taller-del-patinete`, `taller-ecolife`, `bateria-a-medida` y `custom-battery-system`.
- **Roles y capabilities:** `taller_sabway`, `taller_del_patinete`, `taller_ecolife`, `view_{sabway|patinete|ecolife}_products` y `access_{…}_zone`.
- **Acciones AJAX:** `load_products_page`, `taller_sabway_filter_products`, `taller_sabway_get_stats`, `sabway_submit_form`, `custom_batery_add_to_cart` y `get_battery_pricing_matrix`.
- **Nonces:** `ecolitio_sabway_form_nonce`, `ecolitio_products_nonce`, `taller_sabway_nonce`, `taller_{rol}_nonce`, `ecolitio_{rol}_form_nonce`, `log-out` y `wp_rest`.
- **Filtros públicos:** `ecolitio_restricted_product_tags`, `ecolitio_products_per_page(_override)`, `ecolitio_products_query_args` y `sabway_ajax_config`.
- **Acción de Elementor:** `reparacion_form`.
- **Handles:** `parent-style`, `ecolitio-style`, `ecolitio-main-js`, `ecolitio-main-js-fallback`, `ecolitio-main-css-N`, `ecolitio-products-ajax` y `taller-{rol}-style`/`-script`.
- **Text domain:** `ecolitio-theme` (salvo una cadena en `ecolitio`).

## 8. Plan de ejecución ajustado

Cambios respecto al brief original:
- **(a)** sincronizar ramas antes de mover nada;
- **(b)** organizar el repo para que el dev 2 pueda subir Ecolife Scooters cuanto antes;
- **(c)** importar lo que hay en los servidores como línea base y compararlo con lo que trae el dev 2;
- **(d)** la Fase 5 ya no sale de un repo con `git subtree`, porque ese repo no existe.

| Paso | Rama | Qué | Depende de |
|---|---|---|---|
| **0** | `chore/monorepo-fase-0-auditoria` | Este documento. | — |
| **0.5 Sincronizar** | `chore/monorepo-fase-0b-sincronizar-ramas` | PR de `developTemp` a `develop` (+ los 2 commits únicos de `main`, si confirmas que siguen vigentes). Desde aquí, `develop` es la base real. | Tu confirmación de qué rama refleja producción |
| **0.6 Snapshot de servidores** | `import/servidor-<tienda>-AAAAMMDD` | Descarga **solo código propio** de cada producción: tema hijo, tema padre si está modificado, plugins propios y `mu-plugins`. Nunca `uploads`, el core ni plugins de terceros: de esos solo se genera un manifiesto (`wp plugin list --format=csv`, `wp theme list`, versiones de WP, WooCommerce y PHP). Lo ejecutas tú, o yo te doy el script de `rsync` o `wp-cli` en modo **solo lectura**. Ecolitio: se compara con `develop` para detectar cambios hechos en el servidor. | 0.5 |
| **1 Reestructurar** | `chore/monorepo-fase-1-carpetas` | `git mv` a `sites/ecolitio/…`, `docker-compose` por tienda, npm workspaces, Storefront fuera (con tu OK) y **esqueleto de `sites/ecolifescooters/`** (`docker-compose`, `.env.example`, `README` con instrucciones para el dev 2). | 0.5 |
| **1.5 Ecolife: línea base** | `import/ecolifescooters-produccion` → PR a `develop` | Commit 1: snapshot del servidor de Ecolife en `sites/ecolifescooters/themes/<tema-hijo>/` y `plugins/`. Si el tema padre Bridge tiene cambios del desarrollador anterior, se compara con la release oficial de Bridge (licencia de pago: se necesita el zip) y se documentan. **No se versiona Bridge entero** salvo que esté modificado. | 1, 0.6 |
| **1.6 Ecolife: trabajo del dev 2** | `feature/ecolifescooters-dev2-<tema>` (desde 1.5) | El dev 2 copia su trabajo local **encima** del snapshot y hace commit. El diff del PR muestra exactamente qué cambia frente a producción. Revisión conjunta: lo que ya está en producción aparece sin diff, y lo que solo tiene el dev 2 queda a la vista. | 1.5 + **esperar al dev 2** |
| **2 `ecolitio-core`** | `chore/monorepo-fase-2-ecolitio-core` | Según §1 y §2. Wrappers globales, sin cambios de comportamiento. `ecos-stores-plugin` se queda aparte. | 1 (en paralelo con 1.5–1.6: carpetas distintas) |
| **3 `ecolife-shared`** | `chore/monorepo-fase-3-shared` | Solo el esqueleto y la documentación del flujo. Hoy no hay duplicado real. | 2 |
| **4 CI/CD** | `chore/monorepo-fase-4-ci-cd` | `ci.yml` y `deploy.yml`, como en el brief. Hay que tener en cuenta `npm ci && build` y `composer install` (§4) y Storefront por wp-cli. | 1 (mejor después de 1.6, para que Ecolife entre en CI) |
| **5 Ecolife: auditoría y `ecolife-core`** | `chore/monorepo-fase-5-ecolife-core` | Repite la Fase 0 sobre el tema de Ecolife, extrae la lógica a `ecolife-core` y respeta el contrato de §7.1. Propone duplicados para shared (sin moverlos). | 1.6 |
| **6 Documentación** | `chore/monorepo-fase-6-docs` | `README`, `CLAUDE.md` y `docs/CONTRIBUIR.md`, con el flujo del dev 2 incluido. | 5 |
| **Aparte** | `fix/seguridad-*` | S1, S2, S3 y S4 (cambian el comportamiento, así que no entran en las fases 1–3). | Tu prioridad |

### Para que el dev 2 pueda subir su trabajo cuanto antes
El orden crítico es **0.5 → 1 → 1.5**. Con eso las rutas de `sites/ecolifescooters/` ya son las definitivas y el dev 2 no tendrá que mover nada después. Mientras tanto:
1. Que **no haga más cambios directo en producción** y guarde copia de su carpeta local (zip).
2. Que anote qué subió a producción y cuándo, para cruzarlo con el snapshot.
3. Cuando exista la rama de 1.5, que haga `clone`, cree `feature/ecolifescooters-dev2-…`, pegue su tema y sus plugins en las rutas del snapshot y abra el PR a `develop`. A partir de ahí trabaja con el flujo `feature/*` → `develop` → `main`.

## 9. Decisiones tomadas (2026-12-04)

| # | Tema | Decisión |
|---|---|---|
| 1 | Rama de producción | **`main`**. El paso 0.5 ya está hecho (PR #8): `develop` contiene `developTemp` y `main`. El dueño del repo abre una rama para traer los cambios de producción que no están en el repo. |
| 2 | Storefront | Sale del repo. En Docker y en el despliegue: `wp theme is-installed storefront \|\| wp theme install storefront --version=4.6.1`. Se hace en la Fase 1 (Docker) y en la Fase 4 (despliegue). |
| 3 | PHP en producción | **8.4.** Será la versión de la matriz de CI (Fase 4). Docker local usa hoy `wordpress:6.8.3` y `wordpress:cli-php8.2`. En la Fase 1 se propone alinearlo a PHP 8.4 (cambia la versión local: hace falta confirmación). |
| 4 | Snapshot de servidores | Con `scripts/snapshot-servidor.sh` (§10). Si no hay SSH, se hace a mano descargando los mismos directorios. |
| 5 | Ecolife Scooters | Usa **Bridge** (ThemeForest). El paquete oficial que se recibió trae **Bridge 30.8.8.7**, un `bridge-child` 1.0.0 vacío y 10 plugins de pago (`bridge-core`, `js_composer`, `layersliderwp` 8.2.0 y los `qode-*`). **No se versiona en el repo**, porque es una licencia de pago y pesa unos 33 MB: el zip se guarda fuera del repo, en un almacenamiento privado. Uso: comparar con el Bridge del servidor (paso 1.5). Si coincide, se trata igual que Storefront (dependencia instalada, no código propio). Si está modificado, los cambios se documentan y se pasan al tema hijo. Sustituir Bridge por un tema propio ("dejarlo ir") es un proyecto aparte, posterior a la Fase 5. |
| 6 | `sabway-form` | Archivada como tag `archive/sabway-form` (en origin) y rama local borrada. |
| — | Staging | **`staging.ecolitio.com`** y **`staging.ecolifescooters.com`**. Serán los `SITE_URL` de los environments `ecolitio-staging` y `ecolifescooters-staging` (Fase 4). |

### Hallazgo nuevo: rama `feat/public-storefront-upgrade`
Hay 41 commits de ImDikky (26-nov a 4-dic-2026), hechos sobre `developTemp` y **solo en `themes/ecolitio-theme`**: unas 40.000 líneas en 65 archivos. Añade portales B2B (Sabway, Taller del Patinete, EcoLife), la tienda pública y 14 archivos nuevos en `inc/`. Lo relevante para el plan:
- **Lógica de negocio nueva en el tema:** API REST `ecolitio_tdp_*` con API keys y webhooks en `wp_options`, metabox y acciones de admin, login AJAX `nopriv` (`ecolitio_client_login`, `ecolitio_client_lost_password`), desactivación de 3 emails de WooCommerce y el **estado de pedido nuevo `wc-shipped`**. Todo esto entra en la tabla de la Fase 2 (destino: core), y `wc-shipped` pasa al contrato (§7.2).
- **Usa el bug de rutas de `Taller_Role`:** crea `css/taller-taller-*.css` y `js/taller-taller-sabway.js`, que ahora sí se encolan. En la Fase 2 **no** hay que corregir esas rutas.
- Se fusiona con `develop` **sin conflictos** (comprobado con `git merge-tree`). No contiene secretos.
- **Orden recomendado:** fusionar esta rama en `develop` (PR + revisión) **antes de la Fase 1**. Si la Fase 1 mueve `themes/ecolitio-theme` antes, quien trabaje en esa rama tendrá que rehacerla sobre las rutas nuevas.

## 10. Snapshot de servidores (paso 0.6)

`scripts/snapshot-servidor.sh` descarga por SSH, con `tar` (no hace falta `rsync` en Windows), los temas, los plugins propios indicados y los `mu-plugins`, y genera un manifiesto con las versiones de PHP, WP, plugins y temas. **No escribe en el servidor:** `tar` envía a stdout, y `wp` corre con `--skip-plugins --skip-themes` y solo comandos de lectura. Nunca descarga `uploads`, el core, `wp-config.php`, `.env`, `*.sql` ni `*.zip`.

```bash
cp scripts/snapshot.env.example scripts/snapshot.ecolifescooters.env   # rellenar (está en .gitignore)
bash scripts/snapshot-servidor.sh ecolifescooters
# → _snapshots/ecolifescooters-AAAAMMDD-HHMM/{manifest,wp-content}
```

Comparar un snapshot con el repo (ejemplo para Ecolitio):

```bash
git diff --no-index --stat -- sites/ecolitio/themes/ecolitio-theme _snapshots/ecolitio-<fecha>/wp-content/themes/ecolitio-theme
```

Para Bridge, compara con el paquete oficial descomprimido (fuera del repo), excluyendo los `.zip` de `bridge/plugins/`, que el script no descarga.

### Orden actualizado
1. **Ya hecho:** 0 (auditoría), 0.5 (sincronizar `develop`) y archivar `sabway-form`.
2. Fusionar `feat/public-storefront-upgrade` en `develop`.
3. 0.6: snapshot de Ecolitio y Ecolife con el script. Para Ecolitio, comparar con `develop` y traer al repo lo que solo esté en el servidor, en la rama del dueño del repo.
4. Fase 1 (carpetas, Storefront fuera, Docker con BD local y PHP 8.4 si se confirma, esqueleto de `sites/ecolifescooters/`).
5. 1.5 y 1.6: línea base de Ecolife desde el snapshot y, encima, el trabajo del dev 2.
6. Fases 2 → 6, como en §8.
