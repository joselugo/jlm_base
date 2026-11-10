<?php

require_once __DIR__ . '/SmokeTrait.php';

use App\DTO\UsuarioSesion;
use App\Libraries\Class_seguridad;
use App\Models\UsuarioModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * F2-0a1: lo ISP aislado se borró y responde 404 (no 500); Personalizado sigue vivo.
 */
final class SmokeA1Test extends CIUnitTestCase
{
    use SmokeTrait;

    private function estado(string $uri): int
    {
        try {
            return $this->get($uri)->response()->getStatusCode();
        } catch (PageNotFoundException) {
            return 404;
        }
    }

    public function testRutasBorradasResponden404(): void
    {
        foreach (['herramientas/viewmodem', 'herramientas_mikrotik/modal_ping', 'api', 'api/index', 'rutas', 'rutas/index',
            'servicios/internet', 'servicios/voz', 'servicios/streaming', 'servicios/get_planes'] as $uri) {
            $codigo = $this->estado($uri);
            fwrite(STDERR, "\n[404] $uri → $codigo");
            $this->assertSame(404, $codigo, "$uri debería responder 404");
        }
    }

    public function testPersonalizadoSigueVivo(): void
    {
        foreach (['servicios/personalizado', 'servicios/get_personalizado', 'servicios/modal_new_personalizado'] as $uri) {
            $r = $this->get($uri);
            $r->assertStatus(200);
            $this->sinErrores($r->getBody(), $uri);
        }
        $_SESSION = UsuarioSesion::desdeUsuario((new UsuarioModel())->find(self::$admin))->aSesion();
        $menu     = (new Class_seguridad())->pintar_menu(self::$admin);
        $this->assertStringContainsString('servicios/personalizado', $menu);
        foreach (['servicios/internet', 'servicios/voz', 'rutas'] as $no) {
            $this->assertStringNotContainsString("#$no", $menu, "$no sigue en el menú");
        }
    }

    public function testAjustesSinMosaicoRutas(): void
    {
        $r = $this->get('ajustes');
        $r->assertStatus(200);
        $this->sinErrores($r->getBody(), 'ajustes');
        $this->assertStringNotContainsString('#rutas/index', $r->getBody());
        $this->assertStringContainsString('#ajustes/ajuste_sucursal', $r->getBody(), 'El resto de mosaicos debe seguir');
    }
}
