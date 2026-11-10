<?php

require_once __DIR__ . '/SmokeTrait.php';

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0a2: limpieza ISP de Calendario, Formatos, Ajustes, SMS/Oxxo, Reportes y librerías de sucursal.
 */
final class SmokeA2Test extends CIUnitTestCase
{
    use SmokeTrait;

    private function estado(string $uri, string $metodo = 'get'): int
    {
        try {
            return ($metodo === 'get' ? $this->get($uri) : $this->post($uri))->response()->getStatusCode();
        } catch (PageNotFoundException) {
            return 404;
        }
    }

    private function checksum(string $tabla): string
    {
        return (string) db_connect()->query("CHECKSUM TABLE $tabla")->getRow()->Checksum;
    }

    /** Calendario: sin soportes/instalaciones; búsqueda sin JOIN ISP, sin inyección, con sucursal y permiso. */
    public function testCalendario(): void
    {
        $sin = $this->crearClienteNucleo('sin_servicio');
        $this->crearClienteNucleo('otro');

        $r = $this->json($this->get('calendario/get_clientes_search', ['term' => 'smoke_sin']));
        $this->assertSame([$sin], array_map('intval', array_column($r, 'id')), 'Debe encontrar al cliente sin servicio ISP');
        $this->assertSame(['', ''], [$r[0]['nodo'], $r[0]['avatar']], 'Claves nodo/avatar conservadas vacías');
        fwrite(STDERR, "\n[busqueda después] term=smoke_sin → " . json_encode($r, JSON_UNESCAPED_UNICODE));

        $inyeccion = $this->json($this->get('calendario/get_clientes_search', ['term' => "x' OR '1'='1"]));
        $this->assertSame([], $inyeccion ?? [], 'La inyección devolvió clientes');
        fwrite(STDERR, "\n[SQLi] term=x' OR '1'='1 → " . json_encode($inyeccion));

        $op = $this->crearOperador('suc2', '2', extra: ['AGENDA' => 1]);
        $this->como($op, '2');
        $this->assertSame([], $this->json($this->get('calendario/get_clientes_search', ['term' => 'smoke_']))  ?? [], 'Ve clientes de otra sucursal');
        $this->como($this->crearOperador('sinpermiso', '%%'), '%%');
        $this->assertStringContainsString('ACCESO DENEGADO', strtoupper($this->texto($this->get('calendario/get_clientes_search', ['term' => 'smoke_']))) . strtoupper($this->get('calendario/get_clientes_search', ['term' => 'smoke_'])->getBody()));
        $this->como($this->operadorAdmin(), '%%');

        // Eventos del calendario: crear, mover (resize) y renombrar (update_title) con tabla=calendar
        $n   = $this->json($this->post('calendario/new_evento', ['title' => 'smoke_evento_a2', 'startdate' => date('Y-m-d') . 'T10:00:00',
            'zone' => '06:00', 'color' => '#00a65a', 'id_cliente' => $sin, 'sucursal' => 1]));
        $this->assertSame('success', $n['status'] ?? null);
        $mov = $this->json($this->post('calendario/resize', ['title' => 'smoke_evento_a2', 'start' => date('Y-m-d') . ' 11:00:00',
            'end' => date('Y-m-d') . ' 12:00:00', 'eventid' => $n['eventid'], 'tabla' => 'calendar', 'id_cliente' => $sin]));
        $this->assertSame('success', $mov['status'] ?? null, 'resize calendar');
        $tit = $this->json($this->post('calendario/update_title', ['title' => 'smoke_evento_a2b', 'descripcion' => 'x', 'eventid' => $n['eventid'],
            'id_cliente' => $sin, 'sucursal' => 1, 'tabla' => 'calendar']));
        $this->assertSame('success', $tit['status'] ?? null, 'update_title calendar');
        $isp = $this->json($this->post('calendario/resize', ['title' => 't', 'start' => date('Y-m-d H:i:s'), 'end' => date('Y-m-d H:i:s'),
            'eventid' => 1, 'tabla' => 'soporte', 'id_cliente' => $sin]));
        $this->assertSame('failed', $isp['status'] ?? null, 'tabla=soporte ya no actualiza nada');
        $this->assertStringContainsString('smoke_evento_a2b', $this->get('calendario/get_eventos', ['sucursal' => 1])->getBody());
    }

    private function operadorAdmin(): int
    {
        return (int) db_connect()->table('login')->select('id')->where('username', 'smoke_admin')->get()->getRow()->id;
    }

