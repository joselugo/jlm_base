<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * F2-1: ficha de cliente genérica en la base.
 *
 *  - usuarios2: tipo_persona (FISICA | MORAL), origen (cómo llegó el cliente), notas y creado_en (fecha de alta).
 *    Se agregan solo si faltan: una rama que ya las tenga (porque un módulo las creó antes) queda igual; desde
 *    esta migración son de la base y down() las quita.
 *  - cliente_contactos: varios contactos por cliente, con rol y uno principal.
 *
 * Las columnas aceptan NULL o tienen valor por defecto: el código que inserta clientes sin conocerlas sigue
 * funcionando. Relación lógica con usuarios2 (sin FK física, como el resto del esquema), con índice.
 */
class ClientesBase extends Migration
{
    /** columna => definición (misma que la versión anterior de estas columnas, para que las bases coincidan). */
    private const COLUMNAS = [
        'tipo_persona' => "varchar(10) NOT NULL DEFAULT 'FISICA' COMMENT 'FISICA | MORAL' AFTER `sucursal`",
        'origen'       => "varchar(60) NOT NULL DEFAULT '' COMMENT 'Cómo llegó el cliente' AFTER `tipo_persona`",
        'notas'        => 'text NULL AFTER `origen`',
        'creado_en'    => 'datetime NULL AFTER `notas`',
    ];

    private const CONTACTOS = <<<'SQL'
CREATE TABLE IF NOT EXISTS `cliente_contactos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_cliente` int NOT NULL COMMENT 'usuarios2.id',
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'administrador, compras, encargado...',
  `telefono` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `correo` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `principal` tinyint NOT NULL DEFAULT '0',
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `cliente_contactos_id_cliente` (`id_cliente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Contactos de cada cliente (usuarios2)'
SQL;

    public function up()
    {
        foreach (self::COLUMNAS as $columna => $definicion) {
            if (! $this->db->fieldExists($columna, 'usuarios2')) {
                $this->db->query("ALTER TABLE `usuarios2` ADD COLUMN `$columna` $definicion");
            }
        }
        $this->db->query(self::CONTACTOS);
    }

    public function down()
    {
        $this->forge->dropTable('cliente_contactos', true);
        foreach (array_reverse(array_keys(self::COLUMNAS)) as $columna) {
            if ($this->db->fieldExists($columna, 'usuarios2')) {
                $this->db->query("ALTER TABLE `usuarios2` DROP COLUMN `$columna`");
            }
        }
    }
}
