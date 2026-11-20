# Base limpia: qué es [BASE] y qué es [EVENTOS]

Estado tras F2-0a-reparacion-ajax (`f2ef707`, `0a6ead1`), rama `social-events`. Datos tomados de `jlm_base` y de `app/` el 2026-11-20.

- **[BASE]**: núcleo reutilizable por cualquier rubro (clientes, cotizaciones, agenda, finanzas, formatos, ajustes, seguridad).
- **[BASE] temporal**: se conserva por ahora porque tiene uso vivo; su fase destino decide si se queda o se borra.
- **[EVENTOS]**: específico del módulo de Eventos Sociales.
- **[ISP]**: herencia telecom, ya retirada: el código en F2-0a1…a4; las tablas, ajustes, plantillas y permisos en F2-0a5 (migración `LimpiezaTelecomA5`, con `down()`).

Este documento se actualiza al cerrar cada fase. Las decisiones de detalle están en `C_esquema_datos.md`.

## Tablas

### [BASE]

| Grupo | Tablas |
|---|---|
| Seguridad y usuarios | `login`, `permiso`, `login_permiso`, `rol`, `rol_permiso` |
| Clientes | `usuarios2`, `notas`, `documentos`, `tipodocumento`, `tbldatauserprivate` (campos ISP; se revisa en F2-1) |
| Cotizaciones | `cotizaciones`, `cotizaciones_items` |
| Finanzas | `facturas`, `facturaitems`, `operaciones`, `saldos`, `pasarelaotros`, `pasarela`, `gastos`, `gastos_tipo`, `lista_facturas`, `lista_factura_por_mes` (CFDI), `fecha_egresos_pagos` (solo funciones muertas → F3) |
| Agenda | `calendar`, `calendar_tipos` (solo "Evento") |
| Formatos y plantillas | `formatos`, `tipoformato` |
| Configuración | `tblconfiguration`, `sucursal`, `cloud` (Ajustes > Cloud) |
| Bitácora | `logsistema`, `loglogin`, `mail` (correos, System) |
| Catálogos | `meses` |
| SMS | `smsconfig`, `smsmensajes` |
| Almacén | `almacen`, `productos`, `proveedores`, `productos_tools`, `categorias_tools`, `unidad_tools` |
| Archivos | `archivos` (creada en F1 para la librería `Adjuntos`; genérica) |
| Sistema | `migrations` |

### [BASE] temporal (con fase destino)

| Elemento | Uso vivo | Fase |
|---|---|---|
| `tmpfactura`, `alquileres` | `Model_servicios::get_productos_otros` (Servicios > Personalizado) | F2-2: quitar el uso y borrar |
| `usuarios` | `Bdatabase::new_campo`/`delete_campo` (`ALTER TABLE usuarios`, defecto previo) | F2-1: campos personalizados del cliente |
| `almacen.mac_producto` (columna) | Formulario, listado e importación de Almacén; `Model_finanzas`, `Model_selectores` | Fase de Almacén: quitar los usos y la columna |

### [EVENTOS] (F1-4)

`eventos`, `eventos_tipos`, `eventos_categorias`, `eventos_servicios`, `eventos_paquetes`, `eventos_paquetes_servicios`, `eventos_servicios_evento`, `eventos_clientes_contactos`, `eventos_contratos`, `eventos_plan_pagos`, `eventos_seguimientos`.

`eventos_clientes_contactos` es la tabla de contactos del cliente (D1). Si en a5 se decide renombrarla como base (`cliente_contactos`), pasa a [BASE].

### [ISP] (borradas en F2-0a5)

`server`, `emisores`, `ipv4`, `traficodata`, `tblsucursalesnodo`, `tblservicios`, `tblserviciosvoip`, `perfiles`, `perfilesvoip`, `geocercas`, `instalaciones`, `materiales`, `ticket`, `soporte`, `departamentos`, `tblavisouser`, `afip`, `zonas`, `credito`, `agenda` (20). `agenda` estaba marcada [BASE] en la versión anterior de este documento: no tenía uso en código y sus 4 filas eran copia de los tipos ISP de `calendar_tipos`.

La tabla `z` que aparecía como "sin clasificar" no existe: era `zonas` cortado por `GROUP_CONCAT`.

## Permisos (`permiso.clave`)

### [BASE]

