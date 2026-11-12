<?php namespace App\Controllers;
use App\Libraries\Class_seguridad;
use App\Libraries\Class_permiso_sucursal;
use App\Libraries\Ciqrcode;
use App\Libraries\CotizacionPdf;
use App\Models\Model_cotizaciones;
use App\Models\Model_selectores;
use App\Models\Model_configuracion;
use App\Models\Model_log;
use App\Models\Model_parametros_sistema;
class Cotizaciones extends BaseController {

  var $correo_user;var $zona_horaria;
   var $model_cotizaciones;
  var $model_selectores;
  var $model_configuracion;
  var $model_log;
  var $permiso_sucursal;
  var $seguridad;
  var $ciqrcode;
  var $nmodel_log;
  var $model_parametros_sistema;
	public function __construct(){
	 $this->model_cotizaciones=new Model_cotizaciones();
   $this->model_selectores=new Model_selectores();
   $this->model_configuracion=new Model_configuracion();
   $this->model_log=new Model_log();
   $this->permiso_nodo=new Class_permiso_sucursal();
   $this->seguridad = new Class_seguridad();
   $this->model_parametros_sistema= new Model_parametros_sistema();
    session();
	}

	public function index(){	

    
		if( isset($_SESSION['id_usuario8291']) ){
			   $seguridad = new Class_seguridad();
			   $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
			if( $tipoacceso > 0 ){
                 $data['usuario'] = $_SESSION["nombre"];
                 $data['tipoacceso']=$tipoacceso;				
			           echo view('cotizaciones/index', $data);
		    }
        else echo acceso_denegado();  
		}
		else (new Class_seguridad())->login_back();
	}

    public function nuevo(){  

    
    if( isset($_SESSION['id_usuario8291']) ){
         $seguridad = new Class_seguridad();
         $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
         $permiso_sucursal = new Class_permiso_sucursal();
         $where_permiso_sucursal_select = $permiso_sucursal->get_permiso_sucursal_select($_SESSION['sucursales']); 
      if( $tipoacceso > 0 ){
                 $data['usuario'] = $_SESSION["nombre"];
                 $data['sucursales']=$this->model_selectores->get_all_sucursales_by_user($where_permiso_sucursal_select);
                 $data['tipoacceso']=$tipoacceso;       
                 echo view('cotizaciones/nuevo', $data);
        }
        else echo acceso_denegado();  
    }
    else (new Class_seguridad())->login_back();
  }

  public function editar(){  

    
    if( isset($_SESSION['id_usuario8291']) ){
         $seguridad = new Class_seguridad();
         $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
          $permiso_sucursal = new Class_permiso_sucursal();
          $where_permiso_sucursal = $permiso_sucursal->get_permiso_sucursal_cotizaciones($_SESSION['sucursales']);
          $where_permiso_sucursal_select = $permiso_sucursal->get_permiso_sucursal_select($_SESSION['sucursales']); 
      if( $tipoacceso > 0 ){
                 $true_cot_permiso=$this->model_cotizaciones->check_permiso_cot($where_permiso_sucursal,$this->request->getGet('id'));
                 if($true_cot_permiso){

                 $data['id_cot']=$this->request->getGet('id');
                 $data['sucursales']=$this->model_selectores->get_all_sucursales_by_user($where_permiso_sucursal_select);
                 $data['usuario'] = $_SESSION["nombre"];
                 $data['tipoacceso']=$tipoacceso;       
                 echo view('cotizaciones/editar', $data);

                 }else{

                  echo "NO TIENES PERMISOS PARA VISUALIZAR ESTA COTIZACION";

                 }

                
        }
        else echo acceso_denegado();  
    }
    else (new Class_seguridad())->login_back();
  }


