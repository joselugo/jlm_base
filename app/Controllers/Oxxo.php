<?php

namespace App\Controllers;
require_once './app/Libraries/conekta-php-master/lib/Conekta.php';

use SMSGatewayMe\Client\ApiClient;
use SMSGatewayMe\Client\Configuration;
use SMSGatewayMe\Client\Api\MessageApi;
use SMSGatewayMe\Client\Model\SendMessageRequest;
use SMSGatewayMe\Client\Api\CallbackApi;
use SMSGatewayMe\Client\Model\CreateCallbackRequest;


use App\Libraries\Class_seguridad;
use App\Libraries\Class_permiso_sucursal;
use App\Models\Model_oxxo;
use App\Models\Model_selectores;
use App\Models\Model_configuracion;
use App\Models\Model_log;
use App\Models\Model_finanzas;
use App\Models\Model_clientes;


class Oxxo extends BaseController
{
  var $model_oxxo;
  var $model_selectores;
  var $model_configuracion;
  var $model_log;
  var $permiso_sucursal;
  var $seguridad;
  var $finanzas;
  var $model_clientes;
  var $api_key_conekta;

  public function __construct()
  {
    $this->model_oxxo = new Model_oxxo();
    $this->model_clientes = new Model_clientes();
    $this->model_selectores = new Model_selectores();
    $this->model_configuracion = new Model_configuracion();
    $this->model_log = new Model_log();
    $this->permiso_sucursal = new Class_permiso_sucursal();
    $this->seguridad = new Class_seguridad();
    $this->finanzas = new Model_finanzas();
    $this->api_key_conekta = config('Integraciones')->conektaPrivateKey;
    date_default_timezone_set('America/Mexico_City');
    session();
  }


    public function generate_reference()
  {   

      $idfactura=$this->request->getGet('fc');
      $all_items = $this->finanzas->consulta_factura_user($idfactura);
      if($all_items[0]->oxxo_referencia=="" && $all_items[0]->oxxo_id==""){

         $productos = $this->finanzas->get_items_factura($idfactura);
      \Conekta\Conekta::setApiKey($this->api_key_conekta);
      \Conekta\Conekta::setApiVersion("2.0.0");
         $total = str_replace ( ".", '', $all_items[0]->total);
         $data = array();
         foreach ($productos as $item) {
           $subtotal = str_replace ( ".", '', $item->cantidad);
           $unidades = str_replace ( ".", '', $item->unidades);
            array_push($data, [
                'name'        => $item->descripcion,
                'unit_price'  => (int)$subtotal,
                'quantity'    => (int)$unidades
            ]);
        }

         
      $valid_order =
    [
        'line_items'=> $data,
        'currency' => 'mxn',
        'metadata' => ['test' => 'extra info'],
        'charges'  => [
            [
                'payment_method' => [
                    'type'       => 'oxxo_cash',
                    'expires_at' => strtotime(date("Y-m-d H:i:s")) + "5255998"
                ],
                'amount' => (int)$total,
            ]
        ],
        'currency' => 'mxn',
        'customer_info' => [
            'name'  => $all_items[0]->nombre,
            'phone' => '9991898989',
            'email' => 'jmlopez017@gmail.com',
        ]
    ];

 

try {
  

  $order = \Conekta\Order::create($valid_order);
  $result=json_decode($order);
  $id_order=$result->id;
  $tipo_pago= $result->charges[0]->payment_method->service_name;
  $referencia= $result->charges[0]->payment_method->reference;
  $barcode= $result->charges[0]->payment_method->barcode_url;  
  $save=$this->model_oxxo->update_reference($idfactura,$id_order,$referencia,$barcode);

  $this->pdf_reference($idfactura);

   
  
} catch (\Conekta\ProcessingError $e){
   echo $e->getMessage();
} catch (\Conekta\ParameterValidationError $e){
  echo $e->getMessage();
}

      } ///fin if referencia e id oxxo no es nulo
      else{
         $this->pdf_reference($idfactura);
      }
}

