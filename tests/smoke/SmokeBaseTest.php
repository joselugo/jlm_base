<?php

require_once __DIR__ . '/SmokeTrait.php';

use App\Libraries\Class_seguridad;
use App\Models\UsuarioModel;
use App\DTO\UsuarioSesion;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Smoke test del sistema base contra jlm_base (sin DatabaseTestTrait: no recrea nada).
 * R9: solo crea registros smoke_ y solo borra por ese prefijo (ver SmokeTrait).
 */
final class SmokeBaseTest extends CIUnitTestCase
{
    use SmokeTrait;

    public function testLoginPublico(): void
    {
        $r = $this->call('get', '/');
        $r->assertStatus(200);
        $this->assertStringContainsStringIgnoringCase('password', $r->getBody());
    }

    public function testInicioYWidgets(): void
    {
        // smoke_admin tiene los widgets; la primera visita del día puede mostrar la pantalla de cumpleaños.
        $this->get('index/home');
        $r = $this->get('index/home');
        $r->assertStatus(200);
        $this->assertStringContainsString('Bienvenido', $r->getBody());
        $this->sinErrores($r->getBody(), 'index/home');
        foreach (['home_total_online', 'home_soporte_activo', 'home-emisores', 'class="badge bg-green f-s-10 r-3"'] as $id) {
            $this->assertStringNotContainsString($id, $r->getBody(), "Inicio aún tiene el widget ISP $id");
        }
        $this->assertStringContainsString('home_cores_cpu', $r->getBody(), 'Falta el panel de CPU/memoria/disco');

        $j     = $this->post('dashboard/get_data', ['action' => 'status']);
        $datos = $this->json($j);
        $this->assertIsArray($datos, 'dashboard/get_data no devolvió JSON: ' . substr($j->getBody(), 0, 300));
        $this->assertArrayHasKey('pagoshoy', $datos);
        $this->assertArrayHasKey('cores', $datos);
        $this->assertArrayNotHasKey('online', $datos, 'Sigue calculando clientes en línea');
        $this->assertArrayNotHasKey('r1', $datos, 'Sigue calculando routers');
    }

    public function testMenu(): void
    {
        // Solo lectura del menú del admin 18.
        $_SESSION = UsuarioSesion::desdeUsuario((new UsuarioModel())->find(self::$admin))->aSesion();
        $menu     = (new Class_seguridad())->pintar_menu(self::$admin);
        foreach (['Cotizaciones', 'Calendario', 'Finanzas', 'Formatos', 'Ajustes', 'SMS', 'Servicios'] as $m) {
            $this->assertStringContainsString("<span>$m</span>", $menu, "Falta $m en el menú");
        }
        $this->assertStringContainsString('Almac', $menu);
        $this->assertStringNotContainsString('<span>Clientes</span>', $menu, 'Clientes sigue en el menú');
        foreach (['clientes/instalaciones', 'clientes/mapaclientes'] as $url) {
            $this->assertStringNotContainsString($url, $menu, "$url sigue en el menú");
        }
    }