- **Menú (activo 1):** `AGENDA`, `AJUSTES`, `BALANCE_GENERAL`, `ESTADISTICAS`, `FACTURAS`, `FINANZAS`, `FORMATOS`, `INGRESOS`, `LISTA_CLIENTES`, `LISTA_COTIZACIONES`, `LOG_CALENDARIO`, `PERSONALIZADO`, `PRODUCTOS`, `PROVEEDORES`, `REGISTRAR_PAGO`, `SMS_ENVIADOS`, `TIPOS_DE_PRODUCTOS`, `TRANSACCIONES`.
- **Especiales (activo 2):** `AJUSTES_ALMACEN`, `APROBAR_DOCUMENTOS`, `CALENDARIO_EDITAR_ELIMINAR_ESPECIAL`, `CLOUD`, `CONFIG_FACTURACION`, `CREAR_Y_ELIMINAR_FACTURAS`, `CREATE_BACKUP`, `DATOS_CLIENTES_PRIVADOS`, `DOCUMENTOS_VIEW_ESPECIAL`, `EDITOR_PLANTILLAS`, `EMAIL_SMS_CLIENTE`, `GENERAL`, `GESTION_PERSONAL`, `GOOGLE`, `INGRESOS_EGRESOS_ELIMINAR_ESPECIAL`, `INGRESOS_EGRESOS_VIEW_ESPECIAL`, `LOG`, `PASARELAS_PAGO`, `SMS`, `SUCURSAL`, `SYSTEM`.
- **Widgets (activo 3):** `WIDGET FACTURAS NO PAGADAS`, `WIDGET RESUMEN DE FACTURACION`, `WIDGET RESUMEN DEL SISTEMA`, `WIDGET TRANSACCIONES`, `WIDGET ULTIMOS PAGOS`.

### [EVENTOS] (F1-5)

`EVENTOS`, `EVENTOS_LISTA`, `EVENTOS_AGENDA`, `EVENTOS_CATALOGO`, `EVENTOS_CLIENTES`, `EVENTOS_COBRANZA`, `EVENTOS_CONTRATOS`, `EVENTOS_REPORTES`, `EVENTOS_SEGUIMIENTOS`, `EVENTOS_CANCELAR`, `EVENTOS_DESCUENTOS`, `WIDGET EVENTOS POR COBRAR`, `WIDGET EVENTOS PROXIMOS`.

### [ISP]

- **Inactivos desde antes (activo 0):** `ACEPTAR_INSTALACION`, `INSTALACIONES`, `MAPA_CLIENTES`, `WIDGET DATOS DEL SERVIDOR`. (`HOME` también está en 0; no es ISP.)
- **Apagados en a5 (activo 2 → 0, sin borrar filas; `down()` los regresa a 2):** `RUTAS` (101), `CLIENTE_CONFIGURACION` (102), `CREAR_Y_ELIMINAR_SALDOS` (104), `CAMBIOS_MASIVOS` (147), `ZONAS` (148).

## Plantillas (`formatos.tipoaviso`)

- **[BASE]:** `confirmacion`, `cotizacion`, `cotizacion_bco`, `cotizacion_mail`, `cotizacion_pie`, `email`, `factura`, `newfactura`, `newuser`, `publicidad`, `recibo`, `recibopos`, `recibopos80`, `smsconfirmapago`, `smsfactura`, `smsnotificacion`.
- **[EVENTOS] (F1-6):** `cotizacion_evento`, `cotizacion_evento_pie`, `cotizacion_evento_mail`, `contrato_evento`, `recibo_evento`, `recordatorio_pago_evento`, `recordatorio_pago_evento_sms`.
- **[ISP] (borradas en a5; 13 `tipoaviso`, 16 filas, con snapshot para `down()`):** `afip`, `dian`, `avisocorte`, `avisopantalla`, `avisosms`, `avisosms2`, `avisosms3`, `smscorte`, `tlfactura`, `tlnotificacion`, `instalacion` (4 filas), `contrato`, `smsbienvenida`. También salieron de la lista de vista previa de `Editor_plantillas` (`afip`, `dian`, `contrato`, `instalacion`).

## Ajustes (`tblconfiguration.setting`)

- **[EVENTOS] (F1-6):** `eventos_anticipo_pct`, `eventos_dias_recordatorio`, `eventos_max_mb`.
- **[ISP] (borrados en a5, 39):**
  - `afip_*` (9) y `openfactura_*` (12).
  - Ciclo ISP: `reconexion_cliente`, `notificacion_nodo`, `tipo_reconexion`, `facturacontinua`, `cron_corte`, `sms_suspendido`, `vpnssh`, `tokenssh`, `reconexion_texto`.
  - Crons ISP: `cron_pantalla`, `cron_pago1`–`cron_pago3`, `cron_factura`, `cron_comprime_trafico`.
  - `mora_cliente`, `mora_texto` (sus campos salieron de Ajustes > Facturación) y `vpnweb`.
- **[BASE]:** el resto (empresa, correo, moneda, impuestos, numeración legal, logos, portal, papel y recibos, Google, OneSignal, Zendesk, licencia y versión, zona horaria, `cron_backup`...). `sms_alpagar` se conserva sin consumidor hoy; se decide en F6.

