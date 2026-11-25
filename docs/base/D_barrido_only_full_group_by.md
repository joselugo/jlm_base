# Barrido de consultas con `GROUP BY` bajo `ONLY_FULL_GROUP_BY` (MySQL 8)

Fecha: 2026-11-12. Rama `social-events`, después de `F2-0a3-fix-groupby` (`00cec4e`).
**Solo reporte:** no se corrigió nada en este barrido.

## Método

1. Se buscaron todos los `groupBy(` y `GROUP BY` en `app/` (modelos, controladores, librerías, vistas, filtros y helpers). Solo hay en `app/Models/`.
2. Cada consulta se **ejecutó** (solo lectura) desde una sonda temporal bajo `tests/smoke/run.sh`, con el `sql_mode` actual del servidor (`ONLY_FULL_GROUP_BY` activo). MySQL valida `ONLY_FULL_GROUP_BY` al preparar la consulta, así que el resultado no depende de que haya datos.
3. Para cada una se buscaron sus llamadores en `app/`.

## Resultado

| # | Archivo:línea | Consulta (resumida) | Llamadores | ¿Falla hoy? | Fase |
|---|---|---|---|---|---|
| 1 | `ClienteModel.php:31` | — (texto de un docblock, no es consulta) | — | No aplica | No aplica |
| 2 | `Model_almacen.php:57` | `get_tipos_producto`: `p.*` + `SUM(...)`, `GROUP BY p.id` | `Almacen` | No | — |
| 3 | `Model_almacen.php:110` | `get_productos_agrupado`: `p.producto, p.id`, `GROUP BY p.producto` (`p.id` no agregado) | Ninguno vivo (`Almacen.php:320`, comentado) | **Sí** | Código muerto (borrar al adaptar Almacén) |
| 4 | `Model_clientes.php:51` | `get_all_search`: `u.*, se.nodo, ta.avatar_*`, `GROUP BY u.id` | `Clientes.php` | **Sí** (`se.nodo`, ISP) | a4 |
| 5 | `Model_clientes.php:66` | `get_all_clientes_ips`: `u.*, t.*, s.nodo`, `GROUP BY t.idcliente` | `Clientes.php` | **Sí** (`t.id`, ISP) | a4 |
| 6 | `Model_cotizaciones.php:23` | `getAll`: `groupBy('t.idcliente')` **comentado** | `Cotizaciones` | No aplica | No aplica |
| 7 | `Model_cotizaciones.php:35` | `getAll_cliente_cot`: `groupBy` **comentado** | `Cotizaciones` | No aplica | No aplica |
| 8 | `Model_finanzas.php:32` | `get_lista_facturas`: `ANY_VALUE(s.monto)`, `GROUP BY f.id` | `Finanzas`, `Facturacion` | No (corregida en `00cec4e`) | — |
| 9 | `Model_finanzas.php:278` | `buscar_cliente`: `u.*`, `GROUP BY u.id` | `Finanzas` | No (corregida como efecto de a3) | — |
| 10 | `Model_finanzas.php:291` | `get_all_facturas_cliente`: `u.*` + `f.*`, `GROUP BY f.id` | `Finanzas` | No | — |
| 11 | `Model_finanzas.php:337` | `get_pasarelas_data`: `o.forma_pago`, `GROUP BY o.forma_pago` | `Finanzas` | No | — |
| 12 | `Model_finanzas.php:512` | `get_estadisticas2`: `GROUP BY mes`; además tiene un **error de sintaxis** (`join('gastos g.', …)`) | Ninguno | Sí (sintaxis) | Código muerto (borrar al tocar `Model_finanzas` en F6) |
| 13-16 | `Model_finanzas.php:549, 558, 575, 583` | `get_estadisticas`: 4 subconsultas con `ORDER BY MONTH(ANY_VALUE(...))` | `Finanzas` | No (corregida en `00cec4e`) | — |
| 17 | `Model_finanzas.php:609` | `get_transacciones`: `GROUP BY o.id` | `Finanzas` | No | — |
| 18 | `Model_finanzas.php:628` | `get_operaciones_registradas_reporte`: `ANY_VALUE(IF(...))`, `GROUP BY o.id` | `Finanzas` | No (corregida en `00cec4e`) | — |
| 19 | `Model_selectores.php:455` | `get_anios_operacion`: `year(fecha_pago)`, `GROUP BY year(fecha_pago)` | `Finanzas` | No | — |
| 20-22 | `Model_ticket.php:29, 55, 83` | `get_tickets_unanswered/answered/closed`: `z.zona` y otras no agregadas, `GROUP BY s.id` | Ninguno | **Sí** (ISP: tickets, zonas) | a4 (se borra `Model_ticket`) |

## Conclusión

- **No queda ninguna consulta viva y no ISP que falle por `ONLY_FULL_GROUP_BY`.**
- Las que fallan son ISP (4, 5, 20-22 → se van con a4) o código sin llamadores (3 y 12 → se borran cuando se adapte Almacén o se toque `Model_finanzas`).
- El barrido cubre solo `GROUP BY`. Otras incompatibilidades de MySQL 8 (por ejemplo `NO_ZERO_DATE` en fechas `0000-00-00`) no se revisaron.
