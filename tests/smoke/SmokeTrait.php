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

    protected function setUp(): void
    {
        parent::setUp();
        $this->limpiarSmoke();
        $this->operador = $this->crearOperador('admin', '%%', copiarDe: self::$admin, extra: [
            'WIDGET TRANSACCIONES' => 3, 'WIDGET FACTURAS NO PAGADAS' => 3, 'WIDGET RESUMEN DEL SISTEMA' => 3,
            'WIDGET ULTIMOS PAGOS' => 3, 'WIDGET RESUMEN DE FACTURACION' => 3,
        ]);
        $this->sucursalesOperador = '%%';
    }

    protected function tearDown(): void
    {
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

    protected function get(string $uri, array $params = [])
    {
        $this->resetServices();
        $this->mockSession();

        return $this->withSession($this->sesion())->call('get', $uri, $params);
    }

    protected function post(string $uri, array $params = [])
    {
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

    /** Borra solo registros smoke_ (o colgados de uno), siempre con WHERE. */
    protected function limpiarSmoke(): void
    {
        $db  = db_connect();
        $p   = self::PREFIJO;
        $cli = "SELECT id FROM usuarios2 WHERE nombre $p";
        $ope = "SELECT id FROM login WHERE username $p";
        $cot = "SELECT id FROM cotizaciones WHERE nombres $p";
        foreach ([
            "DELETE FROM eventos_paquetes WHERE nombre $p",
            "DELETE FROM eventos_servicios WHERE nombre $p",
            "DELETE FROM eventos_categorias WHERE nombre $p",
            "DELETE FROM eventos_clientes_contactos WHERE id_cliente IN ($cli)",
            "DELETE FROM operaciones WHERE idcliente IN ($cli)",
            "DELETE FROM saldos WHERE idorigen IN (SELECT id FROM facturas WHERE idcliente IN ($cli))",
            "DELETE FROM facturas WHERE idcliente IN ($cli)",
            "DELETE FROM calendar WHERE title $p",
            "DELETE FROM cotizaciones_items WHERE idcotizacion IN (SELECT id FROM ($cot) x)",
            "DELETE FROM cotizaciones WHERE nombres $p",
            "DELETE FROM logsistema WHERE idcliente IN ($cli) OR operador IN ($ope) OR log $p",
            "DELETE FROM usuarios2 WHERE nombre $p",
            "DELETE FROM login_permiso WHERE id_usuario IN ($ope)",
            "DELETE FROM login WHERE username $p",
            "DELETE FROM sucursal WHERE sucursal $p",
        ] as $sql) {
            $db->query($sql);
        }
    }
}
