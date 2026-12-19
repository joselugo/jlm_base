# Base limpia: qué es [BASE]

Estado de la rama `base` tras la fase `crear-base` (2026-11-23). Datos tomados de `jlm_base_limpia` (base de
datos migrada solo con las migraciones de la base) y de `app/`.

- **[BASE]**: núcleo reutilizable por cualquier rubro (clientes, cotizaciones, agenda, finanzas, formatos, ajustes, seguridad).
- **[BASE] temporal**: se conserva por ahora porque tiene uso vivo; su fase destino decide si se queda o se borra.
- **[ISP]**: herencia telecom, ya retirada: el código en F2-0a1…a4; las tablas, ajustes, plantillas y permisos en F2-0a5 (migración `LimpiezaTelecomA5`, con `down()`).

Un módulo de negocio (por ejemplo Eventos, en la rama `social-events`) se construye encima de esta rama y agrega
sus propias tablas, permisos, plantillas y ajustes; aquí no hay nada de Eventos (lo verifica `SmokeBaseLimpiaTest`).

Este documento se actualiza al cerrar cada fase de la base. Historial y pendientes: `HISTORIAL_LIMPIEZA.md`.
Operaciones sobre bases de datos: `OPERACIONES.md`. Incidentes: `INCIDENTES.md`.

## Tablas

### [BASE] (45 tablas en `jlm_base_limpia`)

| Grupo | Tablas |
|---|---|
| Seguridad y usuarios | `login`, `permiso`, `login_permiso`, `rol`, `rol_permiso` |
| Clientes | `usuarios2` (con `tipo_persona`, `origen`, `notas` y `creado_en` desde F2-1), `cliente_contactos` (F2-1), `notas`, `documentos`, `tipodocumento` |
| Cotizaciones | `cotizaciones`, `cotizaciones_items` |
| Finanzas | `facturas`, `facturaitems`, `operaciones`, `saldos`, `pasarelaotros`, `pasarela` (20 filas vacías; ninguna pantalla la usa desde reparacion-ajax), `gastos`, `gastos_tipo`, `lista_facturas`, `lista_factura_por_mes` (CFDI), `fecha_egresos_pagos` (solo funciones muertas → F3) |
| Agenda | `calendar`, `calendar_tipos` (vacía: sin tipos; ver Agenda) |
| Formatos y plantillas | `formatos`, `tipoformato` |
| Configuración | `tblconfiguration`, `sucursal`, `cloud` (Ajustes > Cloud) |
| Bitácora | `logsistema`, `loglogin`, `mail` (correos, System) |
| Catálogos | `meses` |
| SMS | `smsconfig`, `smsmensajes` |
| Almacén | `almacen`, `productos`, `proveedores`, `productos_tools`, `categorias_tools`, `unidad_tools` |
| Sistema | `migrations` |

`pasarela`: existe en la base pero ninguna pantalla la usa. Se revisa en F6 (cobro en línea).

`archivos` no está en la base: se diseñó como genérica, pero la crea la migración `CrearTablasEventos` (rama de
Eventos) y ningún código de la base la usa. Si un módulo base necesita adjuntos, la crea con su propia migración.

### [BASE] temporal (con fase destino)

| Elemento | Uso vivo | Fase |
|---|---|---|
| `tmpfactura`, `alquileres` | `Model_servicios::get_productos_otros` (Servicios > Personalizado) | F2-2: quitar el uso y borrar |
| `almacen.mac_producto` (columna) | Formulario, listado e importación de Almacén; `Model_finanzas`, `Model_selectores` | Fase de Almacén: quitar los usos y la columna |

`tbldatauserprivate` (datos privados ISP) y `usuarios` (campos personalizados) se borraron en F2-1 (migración
`LimpiezaClientesBase`, 0 filas).

### [ISP] (borradas en F2-0a5)

`server`, `emisores`, `ipv4`, `traficodata`, `tblsucursalesnodo`, `tblservicios`, `tblserviciosvoip`, `perfiles`, `perfilesvoip`, `geocercas`, `instalaciones`, `materiales`, `ticket`, `soporte`, `departamentos`, `tblavisouser`, `afip`, `zonas`, `credito`, `agenda` (20). `agenda` no tenía uso en código y sus 4 filas eran copia de los tipos ISP de `calendar_tipos`.

La tabla `z` que aparecía como "sin clasificar" no existe: era `zonas` cortado por `GROUP_CONCAT`.

