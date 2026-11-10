# F0-C · Decisiones D1–D9 y esquema de datos propuesto

> Convenciones aplicadas (doc A): español, PK `id INT AUTO_INCREMENT`, prefijo `eventos_`, columna `sucursal`, `creado_en`/`actualizado_en`, `estado` como texto en MAYÚSCULAS con constantes en la Entity (patrón `Entities/Cliente.php`).
> FKs físicas **solo entre tablas nuevas**; hacia el núcleo, referencias lógicas con índice.
> Todo se crea con migraciones CI4 `up/down`; los datos semilla van dentro de migraciones (no hay Seeds).

---

## Decisiones

### D1 · Clientes → **reutilizar `usuarios2`** + tabla nueva de contactos

**Por qué:**
- `usuarios2` es una tabla limpia (11 columnas, ninguna de red). Lo ISP vive en tablas aparte.
- Ya es el "cliente" de todo el núcleo: `cotizaciones.idcliente`, `facturas.idcliente`, `operaciones.idcliente`, `calendar.id_cliente`, `logsistema.idcliente`, `notas`, `documentos`.
- `SucursalFilter` valida **cualquier** parámetro `id_cliente` contra `usuarios2` (`SucursalFilter.php:29`). Una tabla `eventos_clientes` aparte chocaría con ese filtro o exigiría otro nombre de parámetro en todo el módulo.
- Existe `ClienteModel` + `Entities/Cliente` (patrón nuevo, ya filtrado por sucursal) para extender.

**Adaptación:** migración que agrega a `usuarios2`: `tipo_persona` (`FISICA`/`MORAL`), `origen` (cómo llegó: recomendación, redes…), `notas`, `creado_en`. `cedula` se reutiliza como RFC (solo cambia la etiqueta en la vista de Eventos). `ZEROFILL` del `id` se conserva: el sistema muestra y enlaza ids como `000328` (`Entities/Cliente.php:10-12`); quitarlo es un cambio transversal fuera de alcance.

**Nuevo:** `eventos_clientes_contactos` (varios contactos por cliente: novia/novio, padres, coordinador de la empresa…).

**Pantallas:** Eventos tiene su propia lista y ficha de cliente. La ficha heredada `clientes/detalleuser` (con pestañas ISP) no se usa.

### D2 · Cotizaciones → **extender `cotizaciones`** con `id_evento`

**Por qué:** el módulo ya resuelve folio, items, totales, PDF, correo, aceptación y paso a factura (doc B §5). Duplicarlo crearía dos listas de cotizaciones.

**Adaptación:**
- `cotizaciones.id_evento` (nullable, índice). Las cotizaciones de eventos aparecen también en la lista general.
- `cotizaciones_items.origen` (`PRODUCTO` | `SERVICIO` | `PAQUETE`, default `PRODUCTO`) e `id_paquete` (nullable): `idproducto` deja de ser ambiguo.
- PDF/correo con plantillas `cotizacion_evento*` vía la extensión G3 (respaldo a `cotizacion*`).
- Al aceptar una cotización de evento: el evento pasa a `CONFIRMADO`, sus items se copian a `eventos_servicios_evento` y se genera el plan de pagos (D4) en lugar de una única factura.
- Se corrigen en el camino: `idcliente=328` e IVA `16` fijos (`Cotizaciones.php:847-848`), nombre fijo del PDF temporal, `new_sms` roto.

**Editor:** la pantalla de Eventos reutiliza el carrito de Cotizaciones (`addCarrito`, `save_update_cotizacion`) agregando la búsqueda en el catálogo de servicios y paquetes.

### D3 · Agenda → **una sola agenda: `calendar`**

- Nuevo `calendar_tipos` "Evento". Cada evento crea/actualiza/borra su fila en `calendar` (`calendar.id_evento`, nuevo).
- `eventos.id_calendar` guarda el vínculo inverso.
- Si se arrastra o renombra en la Agenda general, `Calendario::resize`/`update_title` propagan el cambio al evento (G4).
- La vista "Agenda de eventos" del módulo es la misma FullCalendar filtrada por `tipo = Evento`, con colores por estado.

