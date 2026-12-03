<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Permisos v2 de la base (F2-0b): estructura final de los módulos de primer nivel del menú.
 *
 *  - Claves para los padres que no tenían: ALMACEN (5), CALENDARIO (7), SMS_MODULO (10; "SMS" ya es de
 *    Ajustes > Sms, id 149), COTIZACIONES (27), SERVICIOS (118).
 *  - Padre nuevo REPORTES; BALANCE_GENERAL (74) pasa de FINANZAS (92) a REPORTES.
 *  - Orden del menú con saltos de 10 (10…100), para que un módulo inserte sus padres entre los de la base.
 *  - Descripciones heredadas de otro sistema corregidas (2, 5, 27, 71).
 *  - Acceso al padre REPORTES: lectura (1) para quien ya tenía acceso a BALANCE_GENERAL (no un id fijo).
 *
 * El menú no usa las claves (sale de padre, tipo, activo, orden y login_permiso); las claves sirven para
 * pedir permisos por nombre (Class_seguridad::clave_permiso). No se borra ninguna fila existente; down()
 * solo borra lo que crea esta migración.
 */
class PermisosV2Base extends Migration
{
    /** id => [prefijo del módulo esperado, clave antes, clave después, orden antes, orden después]. */
    private const PADRES = [
        2   => ['Clientes', 'HOME', 'HOME', 3, 10],
        7   => ['Calendario', null, 'CALENDARIO', 9, 20],
        27  => ['Cotizaciones', null, 'COTIZACIONES', 6, 30],
        92  => ['Finanzas', 'FINANZAS', 'FINANZAS', 5, 40],
        118 => ['Servicios', null, 'SERVICIOS', 1, 50],
        5   => ['Almac', null, 'ALMACEN', 7, 60],
        72  => ['Formatos', 'FORMATOS', 'FORMATOS', 8, 80],
        10  => ['SMS', null, 'SMS_MODULO', 9, 90],
        95  => ['Ajustes', 'AJUSTES', 'AJUSTES', 9, 100],
    ];

    /** Claves nuevas: no deben existir antes del up(). */
    private const CLAVES_NUEVAS = ['CALENDARIO', 'COTIZACIONES', 'SERVICIOS', 'ALMACEN', 'SMS_MODULO', 'REPORTES'];

    /** Balance General: de Finanzas (padre 92, orden 5) a Reportes (orden 1). */
    private const BALANCE = 74;

    /**
     * Descripciones heredadas de otro sistema: id => [nueva, bytes originales en hexadecimal].
     * Los originales están guardados con doble codificación (p. ej. "Ã³"); down() los restaura byte a byte.
     */
    private const DESCRIPCIONES = [
        2  => ['Clientes', '41636164656D6961732028706C616E65616369C383C2B36E29'],          // Academias (planeación)
        5  => ['Almacén', '436174C383C2A16C6F676F20646520726F6C6573'],                     // Catálogo de roles
        27 => ['Cotizaciones', '4576616C75616369C383C2B36E20646F63656E7465'],              // Evaluación docente
        71 => ['Lista de cotizaciones', '477275706F732061636164656D69636F'],              // Grupos academico
    ];

    public function up()
    {
        $this->verificarFilas();
        foreach (self::CLAVES_NUEVAS as $clave) {
            if ($this->db->table('permiso')->where('clave', $clave)->countAllResults() > 0) {
                throw new RuntimeException("PermisosV2Base: la clave $clave ya existe; no se aplica nada (N167).");
            }
        }

        $this->db->transStart();
        foreach (self::PADRES as $id => [, , $clave, , $orden]) {
            $this->db->table('permiso')->where('id_permiso', $id)->update(['clave' => $clave, 'orden' => $orden]);
        }
        foreach (self::DESCRIPCIONES as $id => [$nueva]) {
            $this->db->table('permiso')->where('id_permiso', $id)->update(['descripcion' => $nueva]);
        }

        $this->db->table('permiso')->insert([
            'clave' => 'REPORTES', 'modulo' => 'Reportes', 'descripcion' => 'Reportes', 'url' => '', 'padre' => 0,
            'imagen' => '', 'clase' => 'fa fa-chart-bar', 'tipo' => 1, 'orden' => 70, 'activo' => 1,
        ]);
        $reportes = (int) $this->db->insertID();
        $this->db->table('permiso')->where('id_permiso', self::BALANCE)->update(['padre' => $reportes, 'orden' => 1]);

        // Quien veía Balance General en Finanzas lo sigue viendo en Reportes: lectura en el padre nuevo.
        $this->db->query(
            'INSERT INTO login_permiso (id_permiso, id_usuario, tipo_acceso)
             SELECT ?, lp.id_usuario, 1 FROM login_permiso lp WHERE lp.id_permiso = ? AND lp.tipo_acceso > 0
             AND NOT EXISTS (SELECT 1 FROM login_permiso x WHERE x.id_permiso = ? AND x.id_usuario = lp.id_usuario)',
            [$reportes, self::BALANCE, $reportes]
        );
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new RuntimeException('PermisosV2Base: la transacción falló; no se aplicó nada.');
        }
    }

    public function down()
    {
        $reportes = $this->db->table('permiso')->select('id_permiso')->where('clave', 'REPORTES')->get()->getRow();

        $this->db->transStart();
        $this->db->table('permiso')->where('id_permiso', self::BALANCE)->update(['padre' => 92, 'orden' => 5]);
        if ($reportes) {
            $this->db->table('login_permiso')->where('id_permiso', (int) $reportes->id_permiso)->delete();
            $this->db->table('permiso')->where('id_permiso', (int) $reportes->id_permiso)->delete();
        }
        foreach (self::PADRES as $id => [, $clave, , $orden]) {
            $this->db->table('permiso')->where('id_permiso', $id)->update(['clave' => $clave, 'orden' => $orden]);
        }
        foreach (self::DESCRIPCIONES as $id => [, $original]) {
            $this->db->query('UPDATE permiso SET descripcion = UNHEX(?) WHERE id_permiso = ?', [$original, $id]);
        }
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new RuntimeException('PermisosV2Base: la transacción de down() falló.');
        }
        // Sin esto, un up() posterior daría a REPORTES y a su acceso ids nuevos (MySQL no baja el contador al
        // borrar). AUTO_INCREMENT = 1 lo deja en MAX(id) + 1: el estado queda igual al previo a up().
        $this->db->query('ALTER TABLE permiso AUTO_INCREMENT = 1');
        $this->db->query('ALTER TABLE login_permiso AUTO_INCREMENT = 1');
    }

    /** Las filas que se tocan son las esperadas (id, módulo, padre de primer nivel); si no, no se aplica nada. */
    private function verificarFilas(): void
    {
        foreach (self::PADRES as $id => [$modulo]) {
            $fila = $this->db->table('permiso')->where('id_permiso', $id)->get()->getRow();
            if (! $fila || (int) $fila->padre !== 0 || ! str_starts_with((string) $fila->modulo, $modulo)) {
                throw new RuntimeException("PermisosV2Base: el permiso $id no es el padre \"$modulo\" esperado; no se aplica nada.");
            }
        }
        $balance = $this->db->table('permiso')->where('id_permiso', self::BALANCE)->get()->getRow();
        if (! $balance || $balance->clave !== 'BALANCE_GENERAL' || (int) $balance->padre !== 92) {
            throw new RuntimeException('PermisosV2Base: BALANCE_GENERAL (74) no está bajo Finanzas (92); no se aplica nada.');
        }
    }
}
