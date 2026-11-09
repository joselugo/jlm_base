<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Retira del menú las entradas que no aplican al negocio de eventos (permiso.activo = 0).
 *
 * No borra filas: los permisos se conservan para no romper verificaciones del código
 * heredado y se eliminarán en la limpieza profunda (tanda 2). Ojo: activo = 0 solo oculta
 * el menú; las rutas siguen respondiendo a quien tenga el permiso en login_permiso.
 *
 *   HOME                      menú "Clientes" (ficha heredada del ISP; lo reemplaza Eventos)
 *   INSTALACIONES             instalaciones de servicio de internet
 *   ACEPTAR_INSTALACION       permiso especial de instalaciones
 *   MAPA_CLIENTES             mapa de clientes por cobertura de red
 *   WIDGET DATOS DEL SERVIDOR widget de routers, emisores y clientes en línea
 *
 * Concesionarios, Sindicatos y Listas no tienen filas en permiso en esta base.
 */
class RetirarMenusTelecom extends Migration
{
    /** clave => activo original, para restaurarlo en down(). */
    private const ORIGINAL = [
        'HOME'                      => 1,
        'INSTALACIONES'             => 1,
        'ACEPTAR_INSTALACION'       => 2,
        'MAPA_CLIENTES'             => 1,
        'WIDGET DATOS DEL SERVIDOR' => 3,
    ];

    public function up()
    {
        $this->db->table('permiso')->whereIn('clave', array_keys(self::ORIGINAL))->update(['activo' => 0]);
    }

    public function down()
    {
        foreach (self::ORIGINAL as $clave => $activo) {
            $this->db->table('permiso')->where('clave', $clave)->update(['activo' => $activo]);
        }
    }
}