## Permisos (`permiso.clave`)

### [BASE]

**Módulos de primer nivel (permisos v2, F2-0b, migración `PermisosV2Base`).** Orden del menú con saltos de 10:
un módulo de negocio inserta sus padres entre los de la base sin tocarlos (Eventos usa 15–17).

| orden | Padre (id) | clave | Hijos de menú |
|---|---|---|---|
| 10 | Clientes (2) | `HOME` | `LISTA_CLIENTES` |
| 20 | Calendario (7) | `CALENDARIO` | `AGENDA`, `LOG_CALENDARIO` |
| 30 | Cotizaciones (27) | `COTIZACIONES` | `LISTA_COTIZACIONES` |
| 40 | Finanzas (92) | `FINANZAS` | `REGISTRAR_PAGO`, `TRANSACCIONES`, `FACTURAS`, `INGRESOS`, `ESTADISTICAS` |
| 50 | Servicios (118) | `SERVICIOS` | `PERSONALIZADO` |
| 60 | Almacén (5) | `ALMACEN` | `PRODUCTOS`, `PROVEEDORES`, `TIPOS_DE_PRODUCTOS` |
| 70 | Reportes (nuevo) | `REPORTES` | `BALANCE_GENERAL` (antes en Finanzas) |
| 80 | Formatos (72) | `FORMATOS` | (sin hijos; enlace directo) |
| 90 | SMS (10) | `SMS_MODULO` | `SMS_ENVIADOS` |
| 100 | Ajustes (95) | `AJUSTES` | (sin hijos de menú; enlace directo) |

`SMS_MODULO` y no `SMS`: esa clave es del permiso especial Ajustes > Sms (149) y la columna es única. Acceso a
`REPORTES`: lectura para quien ya veía `BALANCE_GENERAL`. El menú no usa las claves (sale de `padre`, `tipo`,
`activo`, `orden` y `login_permiso`); sirven para pedir permisos por nombre.

- **Menú (activo 1):** `HOME` (padre "Clientes", D3), `AGENDA`, `AJUSTES`, `BALANCE_GENERAL`, `ESTADISTICAS`, `FACTURAS`, `FINANZAS`, `FORMATOS`, `INGRESOS`, `LISTA_CLIENTES`, `LISTA_COTIZACIONES`, `LOG_CALENDARIO`, `PERSONALIZADO`, `PRODUCTOS`, `PROVEEDORES`, `REGISTRAR_PAGO`, `SMS_ENVIADOS`, `TIPOS_DE_PRODUCTOS`, `TRANSACCIONES`.
- **Especiales (activo 2):** `AJUSTES_ALMACEN`, `APROBAR_DOCUMENTOS`, `CALENDARIO_EDITAR_ELIMINAR_ESPECIAL`, `CLOUD`, `CONFIG_FACTURACION`, `CREAR_Y_ELIMINAR_FACTURAS`, `CREATE_BACKUP`, `DOCUMENTOS_VIEW_ESPECIAL`, `EDITOR_PLANTILLAS`, `EMAIL_SMS_CLIENTE`, `GENERAL`, `GESTION_PERSONAL`, `GOOGLE`, `INGRESOS_EGRESOS_ELIMINAR_ESPECIAL`, `INGRESOS_EGRESOS_VIEW_ESPECIAL`, `LOG`, `PASARELAS_PAGO`, `SMS`, `SUCURSAL`, `SYSTEM`.
- **Widgets (activo 3):** `WIDGET FACTURAS NO PAGADAS`, `WIDGET RESUMEN DE FACTURACION`, `WIDGET RESUMEN DEL SISTEMA`, `WIDGET TRANSACCIONES`, `WIDGET ULTIMOS PAGOS`.
- **Apagados en F2-1 (activo 0, fila conservada):** `DATOS_CLIENTES_PRIVADOS` (116): solo protegía `tbldatauserprivate`.

`HOME` queda activo en la base: Clientes se adapta en su lugar y es el menú de clientes del sistema
(`RetirarMenusTelecom` ya no lo apaga).

**Claves que el código usa y no existen en `permiso`** (defectos previos; acceso negado a todos): ver
"Pendientes de permisos" en `HISTORIAL_LIMPIEZA.md`.

### [ISP]