### D4 · Pagos → **Finanzas: una factura por parcialidad**

- `eventos_plan_pagos` define parcialidades (anticipo, abonos, liquidación) con monto y fecha.
- Cada parcialidad genera una fila en `facturas` (`idcliente` = cliente del evento, `vencimiento` = fecha de la parcialidad, nueva columna `facturas.id_evento`).
- El cobro se registra con `Finanzas::addpago` → `operaciones` / `saldos`. Así cuenta en **Transacciones, Ingresos y Balance** sin código paralelo.
- Saldo del evento = total contratado − suma de `facturas.cobrado` del evento. Vencido = factura `No pagado` con `vencimiento < hoy`.
- **Requisito previo (D9):** retirar de `addpago`/`registrar_pago` la reactivación en MikroTik (`Finanzas.php:537`, `:930`, `:971`) y los cambios de `usuarios2.estado`/`tblavisouser.diapago`.
- Recibo PDF: plantilla `recibo_evento` (G3, `DocumentoPdf`).

### D5 · Archivos → **librería `Adjuntos` + tabla `archivos`** [APROBAR]

Mismo flujo que `Clientes.php:5215-5235` (`isValid` → `getRandomName` → `move`), pero:
- Destino `writable/uploads/eventos/<entidad>/` (no servido por Apache). Hoy `files/` es público.
- Descarga por `eventos/archivo?id=` con validación de permiso y sucursal.
- Lista blanca `pdf, jpg, jpeg, png`, límite configurable (`tblconfiguration.eventos_max_mb`, default 10).
- Tabla `archivos` polimórfica para reusarla después en otros módulos.

### D6 · Notificaciones → **fachada `Notificador`** [APROBAR]

`correo()` y `sms()` en `app/Libraries/Notificador.php`, con el código existente movido sin cambios de comportamiento (doc B §9). Cotizaciones pasa a usarlo. Recordatorios automáticos: comando `php spark eventos:recordatorios` (próximos pagos y seguimientos), plantillas `recordatorio_pago_evento` (correo) y `recordatorio_pago_evento_sms` (SMS).

### D7 · Auditoría → **`Model_log::insert_log` con `tipo = 'eventos'`**

Sin extensión. Texto con el id de la entidad, como el resto del sistema: `"Contrato generado - Evento ID: 12 - Contrato ID: 4"`. `idcliente` = cliente del evento → aparece en la bitácora del cliente.

### D8 · Sucursal

| Regla | Decisión |
|---|---|
| Nombre | `sucursal` (INT), como `cotizaciones`, `calendar`, `instalaciones`, `almacen`. (`idsucursal` solo existe en `gastos` y `formatos`) |
| Dónde es obligatoria | `eventos` (tabla raíz). Hijas (`eventos_servicios_evento`, `eventos_contratos`, `eventos_plan_pagos`, `eventos_seguimientos`) heredan por `id_evento` y se filtran con JOIN a `eventos` |
| Catálogos | `eventos_servicios`, `eventos_paquetes`, `eventos_categorias`, `eventos_tipos`: **globales** (igual que `productos_tools`, `calendar_tipos`) |
| Clientes | `usuarios2.sucursal` (ya filtrado por `ClienteModel`) |
| Filtro | `FiltroSucursal::aplicar($builder, 'e.sucursal')` en **toda** consulta operativa; `SucursalFilter` con el tipo `evento` para ids por URL (G2) |

### D9 · Limpieza telecom

Inventario completo y acción propuesta al final de este documento.

---

## Esquema

### Tablas nuevas

