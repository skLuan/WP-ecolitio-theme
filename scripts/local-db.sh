#!/usr/bin/env bash
# =============================================================================
# local-db.sh — Copia la BD de STAGING a la BD LOCAL de Docker y deja el sitio
# listo en local.
#
#   bash scripts/local-db.sh <ecolitio|ecolifescooters> [--skip-dump]
#   (o: npm run ecolitio:db:pull)
#
# Qué hace:
#   1. mariadb-dump de staging, SOLO LECTURA (--single-transaction
#      --skip-lock-tables): no bloquea ni modifica staging.
#      → sites/<tienda>/.local/db/staging-AAAAMMDD-HHMM.sql (ignorado por git;
#        contiene datos personales: no compartir).
#   2. Recrea la BD local e importa el dump.
#   3. Detecta el prefijo de tablas y lo guarda en <tienda>.env (WP_TABLE_PREFIX).
#   4. Levanta WordPress y hace search-replace URL de staging → LOCAL_URL.
#   5. Instala los temas y plugins que falten:
#        - temas requeridos (Ecolitio: storefront 4.6.1)
#        - zips premium de sites/<tienda>/.local/zips/{themes,plugins}/*.zip
#        - plugins de wordpress.org con la versión del último snapshot de producción
#
# Requiere: Docker y el archivo <tienda>.env en la raíz del repo (ver
# sites/<tienda>/.env.example). Ejecutar desde Git Bash.
# =============================================================================
set -euo pipefail

TIENDA="${1:-}"
[[ "$TIENDA" =~ ^(ecolitio|ecolifescooters)$ ]] || { echo "Uso: $0 <ecolitio|ecolifescooters> [--skip-dump]" >&2; exit 2; }
SKIP_DUMP=0; [[ "${2:-}" == "--skip-dump" ]] && SKIP_DUMP=1

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# Git Bash (Windows): rutas del host como C:/… y sin convertir las rutas del
# contenedor (/var/www/html, /zips, /dumps) que van como argumentos a docker.
if command -v cygpath >/dev/null 2>&1; then
  ROOT="$(cygpath -m "$ROOT")"
  export MSYS_NO_PATHCONV=1
fi
SITE_DIR="$ROOT/sites/$TIENDA"
ENV_FILE="${ENV_FILE:-$ROOT/$TIENDA.env}"
COMPOSE_FILE="$SITE_DIR/docker-compose.yml"
[[ -f "$ENV_FILE" ]] || { echo "Falta $ENV_FILE (cópialo de sites/$TIENDA/.env.example)" >&2; exit 1; }

# Carga el .env con el mismo formato que docker compose (KEY=VALUE, sin evaluar:
# admite valores como define('X', Y);) y quitando \r (archivos editados en Windows).
while IFS= read -r line; do
  [[ "$line" =~ ^[[:space:]]*([A-Za-z_][A-Za-z0-9_]*)=(.*)$ ]] || continue
  key="${BASH_REMATCH[1]}"; val="${BASH_REMATCH[2]}"
  if [[ "$val" =~ ^\"(.*)\"$ || "$val" =~ ^\'(.*)\'$ ]]; then val="${BASH_REMATCH[1]}"; fi
  export "$key=$val"
done < <(tr -d '\r' < "$ENV_FILE")

case "$TIENDA" in
  ecolitio)        REQUIRED_THEMES="storefront:4.6.1"; DEFAULT_URL="http://localhost:8080" ;;
  ecolifescooters) REQUIRED_THEMES="";                 DEFAULT_URL="http://localhost:8081" ;;
esac
LOCAL_URL="${LOCAL_URL:-$DEFAULT_URL}"
# Plugins de producción que no tienen sentido en local (caché, hosting, seguridad de login).
SKIP_PLUGINS="${LOCAL_SKIP_PLUGINS:-litespeed-cache hostinger hostinger-ai-assistant hostinger-easy-onboarding hostinger-reach google-site-kit wordfence limit-login-attempts-reloaded wps-hide-login really-simple-ssl all-in-one-wp-migration}"