- **Apagados por `RetirarMenusTelecom` (activo 0):** `ACEPTAR_INSTALACION`, `INSTALACIONES`, `MAPA_CLIENTES`, `WIDGET DATOS DEL SERVIDOR`.
- **Apagados en a5 (activo 2 → 0, sin borrar filas; `down()` los regresa a 2):** `RUTAS` (101), `CLIENTE_CONFIGURACION` (102), `CREAR_Y_ELIMINAR_SALDOS` (104), `CAMBIOS_MASIVOS` (147), `ZONAS` (148).

## Plantillas (`formatos.tipoaviso`)

- **[BASE]:** `confirmacion`, `cotizacion`, `cotizacion_bco`, `cotizacion_mail`, `cotizacion_pie`, `email`, `factura`, `newfactura`, `newuser`, `publicidad`, `recibo`, `recibopos`, `recibopos80`, `smsconfirmapago`, `smsfactura`, `smsnotificacion`.
- **[ISP] (borradas en a5; 13 `tipoaviso`, 16 filas, con snapshot para `down()`):** `afip`, `dian`, `avisocorte`, `avisopantalla`, `avisosms`, `avisosms2`, `avisosms3`, `smscorte`, `tlfactura`, `tlnotificacion`, `instalacion` (4 filas), `contrato`, `smsbienvenida`. También salieron de la lista de vista previa de `Editor_plantillas` (`afip`, `dian`, `contrato`, `instalacion`).

## Ajustes (`tblconfiguration.setting`)

- **[ISP] (borrados en a5, 39):**
  - `afip_*` (9) y `openfactura_*` (12).
  - Ciclo ISP: `reconexion_cliente`, `notificacion_nodo`, `tipo_reconexion`, `facturacontinua`, `cron_corte`, `sms_suspendido`, `vpnssh`, `tokenssh`, `reconexion_texto`.
  - Crons ISP: `cron_pantalla`, `cron_pago1`–`cron_pago3`, `cron_factura`, `cron_comprime_trafico`.
  - `mora_cliente`, `mora_texto` (sus campos salieron de Ajustes > Facturación) y `vpnweb`.
- **[BASE]:** el resto (empresa, correo, moneda, impuestos, numeración legal, logos, portal, papel y recibos, Google, OneSignal, Zendesk, licencia y versión, zona horaria, `cron_backup`...). `sms_alpagar` se conserva sin consumidor hoy; se decide en F6.

## Agenda (`calendar_tipos`)

- **[BASE]:** la tabla queda **vacía** (D4). El selector de tipo de la agenda está escrito a mano en la vista y se
  rehace con `calendar_tipos` (F3); un módulo agrega sus propios tipos. La tabla tiene charset mixto (tabla latin1,
  columnas utf8mb3), preservado.
- **[ISP] (borrados en a5):** Instalación (1), " Mantenimiento" (2, con espacio inicial), Soporte (3), Desinstalación (4), Migración (5).

## Código

### [BASE] (todo `app/`)

- **Controladores:** `Ajustes`, `Almacen`, `App_egresos`, `BaseController`, `Bdatabase`, `Calendario`, `Clientes` (limpio en a4, ficha genérica en F2-1), `Cotizaciones`, `Dashboard`, `Editor_plantillas`, `Facturacion`, `Finanzas`, `Formatos`, `Index`, `Oxxo`, `Reportes`, `Seguridad`, `Servicios` (se adapta en F2-2), `Sistema`, `Sms`, `System`.
- **Modelos:** `ClienteModel`, `ContactoModel` (F2-1), `UsuarioModel` y los `Model_*` restantes (`ajustes`, `almacen`, `bdatabase`, `calendario`, `clientes`, `configuracion`, `cotizaciones`, `dashboard`, `facturacion`, `finanzas`, `finanzas_facturacion`, `formatos`, `log`, `oxxo`, `parametros_sistema`, `reportes`, `seguridad`, `selectores`, `servicios`, `sistema`, `sms`, `sucursal`).
- **Librerías:** `Class_seguridad`, `Class_permiso_sucursal`, `Class_permisos`, `FiltroSucursal`, `CamposPlantilla`, `CotizacionPdf`, `Calcular`, `Class_cantidad_en_letras`, `Contrasena`, `Decodificar`, `Ciqrcode`, `AvisosPhp8`, `converter`.
- **Entidades y DTO:** `Cliente`, `Usuario`, `ClienteListado`, `UsuarioListado`, `UsuarioSesion`.
- **Filtros y helpers:** `SesionFilter`, `SucursalFilter` (tipos `cliente`, `factura`, `cotizacion`, `documento`, `nota`, `contacto`; un módulo agrega los suyos), `sistema_helper`.
- **Vistas:** `ajustes`, `almacen`, `basedatos`, `calendario`, `clientes` (13 archivos: 12 tras a4 y `taps/contactos.php` de F2-1), `cotizaciones`, `dashboard`, `errors`, `facturacion`, `finanzas`, `formatos`, `historial_personal`, `page-components`, `reportes`, `seguridad`, `servicios`, `sistema`, `sms`, `system`.
- **Migraciones (9):** `AmpliarPasswordLogin`, `PlantillasCotizacion`, `ClavePermiso`, `RetirarMenusTelecom`, `LimpiezaTelecomTablas`, `LimpiezaTelecomA5` (tablas, ajustes, plantillas, tipos y permisos ISP), `PermisosV2Base` (módulos de primer nivel, F2-0b), `LimpiezaClientesBase` y `ClientesBase` (F2-1).