```sql
-- Catálogos (globales)
eventos_categorias      (id PK, nombre VARCHAR(80), activo TINYINT DEFAULT 1)
eventos_tipos           (id PK, nombre VARCHAR(80), color VARCHAR(20), activo TINYINT DEFAULT 1)
                        -- semilla: Boda, XV años, Bautizo, Cumpleaños, Corporativo, Graduación

eventos_servicios       (id PK, id_categoria INT FK→eventos_categorias, nombre VARCHAR(150),
                         descripcion TEXT, unidad VARCHAR(30), precio DECIMAL(12,2), costo DECIMAL(12,2),
                         activo TINYINT DEFAULT 1, creado_en DATETIME, actualizado_en DATETIME)
eventos_paquetes        (id PK, nombre VARCHAR(150), descripcion TEXT, precio DECIMAL(12,2),
                         activo TINYINT DEFAULT 1, creado_en DATETIME, actualizado_en DATETIME)
eventos_paquetes_servicios (id PK, id_paquete INT FK→eventos_paquetes ON DELETE CASCADE,
                         id_servicio INT FK→eventos_servicios, cantidad DECIMAL(10,2) DEFAULT 1)

-- Clientes
eventos_clientes_contactos (id PK, id_cliente INT (→usuarios2.id) INDEX, nombre VARCHAR(150),
                         rol VARCHAR(60), telefono VARCHAR(50), correo VARCHAR(150),
                         principal TINYINT DEFAULT 0, creado_en DATETIME)

-- Eventos
eventos                 (id PK, id_cliente INT (→usuarios2.id) INDEX, id_tipo INT FK→eventos_tipos,
                         nombre VARCHAR(200), fecha_inicio DATETIME, fecha_fin DATETIME,
                         lugar VARCHAR(200), direccion VARCHAR(300), invitados INT,
                         estado VARCHAR(15) DEFAULT 'PROSPECTO',   -- PROSPECTO|COTIZADO|CONFIRMADO|REALIZADO|CERRADO|CANCELADO
                         id_responsable INT (→login.id) INDEX, id_calendar INT (→calendar.id),
                         total_contratado DECIMAL(12,2) DEFAULT 0, notas TEXT,
                         sucursal INT INDEX, creado_por INT (→login.id),
                         creado_en DATETIME, actualizado_en DATETIME,
                         INDEX (estado, fecha_inicio))
eventos_servicios_evento (id PK, id_evento INT FK→eventos ON DELETE CASCADE,
                         id_servicio INT NULL FK→eventos_servicios, id_paquete INT NULL FK→eventos_paquetes,
                         descripcion VARCHAR(300), cantidad DECIMAL(10,2), precio DECIMAL(12,2),
                         subtotal DECIMAL(12,2), id_cotizacion INT NULL (→cotizaciones.id))

-- Contratos
eventos_contratos       (id PK, id_evento INT FK→eventos, id_cotizacion INT (→cotizaciones.id),
                         fecha DATE, estado VARCHAR(15) DEFAULT 'BORRADOR',  -- BORRADOR|ENVIADO|FIRMADO|CANCELADO
                         html MEDIUMTEXT,            -- copia congelada del contrato generado
                         id_archivo_firmado INT NULL FK→archivos, firmado_en DATETIME NULL,
                         creado_por INT (→login.id), creado_en DATETIME)

-- Cobranza
eventos_plan_pagos      (id PK, id_evento INT FK→eventos ON DELETE CASCADE, numero INT,
                         concepto VARCHAR(100), monto DECIMAL(12,2), fecha_vencimiento DATE,
                         id_factura INT NULL (→facturas.id) INDEX,
                         estado VARCHAR(12) DEFAULT 'PENDIENTE',   -- PENDIENTE|PAGADO|CANCELADO (VENCIDO se calcula)
                         creado_en DATETIME)

-- CRM
eventos_seguimientos    (id PK, id_cliente INT (→usuarios2.id) INDEX, id_evento INT NULL FK→eventos,
                         tipo VARCHAR(15),      -- LLAMADA|WHATSAPP|CORREO|VISITA|NOTA
                         descripcion TEXT, fecha DATETIME, proximo_contacto DATETIME NULL,
                         estado VARCHAR(10) DEFAULT 'PENDIENTE',   -- PENDIENTE|HECHO
                         id_usuario INT (→login.id) INDEX, creado_en DATETIME,
                         INDEX (estado, proximo_contacto))

-- Archivos (genérica, D5)
archivos                (id PK, entidad VARCHAR(40), id_entidad INT, nombre_original VARCHAR(255),
                         nombre_guardado VARCHAR(255), ruta VARCHAR(255), mime VARCHAR(100), tamano INT,
                         sucursal INT, id_usuario INT (→login.id), creado_en DATETIME,
                         INDEX (entidad, id_entidad))
```

