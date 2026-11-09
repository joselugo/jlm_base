<?php

namespace App\Models;

use App\Libraries\FiltroSucursal;
use CodeIgniter\Model;

/**
 * Datos del inicio (dashboard).
 *
 * Todo se limita a las sucursales del usuario (FiltroSucursal): antes cada widget
 * sumaba los datos de todas las sucursales aunque el usuario tuviera solo una.
 *   facturas, pagos -> sucursal del cliente (usuarios2.sucursal)
 *
 * Los widgets del ISP (clientes en línea, tickets, tráfico, routers, emisores) se retiraron.
 */
#[\AllowDynamicProperties]
class Model_dashboard extends Model
{
    public $db1;

    public function __construct()
    {
        $this->db1 = \Config\Database::connect('default');
    }

    /** Condición "<columna idcliente> IN (clientes de mis sucursales)". */
    private function deMisClientes(string $columnaCliente): string
    {
        return FiltroSucursal::todas()
            ? '1=1'
            : $columnaCliente . ' IN (SELECT id FROM usuarios2 WHERE ' . FiltroSucursal::sql('sucursal') . ')';
    }

    public function get_nombre_user(string $id)
    {
        return $this->db1->table('login')->select('nombre username')->where('id', $id)->get()->getRow() ?: false;
    }

    public function get_pagoshoy(string $anio, string $mes, $dia)
    {
        return $this->db1->table('operaciones')->select('SUM(cobrado) pagos')
            ->where('MONTH(fecha_pago)', $mes)->where('YEAR(fecha_pago)', $anio)->where('DAY(fecha_pago)', $dia)
            ->where($this->deMisClientes('idcliente'), null, false)
            ->get()->getRow() ?: false;
    }

    public function facturas_no_pagadas()
    {
        return $this->db1->table('facturas')->select('count(id) facturas')->where('estado', 'No pagado')
            ->where($this->deMisClientes('idcliente'), null, false)
            ->get()->getRow() ?: false;
    }

    public function pagos_del_mes(string $anio, string $mes)
    {
        return $this->db1->table('operaciones')->select('SUM(cobrado) pagos,count(id) total_pagos')
            ->where('MONTH(fecha_pago)', $mes)->where('YEAR(fecha_pago)', $anio)
            ->where($this->deMisClientes('idcliente'), null, false)
            ->get()->getRow() ?: false;
    }

    public function get_facturas_vencidas(string $hoy)
    {
        return $this->db1->table('facturas')->select('COUNT(id) vencidas')
            ->where('vencimiento<', $hoy)->where('estado', 'No pagado')
            ->where($this->deMisClientes('idcliente'), null, false)
            ->get()->getRow() ?: false;
    }

    public function ultimos_pagos()
    {
        $builder = $this->db1->table('operaciones o')
            ->select('u.id idcliente,u.nombre cliente,o.cobrado,l.nombre,o.fecha_pago fecha')
            ->join('usuarios2 u', 'o.idcliente=u.id', 'left')
            ->join('login l', 'l.id=o.operador', 'left')
            ->orderBy('o.fecha_pago DESC')->limit(10);
        FiltroSucursal::aplicar($builder, 'u.sucursal');

        return $builder->get()->getResult();
    }

    public function facturas_mes(string $anio, string $mes)
    {
        return $this->db1->table('facturas')->select('COUNT(id) facturas,SUM(cobrado) total_facturas')
            ->where('MONTH(vencimiento)', $mes)->where('YEAR(vencimiento)', $anio)->where('estado', 'pagado')
            ->where($this->deMisClientes('idcliente'), null, false)
            ->get()->getRow() ?: false;
    }

    public function facturas_mes_sin_pagar(string $anio, string $mes)
    {
        return $this->db1->table('facturas')->select('COUNT(id) facturas,SUM(total) total_facturas')
            ->where('MONTH(vencimiento)', $mes)->where('YEAR(vencimiento)', $anio)->where('estado', 'No pagado')
            ->where($this->deMisClientes('idcliente'), null, false)
            ->get()->getRow() ?: false;
    }
}
