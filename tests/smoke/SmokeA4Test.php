<?php

require_once __DIR__ . '/SmokeTrait.php';

use App\Models\Model_clientes;
use App\Models\Model_log;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0a4: limpieza ISP de Clientes.
 *  - searchcliente reescrito (N46, N58, N65, D7): cliente sin servicio, inyección SQL, sucursal, permiso,
 *    término vacío, búsqueda por móvil y correo, término escapado en el SQL.
 *  - get_log_cliente (D5, N66) y la pestaña de bitácora.
 *  - Alta, ficha, edición, retiro y baja sin tocar tablas ISP (tblavisouser, tblservicios, instalaciones).
 *  - Rutas borradas → 404.
 */
final class SmokeA4Test extends CIUnitTestCase
{
    use SmokeTrait;

    private const TABLAS_ISP = ['tblavisouser', 'tblservicios', 'instalaciones'];

    private function estado(string $uri): int
    {
        try {
            return $this->get($uri)->response()->getStatusCode();
        } catch (PageNotFoundException) {
            return 404;
        }
    }

    /**
     * Filas de cada tabla ISP, o "no existe" (desde F2-0a5 las tres se borraron: N84).
     *
     * @return array<string, int|string>
     */
    private function conteoIsp(): array
    {
        $db = db_connect();

        return array_combine(self::TABLAS_ISP, array_map(
            static fn ($t) => $db->tableExists($t, false) ? $db->table($t)->countAllResults() : 'no existe',
            self::TABLAS_ISP
        ));
    }

    private function operadorAdmin(): int
    {
        return (int) db_connect()->table('login')->select('id')->where('username', 'smoke_admin')->get()->getRow()->id;
    }

    private function buscar(string $termino): ?array
    {
        return $this->jsonCrudo($this->get('clientes/searchcliente', ['action' => 'listauser', 'term' => $termino]));
    }

    /** N46/N58/N65/D7 */
    public function testSearchcliente(): void
    {
        $sin = $this->crearClienteNucleo('a4_busca', ['movil' => '5550004321', 'correo' => 'smoke_a4@ejemplo.test']);

        // Cliente sin servicio aparece, con las 10 claves y "nodo" vacío
        $r = $this->buscar('smoke_a4_bus');
        $this->assertSame([$sin], array_map('intval', array_column($r ?? [], 'id')), 'Debe encontrar al cliente sin servicio');
        $this->assertSame(['value', 'socio', 'id', 'nombre', 'movil', 'correo', 'direccion', 'nodo', 'avatar', 'token'], array_keys($r[0]));
        $this->assertSame('', $r[0]['nodo']);
        $this->assertSame('#' . strtoupper(substr(md5((string) $sin), 0, 6)), $r[0]['avatar'], 'Color de avatar determinista por md5(id)');
        $this->assertSame($r[0]['avatar'], $this->buscar('smoke_a4_bus')[0]['avatar'], 'El color no cambia entre llamadas');
        $this->assertStringNotContainsString('Server:', $r[0]['socio']);
        fwrite(STDERR, "\n[searchcliente] term=smoke_a4_bus → " . json_encode($r, JSON_UNESCAPED_UNICODE));

        // D7: móvil y correo
        $this->assertSame([$sin], array_map('intval', array_column($this->buscar('5550004321') ?? [], 'id')), 'Búsqueda por móvil');
        $this->assertSame([$sin], array_map('intval', array_column($this->buscar('smoke_a4@ejemplo') ?? [], 'id')), 'Búsqueda por correo');

        // Inyección SQL: sin resultados (hay clientes smoke_ que un OR '1'='1' devolvería)
        $inyeccion = $this->buscar("x' OR '1'='1");
        $this->assertSame([], $inyeccion ?? [], 'La inyección devolvió clientes');
        fwrite(STDERR, "\n[SQLi] term=x' OR '1'='1 → " . json_encode($inyeccion));

        // El término llega escapado al SQL (Query Builder), no concatenado
        $_SESSION['sucursales'] = '%%';
        (new Model_clientes())->get_all_search("x' OR '1'='1");
        $sql = (string) \Config\Database::connect('default')->getLastQuery(); // Model_clientes usa el grupo 'default'
        fwrite(STDERR, "\n[SQL] " . $sql);
        $this->assertStringContainsString("x\\' OR \\'1\\'=\\'1", $sql, 'El término no se escapó');
        $this->assertStringNotContainsString('GROUP BY', $sql);
        $this->assertStringNotContainsString('tblservicios', $sql);

        // Término vacío
        $this->assertSame([], $this->buscar('') ?? []);
        $this->assertSame([], $this->buscar('   ') ?? []);

        // Operador de otra sucursal (el cliente está en la 1)
        $this->como($this->crearOperador('a4_suc2', '2', copiarDe: self::$admin), '2');
        $this->assertSame([], $this->buscar('smoke_a4_bus') ?? [], 'Ve clientes de otra sucursal');

        // Operador sin LISTA_CLIENTES
        $this->como($this->crearOperador('a4_sinpermiso', '%%'), '%%');
        $r = $this->get('clientes/searchcliente', ['term' => 'smoke_a4_bus']);
        $this->assertStringContainsString('ACCESO DENEGADO', strtoupper($this->texto($r) . $r->getBody()));
        $this->assertStringNotContainsString('smoke_a4_busca', (string) $r->getBody());
        $this->como($this->operadorAdmin(), '%%');
    }