   public function get_cotizaciones_json(){

    if( isset($_SESSION['id_usuario8291']) ){
         $seguridad = new Class_seguridad();
         $permiso_nodo = new Class_permiso_sucursal();
         $where_permiso_sucursal = $permiso_nodo->get_permiso_sucursal_cotizaciones($_SESSION['sucursales']); 
         $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES')); 
         $estado=$this->request->getGet('estado');
    $all_items = $this->model_cotizaciones->getAll($where_permiso_sucursal,$estado);
    $array_cliente=array();  
    if($all_items){   
      $estado="";$status="0";$es_cliente=""; $nombre="";$telefono="";$correo="";
     // print_r($all_items);
      foreach ($all_items as $items) {
     
        if($items->estado==0) {$estado='<span class="label label-primary">NUEVO</span>'; } 
        if($items->estado==1) {$estado='<span class="label label-success">ACEPTADO</span>';}
        if($items->estado==2) {$estado='<span class="label label-warning">ANULADO</span>';}

        if($items->status==0) {$status='<span class="label label-primary">ACTIVO</span>'; } 
        if($items->status==1) {$status='<span class="label label-danger">VENCIDO</span>';}

        if($items->idcliente>0) {

          $es_cliente='<span class="label label-primary">SI</span>'; 
          $row=$this->model_cotizaciones->getAll_cliente_cot($items->idcliente);
          if($row){ 
            $nombre=$row->nombre;
            $telefono=$row->telefono;
            $correo=$row->correo; }
          else{
            $nombre="";
            $telefono="";
            $correo=""; }
        } 
        if($items->idcliente==0) {$es_cliente='<span class="label label-danger">NO</span>'; $nombre=$items->nombres;$telefono=$items->telefono;$correo=$items->correo;}
 

        $array_item=array(
        "id"=>$items->id_cotizacion,
        "nombre"=>$nombre,
        "cliente"=>$es_cliente,
        "telefono"=>$telefono,
        "correo"=>$correo,
        "total"=>'$ '.number_format($items->total,2),
        "impuesto"=>'<span class="label label-default">'.$items->impuesto.'</span>',
        "estado"=>$estado,
        "estado1"=>$items->estado,
        "status"=>$status,
        "nfactura"=>$items->nfactura,
        "fecha_cot"=>date_format(date_create($items->fecha_cot), 'd/m/Y'),
        "fecha_ven"=>date_format(date_create($items->fecha_ven), 'd/m/Y'),
        "tipoacceso"=>$tipoacceso
          ); 
        array_push($array_cliente, $array_item);
      }
     }  echo '{"data":'. json_encode($array_cliente).'}';
    }
    else (new Class_seguridad())->login_back();
 }

  public function get_all_productos_json(){

    if( isset($_SESSION['id_usuario8291']) ){
         $seguridad = new Class_seguridad();
       
      
    $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES')); 
    $all_items = $this->model_cotizaciones->get_all_productos();
    // F2-0a3: ya no se listan planes de internet (perfiles) como conceptos de la cotización.


    $array_cliente=array();  
   if($all_items){   
      foreach ($all_items as $items) {
     
        $array_item=array(
        "id"=>$items->id,
        "producto"=>substr($items->producto,0,51),
        "descripcion"=>substr($items->descripcion,0,51),
        "costo"=>$items->costo,
        "unidad"=>$items->medida,
         "tipo"=>"producto",    
        "tipoacceso"=>$tipoacceso
          ); 
        array_push($array_cliente, $array_item);
      }
    } 

     echo '{"data":'. json_encode($array_cliente).'}';
    }
    else (new Class_seguridad())->login_back();
 }

 public function addCarrito(){      
         if( isset($_SESSION['id_usuario8291']) ){
          $seguridad = new Class_seguridad();
            $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
            if( $tipoacceso > 0 ){
             
              $id_producto=$this->request->getPost('id_producto');
              $tipo=$this->request->getPost('tipo');

         
              // F2-0a3: solo productos; los planes de internet (tipo "plan", perfiles ISP) se retiraron.
              if($tipo!="producto"){ return; }
              $listaCarrito = $this->model_cotizaciones->get_all_productos_by_id($id_producto);
           //   $listaCarrito = $this->model_cotizaciones->get_all_productos_by_id($id_producto);
           //   $listaCarrito = $this->model_cotizaciones->get_all_servicios_by_id($id_producto);


              $nuevoProducto=array();
              $subtotal=0;$iva=0;$total=0;
            
                         
                         if(isset($_SESSION['carrito'.$_SESSION['id_usuario8291']])){
                          $contador=$_SESSION['contador']+1;

                          if($tipo=="producto"){

                          foreach ($listaCarrito as $items) {
                          
                          $nuevoProducto['id'] = $contador;
                          $nuevoProducto['idproducto'] = $items->id;
                          $nuevoProducto['producto'] = $items->producto;
                          $nuevoProducto['descripcion'] = $items->descripcion;
                          $nuevoProducto['unitario'] = $items->costo;
                          $nuevoProducto['cantidad'] = 1;
                          $nuevoProducto['unidad'] = $items->medida;
                          $nuevoProducto['subtotal'] = $items->costo;

                         }

                        }
                         
                             
                              array_push($_SESSION['carrito'.$_SESSION['id_usuario8291']], $nuevoProducto);
                              $_SESSION['contador']=$contador;
    
                          }
                          else {
                             $_SESSION['carrito'.$_SESSION['id_usuario8291']]=array();
                             $_SESSION['contador']=1;
                             $contador=$_SESSION['contador']; 
                         
                          if($tipo=="producto"){

                          foreach ($listaCarrito as $items) {
                          
                          $nuevoProducto['id'] = $contador;
                          $nuevoProducto['idproducto'] = $items->id;
                          $nuevoProducto['producto'] = $items->producto;
                          $nuevoProducto['descripcion'] = $items->descripcion;
                          $nuevoProducto['unitario'] = $items->costo;
                          $nuevoProducto['cantidad'] = 1;
                          $nuevoProducto['unidad'] = $items->medida;
                          $nuevoProducto['subtotal'] = $items->costo;

                         }

                        }
                         
                             
                         array_push($_SESSION['carrito'.$_SESSION['id_usuario8291']], $nuevoProducto);
                         print_r($_SESSION['carrito'.$_SESSION['id_usuario8291']]);
   
                    }


    }else echo acceso_denegado();  
    }else echo acceso_denegado(); 
 
      
  }

