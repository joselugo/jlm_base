<?php

namespace App\Controllers;

use App\Libraries\Class_seguridad;
use App\Models\Model_dashboard;

class Dashboard extends BaseController
{
  var $seguridad;
  var $model_dashboard;
  public function __construct()
  {
    /* $this->model_facturacion = new Model_finanzas_facturacion();
    $this->almacen = new Model_almacen();
    $this->model_selectores = new Model_selectores();
    $this->model_log = new Model_log();
    $this->permiso_sucursal = new Class_permiso_sucursal();
    $this->finanzas = new Model_finanzas();
    $this->formatos = new Model_formatos();
    $this->calcular = new Calcular(); */
    $this->seguridad = new Class_seguridad();
    $this->model_dashboard = new Model_dashboard();
    date_default_timezone_set('America/Mexico_City');
    session();
  }
  public function home(){
    // Nota: la clave DASHBOARD no existe en permiso, así que esta ruta responde acceso denegado;
    // Inicio se arma en Index::home.
    if ($this->seguridad->Acceso('DASHBOARD', 'LECTURA', $_SESSION['id_usuario8291'])) {
      $usuario=$this->model_dashboard->get_nombre_user($_SESSION['id_usuario8291']);
      if ($usuario) {
        $data['nombre']=$usuario->username;
        return view('dashboard/home',$data);
      }else{
        echo "No existe tu nombre de usuario en la base de datos.";
      }
    }
  }
  public function get_data(){
  // Widgets de Inicio (permiso.clave). Misma lista en Index::home.
  $permisos=[
    "WIDGET TRANSACCIONES"=>false,
    "WIDGET FACTURAS NO PAGADAS"=>false,
    "WIDGET RESUMEN DEL SISTEMA"=>false,
    "WIDGET ULTIMOS PAGOS"=>false,
    "WIDGET RESUMEN DE FACTURACION"=>false,
  ];
    $permiso_dashboard=false;
    foreach ($permisos as $key => $value) {
      $permiso = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso("$key"));
      if ($permiso!=0) {
        $permiso_dashboard=true;
        $permisos[$key]=true;
      }
    }