 public function pdf_reference($idfactura)
  {
    
        $all_items = $this->finanzas->consulta_factura_user($idfactura);
        $nombre_formato = "referencia_oxxo";
        $oxxo_referencia="";
        $arr1 = str_split($all_items[0]->oxxo_referencia);
        for ($i=0; $i < count($arr1); $i++) {
           
           if($i==3 || $i==7 || $i==11 || $i==15 ){
             $oxxo_referencia.=$arr1[$i]."-";
           }
           else{
            $oxxo_referencia.=$arr1[$i];
           } 
           
        }
        $data["idfactura"]=$idfactura;
        $data["oxxo_referencia"]=$oxxo_referencia;
        $data["total"]=number_format($all_items[0]->total,2);
        $data["cliente"]=$all_items[0]->nombre;


         $config = [

        'format' => "a4"
        ];
        $mpdf = new \Mpdf\Mpdf($config);
        //echo view('clientes/lista_clientes/taps/sub_taps/utils/oxxo_pay', $data);
        $mpdf->WriteHTML(view('clientes/lista_clientes/taps/sub_taps/utils/oxxo_pay', $data));
        $mpdf->Output("./files/pdfs/" . $nombre_formato . ".pdf", "F"); // opens in browser
        $this->show($nombre_formato . ".pdf");
      
    
  }



  public function show($file)
  {

    if (is_dir("./files/pdfs/")) {
      $path = "./files/pdfs/" . $file;
      if (file_exists("./files/pdfs/" . $file)) {

        header("Content-Length: " . filesize($path));
        header("Content-type: application/pdf");
        header("Content-disposition: inline; filename=" . basename($path));
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        ob_clean();
        flush();
        readfile($path);
      }
    }
  }

   public function listenerAction() {
   
        $body = file_get_contents('php://input');
        if($body){
           
              $event = json_decode($body);
              $charge = $event->data->object;
    // $save=$this->model_oxxo->update_webhook($event->id);
   // $charge_id = $charge->metadata->checkout_id;
              echo $charge->payment_status;
             echo $event->type;

          if($event->type=="order.paid"){
    	sleep(3);
    	$this->get_orden($charge->id."");
    	//$save=$this->model_oxxo->update_webhook($charge->id."");
            }
       }
    
  }

  public function get_orden($id_order){

    \Conekta\Conekta::setApiKey($this->api_key_conekta);
    \Conekta\Conekta::setApiVersion("2.0.0");
  	$order = \Conekta\Order::find($id_order);
    $order->capture();
    $result=json_decode($order);
    $status= $result->charges[0]->status;

   // print_r($result);

    if($status=="paid"){
     $paid_at= $result->charges[0]->paid_at;
     $paid_at=date("Y-m-d H:i:s", $paid_at);
     $amount= $result->charges[0]->amount;
     $comision= $result->charges[0]->fee;
    
     
     $row=$this->model_oxxo->get_factura_idorder($id_order);
     if($row){
       $idfactura=$row->id;
       $idcliente=$row->idcliente;
       $tipo=$row->tipo;
       $amount=substr_replace($amount, '.', -2,0);
       $comision=substr_replace($comision, '.', -2,0);
       $arrayName = array('pago' =>$paid_at ,"forma"=>"Oxxo Pay","estado"=>"pagado","cobrado"=>$amount);
       $update=$this->model_oxxo->update_factura($idfactura,$arrayName);
       if($update){
       	  $comision=
       	  $arrayName = array("nfactura"=>$idfactura,'idcliente' =>$idcliente,'fecha_pago' =>$paid_at ,"operador"=>0,
       	  	                 "meses"=>1,"forma_pago"=>"Oxxo Pay","cobrado"=>$amount,"comision"=>$comision,"descripcion_pago"=>"Efectivo Oxxo");
       	 $insert=$this->model_oxxo->insert_operacion($arrayName);
       	 if($insert){
       	 	$insert_log = $this->model_log->insert_log($idcliente, "facturas", "Pago registrado por Oxxo Pay", 0);
       	 	 $nuevo_saldo=0;
       	 	 if($row->total>$amount){
               $nuevo_saldo = $row->total - $amount;
               if ($nuevo_saldo != 0) {
               $data_saldo = [
              'iduser' => $idcliente,
              'idorigen'  => $idfactura,
              'estado'  => 'no cobrado',
              'monto'  => $nuevo_saldo,
              'fecha'  => date("Y-m-d"),
              'descripcion'  => 'Saldo generado Automático'
             ];
            $result_saldo = $this->model_oxxo->insert_nuevo_saldo($data_saldo);
          }
       	 	  }
       	 	
           
              if ($tipo == 2) {

              // F2-0a2: se retiró la reactivación del servicio en MikroTik al pagar (ISP).
                

              }
              
            
       	 }
       }

      }
    }
    
   // $save=$this->model_oxxo->update_webhook($status);

  }