  public function addCarrito_otro_producto()
  {
         if( isset($_SESSION['id_usuario8291']) ){
          $seguridad = new Class_seguridad();
            $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
            if( $tipoacceso > 0 ){
             $nuevoProducto=array();
              

                         if(isset($_SESSION['carrito'.$_SESSION['id_usuario8291']])){

                          $contador=$_SESSION['contador']+1;
                          $nuevoProducto['id'] = $contador;
                          $nuevoProducto['idproducto'] = 0;
                          $nuevoProducto['producto'] = $this->request->getPost('otro_producto_modal');
                          $nuevoProducto['descripcion'] = $this->request->getPost('otro_descripcion_modal');
                          $nuevoProducto['unitario'] = $this->request->getPost('otro_costo_modal');
                          $nuevoProducto['cantidad'] = 1;
                          $nuevoProducto['unidad'] = $this->request->getPost('otro_medida_modal');
                          $nuevoProducto['subtotal'] = $this->request->getPost('otro_costo_modal');   
                          echo "1";   
                          array_push($_SESSION['carrito'.$_SESSION['id_usuario8291']], $nuevoProducto);
                          $_SESSION['contador']=$contador;

    
                          }
                          else {
                          $_SESSION['carrito'.$_SESSION['id_usuario8291']]=array();
                          $_SESSION['contador']=1;
                          $contador=$_SESSION['contador']; 
                          $nuevoProducto['id'] = $contador;
                          $nuevoProducto['idproducto'] = 0;
                          $nuevoProducto['producto'] = $this->request->getPost('otro_producto_modal');
                          $nuevoProducto['descripcion'] = $this->request->getPost('otro_descripcion_modal');
                          $nuevoProducto['unitario'] = $this->request->getPost('otro_costo_modal');
                          $nuevoProducto['cantidad'] = 1;
                          $nuevoProducto['unidad'] = $this->request->getPost('otro_medida_modal');
                          $nuevoProducto['subtotal'] = $this->request->getPost('otro_costo_modal');   
                          echo "1";   
                          array_push($_SESSION['carrito'.$_SESSION['id_usuario8291']], $nuevoProducto);
   
                          }


      }else echo acceso_denegado();  
    }else echo acceso_denegado(); 
 
      
  }



   public function deleteCarrito()
  {
    if( isset($_SESSION['id_usuario8291']) ){
        $seguridad = new Class_seguridad();
        $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
        if( $tipoacceso > 0 ){
             $nuevoProducto=array();
             $id_producto=$this->request->getPost('id_producto');

              $arreglo=$_SESSION['carrito'.$_SESSION['id_usuario8291']];
              for($i=0;$i<count($arreglo);$i++){
              if($arreglo[$i]['id']!=$id_producto){
              $datosNuevos[]=array(
              'id'=>$arreglo[$i]['id'],
              'idproducto'=>$arreglo[$i]['idproducto'],
              'producto'=>$arreglo[$i]['producto'],
              'descripcion'=>$arreglo[$i]['descripcion'],
              'unitario'=>$arreglo[$i]['unitario'],
              'cantidad'=>$arreglo[$i]['cantidad'],
              'unidad'=>$arreglo[$i]['unidad'],
              'subtotal'=>$arreglo[$i]['subtotal'],
              );
            }
          }

            if(isset($datosNuevos)){
            $_SESSION['carrito'.$_SESSION['id_usuario8291']]=$datosNuevos;
            $datosNuevos=$_SESSION['carrito'.$_SESSION['id_usuario8291']];
            }else{ unset($_SESSION['carrito'.$_SESSION['id_usuario8291']]); }




        }else echo acceso_denegado();  
    }else echo acceso_denegado(); 
 
      
  }

