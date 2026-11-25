<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * F2-0a5: retira las tablas y la configuración ISP que ya no usa ningún código (tanda final de D9).
 *
 * up():
 *  - Borra 20 tablas ISP (todas vacías salvo agenda, 4 filas que duplicaban los tipos ISP de calendar_tipos).
 *  - Borra 39 ajustes de tblconfiguration (afip_* 9, openfactura_* 12, ciclo ISP, crons ISP, mora_*, vpnweb).
 *  - Borra las plantillas ISP de formatos (16 filas: afip, dian, avisocorte, avisopantalla, avisosms, avisosms2, avisosms3, smscorte, tlfactura, tlnotificacion, instalacion, contrato, smsbienvenida).
 *  - Borra los tipos de agenda ISP de calendar_tipos (ids 1-5; en base no queda ningún tipo).
 *  - Apaga 5 permisos sin uso (activo = 0; no se borran filas ni asignaciones).
 *
 * Se conservan a propósito (ver docs/base/BASE_LIMPIA.md): tbldatauserprivate, tipodocumento (ficha y
 * documentos del cliente), tmpfactura y alquileres (Servicios > Personalizado, se retiran en F2-2), usuarios
 * (Bdatabase, se decide en F2-1) y almacen.mac_producto (Almacén).
 *
 * down():
 *  - Recrea las tablas VACÍAS con su SHOW CREATE TABLE verbatim (sin la cláusula AUTO_INCREMENT=), lo que
 *    conserva charsets y collations mixtos (p. ej. calendar_tipos: tabla latin1 con columnas utf8mb3).
 *  - Reinserta ajustes, plantillas y tipos de agenda con su id y valores originales (snapshot embebido; las
 *    plantillas van comprimidas: gzcompress + base64, con SHA-1 del JSON para verificar).
 *  - Devuelve cada permiso a su valor de activo anterior (2).
 *  - NO restaura datos de usuario de las tablas borradas (todas estaban vacías en jlm_base; agenda se recrea
 *    vacía). El respaldo previo a la migración se hace aparte con mysqldump.
 */
