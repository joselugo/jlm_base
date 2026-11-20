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

## Pendientes por fase (actualizado tras F2-0a-reparacion-ajax, commits `f2ef707` y `0a6ead1`)

Inventario de qué queda como base reutilizable y qué es de Eventos: `docs/eventos/BASE_LIMPIA.md`.

Estrategia vigente desde F2: **adaptar los módulos del núcleo en su lugar** (Clientes, Servicios, Calendario, Cotizaciones, Finanzas, Almacén, SMS, Formatos, Ajustes, Reportes) y borrar solo lo ISP. No se crean `Clientes_eventos` ni `Catalogo`. Orden: código primero, tablas al final (a5).

Etiquetas: **[BASE]** = aporta a la base limpia (reutilizable por cualquier rubro); **[EVENTOS]** = específico del módulo de Eventos. Toda la limpieza F2-0a1…a5 es [BASE].

### [BASE] Hecho en F2-0a1 (`957e110`)

Borrados `Herramientas`, `Herramientas_mikrotik`, `Api`, `Rutas`, `Model_trafico`, crons `facturacion`/`funciones_facturacion`/`reiniciar_fallos`, `cron/ElephantIO`, Servicios Internet/Voz, claves `mikrotik*`/`cmts*` de `Integraciones`. Sin cambios en BD.

### [BASE] Hecho en F2-0a2 (`2a5eb6b`)

- **Calendario:** sin soportes, instalaciones ni tickets (10 funciones de `Model_calendario`, ramas de `resize`/`update_title`). `get_clientes_search`/`getAll_search` sin JOIN ISP y con corrección de SQLi (escape + filtro de sucursal + permiso `AGENDA` o `LISTA_RAZON_SOCIAL`).
- **Formatos:** solo queda Carta de adeudo (caso 8). Borrados los formatos ISP (1-5, 7, 11), los de cámaras (6, 9, 10), la tabla de tickets, `get_tickets_json` y, en `Model_formatos`, `get_serie_antena`, `getAll_tickets`, `get_materiales_cliente`, `get_accesorios_cliente`, `get_cliente_install`, `get_cliente`, `get_serie_modem` y `get_servicios_cliente`.
- **Ajustes:** fuera zonas, departamentos de tickets y cambios masivos (métodos, vistas y funciones de `Model_configuracion`); sucursales sin nodos (`Model_sucursal::get_sucursal_nodos`, `Model_ajustes::save_nodo_sucursal`/`delete_nodo_sucursal`, `Model_configuracion::delete_relacion_sucursal_nodo`); Facturación sin reconexión, facturar suspendidos ni SMS al suspender; 15 mosaicos fuera (12 `#ajax` muertos + Tickets, Cambios masivos, Ubicaciones).
- **SMS / Oxxo:** sin grupos por router/emisor (`get_all_nodos_sms`, `get_all_emisores_sms` borradas); sucursal del SMS desde `usuarios2`. Oxxo sin bloque MikroTik comentado, sin `use RouterOS` y sin 7 métodos SMS duplicados; `Model_oxxo::get_data_servicios` borrado.
- **Reportes:** solo `balance`, `get_balance` y `get_all_gastos_por_tipo`; `Model_reportes::get_all_reportes` borrado.
- **Librerías:** `SucursalFilter` sin tipo `servicio`; `FiltroSucursal` sin `permiteNodo`; `Class_permiso_sucursal` sin `get_permiso_sucursal_ticket`, `get_permiso_nodo` ni `get_permiso_sucursal_server`; `Model_selectores::get_planes` borrada.
- **Hallazgos N2 cerrados:** `miperfil.php:339`, migas `/herramientas` en Ajustes, `sms.php:301` (`.mikrotikcode`), 12 mosaicos muertos.

### [BASE] Hecho en F2-0a3 (`25668a7`)

