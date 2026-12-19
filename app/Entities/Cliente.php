<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Cliente (tabla usuarios2).
 *
 * Nota: usuarios2.id es INT ZEROFILL ("000328"); el panel usa ese formato en
 * enlaces y registros, así que el id se conserva como texto.
 */
class Cliente extends Entity
{
    protected $casts = [
        'sucursal' => '?integer',
    ];

    public const ACTIVO     = 'ACTIVO';
    public const SUSPENDIDO = 'SUSPENDIDO';
    public const RETIRADO   = 'RETIRADO';
    // F2-1 (D4): sale SUSPENDIDO SISTEMA; lo ponía el cron de cortes ISP, que ya no existe.
}
