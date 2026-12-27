# Snippets WPCode y Operativa Campaña Navidad y Reyes (`ecolifescooters.com`)

Respaldo versionado de los módulos desplegados en producción entre el **22/12/2026** y el **23/12/2026**, fuera de `themes/bridge-child/` para mantener el tema hijo 100 % fiel al servidor y evitar doble carga en WordPress.

| Archivo | ID WPCode / Woo | Función | Vigencia / Cierre |
|---|---|---|---|
| `57564_cupon_qr_ecolife15.php` | WPCode `#57564` · Cupón `#57563` | Auto-aplicación `?cupon=ECOLIFE15` (-15 € fijos en patinetes) y blindaje anti-abuso SHA-256 sin PII (1 uso/persona). | Permanente (sin caducidad). |
| `57565_ambientacion_navidena_ecolife.php` | WPCode `#57565` | Ambientación Navideña Integral V5 (100 % SVG artesanal, gorro calibrado sobre logo ES, física pendular en esferas 3D y desprendimiento sutil de nieve en botones). | **Hasta el 6 de enero** (auto-apagado `2027-01-07 00:00 CET` PHP + JS). |
| `57566_fix_sticky_galeria_producto.php` | WPCode `#57566` | Sustitución permanente del sticky defectuoso de Elementor por CSS `position: sticky` nativo a 60 fps en fichas de producto (`>= 769 px`). | Permanente. |
| `ops/backup_precios_navidad_23_12_2026.json` | WooCommerce REST | Respaldo íntegro de precios regulares/oferta previos al 23/12/2026 (6 patinetes y 19 variaciones). | Referencia post-Reyes. |
| `ops/post_reyes_audit_restore.py` | CLI Auditoría | Auditoría `--dry-run` (sin PII y sin credenciales en código) de campaña, cupón `ECOLIFE15`, reglas Odoo `#393–#398` y restauración opcional post-Reyes. | Uso operativo. |

## Escaparate en `bridge-child/functions.php`
- Bloque `ECOLIFE_SEMANA_XTREME_STAGE_START` actualizado a **«DESCUENTO DE NAVIDAD Y REYES»** con los 6 patinetes rebajados y cierre automático coordinado el **7 de enero a las 00:00 CET** (PHP + salvaguarda JS anti-caché LiteSpeed).
- Contrato con `syncApp-ecolifecooters` (`order.created`/`order.updated`, `_odoo_id`, SKUs y metas NIF/IVA) intacto.