    public function testPlantillasEventosRenderizan(): void
    {
        $db   = db_connect();
        $nSuc = $db->table('sucursal')->countAllResults();
        $tipos = ['cotizacion_evento', 'cotizacion_evento_pie', 'cotizacion_evento_mail', 'contrato_evento',
            'recibo_evento', 'recordatorio_pago_evento', 'recordatorio_pago_evento_sms'];
        foreach ($tipos as $t) {
            $this->assertSame($nSuc, $db->table('formatos')->where('tipoaviso', $t)->countAllResults(), "Plantilla $t por sucursal");
        }
        $this->assertSame(1, $db->table('calendar_tipos')->where('titulo', 'Evento')->countAllResults());
        $this->assertSame('50', ajuste_sistema('eventos_anticipo_pct'));

        $ejemplo = ['{url}' => '', '{folio}' => 'E-1', '{nombre_cliente}' => 'Cliente', '{items}' => '<tr><td>1</td><td>S1</td><td>Audio</td><td>x</td><td>1</td><td>1</td><td>serv</td><td>1</td></tr>',
            '{servicios}' => '<p>servicios</p>', '{plan_pagos}' => '<p>plan</p>'];
        foreach (['cotizacion_evento', 'contrato_evento', 'recibo_evento'] as $t) {
            $html = html_entity_decode((string) $db->table('formatos')->where('tipoaviso', $t)->get(1)->getRow()->html);
            $html = preg_replace('~<tr[^>]*>\s*<td[^>]*>\s*\{items\}\s*</td>\s*</tr>~i', '{items}', $html);
            $html = strtr($html, $ejemplo + \App\Libraries\CamposPlantilla::valores($html, $db->table('sucursal')->get(1)->getRow()));
            $mpdf = new \Mpdf\Mpdf(['format' => 'LETTER', 'tempDir' => sys_get_temp_dir()]);
            $mpdf->WriteHTML($html);
            $this->assertStringStartsWith('%PDF', $mpdf->Output('', 'S'), "$t no genera PDF");
        }
    }

    public function testMenuEventos(): void
    {
        $_SESSION = UsuarioSesion::desdeUsuario((new UsuarioModel())->find(self::$admin))->aSesion();
        $seg      = new Class_seguridad();
        $menu     = $seg->pintar_menu(self::$admin);
        $this->assertStringContainsString('<span>Eventos</span>', $menu, 'Falta el padre EVENTOS');
        $this->assertStringContainsString('fas fa-glass-cheers', $menu);
        foreach (['eventos/agenda', 'eventos', 'eventos_clientes', 'eventos_catalogo', 'eventos_contratos',
            'eventos_cobranza', 'eventos_seguimientos', 'eventos/reportes'] as $url) {
            $this->assertStringContainsString('href="#' . $url . '" data-toggle="ajax"', $menu, "Falta el hijo $url");
        }
        $this->assertLessThan(strpos($menu, '#eventos/reportes'), strpos($menu, '#eventos/agenda'));
        $this->assertLessThan(strpos($menu, '<span>Eventos</span>'), strpos($menu, '<span>Servicios</span>'));
        foreach (['Cancelar eventos', 'Aplicar descuentos', 'Próximos eventos'] as $noMenu) {
            $this->assertStringNotContainsString($noMenu, $menu, "$noMenu no debe estar en el menú");
        }
        $this->assertSame(1, $seg->verificar_permiso(self::$admin, $seg->clave_permiso('EVENTOS')));
        foreach (['EVENTOS_LISTA', 'EVENTOS_COBRANZA', 'EVENTOS_CANCELAR', 'WIDGET EVENTOS PROXIMOS'] as $clave) {
            $this->assertSame(3, $seg->verificar_permiso(self::$admin, $seg->clave_permiso($clave)), $clave);
        }
    }

    public function testCotizaciones(): void
    {
        $r = $this->get('cotizaciones');
        $r->assertStatus(200);
        $this->assertStringContainsString('Lista Cotizaciones', $r->getBody());

        $db = db_connect();
        $r  = $this->post('cotizaciones/save_update_cotizacion', [
            'id_cot' => '', 'id_cliente' => 0, 'nombres' => 'smoke_cotizacion', 'domicilio_completo' => 'x',
            'telefono' => '0', 'correo' => 'smoke@example.com', 'fecha_cot' => date('Y-m-d'),
            'fecha_ven' => date('Y-m-d', strtotime('+10 days')), 'impuesto' => 'SI', 'subtotal_carrito' => 100,
            'descuento_carrito' => 0, 'total_carrito' => 116, 'iva_carrito' => 16, 'notas' => 'smoke', 'sucursal' => 1,
        ]);
        $this->assertSame('1', $this->texto($r), 'Crear cotización: ' . substr($r->getBody(), 0, 300));
        $id = (int) $db->table('cotizaciones')->selectMax('id')->where('nombres', 'smoke_cotizacion')->get()->getRow()->id;

        $lista = $this->json($this->get('cotizaciones/get_cotizaciones_json'));
        $this->assertContains($id, array_map('intval', array_column($lista['data'], 'id')));

        $pdf = $this->get("cotizaciones/pdf/$id");
        $this->assertStringContainsString('%PDF-', $pdf->getBody(), 'El PDF no se generó');

        $mail = $this->post('cotizaciones/resendmail', ['id' => $id]);
        fwrite(STDERR, "\n[info] cotizaciones/resendmail respondió: '" . $this->texto($mail) . "' (1 = enviado, 2 = falló el envío SMTP)\n");
    }

