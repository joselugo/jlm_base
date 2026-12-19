# Incidentes de la base

Incidentes de las fases de la rama `base`. Los anteriores (F1–F2-0a) están en el historial de limpieza.

## 2026-11-20 · Rollback aplicado a `jlm_base` en lugar de `jlm_base_limpia` (fase `crear-base`)

**Qué pasó.** Para armar `jlm_base_limpia` (copia de `jlm_base` sin las migraciones de Eventos) se corrió
`php spark migrate:rollback -b 3 -f` con la variable de entorno `database.default.database=jlm_base_limpia`.
La variable no tuvo efecto y el rollback se aplicó a **`jlm_base`**: corrieron los `down()` de
LimpiezaTelecomA5, DemoEventos, PlantillasEventos, PermisosEventos, CrearTablasEventos, AdaptarNucleoEventos,
LimpiezaTelecomTablas y RetirarMenusTelecom. `jlm_base` quedó con 3 migraciones y 74 tablas (tablas ISP y
telecom recreadas vacías, `eventos_*` borradas con sus datos demo, permisos y menús en su estado original).

**Causa raíz.** El PHP de XAMPP tiene `variables_order = "GPCS"`: no carga el entorno en `$_ENV`.
`DotEnv` escribe el valor del `.env` (`jlm_base`) en `$_ENV` y `env()` lee `$_ENV` primero, así que el
`.env` gana para las claves que define.

**Señal ignorada.** La huella de `jlm_base` tomada justo antes salió vacía (0 líneas, por un
`group_concat_max_len` en otra sesión) y no se detuvo el proceso. Tampoco se verificó la base de destino
antes del comando destructivo.

**Qué se perdió.** Nada definitivo: no había datos de usuario (último `loglogin` del 2026-11-16) y todo
estaba en el dump tomado segundos antes.

**Recuperación (R1).**
1. Dump del estado dañado: `writable/backups/crear_base_incidente_20261120_175456/jlm_base_dañada.sql` (74 tablas).
2. `DROP DATABASE jlm_base`, `CREATE DATABASE jlm_base` (utf8mb4 / utf8mb4_unicode_ci) e importación de
   `writable/backups/crear_base_20261120_170915/jlm_base_completo.sql` (dump previo, 58 tablas).
3. Verificación: 58/58 tablas con mismas filas, `CHECKSUM` y `AUTO_INCREMENT` que `jlm_base_limpia`
   (copia intacta del mismo dump); `migrations` con 11 registros; `php spark migrate:status` con las 11
   migraciones y sus fechas originales.
4. Smoke completo de `social-events` contra `jlm_base`: OK (42 tests, 1308 assertions), 25 tablas iguales,
   14 PDFs idénticos; después, 58/58 tablas siguen iguales a la copia.
5. `jlm_base_limpia` verificada sin cambios (58 tablas, 11 migraciones) (N139).

**Efecto colateral útil.** Los 8 `down()` del batch 4 y 5 corrieron sin error (N133 comprobado).

**Auditoría del arnés del smoke.** `run.sh` no tenía el problema: lee la base de `$ROOT/.env` y la pasa
explícita a `mysql`/`mysqldump`; las pruebas usan el grupo `tests` por variables de entorno (el `.env` no lo
define) y los modelos el grupo `default` del `.env`, ambos la misma base. Todos los smokes anteriores
corrieron contra `jlm_base`, como se reportó.

**Lecciones y cambios.**
- N136: no se elige la base con variables de entorno; worktree con `.env` temporal (`OPERACIONES.md`).
- N137: antes de un comando destructivo, `php spark db:table --show` y abortar si la base no es la esperada.
- N138: `run.sh` imprime la base de destino y sus migraciones antes de tocar nada; `SmokeTrait` falla sin
  escribir si la app o las pruebas apuntan a otra base (`SMOKE_DB_ESPERADA`).
- Una verificación que devuelve vacío es una señal para detenerse, no para seguir.

## 2026-11-24 · Inicio de sesión real en `jlm_base` durante la fase (no causado por el smoke)

2026-11-24 20:49:36: inicio de sesión real del admin (id 18) desde ::1 (localhost) en jlm_base,
no causado por el smoke. No se pudo determinar el origen (¿usuario? ¿proceso automatizado?).
Las 57 tablas restantes intactas. No bloquea la fase.

Se detectó al comparar la huella de las 58 tablas de `jlm_base` tras el smoke de `social-events` (paso 3):
`loglogin` tenía una fila más (11 → 12; `AUTO_INCREMENT` 13 → 14). Las pruebas corren como `smoke_admin` y no
inician sesión por el formulario; la fila es anterior a las corridas del paso 3, y las comparaciones del arnés
(antes y después de cada corrida) dieron "ok" en las 25 tablas, `loglogin` incluida. Pendiente fuera de la
fase: confirmar quién entró; si no fue alguien del equipo, revisar procesos automatizados o accesos.

## 2026-11-26 · Segundo inicio de sesión real en `jlm_base` (no causado por el smoke)

2026-11-26 12:55:17: segundo inicio de sesión real del admin (id 18) en jlm_base, desde ::1 (localhost),
"Acceso exitoso". No causado por el smoke. Investigar origen (¿usuario? ¿proceso automatizado? ¿acceso no
autorizado?).

Se detectó al abrir F2-0b (2026-12-03): `loglogin` pasó de 12 a 13 filas (id 14) desde el cierre de la fase
`crear-base`. Con el del 2026-11-24 son dos inicios de sesión reales del admin 18 durante el trabajo; no
bloquean F2-0b, pero el patrón merece revisarse.

## 2026-12-19 · Fallos de seguridad heredados en Clientes y Base de datos (corregidos en F2-1)

No son incidentes de operación: son fallos del panel original que se encontraron al adaptar Clientes en F2-1.
Vienen de `427c786` y siguen en `main` (la rama del remoto) y en `social-events` hasta el merge de `base`.
Corregidos en `f61d2d3` y `5ed3423`.

| Fallo | Riesgo | Corrección | Prueba |
|---|---|---|---|
| `render_documento_nota` y `render_img_nota` concatenaban `?nombre=` a la ruta | Leer cualquier archivo del servidor (`?nombre=../../.env`: credenciales de la base) | Reciben el id; `realpath` + `basename` dentro de su carpeta y validación de sucursal; si no, 404 | `SmokeClientesBaseTest::testDocumentosYNotas` (documento con nombre `../../.env` → 404) |
| `get_documentos_cliente` sin filtro de cliente | `documentos_cliente` (la pestaña Documentos, comentada en la ficha pero con la ruta viva) devolvía los documentos de todos los clientes | Filtra por `idcliente` | Misma prueba (solo los del cliente) |
| Rutas de documentos, notas y contactos sin validar la sucursal | Un operador de otra sucursal veía, editaba o borraba documentos y notas por id | `SucursalFilter`: tipos `documento`, `nota`, `contacto` | Misma prueba (operador de la sucursal 2 sin acceso) |
| `Bdatabase::emptytable` | Vaciar (TRUNCATE) cualquier tabla desde la pantalla Base de datos | Endpoint y botón borrados | `SmokeClientesLimpiezaTest` (404) |

Pendiente: revisar si otras pantallas heredadas sirven archivos por nombre (mismo patrón) al adaptar sus módulos.
