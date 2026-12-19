<?php

require_once __DIR__ . '/SmokeTrait.php';

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Fase crear-base: la rama base no trae nada de Eventos (ni en la base de datos ni en el código).
 *
 * Solo lectura. En una rama con Eventos (social-events) la tabla `eventos` existe y la prueba se
 * marca como omitida (N143): el mismo archivo convive en las dos ramas sin editarse.
 */
final class SmokeBaseLimpiaTest extends CIUnitTestCase
{
    use SmokeTrait;

    /** Migraciones de la base, en orden (docs/base/HISTORIAL_LIMPIEZA.md). */
    private const MIGRACIONES = ['AmpliarPasswordLogin', 'PlantillasCotizacion', 'ClavePermiso', 'RetirarMenusTelecom',
        'LimpiezaTelecomTablas', 'LimpiezaTelecomA5', 'PermisosV2Base', 'LimpiezaClientesBase', 'ClientesBase'];

    /**
     * Columnas que AdaptarNucleoEventos (F1-3) agrega al núcleo en la rama de Eventos. Las de usuarios2 (tipo_persona,
     * origen, notas, creado_en) son de la base desde F2-1 (ClientesBase) y ya no cuentan aquí.
     */
    private const COLUMNAS_EVENTOS = ['calendar' => ['id_evento'], 'cotizaciones' => ['id_evento'], 'facturas' => ['id_evento'],
        'cotizaciones_items' => ['id_paquete', 'origen']];

    protected function setUp(): void
    {
        parent::setUp();
        if (db_connect()->tableExists('eventos', false)) {
            $this->markTestSkipped('Rama con Eventos: la tabla eventos existe (esta prueba es de la rama base).');
        }
    }

    public function testBaseDeDatosSinEventos(): void
    {
        $db = db_connect();
        $clases = array_map(static fn ($c) => substr((string) strrchr('\\' . $c, '\\'), 1),
            array_column($db->table('migrations')->orderBy('id')->get()->getResultArray(), 'class'));
        $this->assertSame(self::MIGRACIONES, $clases, 'Migraciones de la base');

        $tablas = array_filter($db->listTables(false), static fn ($t) => str_starts_with($t, 'eventos') || $t === 'archivos');
        $this->assertSame([], array_values($tablas), 'Tablas de Eventos en la base');
        foreach (self::COLUMNAS_EVENTOS as $tabla => $columnas) {
            foreach ($columnas as $c) {
                $this->assertFalse($db->fieldExists($c, $tabla), "$tabla.$c es de Eventos");
            }
        }
        $this->assertSame(0, $db->table('permiso')->like('clave', 'EVENTOS', 'after')->orLike('clave', 'WIDGET EVENTOS', 'after')->countAllResults());
        $this->assertSame(0, $db->table('formatos')->like('tipoaviso', 'evento')->countAllResults());
        $this->assertSame(0, $db->table('tblconfiguration')->like('setting', 'eventos_', 'after')->countAllResults());
        $this->assertSame(0, $db->table('calendar_tipos')->countAllResults(), 'calendar_tipos vacía en base (D4)');
        $this->assertSame('1', (string) $db->table('permiso')->select('activo')->where('clave', 'HOME')->get()->getRow()->activo,
            'Menú Clientes (HOME) activo en base (D3)');
        fwrite(STDERR, "\n[base] migraciones=" . count($clases) . ', tablas=' . count($db->listTables(false)) . ', sin Eventos');
    }

    /** El código de la base no consulta tablas ni columnas de Eventos. */
    public function testCodigoSinEventos(): void
    {
        $hallazgos = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }
            foreach (file($f->getPathname()) as $n => $linea) {
                if (preg_match('~[\'"`]eventos(_[a-z_]+)?[\'"`]|id_evento|eventos_[a-z]+\s*\(~', $linea)) {
                    $hallazgos[] = str_replace(APPPATH, 'app/', $f->getPathname()) . ':' . ($n + 1);
                }
            }
        }
        $this->assertSame([], $hallazgos, 'Referencias a tablas o columnas de Eventos en app/');
        $this->assertStringNotContainsString('eventos', (string) file_get_contents(APPPATH . 'Views/seguridad/login.php'), 'Lema del login (D5)');
    }
}