- **Finanzas:** sin JOIN a `tblservicios`/`server`/`perfiles`/`tblavisouser` ni parámetro `$nodo` en `get_lista_facturas`, `buscar_cliente`, `get_operaciones_registradas_hoy(_reporte)`, `get_transacciones`, `get_operaciones_registradas_reporte`, `get_estadisticas`; sin selectores Nodo/Router en Facturas, Transacciones y Pagos registrados hoy.
- **Promesas de pago** (`tipopago` 3, tabla `credito`): 4 funciones de `Model_finanzas`, `agregar_pago_listapromesa`, `nav_promesas`, opción "Promesa" y chequeos en `addpago`/`viewuser`. `tipopago` 1 y 2 sin cambio.
- **Recibo POS:** `{corte}` (de `tblavisouser.diapago`) se imprime vacío; `// TODO F6`.
- **`viewuser`:** sin `update_tmp` (`tmpfactura`); al anular/eliminar/editar factura el producto siempre vuelve a almacén.
- **`get_id_operacion`:** impuesto desde `facturas.impuesto` (antes `tblavisouser`).
- **Cotizaciones:** sin planes de internet en el carrito; borrado el submódulo muerto de clientes (24 métodos que usaban `$this->model_clientes` sin inicializar, 31 funciones de `Model_cotizaciones`, `cotizaciones/tabs/` (7), `detalleuser.php`, `error_acceso_denegado_cliente.php`, 9 rutas de `SucursalFilter`). `// TODO F4: R3` en `idcliente=328`, IVA 16 y PDF temporal con nombre fijo.
- **`Views/errors/finanzas/`** (copias viejas sin render) borradas; `Model_selectores::get_all_nodos` borrada.
- **Correcciones al plan:** `Model_cotizaciones` conserva 22 funciones vivas (no 34; error de conteo). `reporte.php` nunca mostró columnas Nodo/Plan (solo venían en la consulta). `get_id_operacion`: el campo `impuesto` no lo leen sus 4 llamadores; N33 probado al nivel del modelo (`NULL` → `'SI'`).
- **Efectos laterales:** "Restablecer" de Transacciones ya no falla (usaba `slnodo` inexistente); el buscador de Registrar pago vuelve a funcionar (fallaba en MySQL 8 solo por `se.nodo`); `run.sh` protege toda `files/pdfs/` (14 archivos fuera de git).

#### Reasignaciones N8 (función → fase, motivo)

| Función o elemento | Fase | Motivo |
|---|---|---|
| `Model_selectores::get_all_nodos` | — | Borrada en a3 (sus 2 llamadas en Finanzas se quitaron) |
| `Model_selectores::get_all_nodos_by_usuario` | — | Borrada en a4 (`1221486`) |
| `Class_permiso_sucursal::get_permiso_sucursal_nodo` | — | Borrada en a4 |
| `Model_finanzas::get_max_fecha_pago`, `get_proxima_facturacion` (+ `check_facture`, no inventariada) | — | Borradas en a4 (único llamador: `Clientes_facturacion`, borrado) |
| `Model_finanzas_facturacion` | — | a4: quedan `insert_items_factura`, `update_batch_almacen`, `get_data_cliente` (Finanzas); borradas 10 ISP + 10 sin llamadores (D1) |
| `Model_selectores::get_planes_by_nodo`, `get_departamentos`, `get_all_servicios_by_cliente`, `get_all_zonas`, `get_all_antenas_amisoras`, `get_perfiles_void`, `get_nodos_por_sucursal` | — | Borradas en a4 |
| `Model_configuracion::get_departamentos`, `get_cron_pantalla`, `get_cron_factura`, `get_cron_corte` | — | Borradas en a4 |
| `Model_reportes` (9 funciones de tickets y reportes de campo) | — | Borradas en a4 (sin llamadores). `get_all_reportes` ya se había borrado en a2 (N53) |
| `Model_log::get_all_log_by_clientes` | — | a4: reemplazada por `Model_log::get_log_cliente` (D5) |
| `Clientes::searchcliente` | — | a4: mismo endpoint, reescrito (N46); consumidores sin cambios |
| Selector "Tipo" de `calendario/index.php:153-158` (6 opciones ISP) | F3 | Se rehace con `calendar_tipos` (tipo "Evento") |
| `get_all_nodos_sms`, `get_all_emisores_sms`, `get_planes` | — | Borradas en a2 (sin llamadores) |

