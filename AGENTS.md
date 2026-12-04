# AGENTS.md — Contexto para agentes de IA

> Punto de entrada para **cualquier** IA que trabaje en este repo (Claude Code, Codex, Cursor, Kilo Code,
> Kimi, Copilot, Gemini…). Es autocontenido: si usas una IA de chat que no lee el repo (Kimi Chat,
> ChatGPT web…), **pega este archivo completo** y después las últimas entradas de `Journal.md`.
>
> Guía larga para personas: [`docs/MONOREPO.md`](docs/MONOREPO.md). Historial y lecciones: [`Journal.md`](Journal.md).

## 1. Qué es esto

Monorepo con el **código propio** de dos tiendas WooCommerce **independientes** (BD, servidor y dominio distintos):

| Tienda | Tipo | Tema propio | Tema padre (no se versiona) | Carpeta | Local |
|---|---|---|---|---|---|
| **Ecolitio** (ecolitio.com) | B2B: baterías a medida para talleres | `ecolitio-theme` | Storefront 4.6.1 (wp.org) | `sites/ecolitio/` | http://localhost:8080 |
| **Ecolife Scooters** (ecolifescooters.com) | B2C: patinetes | `bridge-child` | Bridge 30.8.8.7 (ThemeForest, de pago) | `sites/ecolifescooters/` | http://localhost:8081 |

Stack: WordPress + WooCommerce, PHP 8.4 (producción), MariaDB 11.8, Docker Compose, Vite 7 + Tailwind 4
(solo en `ecolitio-theme`), npm workspaces. Hosting: Hostinger. Staging: `staging.ecolitio.com` y
`staging.ecolifescooters.com`.

## 2. Mapa del repo

```
sites/
  ecolitio/
    themes/ecolitio-theme/   ← casi todo el código de Ecolitio (PHP + Vite)
      functions.php          bootstrap: hace require de inc/*
      inc/                   lógica: roles taller_*, AJAX, portales B2B, tienda pública, API REST TDP
      templates/             vistas (formularios de batería por rol)
      woocommerce/           228 overrides de plantillas Woo (212 son copias idénticas de Woo 10.1.2)
      src/  styles/          JS y Tailwind → Vite compila a dist/ (ignorado por git)
      docs/                  docs funcionales del tema (formulario Sabway, roles, storefront público…)
    plugins/ecos-stores-plugin/   impuestos solo para el rol taller_sabway
    docker-compose.yml  .env.example
  ecolifescooters/
    themes/bridge-child/     tema hijo (llega con la línea base de producción, paso 1.5)
    plugins/                 plugins propios (ninguno todavía; ecolife-core en la Fase 5)
    docker-compose.yml  .env.example  README.md   ← guía del dev de Ecolife
docker/mu-plugins/eco-local-safety.php   SOLO local: bloquea emails y HTTP salientes
scripts/
  bash.mjs                 lanza los .sh con Git Bash en Windows (no con el bash de WSL)
  local-db.sh              dump de staging (solo lectura) → BD local de Docker
  snapshot-servidor.sh     copia de solo lectura del código de producción → _snapshots/
docs/AUDITORIA-MONOREPO.md auditoría, contratos que no se rompen, plan por fases y decisiones
plans/  .kilo/plans/       planes históricos de features del formulario de baterías (referencia)
package.json               scripts `npm run <tienda>:*` y workspaces
```

**No está en el repo** (y no se debe añadir): temas padre, plugins de terceros o de pago, core de WP,
`uploads/`, `*.env`, dumps `*.sql`, `*.zip`, `dist/`, `vendor/`, `node_modules/`,
`sites/*/.local/` (BD, uploads, logs, zips premium) y `_snapshots/`. Las carpetas raíz `/themes`,
`/plugins`, `/uploads` y `/logs` son restos de la estructura anterior y están ignoradas.

## 3. Cómo funciona en local (resumen)

1. Cada tienda tiene su `docker-compose.yml` con `db` (MariaDB local), `wordpress` (Apache, PHP 8.4) y `wpcli` (perfil `cli`).
2. El código del repo se **monta** en el contenedor (bind mount). Editas en `sites/…` y se ve al recargar.
3. La BD local es una **copia de staging** hecha con `npm run <tienda>:db:pull` (dump de solo lectura,
   search-replace de URLs, instala temas/plugins faltantes). Contiene datos reales: no se comparte.
4. `eco-local-safety.php` bloquea `wp_mail` y todo HTTP saliente salvo wordpress.org/localhost, para que
   no salgan correos a clientes ni webhooks a Odoo/partners. Excepciones: `ECO_LOCAL_HTTP_ALLOW`.
5. Variables en `<tienda>.env` **en la raíz** (copia de `sites/<tienda>/.env.example`).

```bash
npm install
npm run ecolitio:db:pull          # primera vez (y para refrescar la BD)
npm run ecolitio:watch            # Vite en modo watch (assets del tema)
npm run ecolitio:wp -- plugin list
npm run ecolitio:logs             # debug.log → sites/ecolitio/.local/logs/
```

Si falta `dist/.vite/manifest.json`, el tema carga `src/main.js` sin compilar y el sitio se rompe
en silencio: **ejecuta `npm run ecolitio:build`** antes de probar en el navegador.

## 4. Reglas duras para agentes

1. **Nunca** escribas en producción ni en staging. Los scripts contra servidores son de solo lectura
   (dump con `--single-transaction`, snapshot con `tar` a stdout). No añadas ninguno que escriba.
2. **No subas secretos** ni datos de clientes: `*.env`, dumps, `uploads`, contenido de `.local/` y `_snapshots/`.
   No pegues valores de `.env` en commits, PRs, issues ni chats externos.
