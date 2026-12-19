<?php

require_once __DIR__ . '/SmokeTrait.php';

use App\Entities\Cliente;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-1: ficha de cliente genérica en la base (migración ClientesBase).
 *  - Alta y edición con tipo de persona, origen, notas, teléfono y fecha de alta, con validación.
 *  - Contactos (cliente_contactos): alta, edición, principal, baja; nunca de otro cliente.
 *  - Documentos y notas: descarga por id, con sucursal, sin salir de su carpeta (antes: por nombre, con "../").
 *  - Retirar y reactivar desde la lista; sin el estado SUSPENDIDO SISTEMA.
 * Solo crea registros smoke_ (limpiarSmoke y run.sh los borran) y archivos smoke_ que borra al terminar.
 */
final class SmokeClientesBaseTest extends CIUnitTestCase
{
    use SmokeTrait;

    public function testEsquema(): void
    {
        $db = db_connect();
        foreach (['tipo_persona', 'origen', 'notas', 'creado_en'] as $c) {
            $this->assertTrue($db->fieldExists($c, 'usuarios2'), "Falta usuarios2.$c");
        }
        $this->assertTrue($db->tableExists('cliente_contactos', false), 'Falta cliente_contactos');
        $this->assertSame(['id', 'id_cliente', 'nombre', 'rol', 'telefono', 'correo', 'principal', 'creado_en'], $db->getFieldNames('cliente_contactos'));
        $this->assertFalse(defined(Cliente::class . '::SUSPENDIDO_SISTEMA'), 'SUSPENDIDO SISTEMA salió (D4)');
    }

    public function testAltaEdicionYFicha(): void
    {
        $db = db_connect();
        // Alta con los campos nuevos
        $r = $this->post('clientes/guardar_nuevo_cliente', ['usuarios' => [
            'sucursal' => 1, 'codigo' => 'C-01', 'cedula' => 'XAXX010101000', 'nombre' => 'smoke_f21_alta', 'direccion_principal' => 'Calle 1',
            'movil' => '5551112222', 'correo' => 'smoke@example.com', 'telefono' => '5550001111', 'tipo_persona' => 'MORAL',
            'origen' => 'Recomendación', 'notas' => 'Nota de alta',
        ]]);
        $this->assertSame(1, $this->json($r)['estado'] ?? null, 'Alta: ' . substr($this->texto($r), 0, 200));
        $c = $db->table('usuarios2')->where('nombre', 'smoke_f21_alta')->get()->getRow();
        $this->assertSame(['MORAL', 'Recomendación', 'Nota de alta', '5550001111', 'C-01', 'ACTIVO'],
            [$c->tipo_persona, $c->origen, $c->notas, $c->telefono, $c->codigo, $c->estado]);
        $this->assertNotNull($c->creado_en, 'Fecha de alta');
        $id = (int) $c->id;

        // Validación del alta: tipo de persona inválido y nombre vacío
        $mal = $this->json($this->post('clientes/guardar_nuevo_cliente', ['usuarios' => ['sucursal' => 1, 'nombre' => '', 'tipo_persona' => 'X']]));
        $this->assertSame(2, $mal['estado'] ?? null);
        $this->assertContains('Indica el nombre del cliente.', $mal['errores'] ?? []);
        $this->assertContains('Tipo de persona no válido (física o moral).', $mal['errores'] ?? []);
        // Sin tipo de persona: física por defecto y código opcional (D3)
        $this->assertSame(1, $this->json($this->post('clientes/guardar_nuevo_cliente', ['usuarios' => ['sucursal' => 1, 'nombre' => 'smoke_f21_min']]))['estado'] ?? null);
        $this->assertSame('FISICA', $db->table('usuarios2')->where('nombre', 'smoke_f21_min')->get()->getRow()->tipo_persona);

        // Edición
        $e = $this->post('clientes/save_edit_cliente?idcliente=' . $id, ['cliente' => [
            'nombre' => 'smoke_f21_alta2', 'codigo' => '', 'cedula' => '', 'direccion_principal' => '', 'movil' => '', 'correo' => '',
            'telefono' => '', 'tipo_persona' => 'FISICA', 'origen' => 'Redes', 'notas' => 'Editada',
        ]]);
        $this->assertSame('smoke_f21_alta2', trim($this->texto($e)));
        $c = $db->table('usuarios2')->where('id', $id)->get()->getRow();
        $this->assertSame(['FISICA', 'Redes', 'Editada', ''], [$c->tipo_persona, $c->origen, $c->notas, $c->codigo]);
        $e = $this->json($this->post('clientes/save_edit_cliente?idcliente=' . $id, ['cliente' => ['nombre' => 'smoke_f21_alta2', 'origen' => str_repeat('x', 61)]]));
        $this->assertSame(2, $e['estado'] ?? null, 'Origen de más de 60');

        // Ficha: campos nuevos, código de cliente, pestañas Contactos y Documentos
        $f = html_entity_decode((string) $this->get('clientes/detalleuser', ['id' => $id])->getBody());
        $this->sinErrores($f, 'detalleuser');
        foreach (['Código de cliente', 'name="cliente[tipo_persona]"', 'name="cliente[origen]"', 'value="Redes"', 'Editada', 'Fecha de alta',
            'clientes/contactos_cliente?id=', 'clientes/documentos_cliente?id='] as $si) {
            $this->assertStringContainsString($si, $f, "La ficha no tiene \"$si\"");
        }
        foreach (['Generar contraseña', 'passwordaleatorio', '<!-- <li class="nav-item"><a href="#nav-tab-9"'] as $no) {
            $this->assertStringNotContainsString($no, $f, "La ficha aún tiene \"$no\"");
        }
        $alta = html_entity_decode((string) $this->get('clientes/nuevo_cliente')->getBody());
        $this->assertStringContainsString('usuarios[tipo_persona]', $alta);
        $this->assertStringNotContainsString('Contraseña Portal', $alta);
    }