### [BASE] Hecho en F2-0a3-fix-groupby (`00cec4e`) · Defectos previos ONLY_FULL_GROUP_BY

No eran ISP ni los causó a3: en MySQL 8 (`ONLY_FULL_GROUP_BY`) estas consultas fallaban en cuanto había datos. Se corrigieron con `ANY_VALUE` (opción A) sin cambiar su resultado (N38): la prueba compara contra `Model_finanzas` de `70c2788` ejecutado sin ese modo (solo en la sesión de la prueba) y da Facturas 4=4, Reporte 3=3, Estadísticas 1=1. Exactamente 6 usos de `ANY_VALUE`, todos en `Model_finanzas`.

- **No determinismo preservado:** con una factura de 2 saldos, `get_lista_facturas` toma cualquier fila del grupo (igual que antes del modo). **Para F6:** si Eventos cobra en parcialidades, sumar los saldos (eso sí cambia el resultado).
- `get_operaciones_registradas_hoy_reporte` (sin `GROUP BY`, duplica filas con varios saldos) y `get_estadisticas2` no se tocaron; el segundo va al barrido.

### [BASE] Barrido ONLY_FULL_GROUP_BY (`92bcfda`, solo reporte)

Detalle en `docs/eventos/D_barrido_only_full_group_by.md`. Se ejecutaron todas las consultas agrupadas de `app/` (solo hay en `app/Models`). **No queda ninguna consulta viva y no ISP que falle.**

| Consulta que falla | Motivo | Fase |
|---|---|---|
| `Model_clientes::get_all_search`, `get_all_clientes_ips` | Columnas ISP (`se.nodo`, `t.id`) | Cerrado en a4: `get_all_search` reescrita sin `GROUP BY`; `get_all_clientes_ips` borrada |
| `Model_ticket::get_tickets_unanswered/answered/closed` | `z.zona` (ISP); sin llamadores | Cerrado en a4 (`Model_ticket` borrado) |
| `Model_almacen::get_productos_agrupado` | `p.id` no agregado; su única llamada está comentada | Código muerto: borrar al adaptar Almacén |
| `Model_finanzas::get_estadisticas2` | Además, error de sintaxis; sin llamadores | Código muerto: borrar al tocar `Model_finanzas` (F6) |

| Pantalla | Función | Columna que falla |
|---|---|---|
| Finanzas > Facturas (listado) | `Model_finanzas::get_lista_facturas` | `s.monto` (de `saldos`) |
| Reporte PDF de Transacciones | `Model_finanzas::get_operaciones_registradas_reporte` | `s.monto` |
| Estadísticas de pagos | `Model_finanzas::get_estadisticas` | `tabla.fecha_pago` (la consulta de `HEAD` falla igual) |

### [BASE] Hecho en F2-0a4 (`1221486`) · Clientes limpio (no borrado)