Soft-delete: **no**. El base no lo usa; los registros de negocio se cancelan por `estado` (`CANCELADO`), como `cotizaciones.estado = 2`.

### Tablas del núcleo que se adaptan

| Tabla | Cambio | Motivo |
|---|---|---|
| `usuarios2` | `+ tipo_persona VARCHAR(10)`, `+ origen VARCHAR(60)`, `+ notas TEXT`, `+ creado_en DATETIME` | D1 |
| `cotizaciones` | `+ id_evento INT NULL` + índice | D2 |
| `cotizaciones_items` | `+ origen VARCHAR(10) DEFAULT 'PRODUCTO'`, `+ id_paquete INT NULL` | D2 |
| `calendar` | `+ id_evento INT NULL` + índice | D3 |
| `facturas` | `+ id_evento INT NULL` + índice | D4 |

### Datos semilla (migraciones)

| Qué | Detalle |
|---|---|
| Permisos (`permiso`) | Padre `EVENTOS` (tipo 1, `clase` `fas fa-glass-cheers`). Menú: `EVENTOS_AGENDA`, `EVENTOS_LISTA`, `EVENTOS_CLIENTES`, `EVENTOS_CATALOGO`, `EVENTOS_CONTRATOS`, `EVENTOS_COBRANZA`, `EVENTOS_SEGUIMIENTOS`, `EVENTOS_REPORTES`. Especiales (`tipo 0, activo 2`): `EVENTOS_CANCELAR`, `EVENTOS_DESCUENTOS`. Widgets (`tipo 0, activo 3`): `WIDGET EVENTOS PROXIMOS`, `WIDGET EVENTOS POR COBRAR` |
| Asignación | `login_permiso` del admin (id 18): `1` en el padre, `3` en hijos y widgets (mismo esquema que hoy) |
| Widgets | Agregar las 2 claves a la lista fija de `Index::home` (`Index.php:58-70`) y `Dashboard::get_data` (`Dashboard.php:65-77`) + bloque en `dashboard/home.php` |
| Plantillas (`formatos`, por sucursal) | `cotizacion_evento`, `cotizacion_evento_pie`, `cotizacion_evento_mail` (2), `contrato_evento`, `recibo_evento`, `recordatorio_pago_evento` (2), `recordatorio_pago_evento_sms` (3) |
| `calendar_tipos` | `Evento` |
| `tblconfiguration` | `eventos_anticipo_pct` = 50, `eventos_dias_recordatorio` = 3, `eventos_max_mb` = 10 |
| Demo | 3 categorías, ~8 servicios (luz y sonido, banquetería, fotografía, decoración), 2 paquetes |

### Relaciones

```
usuarios2 ─< eventos_clientes_contactos
usuarios2 ─< eventos >─ eventos_tipos
eventos ─< eventos_servicios_evento >─ eventos_servicios / eventos_paquetes
eventos ─< cotizaciones (id_evento) ─< cotizaciones_items
eventos ─< eventos_contratos ─ archivos (firmado)
eventos ─< eventos_plan_pagos ─ facturas (id_factura) ─< operaciones / saldos
eventos ── calendar (id_calendar / calendar.id_evento)
usuarios2 ─< eventos_seguimientos >─ eventos
login ─< eventos (id_responsable, creado_por), eventos_seguimientos (id_usuario)
(── lógica hacia núcleo · FK física solo entre tablas eventos_*/archivos)
```

---

## D9 · Inventario telecom y acción propuesta