    /** Formatos: solo Carta de adeudo, y genera su PDF. */
    public function testFormatos(): void
    {
        $r = $this->get('formatos');
        $r->assertStatus(200);
        $this->sinErrores($r->getBody(), 'formatos');
        $this->assertStringContainsString('Carta de adeudo', $r->getBody());
        foreach (['Contrato de servicio', 'Soporte', 'Mantenimiento', 'CCTV', 'Levantamiento', 'ÚNNet', 'list-ti', 'get_tickets_json'] as $no) {
            $this->assertStringNotContainsString($no, $r->getBody(), "Formatos aún muestra '$no'");
        }

        // La Carta de adeudo escribe ./files/pdfs/.pdf (nombre vacío, defecto previo): se respalda y restaura ese archivo.
        $db  = db_connect();
        $id  = $this->crearClienteNucleo('adeudo');
        $db->table('facturas')->insert(['legal' => 0, 'idcliente' => $id, 'emitido' => date('Y-m-d'), 'vencimiento' => date('Y-m-d'),
            'pago' => '2000-01-01', 'total' => 350, 'forma' => '', 'estado' => 'No pagado', 'tipo' => 1, 'cobrado' => 0,
            'iva_igv' => 0, 'sub_total' => 350, 'impuesto' => 'NO']);
        // Formatos escribe en "./files/pdfs/" relativo al directorio de trabajo (raíz del proyecto), no en FCPATH.
        $archivo = getcwd() . '/files/pdfs/.pdf';
        $previo  = is_file($archivo) ? [file_get_contents($archivo), filemtime($archivo)] : null;
        try {
            ob_start();
            $this->get('formatos/viewformato', ['formato' => 8, 'id_cliente' => $id, 'cliente' => 'smoke_adeudo', 'fecha' => date('Y-m-d')]);
            ob_end_clean();
            $this->assertStringStartsWith('%PDF', (string) file_get_contents($archivo), 'La Carta de adeudo no generó PDF');
            fwrite(STDERR, "\n[formatos] Carta de adeudo → PDF de " . filesize($archivo) . " bytes");
        } finally {
            if ($previo !== null) {
                file_put_contents($archivo, $previo[0]);
                touch($archivo, $previo[1]);
            } elseif (is_file($archivo)) {
                unlink($archivo);
            }
        }
    }

    /** Ajustes: mosaicos, facturación idempotente (N9) y sucursales sin nodo (N10). */
    public function testAjustes(): void
    {
        $r = $this->get('ajustes');
        $r->assertStatus(200);
        $this->assertStringNotContainsString('#ajax/', $r->getBody());
        foreach (['Freeradius', 'Licencia', 'Migrar', 'Crontab', 'Portal cliente', 'Importar clientes', 'Ubicaciones', 'Cambios Masivos', 'Tickets', 'Zendesk'] as $no) {
            $this->assertStringNotContainsString($no, $r->getBody(), "Ajustes aún muestra '$no'");
        }
        $this->assertStringContainsString('#ajustes/ajuste_sucursal', $r->getBody());

        // N9: guardar la configuración de facturación con sus valores actuales no cambia tblconfiguration
        $f = $this->get('ajustes/facturacion');
        $this->sinErrores($f->getBody(), 'ajustes/facturacion');
        foreach (['reconexion', 'facturacontinua', 'sms_suspendido', 'no_activa_deuda', '/herramientas'] as $no) {
            $this->assertStringNotContainsString($no, $f->getBody(), "Facturación aún tiene '$no'");
        }
        $conf  = array_column(db_connect()->table('tblconfiguration')->select('setting, value')->get()->getResultArray(), 'value', 'setting');
        $campos = ['moneda_letra', 'moneda_unidad', 'currency', 'nfacturalegal', 'optlegal', 'mora_cliente', 'mora_texto', 'pdf_generado',
            'send_pagado', 'send_recibo', 'valida_pago', 'sms_alpagar'];
        $antes = $this->checksum('tblconfiguration');
        $res   = $this->post('ajustes/save_config_facturacion', ['ajuste' => array_intersect_key($conf, array_flip($campos))]);
        $despues = $this->checksum('tblconfiguration');
        fwrite(STDERR, "\n[N9] save_config_facturacion → '" . $this->texto($res) . "'; CHECKSUM(tblconfiguration) $antes → $despues");
        $this->assertSame($antes, $despues, 'Guardar con los mismos valores cambió tblconfiguration');

        // N10: alta y edición de sucursal sin nodo
        $nueva = $this->get('ajustes/new_sucursal');
        $nueva->assertStatus(200);
        $this->assertStringNotContainsString('nodos[]', $nueva->getBody());
        $alta = $this->post('ajustes/save_new_sucursal', ['sucursal' => ['nombre' => 'smoke_suc', 'alias' => 'smoke']]);
        $this->assertSame('1', $this->texto($alta), 'Alta de sucursal sin nodo');
        $id = (int) db_connect()->table('sucursal')->where('sucursal', 'smoke_suc')->get()->getRow()->id;
        $ed = $this->get('ajustes/editar_sucursal', ['idsucursal' => $id]);
        $this->sinErrores($ed->getBody(), 'editar_sucursal');
        $this->assertStringNotContainsString('nodos[]', $ed->getBody());
        $this->resetServices();
        $this->mockSession();
        $guardar = $this->withSession($this->sesion())->call('post', 'ajustes/save_editar_sucursal?idsucursal=' . $id,
            ['sucursal' => ['nombre' => 'smoke_suc', 'alias' => 'smoke2', 'direccion' => '', 'ubicacion' => '', 'telefono' => '', 'rfc' => '']]);
        $this->assertSame('1', $this->texto($guardar), 'Edición de sucursal sin nodo');
        $this->assertSame('smoke2', db_connect()->table('sucursal')->where('id', $id)->get()->getRow()->alias);
        fwrite(STDERR, "\n[N10 después] save_new_sucursal → '1' (id $id), editar → '1'; se borra por prefijo smoke_ al terminar");
    }

