<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Elimina tablas y columnas de telecom que ya no usa ningún código (tanda 1 de D9).
 *
 * Tablas: OLT/GPON (Fiber eliminado), streaming (Streaming eliminado) y timeout
 * (contadores de equipos). Todas estaban vacías.
 * Columnas: login.nodo (nodos de red del usuario) y gastos.idnodo (siempre 1).
 *
 * Las demás tablas del inventario D9 (server, emisores, tblservicios, instalaciones,
 * soporte, tblavisouser, ...) y almacen.mac_producto siguen en uso por código vivo
 * (Clientes, Sms, Calendario, Formatos, Almacén, Servicios, Ajustes, cron de facturación)
 * y no se tocan aquí.
 *
 * down() recrea las tablas vacías con su definición original y vuelve a agregar las
 * columnas (vacías / en 0): los datos no se recuperan, pero en jlm_base no había.
 */
class LimpiezaTelecomTablas extends Migration
{
    /** Definición original de cada tabla (SHOW CREATE TABLE en jlm_base, sin AUTO_INCREMENT). */
    private const TABLAS = [
        'olt_onus' => "CREATE TABLE `olt_onus` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idolt` int NOT NULL,
  `idcliente` int(6) unsigned zerofill NOT NULL,
  `sn` varchar(100) NOT NULL,
  `idpon` varchar(100) NOT NULL,
  `chasis` int NOT NULL,
  `tarjeta` int NOT NULL,
  `puerto` int NOT NULL,
  `modelo` varchar(100) NOT NULL,
  `modo` varchar(100) NOT NULL,
  `line_profile` int NOT NULL,
  `srv_profile` int NOT NULL,
  `srv_port` int NOT NULL,
  `idonu` int NOT NULL,
  `vlan` int NOT NULL,
  `zona` int NOT NULL,
  `nap` int NOT NULL,
  `trafic_table` int NOT NULL,
  `estado` varchar(100) NOT NULL DEFAULT 'ONLINE',
  `comentarios` text NOT NULL,
  `fecha` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
        'olt_model' => "CREATE TABLE `olt_model` (
  `id` int NOT NULL AUTO_INCREMENT,
  `modelo` varchar(200) NOT NULL,
  `prompt` varchar(200) NOT NULL,
  `imagen` varchar(200) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
        'olt_trafic' => "CREATE TABLE `olt_trafic` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idolt` int NOT NULL,
  `idtrafic` int NOT NULL,
  `trafic` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
        'olt_vlan' => "CREATE TABLE `olt_vlan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idolt` int NOT NULL,
  `vlan` int NOT NULL,
  `estado` varchar(100) NOT NULL DEFAULT 'ENABLE',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
        'gpon_model_service_profile' => "CREATE TABLE `gpon_model_service_profile` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idolt` int NOT NULL,
  `modelo` varchar(200) NOT NULL,
  `srv_profile` int NOT NULL,
  `imagen` varchar(300) NOT NULL,
  `enable_script` varchar(10) NOT NULL DEFAULT 'NO',
  `script` varchar(300) NOT NULL,
  `estado` varchar(100) NOT NULL DEFAULT 'ENABLE',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
        'streaming' => "CREATE TABLE `streaming` (
  `id` int(6) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `id_streaming` int(6) unsigned zerofill NOT NULL,
  `fecha_alta_servicio` date NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `correo` varchar(300) NOT NULL,
  `total_cuentas` int NOT NULL,
  `contrasena` varchar(100) CHARACTER SET armscii8 COLLATE armscii8_general_ci NOT NULL,
  `estado` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
        'streaming_tipo' => "CREATE TABLE `streaming_tipo` (
  `id` int(6) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `tipo` int NOT NULL,
  `pin` int NOT NULL DEFAULT '0',
  `costo` float NOT NULL,
  `estatus` varchar(30) NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
        'timeout' => "CREATE TABLE `timeout` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo` int NOT NULL,
  `idequipo` int NOT NULL,
  `contador` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
    ];

    public function up()
    {
        foreach (array_keys(self::TABLAS) as $tabla) {
            $this->forge->dropTable($tabla, true);
        }
        if ($this->db->fieldExists('nodo', 'login')) {
            $this->forge->dropColumn('login', 'nodo');
        }
        if ($this->db->fieldExists('idnodo', 'gastos')) {
            $this->forge->dropColumn('gastos', 'idnodo');
        }
    }

    public function down()
    {
        foreach (self::TABLAS as $tabla => $ddl) {
            if (! $this->db->tableExists($tabla)) {
                $this->db->query($ddl);
            }
        }
        if (! $this->db->fieldExists('nodo', 'login')) {
            $this->db->query("ALTER TABLE `login` ADD `nodo` varchar(350) NOT NULL DEFAULT '' AFTER `nombre`");
            $this->db->query("ALTER TABLE `login` ALTER `nodo` DROP DEFAULT");
        }
        if (! $this->db->fieldExists('idnodo', 'gastos')) {
            $this->db->query("ALTER TABLE `gastos` ADD `idnodo` int NOT NULL DEFAULT 1 AFTER `referencia`");
            $this->db->query("ALTER TABLE `gastos` ALTER `idnodo` DROP DEFAULT");
        }
    }
}