- **`Clientes.php`:** 136 → 31 métodos (5,502 → 998 líneas). Quedan lista, ficha, alta, edición, retiro, baja, `searchcliente`, `mihistorial`, documentos y notas, bitácora y mensajes. Borrados ~75 métodos ISP (instalaciones, servicios/VoIP/recurrentes, IPv4, herramientas, colas, MAC, suspender/activar, tickets, mapas y geocercas, `to_print`/`show`) y ~30 del producto "socios" (claves y vistas inexistentes).
- **`searchcliente` reescrito (N46, D7):** exige `LISTA_CLIENTES`; término escapado por Query Builder (antes concatenado: inyección SQL); `FiltroSucursal(u.sucursal)`; solo `usuarios2`, sin `GROUP BY`; busca por nombre, móvil y correo; límite 20; mismas 10 claves (`nodo` vacío).
- **`tblavisouser` fuera del código de Clientes (D4):** avatar = iniciales + color `md5((int) id)` (`usuarios2.id` es ZEROFILL); ficha y retiro sin JOIN; el alta ya no crea la fila (formulario de un solo paso, sin facturación/avisos/AFIP). La tabla se elimina en a5.
- **Bitácora (D5):** `Model_log::get_log_cliente($id)` reemplaza a `get_all_log_by_clientes` (exigía servicio ISP).
- **Borrados completos:** `Clientes_facturacion` (D1; pestaña Facturación de la ficha → se reconstruye por evento en F6), `Model_ticket`, 39 vistas de `Views/clientes` (quedan 12, incluida `oxxo_pay.php` de Oxxo).
- **Modelos:** `Model_clientes` 165 → 29 funciones; `Model_finanzas_facturacion` 23 → 3; `Model_selectores` −8; `Model_configuracion` −4; `Model_reportes` −9; `Model_finanzas` −3; `Class_permiso_sucursal` −1. `Oxxo`, `Sms`, `Formatos` sin `Model_clientes`. `SucursalFilter` −29 rutas.
- **Composer (D6):** fuera `pear2/net_routeros`, `cache_shm`, `console_color`, `net_transmitter` (0 versiones cambiadas en el lock).
- **Defectos previos corregidos al limpiar:** `delete_join_facturas_items` (ver incidentes); log después del `return` en baja y retiro; retiro imposible sin servidor ISP; ficha imposible sin fila en `tblavisouser`; `get_log_json` sin escapar; id vacío → `WHERE ... IS NULL`.
- **PHPStan:** baseline 61 → 46 entradas, 589 → 391 ocurrencias, 0 nuevas.

### F2-1 · Adaptar Clientes (pendientes que deja a4)

- `Clientes::dowload_doc` ya estaba roto antes de a4: usa `$this->model_socios` y `$this->permiso_sindicato`, que no existen. La pestaña Documentos de la ficha está comentada desde antes de F2. Arreglar al habilitar documentos.
- `retirar_cliente` no tiene botón en la lista: la función JS existe pero nada la llama. Engancharla al adaptar la ficha.
- Ficha: datos privados (`tbldatauserprivate`: Netflix, cámaras, cableado, WISP...) siguen leyéndose y mostrándose. a5 conservó la tabla como [BASE]; en F2-1 se decide qué campos sirven a Eventos.
- `usuarios` (D2, se conservó en a5): `Bdatabase::new_campo`/`delete_campo` hacen `ALTER TABLE usuarios`, aunque la pantalla lista los campos de `usuarios2` (defecto previo). Decidir con los campos personalizados del cliente y, si deja de usarse, borrar la tabla.
- Aplicar el stash `F2-wip Eventos_clientes` con su mini-inventario.

### F2-2 · Servicios

- `tmpfactura` y `alquileres` (D1, se conservaron en a5): su único uso vivo es `Model_servicios::get_productos_otros` (6 subconsultas), llamado desde `Servicios::index` (Personalizado). Quitar el uso y borrar las 2 tablas.

### Fase de Almacén

- `almacen.mac_producto` (D3, se conservó en a5): uso vivo en el formulario, el listado y la importación CSV de Almacén, `Model_finanzas:233` y `Model_selectores:362/440`. Quitar los usos y la columna (queda `serial_producto`).

### Fase SMS

- `Model_sms::get_all_log_by_clientes`: duplicado sin llamadores (une `tblservicios`). Borrar al tocar SMS.