    public function testCalendario(): void
    {
        $r = $this->get('calendario');
        $r->assertStatus(200);
        $this->sinErrores($r->getBody(), 'calendario');

        // Con cliente: borrar un evento sin cliente falla por un defecto previo (get_evento_by_id usa INNER JOIN; F3).
        $idcliente = $this->crearClienteNucleo('cal');
        $n         = $this->post('calendario/new_evento', [
            'title' => 'smoke_evento', 'startdate' => date('Y-m-d') . 'T10:00:00', 'zone' => '06:00',
            'color' => '#00a65a', 'id_cliente' => $idcliente, 'sucursal' => 1,
        ]);
        $res = $this->json($n);
        $this->assertSame('success', $res['status'] ?? null, 'Crear evento: ' . $n->getBody());
        $this->assertStringContainsString('smoke_evento', $this->get('calendario/get_eventos', ['sucursal' => 1])->getBody());
        $this->assertStringContainsString('success', $this->post('calendario/delete_evento', ['eventid' => $res['eventid'], 'tabla' => 'calendar'])->getBody());
    }

    public function testFinanzasCobroSinMikrotik(): void
    {
        foreach (['finanzas/facturas', 'finanzas/get_transacciones'] as $uri) {
            $r = $this->get($uri);
            $r->assertStatus(200);
            $this->sinErrores($r->getBody(), $uri);
        }

        $db        = db_connect();
        $idcliente = $this->crearClienteNucleo('cliente', ['estado' => 'SUSPENDIDO']);
        $db->table('facturas')->insert([
            'legal' => 0, 'idcliente' => $idcliente, 'emitido' => date('Y-m-d'), 'vencimiento' => date('Y-m-d'),
            'pago' => '2000-01-01', 'total' => 100, 'forma' => '', 'estado' => 'No pagado', 'tipo' => 1, 'cobrado' => 0,
            'iva_igv' => 0, 'sub_total' => 100, 'impuesto' => 'NO',
        ]);
        $idfactura = $db->insertID();

        $r = $this->post('finanzas/addpago', [
            'action' => 'newpago', 'tipopago' => 1, 'id-cliente' => $idcliente, 'p-facturas' => $idfactura,
            'p-comision' => 0, 'p-transaccion' => 'smoke_tx', 'p-nlegal' => 0, 'p-forma' => 'Efectivo',
            'p-forma-desc' => '', 'p-dia' => 5, 'p-total' => 100, 'p-notas' => 'smoke', 'radio_print' => 'none',
            'p-tipofc' => 1,
        ]);
        $res = $this->json($r);
        $this->assertSame('OK', $res['estado'] ?? null, 'Cobro: ' . substr($r->getBody(), 0, 300));
        $this->assertSame('pagado', $db->table('facturas')->where('id', $idfactura)->get()->getRow()->estado);
        $this->assertSame(1, $db->table('operaciones')->where('nfactura', $idfactura)->countAllResults());
        $this->assertSame('SUSPENDIDO', $db->table('usuarios2')->where('id', $idcliente)->get()->getRow()->estado,
            'El cobro cambió el estado del cliente');
    }

    public function testOtrasPantallas(): void
    {
        foreach (['ajustes', 'formatos', 'almacen/productos_tools', 'sms/enviados', 'servicios/personalizado'] as $uri) {
            $r = $this->get($uri);
            $r->assertStatus(200);
            $this->sinErrores($r->getBody(), $uri);
            $this->assertGreaterThan(200, strlen($r->getBody()), "$uri respondió vacío");
        }
    }
}
