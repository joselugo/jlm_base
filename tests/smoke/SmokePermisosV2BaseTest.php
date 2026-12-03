<?php

require_once __DIR__ . '/SmokeTrait.php';

use App\Libraries\Class_seguridad;
use App\Models\UsuarioModel;
use App\DTO\UsuarioSesion;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0b: permisos v2 de la base (migración PermisosV2Base).
 * Solo verifica lo de la base, para que pase igual en una rama que agregue módulos (Eventos inserta sus
 * padres entre los de la base y un hijo REPORTES_EVENTOS bajo REPORTES). Solo lectura.
 */
final class SmokePermisosV2BaseTest extends CIUnitTestCase
{
    use SmokeTrait;

    /** clave => [id, orden]: padres de primer nivel de la base, en el orden del menú. */
    private const PADRES = [
        'HOME' => [2, 10], 'CALENDARIO' => [7, 20], 'COTIZACIONES' => [27, 30], 'FINANZAS' => [92, 40],
        'SERVICIOS' => [118, 50], 'ALMACEN' => [5, 60], 'REPORTES' => [null, 70], 'FORMATOS' => [72, 80],
        'SMS_MODULO' => [10, 90], 'AJUSTES' => [95, 100],
    ];

    public function testEstructura(): void
    {
        $db = db_connect();
        foreach (self::PADRES as $clave => [$id, $orden]) {
            $fila = $db->table('permiso')->where('clave', $clave)->get()->getRow();
            $this->assertNotNull($fila, "Falta el padre $clave");
            if ($id !== null) {
                $this->assertSame($id, (int) $fila->id_permiso, "$clave debe ser el id $id");
            }
            $this->assertSame(0, (int) $fila->padre, "$clave es de primer nivel");
            $this->assertSame($orden, (int) $fila->orden, "orden de $clave");
            $this->assertSame(1, (int) $fila->activo, "$clave activo");
        }
        $this->assertSame('SMS', $db->table('permiso')->select('clave')->where('id_permiso', 149)->get()->getRow()->clave, 'Ajustes > Sms conserva SMS');

        $reportes = (int) $db->table('permiso')->select('id_permiso')->where('clave', 'REPORTES')->get()->getRow()->id_permiso;
        $balance  = $db->table('permiso')->where('clave', 'BALANCE_GENERAL')->get()->getRow();
        $this->assertSame($reportes, (int) $balance->padre, 'BALANCE_GENERAL cuelga de REPORTES');
        $this->assertSame(1, (int) $balance->orden);
        $this->assertSame('reportes/balance', $balance->url);
        $this->assertSame(0, $db->table('permiso')->where(['padre' => 92, 'clave' => 'BALANCE_GENERAL'])->countAllResults(), 'Balance ya no está en Finanzas');

        // Descripciones corregidas (D8)
        $desc = array_column($db->table('permiso')->select('id_permiso, descripcion')->whereIn('id_permiso', [2, 5, 27, 71])->get()->getResultArray(), 'descripcion', 'id_permiso');
        $this->assertSame(['2' => 'Clientes', '5' => 'Almacén', '27' => 'Cotizaciones', '71' => 'Lista de cotizaciones'],
            array_map('strval', array_combine(array_map('strval', array_keys($desc)), $desc)));

        // Acceso heredado (D6): quien ve Balance General tiene lectura en REPORTES
        $conBalance = array_column($db->table('login_permiso')->select('id_usuario')->where('id_permiso', 74)->where('tipo_acceso >', 0)->get()->getResultArray(), 'id_usuario');
        $conReportes = array_column($db->table('login_permiso')->select('id_usuario')->where('id_permiso', $reportes)->where('tipo_acceso >', 0)->get()->getResultArray(), 'id_usuario');
        $this->assertSame([], array_values(array_diff($conBalance, $conReportes)), 'Usuarios con Balance sin acceso a Reportes');
        fwrite(STDERR, "\n[permisos v2 base] REPORTES=$reportes; " . count(self::PADRES) . ' padres en orden');
    }

    /** Menú del admin 18: los padres de la base en su orden y Balance General bajo Reportes. */
    public function testMenu(): void
    {
        $_SESSION = UsuarioSesion::desdeUsuario((new UsuarioModel())->find(self::$admin))->aSesion();
        $menu     = (new Class_seguridad())->pintar_menu(self::$admin);
        $esperado = ['Calendario', 'Cotizaciones', 'Finanzas', 'Servicios', 'Almac', 'Reportes', 'Formatos', 'SMS', 'Ajustes'];
        if ((int) db_connect()->table('permiso')->select('activo')->where('clave', 'HOME')->get()->getRow()->activo > 0) {
            array_unshift($esperado, 'Clientes');
        }
        $posiciones = [];
        foreach ($esperado as $m) {
            $p = strpos($menu, "<span>$m");
            $this->assertNotFalse($p, "Falta $m en el menú");
            $posiciones[] = $p;
        }
        $ordenadas = $posiciones;
        sort($ordenadas);
        $this->assertSame($ordenadas, $posiciones, 'Orden del menú: ' . implode(', ', $esperado));

        $reportes = substr($menu, strpos($menu, '<span>Reportes</span>'));
        $finanzas = substr($menu, strpos($menu, '<span>Finanzas</span>'), strpos($menu, '<span>Servicios') - strpos($menu, '<span>Finanzas</span>'));
        $this->assertStringContainsString('reportes/balance', substr($reportes, 0, strpos($reportes, '<span>Formatos')), 'Balance General bajo Reportes');
        $this->assertStringNotContainsString('reportes/balance', $finanzas, 'Balance General ya no bajo Finanzas');
        $this->get('reportes/balance')->assertStatus(200);
    }
}
