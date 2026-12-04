# Cómo funciona el monorepo (guía para devs nuevos)

> Lectura de 15 minutos. Para arrancar ya: [`README.md`](../README.md). Para agentes de IA:
> [`AGENTS.md`](../AGENTS.md). Por qué se decidió cada cosa: [`AUDITORIA-MONOREPO.md`](AUDITORIA-MONOREPO.md).
> Qué se ha hecho sesión a sesión: [`Journal.md`](../Journal.md).

## 1. La idea en una frase

Un solo repo guarda **solo el código que escribimos nosotros** para dos tiendas WooCommerce que no
comparten nada en producción. Todo lo demás (WordPress, temas padre, plugins de terceros, la base de
datos, las imágenes) se **instala o se copia** en local, pero no se versiona.

```
                ┌──────────────────────────── repo (git) ─────────────────────────────┐
                │ sites/ecolitio/themes/ecolitio-theme      sites/ecolifescooters/... │
                │ sites/ecolitio/plugins/ecos-stores-plugin docker/mu-plugins/...     │
                └──────────────┬────────────────────────────────────┬────────────────┘
                     bind mount│(editas aquí, se ve al recargar)    │
┌─ staging (Hostinger) ─┐      ▼                                    ▼
│ BD de staging         │  ┌─ Docker: ecolitio-local ─┐   ┌─ Docker: ecolifescooters-local ─┐
│ (solo lectura)  ──────┼─▶│ wordpress :8080 + db     │   │ wordpress :8081 + db            │
└───────────────────────┘  │ + wpcli                  │   │ + wpcli                         │
   npm run <tienda>:db:pull│ datos en .local/ (no git)│   │ Bridge desde .local/zips/       │
                           └──────────────────────────┘   └─────────────────────────────────┘
┌─ producción ──────────┐
│ código del servidor   │── npm run snapshot:<tienda> ──▶ _snapshots/ (no git) ── se compara con el repo
└───────────────────────┘
```

## 2. Las dos tiendas

| | Ecolitio | Ecolife Scooters |
|---|---|---|
| Negocio | B2B: fabrica baterías a medida para talleres de patinetes (y tienda pública) | B2C: venta de patinetes |
| Tema propio | `ecolitio-theme` (PHP + Vite/Tailwind) | `bridge-child` |
| Tema padre | Storefront 4.6.1, lo instala wp-cli | Bridge 30.8.8.7 (de pago), desde un zip privado |
| Plugins propios | `ecos-stores-plugin` | ninguno todavía (`ecolife-core` en la Fase 5) |
| Integraciones | Talleres B2B: Sabway, Taller del Patinete (API REST), Taller Ecolife | Odoo vía `syncApp-ecolifecooters` (repo aparte) |
| Puerto local | 8080 | 8081 |

Pueden correr a la vez. No compartas código entre ellas salvo que las dos lo usen idéntico (ese es el
criterio de la futura carpeta `ecolife-shared`, Fase 3).

### Glosario rápido de Ecolitio

- **Talleres / roles `taller_*`:** cuentas B2B. Cada taller tiene un rol de WordPress, un tag de producto
  que limita lo que ve y su propio formulario de batería y portal en "Mi cuenta":
  `taller_sabway` (Sabway), `taller_del_patinete` (Taller del Patinete, "TDP") y `taller_ecolife`
  (la cuenta B2B de Ecolife **dentro** de Ecolitio; no confundir con la tienda Ecolife Scooters).
- **Batería a medida:** producto variable configurado por un formulario multipaso (voltaje, amperaje,
  autonomía, dimensiones, conector, motores…). Precio y variación salen de una matriz de SKUs
  `{sku_padre}-{voltios}-{amperios}`.
- **Tienda pública:** catálogo para clientes finales (`inc/public-*.php`), separado de los portales B2B.

## 3. Qué hay en cada carpeta

