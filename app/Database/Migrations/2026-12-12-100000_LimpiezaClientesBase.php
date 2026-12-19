<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * F2-1 (limpieza de Clientes en la base):
 *  - Borra tbldatauserprivate: datos privados ISP del cliente (Netflix, cámaras, cableado, Wisp, factibilidad…).
 *    La ficha la leía pero no mostraba nada y su guardado ya estaba comentado. 0 filas.
 *  - Borra usuarios: tabla de los "campos personalizados" de la pantalla Base de datos, que agregaba y borraba
 *    columnas en esta tabla y no en la de clientes (usuarios2). La función se quita en este mismo cambio. 0 filas.
 *  - Apaga DATOS_CLIENTES_PRIVADOS (activo 2 → 0, sin borrar la fila ni sus asignaciones): solo protegía esos datos.
 *
 * up() aborta si alguna tabla tiene filas. down() recrea las tablas vacías con su SHOW CREATE TABLE literal y
 * devuelve el permiso a 2.
 */
class LimpiezaClientesBase extends Migration
{
    private const PERMISO = 'DATOS_CLIENTES_PRIVADOS';

    /** tabla => DDL original (SHOW CREATE TABLE, sin AUTO_INCREMENT). */
    private const TABLAS = [
        'tbldatauserprivate' => <<<'SQL'
CREATE TABLE `tbldatauserprivate` (
  `id` int NOT NULL AUTO_INCREMENT,
  `iduser` int(6) unsigned zerofill NOT NULL,
  `Netflix_Activo` varchar(350) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Netflix_Datos` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Camaras` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Cableado` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Wisp` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Factibilidad` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Referencia1` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Referencia2` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Colonia` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Ejecutivo` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `Actualizado` varchar(350) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `contrasenia_portal` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT 'password',
  `cron_fallos` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci
SQL,
        'usuarios' => <<<'SQL'
CREATE TABLE `usuarios` (
  `id` int(6) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `nombre` varchar(400) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci DEFAULT NULL,
  `estado` varchar(300) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT 'ACTIVO',
  `correo` text CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `telefono` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `movil` text CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `cedula` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `pasarela` varchar(160) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `codigo` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `direccion_principal` text CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `estado_user` (`estado`(255)),
  KEY `nombre` (`nombre`(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci
SQL,
    ];

    public function up()
    {
        foreach (array_keys(self::TABLAS) as $tabla) {
            if ($this->db->tableExists($tabla, false) && $this->db->table($tabla)->countAllResults() > 0) {
                throw new RuntimeException("LimpiezaClientesBase: $tabla tiene filas; no se borra nada.");
            }
        }
        foreach (array_keys(self::TABLAS) as $tabla) {
            $this->forge->dropTable($tabla, true);
        }
        $this->db->table('permiso')->where('clave', self::PERMISO)->update(['activo' => 0]);
    }

    public function down()
    {
        foreach (self::TABLAS as $tabla => $ddl) {
            if (! $this->db->tableExists($tabla, false)) {
                $this->db->query($ddl);
            }
        }
        $this->db->table('permiso')->where('clave', self::PERMISO)->update(['activo' => 2]);
    }
}