    /** SMS: sin grupos por router/emisor; "todos" sigue funcionando. */
    public function testSms(): void
    {
        $id = $this->crearClienteNucleo('sms', ['movil' => '5512345678']);
        $m  = $this->get('sms/modal_new_sms');
        $m->assertStatus(200);
        $this->sinErrores($m->getBody(), 'modal_new_sms');
        foreach (['ROUTER', 'EMISOR', 'RED IPV4', 'PLANES INTERNET'] as $no) {
            $this->assertStringNotContainsString($no, $m->getBody());
        }
        $this->assertStringContainsString('todos_all', $m->getBody());
        $j = $this->json($this->post('sms/find_clients', ['id' => 'todos_all', 'estado' => '0']));
        $this->assertSame('success', $j['estado'] ?? null);
        $this->assertContains($id, array_map('intval', array_column($j['salida'], 'id')));
        foreach (['sms/enviados', 'sms/get_enviados_json'] as $uri) {
            $r = $this->get($uri);
            $r->assertStatus(200);
            $this->sinErrores($r->getBody(), $uri);
        }
    }

    /** N6: Almacén y Finanzas responden igual (get_permiso_sucursal_almacen no cambió). */
    public function testAlmacenFinanzasReportes(): void
    {
        foreach (['almacen/productos_tools', 'almacen/get_productos', 'almacen/get_tipos_producto', 'almacen/get_accesorios',
            'finanzas/facturas', 'finanzas/get_transacciones', 'reportes/balance'] as $uri) {
            $r = $this->get($uri);
            $r->assertStatus(200);
            $this->sinErrores($r->getBody(), $uri);
        }
        $b = $this->post('reportes/get_balance', ['desde' => date('Y-m-01'), 'hasta' => date('Y-m-d')]);
        $b->assertStatus(200);
        $this->sinErrores($b->getBody(), 'reportes/get_balance');
    }

    public function testRutasRetiradasResponden404(): void
    {
        foreach (['ajustes/zonas', 'ajustes/get_zonas_json', 'ajustes/ajustes_tickets', 'ajustes/cambios_masivos', 'ajustes/tickets',
            'formatos/get_tickets_json', 'formatos/show_cctv_terminos', 'oxxo/update_table', 'oxxo/new_sms', 'oxxo/modal_new_sms',
            'reportes/get_reportes_json', 'reportes/index'] as $uri) {
            $codigo = $this->estado($uri);
            fwrite(STDERR, "\n[404] $uri → $codigo");
            $this->assertSame(404, $codigo, "$uri debería responder 404");
        }
        foreach (['generate_reference', 'pdf_reference', 'listenerAction', 'get_orden', 'show'] as $m) {
            $this->assertTrue(method_exists(\App\Controllers\Oxxo::class, $m), "Oxxo perdió $m");
        }
    }
}