### [BASE] Hecho en F2-0a5 (`4514e08`) · Tablas y configuración ISP

Migración `2026-11-16-100000_LimpiezaTelecomA5` (batch 5). `down()` recrea las tablas vacías con su `SHOW CREATE TABLE` literal y reinserta ajustes, plantillas y tipos con su id original. Probada con `up → rollback → up` sobre `jlm_base`: tras el rollback, `CHECKSUM` de `tblconfiguration`, `formatos`, `calendar_tipos` y `permiso` igual al previo y 20/20 DDL iguales. Respaldo previo `writable/backups/a5_20261116_232955/` (24 dumps), restaurado y verificado en una base temporal.

- **[ISP] Tablas borradas (20):** `server`, `emisores`, `ipv4`, `traficodata`, `tblsucursalesnodo`, `tblservicios`, `tblserviciosvoip`, `perfiles`, `perfilesvoip`, `geocercas`, `instalaciones`, `materiales`, `ticket`, `soporte`, `departamentos`, `tblavisouser`, `afip`, `zonas`, `credito`, `agenda`. Todas tenían 0 filas salvo `agenda` (4 filas, copia de los tipos ISP de `calendar_tipos`, sin uso en código).
- **[BASE] Tablas conservadas:** `tbldatauserprivate` (ficha del cliente, se revisa en F2-1), `tipodocumento` (documentos del cliente), `cloud` (Ajustes > Cloud), `mail` (bitácora de correos, System), `meses` (catálogo), `fecha_egresos_pagos` (solo la usan funciones muertas de `Model_calendario` → F3).
- **[BASE] temporales (con fase destino):** `tmpfactura` y `alquileres` → F2-2 (D1); `usuarios` → F2-1 (D2); columna `almacen.mac_producto` → fase de Almacén (D3).
- **[ISP] Ajustes borrados (39):** `afip_*` (9), `openfactura_*` (12), ciclo ISP (`reconexion_cliente`, `notificacion_nodo`, `tipo_reconexion`, `facturacontinua`, `cron_corte`, `sms_suspendido`, `vpnssh`, `tokenssh`, `reconexion_texto`), crons ISP (`cron_pantalla`, `cron_pago1`–`cron_pago3`, `cron_factura`, `cron_comprime_trafico`), `mora_cliente` y `mora_texto` (D4; se quitaron de Ajustes > Facturación) y `vpnweb` (D5). Se conservan `sms_alpagar` (sin consumidor hoy → F6) y `cron_backup`.
- **[ISP] Plantillas borradas:** 13 `tipoaviso` (16 filas; `instalacion` tenía 4). Snapshot comprimido con SHA-1 en la migración.
- **[ISP] `calendar_tipos` borrados:** Instalación (1), " Mantenimiento" (2, con espacio inicial), Soporte (3), Desinstalación (4), Migración (5). Queda "Evento" (10). La tabla tiene charset mixto (tabla latin1, columnas utf8mb3); se preserva tal cual.
- **[ISP] Permisos apagados (`activo` 2 → 0, sin borrar filas):** `RUTAS` (101), `CLIENTE_CONFIGURACION` (102), `CREAR_Y_ELIMINAR_SALDOS` (104), `CAMBIOS_MASIVOS` (147), `ZONAS` (148). `down()` los regresa a 2.
- **Código:** `Ajustes` sin mora; `Editor_plantillas` sin `afip`, `dian`, `contrato` e `instalacion` en la lista de vista previa; `SucursalFilter` sin el tipo `instalacion`; `Model_formatos::get_formato_install` borrada.
- **Correcciones al inventario:** `openfactura_*` son 12 ajustes (este documento decía 8). La tabla `z` no existe: era `zonas` cortado por `GROUP_CONCAT` en el reporte de tablas.

### [BASE] Hecho en F2-0a-reparacion-ajax (`f2ef707`) y migas (`0a6ead1`)

