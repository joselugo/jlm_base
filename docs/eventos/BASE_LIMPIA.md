# Base limpia: qué es [BASE] y qué es [EVENTOS]

Estado tras F2-0a4 (`1221486`), rama `social-events`. Datos tomados de `jlm_base` y de `app/` el 2026-11-16.

- **[BASE]**: núcleo reutilizable por cualquier rubro (clientes, cotizaciones, agenda, finanzas, formatos, ajustes, seguridad).
- **[EVENTOS]**: específico del módulo de Eventos Sociales.
- **[ISP]**: herencia telecom; se retira en F2-0a5 (tablas, ajustes y plantillas) o ya se retiró del código (F2-0a1…a4).

Este documento se actualiza al cerrar cada fase. Las decisiones de detalle están en `C_esquema_datos.md`.

## Tablas

### [BASE]

| Grupo | Tablas |
|---|---|
| Seguridad y usuarios | `login`, `permiso`, `login_permiso`, `rol`, `rol_permiso` |
| Clientes | `usuarios2`, `notas`, `documentos` |
| Cotizaciones | `cotizaciones`, `cotizaciones_items` |
| Finanzas | `facturas`, `facturaitems`, `operaciones`, `saldos`, `pasarelaotros`, `pasarela`, `gastos`, `gastos_tipo`, `lista_facturas`, `lista_factura_por_mes` (CFDI) |
| Agenda | `calendar`, `calendar_tipos` (salvo los 5 tipos ISP), `agenda` (ver conflicto) |
| Formatos y plantillas | `formatos`, `tipoformato` |
| Configuración | `tblconfiguration`, `sucursal` |
| Bitácora | `logsistema`, `loglogin` |
| SMS | `smsconfig`, `smsmensajes` |
| Almacén | `almacen`, `productos`, `proveedores`, `productos_tools`, `categorias_tools`, `unidad_tools` |
| Archivos | `archivos` (creada en F1 para la librería `Adjuntos`; genérica) |
| Sistema | `migrations` |

### [EVENTOS] (F1-4)

`eventos`, `eventos_tipos`, `eventos_categorias`, `eventos_servicios`, `eventos_paquetes`, `eventos_paquetes_servicios`, `eventos_servicios_evento`, `eventos_clientes_contactos`, `eventos_contratos`, `eventos_plan_pagos`, `eventos_seguimientos`.

`eventos_clientes_contactos` es la tabla de contactos del cliente (D1). Si en a5 se decide renombrarla como base (`cliente_contactos`), pasa a [BASE].

### [ISP] (se eliminan en F2-0a5)

`server`, `emisores`, `ipv4`, `traficodata`, `tblsucursalesnodo`, `tblservicios`, `tblserviciosvoip`, `perfiles`, `perfilesvoip`, `geocercas`, `alquileres`, `instalaciones`, `materiales`, `ticket`, `soporte`, `departamentos`, `tblavisouser`, `afip`, `tmpfactura`, `zonas`, `credito`, `usuarios`.

### Conflictos a resolver en el plan de F2-0a5

La lista de a5 en `C_esquema_datos.md` incluye tablas que hoy tienen uso o que aquí se marcan como base:

| Tabla | Situación | Opciones |
|---|---|---|
| `tbldatauserprivate` | La usan la ficha y la edición del cliente (`Model_clientes::get_user_private`, `check_folio_tabla_private`, `insert_cliente_private`, `update_cliente_private`). Campos ISP (Netflix, cámaras, cableado, WISP...). 0 filas | Quitar el uso (a5 o F2-1) y borrar, o conservar |
| `tipodocumento` | La usan los documentos del cliente (`Model_clientes`, `Model_selectores::get_all_tipo_documentos`). 3 filas | Conservar como [BASE] |
| `agenda` | Sin uso en código. 4 filas. Marcada [BASE] arriba | Conservar o borrar |

Sin clasificar todavía (revisar en a5): `cloud`, `mail`, `meses`, `fecha_egresos_pagos`, `z`.

## Permisos (`permiso.clave`)

### [BASE]

- **Menú (activo 1):** `AGENDA`, `AJUSTES`, `BALANCE_GENERAL`, `ESTADISTICAS`, `FACTURAS`, `FINANZAS`, `FORMATOS`, `INGRESOS`, `LISTA_CLIENTES`, `LISTA_COTIZACIONES`, `LOG_CALENDARIO`, `PERSONALIZADO`, `PRODUCTOS`, `PROVEEDORES`, `REGISTRAR_PAGO`, `SMS_ENVIADOS`, `TIPOS_DE_PRODUCTOS`, `TRANSACCIONES`.
- **Especiales (activo 2):** `AJUSTES_ALMACEN`, `APROBAR_DOCUMENTOS`, `CALENDARIO_EDITAR_ELIMINAR_ESPECIAL`, `CLOUD`, `CONFIG_FACTURACION`, `CREAR_Y_ELIMINAR_FACTURAS`, `CREATE_BACKUP`, `DATOS_CLIENTES_PRIVADOS`, `DOCUMENTOS_VIEW_ESPECIAL`, `EDITOR_PLANTILLAS`, `EMAIL_SMS_CLIENTE`, `GENERAL`, `GESTION_PERSONAL`, `GOOGLE`, `INGRESOS_EGRESOS_ELIMINAR_ESPECIAL`, `INGRESOS_EGRESOS_VIEW_ESPECIAL`, `LOG`, `PASARELAS_PAGO`, `SMS`, `SUCURSAL`, `SYSTEM`.
- **Widgets (activo 3):** `WIDGET FACTURAS NO PAGADAS`, `WIDGET RESUMEN DE FACTURACION`, `WIDGET RESUMEN DEL SISTEMA`, `WIDGET TRANSACCIONES`, `WIDGET ULTIMOS PAGOS`.