    /** D5/N66: get_log_cliente y la pestaña Log. */
    public function testBitacoraCliente(): void
    {
        $id  = $this->crearClienteNucleo('a4_log');
        $log = new Model_log();
        $log->insert_log($id, 'clientes', 'smoke_log_a4', $this->operadorAdmin());

        $_SESSION['sucursales'] = '%%';
        $filas = $log->get_log_cliente($id);
        $this->assertSame(['smoke_log_a4'], array_column($filas, 'log'), 'get_log_cliente debe devolver el log');
        $this->assertSame('smoke_a4_log', $filas[0]->nombrecliente);
        $this->assertSame('smoke_admin', $filas[0]->username);

        $_SESSION['sucursales'] = '2';
        $this->assertSame([], $log->get_log_cliente($id), 'Otra sucursal no debe ver la bitácora');
        $_SESSION['sucursales'] = '%%';
        $this->assertSame([], $log->get_log_cliente(999999999), 'Cliente inexistente');

        // Pestaña: cliente sin servicio ve su bitácora (antes, INNER JOIN a tblservicios la dejaba vacía)
        $r = $this->get('clientes/log_cliente', ['action' => 'data_log', 'id' => $id]);
        $r->assertStatus(200);
        $this->sinErrores($r->getBody(), 'log_cliente');
        $json = $this->jsonCrudo($this->get('clientes/get_log_json', ['id' => $id]));
        $this->assertSame(['smoke_log_a4'], array_column($json['data'] ?? [], 'log'));
        fwrite(STDERR, "\n[get_log_json] " . json_encode($json, JSON_UNESCAPED_UNICODE));
    }