   public function updateItemCarrito()
  {
    if( isset($_SESSION['id_usuario8291']) ){
        $seguridad = new Class_seguridad();
        $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
        if( $tipoacceso > 0 ){
             $nuevoProducto=array();
             $id_producto=$this->request->getPost('id_producto');

              $arreglo=$_SESSION['carrito'.$_SESSION['id_usuario8291']];
              for($i=0;$i<count($arreglo);$i++){
              if($arreglo[$i]['id']==$id_producto){
              $return_arr[]=array(
              'id'=>$arreglo[$i]['id'],
              'idproducto'=>$arreglo[$i]['idproducto'],
              'producto'=>$arreglo[$i]['producto'],
              'descripcion'=>$arreglo[$i]['descripcion'],
              'unitario'=>$arreglo[$i]['unitario'],
              'cantidad'=>$arreglo[$i]['cantidad'],
              'unidad'=>$arreglo[$i]['unidad'],
              'subtotal'=>$arreglo[$i]['subtotal'],
              );
            }
          } 

         echo json_encode($return_arr);

        }else echo acceso_denegado();  
    }else echo acceso_denegado(); 
 
      
  }

    public function update_item()
  {
    if( isset($_SESSION['id_usuario8291']) ){
        $seguridad = new Class_seguridad();
        $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
        if( $tipoacceso > 0 ){
          
             $id=$this->request->getPost('id_item');
             $idproducto=$this->request->getPost('id_producto_item');
             $producto=$this->request->getPost('producto_item');
             $descripcion=$this->request->getPost('descripcion_item');
             $unitario=$this->request->getPost('costo_item');
             $cantidad=$this->request->getPost('cantidad_item');
             $unidad=$this->request->getPost('medida_item');
             $subtotal=$this->request->getPost('costo_item');
             
              
              $arreglo=$_SESSION['carrito'.$_SESSION['id_usuario8291']];

              for($i=0;$i<count($arreglo);$i++){
              if($arreglo[$i]['id']==$id){
              $datosNuevos[]=array(
              'id'=>$id,
              'idproducto'=>$idproducto,
              'producto'=>$producto,
              'descripcion'=>$descripcion,
              'unitario'=>$unitario,
              'cantidad'=>$cantidad,
              'unidad'=>$unidad,
              'subtotal'=>$subtotal*$cantidad
              );
            }
            else{

              $datosNuevos[]=array(
              'id'=>$arreglo[$i]['id'],
              'idproducto'=>$arreglo[$i]['idproducto'],
              'producto'=>$arreglo[$i]['producto'],
              'descripcion'=>$arreglo[$i]['descripcion'],
              'unitario'=>$arreglo[$i]['unitario'],
              'cantidad'=>$arreglo[$i]['cantidad'],
              'unidad'=>$arreglo[$i]['unidad'],
              'subtotal'=>$arreglo[$i]['subtotal'],
              );

            }
          }

            if(isset($datosNuevos)){
            $_SESSION['carrito'.$_SESSION['id_usuario8291']]=$datosNuevos;
            $datosNuevos=$_SESSION['carrito'.$_SESSION['id_usuario8291']];
            echo "1";
            }else{ unset($_SESSION['carrito'.$_SESSION['id_usuario8291']]); echo "2";}

            

            

        }else echo acceso_denegado();  
    }else echo acceso_denegado(); 
 
      
  }

  public function updateCarrito(){
  // unset( $_SESSION["carrito".$_SESSION['id_usuario8291']] ); 
  // unset( $_SESSION["contador"] ); 

     $seguridad = new Class_seguridad();
     $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
     $array_carrito=array();  
    if(isset($_SESSION['carrito'.$_SESSION['id_usuario8291']])){


         
            $datos=$_SESSION['carrito'.$_SESSION['id_usuario8291']];
     
            for ($i=0; $i <count($datos) ; $i++) {
            
             $array_item=array(
            "numero"=>$i+1,
            "id"=>$datos[$i]['id'],
            "idproducto"=>$datos[$i]['idproducto'],
            "producto"=>substr($datos[$i]['producto'],0,50),
            "descripcion"=>substr($datos[$i]['descripcion'],0,26)."...",
            "unitario"=>number_format($datos[$i]['unitario'],2),
            "cantidad"=>$datos[$i]['cantidad'],
            "unidad"=>$datos[$i]['unidad'],
            "subtotal"=>number_format($datos[$i]['subtotal'],2),
            "tipoacceso"=>$tipoacceso
          ); 
            array_push($array_carrito, $array_item);


           }

          echo '{"data":'. json_encode($array_carrito).'}';
        

  
      }
      else {
          $_SESSION['carrito'.$_SESSION['id_usuario8291']]=array();

          echo '{"data":'. json_encode($array_carrito).'}';
    } 

  }