**Criterio:** se elimina si no aporta a Eventos y nada que se conserve lo usa (o el uso se retira en la misma migración/commit). Cada eliminación de tabla lleva `down()` que la recrea vacía con su definición original.

### Tablas (todas vacías en `jlm_base`)

| Tabla | Qué es | ¿Quién la usa hoy? | Acción |
|---|---|---|---|
| `server` | Routers MikroTik | Clientes, Dashboard, Model_selectores, Model_sms, SucursalFilter (`router`) | Eliminar + retirar usos |
| `emisores` | Antenas/AP | Dashboard, Index, Clientes, Sms, Model_selectores | Eliminar + retirar usos |
| `ipv4` | Redes IP | Model_clientes (ficha ISP) | Eliminar + retirar usos |
| `traficodata` | Tráfico por cliente | Model_dashboard | Eliminar + retirar widget |
| `olt_onus`, `olt_model`, `olt_trafic`, `olt_vlan`, `gpon_model_service_profile` | Fibra/OLT | Model_selectores, SucursalFilter (`onu`) | Eliminar + retirar usos |
| `tblsucursalesnodo` | Nodo → sucursal | FiltroSucursal::permiteNodo, Model_* | Eliminar + retirar `permiteNodo` |
| `tblservicios`, `tblserviciosvoip`, `perfiles`, `perfilesvoip` | Servicios y planes ISP | Model_clientes, Model_servicios, Model_finanzas*, Model_dashboard, SucursalFilter (`servicio`) | Eliminar + retirar usos (Servicios queda solo con "Personalizado") |
| `timeout` | Contadores de equipos | Sistema (perfil) | Eliminar + retirar uso |
| `streaming`, `streaming_tipo` | Servicio streaming | Model_selectores | Eliminar + retirar usos |
| `tbldatauserprivate` | Credenciales de equipo del cliente | Model_clientes | Eliminar + retirar usos |
| `geocercas` | Cobertura de red | Clientes (mapa) | Eliminar + retirar usos |
| `alquileres` | Renta de equipos (módem) | Model_clientes, Model_finanzas_facturacion, Model_servicios | Eliminar + retirar usos |
| `instalaciones`, `materiales` | Instalación de servicio ISP | Calendario, Clientes, Formatos | Eliminar + retirar usos (la agenda pasa a eventos) |
| `ticket`, `soporte`, `departamentos` | Tickets de soporte (módulo eliminado) | Clientes, Calendario, Formatos, Model_dashboard | Eliminar + retirar usos |
| `tblavisouser` | Corte/aviso/día de pago por cliente ISP | Model_clientes, Model_finanzas_facturacion, Model_cotizaciones | **Eliminar** + retirar usos (el día de pago no aplica; el plan de pagos lo sustituye) |
| `afip` | Factura electrónica Argentina | Clientes, Editor_plantillas | Eliminar + retirar usos |
| `tmpfactura`, `lista_facturas`, `lista_factura_por_mes` | Facturación recurrente mensual | Model_facturacion, Model_finanzas* | **Revisar en F1**: se conservan si Finanzas los necesita para facturas libres; se eliminan si solo sirven al ciclo mensual ISP |

### Columnas

| Columna | Acción |
|---|---|
| `login.nodo` | Eliminar (y quitarla de `allowedFields` en `UsuarioModel.php:21` y de los formularios de usuario) |
| `gastos.idnodo` | Eliminar |
| `almacen.mac_producto` | Eliminar (queda `serial_producto`) |
| `usuarios2.pasarela`, `usuarios2.codigo` | Conservar (pasarela de pago / referencia, no telecom) |

### Código