3. **No renombres nada que sea contrato** (ver §5). Si un cambio lo exige, para y pregunta.
4. **Refactors sin cambio de comportamiento.** El plan por fases mueve código sin "arreglarlo". Los bugs
   conocidos (S1–S6 de la auditoría, rutas `css/taller-taller-*.css`, código tras `return`) se arreglan
   en PRs `fix/seguridad-*` aparte y con confirmación del dueño del repo.
5. **No borres** temas, plantillas ni ramas sin confirmación (p. ej. las 212 plantillas Woo duplicadas).
6. Las dos tiendas son independientes: no muevas código a un "shared" salvo que las dos lo usen de forma
   idéntica (Fase 3).
7. Al terminar una sesión, **añade una entrada a `Journal.md`** (ver §8).

## 5. Contratos que no se rompen

Detalle completo: `docs/AUDITORIA-MONOREPO.md` §7.

- **Ecolife ↔ Odoo (`syncApp-ecolifecooters`, repo aparte):** webhooks Woo `order.created`/`order.updated`
  con firma; estados `processing`, `completed`, `cancelled`; meta `_odoo_id`; **SKUs** de productos y
  variaciones (clave de stock); metas NIF/IVA `_billing_nif`, `billing_nif`, `_billing_vat`, `billing_vat`;
  REST v3 de pedidos y productos. syncApp solo apunta a Ecolife, no a Ecolitio.
- **Ecolitio (interno):** roles `taller_sabway`, `taller_del_patinete`, `taller_ecolife` y sus capabilities;
  tags `sabway`, `taller-del-patinete`, `taller-ecolife`, `bateria-a-medida`, `custom-battery-system`;
  metas `_sabway_*`; atributos `voltios`/`amperios`; formato de SKU de variación
  `{sku_padre}-{voltios}-{amperios}` (p. ej. `eco-bame-24v-4,8ah`); acciones AJAX (incluida
  `custom_batery_add_to_cart`, con la errata **a propósito**); nonces `ecolitio_sabway_form_nonce` y otros;
  estado de pedido `wc-shipped`; handles de scripts; text domain `ecolitio-theme`.

## 6. Convenciones

- **Ramas** desde `develop`: `feat/<tienda>-<tema>`, `fix/…`, `chore/…`, `docs/…`, `import/servidor-<tienda>-AAAAMMDD`.
  PR contra `develop`; `main` es lo que está en producción.
- **Commits:** Conventional Commits **en español**, con la tienda como scope: `feat(ecolitio): …`,
  `fix(ecolifescooters): …`, `chore(scripts): …`.
- **Idioma:** documentación, commits y comentarios nuevos en español. El código existente mezcla inglés y español: respétalo.
- **Prefijos PHP:** funciones nuevas de Ecolitio con `ecolitio_` (es lo que usa el código actual). Para Ecolife
  aún no hay convención: proponla en el PR en vez de inventarla.
- **Finales de línea:** los `.sh` deben ser LF (`.gitattributes` lo fuerza). El repo se clona en Windows con `core.autocrlf=true`.

## 7. Estado y siguiente paso (actualízalo al cerrar una fase)

| Paso | Estado |
|---|---|
| 0 Auditoría · 0.5 Sincronizar ramas · 0.6 Script de snapshot | Hecho (PR #7, #8, #9) |
| Tienda pública y portales B2B (rama de otro dev) | Fusionado en `develop` (PR #10) |
| Traer de producción las restricciones de pago de Sabway | PR #11 abierto (`import/ecolitio-produccion-20261204`) |
| **1 Reestructurar** a `sites/<tienda>`, Docker PHP 8.4 con BD local, workspaces, Storefront fuera | Hecho (PR #12, fusionado en `develop`) |
| 1.5 Línea base de Ecolife desde el snapshot · 1.6 trabajo del dev de Ecolife encima | Pendiente |
| 2 `ecolitio-core` (sacar lógica del tema a plugin) · 3 `ecolife-shared` · 4 CI/CD · 5 `ecolife-core` · 6 Docs | Pendiente |

La fuente de verdad del plan es `docs/AUDITORIA-MONOREPO.md` §8–§10. Lo que pasa sesión a sesión, en `Journal.md`.

## 8. Protocolo de sesión

**Al empezar:** lee este archivo, las 2–3 últimas entradas de `Journal.md` y, si vas a tocar lógica de
Ecolitio, la sección correspondiente de la auditoría (§1 inventario, §5 seguridad, §7 contratos).

**Al terminar:** añade arriba del todo en `Journal.md` una entrada con este formato (breve, sin secretos):

```markdown
## AAAA-MM-DD · <tema de la sesión> · <agente/persona>
**Rama:** `…`  **PR:** #…
- Hecho: …
- ✅ Funcionó: …          (comandos, enfoques o decisiones que conviene repetir)
- ❌ No funcionó / trampas: …   (errores, callejones sin salida y cómo se resolvieron)
- ⏭️ Pendiente: …
```

## 9. Trampas conocidas del entorno (Windows)

- Ejecuta los `.sh` con `npm run …` (usa `scripts/bash.mjs` → Git Bash). El `bash.exe` de WSL suele ir
  primero en el PATH y no ve Docker Desktop ni las rutas de Windows igual.
- En Git Bash, `git show rama:ruta` y argumentos con `:` o `/` pueden convertirse en rutas de Windows:
  usa `MSYS_NO_PATHCONV=1`.
- Los `.env` editados en Windows pueden tener CRLF; `local-db.sh` ya los limpia.
- El dump de staging (Hostinger) falla con `Access denied (1045)` o timeout si tu IP no está en
  hPanel → Bases de datos → **MySQL remoto**.
