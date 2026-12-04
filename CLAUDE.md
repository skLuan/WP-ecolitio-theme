# CLAUDE.md

Las instrucciones comunes a todos los agentes están en `AGENTS.md` (se importa aquí). Este archivo
solo añade lo específico de Claude Code.

@AGENTS.md

## Específico de Claude Code

- **Journal obligatorio.** Antes de cerrar la sesión (o el turno en que termines una tarea con
  cambios), añade la entrada en `Journal.md` con el formato de `AGENTS.md` §8. Si la sesión solo
  respondió preguntas, no hace falta.
- **Worktrees.** El checkout principal suele tener trabajo sin commitear del dueño del repo (copias de
  `themes/bridge*`, `.gitignore`). No cambies de rama ahí: crea un worktree
  (`git worktree add -b <rama> .claude/worktrees/<nombre> <base>`; la carpeta está en `.git/info/exclude`).
- **Commits, push y PRs** solo cuando el usuario lo pida. Ramas y mensajes según `AGENTS.md` §6.
  Un PR por fase o cambio; si depende de otro PR abierto, ramifica desde esa rama y dilo en la descripción.
- **Verificar antes de decir "hecho":** `npm run <tienda>:wp -- …` para comprobar estado de WP,
  `npm run ecolitio:build` si tocaste `src/` o `styles/`, y revisa `sites/<tienda>/.local/logs/debug.log`.
  Si no pudiste probar en el navegador (sin BD local, sin Docker), dilo.
- **Leer secretos:** nunca hagas `cat` de `*.env`. Para ver qué claves tiene, enmascara los valores
  (`sed 's/=.*/=<oculto>/' ecolitio.env`).
- **Git Bash:** usa `MSYS_NO_PATHCONV=1` con `git show rama:ruta` y con comandos de `docker` que
  reciben rutas del contenedor.
- **Archivos grandes:** `docs/AUDITORIA-MONOREPO.md` (~450 líneas) y las 228 plantillas de
  `woocommerce/`: lee por secciones o con búsqueda; no hace falta cargarlas enteras.
