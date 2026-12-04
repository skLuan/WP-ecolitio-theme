# Journal

Bitácora del monorepo, **una entrada por sesión** (de una persona o de un agente de IA), la más
reciente arriba. Sirve para que la siguiente sesión sepa qué se hizo, qué conviene repetir y qué no
volver a intentar. El formato y cuándo escribir están en [`AGENTS.md`](AGENTS.md) §8.

Reglas: breve, en español, sin secretos ni datos de clientes. Si algo de una entrada antigua deja de
ser cierto, no la borres: añade la corrección en la entrada nueva.

---

## 2026-12-04 · Documentación del monorepo para devs y agentes · Claude Code
**Rama:** `docs/monorepo-guia-agentes` (desde `develop`, ya con la Fase 1 fusionada)  **PR:** contra `develop`
- Hecho: `AGENTS.md` (contexto autocontenido para cualquier IA), `CLAUDE.md` (importa `AGENTS.md` y añade
  lo específico de Claude Code), `llms.txt` (índice y cómo dar contexto a Kimi Chat y otras IAs de chat),
  `docs/MONOREPO.md` (guía de onboarding) y este `Journal.md`. Enlaces desde `README.md`.
- ✅ Funcionó: basar los docs en la punta de la Fase 1, que es donde existe `sites/`; la rama
  `chore/monorepo-fase-0c-snapshot-servidor` (ya fusionada) todavía tiene la estructura antigua.
- ✅ Funcionó: trabajar en un worktree (`.claude/worktrees/docs-monorepo`, excluido en `.git/info/exclude`)
  porque el checkout principal tiene cambios sin commitear (`.gitignore`) y copias de `themes/bridge*`.
- ❌ Trampa: en Git Bash, `git show rama:ruta` falla con "ambiguous argument" porque convierte la ruta.
  Solución: `MSYS_NO_PATHCONV=1`.
- ❌ Trampa: al fusionar `develop` en la rama de la Fase 1 (190c772), el conflicto se resolvió con la
  versión antigua en dos sitios: `docs/AUDITORIA-MONOREPO.md` §10 volvió a la ruta `themes/ecolitio-theme`
  (corregido aquí) y `.gitignore` recuperó reglas de la estructura anterior al final (inofensivas, sin tocar).
  Al resolver conflictos de una rama que mueve carpetas, revisa que las rutas nuevas sobrevivan.
- ⏭️ Pendiente: al cerrar cada fase, actualizar la tabla de estado de `AGENTS.md` §7. La Fase 6 (docs
  finales) puede partir de estos archivos.

## 2026-12-04 · Fase 1: estructura `sites/`, Docker por tienda y BD local · reconstruida desde git
**Rama:** `chore/monorepo-fase-1-carpetas`  **PR:** #12 (fusionado)
- Hecho: Ecolitio movido a `sites/ecolitio/`; Storefront fuera del repo (lo instala wp-cli);
  npm workspaces y scripts `npm run <tienda>:*`; `docker-compose` por tienda con PHP 8.4, MariaDB 11.8
  local y wp-cli como `www-data`; `scripts/local-db.sh` (staging → local); mu-plugin
  `eco-local-safety.php`; esqueleto y README de `sites/ecolifescooters/`.
- ✅ Funcionó: BD **local** con copia de staging en lugar de conectar WordPress local a la BD de staging
  (antes `docker-compose.yml` apuntaba a staging: cualquier prueba escribía allí).
- ✅ Funcionó: bloquear emails y HTTP salientes en local, porque la BD copia tiene clientes, SMTP y webhooks reales.
- ✅ Funcionó: escribir el dump en `.part` y renombrarlo solo si termina con "Dump completed".
- ✅ Funcionó: `search-replace` también con barras escapadas (`https:\/\/…`), que es como Elementor guarda las URLs.
- ❌ Trampa: en Windows, `bash` del PATH suele ser el de WSL (no ve Docker Desktop igual). Solución:
  `scripts/bash.mjs` busca Git Bash.