    public function testContactos(): void
    {
        $db   = db_connect();
        $id   = $this->crearClienteNucleo('f21_contactos');
        $otro = $this->crearClienteNucleo('f21_otro');
        $g    = fn (array $p) => $this->jsonCrudo($this->post('clientes/guardar_contacto', $p + ['id_cliente' => $id, 'id_contacto' => 0]));

        $uno = $g(['nombre' => 'smoke_ana', 'rol' => 'Administración', 'telefono' => '555', 'correo' => 'ana@example.com']);
        $this->assertSame(1, $uno['estado'] ?? null, json_encode($uno));
        $this->assertSame(1, (int) $db->table('cliente_contactos')->where('id', $uno['id'])->get()->getRow()->principal, 'El primero es principal');
        $dos = $g(['nombre' => 'smoke_luis', 'principal' => 1]);
        $this->assertSame([0, 1], [
            (int) $db->table('cliente_contactos')->where('id', $uno['id'])->get()->getRow()->principal,
            (int) $db->table('cliente_contactos')->where('id', $dos['id'])->get()->getRow()->principal,
        ], 'Un solo principal');

        // Edición, validación y nunca de otro cliente
        $this->assertSame(1, $g(['id_contacto' => $uno['id'], 'nombre' => 'smoke_ana2'])['estado'] ?? null);
        $this->assertSame('smoke_ana2', $db->table('cliente_contactos')->where('id', $uno['id'])->get()->getRow()->nombre);
        $malo = $g(['nombre' => 'smoke_x', 'correo' => 'no-es-correo']);
        $this->assertContains('El correo no es válido.', array_map('html_entity_decode', $malo['errores'] ?? []), 'Respuesta: ' . json_encode($malo, JSON_UNESCAPED_UNICODE));
        $this->assertSame(2, $this->jsonCrudo($this->post('clientes/guardar_contacto', ['id_cliente' => $otro, 'id_contacto' => $uno['id'], 'nombre' => 'smoke_robo']))['estado'] ?? null);
        $this->assertSame('smoke_ana2', $db->table('cliente_contactos')->where('id', $uno['id'])->get()->getRow()->nombre, 'No se modifica desde otro cliente');

        $lista = $this->jsonCrudo($this->get('clientes/get_contactos_json', ['id' => $id]));
        $this->assertSame(['smoke_luis', 'smoke_ana2'], array_column($lista['data'] ?? [], 'nombre'), 'Principal primero');
        $this->assertSame(1, $this->jsonCrudo($this->post('clientes/principal_contacto', ['id_cliente' => $id, 'id_contacto' => $uno['id']]))['estado'] ?? null);
        $this->assertSame(1, $this->jsonCrudo($this->post('clientes/delete_contacto', ['id_cliente' => $id, 'id_contacto' => $uno['id']]))['estado'] ?? null);
        $this->assertSame(1, (int) $db->table('cliente_contactos')->where('id', $dos['id'])->get()->getRow()->principal, 'Al borrar el principal, el que queda pasa a serlo');
        $this->assertStringContainsString('data-contactos', (string) $this->get('clientes/contactos_cliente', ['id' => $id])->getBody());
    }

