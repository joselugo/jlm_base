<?php

use CodeIgniter\Test\FeatureTestTrait;

/**
 * Utilidades comunes del smoke test (R9).
 *
 * Reglas:
 *  - Todo lo que se crea lleva el prefijo "smoke_" (nombre, username, título...) o cuelga de un
 *    registro con ese prefijo (facturas de un cliente smoke_, bitácora de un operador smoke_...).
 *  - limpiarSmoke() borra SOLO por ese prefijo, siempre con WHERE. Nunca borra datos del núcleo.
 *  - Las pruebas corren como un operador "smoke_admin" con una copia de los permisos del admin 18
 *    (que solo se lee): así la bitácora, la bandera de cumpleaños y los widgets quedan en
 *    registros smoke_ y el admin no se modifica.
 *  - run.sh respalda las tablas, compara conteos antes/después y restaura los AUTO_INCREMENT.
 */
trait SmokeTrait
{
    use FeatureTestTrait;

    protected static int $admin = 18;
    protected int $operador = 0;
    protected string $sucursalesOperador = '%%';

    /** WHERE de los registros smoke_ (MySQL: "\_" es un guion bajo literal en LIKE). */
    protected const PREFIJO = "LIKE 'smoke\\_%'";

    /** true solo si la app y las pruebas apuntan a la base que run.sh respaldó (N138). */
    private bool $baseVerificada = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verificarBaseDestino();
        $this->limpiarSmoke();
        $this->operador = $this->crearOperador('admin', '%%', copiarDe: self::$admin, extra: [
            'WIDGET TRANSACCIONES' => 3, 'WIDGET FACTURAS NO PAGADAS' => 3, 'WIDGET RESUMEN DEL SISTEMA' => 3,
            'WIDGET ULTIMOS PAGOS' => 3, 'WIDGET RESUMEN DE FACTURACION' => 3,
        ]);
        $this->sucursalesOperador = '%%';
    }

    /**
     * N138: antes de escribir nada, la conexión de la app (default) y la de las pruebas (tests) deben ser
     * la base que run.sh imprimió, respaldó y compara (SMOKE_DB_ESPERADA). Si no, la prueba falla sin escribir.
     */
    private function verificarBaseDestino(): void
    {
        $esperada = (string) getenv('SMOKE_DB_ESPERADA');
        $app      = \Config\Database::connect('default')->getDatabase();
        $pruebas  = db_connect()->getDatabase();
        if ($esperada === '' || $app !== $esperada || $pruebas !== $esperada) {
            $this->fail("Base de destino inesperada: run.sh='$esperada', app(default)='$app', pruebas(tests)='$pruebas'. No se escribe nada.");
        }
        $this->baseVerificada = true;
    }

    protected function tearDown(): void
    {
        if (! $this->baseVerificada) {
            parent::tearDown();

            return;
        }
        $this->limpiarSmoke();
        parent::tearDown();
    }

    /**
     * Crea el operador smoke_<nombre> con permisos (clave => tipo_acceso). Con $copiarDe copia
     * (solo lectura) los permisos de ese usuario.
     *
     * @param array<string, int> $extra
     */
    protected function crearOperador(string $nombre, string $sucursales, ?int $copiarDe = null, array $extra = []): int
    {
        $db = db_connect();
        $db->table('login')->insert([
            'username' => 'smoke_' . $nombre, 'password' => '!', 'privilege' => 0, 'rol' => 1, 'nombre' => 'smoke_' . $nombre,
            'sucursal' => $sucursales, 'sucursal_origen' => 1, 'correo' => '', 'chat' => 0, 'acceso' => '', 'acceso_tools' => '',
            'estado' => 1, 'timeout' => 0, 'api' => 0, 'avatar' => '', 'movil' => '', 'fb' => '', 'twitter' => '',
            'comision_cobro' => 0, 'token_api' => '', 'recover' => '', 'oldPassword' => '', 'check_cumple_dia' => 1,
        ]);
        $id = (int) $db->insertID();
        if ($copiarDe !== null) {
            $db->query('INSERT INTO login_permiso (id_permiso, id_usuario, tipo_acceso) SELECT id_permiso, ?, tipo_acceso FROM login_permiso WHERE id_usuario = ?', [$id, $copiarDe]);
        }
        foreach ($extra as $clave => $tipo) {
            $idp = $db->table('permiso')->select('id_permiso')->where('clave', $clave)->get()->getRow()?->id_permiso;
            $this->assertNotNull($idp, "No existe el permiso $clave");
            $db->table('login_permiso')->where(['id_usuario' => $id, 'id_permiso' => $idp])->delete();
            $db->table('login_permiso')->insert(['id_permiso' => $idp, 'id_usuario' => $id, 'tipo_acceso' => $tipo]);
        }

        return $id;
    }

    /** Cambia el usuario de las siguientes peticiones. */
    protected function como(int $operador, string $sucursales): void
    {
        $this->operador           = $operador;
        $this->sucursalesOperador = $sucursales;
    }

    protected function sesion(): array
    {
        return [
            'id_usuario8291' => $this->operador, 'usuario' => 'smoke', 'nombre' => 'smoke', 'avatar' => '', 'nodos' => '',
            'sucursales' => $this->sucursalesOperador, 'rol' => 'smoke', 'background' => '', 'token8291' => 'x',
        ];
    }

    /**
     * Las superglobales sobreviven entre peticiones del mismo proceso de prueba: un POST previo
     * (p. ej. action=newpago) se filtraba a la siguiente petición. Se limpian antes de cada llamada.
     */
    private function limpiarSuperglobales(): void
    {
        $_POST = $_GET = $_REQUEST = $_FILES = [];
    }

    protected function get(string $uri, array $params = [])
    {
        $this->limpiarSuperglobales();
        $this->resetServices();
        $this->mockSession();

        return $this->withSession($this->sesion())->call('get', $uri, $params);
    }

    protected function post(string $uri, array $params = [])
    {
        $this->limpiarSuperglobales();
        $this->resetServices();
        $this->mockSession();

        return $this->withSession($this->sesion())->call('post', $uri, $params);
    }

    /** Texto de la respuesta sin el envoltorio HTML que agrega el modo depuración. */
    protected function texto($r): string
    {
        return trim(html_entity_decode(strip_tags((string) $r->getBody())));
    }

    protected function json($r): ?array
    {
        $t   = $this->texto($r);
        $ini = min(array_filter([strpos($t, '{'), strpos($t, '[')], static fn ($p) => $p !== false) ?: [PHP_INT_MAX]);
        if ($ini === PHP_INT_MAX) {
            return null;
        }
        $fin = max(strrpos($t, '}'), strrpos($t, ']'));

        return json_decode(substr($t, $ini, $fin - $ini + 1), true);
    }

    /**
     * JSON del cuerpo SIN quitar etiquetas (para respuestas cuyo JSON trae HTML, como los botones de las tablas).
     * Busca el primer "{" o "[" y prueba cierres desde el último hacia atrás (el modo depuración puede agregar HTML).
     */
    protected function jsonCrudo($r): ?array
    {
        $t   = (string) $r->getBody();
        $ini = min(array_filter([strpos($t, '{'), strpos($t, '[')], static fn ($p) => $p !== false) ?: [PHP_INT_MAX]);
        if ($ini === PHP_INT_MAX) {
            return null;
        }
        for ($fin = strlen($t) - 1, $intentos = 0; $fin > $ini && $intentos < 200; $fin--) {
            if ($t[$fin] === '}' || $t[$fin] === ']') {
                $intentos++;
                $d = json_decode(substr($t, $ini, $fin - $ini + 1), true);
                if (is_array($d)) {
                    return $d;
                }
            }
        }

        return null;
    }

    protected function sinErrores(string $body, string $donde): void
    {
        foreach (['ACCESO DENEGADO', 'Fatal error', 'Uncaught', 'Whoops', 'Unknown column', "doesn't exist", 'Undefined'] as $mal) {
            $this->assertStringNotContainsString($mal, $body, "$donde contiene '$mal'");
        }
    }

    /** Cliente smoke_ insertado directamente (como lo haría el núcleo). */
    protected function crearClienteNucleo(string $nombre, array $extra = []): int
    {
        $db = db_connect();
        $db->table('usuarios2')->insert($extra + [
            'nombre' => 'smoke_' . $nombre, 'estado' => 'ACTIVO', 'correo' => '', 'telefono' => '', 'movil' => '',
            'cedula' => '', 'pasarela' => '', 'codigo' => '', 'direccion_principal' => '', 'sucursal' => 1,
        ]);

        return (int) $db->insertID();
    }

    /**
     * Escenario de Finanzas (F2-0a3): cliente smoke_ SIN servicio ISP con
     *  - f1: factura con impuesto 'SI' cobrada por finanzas/addpago (tipopago 1);
     *  - f2: factura 'NO' pendiente con un producto de almacén (smoke_prod / smoke_serial) vendido al cliente.
     *
     * @return array{id: int, f1: int, f2: int, alm: int, prod: int}
     */
    protected function escenarioFinanzas(): array
    {
        $db  = db_connect();
        $hoy = date('Y-m-d');
        $id  = $this->crearClienteNucleo('fin_sin_servicio', ['cedula' => 'SMK010101AAA']);
        $factura = static fn (string $impuesto, float $total) => [
            'legal' => 0, 'idcliente' => $id, 'emitido' => $hoy, 'vencimiento' => $hoy, 'pago' => '2000-01-01', 'total' => $total,
            'forma' => '', 'estado' => 'No pagado', 'tipo' => 1, 'cobrado' => 0, 'iva_igv' => $impuesto === 'SI' ? 16 : 0,
            'sub_total' => $impuesto === 'SI' ? round($total / 1.16, 2) : $total, 'impuesto' => $impuesto,
        ];
        $db->table('facturas')->insert($factura('SI', 116));
        $f1 = (int) $db->insertID();
        $r = $this->post('finanzas/addpago', [
            'action' => 'newpago', 'tipopago' => 1, 'id-cliente' => $id, 'p-facturas' => $f1, 'p-comision' => 0,
            'p-transaccion' => 'smoke_tx', 'p-nlegal' => 0, 'p-forma' => 'Efectivo', 'p-forma-desc' => '', 'p-dia' => 5,
            'p-total' => 116, 'p-notas' => 'smoke', 'radio_print' => 'none', 'p-tipofc' => 1,
        ]);
        $this->assertSame('OK', $this->json($r)['estado'] ?? null, 'Cobro del escenario: ' . substr($this->texto($r), 0, 200));

        $db->table('productos')->insert(['producto' => 'smoke_prod', 'descripcion' => '', 'costo' => 50, 'medida' => 'unidad',
            'tipo' => 'producto', 'impuesto' => 0, 'clave_invoice' => '']);
        $prod = (int) $db->insertID();
        $db->table('almacen')->insert(['userid' => $id, 'productoid' => $prod, 'serial_producto' => 'smoke_serial',
            'fecha_ingreso' => $hoy, 'fecha_salida' => $hoy, 'estado' => 'vendido', 'cantidad' => 1, 'costo' => 50,
            'idproveedor' => 0, 'sucursal' => 1]);
        $alm = (int) $db->insertID();
        $db->table('facturas')->insert($factura('NO', 50));
        $f2 = (int) $db->insertID();
        $db->table('facturaitems')->insert(['idfactura' => $f2, 'descripcion' => 'smoke_prod', 'cantidad' => 50, 'idalmacen' => $alm,
            'unidades' => 1, 'impuesto' => 0, 'block' => 0, 'impuesto911' => 0, 'clave_invoice' => '', 'tipoitem' => 1]);

        return ['id' => $id, 'f1' => $f1, 'f2' => $f2, 'alm' => $alm, 'prod' => $prod];
    }

    /**
     * Normaliza filas de un listado para comparar antes/después (N32): quita columnas ISP (nodo, plan),
     * marcas de tiempo y botones; deja solo las filas del cliente smoke_.
     *
     * @param iterable<object|array<string, mixed>>|false|null $filas
     *
     * @return list<array<string, mixed>>
     */
    protected function normalizarListado($filas): array
    {
        $salida = [];
        foreach ($filas ?: [] as $fila) {
            $fila = (array) $fila;
            if (! str_starts_with((string) ($fila['nombre'] ?? $fila['cliente'] ?? ''), 'smoke_')) {
                continue;
            }
            $fila = array_filter($fila, static fn ($k) => ! preg_match('/^(nodo|plan|tool|fecha.*|hora.*|emitido|vencimiento|pago|pagado)$/', (string) $k), ARRAY_FILTER_USE_KEY);
            ksort($fila);
            $salida[] = $fila;
        }
        usort($salida, static fn ($a, $b) => strcmp(json_encode($a), json_encode($b)));

        return $salida;
    }

    /**
     * Punto de extensión (D6): una rama que agrega módulos (p. ej. Eventos) crea tests/smoke/extra_limpieza.php,
     * que devuelve fn (string $prefijo): list<string> con sus DELETE por prefijo smoke_ (siempre con WHERE).
     * Corren antes que los del núcleo. La base no tiene ese archivo.
     *
     * @return list<string>
     */
    protected function limpiezaExtra(): array
    {
        $archivo = __DIR__ . '/extra_limpieza.php';

        return is_file($archivo) ? (require $archivo)(self::PREFIJO) : [];
    }

    /** Borra solo registros smoke_ (o colgados de uno), siempre con WHERE. */
    protected function limpiarSmoke(): void
    {
        $db  = db_connect();
        $p   = self::PREFIJO;
        $cli = "SELECT id FROM usuarios2 WHERE nombre $p";
        $ope = "SELECT id FROM login WHERE username $p";
        $cot = "SELECT id FROM cotizaciones WHERE nombres $p";
        foreach ([
            ...$this->limpiezaExtra(),
            "DELETE FROM facturaitems WHERE idfactura IN (SELECT id FROM facturas WHERE idcliente IN ($cli))",
            "DELETE FROM almacen WHERE serial_producto $p",
            "DELETE FROM productos WHERE producto $p",
            "DELETE FROM operaciones WHERE idcliente IN ($cli)",
            "DELETE FROM saldos WHERE idorigen IN (SELECT id FROM facturas WHERE idcliente IN ($cli))",
            "DELETE FROM facturas WHERE idcliente IN ($cli)",
            "DELETE FROM calendar WHERE title $p",
            "DELETE FROM gastos WHERE descripcion $p",
            "DELETE FROM cotizaciones_items WHERE idcotizacion IN (SELECT id FROM ($cot) x)",
            "DELETE FROM cotizaciones WHERE nombres $p",
            "DELETE FROM logsistema WHERE idcliente IN ($cli) OR operador IN ($ope) OR log $p",
            "DELETE FROM notas WHERE idcliente IN ($cli)",
            "DELETE FROM documentos WHERE idcliente IN ($cli)",
            "DELETE FROM cliente_contactos WHERE id_cliente IN ($cli)",
            "DELETE FROM usuarios2 WHERE nombre $p",
            "DELETE FROM login_permiso WHERE id_usuario IN ($ope)",
            "DELETE FROM login WHERE username $p",
            "DELETE FROM sucursal WHERE sucursal $p",
            "DELETE FROM pasarelaotros WHERE pasarela $p",
        ] as $sql) {
            $db->query($sql);
        }
    }
}