  protected function prueba()
  {
      \Conekta\Conekta::setApiKey($this->api_key_conekta);
      \Conekta\Conekta::setApiVersion("2.0.0");

  
      $valid_order =
    [
        'line_items'=> [
            [
                'name'        => 'Internet 10 megas',
                'description' => 'Siempre Netium.',
                'unit_price'  => 30000,
                'quantity'    => 1,
                'sku'         => '108883',
                'category'    => 'Internet',
                'tags'        => ['telecom', 'internet']
            ],
              [
                'name'        => 'Reconexion',
                'description' => 'Reconexion por corte',
                'unit_price'  => 3000,
                'quantity'    => 1,
                'sku'         => '1983773',
                'category'    => 'Internet',
                'tags'        => ['telecom', 'internet']
            ]
        ],
        'currency' => 'mxn',
        'metadata' => ['test' => 'extra info'],
        'charges'  => [
            [
                'payment_method' => [
                    'type'       => 'oxxo_cash',
                    'expires_at' => strtotime(date("Y-m-d H:i:s")) + "360000"
                ],
                'amount' => 33000,
            ]
        ],
        'currency' => 'mxn',
        'customer_info' => [
            'name'  => 'Juan Lopez',
            'phone' => '9991160800',
            'email' => 'jmlopez016@gmail.com',
        ]
    ];

try {
  $order = \Conekta\Order::create($valid_order);
  print_r($order);
} catch (\Conekta\ProcessingError $e){
  echo $e->getMessage();
} catch (\Conekta\ParameterValidationError $e){
  echo $e->getMessage();
} 

}

 protected function oxxorecurrente()
  {
      \Conekta\Conekta::setApiKey($this->api_key_conekta);
      \Conekta\Conekta::setApiVersion("2.0.0");

      
try{
    $customer = \Conekta\Customer::create(
      array(
          'name'  => "fulanito",
          'email' => "fulanito@test.com",
          'phone' => "+5218181818181",
          'payment_sources' => array(
                array(
                'type' => "oxxo_recurrent"
                )
            )
      )
    );
    var_dump(json_encode($customer));
  } catch (\Conekta\ProcessingError $error){
    echo $error->getMessage();
  } catch (\Conekta\ParameterValidationError $error){
    echo $error->getMessage();
  } catch (\Conekta\Handler $error){
    echo $error->getMessage();
  }
  
     
}

 protected function update()
  {
      \Conekta\Conekta::setApiKey($this->api_key_conekta);
      \Conekta\Conekta::setApiVersion("2.0.0");

$order = \Conekta\Order::find("ord_2qV5ZnFEGevKwEpjp");
try {
	$order->update([
    'customer_info'=> [
    "name" => "Juan Lopez"
  ]
]);
	
} catch (\Conekta\ProcessingError $error){
    echo $error->getMessage();
  } catch (\Conekta\ParameterValidationError $error){
    echo $error->getMessage();
  } catch (\Conekta\Handler $error){
    echo $error->getMessage();
  }

     
}




}








/* $api_instance = new CallbackApi();
$callback = new CreateCallbackRequest(); // \SMSGatewayMe\Client\Model\CreateCallbackRequest | callback to create

try {
  $result = $api_instance->createCallback($callback);
  print_r($result);
} catch (\Throwable $e) {
  echo 'Exception when calling CallbackApi->createCallback: ',
    $e->getMessage(),
    "\n";
}
 */