No se creó controlador `Ajax`: ninguna llamada viva lo necesitaba (las vivas ya tenían endpoint en `Ajustes`, `Seguridad` o `System`).

- **48 referencias a `ajax/…` resueltas** (45 en `app/Views` + 3 en `public/js/mikrowisp.js`; el inventario previo decía ~30): 18 de código muerto borradas (funciones sin llamador, bloques comentados, vistas sin ruta `calendario/system/index.php` y `finanzas/utils/edit_platilla.php`), 2 redirigidas (alerta de disco del Dashboard → `#system`; cierre por inactividad → `seguridad/logout`), 3 por D2, 21 por D1 (18 formularios + `generatecrt` + 2 notas de webhook), 3 en `mikrowisp.js` (mapa ISP, `send_contrato` y el `resendmail` global que tapaba el de Cotizaciones; `?v=6.22` → `6.23`) y 1 comentario que se queda (`ajustes/index.php:6`).
- **D1:** pestaña "Formas de pago" de Pasarelas (18 pasarelas) borrada: nunca guardó (sin endpoint; tabla `pasarela` con 20 filas vacías), ningún código la lee y traía credenciales escritas en el HTML (ver "Pendientes de seguridad" en `BASE_LIMPIA.md`). Queda "Otras formas de pago" (`pasarelaotros`).
- **D2:** botones de avatar de Mi perfil (Facebook, Twitter, Gravatar) borrados; el avatar del sistema son iniciales.
- **D3:** imagen con IP fija (`http://172.29.1.1/admin/…`) en el autocompletado de `lista_razon_social` quitada; nunca cargaba (`avatar` vacío).
- **Defectos de `Ajustes` corregidos (3 líneas en 2 métodos):** `delete_pasarela_pago_otros` no hacía `echo` (la pantalla decía "No cuentas con los permisos" aunque borraba); `savecloud` no hacía `echo 'error'` y decidía el éxito por `$upbackup` en vez de por el update.
- **Borrados extra de código muerto:** barra comentada "Subir Backup" de System (llamaba a `savebk`), panel "IPs visitadas" de System (estaba comentado, no visible) y el `<br>` que separaba los botones de avatar.
- **Migas (10, no 8):** 9 en Ajustes y 1 en Clientes, ahora `base_url()` (Inicio) y `#ajustes` (Ajustes); la miga activa de Google decía "Cloud". Texto de ayuda de fondos de login → `public/images/login-bg`. Se queda `Editor_plantillas.php:136` (`'../admin/images/logofactura.png'`): es la clave que la vista previa busca en plantillas heredadas, no un enlace.
- **Verificación:** `grep "ajax/"` y `grep "/admin"` en `app/Views` y `mikrowisp.js` → solo el comentario de `ajustes/index.php:6`.

### Pendientes que deja F2-0a-reparacion-ajax

- **System (sin fase asignada):** sigue visible el panel "Purgar log de conexión de clientes (online/offline)", que es ISP (usa `system/purge`, no `ajax/`). Quitarlo, con su rama en `System::purge`, al adaptar System. También queda un `</script>` duplicado al final de `ajustes/cloud/cloud.php` (previo, inofensivo).
- **F2-1:** el autocompletado de `lista_razon_social` muestra `item.nodo` (vacío desde a4).
- **F6:** envío de facturas por correo (se borró `send_invoice`, que nunca tuvo endpoint) y pasarelas de cobro en línea si Eventos las necesita (diseño propio, no la pestaña borrada).
- **Editor de plantillas:** guardar una plantilla con tamaño de papel (A4) manda `ancho`/`alto` vacíos aunque estaban en 0 (columnas `int`); no es idempotente. Revisar al tocar Formatos.

### F3 · Agenda