| Elemento | Acción |
|---|---|
| Controladores `Fiber`, `Gestion_red`, `Herramientas`, `Herramientas_mikrotik`, `Streaming`, `Game`, `Ticket`, `Estadisticas` + sus modelos (`Model_fiber`, `OltModel`, `Model_gestion_red`, `Model_streaming`, `Model_game`, `Model_ticket`, `Model_trafico`, `DTO/OltListado`) y vistas (`fiber/`, `gestion_red/`, `streaming/`, `game/`, `tickets/`, `movies/`) | Eliminar |
| `Concesionarios`, `Sindicatos`, `Listas` (+ vistas) | Eliminar: sus permisos (`LISTA_CONCESIONARIO`, `LISTA_SINDICATO`, `REPORTE_SOCIOS`) no existen en `jlm_base`, hoy solo responden "acceso denegado" |
| Librerías `Snmp`, `Class_oids`, `Class_connet`; claves `mikrotik*`/`cmts*` de `Config/Integraciones.php` | Eliminar |
| `cron/` telecom (accounting, cortes, desconexion_conexion, online_offline*, ping_*, emisores_alerta_app, verificacion*, funciones_*), `scripts/` (OLT), `sh/`, `grafico/` | Eliminar. Se conservan `backup*.php`, `reiniciar_cumpleanios.php` |
| `Finanzas::addpago` / `registrar_pago` | Retirar bloques RouterOS y cambios de estado ISP (`:537`, `:930`, `:971`) |
| `Dashboard` / `Index::home` / `dashboard/home.php` | Retirar widgets de emisores, tráfico, clientes online/conectados, tickets |
| `Model_selectores` | Retirar funciones de OLT, perfiles, streaming, servers, emisores |
| `SucursalFilter` | Retirar tipos `onu`, `router`, `servicio`, `ticket`, `instalacion` y sus rutas; agregar `evento` |
| `FiltroSucursal::permiteNodo` | Eliminar |
| `Clientes.php` (≈5 300 líneas, 140 referencias ISP) | **Decisión pendiente (ver resumen):** limpiar la ficha heredada o retirarla y dejar como pantalla de clientes la de Eventos |
| Plantillas en `formatos` | Eliminar `avisocorte`, `avisopantalla`, `instalacion`, `afip`, `dian` (factura Colombia), `tlnotificacion`, `tlfactura` y las de pago recurrente si D4 no las usa |
| Permisos en `permiso` | Eliminar `INSTALACIONES` (91), `ACEPTAR_INSTALACION` (108), `MAPA_CLIENTES` (9), `Servicios > Personalizado` se revisa en F1 |

### Orden de migraciones propuesto para F1

1. `LimpiezaTelecomCodigo` (commit de código: retiro de usos compartidos, sin tocar BD).
2. `LimpiezaTelecomTablas` (drop de tablas y columnas; `down` las recrea vacías).
3. `AdaptarNucleoEventos` (columnas nuevas en `usuarios2`, `cotizaciones`, `cotizaciones_items`, `calendar`, `facturas`).
4. `CrearTablasEventos` (tablas `eventos_*` y `archivos`).
5. `PermisosEventos` (permisos + asignación al admin).
6. `PlantillasEventos` (formatos, `calendar_tipos`, `tblconfiguration`).
7. `DemoEventos` (catálogo de ejemplo; `down` lo borra).

---

## Pendientes por fase (actualizado tras F2-0a1, commit `957e110`)

Estrategia vigente desde F2: **adaptar los módulos del núcleo en su lugar** (Clientes, Servicios, Calendario, Cotizaciones, Finanzas, Almacén, SMS, Formatos, Ajustes, Reportes) y borrar solo lo ISP. No se crean `Clientes_eventos` ni `Catalogo`. Orden: código primero, tablas al final (a5).

### Hecho en F2-0a1 (`957e110`)

Borrados `Herramientas`, `Herramientas_mikrotik`, `Api`, `Rutas`, `Model_trafico`, crons `facturacion`/`funciones_facturacion`/`reiniciar_fallos`, `cron/ElephantIO`, Servicios Internet/Voz, claves `mikrotik*`/`cmts*` de `Integraciones`. Sin cambios en BD.

### F2-0a2 · Calendario, Formatos, Ajustes, SMS/Oxxo, `Model_selectores`, `Class_permiso_sucursal`

