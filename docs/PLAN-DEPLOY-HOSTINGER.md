# Plan: deploy por tienda a Hostinger (monorepo)

> Estado: **plan, nada desplegado.** Fecha: 2026-12-04.
> Base: este plan describe la estructura de `develop` (`sites/<tienda>/…`, PR #12). La rama
> `claude/hostinger-deploy-per-store-3c53a3` sale de `main` (estructura plana antigua), así que
> hay que rebasarla sobre `develop` antes de añadir workflows o scripts.
> Fuentes: `docs/AUDITORIA-MONOREPO.md` (§4, §9, §10), `sites/ecolifescooters/README.md`,
> `scripts/snapshot-servidor.sh`, `scripts/snapshot.<tienda>.env`.

## 1. Qué se despliega y dónde

Dos sitios WordPress/WooCommerce en **una sola cuenta de Hostinger** (`u360341913`, SSH `147.93.88.116:65002`),
cada uno en su carpeta bajo `/home/u360341913/domains/`:

| Tienda | Carpeta en el monorepo | Raíz WordPress en el servidor | Staging | Código propio |
|---|---|---|---|---|
| **Ecolitio** (B2B) | `sites/ecolitio/` | `/home/u360341913/domains/ecolitio.com/public_html` | `staging.ecolitio.com` | tema `ecolitio-theme` (hijo de Storefront 4.6.1) + plugin `ecos-stores-plugin` |
| **Ecolife Scooters** (B2C) | `sites/ecolifescooters/` | `/home/u360341913/domains/ecolifescooters.com/public_html` | `staging.ecolifescooters.com` | tema hijo `bridge-child` (Bridge 30.8.8.7 premium como padre) + plugins propios (`ecolife-core` llega en la Fase 5) |

PHP en producción: **8.4**. Fuera del repo y **no se despliegan**: Storefront, Bridge y sus plugins premium, plugins de
wordpress.org, `uploads/`, `wp-config.php`, la BD.

## 2. Decisión clave: no usar el deploy "estático" ni "Git auto-deploy" de Hostinger

La skill de Hostinger ofrece `hosting_deploy-static-website` y la integración Git
(`hosting_git_update-auto-deployment-settings`). **Ninguna sirve aquí**: ambas **reemplazan el contenido del sitio**
(el document root) con lo que subes, y el document root es la instalación de WordPress entera (core, `wp-config.php`,
`uploads/`). Subir una carpeta del monorepo ahí borraría la tienda.

Lo que sí encaja con WordPress es desplegar **solo `wp-content/themes/<tema>` y `wp-content/plugins/<plugin>`**:

| Opción | Cómo | Pros | Contras |
|---|---|---|---|
| **A. GitHub Actions + SSH (recomendada)** | `tar`/`rsync` por SSH (puerto 65002) solo a `wp-content/themes/…` y `plugins/…` de cada tienda | Mismo canal que ya usa `snapshot-servidor.sh`; un workflow por tienda con `paths:` filter; build en CI; encaja con la Fase 4 del plan de auditoría | Hay que guardar la clave SSH como secret |
| B. Operaciones WordPress del conector de Hostinger | `hosting_deploy-wordpress-theme` / `hosting_deploy-wordpress-plugin` (o `wordpress_themes_deploy` tras subir por TUS) | Sin SSH; instala en la carpeta correcta | Solo desde la máquina local o el conector; difícil de automatizar en CI; no da control fino de qué se borra |
| C. Git auto-deploy de Hostinger | — | — | **Descartada** (sobrescribe el document root) |

→ Usar **A** para el flujo normal y **B** como plan de contingencia manual.

## 3. Flujo por tienda (un workflow independiente cada una)

Dos workflows, `deploy-ecolitio.yml` y `deploy-ecolifescooters.yml`, cada uno con:

- `on.push.branches`: `develop` → **staging**; `main` → **producción** (producción con aprobación manual vía *environment protection*).
- `on.push.paths`: solo `sites/<tienda>/**` (+ `docker/**` si algún día se despliegan mu-plugins). Un cambio en Ecolitio no toca Ecolife y viceversa.
- `workflow_dispatch` con selector `staging | production` para re-desplegar a mano.
- `concurrency: deploy-<tienda>-<entorno>` para que no se pisen dos despliegues.
- GitHub **Environments**: `ecolitio-staging`, `ecolitio-production`, `ecolifescooters-staging`, `ecolifescooters-production`
  (ya previstos en el plan de auditoría), cada uno con sus secrets/vars:
  `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_PRIVATE_KEY`, `REMOTE_WP_PATH` (staging y producción son rutas distintas).

Pasos del job:

1. `checkout`.
2. **Build** (solo si la tienda lo necesita):
   - Ecolitio: `npm ci && npm run build -w ecolitio-theme` y `composer install --no-dev` en el tema.
     **Crítico:** `dist/` está en `.gitignore`; sin `dist/.vite/manifest.json` el tema carga `src/main.js` sin compilar y rompe el sitio en silencio (auditoría §4).
   - Ecolife Scooters: sin build por ahora (revisar si `bridge-child` lo necesita tras la Fase 5).
3. **Verificar** el artefacto: que exista `dist/.vite/manifest.json` (Ecolitio); `php -l` sobre los PHP propios.
4. **Subir** solo código propio, excluyendo `node_modules/`, `src/` fuente si no se necesita en servidor, `tests/`, `docs/`, `.git*`, `*.zip`, `*.sql`, `.env*`:
   - Ecolitio → `wp-content/themes/ecolitio-theme/` y `wp-content/plugins/ecos-stores-plugin/`.
   - Ecolife → `wp-content/themes/bridge-child/` y `wp-content/plugins/<propios>/`.
   - Subir a una carpeta temporal y **renombrar** (swap casi atómico) en vez de borrar-y-copiar, para no dejar el sitio a medias.
5. **Dependencias de terceros** (idempotente, solo si faltan; requiere WP-CLI en el servidor):
   `wp theme is-installed storefront || wp theme install storefront --version=4.6.1` (solo Ecolitio).
   Bridge y plugins premium: se instalan una vez a mano desde sus zips; el deploy **nunca** los toca.
6. **Post-deploy**: `wp cache flush`, purgar LiteSpeed si está activo; no se ejecuta `wp search-replace` ni nada que toque la BD.
7. **Smoke test**: `curl -s -o /dev/null -w "%{http_code}"` a la home y a `/tienda/` (o equivalente) y comprobar texto real del sitio, no solo 200
   (un 200 puede ser la página por defecto).

## 4. Orden de ejecución propuesto

| # | Paso | Dónde | Notas |
|---|---|---|---|
| 0 | Rebasar esta rama sobre `develop` | git | Sin esto no existen `sites/…`. |
| 1 | **Autenticar el conector de Hostinger** (`/mcp` → `plugin:hostinger:hostinger`) | tú | Hoy no está autenticado; con él se confirma plan, dominios, subdominios de staging, versión de PHP y SSL antes de desplegar (`hosting_websites_list`). |
| 2 | Confirmar que existen los 4 sitios (2 prod + 2 staging) y sus rutas reales | Hostinger / SSH | Las rutas de staging **no están en el repo**: salen de `staging.*` en hPanel. |
| 3 | Crear clave SSH dedicada de despliegue (solo para esa cuenta) y dar de alta secrets por Environment | tú | No reutilizar la contraseña SSH personal. |
| 4 | Snapshot previo de cada servidor (`npm run snapshot:ecolitio`, `snapshot:ecolifescooters`) | local | Ya hecho el 2026-12-04 (`_snapshots/`); repetir justo antes del primer deploy real. Sirve de rollback de código. |
| 5 | **Primer deploy a staging de Ecolitio** (manual con `workflow_dispatch`) | CI | Es el de menor riesgo y con build conocido. |
| 6 | Revisar staging: login B2B, formulario de batería, carrito, roles `taller_*` | tú | Contratos de §7.2 de la auditoría: no se rompen. |
| 7 | Primer deploy a staging de Ecolife Scooters | CI | Depende de que la línea base (paso 1.5) y el trabajo del dev 2 (1.6) estén en `develop`. |
| 8 | Producción de cada tienda, con aprobación manual | CI | Una tienda a la vez. Ecolife respeta el contrato con syncApp/Odoo (§7.1). |

## 5. Riesgos y reglas

- **Producción puede tener cambios que no están en el repo** (hubo commits "from server"). Antes del primer deploy a producción, diff del snapshot contra `develop`
  (`git diff --no-index --stat …`, auditoría §10). Si hay diferencias, se traen al repo primero; si no, el deploy las sobrescribe.
- **Nunca** desplegar `uploads/`, `wp-config.php`, `.env`, dumps ni zips. El `--delete` de rsync **solo** dentro de la carpeta del tema/plugin propio.
- **Rollback:** conservar la carpeta anterior como `<tema>.prev` y dejar un workflow `rollback` (renombrar) además de poder re-desplegar el commit anterior.
- **Staging con datos reales:** el `eco-local-safety.php` (bloqueo de emails/HTTP salientes) es de Docker local; en `staging.*` hay que comprobar que no se envían correos ni webhooks a Odoo.
- **Seguridad pendiente** (S1–S4 en la auditoría) es independiente del deploy, pero S1 (claves en `window.ecolitioWcApi`) conviene resolverla antes de publicar a producción.
- `src/main.js` tiene `baseUrl` fijo a `https://ecolitio.com/…`: en staging cargará recursos de producción (auditoría §1.3).
- Bridge/plugins premium en Ecolife: si Bridge del servidor está modificado, comparar con el zip oficial **antes** de que ningún deploy toque `themes/`.

## 6. Preguntas abiertas (necesito tu respuesta)

1. ¿Los entornos de staging son **subdominios dentro de la misma cuenta** (`domains/staging.ecolitio.com/public_html`) o sitios aparte? ¿Cuál es la ruta real?
2. ¿Tienes SSH con clave en Hostinger o solo contraseña? (afecta al paso 3).
3. ¿Quieres **staging automático en cada push a `develop`** y producción solo manual, o todo manual al principio?
4. ¿WP-CLI está disponible en ambos servidores (el script de snapshot ya lo usa, así que probablemente sí)?
5. ¿Autorizas autenticar el conector de Hostinger para verificar plan, SSL y subdominios antes de tocar nada?
