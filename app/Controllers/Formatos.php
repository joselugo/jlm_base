<?php namespace App\Controllers;
use App\Libraries\Class_seguridad;
use App\Libraries\Class_cantidad_en_letras;
use App\Models\Model_clientes;
use App\Models\Model_selectores;
use App\Models\Model_formatos;
use App\Models\Model_sucursal;
use App\Models\Model_log;
class Formatos extends BaseController {
  var $model_formatos;
  var $model_sucursal;
	public function __construct(){
    $this->model_formatos=new Model_formatos();
    $this->model_sucursal = new Model_sucursal();
		session();
	}

	public function index()
	{		
	

            if( isset($_SESSION['id_usuario8291']) ){
               $seguridad = new Class_seguridad();
               $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('FORMATOS'));
            if( $tipoacceso >= 2 ){
                    //   $data['usuario'] = $_SESSION["nombre"];
                 //session_destroy();
                       $data['fecha_hoy']=date("Y-m-d");
                       $data['tipoacceso']=$tipoacceso;               
                       echo view('formatos/index', $data);
            }
        else echo "<script>alerta(\"warning\",\"No cuentas con los permisos necesarios, contacta con tu administrador.\")</script>";
        }
        else $this->seguridad->login_back();
	}

	public function viewformato(){

     if( isset($_SESSION['id_usuario8291']) ){
            $seguridad = new Class_seguridad();
            $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('FORMATOS'));
         if($tipoacceso){ 
         	$nombre_formato="";$html="";
        $mpdf = new \Mpdf\Mpdf(['orientation' => 'P']);        
        

         $formato = $this->request->getGet('formato');
         $id_cliente = $this->request->getGet('id_cliente');
         $cliente = $this->request->getGet('cliente');
         $folio = $this->request->getGet('folio');
         $fecha = $this->request->getGet('fecha');
         $rfc = $this->request->getGet('rfc');
         $new_contrato_select = $this->request->getGet('new_contrato_select');
         $mes = $this->mes(date("m"));
         $data['mes']=$mes;
         $data['id_cliente']=$id_cliente;
         $data['cliente']=$cliente;
         $data['folio']=$folio;
      

         switch ($formato) {
            // F2-0a2: se retiraron los formatos ISP (1-5, 7, 11) y de cámaras (6, 9, 10). Solo queda la Carta de adeudo.
            case '8':
                 $en_letras=new Class_cantidad_en_letras(); 
                 $row_facturas=$this->model_formatos->get_facturas_by_cliente($id_cliente);
                 $facturas=$this->model_formatos->get_facturas_by_cliente2($id_cliente);
                 
                 $data['total']=$row_facturas->total;
                 $data['facturas']=$facturas;
                 $data['en_letras']=$en_letras->ValorEnLetras($row_facturas->total, "Pesos"); 
                 $html=view('formatos/carta_adeudo',$data);
   
                 
                break;   

                		
         	
         	default:
         		# code...
         		break;
         }

       
        
        //si el pdf se guarda correctamente lo mostramos en pantalla
             
                 $mpdf->WriteHTML($html);
                 $mpdf->Output("./files/pdfs/".$nombre_formato.".pdf","F"); // opens in browser
                 $this->show($nombre_formato.".pdf");



          }else echo "ACCESO DENEGADO." ;
        }else echo "ACCESO DENEGADO.";  
        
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






      private function createFolder()
    {
        if(!is_dir("./files"))
        {
            mkdir("./files", 0777);
            mkdir("./files/pdfs", 0777);
        }
    }


public function mes($mes)
{
	switch ($mes) {
		case "01":
			return "Enero";
			break;
		case "02":
			return "Febrero";
			break;
		case "03":
			return "Marzo";
			break;
		case "04":
			return "Abril";
			break;
		case "05":
			return "Mayo";
			break;
		case "06":
			return "Junio";
			break;
		case "07":
			return "Julio";
			break;	
		case "08":
			return "Agosto";
			break;	
		case "09":
			return "Septiembre";
			break;	
		case "10":
			return "Octubre";
			break;	
		case "11":
			return "Noviembre";
			break;
		case "12":
			return "Diciembre";
			break;													
		
		default:
			# code...
			break;
	}
}


}