- `historial_personal/miperfil.php:339`: redirección a `/herramientas` (ruta de la instalación original) → ruta válida.
- Migas de pan `/herramientas` y `/herramientas/#ajustes` en 6 vistas de Ajustes (`facturacion`, `log`, `sms`, `sucursal/utils/edit_sucursal`, `tickets`, `zonas`).
- `Model_selectores` 531-535 (`id_mikrotik` en `get_planes_by_nodo`) y demás funciones ISP (nodos, emisores, planes, zonas, departamentos, `get_planes` que usa `Ajustes:931`).
- `ajustes/sms/sms.php:301` (`.mikrotikcode`) y segmentación de SMS/Oxxo por nodo y emisor.
- 5 mosaicos de Ajustes a URLs muertas (`#ajax/ajustes?action=…`): Crontab, Servidor, Migrar, **Freeradius** (ISP, se borra), Licencia (decidir).
- `SucursalFilter`: quitar el tipo `servicio` (sin rutas desde a1).
- `FiltroSucursal::permiteNodo`: retirar si ya no tiene llamadas.
- `Class_permiso_sucursal::get_permiso_sucursal_almacen`: dejar de usar `tblsucursalesnodo` (filtrar por `sucursal`).
- Calendario: quitar soportes, instalaciones y tickets; `getAll_search` sin INNER JOIN a `tblservicios`/`tblavisouser`.
- Formatos: `get_cliente` sin INNER JOIN a `tblservicios` (también lo usan SMS y Oxxo); quitar serie de antena, materiales y tickets.

### F2-0a3 · Finanzas y Cotizaciones (sin corregir R3, que va en F4)

- Borrar `cotizaciones/detalleuser.php` completo (código muerto: no se renderiza e incluye `clientes/tabs/*`, que no existe).
- `Model_cotizaciones`: `get_all_planes`, `get_all_planes_by_id`, `get_user_data`, `new_tblavisouser`, `update_config_client`, `getAll_search`.
- `Model_finanzas`: funciones unidas a `tblservicios`/`tblavisouser`/`perfiles`/`server`; promesas (`credito`, `tipopago` 3); `update_tmp`.
- `Model_finanzas_facturacion`: `get_planes_cliente`, `tmpfactura`, alquileres, configuración `tblavisouser`.

### F2-0a4 · Clientes (limpiar y adaptar, no borrar)

- `Clientes.php`: 13 líneas `mikrotik`, 34 `RouterOS`, llamadas a `herramientas/*` y `herramientas_mikrotik/*` (líneas 669, 681, 748, 778, 782, 900-955), `get_planes`.
- `Views/clientes/`: `modal_ping`, `modal_trafico`, `view.php`, migas de pan de `nuevo_cliente.php`.
- `Model_clientes` y `Model_ticket`: limpiar o borrar; `Clientes_facturacion`: limpiar.
- Conservar `clientes/searchcliente` (buscador global, Cotizaciones, Calendario, Formatos) y la ficha base.
- Quitar `pear2/net_routeros` de `composer.json` (tras limpiar `Clientes.php` y `Oxxo.php`).

### F2-0a5 · Migración de tablas ISP

Tablas (19 de D9 + `tmpfactura`, `zonas`, `credito`, `tipodocumento`, `usuarios`, `agenda`), columna `almacen.mac_producto`, 27 ajustes ISP de `tblconfiguration`, `calendar_tipos` ISP, plantillas ISP (`down()` las reinserta desde snapshot embebido), permisos ISP con `activo = 0`.

### Incidente registrado (F1, corregido al iniciar F2)

El smoke de F1 usó ids fijos (999901, 999902): `usuarios2` quedó con `AUTO_INCREMENT = 999903` y `facturas`, `cotizaciones`, `calendar`, `operaciones` con contadores entre 11 y 14 estando vacías. Se respaldaron (`backup_<tabla>_20261109_210024.sql`), se verificó la restauración y se regresaron a 1. El arnés actual no usa ids fijos y restaura el `AUTO_INCREMENT` exacto. Va también al README de F10 ("Incidentes y lecciones aprendidas").
