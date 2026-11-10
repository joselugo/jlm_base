<?php namespace App\Controllers;

use App\Libraries\Class_seguridad;
use App\Libraries\Class_permiso_sucursal;
use App\Models\Model_reportes;
use App\Models\Model_selectores;
use App\Models\Model_log;

class Reportes extends BaseController
{
  var $model_reportes;
  var $model_selectores;
  var $permiso_sucursal;
  var $seguridad;
  var $nmodel_log;
  public function __construct()
  {
    $this->model_reportes = new Model_reportes();
    $this->model_selectores = new Model_selectores();
    $this->model_log = new Model_log();
    $this->permiso_sucursal = new Class_permiso_sucursal();
    $this->seguridad = new Class_seguridad();
    session();
  }

public function balance(){   
    if( isset($_SESSION['id_usuario8291']) ){
      $seguridad = new Class_seguridad();
      $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('BALANCE_GENERAL'));
      if($tipoacceso > 0){

        $month=date("m");$year=date("Y"); 
        $ultimo_dia=date("d",(mktime(0,0,0,$month+1,1,$year)-1));
        $fecha_inicio=date("Y")."-".date("m")."-01";
        $fecha_fin=date("Y")."-".date("m")."-".$ultimo_dia;
        $fecha_fin2 = date('Y-m-d', strtotime($fecha_fin." + 1 day"));
        $gastos_tipo = $this->model_reportes->get_gastos_tipo();
         
         $result_facturado = $this->model_reportes->get_facturado($fecha_inicio,$fecha_fin2);
         $facturado=0;
         if($result_facturado){
            foreach ($result_facturado as $items) {
            $facturado+=$items->cobrado;
           }
         }
         

         $result_ingresos = $this->model_reportes->get_ingresos($fecha_inicio,$fecha_fin);
         $ingresos=0;
         if($result_ingresos){
             foreach ($result_ingresos as $items) {
             $ingresos+=$items->monto;
            }
         }
  

         $content_table="";
         $contador=1;$total_tipo=0; $total_egresos=0;
         foreach ($gastos_tipo as $items) {
           $content_table.="<tr>";
           if($contador==1){
            $content_table.="<td style=''>Facturado <div id='totales'>$ ".number_format($facturado,2)."</div></td>";
           }
          
           else if($contador==2){
            $content_table.="<td style=''>Ingresos <div id='totales'>$ ".number_format($ingresos,2)."</div></td>";
           }
           else{ $content_table.="<td style=''></td>";}
           //////////////////////////////////////////////////////////////////////buscar items en gastos por tipo
            
           if($items->id==0){} ////////////////si el tipo de gasto es cero no imprimi ni suma nada
           else{

            $result_tipo = $this->model_reportes->get_total_tipo($items->id,$fecha_inicio,$fecha_fin);
           if($result_tipo){foreach ($result_tipo as $var){$total_tipo+=$var->monto;}}else{$total_tipo=0;}
          
           $total_egresos+=$total_tipo;
           $content_table.='<td style="">'.$items->tipo.'<div id="totales">$'.number_format($total_tipo,2).'&nbsp;&nbsp; <button type="button" class="btn btn-default btn-icon btn-md" value="'.$items->id.'" onclick="prueba(\''.$items->id.'\')"><i class="far fa-edit"></i></button></div></td>';
           $content_table.="<td style=''></td>";
           $content_table.="</tr>";
           $contador++;
           $total_tipo=0;

           } ///fin else si el tipo de gasto es cero
            
         }

          $content_table.="<tr style='background-color: gray; color: white'>";
          $content_table.="<td>TOTAL INGRESOS <div id='totales'>$ ".number_format($facturado + $ingresos,2)."</div></td>";
          $content_table.="<td>TOTAL EGRESOS <div id='totales'>$ ".number_format($total_egresos,2)."</div></td>";
          $content_table.="<td>TOTAL UTILIDADES <div id='totales'>$ ".number_format(($facturado + $ingresos) - $total_egresos,2)."</div></td>";
          $content_table.="</tr>";

         $data['fecha_inicio'] = $fecha_inicio;
         $data['fecha_fin'] = $fecha_fin; 
         $data['content_table'] = $content_table; 
         echo view('reportes/balance_general', $data);


        } else  echo acceso_denegado(); 
    
    }else $this->seguridad->login_back();
  }

       public function get_balance(){

     if( isset($_SESSION['id_usuario8291']) ){
      $seguridad = new Class_seguridad();
      $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('BALANCE_GENERAL'));
      if($tipoacceso > 0){

        $month=date("m");$year=date("Y"); 
        $ultimo_dia=date("d",(mktime(0,0,0,$month+1,1,$year)-1));
        $fecha_inicio=$this->request->getPost("desde");
        $fecha_fin=$this->request->getPost("hasta");
        $gastos_tipo = $this->model_reportes->get_gastos_tipo();
        $fecha_fin2 = date('Y-m-d', strtotime($fecha_fin." + 1 day"));
         $result_facturado = $this->model_reportes->get_facturado($fecha_inicio,$fecha_fin2);
         $facturado=0;
         if($result_facturado){
            foreach ($result_facturado as $items) {
            $facturado+=$items->cobrado;
           }
         }
         

         $result_ingresos = $this->model_reportes->get_ingresos($fecha_inicio,$fecha_fin);
         $ingresos=0;
         if($result_ingresos){
             foreach ($result_ingresos as $items) {
             $ingresos+=$items->monto;
            }
         }
  

         $content_table="";
         $contador=1;$total_tipo=0; $total_egresos=0;
         foreach ($gastos_tipo as $items) {
           $content_table.="<tr>";
           if($contador==1){
            $content_table.="<td style=''>Facturado <div id='totales'>$ ".number_format($facturado,2)."</div></td>";
           }
          
           else if($contador==2){
            $content_table.="<td style=''>Ingresos <div id='totales'>$ ".number_format($ingresos,2)."</div></td>";
           }
           else{ $content_table.="<td style=''></td>";}
           //////////////////////////////////////////////////////////////////////buscar items en gastos por tipo

             if($items->id==0){} ////////////////si el tipo de gasto es cero no imprimi ni suma nada
           else{
            
               $result_tipo = $this->model_reportes->get_total_tipo($items->id,$fecha_inicio,$fecha_fin);
           if($result_tipo){foreach ($result_tipo as $var){$total_tipo+=$var->monto;}}else{$total_tipo=0;}
          
           $total_egresos+=$total_tipo;
           $content_table.='<td style="">'.$items->tipo.'<div id="totales">$'.number_format($total_tipo,2).'&nbsp;&nbsp; <button type="button" class="btn btn-default btn-icon btn-md" value="'.$items->id.'" onclick="prueba(\''.$items->id.'\')"><span class="far fa-edit"></span></button></div></td>';
           $content_table.="<td style=''></td>";
           $content_table.="</tr>";
           $contador++;
           $total_tipo=0;

           } //fin else tipo gasto=0

         
         }

          $content_table.="<tr style='background-color: gray; color: white'>";
          $content_table.="<td>TOTAL INGRESOS <div id='totales'>$ ".number_format($facturado + $ingresos,2)."</div></td>";
          $content_table.="<td>TOTAL EGRESOS <div id='totales'>$ ".number_format($total_egresos,2)."</div></td>";
          $content_table.="<td>TOTAL UTILIDADES <div id='totales'>$ ".number_format(($facturado + $ingresos) - $total_egresos,2)."</div></td>";
          $content_table.="</tr>";

         
         echo $content_table;


        }else  { echo "ACCESO DENEGADO"; }
    }
    else $this->seguridad->login_back();
  }

       public function get_all_gastos_por_tipo()
  {   
    if( isset($_SESSION['id_usuario8291']) ){
       $seguridad = new Class_seguridad();
       $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('BALANCE_GENERAL'));
      if($tipoacceso > 0){

        $fecha_inicio=$this->request->getPost("fecha_inicio");
        $fecha_fin=$this->request->getPost("fecha_fin");
        $id_tipo_gasto=$this->request->getPost("id_tipo_gasto");

     
          $content_table="";
         $result_all_gasto_por_tipo = $this->model_reportes->get_all_gastos_por_tipo($fecha_inicio,$fecha_fin,$id_tipo_gasto);
         if($result_all_gasto_por_tipo){
  

            foreach ($result_all_gasto_por_tipo as $items) {
            ////
             $content_table.="<tr>";
             $content_table.="<td><div id='totales'>".$items->id."</div></td>";
             $content_table.="<td><div id='totales'>".$items->referencia."</div></td>";
             $content_table.="<td><div id='totales'>$ ".number_format($items->monto,2)."</div></td>";
             $content_table.="</tr>";
           }
         }
            
         echo $content_table;


        }else  { echo "ACCESO DENEGADO"; }
    }
    else $this->seguridad->login_back();
  }


}