  public function updateCarrito_init(){
     unset( $_SESSION["carrito".$_SESSION['id_usuario8291']] ); 
     unset( $_SESSION["contador"] ); 
     $seguridad = new Class_seguridad();
     $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
     $array_carrito=array();  
     echo '{"data":'. json_encode($array_carrito).'}';
  
  }



   public function updatePrecios(){
     $descuento=$this->request->getPost('descuento');
     if($descuento==""){$descuento=0;}else{$descuento=$descuento;}
     $impuesto=$this->request->getPost('impuesto');
     $array_carrito=array(); 
     $subtotal=0;$iva=0;$total=0; $subtotal1=0;
    if(isset($_SESSION['carrito'.$_SESSION['id_usuario8291']])){

          $datos=$_SESSION['carrito'.$_SESSION['id_usuario8291']];
          for ($i=0; $i <count($datos) ; $i++) { $subtotal+=$datos[$i]['subtotal']; }
            
            if($impuesto=="SI"){
            $subtotal1=$subtotal-$descuento;
            $iva=$subtotal1*0.16;
            $total=$subtotal1+$iva;

            
             $return_arr[]=array(
              'subtotal'=>number_format($subtotal,2),
              'iva'=>number_format($iva,2),
              'total'=>number_format($total,2),
              'subtotal2'=>$subtotal,
              'iva2'=>$iva,
              'total2'=>$total
              );
              echo json_encode($return_arr);
           
            }

            else{
            $subtotal1=$subtotal-$descuento;
            ///$subtotal1=$subtotal1/1.16;
            $iva=0;
            $total=$subtotal1+$iva;
             $return_arr[]=array(
              'subtotal'=>number_format($subtotal,2),
              'iva'=>number_format(0,2),
              'total'=>number_format($total,2),
              'subtotal2'=>$subtotal,
              'iva2'=>0,
              'total2'=>$total
              );
            echo json_encode($return_arr);

            }           

      }
      else {
                             
          $return_arr[]=array(
              'subtotal'=>0,
              'iva'=>0,
              'total'=>0,
              'subtotal2'=>0,
              'iva2'=>0,
              'total2'=>0
              );
          echo json_encode($return_arr);
    } 

  }

  public function save_new_producto(){
  
        $data_base = array(
               
             
               'producto' => $this->request->getPost('producto_modal'),
               'descripcion' => $this->request->getPost('descripcion_modal'),
               'costo' => $this->request->getPost('costo_modal'),
               'medida' => $this->request->getPost('medida_modal'),
                'tipo' => $this->request->getPost('tipo_modal')
            ); 
           
              $save = $this->model_cotizaciones->save_new_producto($data_base);
              if($save)echo "1";
              else echo "2";

  }