class LimpiezaTelecomA5 extends Migration
{
    /** SHOW CREATE TABLE de jlm_base antes de a5, sin AUTO_INCREMENT=. */
    private const TABLAS = [
        'server' => <<<'SQL'
CREATE TABLE `server` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nodo` varchar(150) NOT NULL,
  `ip` varchar(150) NOT NULL,
  `user` varchar(150) NOT NULL,
  `pass` varchar(150) NOT NULL,
  `coordenadas` varchar(350) NOT NULL,
  `version` varchar(350) NOT NULL DEFAULT '5',
  `estado` varchar(30) NOT NULL DEFAULT 'API-ERROR',
  `port_web` varchar(100) NOT NULL,
  `conexiones` varchar(5) NOT NULL,
  `modelo` varchar(150) NOT NULL,
  `seguridad` int NOT NULL,
  `velocidad` varchar(20) NOT NULL DEFAULT 'queues',
  `secret_radius` varchar(30) NOT NULL,
  `serial` varchar(60) NOT NULL,
  `seguridad2` int NOT NULL,
  `block` int NOT NULL,
  `ip_radius` varchar(100) NOT NULL,
  `mantenimiento` int NOT NULL,
  `api_ssl` varchar(4) NOT NULL,
  `port_api` varchar(10) NOT NULL DEFAULT '8728',
  `usuario` varchar(100) NOT NULL,
  `contrasena` varchar(100) NOT NULL,
  `estado_netium` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'emisores' => <<<'SQL'
CREATE TABLE `emisores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(350) NOT NULL,
  `equipo` varchar(350) NOT NULL,
  `ip` varchar(350) NOT NULL,
  `estado` int NOT NULL,
  `estado2` varchar(30) NOT NULL DEFAULT 'CONECTADO',
  `user` text NOT NULL,
  `password` text NOT NULL,
  `access` varchar(3) NOT NULL,
  `alert` varchar(3) NOT NULL DEFAULT 'on',
  `lglt` varchar(350) NOT NULL,
  `alert2` varchar(2) NOT NULL,
  `alert_push_notifi` varchar(10) NOT NULL,
  `snmp` int NOT NULL,
  `snmp_comunidad` varchar(50) NOT NULL DEFAULT 'public',
  `snmp_version` int NOT NULL DEFAULT '1',
  `port_web` varchar(8) NOT NULL DEFAULT '80',
  `fabricante` int NOT NULL,
  `correos` text NOT NULL,
  `telefonos` text NOT NULL,
  `state_snmp` int NOT NULL,
  `oid` text NOT NULL,
  `debug` int NOT NULL,
  `estado_netium` int NOT NULL,
  `usuario_netium` varchar(100) NOT NULL,
  `contrasenia_netium` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'ipv4' => <<<'SQL'
CREATE TABLE `ipv4` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nodo` int NOT NULL,
  `nombre` varchar(180) NOT NULL,
  `red` varchar(21) NOT NULL,
  `cidr` varchar(3) NOT NULL,
  `tipo` int NOT NULL,
  `rangos` text NOT NULL,
  `host` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `nodo` (`nodo`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'traficodata' => <<<'SQL'
CREATE TABLE `traficodata` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ipaddress` varchar(25) DEFAULT NULL,
  `upload` bigint DEFAULT NULL,
  `dowload` bigint DEFAULT NULL,
  `sitio_web` varchar(100) DEFAULT NULL,
  `datestart` datetime DEFAULT NULL,
  `datestop` datetime DEFAULT NULL,
  `idcliente` varchar(20) DEFAULT NULL,
  `idservicio` varchar(20) DEFAULT NULL,
  `mac` varchar(100) DEFAULT NULL,
  `server` varchar(30) DEFAULT NULL,
  `sessionstop` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `ipaddress` (`ipaddress`) USING BTREE,
  KEY `upload` (`upload`) USING BTREE,
  KEY `dowload` (`dowload`) USING BTREE,
  KEY `idcliente` (`idcliente`) USING BTREE,
  KEY `idservicio` (`idservicio`) USING BTREE,
  KEY `datestart` (`datestart`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
SQL,
        'tblsucursalesnodo' => <<<'SQL'
CREATE TABLE `tblsucursalesnodo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idnodo` int NOT NULL,
  `idsucursal` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
SQL,
        'tblservicios' => <<<'SQL'
CREATE TABLE `tblservicios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idcliente` int(6) unsigned zerofill NOT NULL,
  `idperfil` int NOT NULL,
  `nodo` int NOT NULL,
  `sucursal` int NOT NULL DEFAULT '1',
  `descripcion` text NOT NULL,
  `costo` decimal(12,2) NOT NULL,
  `ipap` varchar(30) NOT NULL,
  `mac` varchar(80) NOT NULL,
  `ip` varchar(700) NOT NULL,
  `instalado` date NOT NULL,
  `antena` int NOT NULL,
  `pppuser` varchar(60) NOT NULL,
  `ppppass` varchar(60) NOT NULL,
  `emisor` int NOT NULL,
  `user_ubnt` text NOT NULL,
  `pass_ubnt` text NOT NULL,
  `tiposervicio` varchar(9) NOT NULL DEFAULT 'internet',
  `status_user` varchar(8) NOT NULL DEFAULT 'OFFLINE',
  `tipoipv4` int NOT NULL,
  `redipv4` int NOT NULL,
  `coordenadas` varchar(150) NOT NULL,
  `direccion` varchar(150) NOT NULL,
  `snmp_comunidad` varchar(100) NOT NULL DEFAULT 'public',
  `firewall_state` varchar(2) NOT NULL,
  `smartolt` text NOT NULL,
  `limitado` int NOT NULL,
  `ppp_routes` varchar(50) NOT NULL,
  `ppp_localaddress` varchar(50) NOT NULL,
  `idnap` int NOT NULL,
  `portnap` int NOT NULL,
  `onu_sn` varchar(100) NOT NULL,
  `onu_ssid_wifi` varchar(100) NOT NULL,
  `onu_password_wifi` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `plan` (`idperfil`),
  KEY `ip` (`ip`),
  KEY `tblservicios_idx_idcliente_nodo` (`idcliente`,`nodo`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'tblserviciosvoip' => <<<'SQL'
CREATE TABLE `tblserviciosvoip` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cliente` int(6) unsigned zerofill NOT NULL,
  `server` varchar(120) NOT NULL,
  `sipuser` varchar(100) NOT NULL,
  `sipid` varchar(50) NOT NULL,
  `contrasena` varchar(50) NOT NULL,
  `codigoverificacion` varchar(50) NOT NULL,
  `numerotelefono` varchar(30) NOT NULL,
  `costo` decimal(10,2) NOT NULL,
  `instalacion` date NOT NULL,
  `notas` text NOT NULL,
  `idperfil` int NOT NULL,
  `descripcion` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente` (`cliente`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'perfiles' => <<<'SQL'
CREATE TABLE `perfiles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plan` varchar(300) NOT NULL,
  `descripcion` text NOT NULL,
  `velocidad` varchar(300) NOT NULL,
  `pcq_descarga` varchar(300) NOT NULL,
  `prioridad_descarga` varchar(350) NOT NULL,
  `costo` decimal(12,2) NOT NULL DEFAULT '0.00',
  `costo_prepago` decimal(12,2) DEFAULT NULL,
  `dia_prepago` int NOT NULL DEFAULT '0',
  `profile` varchar(500) NOT NULL,
  `lista` varchar(30) NOT NULL,
  `limitat_descarga` int NOT NULL,
  `burst_limit_descarga` int NOT NULL,
  `burst_threshold_descarga` int NOT NULL,
  `burst_time_descarga` int NOT NULL,
  `impuesto` decimal(4,2) NOT NULL,
  `api` int NOT NULL,
  `id_mikrotik` varchar(200) NOT NULL DEFAULT '0',
  `limit_down` varchar(20) NOT NULL DEFAULT '0',
  `limit_up` varchar(20) NOT NULL DEFAULT '0',
  `parent` varchar(100) NOT NULL,
  `reuso` int NOT NULL DEFAULT '1',
  `burst_limit_subida` int NOT NULL DEFAULT '0',
  `burst_threshold_subida` int NOT NULL DEFAULT '0',
  `burst_time_subida` int NOT NULL DEFAULT '0',
  `limitat_subida` int NOT NULL DEFAULT '0',
  `pcq_subida` varchar(300) NOT NULL,
  `prioridad_subida` varchar(350) NOT NULL DEFAULT '8',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'perfilesvoip' => <<<'SQL'
CREATE TABLE `perfilesvoip` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plan` varchar(100) NOT NULL,
  `minutos` int NOT NULL,
  `valormovil` decimal(10,2) NOT NULL,
  `valorfijo` decimal(10,2) NOT NULL,
  `costo` decimal(12,2) NOT NULL,
  `descripcion` text NOT NULL,
  `notas` text NOT NULL,
  `impuesto` decimal(4,2) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'geocercas' => <<<'SQL'
CREATE TABLE `geocercas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(250) NOT NULL,
  `coordenadas` longtext NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `color_linea` varchar(200) NOT NULL,
  `color_relleno` varchar(200) NOT NULL,
  `tipo_tecnologia` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
SQL,
        'instalaciones' => <<<'SQL'
CREATE TABLE `instalaciones` (
  `id` int(8) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `userid` int(6) unsigned zerofill NOT NULL,
  `fecha_ingreso` date NOT NULL,
  `fecha_salida` date NOT NULL,
  `idtecnico` int NOT NULL,
  `direccion` varchar(250) NOT NULL,
  `telefono` text NOT NULL,
  `movil` text NOT NULL,
  `idnodo` int NOT NULL,
  `sucursal` int NOT NULL,
  `email` text NOT NULL,
  `cedula` varchar(20) NOT NULL,
  `estate` varchar(15) NOT NULL DEFAULT 'PENDIENTE',
  `cliente` varchar(120) NOT NULL,
  `notas` text NOT NULL,
  `fecha_instalacion` datetime NOT NULL,
  `fecha_instalacion_end` datetime NOT NULL,
  `zona` int NOT NULL,
  `idvendedor` int NOT NULL,
  `descripcion_ins` text NOT NULL,
  `color` varchar(50) NOT NULL,
  `tipo_estrato` int NOT NULL DEFAULT '4',
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'materiales' => <<<'SQL'
CREATE TABLE `materiales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idalmacen` int NOT NULL,
  `idinstall` int(8) unsigned zerofill NOT NULL,
  `cantidad` varchar(50) NOT NULL,
  `detalle` text NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `serial` varchar(50) NOT NULL,
  `mac` varchar(20) NOT NULL,
  `tipopro` varchar(20) NOT NULL,
  `condicion` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idalmacen` (`idalmacen`),
  KEY `idinstall` (`idinstall`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'ticket' => <<<'SQL'
CREATE TABLE `ticket` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idticket` int(7) unsigned zerofill NOT NULL,
  `contenido` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `adjunto` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `idtecnico` int NOT NULL,
  `state` int NOT NULL,
  `nota` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idticket` (`idticket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3
SQL,
        'soporte' => <<<'SQL'
CREATE TABLE `soporte` (
  `id` int(7) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `idcliente` int(6) unsigned zerofill NOT NULL,
  `idsoporte` int NOT NULL,
  `asunto` varchar(150) NOT NULL,
  `fecha_soporte` datetime NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'abierto',
  `operador` varchar(20) NOT NULL,
  `fecha_cerrado` datetime NOT NULL,
  `procede` varchar(15) NOT NULL,
  `solicitante` varchar(250) NOT NULL,
  `fechavisita` datetime NOT NULL,
  `fechaendvisita` datetime NOT NULL,
  `turno` varchar(10) NOT NULL,
  `agendado` varchar(10) NOT NULL,
  `lastdate` datetime NOT NULL,
  `dp` int NOT NULL,
  `cun` text NOT NULL,
  `color` varchar(50) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `motivo_cierre` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idcliente` (`idcliente`),
  KEY `estado` (`estado`),
  KEY `idsoporte` (`idsoporte`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'departamentos' => <<<'SQL'
CREATE TABLE `departamentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `dp` text NOT NULL,
  `dsp` text NOT NULL,
  `maildp` text NOT NULL,
  `color` varchar(20) NOT NULL,
  `portal` varchar(3) NOT NULL,
  `asuntos` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
SQL,
        'tblavisouser' => <<<'SQL'
CREATE TABLE `tblavisouser` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cliente` int(6) unsigned zerofill NOT NULL,
  `mora` varchar(2) NOT NULL,
  `reconexion` varchar(2) NOT NULL,
  `impuesto` varchar(5) NOT NULL DEFAULT 'NO',
  `avatar_cliente` mediumblob NOT NULL,
  `chat` int NOT NULL,
  `zona` int NOT NULL,
  `diapago` int NOT NULL DEFAULT '1',
  `tipopago` int NOT NULL DEFAULT '1',
  `tipoaviso` int NOT NULL,
  `meses` int NOT NULL DEFAULT '1',
  `fecha_factura` date NOT NULL,
  `diafactura` int NOT NULL DEFAULT '1',
  `avisopantalla` int NOT NULL,
  `corteautomatico` int NOT NULL,
  `avisosms` int NOT NULL,
  `avisosms2` int NOT NULL,
  `avisosms3` int NOT NULL,
  `afip_condicion_iva` varchar(40) NOT NULL DEFAULT 'Consumidor Final',
  `afip` varchar(2) NOT NULL,
  `afip_condicion_venta` varchar(30) NOT NULL DEFAULT 'Otra',
  `afip_automatico` int NOT NULL,
  `avatar_color` varchar(15) NOT NULL,
  `tiporecordatorio` int NOT NULL,
  `afip_punto_venta` text NOT NULL,
  `id_telegram` int NOT NULL,
  `router_eliminado` int NOT NULL,
  `otros_impuestos` text NOT NULL,
  `mikrowisp_app_id` text NOT NULL,
  `isaviable` int NOT NULL,
  `invoice_electronic` int NOT NULL,
  `invoice_data` text NOT NULL,
  `fecha_suspendido` datetime NOT NULL,
  `limit_velocidad` int NOT NULL,
  `mantenimiento` int NOT NULL,
  `data_retirado` text NOT NULL,
  `fecha_retirado` date NOT NULL,
  `tipo_estrato` int NOT NULL DEFAULT '4',
  `fecha_corte_fija` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `iduser` (`cliente`),
  KEY `isaviable` (`isaviable`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'afip' => <<<'SQL'
CREATE TABLE `afip` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cliente` int(6) unsigned zerofill NOT NULL,
  `pdf` text NOT NULL,
  `invoice_num` varchar(50) NOT NULL,
  `cae` varchar(150) NOT NULL,
  `vto` date NOT NULL,
  `barcode` varchar(150) NOT NULL,
  `idfactura` int(8) unsigned zerofill NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `emitido` date NOT NULL,
  `idcredito` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente` (`cliente`),
  KEY `idfactura` (`idcredito`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'zonas' => <<<'SQL'
CREATE TABLE `zonas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `zona` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'credito' => <<<'SQL'
CREATE TABLE `credito` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idcliente` int(6) unsigned zerofill NOT NULL,
  `idfactura` int(8) unsigned zerofill NOT NULL,
  `fechaingreso` date NOT NULL,
  `fecha_limite` date NOT NULL,
  `operador` int NOT NULL,
  `descripcion` mediumtext NOT NULL,
  `estado` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idcliente` (`idcliente`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
        'agenda' => <<<'SQL'
CREATE TABLE `agenda` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  `color` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1
SQL,
    ];

    /** [id, setting, value] de tblconfiguration antes de a5. */
    private const AJUSTES = [
        [34, 'reconexion_cliente', '30'],
        [35, 'mora_cliente', '0'],
        [48, 'notificacion_nodo', ''],
        [54, 'tipo_reconexion', '1'],
        [55, 'facturacontinua', ''],
        [56, 'afip_punto_venta', '0003'],
        [57, 'afip_crt_homo', ''],
        [58, 'afip_key_homo', ''],
        [59, 'afip_crt_prod', ''],
        [60, 'afip_key_prod', ''],
        [61, 'afip_homo', ''],
        [66, 'cron_pantalla', '04:30'],
        [67, 'cron_pago1', '08:30'],
        [68, 'cron_pago2', '13:30'],
        [69, 'cron_pago3', '17:00'],
        [70, 'cron_corte', '02:30'],
        [71, 'cron_factura', '03:30'],
        [80, 'sms_suspendido', ''],
        [81, 'afip_csr_prod', ''],
        [83, 'afip_monotributo', ''],
        [84, 'afip_a5', 'on'],
        [85, 'cron_comprime_trafico', '0'],
        [87, 'vpnweb', ''],
        [88, 'vpnssh', ''],
        [89, 'tokenssh', ''],
        [90, 'mora_texto', 'Mora factura vencida'],
        [91, 'openfactura_debug', ''],
        [92, 'openfactura_key', ''],
        [108, 'openfactura_custom', ''],
        [109, 'openfactura_pdf_tamano', 'LETTER'],
        [110, 'openfactura_rut_emisor', ''],
        [111, 'openfactura_giro_emisor', ''],
        [112, 'openfactura_actividad_emisor', ''],
        [113, 'openfactura_direccion_emisor', ''],
        [114, 'openfactura_comuna_emisor', ''],
        [115, 'openfactura_telefono_emisor', ''],
        [116, 'openfactura_razon_emisor', ''],
        [117, 'openfactura_siisucursal_emisor', ''],
        [119, 'reconexion_texto', 'Reconexión del servicio por Corte'],
    ];

    /** [id, titulo, color] de calendar_tipos antes de a5. */
    private const TIPOS_AGENDA = [
        [1, 'Instalacion', '#00a65a'],
        [2, ' Mantenimiento', '#f39c12'],
        [3, 'Soporte', '#0073b7'],
        [4, 'Desinstalacion', '#da4a38'],
        [5, 'Migracion', '#00ffff'],
    ];

    /** clave => activo antes de a5. */
    private const PERMISOS = [
        'RUTAS' => 2,
        'CLIENTE_CONFIGURACION' => 2,
        'CREAR_Y_ELIMINAR_SALDOS' => 2,
        'CAMBIOS_MASIVOS' => 2,
        'ZONAS' => 2,
    ];

    private const PLANTILLAS = ['afip', 'dian', 'avisocorte', 'avisopantalla', 'avisosms', 'avisosms2', 'avisosms3', 'smscorte',
        'tlfactura', 'tlnotificacion', 'instalacion', 'contrato', 'smsbienvenida'];

    /** SHA-1 del JSON de las filas de formatos (verificación del snapshot). */
    private const PLANTILLAS_SHA1 = '805eaea6f062a240875587dea0c2a26a2222f7aa';

    /** Filas completas de formatos de las plantillas ISP: base64(gzcompress(json)). */
    private const PLANTILLAS_SNAPSHOT = <<<'B64'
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
LiI+bwizqkB+vUFMzHR/yvRYfER2FsgXGU5VOdNlQJ6VZfLk/HvbAr0yI6XIhrefJxu2BoLZLUWMjx/enEmhxxdP2HD3KRt7J/fJzWxxJXLDFoDbOWhZws+K
6bacG/QtEq3MM3pCgphRmfHp18Upd1bUMmU2PSOqzpKjVkzVlXlUjyPsFVNwnov1hKRg1Ub+ihRgVJmb2ON8QhKYzZZqNrNvLlTV6tHTXjiwwPY72KRrpV7V
k6xhk65+Ni1vTCcrilHtXCBNzM7weqqptvbqGVNfdP+ZxrTygL2p9QQ+tb9v1sp8dCTyIW67VXX8cP2/toTMYhHLme6qSut3lvtHhVYX9Pl8tfHogOzc8Vyb
ViC9s0p3VnFJ2htoo8IW2m8lzLu33ka73ka73ka73ka7juyut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gut9Gu
t9Gut9Gut9Gut9Gut9Gut9EuEl/dNcoU/wQzciMCYsNGBfIGshNgRuo8Be44IsYnglSgKETWhOcfqLmOdcl4sCM9N6MApq3N//3/QGjdOSFWRs/uFhAVT+KB
hoVXoOrq9Ir9ZD6wunLO//3/A7dUdNc=
B64;

    public function up()
    {
        foreach (array_keys(self::TABLAS) as $tabla) {
            $this->forge->dropTable($tabla, true);
        }
        $this->db->table('tblconfiguration')->whereIn('setting', array_column(self::AJUSTES, 1))->delete();
        $this->db->table('formatos')->whereIn('tipoaviso', self::PLANTILLAS)->delete();
        foreach (self::TIPOS_AGENDA as [$id, $titulo]) {
            $this->db->table('calendar_tipos')->where(['id' => $id, 'titulo' => $titulo])->delete();
        }
        $this->db->table('permiso')->whereIn('clave', array_keys(self::PERMISOS))->update(['activo' => 0]);
    }

    public function down()
    {
        foreach (self::TABLAS as $tabla => $ddl) {
            if (! $this->db->tableExists($tabla)) {
                $this->db->query($ddl);
            }
        }
        foreach (self::AJUSTES as [$id, $setting, $value]) {
            if ($this->db->table('tblconfiguration')->where('setting', $setting)->countAllResults() === 0) {
                $this->db->table('tblconfiguration')->insert(['id' => $id, 'setting' => $setting, 'value' => $value]);
            }
        }
        $json = gzuncompress(base64_decode(self::PLANTILLAS_SNAPSHOT));
        if ($json === false || sha1($json) !== self::PLANTILLAS_SHA1) {
            throw new \RuntimeException('Snapshot de plantillas ISP dañado (SHA-1 no coincide)');
        }
        foreach (json_decode($json, true) as $fila) {
            if ($this->db->table('formatos')->where('id', $fila['id'])->countAllResults() === 0) {
                $this->db->table('formatos')->insert($fila);
            }
        }
        foreach (self::TIPOS_AGENDA as [$id, $titulo, $color]) {
            if ($this->db->table('calendar_tipos')->where('id', $id)->countAllResults() === 0) {
                $this->db->table('calendar_tipos')->insert(['id' => $id, 'titulo' => $titulo, 'color' => $color]);
            }
        }
        foreach (self::PERMISOS as $clave => $activo) {
            $this->db->table('permiso')->where('clave', $clave)->update(['activo' => $activo]);
        }
    }
}
