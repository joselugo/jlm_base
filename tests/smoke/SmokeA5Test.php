<?php

require_once __DIR__ . '/SmokeTrait.php';

use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0a5: tablas y configuración ISP retiradas (migración LimpiezaTelecomA5).
 *  - Esquema: las 20 tablas ISP no existen; las conservadas sí (BASE y las diferidas D1-D3).
 *  - Configuración: 39 ajustes, 13 plantillas, 5 tipos de agenda fuera; 5 permisos en activo = 0.
 *  - El sistema base funciona sin las tablas ISP (N84): pantallas en 200 y sin errores.
 * Solo lectura salvo las peticiones de pantallas (que no escriben).
 */
final class SmokeA5Test extends CIUnitTestCase
{
    use SmokeTrait;

    private const BORRADAS = ['server', 'emisores', 'ipv4', 'traficodata', 'tblsucursalesnodo', 'tblservicios', 'tblserviciosvoip',
        'perfiles', 'perfilesvoip', 'geocercas', 'instalaciones', 'materiales', 'ticket', 'soporte', 'departamentos',
        'tblavisouser', 'afip', 'zonas', 'credito', 'agenda'];

    /**
     * BASE (tipodocumento, cloud, mail, meses, fecha_egresos_pagos) y diferidas (D1: F2-2). tbldatauserprivate y
     * usuarios (D2) se conservaron en a5 y se borraron en F2-1 (LimpiezaClientesBase; lo verifica SmokeClientesLimpiezaTest).
     */
    private const CONSERVADAS = ['tipodocumento', 'cloud', 'mail', 'meses', 'fecha_egresos_pagos',
        'tmpfactura', 'alquileres'];

    private const AJUSTES = ['afip_a5', 'afip_crt_homo', 'afip_crt_prod', 'afip_csr_prod', 'afip_homo', 'afip_key_homo', 'afip_key_prod',
        'afip_monotributo', 'afip_punto_venta', 'openfactura_actividad_emisor', 'openfactura_comuna_emisor', 'openfactura_custom',
        'openfactura_debug', 'openfactura_direccion_emisor', 'openfactura_giro_emisor', 'openfactura_key', 'openfactura_pdf_tamano',
        'openfactura_razon_emisor', 'openfactura_rut_emisor', 'openfactura_siisucursal_emisor', 'openfactura_telefono_emisor',
        'cron_corte', 'notificacion_nodo', 'reconexion_cliente', 'reconexion_texto', 'tipo_reconexion', 'sms_suspendido', 'tokenssh',
        'vpnssh', 'facturacontinua', 'cron_factura', 'cron_pantalla', 'cron_pago1', 'cron_pago2', 'cron_pago3', 'cron_comprime_trafico',
        'mora_cliente', 'mora_texto', 'vpnweb'];

    private const PLANTILLAS = ['afip', 'dian', 'avisocorte', 'avisopantalla', 'avisosms', 'avisosms2', 'avisosms3', 'smscorte',
        'tlfactura', 'tlnotificacion', 'instalacion', 'contrato', 'smsbienvenida'];

    private const PERMISOS = ['RUTAS', 'CLIENTE_CONFIGURACION', 'CREAR_Y_ELIMINAR_SALDOS', 'CAMBIOS_MASIVOS', 'ZONAS'];

    public function testEsquema(): void
    {
        $db = db_connect();
        foreach (self::BORRADAS as $t) {
            $this->assertFalse($db->tableExists($t, false), "$t debería estar borrada");
        }
        foreach (self::CONSERVADAS as $t) {
            $this->assertTrue($db->tableExists($t, false), "$t debería conservarse");
        }
        $this->assertTrue($db->fieldExists('mac_producto', 'almacen'), 'almacen.mac_producto se conserva (D3)');
        fwrite(STDERR, "\n[esquema] " . count(self::BORRADAS) . ' borradas, ' . count(self::CONSERVADAS) . ' conservadas + almacen.mac_producto');
    }

