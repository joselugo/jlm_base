<?php

require_once __DIR__ . '/SmokeTrait.php';

use App\Models\Model_finanzas;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0a3: limpieza ISP de Finanzas y Cotizaciones.
 * Compara contra la línea base tomada antes de tocar código (writable/smoke/a3_antes.json, N32/N33/N31).
 */
final class SmokeA3Test extends CIUnitTestCase
{
    use SmokeTrait;

    private function antes(): array
    {
        $archivo = WRITEPATH . 'smoke/a3_antes.json';
        if (! is_file($archivo)) {
            $this->markTestSkipped('Sin línea base de a3 (writable/smoke/a3_antes.json)');
        }

        return json_decode((string) file_get_contents($archivo), true);
    }

    private function capturar(callable $consulta): array
    {
        try {
            return ['ok' => true, 'filas' => $this->normalizarListado($consulta())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => substr($e->getMessage(), 0, 160)];
        }
    }

    private function estado(string $uri): int
    {
        try {
            return $this->get($uri)->response()->getStatusCode();
        } catch (PageNotFoundException) {
            return 404;
        }
    }

    /** N32: los 6 listados con un cliente sin servicio ISP, contra la línea base (sin nodo/plan). */
    public function testListadosFinanzasN32(): void
    {
        $antes = $this->antes();
        $this->escenarioFinanzas();
        $m     = new Model_finanzas();
        $w     = 'u.id>0';
        $hoy   = date('Y-m-d');
        $desde = '2000-01-01 00:00:00';
        $hasta = date('Y-m-d H:i:s', strtotime('+1 day'));

        $despues = [
            'get_lista_facturas'                      => $this->capturar(fn () => $m->get_lista_facturas(date('Y-m-d', strtotime('-1 month')), date('Y-m-d', strtotime('+1 month')), 'cualquiera', $w)),
            'buscar_cliente'                          => $this->capturar(fn () => $m->buscar_cliente('smoke_fin', $w)),
            'get_operaciones_registradas_hoy'         => $this->capturar(fn () => $m->get_operaciones_registradas_hoy($hoy, 0, '0', $w)),
            'get_operaciones_registradas_hoy_reporte' => $this->capturar(fn () => $m->get_operaciones_registradas_hoy_reporte($hoy, 0, '0', $w)),
            'get_transacciones'                       => $this->capturar(fn () => $m->get_transacciones($desde, $hasta, 0, 'todos', $w)),
            'get_operaciones_registradas_reporte'     => $this->capturar(fn () => $m->get_operaciones_registradas_reporte($desde, $hasta, 0, 'todos', $w)),
        ];
        // Los ids dependen del orden de las pruebas dentro de la corrida: se comparan sin columnas de id.
        $sinIds = static function (array $x): array {
            if ($x['ok']) {
                $x['filas'] = array_map(static fn ($f) => array_diff_key($f, array_flip(['id', 'idcliente', 'idfactura', 'nfactura', 'idoperacion'])), $x['filas']);
            }

            return $x;
        };
        foreach ($despues as $k => $d) {
            $a = $sinIds($antes[$k]);
            $d = $sinIds($d);
            $txt = static fn ($x) => $x['ok'] ? count($x['filas']) . ' filas' : 'ERROR ' . $x['error'];
            fwrite(STDERR, "\n[N32] $k: antes " . $txt($a) . ' | después ' . $txt($d));
            if ($a['ok']) {
                $this->assertTrue($d['ok'], "$k funcionaba y ahora falla: " . ($d['error'] ?? ''));
                $this->assertSame($a['filas'], $d['filas'], "$k cambió su resultado (más allá de nodo/plan)");
            } elseif (! $d['ok']) {
                $this->assertDoesNotMatchRegularExpression('/nodo|plan|tblservicios|perfiles|server/i', $d['error'], "$k sigue fallando por una columna ISP");
            }
        }
        // buscar_cliente fallaba solo por se.nodo (ISP): ahora encuentra al cliente sin servicio.
        $this->assertTrue($despues['buscar_cliente']['ok']);
        $this->assertCount(1, $despues['buscar_cliente']['filas']);

        // Controladores: JSON sin nodo
        $b = $this->jsonCrudo($this->get('finanzas/buscar', ['term' => 'smoke_fin']));
        $this->assertSame('smoke_fin_sin_servicio', $b[0]['nombre'] ?? null);
        $this->assertArrayNotHasKey('nodo', $b[0]);
        // Estos dos endpoints leen la acción de la query string; el JSON trae HTML (botones), se valida por texto.
        $hoy = $this->texto($this->get('finanzas/transacciones?action=lista&forma_pago=0&operador=0'));
        $this->assertStringContainsString('"nombre":"smoke_fin_sin_servicio"', $hoy, 'Pagos registrados hoy');
        $this->assertStringNotContainsString('"nodo"', $hoy);
        $t = $this->texto($this->get('finanzas/get_transacciones_json?forma_pago=todos&operador=0&desde=01/01/2000&hora_desde=00:00&hasta='
            . date('d/m/Y', strtotime('+1 day')) . '&hora_hasta=23:59'));
        $this->assertSame(1, substr_count($t, '"nombre":"smoke_fin_sin_servicio"'), 'Transacciones');
        $this->assertStringNotContainsString('"nodo"', $t);
    }

