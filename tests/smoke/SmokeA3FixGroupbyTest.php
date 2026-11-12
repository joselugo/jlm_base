<?php

require_once __DIR__ . '/SmokeTrait.php';

use App\Models\Model_finanzas;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0a3-fix-groupby (N38): las 3 consultas corregidas con ANY_VALUE devuelven lo mismo que la versión
 * anterior al arreglo ejecutada SIN ONLY_FULL_GROUP_BY (como funcionaba en MySQL 5.x).
 *
 * Referencia: Model_finanzas del commit 70c2788 (último antes del arreglo), cargado como Model_finanzas_ref.
 * El sql_mode se cambia solo en la sesión y se restaura; no se toca @@GLOBAL.sql_mode (N43).
 */
final class SmokeA3FixGroupbyTest extends CIUnitTestCase
{
    use SmokeTrait;

    private const REF = '70c2788';

    private function modeloReferencia(): object
    {
        if (! class_exists('App\Models\Model_finanzas_ref', false)) {
            $src = shell_exec('git -C ' . escapeshellarg(ROOTPATH) . ' show ' . self::REF . ':app/Models/Model_finanzas.php');
            $this->assertIsString($src, 'No se pudo leer Model_finanzas de ' . self::REF);
            $src = preg_replace('/class\s+Model_finanzas\b/', 'class Model_finanzas_ref', $src, 1);
            $archivo = WRITEPATH . 'smoke/Model_finanzas_ref.php';
            file_put_contents($archivo, $src);
            require_once $archivo;
        }

        return new \App\Models\Model_finanzas_ref();
    }

    /** Escenario: factura pagada, factura con pago parcial (1 saldo), factura con 2 saldos y un gasto. */
    private function escenario(): array
    {
        $db  = db_connect();
        $hoy = date('Y-m-d');
        $e   = $this->escenarioFinanzas();
        $factura = static fn (float $total) => ['legal' => 0, 'idcliente' => $e['id'], 'emitido' => $hoy, 'vencimiento' => $hoy,
            'pago' => '2000-01-01', 'total' => $total, 'forma' => '', 'estado' => 'No pagado', 'tipo' => 1, 'cobrado' => 0,
            'iva_igv' => 0, 'sub_total' => $total, 'impuesto' => 'NO'];

        // f3: pago parcial (200, se cobran 150) → addpago genera un saldo de 50
        $db->table('facturas')->insert($factura(200));
        $f3 = (int) $db->insertID();
        $r = $this->post('finanzas/addpago', ['action' => 'newpago', 'tipopago' => 1, 'id-cliente' => $e['id'], 'p-facturas' => $f3,
            'p-comision' => 0, 'p-transaccion' => 'smoke_tx3', 'p-nlegal' => 0, 'p-forma' => 'Efectivo', 'p-forma-desc' => '',
            'p-dia' => 5, 'p-total' => 150, 'p-notas' => 'smoke', 'radio_print' => 'none', 'p-tipofc' => 1]);
        $this->assertSame('OK', $this->json($r)['estado'] ?? null, 'Pago parcial');
        $this->assertSame(1, $db->table('saldos')->where('idorigen', $f3)->countAllResults(), 'El pago parcial no generó saldo');

        // f4: dos saldos (caso no determinista) + su operación
        $db->table('facturas')->insert($factura(90));
        $f4 = (int) $db->insertID();
        foreach ([10, 20] as $monto) {
            $db->table('saldos')->insert(['iduser' => $e['id'], 'idorigen' => $f4, 'iddestino' => 0, 'estado' => 'no cobrado', 'monto' => $monto,
                'fecha' => $hoy, 'descripcion' => 'smoke_saldo', 'codigopasarela' => '']);
        }
        $r = $this->post('finanzas/addpago', ['action' => 'newpago', 'tipopago' => 1, 'id-cliente' => $e['id'], 'p-facturas' => $f4,
            'p-comision' => 0, 'p-transaccion' => 'smoke_tx4', 'p-nlegal' => 0, 'p-forma' => 'Efectivo', 'p-forma-desc' => '',
            'p-dia' => 5, 'p-total' => 90, 'p-notas' => 'smoke', 'radio_print' => 'none', 'p-tipofc' => 1]);
        $this->assertSame('OK', $this->json($r)['estado'] ?? null, 'Pago de f4');

        $db->table('gastos')->insert(['descripcion' => 'smoke_gasto', 'fecha' => $hoy, 'tipo' => 'egreso', 'monto' => 30, 'idadmin' => 0,
            'referencia' => '', 'idsucursal' => 1, 'recurrente' => 0, 'archivo' => '', 'uid' => '', 'tipo_gasto' => 0, 'estatus' => 0,
            'to_login' => 0, 'nota' => '', 'proveedor' => 0]);

        return $e + ['f3' => $f3, 'f4' => $f4];
    }

    /** @return array{lista: list<array>, reporte: list<array>, estadisticas: list<array>} */
    private function consultar(object $m): array
    {
        $w     = 'u.id>0';
        $desde = '2000-01-01 00:00:00';
        $hasta = date('Y-m-d H:i:s', strtotime('+1 day'));
        $solo  = static fn ($filas) => array_values(array_map(static fn ($f) => (array) $f,
            array_filter($filas ?: [], static fn ($f) => str_starts_with((string) ((array) $f)['nombre'], 'smoke_'))));

        return [
            'lista'        => $solo($m->get_lista_facturas(date('Y-m-d', strtotime('-1 month')), date('Y-m-d', strtotime('+1 month')), 'cualquiera', $w)),
            'reporte'      => $solo($m->get_operaciones_registradas_reporte($desde, $hasta, 0, 'todos', $w)),
            'estadisticas' => array_map(static fn ($f) => (array) $f, $m->get_estadisticas(0, date('Y')) ?: []),
        ];
    }

