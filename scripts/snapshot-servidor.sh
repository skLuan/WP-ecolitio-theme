#!/usr/bin/env bash
# =============================================================================
# snapshot-servidor.sh — Copia de SOLO LECTURA del código propio de una tienda.
#
# Descarga por SSH (con tar, sin rsync) los temas, los plugins propios y los
# mu-plugins de un WordPress, y genera un manifiesto con las versiones de PHP,
# WP, plugins y temas. No escribe nada en el servidor: tar envía a stdout y
# wp-cli corre con --skip-plugins --skip-themes.
#
# NUNCA descarga: wp-content/uploads, el core de WP ni wp-config.php.
#
# Uso (Git Bash en Windows, o cualquier bash con ssh y tar):
#   cp scripts/snapshot.env.example scripts/snapshot.ecolifescooters.env   # y rellénalo
#   bash scripts/snapshot-servidor.sh ecolifescooters
#   bash scripts/snapshot-servidor.sh ecolitio [carpeta-destino]
#
# Resultado: _snapshots/<tienda>-<AAAAMMDD-HHMM>/ (ignorado por git)
#   manifest/servidor.txt   versiones y listados del servidor
#   manifest/archivos.txt   lista de archivos descargados
#   wp-content/...          código descargado
# =============================================================================
set -euo pipefail

usage() {
  echo "Uso: $0 <ecolitio|ecolifescooters> [carpeta-destino]" >&2
  exit 2
}

TIENDA="${1:-}"
[[ "$TIENDA" =~ ^(ecolitio|ecolifescooters)$ ]] || usage

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
ENV_FILE="${SNAPSHOT_ENV:-$SCRIPT_DIR/snapshot.$TIENDA.env}"

if [[ ! -f "$ENV_FILE" ]]; then
  echo "Falta $ENV_FILE. Cópialo de scripts/snapshot.env.example y rellénalo." >&2
  exit 1
fi
# Quita los \r por si el .env se editó en Windows (CRLF).
# shellcheck source=/dev/null
source <(tr -d '\r' < "$ENV_FILE")

: "${SSH_HOST:?Falta SSH_HOST en $ENV_FILE}"
: "${SSH_USER:?Falta SSH_USER en $ENV_FILE}"
: "${REMOTE_WP_PATH:?Falta REMOTE_WP_PATH en $ENV_FILE}"
SSH_PORT="${SSH_PORT:-22}"
THEMES="${THEMES:-}"         # vacío = todos los temas (incluye el padre, para compararlo)
PLUGINS="${PLUGINS:-}"       # vacío = ningún plugin (solo aparecen en el manifiesto)
INCLUDE_MU="${INCLUDE_MU:-1}"

STAMP="$(date +%Y%m%d-%H%M)"
DEST="${2:-$REPO_ROOT/_snapshots/$TIENDA-$STAMP}"
if [[ -e "$DEST" ]]; then
  echo "Ya existe $DEST; no sobrescribo." >&2
  exit 1
fi
mkdir -p "$DEST/manifest" "$DEST/wp-content"

q() { printf '%q' "$1"; }

# Ejecuta un comando en el servidor. Con SNAPSHOT_FAKE_REMOTE=1 lo ejecuta en
# local (solo para probar el script contra una carpeta de WordPress local).
remote() {
  if [[ -n "${SNAPSHOT_FAKE_REMOTE:-}" ]]; then
    bash -c "$1"
  else
    ssh -p "$SSH_PORT" -o ConnectTimeout=20 "$SSH_USER@$SSH_HOST" "$1"
  fi
}

WP_DIR="$(q "$REMOTE_WP_PATH")"

echo "→ [$TIENDA] Manifiesto del servidor (solo lectura)…"
MANIFEST_OK=0
remote "cd $WP_DIR && bash -s" > "$DEST/manifest/servidor.txt" <<'REMOTE' || MANIFEST_OK=$?
set +e
[ -f wp-config.php ] || { echo "ERROR: aquí no hay wp-config.php ($(pwd))"; exit 3; }
echo "## fecha_utc";      date -u +%Y-%m-%dT%H:%M:%SZ
echo "## php_cli";        php -v 2>/dev/null | head -1
echo "## wp_version_php"; grep -m1 "wp_version =" wp-includes/version.php
if command -v wp >/dev/null 2>&1; then
  F="--skip-plugins --skip-themes"
  echo "## wp_core";      wp core version $F
  echo "## plugins_csv";  wp plugin list $F --fields=name,status,version,update_version --format=csv
  echo "## themes_csv";   wp theme list $F --fields=name,status,version,update_version --format=csv
else
  echo "## wp_cli";       echo "no disponible"
fi
echo "## ls_themes";      ls -1 wp-content/themes
echo "## ls_plugins";     ls -1 wp-content/plugins
echo "## ls_mu_plugins";  ls -1 wp-content/mu-plugins 2>/dev/null
echo "## du";             du -sh wp-content/themes/* wp-content/plugins/* wp-content/mu-plugins 2>/dev/null
REMOTE

if [[ "$MANIFEST_OK" != "0" ]] || grep -q "^ERROR:" "$DEST/manifest/servidor.txt"; then
  echo "No se pudo leer el servidor (código $MANIFEST_OK):" >&2
  cat "$DEST/manifest/servidor.txt" >&2
  exit 3
fi

# Rutas relativas a wp-content que se descargan.
PATHS=()
if [[ -z "$THEMES" ]]; then
  PATHS+=("themes")
else
  for t in $THEMES; do PATHS+=("themes/$t"); done
fi
for p in $PLUGINS; do PATHS+=("plugins/$p"); done
[[ "$INCLUDE_MU" == "1" ]] && PATHS+=("mu-plugins")

TAR_ARGS=""
for p in "${PATHS[@]}"; do TAR_ARGS+=" $(q "$p")"; done

echo "→ [$TIENDA] Descargando:${TAR_ARGS}"
remote "cd $WP_DIR/wp-content && tar -czf - --ignore-failed-read \
  --exclude=node_modules --exclude=.git --exclude='*.log' --exclude=cache \
  --exclude=uploads --exclude=wp-config.php --exclude='.env' --exclude='*.sql' --exclude='*.zip' \
  -- ${TAR_ARGS}" | tar -xzf - -C "$DEST/wp-content"

(cd "$DEST" && find wp-content -type f | sort > manifest/archivos.txt)

echo
echo "✔ Snapshot en: $DEST"
echo "  Archivos: $(wc -l < "$DEST/manifest/archivos.txt")"
echo "  Revisa manifest/servidor.txt antes de copiar nada al repo."