    /** N33: get_id_operacion lee el impuesto de la factura; los llamadores solo usan idcliente y nombre. */
    public function testGetIdOperacionN33(): void
    {
        $antes = $this->antes()['get_id_operacion'];
        $e     = $this->escenarioFinanzas();
        $op    = (new Model_finanzas())->get_id_operacion($e['f1'])[0];
        fwrite(STDERR, "\n[N33] get_id_operacion: antes impuesto=" . var_export($antes['impuesto'], true) . " (tblavisouser, cliente sin config ISP) | después impuesto='" . $op->impuesto . "' (facturas)");
        $this->assertSame([$e['id'], $antes['nombre']], [(int) $op->idcliente, $op->nombre], 'Cambiaron los datos que usa la bitácora');
        $this->assertSame('SI', $op->impuesto, 'El impuesto debe salir de la factura');

        // Recibo POS (decisión 3): se genera sin get_max_fecha_pago; {corte} vacío.
        ob_start();
        $this->get('finanzas/transacciones?action=printer&tipo=recibopos&id=' . $e['f1']);
        ob_end_clean();
        $pdf = (string) file_get_contents(getcwd() . '/files/pdfs/finanzas_recibopos_pdf.pdf');
        $this->assertStringStartsWith('%PDF', $pdf, 'El recibo POS no generó PDF');
        $this->assertGreaterThan(time() - 120, filemtime(getcwd() . '/files/pdfs/finanzas_recibopos_pdf.pdf'), 'El PDF del recibo no se regeneró');
        fwrite(STDERR, "\n[recibo POS] PDF de " . strlen($pdf) . ' bytes generado');
    }

    /** N31: anular una factura con producto de almacén devuelve el stock (igual que antes). */
    public function testCancelarFacturaDevuelveStockN31(): void
    {
        $antes = $this->antes()['cancelinvoice'];
        $e     = $this->escenarioFinanzas();
        $r     = $this->post('finanzas/viewuser', ['action' => 'cancelinvoice', 'id' => $e['f2']]);
        $alm   = db_connect()->table('almacen')->where('id', $e['alm'])->get()->getRowArray();
        $despues = ['respuesta' => $this->texto($r), 'almacen_estado' => $alm['estado'], 'almacen_userid' => (int) $alm['userid']];
        fwrite(STDERR, "\n[N31] cancelinvoice: antes " . json_encode($antes) . ' | después ' . json_encode($despues));
        $this->assertSame($antes, $despues);
        $this->assertSame('anulado', db_connect()->table('facturas')->where('id', $e['f2'])->get()->getRow()->estado);
    }