## Agenda (`calendar_tipos`)

- **[BASE]/[EVENTOS]:** solo queda "Evento" (id 10). La tabla tiene charset mixto (tabla latin1, columnas utf8mb3), preservado.
- **[ISP] (borrados en a5):** Instalación (1), " Mantenimiento" (2, con espacio inicial), Soporte (3), Desinstalación (4), Migración (5).

## Datos demo

- **[EVENTOS]:** migración `DemoEventos` (catálogo y paquetes de ejemplo).

## Código

### [BASE] (todo `app/` tras a4)

- **Controladores:** `Ajustes`, `Almacen`, `App_egresos`, `BaseController`, `Bdatabase`, `Calendario`, `Clientes` (limpio en a4), `Cotizaciones`, `Dashboard`, `Editor_plantillas`, `Facturacion`, `Finanzas`, `Formatos`, `Index`, `Oxxo`, `Reportes`, `Seguridad`, `Servicios` (se adapta en F2-2), `Sistema`, `Sms`, `System`.
- **Modelos:** `ClienteModel`, `UsuarioModel` y los `Model_*` restantes (`ajustes`, `almacen`, `bdatabase`, `calendario`, `clientes`, `configuracion`, `cotizaciones`, `dashboard`, `facturacion`, `finanzas`, `finanzas_facturacion`, `formatos`, `log`, `oxxo`, `parametros_sistema`, `reportes`, `seguridad`, `selectores`, `servicios`, `sistema`, `sms`, `sucursal`).
- **Librerías:** `Class_seguridad`, `Class_permiso_sucursal`, `Class_permisos`, `FiltroSucursal`, `CamposPlantilla`, `CotizacionPdf`, `Calcular`, `Class_cantidad_en_letras`, `Contrasena`, `Decodificar`, `Ciqrcode`, `AvisosPhp8`, `converter`.
- **Entidades y DTO:** `Cliente`, `Usuario`, `ClienteListado`, `UsuarioListado`, `UsuarioSesion`.
- **Filtros y helpers:** `SesionFilter`, `SucursalFilter`, `sistema_helper`.
- **Vistas:** `ajustes`, `almacen`, `basedatos`, `calendario`, `clientes` (12 archivos tras a4), `cotizaciones`, `dashboard`, `errors`, `facturacion`, `finanzas`, `formatos`, `historial_personal`, `page-components`, `reportes`, `seguridad`, `servicios`, `sistema`, `sms`, `system`.
- **Migraciones de base:** `AmpliarPasswordLogin`, `PlantillasCotizacion`, `ClavePermiso`, `RetirarMenusTelecom`, `LimpiezaTelecomTablas`, `AdaptarNucleoEventos` (adapta el núcleo para Eventos), `LimpiezaTelecomA5` (tablas, ajustes, plantillas, tipos y permisos ISP).

### [EVENTOS]

- **Migraciones (F1):** `CrearTablasEventos`, `PermisosEventos`, `PlantillasEventos`, `DemoEventos`.
- **Sin aplicar:** stash `F2-wip Eventos_clientes` (`ClienteEventoModel`, `ContactoModel`, entidades, DTO, vistas y rutas). Se aplica en F2-1 tras su mini-inventario.
- Controladores, modelos y vistas de Eventos: a partir de F2-1.

### Pruebas

`tests/smoke/` (arnés R9, fuera de la suite por defecto): `SmokeBaseTest`, `SmokeA1Test`, `SmokeA2Test`, `SmokeA3Test`, `SmokeA3FixGroupbyTest`, `SmokeA4Test`, `SmokeA5Test`, `SmokeReparacionAjaxTest`. Compara 25 tablas y limpia también `notas` de clientes `smoke_` (desde a4) y `pasarelaotros` `smoke_` (desde reparacion-ajax).

### Rutas heredadas del panel original

Desde F2-0a-reparacion-ajax no queda ninguna llamada a `ajax/…` (el controlador `Ajax` nunca existió en `jlm_base`) ni rutas `/admin` en las vistas y en `public/js/mikrowisp.js`. Las pantallas usan los endpoints de sus controladores (`ajustes/…`, `system/…`, `seguridad/logout`). Pasarelas de pago conserva solo "Otras formas de pago" (`pasarelaotros`); la tabla `pasarela` (20 filas vacías) ya no la usa ninguna pantalla.

## Pendientes de seguridad

- Credenciales de PayPal, MercadoPago y Culqi hardcodeadas en `pasarelas_pago.php` desde `427c786`. Borradas del HEAD en F2-0a-reparacion-ajax (`f2ef707`). **SIGUEN EN EL HISTORIAL DE GIT.** Acción: rotar en PayPal y MercadoPago (Culqi son de prueba). Reescribir historial: operación aparte coordinada.