    public function testConfiguracion(): void
    {
        $db = db_connect();
        $this->assertCount(39, self::AJUSTES);
        $this->assertSame(0, $db->table('tblconfiguration')->whereIn('setting', self::AJUSTES)->countAllResults(), 'Quedan ajustes ISP');
        foreach (['sms_alpagar', 'cron_backup', 'nfacturalegal'] as $s) {
            $this->assertSame(1, $db->table('tblconfiguration')->where('setting', $s)->countAllResults(), "Falta el ajuste $s");
        }
        $this->assertSame(0, $db->table('formatos')->whereIn('tipoaviso', self::PLANTILLAS)->countAllResults(), 'Quedan plantillas ISP');
        foreach (['cotizacion', 'recibo', 'recibopos', 'factura'] as $p) {
            $this->assertGreaterThan(0, $db->table('formatos')->where('tipoaviso', $p)->countAllResults(), "Falta la plantilla $p");
        }
        // Sin los 5 tipos ISP; en base no queda ninguno (D4). Una rama puede agregar los suyos (Eventos: "Evento").
        $this->assertSame([], array_values(array_intersect(
            [' Mantenimiento', 'Instalacion', 'Soporte', 'Desinstalacion', 'Migracion'],
            array_column($db->table('calendar_tipos')->get()->getResultArray(), 'titulo')
        )));
        $activos = array_column($db->table('permiso')->select('clave, activo')->whereIn('clave', self::PERMISOS)->get()->getResultArray(), 'activo', 'clave');
        ksort($activos);
        $esperado = array_fill_keys(self::PERMISOS, '0');
        ksort($esperado);
        $this->assertSame($esperado, $activos, 'Los 5 permisos deben estar en activo = 0 (sin borrar filas)');
        fwrite(STDERR, "\n[permisos] " . json_encode($activos));
    }

    /** N84: el sistema base funciona sin las tablas ISP. */
    public function testPantallasBaseSinTablasIsp(): void
    {
        $cliente = $this->crearClienteNucleo('a5_cliente');
        $pantallas = [
            'index/home', 'clientes', 'clientes/detalleuser?id=' . $cliente, 'clientes/nuevo_cliente',
            'clientes/log_cliente?action=data_log&id=' . $cliente, 'calendario', 'cotizaciones',
            'finanzas/facturas', 'finanzas/registrar_pago', 'finanzas/get_transacciones', 'formatos', 'reportes/balance',
            'ajustes', 'ajustes/facturacion', 'ajustes/cloud', 'editor_plantillas/home', 'almacen/productos_tools',
            'servicios/personalizado', 'sms/enviados', 'system', 'bdatabase',
        ];
        foreach ($pantallas as $uri) {
            [$ruta, $qs] = array_pad(explode('?', $uri, 2), 2, '');
            parse_str($qs, $params);
            $r = $this->get($ruta, $params);
            $r->assertStatus(200);
            $this->sinErrores((string) $r->getBody(), $uri);
            $this->assertStringNotContainsString("doesn't exist", (string) $r->getBody(), $uri);
            $this->assertStringNotContainsString('Unknown column', (string) $r->getBody(), $uri);
        }
        fwrite(STDERR, "\n[pantallas] " . count($pantallas) . ' en 200 sin errores');

        // Ajustes > Facturación sin mora (D4)
        $f = (string) $this->get('ajustes/facturacion')->getBody();
        $this->assertStringNotContainsString('mora_cliente', $f);
        $this->assertStringNotContainsString('mora_texto', $f);

        // Agenda: get_tipos responde y no devuelve tipos ISP (en base, la lista está vacía: D4)
        $tipos = $this->jsonCrudo($this->get('calendario/get_tipos'));
        $this->assertIsArray($tipos, 'calendario/get_tipos debe responder JSON');
        $this->assertSame(
            array_column(db_connect()->table('calendar_tipos')->get()->getResultArray(), 'titulo'),
            array_column($tipos['row'] ?? [], 'titulo'),
            'calendario/get_tipos responde {"row": [...]} con los tipos de calendar_tipos'
        );

        // N46: el buscador sigue encontrando al cliente sin servicio
        $r = $this->jsonCrudo($this->get('clientes/searchcliente', ['term' => 'smoke_a5_cli']));
        $this->assertSame([$cliente], array_map('intval', array_column($r ?? [], 'id')));
    }
}