    /** Decisiones 2 y 6: pantallas sin nodo ni promesas. */
    public function testPantallasFinanzas(): void
    {
        $e = $this->escenarioFinanzas();
        foreach (['finanzas/facturas', 'finanzas/registrar_pago', 'finanzas/get_transacciones', 'finanzas/agregar_pago_listapagos', 'finanzas/estadisticas'] as $uri) {
            $r = $this->get($uri);
            $r->assertStatus(200);
            $this->sinErrores($r->getBody(), $uri);
            foreach (['txt-router', 'Router', 'Promesas de pago', 'agregar_pago_listapromesa', 'options_nodos'] as $no) {
                $this->assertStringNotContainsString($no, $r->getBody(), "$uri aún contiene '$no'");
            }
        }
        $inv = $this->post('finanzas/addpago', ['action' => 'getinvoice', 'id' => $e['id']]);
        $this->sinErrores($inv->getBody(), 'addpago getinvoice');
        foreach (['Promesa de pago', 'validpromesa', 'fechalimite'] as $no) {
            $this->assertStringNotContainsString($no, $inv->getBody());
        }
        $this->assertStringContainsString('Solo registrar pago', $inv->getBody());
        // Estadísticas de pagos: defecto PREVIO (falla igual en HEAD con ONLY_FULL_GROUP_BY de MySQL 8, no es ISP).
        // Se documenta: con pagos en el año, la consulta falla por tabla.fecha_pago, no por tablas ISP.
        try {
            $this->get('finanzas/pagos_estadisticas', ['sucursal' => 0, 'ano' => date('Y')]);
            fwrite(STDERR, "\n[estadisticas] pagos_estadisticas respondió sin error");
        } catch (\Throwable $ex) {
            fwrite(STDERR, "\n[estadisticas] defecto previo: " . substr($ex->getMessage(), 0, 110));
            $this->assertDoesNotMatchRegularExpression('/tblservicios|nodo|perfiles/i', $ex->getMessage());
        }
    }

    /** Cotizaciones: sin planes de internet; acepCot sigue generando la factura. */
    public function testCotizaciones(): void
    {
        $prod = $this->json($this->get('cotizaciones/get_all_productos_json'));
        $this->assertNotContains('plan', array_column($prod['data'], 'tipo'), 'Siguen apareciendo planes de internet');
        $this->assertSame('', $this->texto($this->post('cotizaciones/addCarrito', ['id_producto' => 1, 'tipo' => 'plan'])));

        // acepCot sobre una cotización de un cliente smoke_ (incrementa nfacturalegal: se restaura con WHERE)
        $db      = db_connect();
        $legal   = $db->table('tblconfiguration')->select('value')->where('setting', 'nfacturalegal')->get()->getRow()->value;
        $cliente = $this->crearClienteNucleo('cot_acep');
        try {
            $r = $this->post('cotizaciones/save_update_cotizacion', [
                'id_cot' => '', 'id_cliente' => $cliente, 'nombres' => 'smoke_cot_acep', 'domicilio_completo' => 'x', 'telefono' => '0',
                'correo' => 'smoke@example.com', 'fecha_cot' => date('Y-m-d'), 'fecha_ven' => date('Y-m-d', strtotime('+10 days')),
                'impuesto' => 'SI', 'subtotal_carrito' => 100, 'descuento_carrito' => 0, 'total_carrito' => 116, 'iva_carrito' => 16,
                'notas' => 'smoke', 'sucursal' => 1,
            ]);
            $this->assertSame('1', $this->texto($r));
            $id = (int) $db->table('cotizaciones')->selectMax('id')->where('nombres', 'smoke_cot_acep')->get()->getRow()->id;
            $this->assertSame('1', $this->texto($this->post('cotizaciones/acepCot', ['id' => $id])), 'acepCot');
            $this->assertSame(1, $db->table('facturas')->where('idcliente', $cliente)->countAllResults(), 'acepCot no generó la factura');
            $this->assertStringContainsString('%PDF-', $this->get("cotizaciones/pdf/$id")->getBody());
        } finally {
            $db->table('tblconfiguration')->where('setting', 'nfacturalegal')->update(['value' => $legal]);
        }
    }

    public function testRutasRetiradasResponden404(): void
    {
        foreach (['cotizaciones/new_sms', 'cotizaciones/notas', 'cotizaciones/documentos', 'cotizaciones/get_historial_json',
            'cotizaciones/save_new_cliente', 'cotizaciones/retirar_activar', 'cotizaciones/get_data_mail', 'cotizaciones/new_mail',
            'cotizaciones/dowload_doc', 'finanzas/agregar_pago_listapromesa'] as $uri) {
            $codigo = $this->estado($uri);
            fwrite(STDERR, "\n[404] $uri → $codigo");
            $this->assertSame(404, $codigo, "$uri debería responder 404");
        }
    }
}
