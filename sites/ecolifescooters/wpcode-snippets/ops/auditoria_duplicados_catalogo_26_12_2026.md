# Auditoría SEO, Duplicados y Salud del Catálogo — `ecolifescooters.com` (26/12/2026)

> **Regla de seguridad Odoo (`syncApp-ecolifecooters`):** ninguna ficha duplicada ha sido eliminada de forma automática porque los SKUs (`ECO-W...`) vinculados a pedidos históricos o al catálogo de `eco-volt.odoo.com` deben archivarse o redirigirse con `301` de forma controlada tras aprobación de gerencia/contabilidad.

---

## 1. Correcciones SEO Aplicadas en Vivo Hoy (`26/12/2026`)
- **11 URLs numéricas corregidas a slugs SEO amigables + Redirecciones 301 Permanentes** (`bridge-child/functions.php` bloque `ECOLIFE_SEO_301_REDIRECTS_START`):
  - `/producto/55876/` → `/producto/patinete-electrico-navee-gt3-max-homologado-dgt/`
  - `/producto/55862/` → `/producto/patinete-electrico-navee-st3-homologado-dgt/`
  - `/producto/55755/` → `/producto/patinete-electrico-zcougar-homologado-dgt/`
  - `/producto/55739/` → `/producto/patinete-electrico-zlion-x-max-homologado-dgt/`
  - `/producto/54050/` → `/producto/neumatico-tubeless-liso-9-5x2-6-1/`
  - `/producto/53002/` → `/producto/controladora-deslimitar-smartgyro-crossover-dual-max-lr/`
  - `/producto/52382/` → `/producto/una-cierre-reforzada-acero-inox-304-xiaomi-m365-pro/`
  - `/producto/52238/` → `/producto/pastilla-freno-resina-disco-hidraulico-1048/`
  - `/producto/52050/` → `/producto/vinilo-suspension-monorim-redbull-azul/`
  - `/producto/51711/` → `/producto/timbre-patinete-electrico-xiaomi/`
  - `/producto/51690/` → `/producto/suspension-trasera-monorim-xiaomi/`
- **52 patinetes eléctricos publicados** que tenían `short_description` vacía (incluyendo el flagship de Navidad *Rovoron S7 Carbon Edition* `#55806`) enriquecidos con extractos SEO fieles a su propia ficha técnica oficial.
- **2 productos limpiados de la categoría residual `sin-categorizar` (`#23`):** `#52953` (*Dualtron Victor Luxury Plus*) y `#54233` (*Rueda Maciza Mixta 9X2,25-6,1*).
- **Imágenes destacadas:** `586 / 586` productos publicados tienen imagen destacada (0 productos sin foto).

---

## 2. Auditoría de 9 Pares de Patinetes Duplicados (Acción Recomendada Segura para Odoo)

Se detectaron **9 pares reales de patinetes duplicados** (en la mayoría convive una ficha antigua de 2024 sin oferta frente a una ficha nueva importada en 2026 con distinto precio, generando canibalización SEO y confusión al comprador). *(Nota: `Navee N65i` `#55871` y `Navee N65i 2` `#55849` son generaciones distintas y no se incluyen como duplicado).*

| # | Modelo | Ficha Antigua (2024) | Ficha Nueva (2026) | Diferencia de PVP | Recomendación Segura (Odoo + SEO) |
| :--- | :--- | :--- | :--- | :---: | :--- |
| **1** | **ZCougar DUO DGT** | `#52458` (`ECO-W52458`) · `1.299,99 €` · 0 ventas | `#55838` (`ECO-W55838`) · `789,99 €` · 0 ventas | **510,00 €** | Pasar `#52458` a `draft` + `301` hacia `#55838` |
| **2** | **ZCougar PLUS DGT** | `#52464` (`ECO-W52464`) · `999,99 €` · 0 ventas | `#55834` (`ECO-W55834`) · `689,99 €` · 0 ventas | **310,00 €** | Pasar `#52464` a `draft` + `301` hacia `#55834` |
| **3** | **Zwheel Zwolf** | `#54589` (`ECO-W54589`, *composite*) · `569,99 €` · 0 ventas | `#55828` (`ECO-W55828`, *simple*) · `569,99 €` · 0 ventas | 0,00 € | Pasar `#54589` a `draft` + `301` hacia `#55828` |
| **4** | **ZFox Max Urban Dark** | `#52434` (`ECO-W52434`) · `549,99 €` · 0 ventas | `#55810` (`ECO-W55810`) · `539,99 €` · 0 ventas | 10,00 € | Pasar `#52434` a `draft` + `301` hacia `#55810` |
| **5** | **ZRino DUO DGT** | `#52422` (`ECO-W52422`) · `829,99 €` · 0 ventas | `#55772` (`ECO-W55772`) · `649,99 €` · 0 ventas | **180,00 €** | Pasar `#52422` a `draft` + `301` hacia `#55772` |
| **6** | **ZRino SE DGT** | `#52416` (`ECO-W52416`) · `629,99 €` · 0 ventas | `#55770` (`ECO-W55770`) · `449,99 €` · 0 ventas | **180,00 €** | Pasar `#52416` a `draft` + `301` hacia `#55770` |
| **7** | **ZFox Plus DGT** | `#52911` (`ECO-W52911`) · `399,00 €` · 0 ventas | `#55765` (`ECO-W55765`) · `389,99 €` · **1 venta** | 9,01 € | Conservar `#55765` (tiene ventas/Odoo); ocultar `#52911` + `301` |
| **8** | **Dualtron Victor Luxury 60V 30Ah** | `#52959` (`ECO-W52959`) · `2.299,00 €` · **1 venta** | `#55695` (`ECO-W55695`) · `2.289,00 €` · 0 ventas | 10,00 € | Conservar `#52959` (tiene venta y SKU Odoo activo) y ocultar `#55695` + `301` *(o unificar tras confirmar tarifa 1.710 €)* |
| **9** | **Dualtron Victor Luxury Plus 60V** | `#52953` (`ECO-W52953`) · `2.399 € / 2.599 €` · **1 venta** | `#55687` (`ECO-W55687`) · `2.188,99 € / 2.289 €` · 0 ventas | **210,01 €** | Confirmar precio vigente con gerencia; conservar el SKU con histórico en Odoo y ocultar el duplicado + `301` |

### Notas sobre productos internos en `sin-categorizar`
- `#53063` (**Matrícula DGT**, `19,99 €`, exenta de IVA — `ADR-0019`): se mantiene intencionadamente fuera de categorías públicas principales porque actúa como complemento del personalizador.
- `#56181` (**Kit Conversión Electrónica JP Ecoxtrem Armored 60V**, `289,00 €`): candidato a moverse a `espacio-de-modificacion` si se desea mostrar en Zona Racing.

---
*Respaldo completo anterior a cambios SEO guardado en `backup_seo_catalogo_26_12_2026.json`.*