    public function testDocumentosYNotas(): void
    {
        $db = db_connect();
        $ai = fn (string $t) => (int) $db->query('SELECT AUTO_INCREMENT a FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$t])->getRow()->a;
        $aiDocs  = $ai('documentos');
        $aiNotas = $ai('notas');
        $creadas = [];
        foreach (['files/documentos_cliente', 'files/notas_cliente'] as $dir) {
            if (! is_dir(ROOTPATH . $dir)) {
                mkdir(ROOTPATH . $dir, 0775, true);
                $creadas[] = ROOTPATH . $dir;
            }
        }
        $archivos = [ROOTPATH . 'files/documentos_cliente/smoke_doc.txt', ROOTPATH . 'files/notas_cliente/smoke_nota.txt'];
        file_put_contents($archivos[0], 'contenido smoke doc');
        file_put_contents($archivos[1], 'contenido smoke nota');
        try {
            $id   = $this->crearClienteNucleo('f21_docs');
            $otro = $this->crearClienteNucleo('f21_docs_otro');
            $doc  = fn (int $cliente, string $adjunto, string $nombre) => ['idcliente' => $cliente, 'tipo' => 0, 'fechaalta' => date('Y-m-d H:i:s'),
                'adjunto' => $adjunto, 'data' => '', 'operador' => $this->operador, 'estado' => '', 'nombre_real' => $nombre, 'asunto' => 'smoke'];
            $db->table('documentos')->insert($doc($id, 'smoke_doc.txt', 'smoke_doc_propio.txt'));
            $propio = (int) $db->insertID();
            $db->table('documentos')->insert($doc($otro, 'smoke_doc.txt', 'smoke_doc_de_otro.txt'));
            $db->table('documentos')->insert($doc($id, '../../.env', 'smoke_traversal'));
            $traversal = (int) $db->insertID();
            $db->table('notas')->insert(['idcliente' => $id, 'asunto' => 'smoke', 'mensaje' => 'x', 'fecha' => date('Y-m-d H:i:s'),
                'adjuntos' => 'smoke_nota.txt', 'idoperador' => $this->operador, 'imagen' => 'smoke_nota.txt', 'tipo' => 1, 'portal' => '']);
            $nota = (int) $db->insertID();

            $r = $this->get('clientes/render_documento_nota', ['id' => $propio]);
            $this->assertSame('contenido smoke doc', $this->texto($r));
            $this->assertSame('contenido smoke nota', $this->texto($this->get('clientes/render_img_nota', ['id' => $nota])));

            // Antes: ?nombre=../../.env leía el archivo. Ahora: por id, basename y dentro de la carpeta.
            $t = $this->get('clientes/render_documento_nota', ['id' => $traversal]);
            $this->assertSame(404, $t->response()->getStatusCode());
            $this->assertStringNotContainsString('database.default', (string) $t->getBody());
            $this->assertStringNotContainsString('database.default', (string) $this->get('clientes/render_documento_nota', ['nombre' => '../../.env'])->getBody());

            // La pestaña lista solo los documentos de este cliente (antes listaba los de todos)
            $tab = (string) $this->get('clientes/documentos_cliente', ['id' => $id])->getBody();
            $this->sinErrores($tab, 'documentos_cliente');
            $this->assertStringContainsString('smoke_doc_propio.txt', $tab);
            $this->assertStringNotContainsString('smoke_doc_de_otro.txt', $tab, 'Documento de otro cliente en la pestaña');
            $this->assertStringContainsString('render_documento_nota?id=' . $propio, $tab);

            // Sucursal: un operador solo de la sucursal 2 no descarga el documento de un cliente de la sucursal 1
            $suc2 = $this->crearOperador('f21_suc2', '2', copiarDe: self::$admin);
            $this->como($suc2, '2');
            $this->assertStringNotContainsString('contenido smoke doc', (string) $this->get('clientes/render_documento_nota', ['id' => $propio])->getBody());
            $this->assertStringNotContainsString('contenido smoke nota', (string) $this->get('clientes/render_img_nota', ['id' => $nota])->getBody());
            fwrite(STDERR, "\n[documentos] por id; traversal 404; pestaña solo del cliente; otra sucursal sin acceso");
        } finally {
            foreach ($archivos as $a) {
                is_file($a) && unlink($a);
            }
            foreach (array_reverse($creadas) as $d) {
                @rmdir($d);
            }
            $db->query("DELETE FROM documentos WHERE idcliente IN (SELECT id FROM usuarios2 WHERE nombre LIKE 'smoke\\_%')");
            $db->query("DELETE FROM notas WHERE idcliente IN (SELECT id FROM usuarios2 WHERE nombre LIKE 'smoke\\_%')");
            $db->query("ALTER TABLE documentos AUTO_INCREMENT = $aiDocs");
            $db->query("ALTER TABLE notas AUTO_INCREMENT = $aiNotas");
        }
    }

    public function testRetirarYReactivar(): void
    {
        $db = db_connect();
        $id = $this->crearClienteNucleo('f21_retiro');
        $this->assertSame(2, $this->json($this->post('clientes/reactivar_cliente', ['idcliente' => $id]))['estado'] ?? null, 'Reactivar un activo no aplica');
        $this->assertSame(1, $this->json($this->post('clientes/retirar_cliente', ['idcliente' => $id]))['estado'] ?? null);
        $this->assertSame('RETIRADO', $db->table('usuarios2')->where('id', $id)->get()->getRow()->estado);
        $this->assertSame(1, $this->json($this->post('clientes/reactivar_cliente', ['idcliente' => $id]))['estado'] ?? null);
        $this->assertSame('ACTIVO', $db->table('usuarios2')->where('id', $id)->get()->getRow()->estado);
        $this->assertSame(1, $db->table('logsistema')->where('idcliente', $id)->like('log', 'Cliente reactivado')->countAllResults());
        $lista = (string) $this->get('clientes')->getBody();
        $this->assertStringContainsString('retirar_cliente(\\\'', $lista, 'Botón Retirar en la lista');
        $this->assertStringContainsString('reactivar_cliente(\\\'', $lista, 'Botón Reactivar en la lista');
    }
}
