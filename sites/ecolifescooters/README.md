# Ecolife Scooters (B2C)

Tienda WooCommerce con el tema **Bridge** (premium, ThemeForest) y nuestro tema hijo **`bridge-child`**.

| Qué | Dónde | ¿En el repo? |
|---|---|---|
| Tema hijo propio | `themes/bridge-child/` | Sí: aquí va todo nuestro código |
| Plugins propios | `plugins/<nombre>/` | Sí (por ahora no hay; `ecolife-core` llega en la Fase 5) |
| Bridge (tema padre) 30.8.8.7 | `.local/zips/themes/bridge.zip` | **No**: se instala desde el zip y no se modifica |
| Plugins premium (Bridge Core, etc.) | `.local/zips/plugins/*.zip` | **No** |
| Plugins de wordpress.org | se instalan con wp-cli | **No** |

## Puesta en marcha (local)

Requisitos: Docker Desktop, Node 20+ y Git for Windows (Git Bash).

1. En la raíz del repo, copia `sites/ecolifescooters/.env.example` a `ecolifescooters.env` y rellena los datos de la BD de staging.
2. Copia los zips premium:
   - `sites/ecolifescooters/.local/zips/themes/bridge.zip` (el zip instalable de Bridge, no el paquete completo de ThemeForest).
   - `sites/ecolifescooters/.local/zips/plugins/*.zip` (plugins incluidos con Bridge).
3. Copia la BD de staging a local y levanta el sitio:
   ```bash
   npm run ecolifescooters:db:pull
   ```
   Este paso hace un dump de staging (solo lectura), lo importa en la MariaDB de Docker, cambia las URLs a `http://localhost:8081` e instala los temas y plugins.
4. Abre http://localhost:8081. En local los **emails y las peticiones HTTP salientes están bloqueados** (`docker/mu-plugins/eco-local-safety.php`), así que no salen webhooks a Odoo ni correos a clientes.

Otros comandos: `npm run ecolifescooters:start|stop|logs|shell` y `npm run ecolifescooters:wp -- <comando wp-cli>`.

## Cómo subir tus cambios (dev 2)

Lo que hay en producción entra primero como **línea base** (un PR solo con lo del servidor). Después tus cambios van en otro PR encima. Así el diff de tu PR muestra solo lo que tú cambiaste.

1. `git switch develop && git pull`
2. `git switch -c feat/ecolifescooters-<tema>`
3. Copia tus archivos sobre `sites/ecolifescooters/themes/bridge-child/`, sin renombrar nada.
4. Revisa el diff con `git diff`: debe tener solo tus cambios. Si aparece mucho ruido (finales de línea, archivos generados), avisa antes de hacer commit.
5. Haz commit con Conventional Commits en español, por ejemplo `feat(ecolifescooters): …`, y abre un PR contra `develop`.

No subas al repo: Bridge, plugins de terceros, `uploads/`, `.env`, dumps `.sql` ni zips.

## Contrato con syncApp (Odoo): no romper

- Webhooks de WooCommerce `order.created` y `order.updated`, con los estados `processing`, `completed` y `cancelled`.
- Meta `_odoo_id`, que escribe syncApp.
- SKUs y metas de NIF/IVA (`_billing_nif`, `billing_nif`, `_billing_vat`, `billing_vat`), que lee syncApp.

Ver `docs/AUDITORIA-MONOREPO.md` §7.