| Ruta | Qué es | Notas |
|---|---|---|
| `sites/<tienda>/themes/`, `plugins/` | Código propio que se monta en el contenedor | Lo único que editas |
| `sites/<tienda>/docker-compose.yml` | Entorno local de la tienda | Se usa siempre vía `npm run <tienda>:*` |
| `sites/<tienda>/.env.example` | Plantilla de `<tienda>.env` | El `.env` real va en la **raíz** y está ignorado |
| `sites/<tienda>/.local/` | BD importada, uploads, logs, zips premium | Ignorado: tiene datos de clientes |
| `docker/mu-plugins/eco-local-safety.php` | Bloquea emails y HTTP salientes en local | Nunca se despliega |
| `scripts/` | `local-db.sh`, `snapshot-servidor.sh`, `bash.mjs` | Todo lo que toca servidores es solo lectura |
| `docs/` | Auditoría, decisiones, esta guía | |
| `plans/`, `.kilo/plans/` | Planes históricos de features | Referencia; no reflejan necesariamente el código actual |
| `_snapshots/` | Copias del código de producción | Ignorado |
| `/themes`, `/plugins`, `/uploads`, `/logs` (raíz) | Restos de la estructura anterior a `sites/` | Ignorados; no los uses |

### Dentro de `ecolitio-theme`

- `functions.php` carga todo lo de `inc/` con `require_once` y registra assets, shortcodes y hooks.
- `inc/`: lógica de negocio (roles, AJAX, helpers de variaciones, portales B2B, tienda pública, API REST
  `ecolitio_tdp_*`). En la **Fase 2** casi toda pasará a un plugin `ecolitio-core`; hasta entonces vive aquí.
  El inventario función a función está en la auditoría §1.
- `templates/`: vistas (formularios de batería por taller, grid de productos…).
- `woocommerce/`: overrides de plantillas. Solo 14 están modificadas de verdad y 2 son propias; el resto
  son copias de Woo 10.1.2 (pendiente de limpiar, con confirmación).
- `src/main.js` + `styles/tailwind.css` → Vite → `dist/` con `manifest.json`. `functions.php` lee el manifest.
- `vendor/` (Composer, `idleberg/wordpress-vite-assets`) se instala con `composer install`; está ignorado.
- `docs/`: documentación funcional del tema (formulario Sabway, roles de taller, arquitectura de la tienda pública…).
- `tests/`: páginas HTML de prueba manual con valores ficticios.

## 4. Puesta en marcha

Requisitos: Docker Desktop, Node 20+, Git for Windows (Git Bash). Pide al dueño del repo acceso de solo
lectura a la BD de staging y que tu IP esté autorizada en Hostinger (hPanel → MySQL remoto).

```bash
git clone <repo> && cd <repo>
npm install                                     # instala los workspaces (ecolitio-theme)
cp sites/ecolitio/.env.example ecolitio.env     # rellena STAGING_DB_*
npm run ecolitio:db:pull                        # dump de staging → BD local → URLs → temas/plugins
npm run ecolitio:build                          # assets del tema (sin esto el front se rompe)
# abre http://localhost:8080
```

Para Ecolife Scooters sigue [`sites/ecolifescooters/README.md`](../sites/ecolifescooters/README.md)
(necesitas además los zips de Bridge y sus plugins en `sites/ecolifescooters/.local/zips/`).

Qué hace `db:pull` por dentro (`scripts/local-db.sh`): dump con `--single-transaction --skip-lock-tables`
→ `.local/db/staging-<fecha>.sql`; recrea la BD local; detecta el prefijo de tablas y lo guarda en el
`.env`; `search-replace` de la URL de staging a `LOCAL_URL` (también la versión con barras escapadas de
Elementor); instala Storefront, los zips premium y los plugins de wordpress.org con la versión del
último snapshot de producción (salta caché, hosting y plugins de seguridad de login).

## 5. Flujo de trabajo con Git

```
feat/<tienda>-<tema> ──PR──▶ develop ──PR──▶ main  (= producción)
```

- Crea la rama desde `develop` actualizado. Un PR por cambio, contra `develop`.
- Commits en español con Conventional Commits y la tienda como scope: `feat(ecolitio): …`.
- Si tu PR depende de otro que aún no se fusionó, ramifica desde esa rama y dilo en la descripción.
- **Cambios hechos en el servidor** (pasó en el pasado): no se editan en producción. Si ya ocurrió, se
  traen con un snapshot en una rama `import/servidor-<tienda>-AAAAMMDD` y un PR que solo contiene eso.