   public function save_update_cotizacion(){
  

    if($this->request->getPost('id_cot')==""){ ////////si cotizacion es nueva 
  
      $data_base = array(
               'idcliente' => $this->request->getPost('id_cliente'),
               'nombres' => $this->request->getPost('nombres'),
               'domicilio' => $this->request->getPost('domicilio_completo'),
               'telefono' => $this->request->getPost('telefono'),
               'correo' => $this->request->getPost('correo'),
               'fecha_cot' => $this->request->getPost('fecha_cot'),
               'fecha_ven' => $this->request->getPost('fecha_ven'),
               'impuesto' => $this->request->getPost('impuesto'), 
               'subtotal' => $this->request->getPost('subtotal_carrito'),
               'descuento' => $this->request->getPost('descuento_carrito'),
               'total' => $this->request->getPost('total_carrito'),
               'iva' => $this->request->getPost('iva_carrito'),
               'estado' => 0,
               'status' => 0,
               'notas' => $this->request->getPost('notas'),
               'sucursal' => $this->request->getPost('sucursal')
               
            ); 

             $save = $this->model_cotizaciones->save_new_cotizacion($data_base);
             $row=$this->model_cotizaciones->get_ultimo_id(); 
             $ultimo_id_cotizacion=$row->ultimo;
            
            if(isset($_SESSION['carrito'.$_SESSION['id_usuario8291']])){

          

            $carrito=$_SESSION['carrito'.$_SESSION['id_usuario8291']];

            }
            else{ 
              $carrito=array();
            }

             
             $save_items=$this->model_cotizaciones->save_items($carrito,$ultimo_id_cotizacion);
             //////////////////////////////////// Actualiza correo de usuario si no tiene correo actual
             $row_cot = $this->model_cotizaciones->getAll_cliente_cot($this->request->getPost('id_cliente'));
             $correo_cliente="";
             if($row_cot){$correo_cliente=$row_cot->correo;}
            
             if($this->request->getPost('id_cliente')>0 && $correo_cliente==""){
               $update_correo_cliente=$this->model_cotizaciones->update_correo_cliente($this->request->getPost('id_cliente'),$this->request->getPost('correo'));

             }

             ///////////////////////////////////
              if($save)echo "1";
              else echo "2";
              unset($_SESSION["carrito".$_SESSION['id_usuario8291']]); 
              
              } ///////////////fin si nueva cotizacion

              else {
                
                    
                $data_base = array(
               'idcliente' => $this->request->getPost('id_cliente'),
               'nombres' => $this->request->getPost('nombres'),
               'domicilio' => $this->request->getPost('domicilio_completo'),
               'telefono' => $this->request->getPost('telefono'),
               'correo' => $this->request->getPost('correo'),
               'fecha_cot' => $this->request->getPost('fecha_cot'),
               'fecha_ven' => $this->request->getPost('fecha_ven'),
               'impuesto' => $this->request->getPost('impuesto'), 
               'subtotal' => $this->request->getPost('subtotal_carrito'),
               'descuento' => $this->request->getPost('descuento_carrito'),
               'total' => $this->request->getPost('total_carrito'),
               'iva' => $this->request->getPost('iva_carrito'),
               'notas' => $this->request->getPost('notas'),
               'sucursal' => $this->request->getPost('sucursal')
            
            ); 
             

             $update = $this->model_cotizaciones->update_cotizacion($data_base,$this->request->getPost("id_cot"));
             $carrito=$_SESSION['carrito'.$_SESSION['id_usuario8291']];
             $delete_items=$this->model_cotizaciones->delete_cot_items($this->request->getPost("id_cot"));  
             $save_items=$this->model_cotizaciones->save_items($carrito,$this->request->getPost("id_cot"));
              if($update && $delete_items && $save_items)echo "1";
              else echo "2";
              unset($_SESSION["carrito".$_SESSION['id_usuario8291']]); 

            }   

  }

    public function editCotizacion()
  {
    if( isset($_SESSION['id_usuario8291']) ){
        $seguridad = new Class_seguridad();
        $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
        if( $tipoacceso > 0 ){
             $id_cot=$this->request->getPost('id_cot'); $es_cliente="";
             $cotizacion=$this->model_cotizaciones->get_cotizacion_by_id($id_cot);
              
              foreach ($cotizacion as $items) {
              if($items->idcliente>0) {$es_cliente=1;}else{$es_cliente=0;}
              $return_arr[]=array(
              'id'=>$id_cot,
              'es_cliente'=>$es_cliente,
              'idcliente'=>$items->idcliente,
              'nombres'=>$items->nombres,
              'domicilio'=>$items->domicilio,
              'telefono'=>$items->telefono,
              'correo'=>$items->correo,
              'fecha_cot'=>$items->fecha_cot,
              'fecha_ven'=>$items->fecha_ven,
              'subtotal'=>$items->subtotal,
              'descuento'=>$items->descuento,
              'total'=>$items->total,
              'iva'=>$items->iva,
              'impuesto'=>$items->impuesto,
              'subtotal_view'=>"$ ".number_format($items->subtotal,2),
              'total_view'=>"$ ".number_format($items->total,2),
              'iva_view'=>"$ ".number_format($items->iva,2),
              'notas'=>$items->notas,
              'sucursal'=>$items->sucursal
              );
            
          } 
        
         echo json_encode($return_arr);
          $this->editCarrito($id_cot);
  //     

        }else echo acceso_denegado();  
    }else echo acceso_denegado(); 
 
      
  }

     public function editCarrito($id_cot){

     unset($_SESSION['carrito'.$_SESSION['id_usuario8291']]);
     unset($_SESSION['contador']);
     $nuevoProducto=array();
     $array_item=array();
     
     $items_cot=$this->model_cotizaciones->getItemsCot($id_cot);
     $i=0;
     if($items_cot){
      foreach ($items_cot as $items) {
                          $array_item['id'] = $i+1;
                          $array_item['idproducto'] = $items->idproducto;
                          $array_item['producto'] = $items->producto;
                          $array_item['descripcion'] = urldecode($items->descripcion);
                          $array_item['unitario'] = $items->subtotal/$items->cantidad;
                          $array_item['cantidad'] = $items->cantidad;
                          $array_item['unidad'] = $items->unidad;
                          $array_item['subtotal'] = $items->subtotal; 

            array_push($nuevoProducto, $array_item);
            $i++;
        
       }
       
     }

    $_SESSION['carrito'.$_SESSION['id_usuario8291']]=$nuevoProducto;
   // print_r($nuevoProducto);
    $_SESSION['contador']=$i;

   
                   
  }