    if ($permiso_dashboard) {
      
      $tmp = array();
      $ultimos_pagos_body="";
      $hoy=date('Y-m-d');
      // sys_getloadavg() y /proc solo existen en Linux (en Windows el widget muestra 0)
      $avg=function_exists('sys_getloadavg') ? sys_getloadavg() : [0, 0, 0];
      $memoria_total=disk_total_space("/");
      $memoria_libre=disk_free_space("/");
      $memoria=$this->getSystemMemInfo();
      $pagoshoy=$this->model_dashboard->get_pagoshoy(date('Y'), date('m'),date('d'));
      $facturas=$this->model_dashboard->facturas_no_pagadas();
      $pagos_mes=$this->model_dashboard->pagos_del_mes(date('Y'),date('m'));

      $facturas_vencidas=$this->model_dashboard->get_facturas_vencidas($hoy);
      $ultimos_pagos=$this->model_dashboard->ultimos_pagos();
      $facturas_mes=$this->model_dashboard->facturas_mes(date('Y'),date('m'));
      $facturas_mes_sin_pagar=$this->model_dashboard->facturas_mes_sin_pagar(date('Y'),date('m'));
      $pagos_mes_pasado=$this->model_dashboard->pagos_del_mes(date('Y'), date('m', strtotime('-1 month')));
      $facturas_mes_pasado=$this->model_dashboard->facturas_mes(date('Y'), date('m', strtotime('-1 month')));
      $facturas_mes_sin_pagar_mes_pasado=$this->model_dashboard->facturas_mes_sin_pagar(date('Y'), date('m', strtotime('-1 month')));

      if ($ultimos_pagos) {
        foreach ($ultimos_pagos as $key => $value) {
          $cobrado=$value->cobrado;
          $cliente=$value->cliente;
          $operador=$value->nombre;
          $idcliente=$value->idcliente;
          $fecha=$value->fecha;
          $ultimos_pagos_body.="
          <tr>
            <td class=\"text-ellipsis\"><a href=\"#clientes/detalleuser?id=$idcliente\" class=\"text-center\" style=\"color:#333\">$cliente</a></td>
            <td>MX$$cobrado</td>
            <td>$operador</td>
            <td id=\"pago_$key\">...</td>
          </tr>
            <script>
              var pago_$key=document.getElementById('pago_$key');
              pago_$key.innerHTML=moment(\"$fecha\").fromNow()
            </script>
          ";     
	   }
      }else{
        $ultimos_pagos_body="";
      }
      // SUM() devuelve NULL si no hay pagos
      $pagos=(float) ($pagoshoy->pagos ?? 0);
      $pagosmes=(float) ($pagos_mes->pagos ?? 0);
      $pagos_format= number_format($pagos);
      $pagosmes_format= number_format($pagosmes);

      if($permisos['WIDGET TRANSACCIONES']){
      $tmp['pagoshoy']='MX$'."$pagos_format";
      $tmp['pagosmes']='MX$'."$pagosmes_format";
      if($pagosmes==null){
      	$w2=0;
      }else{
        $w2=($pagos * 100) / $pagosmes;
      }
      
      $tmp['w2']="$w2".'%';
      }
      if($permisos['WIDGET FACTURAS NO PAGADAS']){
      $tmp['facturas']=$facturas?$facturas->facturas:0;
      $tmp['vencidas']=$facturas_vencidas?$facturas_vencidas->vencidas:0;
      if($tmp['vencidas']==0){$w3=0;}
      else{  $w3=($tmp['vencidas']* 100) / $tmp['facturas'];}
     
      $tmp['w3']="$w3".'%';
      }
      if($permisos['WIDGET ULTIMOS PAGOS']){
      $tmp['ultimospagos']=$ultimos_pagos_body;
      }
      if($permisos['WIDGET RESUMEN DE FACTURACION']){
      $tmp['pagosmestotal']=$pagos_mes->total_pagos;
      $tmp['facturasmes']=$facturas_mes->facturas;
      $tmp['facturastotalmes']="MX$$facturas_mes->total_facturas";
      $tmp['facturasmes2']=$facturas_mes_sin_pagar->facturas;
      $tmp['facturastotalmes2']="MX$$facturas_mes_sin_pagar->total_facturas";
      $tmp['pagosmestotalpasado']=$pagos_mes_pasado->total_pagos;
      $tmp['pagosmespasado']="MX$$pagos_mes_pasado->pagos";
      $tmp['facturasmespasado'] = $facturas_mes_pasado->facturas;
      $tmp['facturastotalmespasado'] = "MX$$facturas_mes_pasado->total_facturas";
      $tmp['facturasmespasado2'] = $facturas_mes_sin_pagar_mes_pasado->facturas;
      $tmp['facturastotalmespasado2'] = "MX$$facturas_mes_sin_pagar_mes_pasado->total_facturas";
      }
      if($permisos['WIDGET RESUMEN DEL SISTEMA']){
      $tmp['totalmemoria']= round($memoria['MemTotal'],2)." GB";
      $total_mem = $memoria['MemTotal'] ?: 1; // sin /proc/meminfo vale 0: evita división entre cero
      $tmp['memorialibre'] = round(($memoria['MemAvailable']*100)/$total_mem,2)."%";
      $tmp['memoriausada'] =round((($memoria['MemTotal']-$memoria['MemAvailable'])*100/$total_mem),2)."%";
      $tmp['totaldisco'] =round($memoria_total/1073741824,2);
      $tmp['discolibre'] = round((($memoria_libre*100)/$memoria_total),2)."%";
      $tmp['discousado'] = round(((($memoria_total-$memoria_libre)*100)/$memoria_total),2)."%";
      $tmp['cpu'] =$load = $avg[0]."%";
      $tmp['carga'] = implode(",",$avg);
      $tmp['cores'] = $this->get_processor_cores_number();
      }
      return json_encode($tmp);
    }
  }
  protected function espace($Frase)
  {
    return preg_replace("/\s+/", " ", trim($Frase));
  }
  protected function get_processor_cores_number()
  {
    if (! is_readable('/proc/cpuinfo')) {
      return 0;
    }
    // Antes: shell_exec("cat /proc/cpuinfo | grep processor | wc -l")
    return preg_match_all('/^processor\s*:/m', (string) file_get_contents('/proc/cpuinfo'));
  }
  // return GB
  protected function getSystemMemInfo()
  {
    if (! is_readable('/proc/meminfo')) {
      return ['MemTotal' => 0, 'MemFree' => 0, 'MemAvailable' => 0];
    }
    $data = explode("\n", file_get_contents("/proc/meminfo"));
    $meminfo = array();
    for ($i=0; $i <3 ; $i++) {
      $string= explode(":", $data[$i]);
      $kb=str_replace("kb","",$string[1]);
      $meminfo[$string[0]]=intval(trim($kb))/1048576;
    }
    return $meminfo;
  }
}