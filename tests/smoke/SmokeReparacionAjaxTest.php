<?php

require_once __DIR__ . '/SmokeTrait.php';

use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0a-reparacion-ajax: pantallas que tenían llamadas a "ajax/…" (controlador inexistente).
 *  - Sin referencias "ajax/…" en vistas ni en public/js/mikrowisp.js (N98).
 *  - Cloud, Log, logo de General, Pasarelas (otras formas de pago), System y guardado de plantillas
 *    funcionan con sus endpoints reales (N99).
 *  - Lo que escribe deja la base igual (N101): Cloud y formatos se guardan con sus mismos valores y se
 *    compara CHECKSUM; Pasarelas solo crea/borra registros smoke_ y restaura su AUTO_INCREMENT.
 */
final class SmokeReparacionAjaxTest extends CIUnitTestCase
{
    use SmokeTrait;

    /** Patrones de llamada a "ajax/…" (URL relativa o ruta del panel original). */
    private const PATRONES = ['"ajax/', "'ajax/", '(ajax/'];

    /** N98: ninguna vista ni mikrowisp.js llama a "ajax/…". */
    public function testSinLlamadasAjax(): void
    {
        $archivos = [ROOTPATH . 'public/js/mikrowisp.js'];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views', FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() === 'php') {
                $archivos[] = $f->getPathname();
            }
        }
        $hallazgos = [];
        foreach ($archivos as $archivo) {
            foreach (file($archivo) as $n => $linea) {
                foreach (self::PATRONES as $p) {
                    if (str_contains($linea, $p)) {
                        $hallazgos[] = str_replace(ROOTPATH, '', $archivo) . ':' . ($n + 1);
                    }
                }
            }
        }
        $this->assertSame([], $hallazgos, 'Quedan llamadas a ajax/…');
        $this->assertFileDoesNotExist(APPPATH . 'Views/calendario/system/index.php');
        $this->assertFileDoesNotExist(APPPATH . 'Views/finanzas/utils/edit_platilla.php');
        $this->assertStringContainsString('mikrowisp.js?v=6.23', (string) file_get_contents(APPPATH . 'Views/inicio.php'));
        fwrite(STDERR, "\n[ajax/] " . count($archivos) . ' archivos revisados, 0 llamadas');
    }

    /** F2-0a-reparacion-migas (N97/N98): sin rutas de la instalación original (/admin, #ajax/, IP fija). */
    public function testSinRutasAdmin(): void
    {
        $archivos = [ROOTPATH . 'public/js/mikrowisp.js'];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views', FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() === 'php') {
                $archivos[] = $f->getPathname();
            }
        }
        $hallazgos = [];
        foreach ($archivos as $archivo) {
            foreach (file($archivo) as $n => $linea) {
                // ajustes/index.php:6 es un comentario que documenta a2 ("#ajax/..."): se permite.
                if (preg_match('~/admin|172\.29\.1\.1|#ajax/(?!\.\.\.)~', $linea)) {
                    $hallazgos[] = str_replace(ROOTPATH, '', $archivo) . ':' . ($n + 1);
                }
            }
        }
        $this->assertSame([], $hallazgos, 'Quedan rutas /admin');
        foreach (['ajustes/general', 'ajustes/pasarelas_pago', 'ajustes/google', 'ajustes/editar_sucursal?idsucursal=1',
            'editor_plantillas/home', 'clientes/nuevo_cliente'] as $uri) {
            [$ruta, $qs] = array_pad(explode('?', $uri, 2), 2, '');
            parse_str($qs, $params);
            $body = (string) $this->get($ruta, $params)->getBody();
            $this->assertStringNotContainsString('/admin', $body, $uri);
            $this->assertStringContainsString('breadcrumb', $body, $uri);
        }
        $this->assertStringContainsString('active">Google</li>', (string) $this->get('ajustes/google')->getBody());
        fwrite(STDERR, "\n[/admin] " . count($archivos) . ' archivos revisados, 0 rutas; 6 pantallas con migas corregidas');
    }

    /** Las pantallas reparadas cargan sin errores. */
    public function testPantallas(): void
    {
        $pantallas = [
            'ajustes/general', 'ajustes/cloud', 'ajustes/log', 'ajustes/pasarelas_pago', 'ajustes/google',
            'ajustes/editar_sucursal?idsucursal=1', 'editor_plantillas/home', 'clientes/nuevo_cliente', 'system',
            'sms/enviados', 'finanzas/facturas', 'index/home', 'sistema/miperfil', 'almacen/productos_tools',
        ];
        foreach ($pantallas as $uri) {
            [$ruta, $qs] = array_pad(explode('?', $uri, 2), 2, '');
            parse_str($qs, $params);
            $r = $this->get($ruta, $params);
            $r->assertStatus(200);
            $body = (string) $r->getBody();
            $this->sinErrores($body, $uri);
            foreach (self::PATRONES as $p) {
                $this->assertStringNotContainsString($p, $body, "$uri todavía llama a ajax/…");
            }
        }
        // D1: sin la pestaña "Formas de pago" ni sus credenciales; queda "Otras formas de pago".
        $pas = (string) $this->get('ajustes/pasarelas_pago')->getBody();
        $this->assertStringNotContainsString('savepasarela', $pas);
        $this->assertStringNotContainsString('generatewebpay', $pas);
        $this->assertStringContainsString('ajustes/get_pasarelas_pago_otros_json', $pas);
        // D2: sin botones de avatar.
        $perfil = (string) $this->get('sistema/miperfil')->getBody();
        foreach (['getfb', 'gettwitter', 'getgravatar'] as $f) {
            $this->assertStringNotContainsString($f, $perfil);
        }
        // Alerta de disco del Dashboard: enlace a Sistema.
        $this->assertStringContainsString('href="#system"', (string) $this->get('index/home')->getBody());
        fwrite(STDERR, "\n[pantallas] " . count($pantallas) . ' en 200 sin errores ni ajax/');
    }

    /** Cloud: guardar con los mismos valores deja la tabla igual; la respuesta depende del update (defecto corregido). */
    public function testCloud(): void
    {
        $db = db_connect();
        $fila = $db->table('cloud')->where('tipo', 'dropbox')->get()->getRow();
        $this->assertNotNull($fila);
        $antes = $this->checksum('cloud');
        $enviar = fn (string $upbackup) => trim($this->texto($this->post('ajustes/savecloud', [
            'token_dropbox' => $fila->token, 'estado_dropbox' => $fila->estado, 'upbackup_dropbox' => $upbackup,
        ])));
        // Antes respondía "success" solo si upbackup venía marcado; con upbackup vacío no respondía nada.
        $this->assertSame('success', $enviar(''), 'savecloud con upbackup vacío');
        $this->assertSame('success', $enviar($fila->upbackup), 'savecloud con los valores originales');
        $this->assertSame($antes, $this->checksum('cloud'), 'CHECKSUM(cloud) cambió');
        $this->assertSame('dropbox', $db->table('cloud')->where('id', $fila->id)->get()->getRow()->tipo);
        // ajustes/spacedropbox no se llama: consulta la API de Dropbox por red.
        fwrite(STDERR, "\n[cloud] CHECKSUM $antes = " . $this->checksum('cloud'));
    }

    /** Log: los dos listados responden JSON con "data". */
    public function testLog(): void
    {
        $fechas = ['inicio' => date('d/m/Y', strtotime('first day of this month')), 'final' => date('t/m/Y')];
        foreach (['ajustes/log_sistema_json', 'ajustes/log_acceso'] as $uri) {
            $j = $this->jsonCrudo($this->get($uri, $fechas));
            $this->assertIsArray($j, $uri);
            $this->assertArrayHasKey('data', $j, $uri);
        }
    }

    /** Logo de General: sin archivo responde 422 con el error de validación (no reemplaza el logo real). */
    public function testLogoGeneral(): void
    {
        $r = $this->post('ajustes/save_logo_general');
        $r->assertStatus(422);
        $this->assertStringContainsString('No se recibió la imagen', $this->texto($r));
    }

    /** Pasarelas (otras formas de pago): alta, edición y borrado smoke_; la tabla queda igual (N101). */
    public function testPasarelasOtras(): void
    {
        $db = db_connect();
        $antes = $this->checksum('pasarelaotros');
        $ai = $this->autoIncrement('pasarelaotros');
        try {
            $datos = ['pasarela' => 'smoke_pago', 'dsp1' => 'a', 'dsp2' => 'b', 'dsp3' => 'c', 'dsp4' => 'd'];
            $this->assertSame('1', trim($this->texto($this->post('ajustes/new_pasarela_otros', ['pasarela' => $datos]))));
            $id = (int) $db->table('pasarelaotros')->where('pasarela', 'smoke_pago')->get()->getRow()->id;
            // El JSON trae botones HTML que el envoltorio de depuración deforma: se busca el texto.
            $lista = (string) $this->get('ajustes/get_pasarelas_pago_otros_json')->getBody();
            $this->assertStringContainsString('{"data":[', $lista);
            $this->assertStringContainsString('"pasarela":"smoke_pago"', $lista);
            $this->assertSame('1', trim($this->texto($this->post('ajustes/save_edit_pasarela', ['pasarela' => ['id' => $id, 'pasarela' => 'smoke_pago2'] + $datos]))));
            $this->assertSame('smoke_pago2', $db->table('pasarelaotros')->where('id', $id)->get()->getRow()->pasarela);
            // Defecto corregido: antes no respondía nada y la pantalla mostraba "No cuentas con los permisos".
            $this->assertSame('1', trim($this->texto($this->post('ajustes/delete_pasarela_pago_otros', ['id' => $id]))));
            $this->assertSame(0, $db->table('pasarelaotros')->where('id', $id)->countAllResults());
        } finally {
            $db->query("DELETE FROM pasarelaotros WHERE pasarela LIKE 'smoke\\_%'");
            $db->query("ALTER TABLE pasarelaotros AUTO_INCREMENT = $ai");
        }
        $this->assertSame($antes, $this->checksum('pasarelaotros'), 'CHECKSUM(pasarelaotros) cambió');
        $this->assertSame($ai, $this->autoIncrement('pasarelaotros'));
        fwrite(STDERR, "\n[pasarelaotros] CHECKSUM $antes = " . $this->checksum('pasarelaotros') . ", AUTO_INCREMENT $ai");
    }

    /** System: la pantalla y el listado de respaldos responden (no se generan respaldos). */
    public function testSystem(): void
    {
        $this->get('system')->assertStatus(200);
        // Igual que en Pasarelas: el JSON trae HTML (botón de descarga), se busca el texto.
        $b = (string) $this->get('system/list_files', ['action' => 'listbackup'])->getBody();
        $this->assertStringContainsString('{"data":[', $b);
        $this->sinErrores($b, 'system/list_files');
    }

    /** Plantillas: el guardado real (editor_plantillas/guardar_formato) con el mismo contenido deja formatos igual (N101). */
    public function testGuardarPlantilla(): void
    {
        $db = db_connect();
        // Plantilla base sin tamaño de papel: su guardado es idempotente (ancho/alto se envían tal cual).
        $f = $db->table('formatos')->where(['tipoaviso' => 'email', 'tamano' => ''])->orderBy('id')->get()->getRow();
        $this->assertNotNull($f, 'No hay plantilla email');
        $antes = $this->checksum('formatos');
        $r = $this->post('editor_plantillas/guardar_formato', ['formato' => [
            'id' => $f->id, 'asuntofactura' => $f->asuntofactura, 'tamano' => '', 'posicion' => $f->posicion,
            'tipoaviso' => $f->tipoaviso, 'html' => $f->html, 'ancho' => (string) $f->ancho, 'alto' => (string) $f->alto,
        ]]);
        $this->assertSame('1', trim($this->texto($r)));
        $this->assertSame($antes, $this->checksum('formatos'), 'CHECKSUM(formatos) cambió');
        fwrite(STDERR, "\n[formatos] CHECKSUM $antes = " . $this->checksum('formatos') . " (plantilla {$f->id})");
    }

    private function checksum(string $tabla): string
    {
        return (string) db_connect()->query("CHECKSUM TABLE $tabla")->getRow()->Checksum;
    }

    private function autoIncrement(string $tabla): int
    {
        $db = db_connect();
        $db->query('SET SESSION information_schema_stats_expiry = 0');

        return (int) $db->query('SELECT AUTO_INCREMENT a FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$tabla])->getRow()->a;
    }
}