DC=(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE")
mkdir -p "$SITE_DIR/.local/db" "$SITE_DIR/.local/logs" "$SITE_DIR/.local/uploads" \
         "$SITE_DIR/.local/zips/themes" "$SITE_DIR/.local/zips/plugins"

# --- 1. Dump de staging (solo lectura) ---------------------------------------
if [[ "$SKIP_DUMP" == "0" ]]; then
  : "${STAGING_DB_HOST:?Falta STAGING_DB_HOST en $ENV_FILE}"
  : "${STAGING_DB_NAME:?Falta STAGING_DB_NAME}" "${STAGING_DB_USER:?Falta STAGING_DB_USER}" "${STAGING_DB_PASSWORD:?Falta STAGING_DB_PASSWORD}"
  DUMP_NAME="staging-$(date +%Y%m%d-%H%M).sql"
  echo "→ [$TIENDA] Dump de staging (solo lectura) → .local/db/$DUMP_NAME"
  # La contraseña va por variable de entorno (MYSQL_PWD), no en la línea de comandos.
  # Se escribe en .part y solo se renombra si el dump terminó bien.
  PART="$SITE_DIR/.local/db/$DUMP_NAME.part"
  # shellcheck disable=SC2086
  if ! docker run --rm -e MYSQL_PWD="$STAGING_DB_PASSWORD" mariadb:11.8 \
    mariadb-dump -h "$STAGING_DB_HOST" -P "${STAGING_DB_PORT:-3306}" -u "$STAGING_DB_USER" \
      --single-transaction --quick --skip-lock-tables --no-tablespaces \
      --default-character-set=utf8mb4 --skip-ssl-verify-server-cert ${DUMP_EXTRA_ARGS:-} \
      "$STAGING_DB_NAME" > "$PART"; then
    rm -f "$PART"
    echo "No pude hacer el dump de staging. Si es 'Access denied' (1045) o un timeout: en hPanel →" >&2
    echo "Bases de datos → MySQL remoto, añade tu IP pública para esa BD y revisa usuario y contraseña." >&2
    exit 1
  fi
  grep -q "Dump completed" < <(tail -c 300 "$PART") \
    || { echo "El dump parece incompleto: revisa $PART" >&2; exit 1; }
  mv "$PART" "$SITE_DIR/.local/db/$DUMP_NAME"
else
  DUMP_NAME="$(cd "$SITE_DIR/.local/db" && ls -1t staging-*.sql 2>/dev/null | head -1)"
  [[ -n "$DUMP_NAME" ]] || { echo "No hay dumps en sites/$TIENDA/.local/db/" >&2; exit 1; }
  echo "→ [$TIENDA] Uso el último dump: $DUMP_NAME"
fi

# --- 2. Prefijo de tablas ----------------------------------------------------
PREFIX="$(grep -m1 -oE 'CREATE TABLE `[A-Za-z0-9_]+options`' "$SITE_DIR/.local/db/$DUMP_NAME" | sed -E 's/CREATE TABLE `(.*)options`/\1/')"
[[ -n "$PREFIX" ]] || { echo "No encontré la tabla *options en el dump" >&2; exit 1; }
if [[ "${WP_TABLE_PREFIX:-}" != "$PREFIX" ]]; then
  if grep -q '^WP_TABLE_PREFIX=' "$ENV_FILE"; then
    sed -i "s/^WP_TABLE_PREFIX=.*/WP_TABLE_PREFIX=$PREFIX/" "$ENV_FILE"
  else
    printf '\n# Prefijo de tablas detectado por scripts/local-db.sh\nWP_TABLE_PREFIX=%s\n' "$PREFIX" >> "$ENV_FILE"
  fi
  echo "  Prefijo de tablas: $PREFIX (guardado en $(basename "$ENV_FILE"))"
fi
export WP_TABLE_PREFIX="$PREFIX"

# --- 3. Importar en la BD local ----------------------------------------------
echo "→ [$TIENDA] Importando en la BD local…"
"${DC[@]}" up -d --wait db
"${DC[@]}" exec -T db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS \`$MARIADB_DATABASE\`; CREATE DATABASE \`$MARIADB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON \`$MARIADB_DATABASE\`.* TO \`$MARIADB_USER\`@\"%\";"'
"${DC[@]}" exec -T db sh -c "mariadb -uroot -p\"\$MARIADB_ROOT_PASSWORD\" \"\$MARIADB_DATABASE\" < /dumps/$DUMP_NAME"

SRC_URL="$("${DC[@]}" exec -T db sh -c "mariadb -uroot -p\"\$MARIADB_ROOT_PASSWORD\" -N -B \"\$MARIADB_DATABASE\" -e \"SELECT option_value FROM ${PREFIX}options WHERE option_name='home'\"" | tr -d '\r')"
SRC_URL="${SRC_URL%/}"
echo "  URL en la BD: $SRC_URL → $LOCAL_URL"

# --- 4. WordPress + search-replace ------------------------------------------
echo "→ [$TIENDA] Levantando WordPress…"
"${DC[@]}" up -d wordpress
for _ in $(seq 1 60); do
  "${DC[@]}" exec -T wordpress test -f /var/www/html/wp-config.php 2>/dev/null && break
  sleep 2
done

WP=("${DC[@]}" run --rm -T wpcli wp --skip-plugins --skip-themes)
if [[ -n "$SRC_URL" && "$SRC_URL" != "$LOCAL_URL" ]]; then
  SRC_HOST="${SRC_URL#*://}"
  LOCAL_ESC="${LOCAL_URL//\//\\/}"
  for from in "https://$SRC_HOST" "http://$SRC_HOST"; do
    "${WP[@]}" search-replace "$from" "$LOCAL_URL" --all-tables-with-prefix --precise --report-changed-only
    # Elementor guarda URLs en JSON con barras escapadas (https:\/\/…)
    "${WP[@]}" search-replace "${from//\//\\/}" "$LOCAL_ESC" --all-tables-with-prefix --precise --report-changed-only
  done
fi

# --- 5. Temas y plugins ------------------------------------------------------
echo "→ [$TIENDA] Temas y plugins…"
for t in $REQUIRED_THEMES; do
  name="${t%%:*}"; ver="${t##*:}"
  "${WP[@]}" theme is-installed "$name" || "${WP[@]}" theme install "$name" --version="$ver"
done
for z in "$SITE_DIR"/.local/zips/themes/*.zip;  do [[ -f "$z" ]] && "${WP[@]}" theme  install "/zips/themes/$(basename "$z")"  --force; done
for z in "$SITE_DIR"/.local/zips/plugins/*.zip; do [[ -f "$z" ]] && "${WP[@]}" plugin install "/zips/plugins/$(basename "$z")" --force; done

SNAP="$(ls -1dt "$ROOT"/_snapshots/"$TIENDA"-*/manifest/servidor.txt 2>/dev/null | head -1 || true)"
MISSING=()
if [[ -n "$SNAP" ]]; then
  echo "  Plugins según $(basename "$(dirname "$(dirname "$SNAP")")")"
  while IFS=, read -r name status version _; do
    [[ "$status" == "active" || "$status" == "inactive" ]] || continue
    [[ " $SKIP_PLUGINS " == *" $name "* ]] && continue
    "${WP[@]}" plugin is-installed "$name" && continue
    "${WP[@]}" plugin install "$name" --version="$version" >/dev/null 2>&1 \
      && echo "    + $name $version" || MISSING+=("$name $version")
  done < <(tr -d '\r' < "$SNAP" | sed -n '/^## plugins_csv/,/^## /p' | sed '1,2d;/^## /d')
else
  echo "  (sin snapshot de producción: no instalo plugins de wordpress.org)"
fi

echo
echo "✔ [$TIENDA] Listo: $LOCAL_URL"
echo "  Emails y HTTP salientes bloqueados (docker/mu-plugins/eco-local-safety.php)."
if (( ${#MISSING[@]} )); then
  echo "  Faltan (premium o fuera de wordpress.org). Pon sus .zip en sites/$TIENDA/.local/zips/plugins/ y vuelve a ejecutar con --skip-dump:"
  printf '    - %s\n' "${MISSING[@]}"
fi