    /** N58: alta, ficha, edición, notas, retiro y baja sin tocar tablas ISP. */
    public function testCicloClienteSinTablasIsp(): void
    {
        $db    = db_connect();
        $antes = $this->conteoIsp();
        $aiNotas = (int) $db->query("SELECT AUTO_INCREMENT a FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notas'")->getRow()->a;

        try {
            // Alta
            $r = $this->post('clientes/guardar_nuevo_cliente', ['usuarios' => [
                'sucursal' => 1, 'codigo' => 'smk', 'cedula' => '', 'nombre' => 'smoke_a4_alta', 'direccion_principal' => 'smoke calle',
                'movil' => '5550009999', 'correo' => '',
            ]]);
            $this->assertSame(1, $this->json($r)['estado'] ?? null, 'Alta: ' . substr($this->texto($r), 0, 200));
            $id = (int) $db->table('usuarios2')->select('id')->where('nombre', 'smoke_a4_alta')->get()->getRow()->id;
            $this->assertSame(1, $db->table('logsistema')->where('idcliente', $id)->like('log', 'Nuevo cliente registrado')->countAllResults());

            // Ficha (cliente sin tblavisouser)
            $r = $this->get('clientes/detalleuser', ['id' => $id]);
            $r->assertStatus(200);
            $cuerpo = (string) $r->getBody();
            $this->sinErrores($cuerpo, 'detalleuser');
            $this->assertStringContainsString('smoke_a4_alta', $cuerpo);
            $this->assertStringContainsString('data-color="#' . strtoupper(substr(md5((string) $id), 0, 6)) . '"', $cuerpo, 'Avatar de iniciales');
            foreach (['servicios_cliente', 'clientes_facturacion', 'ticket_cliente', 'herramientas', 'Modem cliente', 'Día de Pago'] as $no) {
                $this->assertStringNotContainsString($no, $cuerpo, "La ficha aún tiene '$no'");
            }

            // Formulario de alta: un solo paso, sin configuración ISP
            $f = (string) $this->get('clientes/nuevo_cliente')->getBody();
            $this->sinErrores($f, 'nuevo_cliente');
            $this->assertStringNotContainsString('config[diapago]', $f);
            $this->assertStringNotContainsString('/herramientas', $f);

            // Edición
            $r = $this->post('clientes/save_edit_cliente?idcliente=' . $id, ['cliente' => [
                'codigo' => 'smk', 'cedula' => '', 'nombre' => 'smoke_a4_alta2', 'direccion_principal' => 'smoke calle', 'movil' => '', 'correo' => '',
            ]]);
            $this->assertStringContainsString('smoke_a4_alta2', $this->texto($r));

            // Notas
            $this->assertSame('1', $this->texto($this->post('clientes/save_nota', ['idcliente' => $id, 'nota_titulo' => 'smoke_nota', 'nota_mensaje' => 'x'])));
            $nota = (int) $db->table('notas')->select('id')->where('idcliente', $id)->get()->getRow()->id;
            $this->assertSame('1', $this->texto($this->post('clientes/delete_nota', ['id' => $nota])));
            $this->assertSame(0, $db->table('notas')->where('idcliente', $id)->countAllResults());

            // Retiro (antes: estado 2 para un cliente sin servidor ISP)
            $r = $this->post('clientes/retirar_cliente', ['idcliente' => $id, 'all' => 'true']);
            $this->assertSame(1, $this->json($r)['estado'] ?? null, 'Retiro: ' . substr($this->texto($r), 0, 200));
            $this->assertSame('RETIRADO', $db->table('usuarios2')->select('estado')->where('id', $id)->get()->getRow()->estado);
            $this->assertSame(1, $db->table('logsistema')->where('idcliente', $id)->like('log', 'Cliente retirado')->countAllResults(), 'Log del retiro');
            $r = $this->get('clientes/detalleuser', ['id' => $id, 'estado' => 'retirado']);
            $r->assertStatus(200);
            $this->sinErrores($r->getBody(), 'detalleuser retirado');

            // Baja con "todos los datos": borra las facturas del cliente y NO las de otra factura con id = id del cliente
            $otro = $this->crearClienteNucleo('a4_otro');
            $hoy  = date('Y-m-d');
            $fac  = static fn (int $cliente) => ['legal' => 0, 'idcliente' => $cliente, 'emitido' => $hoy, 'vencimiento' => $hoy, 'pago' => '2000-01-01',
                'total' => 10, 'forma' => '', 'estado' => 'No pagado', 'tipo' => 1, 'cobrado' => 0, 'iva_igv' => 0, 'sub_total' => 10, 'impuesto' => 'NO'];
            $item = static fn (int $factura) => ['idfactura' => $factura, 'descripcion' => 'smoke_item', 'cantidad' => 10, 'idalmacen' => 0,
                'unidades' => 1, 'impuesto' => 0, 'block' => 0, 'impuesto911' => 0, 'clave_invoice' => '', 'tipoitem' => 1];
            $db->table('facturas')->insert(['id' => $id] + $fac($otro)); // factura del OTRO cliente con id igual al del cliente que se borra
            $db->table('facturaitems')->insert($item($id));
            $db->table('facturas')->insert($fac($id));
            $propia = (int) $db->insertID();
            $db->table('facturaitems')->insert($item($propia));

            $r = $this->post('clientes/delete_cliente', ['idcliente' => $id, 'all' => 'true']);
            $this->assertSame(1, $this->json($r)['estado'] ?? null, 'Baja: ' . substr($this->texto($r), 0, 200));
            $this->assertSame(0, $db->table('usuarios2')->where('id', $id)->countAllResults());
            $this->assertSame(0, $db->table('facturas')->where('idcliente', $id)->countAllResults(), 'Facturas del cliente borrado');
            $this->assertSame(0, $db->table('facturaitems')->where('idfactura', $propia)->countAllResults(), 'Items del cliente borrado');
            $this->assertSame(1, $db->table('facturaitems')->where('idfactura', $id)->countAllResults(), 'Se borraron items de OTRA factura (id = id del cliente)');
            $this->assertSame(1, $db->table('logsistema')->where('idcliente', $id)->like('log', 'Cliente eliminado')->countAllResults(), 'Log de la baja');
            $this->assertSame(json_encode(['estado' => 2, 'mesaje' => '']), $this->texto($this->post('clientes/delete_cliente', ['idcliente' => '', 'all' => 'true'])), 'Baja sin id');

            $this->assertSame($antes, $this->conteoIsp(), 'Se tocaron tablas ISP');
            fwrite(STDERR, "\n[ISP] " . json_encode($antes) . ' → ' . json_encode($this->conteoIsp()));
        } finally {
            $db->query("DELETE FROM logsistema WHERE idcliente = ? AND operador = ?", [$id ?? 0, $this->operadorAdmin()]);
            $db->query("ALTER TABLE notas AUTO_INCREMENT = $aiNotas");
        }
    }

    public function testRutasBorradasResponden404(): void
    {
        foreach (['clientes/instalaciones', 'clientes/mapaclientes', 'clientes/herramientas', 'clientes/servicios_cliente',
            'clientes/ticket_cliente', 'clientes/suspender_cliente', 'clientes/activar_cliente', 'clientes/get_nodos_por_sucursal',
            'clientes/to_print', 'clientes/nuevo', 'clientes/geocercas', 'clientes/masive_create_queues',
            'clientes_facturacion/home', 'clientes_facturacion/facturas', 'clientes_facturacion/saldos'] as $uri) {
            $codigo = $this->estado($uri);
            fwrite(STDERR, "\n[404] $uri → $codigo");
            $this->assertSame(404, $codigo, "$uri debería responder 404");
        }
    }
}