## 6. Tareas comunes

**Cambiar algo del tema de Ecolitio**
1. Rama `feat/ecolitio-<tema>` desde `develop`.
2. `npm run ecolitio:start` y `npm run ecolitio:watch`.
3. Edita en `sites/ecolitio/themes/ecolitio-theme/`. PHP se ve al recargar; JS/CSS cuando Vite recompila.
4. Revisa `sites/ecolitio/.local/logs/debug.log` (`npm run ecolitio:logs`).
5. Antes del PR: comprueba que no rompes un contrato ([`AGENTS.md`](../AGENTS.md) §5).

**Usar wp-cli**: `npm run ecolitio:wp -- user list --role=taller_sabway` (lo que va tras `--` es el comando `wp`).

**Refrescar la BD local**: `npm run ecolitio:db:pull` (nuevo dump) o `npm run ecolitio:db:reset`
(reimporta el último dump sin tocar staging).

**Probar una integración que necesita salir a internet**: añade en tu `<tienda>.env`
`WORDPRESS_CONFIG_EXTRA_ADDITIONAL=define('ECO_LOCAL_HTTP_ALLOW', 'api.ejemplo.com');` y reinicia.
Hazlo solo con sandbox o entornos de prueba: la BD tiene clientes reales.

**Comparar producción con el repo**
```bash
cp scripts/snapshot.env.example scripts/snapshot.ecolitio.env   # SSH_HOST, SSH_USER, REMOTE_WP_PATH…
npm run snapshot:ecolitio                                       # → _snapshots/ecolitio-<fecha>/
git diff --no-index --stat -- sites/ecolitio/themes/ecolitio-theme _snapshots/ecolitio-<fecha>/wp-content/themes/ecolitio-theme
```

**Añadir un plugin propio**: carpeta en `sites/<tienda>/plugins/<nombre>/`, más una línea de volumen en
`sites/<tienda>/docker-compose.yml` (las dos `x-wp-volumes` se comparten entre `wordpress` y `wpcli`).

## 7. Plan por fases (dónde estamos)

El monorepo se está construyendo por fases pequeñas, cada una en su PR y sin cambiar comportamiento:
0 auditoría → 0.5 sincronizar ramas → 0.6 snapshot de servidores → **1 reestructurar a `sites/`** →
1.5/1.6 línea base de Ecolife y trabajo de su dev → 2 `ecolitio-core` → 3 `ecolife-shared` → 4 CI/CD →
5 `ecolife-core` → 6 documentación final. Estado actualizado: [`AGENTS.md`](../AGENTS.md) §7 y
[`Journal.md`](../Journal.md). Detalle y dependencias: auditoría §8 y §10.

Los problemas de seguridad detectados (claves de Woo expuestas al navegador, endpoints `nopriv` sin
control, etc.) están en la auditoría §5 y se arreglan en PRs `fix/seguridad-*` aparte.

## 8. Problemas frecuentes

| Síntoma | Causa | Solución |
|---|---|---|
| El front sale sin estilos o con errores de módulos JS | No hay `dist/` | `npm run ecolitio:build` |
| `Access denied (1045)` o timeout en `db:pull` | Tu IP no está autorizada en Hostinger | hPanel → Bases de datos → MySQL remoto |
| Un `.sh` falla con `$'\r': command not found` | Finales CRLF | `.gitattributes` fuerza LF; vuelve a hacer checkout del archivo |
| `npm run …:db:pull` usa el bash de WSL | `bash.exe` de System32 va primero en el PATH | Ya lo resuelve `scripts/bash.mjs`; si no encuentra Git Bash, define `GIT_BASH` |
| Rutas raras tipo `C:/Program Files/Git/var/...` en comandos | Conversión de rutas de Git Bash | `MSYS_NO_PATHCONV=1` |
| No llegan correos ni webhooks en local | Es intencionado (`eco-local-safety.php`) | Mira `debug.log`: cada envío bloqueado queda registrado |
| Faltan plugins tras `db:pull` | Son premium o no están en wordpress.org | Pon sus `.zip` en `sites/<tienda>/.local/zips/plugins/` y ejecuta `npm run <tienda>:db:reset` |