- Selector "Tipo" del calendario (6 opciones ISP) → reconstruir con `calendar_tipos`.
- `Model_calendario::get_evento_by_id` con INNER JOIN a `usuarios2` (borrar un evento sin cliente da error).
- `fecha_egresos_pagos` (se conservó en a5 como [BASE]): solo la usan funciones muertas de `Model_calendario`. Borrar esas funciones y decidir si la tabla sirve a la agenda de egresos.

### F4 · Cotizaciones (R3) y PDFs

- R3: `idcliente=328`/IVA 16 fijos, `new_sms` roto, PDF temporal de cotización con nombre fijo (`public/files/cotizaciones/cotizacion.pdf`).
- PDF de Formatos se escribe con nombre fijo en `./files/pdfs/` (la Carta de adeudo, con nombre vacío: `files/pdfs/.pdf`) → R3, F4.
- `Model_sms::find_clientes` no filtra por sucursal → F4/F6 (con `Notificador`).

### F6 · Cobranza de eventos

- Recibos de eventos: `{corte}` del recibo POS hoy sale vacío (`// TODO F6` en `Finanzas::transacciones`); debe mostrar la próxima parcialidad del plan de pagos.
- `nav_addpago`: el selector "Día pago" (`$diapago`, siempre 0 desde F1) y la etiqueta "Registrar pago y Activar" (la activación era MikroTik) quedan por revisar al rehacer el cobro.
- Restos AFIP en Finanzas (N87): botón oculto en `popover_print.php:11` y alerta `data.afip` en `registrar_pago.php:251`. Quitarlos al rehacer el cobro.
- `sms_alpagar` (se conservó en a5): hoy no tiene consumidor; usarlo o borrarlo con los avisos de pago. Si hace falta mora por parcialidad, se define un ajuste propio (`mora_*` se borró en a5).

### Smoke test (`tests/smoke/`)

Arnés de no invasividad (R9): `tests/smoke/run.sh` respalda las tablas del núcleo, compara conteo/`CHECKSUM`/`AUTO_INCREMENT` antes y después, limpia solo registros `smoke_`, restaura `AUTO_INCREMENT` y toda la carpeta `files/pdfs/` (copia exacta antes, restauración después; los PDFs nuevos se borran). Lee la conexión de `.env`; salidas en `writable/smoke/` (ignorado). Excluido de la suite por defecto (`phpunit.xml.dist`). Desde a3 compara también `productos`, `almacen` y `facturaitems`, y desde el fix de groupby `gastos` (25 tablas; limpieza por `descripcion LIKE 'smoke\_%'`). Desde a4 limpia también `notas` de clientes `smoke_` (trait y `run.sh`; `save_nota` escribe ahí); `notas` no está entre las 25 tablas comparadas, así que `SmokeA4Test` restaura su `AUTO_INCREMENT`. Pruebas: `SmokeBaseTest` (9), `SmokeA1Test` (3), `SmokeA2Test` (6), `SmokeA3Test` (6), `SmokeA3FixGroupbyTest` (2), `SmokeA4Test` (4), `SmokeA5Test` (3), `SmokeReparacionAjaxTest` (9). Desde a5, `SmokeA4Test` verifica las tablas ISP como "no existe" y `SmokeA5Test` revisa el esquema, la configuración y 21 pantallas base sin las tablas ISP. `SmokeReparacionAjaxTest` revisa que no queden llamadas `ajax/…` ni rutas `/admin`, y prueba Cloud, Log, logo de General, Pasarelas (otras formas), System y el guardado de plantillas comparando `CHECKSUM` de `cloud`, `formatos` y `pasarelaotros`; desde esa fase el trait y `run.sh` limpian también `pasarelaotros` con prefijo `smoke_`.

- `SmokeA3FixGroupbyTest` genera `writable/smoke/Model_finanzas_ref.php` desde `git show 70c2788` (versión previa al fix) y cambia `sql_mode` solo en la sesión de la prueba.
- `run.sh` reintenta las lecturas de conteo/`CHECKSUM`/`AUTO_INCREMENT` que salgan vacías y, si siguen vacías, escribe `ERR` (no restaura a ciegas y lo reporta como error).