   public function deleteCot(){
   if( isset($_SESSION['id_usuario8291']) ){
         $seguridad = new Class_seguridad();
         $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
      if( $tipoacceso > 0 ){
        $id_cot=$this->request->getPost('id');      
       $delete = $this->model_cotizaciones->delete_cot($id_cot);
       $delete_items = $this->model_cotizaciones->delete_cot_items($id_cot);
       if($delete && $delete_items){echo 1;}else{echo 2;}            
        //echo $id_cliente;
      }else echo acceso_denegado();  
    }
    else (new Class_seguridad())->login_back();  
  }

     public function acepCot()
  {
    if( isset($_SESSION['id_usuario8291']) ){
        $seguridad = new Class_seguridad();
        $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
        if( $tipoacceso > 0 ){
             $id_cot=$this->request->getPost('id'); $idliente="";
             $cotizacion=$this->model_cotizaciones->get_cotizacion_by_id($id_cot);

              $ultimo_numero_legal=$this->model_parametros_sistema->get_num_legal();
              $num_legal=$ultimo_numero_legal->value;
              $impuesto_item=0;

              foreach ($cotizacion as $items) {
              // TODO F4: R3 — cliente fijo 328 cuando la cotización no tiene cliente.
              if($items->idcliente>0) {$idcliente=$items->idcliente;}else{$idcliente=328;}
              // TODO F4: R3 — IVA fijo de 16.
              if($items->impuesto=="SI") {$impuesto_item=16;}else{$impuesto_item=0;}
              $array=array(
              'legal'=>$num_legal,
              'idcliente'=>$idcliente,
              'emitido'=>$items->fecha_cot,
              'vencimiento'=>$items->fecha_ven,
              'pago'=>"0000-00-00",
              'total'=>$items->total,
              'forma'=>"-------",
              'estado'=>"No pagado",
              'tipo'=>"1",
              'cobrado'=>"0.00",
              'iva_igv'=>$items->iva,
              'sub_total'=>$items->subtotal,
              'impuesto'=>$items->impuesto
              );
            
          } 
         
          $insert_factura=$this->model_cotizaciones->insert_factura($array);
          if($insert_factura){
            $update_num_legal=$this->model_cotizaciones->update_numero_legal(($num_legal+1));
            $row=$this->model_cotizaciones->get_ultima_factura(); 
            $id_factura=$row->ultimo;

            $update_cotizacion=$this->model_cotizaciones->update_cotizacion_parametros($id_cot,$id_factura);
            $items_cot = $this->model_cotizaciones->get_cot_items($id_cot);
            foreach ($items_cot as $items) {
              $arrayName = array('idfactura' => $id_factura,
                                 'descripcion' => $items->producto,
                                 'cantidad' =>$items->subtotal,
                                 'idalmacen'=>0,
                                 'unidades'=>$items->cantidad,
                                 'impuesto'=>$impuesto_item,
                                 'block'=>0,
                                 'impuesto911'=>0
                                 );
             $insert_items_factura=$this->model_cotizaciones->save_items_factura($arrayName);

            }
             echo 1;

          }
          else echo 2;
        

        }else echo acceso_denegado();  
    }else echo acceso_denegado(); 
 
      
  }

   public function pdf($id_cotizacion){
   if( isset($_SESSION['id_usuario8291']) ){
         $seguridad = new Class_seguridad();
         $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
         $permiso_sucursal = new Class_permiso_sucursal();
         $where_permiso_sucursal = $permiso_sucursal->get_permiso_sucursal_cotizaciones($_SESSION['sucursales']); 
      if( $tipoacceso > 0 ){

        $cot_data = $this->model_cotizaciones->get_cotizaciones_data($id_cotizacion,$where_permiso_sucursal);
        if($cot_data){
          // Plantillas editables: Ajustes > Editor de plantillas (cotizacion, cotizacion_bco, cotizacion_pie)
          $mpdf = CotizacionPdf::crear($cot_data[0], $this->model_cotizaciones->get_cot_items($id_cotizacion) ?: []);
          return $this->response
            ->setContentType("application/pdf")
            ->setHeader("Content-Disposition", "inline; filename=\"cotizacion_" . $cot_data[0]->id . ".pdf\"")
            ->setBody($mpdf->Output("", "S"));

      } //fin if data
      else echo "NO TIENES PERMISO PARA VISUALIZAR ESTA COTIZACION EN PDF";

        
        

      }else echo acceso_denegado();  
    }
    else echo view('seguridad/login');  
  }


