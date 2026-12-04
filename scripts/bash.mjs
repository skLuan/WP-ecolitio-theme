#!/usr/bin/env node
// Ejecuta un script de scripts/ con bash. En Windows usa Git Bash, no el bash de
// WSL (C:\Windows\System32\bash.exe suele ir primero en el PATH y no ve Docker
// Desktop ni las rutas de Windows igual).
//   node scripts/bash.mjs local-db.sh ecolitio
import { spawnSync, execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const [script, ...args] = process.argv.slice(2);
if (!script) {
  console.error('Uso: node scripts/bash.mjs <script.sh> [args...]');
  process.exit(2);
}

function findBash() {
  if (process.platform !== 'win32') return 'bash';
  if (process.env.GIT_BASH && existsSync(process.env.GIT_BASH)) return process.env.GIT_BASH;
  try {
    // git --exec-path → <git>/mingw64/libexec/git-core  →  <git>/bin/bash.exe
    const execPath = execFileSync('git', ['--exec-path'], { encoding: 'utf8' }).trim();
    for (const up of ['../../..', '../..']) {
      const candidate = resolve(execPath, up, 'bin', 'bash.exe');
      if (existsSync(candidate)) return candidate;
    }
  } catch { /* git no está en el PATH */ }
  for (const c of ['C:\\Program Files\\Git\\bin\\bash.exe', 'C:\\Program Files (x86)\\Git\\bin\\bash.exe']) {
    if (existsSync(c)) return c;
  }
  console.error('No encontré Git Bash. Instala Git for Windows o define GIT_BASH con la ruta a bash.exe.');
  process.exit(1);
}

const res = spawnSync(findBash(), [join(here, script), ...args], { stdio: 'inherit' });
process.exit(res.status ?? 1);