### Clientes (F2-1)

Ficha genérica, sin datos ISP:

- **Datos:** nombre (obligatorio), código de cliente (opcional, máx. 15), tipo de persona (física o moral), RFC/cédula,
  dirección, móvil, teléfono fijo, correo, origen (cómo llegó), notas, sucursal y fecha de alta (`creado_en`).
  Alta y edición validan con `ClienteModel` y devuelven los errores en JSON.
- **Estados:** `ACTIVO`, `SUSPENDIDO`, `RETIRADO` (sin `SUSPENDIDO SISTEMA`). La lista tiene Retirar y, para
  retirados, Reactivar; Eliminar pide permiso 3.
- **Pestañas:** Contactos (`cliente_contactos`: varios por cliente, uno principal) y Documentos (descarga por id,
  dentro de su carpeta y con validación de sucursal).
- **Base de datos (Ajustes):** lista de tablas, tamaño y respaldo. Sin vaciar tablas ni campos personalizados.

### Pruebas

`tests/smoke/` (arnés R9, fuera de la suite por defecto): `SmokeBaseTest`, `SmokeA1Test`, `SmokeA2Test`, `SmokeA3Test`, `SmokeA3FixGroupbyTest`, `SmokeA4Test`, `SmokeA5Test`, `SmokeReparacionAjaxTest`, `SmokeBaseLimpiaTest`, `SmokePermisosV2BaseTest`, `SmokeClientesLimpiezaTest`, `SmokeClientesBaseTest` (52 pruebas). Compara las 20 tablas del núcleo (`cliente_contactos` desde F2-1); limpia también `notas`, `documentos` y `cliente_contactos` de clientes `smoke_` y `pasarelaotros` `smoke_`. Imprime la base de destino antes de tocar nada (N138) y tiene puntos de extensión para módulos (`extra.sh`, `extra_limpieza.php`; D6). Detalle en `HISTORIAL_LIMPIEZA.md` y `OPERACIONES.md`.

### Rutas heredadas del panel original

No queda ninguna llamada a `ajax/…` (el controlador `Ajax` nunca existió) ni rutas `/admin` en las vistas y en `public/js/mikrowisp.js`. Las pantallas usan los endpoints de sus controladores (`ajustes/…`, `system/…`, `seguridad/logout`). Pasarelas de pago conserva solo "Otras formas de pago" (`pasarelaotros`).

## Pendientes de seguridad

- **Corregidos en F2-1** (heredados del panel original; detalle en `INCIDENTES.md`): descarga de cualquier archivo
  del servidor por la ficha (`?nombre=../../.env`), la ruta de la pestaña Documentos (comentada en la ficha) con los documentos de todos los clientes,
  acciones de documentos y notas sin validar la sucursal y "vaciar tablas" (TRUNCATE de cualquier tabla) en Base
  de datos.
- Credenciales de PayPal, MercadoPago y Culqi hardcodeadas en `pasarelas_pago.php` desde `427c786`. Borradas del HEAD en F2-0a-reparacion-ajax (`f2ef707`; en `base`, `9567ed0`). **SIGUEN EN EL HISTORIAL DE GIT** (también en el de `base`, que parte de `427c786`). Acción: rotar en PayPal y MercadoPago (Culqi son de prueba). Reescribir historial: operación aparte coordinada.