   public function show($file)
    {

          if(is_dir("./files/pdfs/")){
            $path = "./files/pdfs/".$file;
                if(file_exists("./files/pdfs/".$file)){
      
                 header("Content-Length: " . filesize ( $path ) );
                 header("Content-type: application/pdf"); 
                 header("Content-disposition: inline; filename=".basename($path)); 
                 header('Expires: 0'); 
                 header('Cache-Control: must-revalidate, post-check=0, pre-check=0'); 
                 ob_clean(); 
                 flush(); 
                 readfile($path); 
              }
           }
        
    }

    public function resendmail(){
   if( isset($_SESSION['id_usuario8291']) ){
         $seguridad = new Class_seguridad();
         $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LISTA_COTIZACIONES'));
      if( $tipoacceso > 0 ){
         $id_cotizacion=$this->request->getPost('id'); 
         $where_permiso_sucursal = (new Class_permiso_sucursal())->get_permiso_sucursal_cotizaciones($_SESSION["sucursales"]);
         $cot_data = $this->model_cotizaciones->get_cotizaciones_data($id_cotizacion, $where_permiso_sucursal);
        if(!$cot_data){ echo "2"; return; }
        $mpdf = CotizacionPdf::crear($cot_data[0], $this->model_cotizaciones->get_cot_items($id_cotizacion) ?: []);
        if (! is_dir(FCPATH . "files/cotizaciones")) {
          mkdir(FCPATH . "files/cotizaciones", 0755, true);
        }
        // TODO F4: R3 — PDF temporal con nombre fijo (dos envíos simultáneos se pisan).
        $mpdf->Output(FCPATH . "files/cotizaciones/cotizacion.pdf","F");
        $this->send_cotizacion_to_mail($id_cotizacion);
        

      }else echo acceso_denegado();  
    }
    else (new Class_seguridad())->login_back();  
  }

     protected function send_cotizacion_to_mail($id_cotizacion)
    {
       
        // Antes llamaba a un modelo inexistente ($this->model_formatos->get_data_formato(20)) y fallaba siempre.
        $where_permiso_sucursal = (new Class_permiso_sucursal())->get_permiso_sucursal_cotizaciones($_SESSION["sucursales"]);
        $cot = $this->model_cotizaciones->get_cotizaciones_data($id_cotizacion, $where_permiso_sucursal)[0];
        $items = $this->model_cotizaciones->get_cot_items($id_cotizacion) ?: [];
        $correo = $cot->correo;
        $plantilla = CotizacionPdf::plantilla("cotizacion_mail", (int) $cot->sucursal);
        $asunto = CotizacionPdf::rellenarTexto($plantilla && $plantilla->asuntofactura != "" ? $plantilla->asuntofactura : "Cotizacion: {folio}", $cot, $items);
        $html = CotizacionPdf::correo($cot, $items);

        // Email de CI4 (antes API de CI3: $this->load->library('email'), que no existe en CI4)
        $integraciones = config('Integraciones');
        $email = \Config\Services::email();
        $email->initialize([
          'protocol'   => 'smtp',
          'SMTPHost'   => $integraciones->smtpHost,
          'SMTPUser'   => $integraciones->smtpUser,
          'SMTPPass'   => $integraciones->smtpPass,
          'SMTPPort'   => (int) $integraciones->smtpPort,
          'SMTPCrypto' => 'tls',
          'mailType'   => 'html',
          'charset'    => 'utf-8',
          'wordWrap'   => true,
          'validate'   => true,
        ]);
        $email->setFrom($integraciones->smtpUser, $integraciones->smtpFromName);
        $email->setTo($correo);
        $email->setSubject(html_entity_decode(strip_tags($asunto)));
        $email->setMessage($html);
        $email->attach(FCPATH . 'files/cotizaciones/cotizacion.pdf');

        // Antes se devolvía print_debugger() al navegador (detalles del SMTP)
        if ($email->send(false)) {
          echo "1";
        } else {
          log_message('error', 'Envío de cotización ' . $id_cotizacion . ' fallido: ' . $email->printDebugger(['headers']));
          echo "2";
        }


    }















  


















}

