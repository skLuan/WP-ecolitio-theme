# Monorepo Ecolitio · Ecolife Scooters

Código propio de dos tiendas WooCommerce independientes.

| Tienda | Tipo | Tema | Carpeta | Local |
|---|---|---|---|---|
| **Ecolitio** | B2B | `ecolitio-theme` (hijo de Storefront) | `sites/ecolitio/` | http://localhost:8080 |
| **Ecolife Scooters** | B2C | `bridge-child` (hijo de Bridge) | `sites/ecolifescooters/` | http://localhost:8081 |

```
sites/<tienda>/
  themes/              temas propios (los padres no se versionan)
  plugins/             plugins propios
  docker-compose.yml   entorno local: PHP 8.4 + MariaDB con copia de staging
  .env.example         plantilla de <tienda>.env (va en la raíz del repo)
docker/mu-plugins/     solo para local: bloquea emails y HTTP salientes
scripts/               snapshot de servidores y copia de la BD de staging
docs/                  auditoría y decisiones
```

## Entorno local

Requisitos: Docker Desktop, Node 20+ y Git for Windows (Git Bash).

```bash
npm install                                   # dependencias de todos los temas (npm workspaces)
cp sites/ecolitio/.env.example ecolitio.env   # rellenar los datos de staging (ignorado por git)
npm run ecolitio:db:pull                      # copia la BD de staging a local e instala temas y plugins
npm run ecolitio:watch                        # compila el tema con Vite en modo watch
```

La BD local es una **copia de staging** con datos reales: no se comparte. El mu-plugin `docker/mu-plugins/eco-local-safety.php` bloquea emails, webhooks y otras llamadas HTTP salientes. Storefront (tema padre de Ecolitio) lo instala wp-cli; no está en el repo.

| Comando | Qué hace |
|---|---|
| `npm run <tienda>:start` / `:stop` | Levanta o para los contenedores |
| `npm run <tienda>:logs` | Logs de WordPress (el `debug.log` está en `sites/<tienda>/.local/logs/`) |
| `npm run <tienda>:wp -- plugin list` | wp-cli dentro de Docker |
| `npm run <tienda>:shell` | Shell en el contenedor de WordPress |
| `npm run <tienda>:db:pull` | Dump nuevo de staging → BD local |
| `npm run <tienda>:db:reset` | Reimporta el último dump, sin conectarse a staging |
| `npm run ecolitio:build` / `:dev` / `:watch` | Build de Vite del tema de Ecolitio |
| `npm run snapshot:<tienda>` | Copia de solo lectura de temas y plugins del servidor (`docs/AUDITORIA-MONOREPO.md` §10) |

`<tienda>` es `ecolitio` o `ecolifescooters`. Las dos tiendas pueden correr a la vez.

## Documentación

| Para | Lee |
|---|---|
| Entender cómo funciona el monorepo (devs nuevos) | [`docs/MONOREPO.md`](docs/MONOREPO.md) |
| Agentes de IA (Codex, Cursor, Kilo Code, Kimi…) | [`AGENTS.md`](AGENTS.md) · Claude Code: [`CLAUDE.md`](CLAUDE.md) · índice: [`llms.txt`](llms.txt) |
| IAs de chat sin acceso al repo (Kimi Chat, ChatGPT…) | Pega [`AGENTS.md`](AGENTS.md) y las últimas entradas de [`Journal.md`](Journal.md) |
| Qué se hizo en cada sesión, qué funcionó y qué no | [`Journal.md`](Journal.md) (añade tu entrada al terminar) |
| Por qué se decidió cada cosa, contratos y seguridad | [`docs/AUDITORIA-MONOREPO.md`](docs/AUDITORIA-MONOREPO.md) |

## Flujo de trabajo

- Ramas desde `develop`: `feat/<tienda>-<tema>`, `fix/…`, `chore/…`. Un PR por cambio, contra `develop`.
- Commits con Conventional Commits en español, con la tienda como scope: `feat(ecolitio): …`.
- No se suben temas o plugins de terceros, `uploads`, `.env`, dumps ni zips.
- Ecolife Scooters: ver `sites/ecolifescooters/README.md`.
