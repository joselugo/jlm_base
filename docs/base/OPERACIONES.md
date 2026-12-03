# Operaciones sobre bases de datos

Cómo operar sobre una base distinta de la del `.env` real sin arriesgar `jlm_base`. Nace del incidente
del 2026-11-20 (ver `INCIDENTES.md`).

## Reglas

- **N136: no se elige la base con variables de entorno.** `database.default.database=X` como variable de
  entorno no tiene efecto: el PHP de XAMPP tiene `variables_order = "GPCS"` (no carga el entorno en
  `$_ENV`), `DotEnv` escribe el valor del `.env` en `$_ENV` y `env()` lee `$_ENV` primero. El `.env` gana
  siempre para las claves que define.
- **El `.env` real no se toca.** Para otra base se usa un worktree con su propio `.env` temporal.
- **N137: verificación previa.** Antes de `migrate`, `migrate:rollback`, `DROP`, `DELETE` masivo o
  cualquier cambio de estructura o de datos en bloque, se imprime la base de destino y se aborta si no es
  la esperada. Si el comando no permite verificarla antes, no se ejecuta.

## Verificar la base de destino

```bash
php spark db:table --show      # imprime hostname | database | username ... de la conexión real de la app
```

Para el cliente `mysql`, la base va siempre explícita en la línea de comandos (`mysql -u… jlm_base_limpia`).

## Operar sobre otra base (por ejemplo `jlm_base_limpia`)

1. Worktree desconectado en el scratchpad (no crea ramas):
   ```bash
   git worktree add --detach <scratch>/wt_limpia <rama-o-commit>
   ```
2. `vendor/` no está en git: **copiarlo** al worktree (no enlazarlo). Con una junction o un enlace,
   Composer resuelve `App\` y `Config\` desde la ruta real de `vendor/` y carga el código del árbol
   principal, no el del worktree (pasó en la fase `crear-base`). Desde PowerShell:
   ```powershell
   robocopy C:\xampp\htdocs\jlm_base\vendor <scratch>\wt_limpia\vendor /E /MT:16 /NFL /NDL /NJH /NP
   ```
   Comprobar desde el worktree que las clases salen de ahí:
   `php -r 'require "vendor/autoload.php"; echo (new ReflectionClass("App\\Libraries\\FiltroSucursal"))->getFileName();'`
3. `.env` temporal del worktree: copia del real con **solo** `database.default.database` cambiado.
   Vive en el scratchpad (fuera del repo) y se borra al terminar.
4. Verificar antes de cualquier comando destructivo, desde el worktree:
   ```bash
   php spark db:table --show      # debe decir jlm_base_limpia; si no, abortar
   php spark migrate:status       # debe mostrar el estado esperado de esa base
   ```
5. Ejecutar el comando (`php spark migrate`, `migrate:rollback -b N -f`, …) desde el worktree.
6. Al terminar: borrar el `.env` temporal y el worktree completo (con su copia de `vendor/`):
   `git worktree remove --force <scratch>/wt_limpia` + `git worktree prune`.

## Smoke test contra otra base

`tests/smoke/run.sh` lee la base de `$ROOT/.env`, donde `$ROOT` es la carpeta del proyecto que contiene
el script. Corriéndolo desde el worktree, respalda, compara y prueba la base del `.env` del worktree.

Lo que el worktree no trae porque no está en git y el smoke necesita:
- `writable/smoke/` (crearla antes de redirigir el log a ella).
- `files/pdfs/` (vacía): Formatos y el reporte de Transacciones escriben ahí; sin la carpeta fallan con `fopen`.
- `writable/smoke/a3_antes.json` (copiarla del árbol principal): línea base de `SmokeA3Test`; sin ella esas
  pruebas se omiten.

- Al inicio imprime `Base de datos destino` y `Migraciones aplicadas` (también en `writable/smoke/destino.txt`)
  y aborta si no puede leer `migrations` (N138).
- Pasa `SMOKE_DB_ESPERADA` a las pruebas: `SmokeTrait` compara la conexión de la app (`default`) y la de las
  pruebas (`tests`) con esa base y, si no coinciden, la prueba falla **antes de escribir nada**
  (`tearDown` tampoco limpia). Verificado el 2026-11-20 con un desajuste simulado: 0 escrituras.
- `database.tests.*` sí se pasa como variable de entorno: el `.env` no define ese grupo, así que no hay
  valor que la pise; la verificación anterior lo confirma en cada prueba.

## Respaldos antes de tocar una base

- Dump completo: `mysqldump --single-transaction --routines --triggers <base> > writable/backups/<fase>_<ts>/<base>.sql`
  (los `.sql` están en `.gitignore`). Comprobar que termina en `-- Dump completed`.
- Restaurar: `DROP DATABASE` + `CREATE DATABASE … CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` +
  importar; verificar filas, `CHECKSUM` y `AUTO_INCREMENT` de todas las tablas contra una copia conocida.

## Cierre de un worktree temporal

Worktree temporal: se borra al cerrar la fase crear-base. Verificar que no queden archivos en
scratchpad/ (la carpeta temporal donde se creó): ni el worktree, ni su `.env` temporal, ni su copia de `vendor/`.