- `SmokeA3Test` compara contra una línea base tomada antes de tocar código (`writable/smoke/a3_antes.json`, generada por una sonda temporal no versionada); si falta, la prueba se marca como omitida.
- Arnés: limpieza de superglobales (`$_POST`, `$_GET`, `$_REQUEST`, `$_FILES`) antes de cada llamada. Sin esto, una petición heredaba el `action` de la anterior y el smoke reportaba falsos negativos. No es defecto de la app.

### Incidentes registrados

| Fecha | Archivo / tabla | Causa | Corrección | Estado |
|---|---|---|---|---|
| 2026-11-09 (F1) | `logsistema`, `loglogin` | El script de limpieza del smoke de F1 borró sin `WHERE` acotado | Restaurado desde el respaldo previo a F1; el arnés solo borra por prefijo `smoke_` | Perdido `loglogin` id 7 (posterior al respaldo) |
| 2026-11-09 (F1, corregido en F2) | `usuarios2`, `facturas`, `cotizaciones`, `calendar`, `operaciones` | El smoke de F1 usó ids fijos (999901, 999902): `usuarios2` quedó con `AUTO_INCREMENT = 999903` y las demás con contadores entre 11 y 14 estando vacías | Respaldadas (`backup_<tabla>_20261109_210024.sql`), restauración verificada, contadores a 1; el arnés no usa ids fijos y restaura el `AUTO_INCREMENT` exacto | Cerrado |
| 2026-11-09 (F2-0a2) | `files/pdfs/.pdf` | La prueba de Carta de adeudo buscó el archivo en `public/` y no lo respaldó; quedó sobrescrito (antes 1,016 bytes del 20/10, fuera de git) | `run.sh` copia y restaura ese archivo byte por byte en cada corrida | Artefacto regenerable por la pantalla; se deja con la salida de `smoke_adeudo` |
| 2026-11-12 (F2-0a3-fix-groupby) | `usuarios2` (`AUTO_INCREMENT`) | En la foto de "antes" de `run.sh`, `CHECKSUM TABLE usuarios2` devolvió vacío (falla transitoria); la línea quedó con un campo de menos y el `AUTO_INCREMENT` no se restauró (quedó en 3 con 0 filas) | Respaldo `backup_usuarios2_20261112_163121.sql`, contador regresado a 1 (0 filas antes y después); `run.sh` reintenta lecturas vacías y marca `ERR` en vez de correr los campos | Cerrado |
| 2026-11-15 (F2-0a4, defecto de código previo) | `facturaitems` (vía `Model_clientes::delete_join_facturas_items`) | Al eliminar un cliente con "todos los datos" filtraba `f.id = <idcliente>` (concatenado): borraba los items de la factura de OTRO cliente cuyo id coincidiera con el id del cliente | `f.idcliente = ?` con parámetro (`1221486`); `SmokeA4Test` borra un cliente `smoke_` y verifica que se conservan los items de una factura con id = id del cliente | Cerrado. Sin datos afectados en esta base (0 facturas); en instalaciones con historial no se puede saber si ocurrió |
| 2026-11-16 (F2-0a5, diferencia aceptada) | `agenda` (`AUTO_INCREMENT`) | El rollback de a5 recrea `agenda` vacía: sus 4 filas ISP (Instalación, Mantenimiento, Soporte, Desinstalación) no se restauran, por decisión, y el `AUTO_INCREMENT` pasa de 5 a ninguno | Tolerado por N83; es la única diferencia de DDL tras el rollback (20/20 `SHOW CREATE TABLE` iguales sin `AUTO_INCREMENT`). Las filas están en el respaldo `a5_20261116_232955` | Cerrado |

Todo esto va también al README de F10 ("Incidentes y lecciones aprendidas").