    public function testMismoResultadoQueAntesDeOnlyFullGroupBy(): void
    {
        $e  = $this->escenario();
        $db = \Config\Database::connect('default');

        // Antes: modelo de 70c2788, sesión SIN ONLY_FULL_GROUP_BY
        $modo = $db->query('SELECT @@SESSION.sql_mode m')->getRow()->m;
        $db->query("SET SESSION sql_mode = REPLACE(@@SESSION.sql_mode, 'ONLY_FULL_GROUP_BY', '')");
        try {
            $antes = $this->consultar($this->modeloReferencia());
        } finally {
            $db->query('SET SESSION sql_mode = ' . $db->escape($modo));
        }
        $this->assertSame($modo, $db->query('SELECT @@SESSION.sql_mode m')->getRow()->m, 'No se restauró el sql_mode de la sesión');
        $this->assertStringContainsString('ONLY_FULL_GROUP_BY', $db->query('SELECT @@GLOBAL.sql_mode m')->getRow()->m, '@@GLOBAL.sql_mode cambió');

        // Después: modelo corregido, modo actual del servidor (con ONLY_FULL_GROUP_BY)
        $this->assertStringContainsString('ONLY_FULL_GROUP_BY', $modo);
        $despues = $this->consultar(new Model_finanzas());

        foreach (['lista', 'reporte', 'estadisticas'] as $k) {
            fwrite(STDERR, "\n[N38] $k: antes " . count($antes[$k]) . ' filas | después ' . count($despues[$k]) . ' filas');
        }
        // Caso no determinista (f4, 2 saldos): se reporta si eligen fila distinta, no se fuerza.
        $f4  = static fn ($filas, $col, $campo) => array_values(array_filter($filas, static fn ($f) => (int) $f[$col] === $campo));
        $a4  = $f4($antes['lista'], 'idfactura', $e['f4']);
        $d4  = $f4($despues['lista'], 'idfactura', $e['f4']);
        fwrite(STDERR, "\n[N38] factura con 2 saldos: saldo antes=" . ($a4[0]['saldo'] ?? '?') . ' después=' . ($d4[0]['saldo'] ?? '?')
            . (($a4[0]['saldo'] ?? null) === ($d4[0]['saldo'] ?? null) ? ' (misma fila)' : ' (FILA DISTINTA: no determinismo de ANY_VALUE)'));
        $sinF4 = static fn ($filas) => array_values(array_filter($filas, static fn ($f) => (int) ($f['idfactura'] ?? $f['nfactura'] ?? 0) !== $e['f4']));
        $this->assertSame($sinF4($antes['lista']), $sinF4($despues['lista']), 'Facturas: cambió el resultado');
        $this->assertSame(count($antes['lista']), count($despues['lista']), 'Facturas: cambió el número de filas');
        $this->assertSame($sinF4($antes['reporte']), $sinF4($despues['reporte']), 'Reporte: cambió el resultado');
        $this->assertSame(count($antes['reporte']), count($despues['reporte']), 'Reporte: cambió el número de filas');
        $this->assertSame($antes['estadisticas'], $despues['estadisticas'], 'Estadísticas: cambió el resultado');
        $this->assertNotEmpty($despues['lista']);
        $this->assertNotEmpty($despues['reporte']);
        $this->assertNotEmpty($despues['estadisticas']);
        $this->assertTrue((bool) array_filter($despues['lista'], static fn ($f) => $f['saldo'] !== null), 'Ninguna factura trajo saldo: el escenario no ejercita s.monto');
    }

    /** Las 3 pantallas responden y el buscador de Registrar pago sigue funcionando. */
    public function testPantallas(): void
    {
        $this->escenario();
        $desde = date('d/m/Y', strtotime('-1 month'));
        $hasta = date('d/m/Y', strtotime('+1 month'));
        $lista = $this->texto($this->get("finanzas/get_facturas?action=lista&state=cualquiera&from=$desde&to=$hasta"));
        $this->assertStringContainsString('"nombre":"smoke_fin_sin_servicio"', $lista, 'Facturas no respondió JSON');
        $this->sinErrores($lista, 'get_facturas');

        $est = $this->texto($this->get('finanzas/pagos_estadisticas?sucursal=0&ano=' . date('Y')));
        $this->assertStringContainsString('"data"', $est, 'Estadísticas no respondió JSON');
        $this->sinErrores($est, 'pagos_estadisticas');

        $pdf = getcwd() . '/files/pdfs/reporte_pdf.pdf';
        ob_start();
        $this->post('finanzas/viewreporte_transacciones', ['forma_pago' => 'todos', 'operador' => 0, 'start' => '01/01/2000',
            'end' => date('d/m/Y', strtotime('+1 day')), 'hora_desde' => '00:00', 'hora_hasta' => '23:59']);
        ob_end_clean();
        $this->assertGreaterThan(time() - 120, filemtime($pdf), 'El reporte PDF de Transacciones no se generó');
        $this->assertStringStartsWith('%PDF', (string) file_get_contents($pdf));
        fwrite(STDERR, "\n[pantallas] Facturas JSON, Estadísticas JSON, reporte PDF " . filesize($pdf) . ' bytes');

        $b = $this->jsonCrudo($this->get('finanzas/buscar?term=smoke_fin'));
        $this->assertSame('smoke_fin_sin_servicio', $b[0]['nombre'] ?? null, 'Buscador de Registrar pago');
    }
}