- ❌ Trampa: Git Bash convierte rutas del contenedor (`/var/www/html`, `/dumps`) pasadas a `docker`.
  Solución: `cygpath -m` para el host y `MSYS_NO_PATHCONV=1`.
- ❌ Trampa: el dump de Hostinger da `Access denied (1045)` o timeout si la IP no está en "MySQL remoto".

## 2026-12-04 · Traer de producción las restricciones de pago de Sabway · reconstruida desde git
**Rama:** `import/ecolitio-produccion-20261204`  **PR:** #11 (abierto)
- Hecho: comparando el snapshot de producción con `develop`, 3 archivos tenían cambios que no estaban en
  el repo (`inc/portal-sabway.php`, `css/taller-taller-sabway.css`, `js/taller-taller-sabway.js`): filtros
  de pasarelas, Stripe UPE y ViaBill en el portal Sabway. Se trajeron solo esos (solo añaden código).
- ✅ Funcionó: `git diff --no-index --stat` entre el tema del repo y el del snapshot para encontrar lo que
  solo existe en el servidor. El resto de diferencias era código que el repo ya tenía en versión más nueva.
- ⏭️ Pendiente: este PR sale de `develop` con rutas antiguas (`themes/…`); si se fusiona después del #12,
  hay que rebasarlo sobre `sites/ecolitio/…`.

## 2026-12-04 · Fusión de la tienda pública y portales B2B · reconstruida desde git
**Rama:** `feat/public-storefront-upgrade`  **PR:** #10 (fusionado)
- Hecho: 41 commits de otro dev, solo en el tema de Ecolitio: portales B2B por taller, tienda pública,
  API REST de Taller del Patinete con webhooks firmados y estado de pedido `wc-shipped`.
- ✅ Funcionó: comprobar antes con `git merge-tree` que se fusionaba sin conflictos, y fusionarla
  **antes** de la Fase 1 para no obligar a rehacerla sobre las rutas nuevas.
- ❌ Trampa: esa rama **depende** del bug de rutas de `Taller_Role` (`css/taller-taller-*.css`): no
  "corregir" esas rutas en la Fase 2.

## 2026-12-04 · Fase 0.5 y 0.6: sincronizar ramas y snapshot de servidores · reconstruida desde git
**Ramas:** `chore/monorepo-fase-0b-sincronizar-ramas`, `chore/monorepo-fase-0c-snapshot-servidor`  **PR:** #8, #9 (fusionados)
- Hecho: `develop` recibe `developTemp` y `main`; `sabway-form` archivada como tag `archive/sabway-form`;
  `scripts/snapshot-servidor.sh` (SSH + `tar` a stdout + wp-cli de solo lectura) y decisiones de la
  auditoría §9 (producción = `main`, PHP 8.4, Storefront y Bridge fuera del repo).
- ✅ Funcionó: `tar` por SSH en lugar de `rsync` (no hace falta instalar nada en Windows).
- ❌ No funcionó: los `.sh` con CRLF (clon en Windows con `core.autocrlf=true`) fallaban en bash.
  Solución: `.gitattributes` con `*.sh text eol=lf` y quitar `\r` al leer los `.env`.

## 2026-12-02 · Fase 0: auditoría del monorepo · reconstruida desde git
**Rama:** `chore/monorepo-fase-0-auditoria`  **PR:** #7 (fusionado)
- Hecho: `docs/AUDITORIA-MONOREPO.md`: inventario de `functions.php` e `inc/`, dependencias tema → core,
  Storefront idéntico a la 4.6.1, 212 de 228 plantillas Woo idénticas, hallazgos de seguridad S1–S6,
  estado de ramas, contrato con syncApp y plan por fases.
- ✅ Funcionó: comparar contra las releases oficiales (Storefront, WooCommerce) para decidir qué es
  código propio y qué es una copia de terceros.
- ❌ Hallazgo: `develop` llevaba casi un año desactualizada; la rama real de trabajo era `developTemp`.
  Por eso se añadió el paso 0.5 antes de mover carpetas.