### [EVENTOS] (F1-5)

`EVENTOS`, `EVENTOS_LISTA`, `EVENTOS_AGENDA`, `EVENTOS_CATALOGO`, `EVENTOS_CLIENTES`, `EVENTOS_COBRANZA`, `EVENTOS_CONTRATOS`, `EVENTOS_REPORTES`, `EVENTOS_SEGUIMIENTOS`, `EVENTOS_CANCELAR`, `EVENTOS_DESCUENTOS`, `WIDGET EVENTOS POR COBRAR`, `WIDGET EVENTOS PROXIMOS`.

### [ISP]

- **Ya inactivos (activo 0):** `ACEPTAR_INSTALACION`, `INSTALACIONES`, `MAPA_CLIENTES`, `WIDGET DATOS DEL SERVIDOR`. (`HOME` también está en 0; no es ISP.)
- **Candidatos a `activo = 0` en a5** (sin uso en código tras a4, salvo `ZONAS` en `Class_seguridad`): `CAMBIOS_MASIVOS`, `RUTAS`, `ZONAS`, `CLIENTE_CONFIGURACION`, `CREAR_Y_ELIMINAR_SALDOS`. No se borran filas.

## Plantillas (`formatos.tipoaviso`)

- **[BASE]:** `confirmacion`, `cotizacion`, `cotizacion_bco`, `cotizacion_mail`, `cotizacion_pie`, `email`, `factura`, `newfactura`, `newuser`, `publicidad`, `recibo`, `recibopos`, `recibopos80`, `smsconfirmapago`, `smsfactura`, `smsnotificacion`.
- **[EVENTOS] (F1-6):** `cotizacion_evento`, `cotizacion_evento_pie`, `cotizacion_evento_mail`, `contrato_evento`, `recibo_evento`, `recordatorio_pago_evento`, `recordatorio_pago_evento_sms`.
- **[ISP] (a5, con snapshot para `down()`):** `afip`, `dian`, `avisocorte`, `avisopantalla`, `avisosms`, `avisosms2`, `avisosms3`, `smscorte`, `tlfactura`, `tlnotificacion`, `instalacion`, `contrato`, `smsbienvenida`.

## Ajustes (`tblconfiguration.setting`)

- **[EVENTOS] (F1-6):** `eventos_anticipo_pct`, `eventos_dias_recordatorio`, `eventos_max_mb`.
- **[ISP] (a5):** `afip_*` (9), `openfactura_*`, `cron_corte`, `notificacion_nodo`, `reconexion_cliente`, `reconexion_texto`, `tipo_reconexion`, `sms_suspendido`, `tokenssh`, `vpnssh`, `facturacontinua` (id 55). En la base hay 12 `openfactura_*` (el documento C dice 8): se recuenta en el plan de a5.
- **Por clasificar en a5** (parecen ligados al ciclo ISP): `cron_factura`, `cron_pantalla`, `cron_pago1`–`cron_pago3`, `cron_comprime_trafico`, `mora_cliente`, `mora_texto`, `sms_alpagar`.
- **[BASE]:** el resto (empresa, correo, moneda, impuestos, numeración legal, logos, portal, papel y recibos, Google, OneSignal, Zendesk, licencia y versión, zona horaria...).

## Agenda (`calendar_tipos`)

- **[EVENTOS]:** "Evento" (id 10).
- **[ISP] (a5):** Instalación (1), Mantenimiento (2), Soporte (3), Desinstalación (4), Migración (5).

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
- **Migraciones de base:** `AmpliarPasswordLogin`, `PlantillasCotizacion`, `ClavePermiso`, `RetirarMenusTelecom`, `LimpiezaTelecomTablas`, `AdaptarNucleoEventos` (adapta el núcleo para Eventos).

### [EVENTOS]

- **Migraciones (F1):** `CrearTablasEventos`, `PermisosEventos`, `PlantillasEventos`, `DemoEventos`.
- **Sin aplicar:** stash `F2-wip Eventos_clientes` (`ClienteEventoModel`, `ContactoModel`, entidades, DTO, vistas y rutas). Se aplica en F2-1 tras su mini-inventario.
- Controladores, modelos y vistas de Eventos: a partir de F2-1.

### Pruebas

`tests/smoke/` (arnés R9, fuera de la suite por defecto): `SmokeBaseTest`, `SmokeA1Test`, `SmokeA2Test`, `SmokeA3Test`, `SmokeA3FixGroupbyTest`, `SmokeA4Test`. Compara 25 tablas y limpia también `notas` de clientes `smoke_` (desde a4).
