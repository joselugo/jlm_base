<?php

require_once __DIR__ . '/SmokeTrait.php';

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-1 (limpieza, migración LimpiezaClientesBase): sin datos privados ISP del cliente ni campos personalizados,
 * y la pantalla Base de datos sin "Crear & Eliminar Campos" ni "Eliminar datos" (TRUNCATE). Solo lectura.
 */
final class SmokeClientesLimpiezaTest extends CIUnitTestCase
{
    use SmokeTrait;

    public function testEsquemaYPermiso(): void
    {
        $db = db_connect();
        foreach (['tbldatauserprivate', 'usuarios'] as $t) {
            $this->assertFalse($db->tableExists($t, false), "$t debería estar borrada");
        }
        $this->assertTrue($db->tableExists('usuarios2', false), 'usuarios2 (clientes) se queda');
        $fila = $db->table('permiso')->where('clave', 'DATOS_CLIENTES_PRIVADOS')->get()->getRow();
        $this->assertNotNull($fila, 'La fila del permiso se conserva');
        $this->assertSame(0, (int) $fila->activo, 'DATOS_CLIENTES_PRIVADOS apagado');
    }

    public function testPantallaBaseDatos(): void
    {
        $r = $this->get('bdatabase');
        $r->assertStatus(200);
        $body = (string) $r->getBody();
        $this->sinErrores($body, 'bdatabase');
        foreach (['Crear & Eliminar Campos', 'Eliminar datos', 'newcampo', 'deletecampo', 'emptytable', 'Mikrowisp6'] as $no) {
            $this->assertStringNotContainsString($no, $body, "bdatabase todavía tiene \"$no\"");
        }
        $this->assertStringContainsString('Tablas Base de datos', $body);
        $this->assertStringContainsString('bdatabase/create_backup', $body, 'El respaldo se conserva');

        // La lista de tablas ahora sale de la base configurada (antes de "Mikrowisp6", que no existe: vacía)
        $tablas = (string) $this->get('bdatabase/view_tables')->getBody();
        $this->assertStringContainsString('"table_name":"usuarios2"', $tablas, 'view_tables lista las tablas reales');
        $this->assertStringNotContainsString('"table_name":"tbldatauserprivate"', $tablas);

        // Las rutas borradas responden 404 (en pruebas, el framework lanza PageNotFoundException; mismo criterio que SmokeA4Test)
        foreach (['bdatabase/new_campo', 'bdatabase/delete_campo', 'bdatabase/emptytable'] as $ruta) {
            try {
                $codigo = $this->post($ruta, ['campo' => 'smoke_x'])->response()->getStatusCode();
            } catch (PageNotFoundException) {
                $codigo = 404;
            }
            $this->assertSame(404, $codigo, "$ruta debería responder 404");
        }
        fwrite(STDERR, "\n[bdatabase] sin campos personalizados ni TRUNCATE; view_tables con tablas reales");
    }

    public function testFichaSinDatosPrivados(): void
    {
        $id = $this->crearClienteNucleo('limpieza_ficha');
        $r  = $this->get('clientes/detalleuser', ['id' => $id]);
        $r->assertStatus(200);
        $this->sinErrores((string) $r->getBody(), 'detalleuser');
        $e = $this->post('clientes/save_edit_cliente?idcliente=' . $id, ['cliente' => [
            'nombre' => 'smoke_limpieza_ficha2', 'correo' => '', 'movil' => '', 'cedula' => '', 'codigo' => 'X', 'direccion_principal' => '',
        ]]);
        $this->assertSame('smoke_limpieza_ficha2', trim($this->texto($e)), 'La edición responde el nombre (éxito)');
        $this->assertSame('smoke_limpieza_ficha2', db_connect()->table('usuarios2')->where('id', $id)->get()->getRow()->nombre);
    }
}
