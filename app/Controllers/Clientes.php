<?php

namespace App\Controllers;

require 'vendor/autoload.php';

use App\Libraries\Class_seguridad;
use App\Libraries\Class_permiso_sucursal;
use App\Models\Model_clientes;
use App\Models\Model_selectores;
use App\Models\Model_log;
use App\Models\Model_finanzas;
use App\Models\Model_sms;
use App\Entities\Cliente;
use App\Models\ClienteModel;
use SMSGatewayMe\Client\ApiClient;
use SMSGatewayMe\Client\Configuration;
use SMSGatewayMe\Client\Api\MessageApi;
use SMSGatewayMe\Client\Model\SendMessageRequest;

class Clientes extends BaseController
{
  var $model_clientes;
  var $model_selectores;
  var $model_log;
  var $permiso_sucursal;
  var $seguridad;
  var $model_sms;
  public function __construct()
  {
    $this->model_sms = new Model_sms();

    $this->model_clientes = new Model_clientes();
    $this->model_selectores = new Model_selectores();
    $this->model_log = new Model_log();
    $this->permiso_sucursal = new Class_permiso_sucursal();
    $this->seguridad = new Class_seguridad();
    $this->finanzas = new Model_finanzas();
    date_default_timezone_set('America/Mexico_City');
    session();
  }



  public function index()
  {
    if (isset($_SESSION['id_usuario8291'])) {

      $tipoacceso = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('LISTA_CLIENTES'));
      if ($tipoacceso > 0) {
        $where_permiso_sucursal_select = $this->permiso_sucursal->get_permiso_sucursal_select($_SESSION['sucursales']);
        $data['sucursales'] = $this->model_selectores->get_all_sucursales_by_user($where_permiso_sucursal_select);
        $data['tipoacceso'] = $tipoacceso;
        echo view('clientes/lista_clientes/index', $data);
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }


  /**
   * Buscador global de clientes (cabecera, Cotizaciones, Calendario, Formatos).
   * F2-0a4: reescrito. Antes armaba el WHERE concatenando el término (inyección SQL), calculaba el
   * permiso sin verificarlo y unía tablas ISP con un GROUP BY que falla en MySQL 8. Ahora: exige
   * LISTA_CLIENTES, busca por nombre, móvil o correo con parámetros, filtra por sucursal y no depende
   * de que el cliente tenga servicio. Las claves de salida se conservan ("nodo" va vacío).
   */
  public function searchcliente()
  {
    if (!isset($_SESSION['id_usuario8291'])) {
      $this->seguridad->login_back();
      return;
    }
    $tipoacceso = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('LISTA_CLIENTES'));
    if ($tipoacceso <= 0) {
      echo acceso_denegado();
      return;
    }

    $termino = mb_substr(trim((string) $this->request->getGet('term')), 0, 100);
    $resultado = [];
    if ($termino !== '') {
      foreach ($this->model_clientes->get_all_search($termino) as $c) {
        $nombre = esc($c->nombre);
        $resultado[] = [
          "value" => $c->nombre,
          "socio" => '<a class="widget-list-item ui-menu-item-wrapper">
            <div class="widget-list-media icon">' . self::avatar_iniciales($c->id, $c->nombre, '50%') . '</div>
            <div class="widget-list-content">
            <h4 class="widget-list-title">' . $nombre . '</h4>
            <small>' . esc($c->movil ?? '') . '</small>
            </div>
            </a>',
          "id" => $c->id,
          "nombre" => $c->nombre,
          "movil" => $c->movil,
          "correo" => $c->correo,
          "direccion" => $c->direccion_principal,
          "nodo" => "",
          "avatar" => self::color_avatar($c->id),
          "token" => $_SESSION['token8291']
        ];
      }
    }
    echo json_encode($resultado);
  }

  /**
   * F2-0a4 (D4): el avatar del cliente vivía en tblavisouser (tabla ISP, se elimina en a5). Ahora es
   * siempre de iniciales, con un color determinista por id.
   */
  private static function color_avatar($id): string
  {
    // usuarios2.id es ZEROFILL ("000003"): se normaliza a entero para que el color no dependa del relleno.
    return '#' . strtoupper(substr(md5((string) (int) $id), 0, 6));
  }

  private static function avatar_iniciales($id, $nombre, string $radio = '100%', ?int $tam = null): string
  {
    $dim = $tam ? ' width="' . $tam . '" height="' . $tam . '"' : '';
    return '<img data-name="' . esc((string) $nombre, 'attr') . '" data-color="' . self::color_avatar($id) . '" style="border-radius: ' . $radio . '"' . $dim . '>';
  }

  public function get_clientes_json()
  {

    if (isset($_SESSION['id_usuario8291'])) {
      $tipoacceso = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('LISTA_CLIENTES'));
      if ($tipoacceso > 0) {



        $tipo = (string) $this->request->getGet('tipo');
        $permiso_sucursal = $this->permiso_sucursal->get_permiso_sucursal($_SESSION['sucursales']);
        $clientes = (new ClienteModel())->listado($tipo === "TODOS" ? null : $tipo);

        // DataTables pinta estos valores como HTML: se escapan (antes iban tal cual)
        $filas = [];
        foreach ($clientes as $c) {
          $id = esc($c->id, 'url');
          $nombre = esc($c->nombre);
          if ($tipo === "TODOS") {
            // Antes no contemplaba "SUSPENDIDO SISTEMA" y heredaba el enlace de la fila anterior
            $nombres = "<a href='#clientes/detalleuser?id=$id'>$nombre<small> <span class=\"badge " . $c->claseEtiqueta() . "\">" . esc($c->estado) . "</span></small></a>";
          } elseif ($c->estado === Cliente::RETIRADO) {
            $nombres = "<a href='#clientes/detalleuser?id=$id&estado=RETIRADO'>$nombre</a>";
          } else {
            $nombres = "<a href='#clientes/detalleuser?id=$id'>$nombre</a>";
          }
          $color = $c->colorSeguro();

          $filas[] = [
            "id" => $c->id,
            "nombres" => $nombres,
            "nombre" => base64_encode($c->nombre),
            "domicilio_completo" => esc($c->direccion),
            "movil" => esc($c->movil),
            "correo" => esc($c->correo),
            "estado" => esc($c->estado),
            "sucursal" => '<span style="color:' . $color . ';border: 1px solid ' . $color . ';padding: 2px 5px;border-radius: 5px;text-transform: uppercase;font-size: 9.5px;font-weight: 700;">' . esc($c->sucursal) . '</span>',
            "tipoacceso" => $tipoacceso
          ];
        }
        echo json_encode(['data' => $filas]);
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }


  public function detalleuser()
  {

    if (isset($_SESSION['id_usuario8291'])) {

      $tipoacceso = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('LISTA_CLIENTES'));
      $tipoaccesodatosprivados = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('DATOS_CLIENTES_PRIVADOS'));


      if ($tipoacceso > 0) {
        $id_cliente = $this->request->getGet('id');
        $estado = $this->request->getGet('estado');
        $where_permiso_sucursal = $this->permiso_sucursal->get_permiso_sucursal($_SESSION['sucursales']);
        if ($estado) {
          $user_data = $this->model_clientes->get_user_data_retirado($id_cliente);
        } else {
          $user_data = $this->model_clientes->get_user_data($id_cliente, $where_permiso_sucursal);
        }

        $user_private = $this->model_clientes->get_user_private($id_cliente);

        if ($user_data) {
          $status_cliente = "";
          $avatar = "";
          if ($user_data->estado == 'ACTIVO') {
            $status_cliente = '<span id="status_detalleuser" class="label label-success">ACTIVO</span> ';
          }
          if ($user_data->estado == 'SUSPENDIDO') {
            $status_cliente = '<span id="status_detalleuser" class="label label-danger">SUSPENDIDO</span> ';
          }
          if ($user_data->estado == 'RETIRADO') {
            $status_cliente = '<span id="status_detalleuser" class="label label-warning">RETIRADO</span> ';
          }
          // F2-0a4: la fecha y los servicios retirados venían de tblavisouser (ISP); ya no se muestran.
          $data['estado'] = $user_data->estado;


          $data['id'] = $id = $user_data->id_user;
        
          $data['nombre'] = $nombres = $user_data->nombre;
          $data['cedula'] = $cedula = $user_data->cedula;
          $data['domicilio_completo'] = $domicilio_completo = $user_data->direccion_principal;
          $data['movil'] = $movil = $user_data->movil;
        
          $data['email'] = $email = $user_data->correo;
          $data['estatus'] = $status_cliente;
          $data['contrasenia_portal'] = $contrasenia_portal = $user_data->codigo;
         
          if ($user_private) {
            if ($tipoaccesodatosprivados > 0) {
              $data['netflix_activo'] = $user_private->Netflix_Activo;
              $data['netflix_datos'] = $user_private->Netflix_Datos;
              $data['camaras'] = $user_private->Camaras;
              $data['cableado'] = $user_private->Cableado;
              $data['wisp'] = $user_private->Wisp;
              $data['factibilidad'] = $user_private->Factibilidad;
              $data['referencia1'] = $user_private->Referencia1;
              $data['referencia2'] = $user_private->Referencia2;
              $data['colonia'] = $user_private->Colonia;
              $data['ejecutivo'] = $user_private->Ejecutivo;
              $data['permisodatos'] = $tipoaccesodatosprivados;
            } else {
              $data['netflix_activo'] = "";
              $data['netflix_datos'] = "";
              $data['camaras'] = "";
              $data['cableado'] = $user_private->Cableado;
              $data['wisp'] = $user_private->Wisp;
              $data['factibilidad'] = $user_private->Factibilidad;
              $data['referencia1'] = $user_private->Referencia1;
              $data['referencia2'] = $user_private->Referencia2;
              $data['colonia'] = $user_private->Colonia;
              $data['ejecutivo'] = $user_private->Ejecutivo;
              $data['permisodatos'] = $tipoaccesodatosprivados;
            }
          } else {
            $data['netflix_activo'] = "";
            $data['netflix_datos'] = "";
            $data['camaras'] = "";
            $data['cableado'] = "";
            $data['wisp'] = "";
            $data['factibilidad'] = "";
            $data['referencia1'] = "";
            $data['referencia2'] = "";
            $data['colonia'] = "";
            $data['ejecutivo'] = "";
            $data['permisodatos'] = "";
          }






          // F2-0a4: avatar de iniciales con color determinista; se quitaron las fechas de facturación,
          // aviso y corte (tblavisouser + crons ISP) y el selector de servicios.
          $data['avatar'] = self::avatar_iniciales($user_data->id_user, $user_data->nombre, '100%', 45);

          $data['usuario'] = $_SESSION["usuario"];

          $data['tipoacceso'] = $tipoacceso;
          // $data['content_sucursal']=$content_sucursal;
          echo view('clientes/lista_clientes/view', $data);
        }  ///fin if user data

        else {
          echo "NO TIENES PERMISOS PARA VISUALIZAR AL SOCIO";
        }
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }


  public function get_documentos_json()
  {

    if (isset($_SESSION['id_usuario8291'])) {
      $tipoacceso = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('LISTA_CLIENTES'));
      $permiso_aprobar_doc = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('APROBAR_DOCUMENTOS'));
      if ($tipoacceso > 0) {

        $id_cliente = $this->request->getGet('id');
        //  $permiso_sindicato=$this->permiso_sindicato->get_permiso_socios($_SESSION['sindicatos']);
        $tipodocumentos = $this->model_clientes->get_tipodocumento($id_cliente);


        $array_cliente = array();
        $estado = "";
        if ($tipodocumentos) {
          foreach ($tipodocumentos as $items) {
            $adjunto = "";
            $fechaalta = "";
            $status = "";
            $tool = "";
            $documentos = $this->model_clientes->get_documentos_by_cliente($id_cliente, $items->id, null);

            foreach ($documentos as $items1) {
              $adjunto = '<a target="_blank" href="clientes/dowload_doc?id=' . $items1->id . '&amp;token=' . $_SESSION['token8291'] . '">' . $items1->adjunto . '</a>';
              $fechaalta = date('d/m/Y - h:i a', strtotime($items1->fechaalta));


              if ($items1->estado == "APROBADO") {
                $status = "<span class='badge badge-success'>" . $items1->estado . "</span>";
              } else if ($items1->estado == "NO VALIDADO") {
                $status = "<span class='badge badge-warning'>" . $items1->estado . "</span>";
              } else {
                $status = "<span class='badge badge-danger'>" . $items1->estado . "</span>";
              }

              if ($tipoacceso == 1) {
                $tool = '';
              }
              if ($tipoacceso == 2) {
                $tool = '<td class=" tool-documentos text-center"></td';
              }
              if ($tipoacceso == 2 && $permiso_aprobar_doc > 0) {
                $tool = '<td class=" tool-documentos text-center">
                  <button onclick="aprobar_doc(\'' . $items1->id . '\',\'' . $_SESSION['token8291'] . '\',\'' . $items->nombre . '\',\'' . $items1->idcliente . '\')" data-toggle="tooltip" title="Aprobar" class="btn btn-default btn-icon btn-sm"><i class="fa fa-check"></i></button></td';
              }
              if ($tipoacceso == 3) {
                $tool = '<td class=" tools-documentos text-center">
            <a data-toggle="tooltip" title="Eliminar" class="btn btn-default btn-icon btn-sm" onclick="delete_doc(\'' . $items1->id . '\',\'' . $_SESSION['token8291'] . '\',\'' . $items->nombre . '\',\'' . $items1->idcliente . '\')"><i class="far fa-trash-alt" aria-hidden="true"></i></a></td>';
              }
              if ($tipoacceso == 3 && $permiso_aprobar_doc > 0) {
                $tool = '<td class=" tools-documentos text-center">
            <a data-toggle="tooltip" title="Eliminar" class="btn btn-default btn-icon btn-sm" onclick="delete_doc(\'' . $items1->id . '\',\'' . $_SESSION['token8291'] . '\',\'' . $items->nombre . '\',\'' . $items1->idcliente . '\')"><i class="far fa-trash-alt" aria-hidden="true"></i></a>
            <button onclick="aprobar_doc(\'' . $items1->id . '\',\'' . $_SESSION['token8291'] . '\',\'' . $items->nombre . '\',\'' . $items1->idcliente . '\')" data-toggle="tooltip" title="Aprobar" class="btn btn-default btn-icon btn-sm"><i class="fa fa-check"></i></button></td>';
              }
            }

            $array_item = array(
              "id" => $items->id,
              "tipo" => '<strong style="color:black">' . strtoupper($items->nombre) . '</strong>',
              "adjunto" => $adjunto,
              "estado" => $status,
              "fechaalta" => $fechaalta,
              "tool" => $tool,
              "tipoacceso" => $tipoacceso
            );
            array_push($array_cliente, $array_item);
          }
        }
        echo '{"data":' . json_encode($array_cliente) . '}';
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }


  public function log_cliente()
  {

    if (isset($_SESSION['id_usuario8291'])) {
      $seguridad = new Class_seguridad();
      $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('LOG'));

      if ($tipoacceso > 0) {


        $data['id'] = $this->request->getGet('id');
        $data['token'] = $_SESSION['token8291'];
        $data['tipoacceso'] = $tipoacceso;
        echo view('clientes/lista_clientes/taps/log', $data);
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }

  public function get_log_json()
  {

    if (isset($_SESSION['id_usuario8291'])) {
      $tipoacceso = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('LOG'));
      if ($tipoacceso > 0) {
        // F2-0a4 (D5): antes usaba get_all_log_by_clientes, con INNER JOIN a tblservicios (un cliente sin
        // servicio tenía la bitácora vacía) y un filtro armado con $_SESSION['nodos']. Ahora get_log_cliente
        // filtra por la sucursal del cliente. DataTables pinta el texto como HTML: se escapa.
        $id = (int) $this->request->getGet("id");
        $array_cliente = array();
        foreach ($this->model_log->get_log_cliente($id) as $items) {
          $texto = str_replace("{{cliente}}", $items->nombrecliente, $items->log);
          $array_cliente[] = array(
            "id" => $items->id,
            "log" => esc(wordwrap($texto, 100, "\n", true)),
            "user" => esc($items->username ?? ''),
            "fecha" => $items->fechalog
          );
        }
        echo '{"data":' . json_encode($array_cliente) . '}';
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }


  public function documentos_cliente()
  {

    if (isset($_SESSION['id_usuario8291'])) {
      $id = $this->request->getGet('id');
      $seguridad = new Class_seguridad();
      $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('DOCUMENTOS_VIEW_ESPECIAL'));

      if ($tipoacceso > 0) {
        $data['tipodocumentos'] = $this->model_selectores->get_all_tipo_documentos();
        $data['notas'] = $this->model_clientes->get_notas_cliente($id);
        $data['documentos'] = $this->model_clientes->get_documentos_cliente($id);
        $data['id'] = $this->request->getGet('id');
        $data['token'] = $_SESSION['token8291'];
        $data['tipoacceso'] = $tipoacceso;
        echo view('clientes/lista_clientes/taps/documentos', $data);
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }

  public function dowload_doc()
  {

    if (isset($_SESSION['id_usuario8291']) && $this->request->getGet('token') == $_SESSION['token8291']) {
      $seguridad = new Class_seguridad();
      $tipoacceso = $seguridad->verificar_permiso($_SESSION['id_usuario8291'], $seguridad->clave_permiso('DOCUMENTOS_VIEW_ESPECIAL'));
      if ($tipoacceso > 0) {
        $arrayName = array();
        $id_doc = $this->request->getGet('id');
        $permiso_sindicato = $this->permiso_sindicato->get_permiso_socios($_SESSION['sindicatos']);
        $row_doc = $this->model_socios->get_documentos_by_id($id_doc, $permiso_sindicato);
        if ($row_doc) {
          $file = $row_doc->adjunto;
          $data = $row_doc->data;
          $path = "./writable/tmp/" . $file;

          $status = file_put_contents($path, base64_decode($data));
          if ($status) {
            if (is_dir("./writable/tmp/")) {

              if (file_exists("./writable/tmp/" . $file)) {

                $tmp = explode('.', $file);
                $file_ext = end($tmp);
                $type = "";
                header("Content-Length: " . filesize($path));
                if ($file_ext == "jpg" || $file_ext == "jpeg" || $file_ext == "png" || $file_ext == "gif") {
                  $type = 'image/' . $file_ext;
                } else {
                  $type = 'application/' . $file_ext;
                }
                header("Content-type: " . $type);
                header("Content-disposition: inline; filename=" . basename($path));
                header('Expires: 0');
                header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
                ob_clean();
                flush();
                readfile($path);
              }
            }
          } else {
            echo "Upload failed";
          }
        } else {
          echo "No tienes permisos para visualizar este archivo";
        }
      } else echo acceso_denegado();
    } else $this->seguridad->login_back();
  }

  public function nuevo_cliente()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $permiso_sucursal_select = $this->permiso_sucursal->get_permiso_sucursal_select($_SESSION['sucursales']);
      $data['sucursales'] = $this->model_selectores->get_all_sucursales_by_user($permiso_sucursal_select);
      $data['fecha'] = date('d/m/Y');

      return view('clientes/lista_clientes/nuevo_cliente', $data);
    }
  }
  public function modal_mapa()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'LECTURA', $_SESSION['id_usuario8291'])) {
      $data["var"] = true;
      return view('clientes/utils/modal_mapa', $data);
    }
  }
  public function guardar_nuevo_cliente()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {

      $usuarios_sucursal = $this->request->getPost("usuarios[sucursal]");
      $usuarios_codigo = $this->request->getPost("usuarios[codigo]");
      $usuarios_cedula = $this->request->getPost("usuarios[cedula]");
      $usuarios_nombre = $this->request->getPost("usuarios[nombre]");
      $usuarios_direccion_principal = $this->request->getPost("usuarios[direccion_principal]");
      $usuarios_movil = $this->request->getPost("usuarios[movil]");
      $usuarios_correo = $this->request->getPost("usuarios[correo]");

      $data_usuario = [
        'nombre' => $usuarios_nombre,
        'estado' => 'ACTIVO',
        'correo' => $usuarios_correo,
        'movil' => $usuarios_movil,
        'cedula' => $usuarios_cedula,
        'codigo' => $usuarios_codigo,
        'direccion_principal' => $usuarios_direccion_principal,
        'sucursal' => $usuarios_sucursal,
      ];
      $id_new_cliente = $this->model_clientes->new_usuario($data_usuario);
      if (!$id_new_cliente) {
        $data_ajax['estado'] = 2;
        return json_encode($data_ajax);
      }
      // F2-0a4 (D4): ya no se crea la fila de tblavisouser (configuración de facturación y avisos ISP,
      // y el avatar). El formulario ya no tiene ese paso.
      $txt_log = "Nuevo cliente registrado ($usuarios_nombre) - Cliente ID: $id_new_cliente";
      $this->model_log->insert_log($id_new_cliente, "clientes", $txt_log, $_SESSION['id_usuario8291']);
      $data_ajax['estado'] = 1;
      return json_encode($data_ajax);
    }
  }

  public function delete_cliente()
  {
    if ($this->seguridad->Acceso_full('LISTA_CLIENTES', 'ELIMINAR', $_SESSION['id_usuario8291'])) {
      $idcliente = (int) $this->request->getPost('idcliente');
      if ($idcliente <= 0) {
        return json_encode(['estado' => 2, 'mesaje' => '']);
      }
      $nombre_cliente = $this->finanzas->get_nombre_cliente($idcliente);
      $all = $this->request->getPost('all');
      if ($all != "false") {
        // F2-0a4: se quitaron los borrados de tablas ISP (tmpfactura, instalaciones, servicios, VoIP,
        // tblavisouser, alquileres). Se conservan almacén, facturas, saldos y operaciones.
        $data_almacen = ["userid" => 0, "estado" => "disponible"];
        $this->model_clientes->update_almacen($idcliente, $data_almacen);
        $this->model_clientes->delete_join_facturas_items($idcliente);
        $this->model_clientes->delete_facturas($idcliente);
        $this->model_clientes->delete_saldos($idcliente);
        $this->model_clientes->delete_operaciones($idcliente);
      }
      $delete_usuario = $this->model_clientes->delete_usuario($idcliente);
      if ($delete_usuario) {
        // F2-0a4: el log se escribía después del return y nunca se guardaba.
        $txt_log = "Cliente eliminado (" . ($nombre_cliente[0]->nombre ?? '') . ") ID : $idcliente";
        $this->model_log->insert_log($idcliente, "clientes", $txt_log, $_SESSION['id_usuario8291']);
        return json_encode(['estado' => 1]);
      }
      return json_encode(['estado' => 2, 'mesaje' => '']);
    }
  }

  public function retirar_cliente()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $idcliente = (int) $this->request->getPost('idcliente');
      if ($idcliente <= 0) {
        return json_encode(['estado' => 2, 'mesaje' => '']);
      }
      // F2-0a4: se quitó la baja en MikroTik, el borrado de servicios e instalaciones y el
      // registro del retiro en tblavisouser. Antes un cliente sin servidor no se podía retirar (estado 2).
      $this->model_clientes->update_almacen($idcliente, ["estado" => "disponible"]);
      $retirar_cliente = $this->model_clientes->update_cliente($idcliente, ["estado" => "RETIRADO"]);
      if ($retirar_cliente) {
        // F2-0a4: el log se escribía después del return y nunca se guardaba.
        $nombre_cliente = $this->finanzas->get_nombre_cliente($idcliente);
        $txt_log = "Cliente retirado (" . ($nombre_cliente[0]->nombre ?? '') . ") ID : $idcliente";
        $this->model_log->insert_log($idcliente, "clientes", $txt_log, $_SESSION['id_usuario8291']);
        return json_encode(['estado' => 1]);
      }
      return json_encode(['estado' => 2, 'mesaje' => '']);
    }
  }

  public function save_edit_cliente()
  {
    $tipoaccesodatosprivados = $this->seguridad->verificar_permiso($_SESSION['id_usuario8291'], $this->seguridad->clave_permiso('DATOS_CLIENTES_PRIVADOS'));
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $idcliente = $this->request->getGet('idcliente');
      $cliente_codigo = $this->request->getPost('cliente[codigo]');
      $cliente_cedula = $this->request->getPost('cliente[cedula]');
      $cliente_nombre = $this->request->getPost('cliente[nombre]');
      $cliente_direccion_principal = $this->request->getPost('cliente[direccion_principal]');
      $cliente_movil = $this->request->getPost('cliente[movil]');
      $cliente_correo = $this->request->getPost('cliente[correo]');
     /* $cliente_Netflix_Activo = $this->request->getPost('cliente[Netflix_Activo]');
      $cliente_Netflix_Datos = $this->request->getPost('cliente[Netflix_Datos]');
      $cliente_Camaras = $this->request->getPost('cliente[Camaras]');
      $cliente_TV = $this->request->getPost('cliente[TV]');
      $cliente__Cableado = $this->request->getPost('cliente[_Cableado]');
      $cliente_Wisp = $this->request->getPost('cliente[Wisp]');
      $cliente_Factibilidad = $this->request->getPost('cliente[Factibilidad]');
      $cliente_Referencia1 = $this->request->getPost('cliente[Referencia1]');
      $cliente_Referencia2 = $this->request->getPost('cliente[Referencia2]');
      $cliente_Colonia = $this->request->getPost('cliente[Colonia]');
      $cliente_Ejecutivo = $this->request->getPost('cliente[Ejecutivo]');
      $zona = $this->request->getPost('pre[zona]');*/
      $data_cliente = [
        'nombre' => $cliente_nombre,
        'correo' => $cliente_correo,
       // 'telefono' => $cliente_telefono,
        'movil' => $cliente_movil,
        'cedula' => $cliente_cedula,
      //  'pasarela' => $cliente_pasarela,
        'codigo' => $cliente_codigo,
        'direccion_principal' => $cliente_direccion_principal,
      ];

      if ($tipoaccesodatosprivados > 0) {
        $data_cliente_private = [
          'iduser' => $idcliente,
        //  'Netflix_Activo' => $cliente_Netflix_Activo,
        //  'Netflix_Datos' => $cliente_Netflix_Datos,
        //  'Camaras' => $cliente_Camaras,
        //  'Cableado' => $cliente__Cableado,
        //  'Wisp' => $cliente_Wisp,
        //  'Factibilidad' => $cliente_Factibilidad,
        //  'Referencia1' => $cliente_Referencia1,
        //  'Referencia2' => $cliente_Referencia2,
        //  'Colonia' => $cliente_Colonia,
        //  'Ejecutivo' => $cliente_Ejecutivo,
        ];
      } else {
        $data_cliente_private = [
          'iduser' => $idcliente,
          //'Cableado' => $cliente__Cableado,
         // 'Wisp' => $cliente_Wisp,
         // 'Factibilidad' => $cliente_Factibilidad,
         // 'Referencia1' => $cliente_Referencia1,
         // 'Referencia2' => $cliente_Referencia2,
         // 'Colonia' => $cliente_Colonia,
         // 'Ejecutivo' => $cliente_Ejecutivo,
        ];
      }
      $result_save_cliente = $this->model_clientes->update_cliente($idcliente, $data_cliente);

      $check_folio_tabla_privados = $this->model_clientes->check_folio_tabla_private($idcliente);
      if ($check_folio_tabla_privados) {

     //   $result_save_cliente_private = $this->model_clientes->update_cliente_private($idcliente, $data_cliente_private);
      } else {
     //   $result_save_cliente_private = $this->model_clientes->insert_cliente_private($data_cliente_private);
      }

     $result_save_cliente_private=true;
      if ($result_save_cliente > 0 or $result_save_cliente_private > 0) {
        $txt_log = "Datos editados del cliente";
        $insert_log = $this->model_log->insert_log($idcliente, "cliente", $txt_log, $_SESSION['id_usuario8291']);
        echo $cliente_nombre;
      } else if ($result_save_cliente == 0 && $result_save_cliente_private == 0) {
        echo 2;
      } else {
        echo 3;
      }
    }
  }

  public function mihistorial()
  {

    $idusuario = $_SESSION['id_usuario8291'];
    $historial = $this->model_clientes->get_historial_personal($idusuario);
    $data['historial'] = $historial ? $historial : array();
    return view('historial_personal/historial_personal', $data);
  }
  public function nav_email_sms()
  {
    $permiso = $this->seguridad->Acceso('EMAIL_SMS_CLIENTE', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getGet('id');
      $mensajes = $this->model_clientes->get_sms_cliente($id);
      $data['permiso'] = $permiso;
      $data['mensajes'] = $mensajes;
      $data['id'] = $id;
      return view('clientes/lista_clientes/taps/email_sms', $data);
    }
  }
  public function nuevo_mensaje_cliente()
  {
    $id = $this->request->getGet('id');
    $permiso = $this->seguridad->Acceso('EMAIL_SMS_CLIENTE', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $cliente = $this->model_sms->get_cliente_num($id);
      if ($cliente) {
        if ($cliente->movil == "") {
          echo "<>alerta(\"warning\",\"El cliente no cuenta con un telefono movil asignado.\")</>";
        } else {
          $movil =  str_replace(", ", ",", preg_replace("([^0-9]\,)", "", $cliente->movil));
          $numeros = "838389";
          $data['permiso'] = $permiso;
          $data['numeros'] = $numeros;
          $data['id'] = $id;
          $data['movil'] = $movil;
          return view('clientes/lista_clientes/taps/sub_taps/utils/modal_new_mensaje_cliente', $data);
        }
      } else {
        echo "<>alerta(\"warning\",\"No se encontro al cliente en la base de datos.\")</>";
      }
    }
  }
  public function new_message()
  {
    $permiso = $this->seguridad->Acceso('EMAIL_SMS_CLIENTE', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $input_numeros = $this->request->getPost('numeros');
      $newsms = $this->request->getPost('newsms');
      $smsconfig = $this->model_sms->get_config('2');
      $id = $this->request->getGet('id');
      $numerosSms = array();
      if ($smsconfig) {
        try {
          $config = Configuration::getDefaultConfiguration();
          $config->setApiKey('Authorization', $smsconfig->userapi);
          $apiClient = new ApiClient($config);
          $messageClient = new MessageApi($apiClient);
          $data_sms = array();
          foreach ($input_numeros as $key => $numero) {
            $numerosSms[] = $numero;
            $data_sms[] = new SendMessageRequest([
              'phoneNumber' => $numero,
              'message' => $newsms,
              'deviceId' => $smsconfig->idequipo
            ]);
          }
          $sendMessages = $messageClient->sendMessages($data_sms);
        } catch (\Throwable $th) {
          echo 3;
          return;
        }
        if ($sendMessages) {
          $data_insert = array();
          foreach ($sendMessages as $key => $value) {
            $data[] = [
              'user' => $id,
              'enviado'  => date("Y-m-d H:i:s"),
              'ndestino'  => $numerosSms[$key],
              'stado'  => $value->getStatus() == "pending" ? "en espera" : "enviado",
              'mensaje'  => $value->getMessage(),
              'proveedor'  => 2,
              'sms_id'  => $value->getId()
            ];
          }
          $insert_sms = $this->model_sms->insert_sms($data);
          $txt_log = "Nuevo sms creado - {{cliente}}(" . $newsms . ")";
          $this->model_log->insert_log($value, "sms", $txt_log, $_SESSION['id_usuario8291']);
          echo 1;
        }
        if (strpos($input_numeros, ',')) {
          $numeros = explode(",", $input_numeros);
        } else {
          $numeros = str_split($input_numeros, 10);
        }
      } else {
        echo 4;
      }
    }
  }
  public function delete_nota()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getPost('id');
      $nota = $this->model_clientes->get_nota($id);
      if ($nota) {
        $ruta = "./files/notas_cliente/" . $nota->imagen;
        if ($nota->adjuntos != "" and file_exists($ruta)) {
          unlink($ruta);
        }
        $delete = $this->model_clientes->delete_nota($id);
        if ($delete) {
          $txt_log = "Nota eliminada ID: $id";
          $insert_log = $this->model_log->insert_log($nota->idcliente, "documentos & notas", $txt_log, $_SESSION['id_usuario8291']);
        }
        echo $delete ? 1 : 2;
      } else {
        echo 3;
      }
    }
  }
  public function delete_documento()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getPost('id');
      $nota = $this->model_clientes->get_nota($id);
      if ($nota) {
        $ruta = "./files/notas_cliente/" . $nota->imagen;
        if ($nota->adjuntos != "" and file_exists($ruta)) {
          unlink($ruta);
        }
        $delete = $this->model_clientes->delete_nota($id);
        if ($delete) {
          $txt_log = "Nota eliminada ID: $id";
          $insert_log = $this->model_log->insert_log($nota->idcliente, "documentos & notas", $txt_log, $_SESSION['id_usuario8291']);
        }
        echo $delete ? 1 : 2;
      } else {
        echo 3;
      }
    }
  }
  public function modal_new_nota()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getGet('id');
      $data['id'] = $id;
      return view('clientes/lista_clientes/taps/utils/modal_new_nota', $data);
    }
  }
  public function render_img_nota()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $nombre = $this->request->getGet('nombre');
      $image_path = './files/notas_cliente/' . $nombre;
      if (file_exists($image_path)) {
        $archivo = file_get_contents($image_path);
        $this->response->setContentType(mime_content_type($image_path));
        return $archivo;
      } else {
        echo "No se encontro el archivo solicitado.";
      }
    }
  }

  public function modal_new_documento()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getGet('id');
      $data['id'] = $id;
      return view('clientes/lista_clientes/taps/utils/modal_new_documento', $data);
    }
  }
  public function modal_edit_documento()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getGet('id');
      $documento = $this->model_clientes->get_documento($id);
      if ($documento) {
        $data['documento'] = $documento;
        return view('clientes/lista_clientes/taps/utils/modal_edit_documento', $data);
      } else {
        echo "<>alerta(\"error\,\"No se encontro el cocumento.\");</>";
      }
    }
  }
  public function save_edit_documento_cliente()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getPost('id');
      $asunto = $this->request->getPost('titulo');
      /* $idcliente=$this->request->getPost('idcliente'); */
      $documento = $this->model_clientes->get_documento($id);
      if ($documento) {
        $data = ["asunto" => $asunto];
        $update = $this->model_clientes->edit_documento($documento->id, $data);
        if ($update) {
          $txt_log = "Documento editado, se cambio el titulo de ($documento->asunto)a ($asunto) ID: $id";
          $insert_log = $this->model_log->insert_log($documento->idcliente, "documentos & notas", $txt_log, $_SESSION['id_usuario8291']);
        }
        echo $update ? 1 : 2;
      } else {
        echo 3;
      }
    }
  }
  public function save_documento_cliente()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $file = $this->request->getFile('nota_file');
      $idcliente = $this->request->getPost('idcliente');
      $nota_asunto = $this->request->getPost('nota_asunto');
      /*  $nota_mensaje=$this->request->getPost('nota_mensaje');
      $portal=$this->request->getPost('portal'); */
      if ($file->isValid() && !$file->hasMoved()) {
        $newName = strtotime(date('Y-m-d H:i:s')) . "_" . $file->getRandomName();
        $file->move('./files/documentos_cliente', $newName);
        if ($file->hasMoved()) {
          $data = [
            "idcliente" => $idcliente,
            "fechaalta" => date('Y-m-d H:i:s'),
            "adjunto" => $newName,
            "operador" => $_SESSION['id_usuario8291'],
            "nombre_real" => $file->getClientName(),
            "asunto" => $nota_asunto,
          ];
          $new_documento = $this->model_clientes->new_documento($data);
          if ($new_documento) {
            $txt_log = "Documento agregado ($nota_asunto) ID: $new_documento";
            $insert_log = $this->model_log->insert_log($idcliente, "documentos & notas", $txt_log, $_SESSION['id_usuario8291']);
          }
          echo $new_documento ? 1 : 2;
        } else {
          echo 2;
        }
      } else {
        echo 3;
        return;
      }
    }
  }
  public function render_documento_nota()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $nombre = $this->request->getGet('nombre');
      $image_path = './files/documentos_cliente/' . $nombre;
      if (file_exists($image_path)) {
        $archivo = file_get_contents($image_path);
        $this->response->setContentType(mime_content_type($image_path));
        return $archivo;
      } else {
        echo "No se encontro el archivo solicitado.";
      }
    }
  }
  public function remove_documento()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getPost('id');
      $documento = $this->model_clientes->get_documento($id);
      if ($documento) {
        $ruta = "./files/documentos_cliente/" . $documento->adjunto;
        if ($documento->adjunto != "" and file_exists($ruta)) {
          unlink($ruta);
        }
        $remove = $this->model_clientes->delete_documento($id);
        if ($remove) {
          $txt_log = "Documento eliminado ID: $id";
          $insert_log = $this->model_log->insert_log($documento->idcliente, "documentos & notas", $txt_log, $_SESSION['id_usuario8291']);
        }
        echo $remove ? 1 : 2;
      } else {
        echo 3;
      }
    }
  }
  public function save_nota()
  {
    $permiso = $this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $file = $this->request->getFile('nota_adjunto');
      $titulo = $this->request->getPost('nota_titulo');
      $mensaje = $this->request->getPost('nota_mensaje');
      $idcliente = $this->request->getPost('idcliente');
      if ($file == NULL) {
        $data = [
          "idoperador" => $_SESSION['id_usuario8291'],
          "idcliente" => $idcliente,
          "asunto" => ucfirst($titulo),
          "mensaje" => ucfirst($mensaje),
          "adjuntos" => "",
          "imagen" => "",
          "fecha" => date('Y-m-d H:i:s'),
        ];
        $new_nota = $this->model_clientes->new_nota($data);
        if ($new_nota) {
          $txt_log = "Nota agregada ID: $new_nota";
          $insert_log = $this->model_log->insert_log($idcliente, "documentos & notas", $txt_log, $_SESSION['id_usuario8291']);
        }
        echo $new_nota ? 1 : 2;
      } else {
        if ($file->isValid() && !$file->hasMoved()) {
          $newName = strtotime(date('Y-m-d H:i:s')) . "_" . $file->getRandomName();
          $file->move('./files/notas_cliente', $newName);
          if ($file->hasMoved()) {
            $data = [
              "idoperador" => $_SESSION['id_usuario8291'],
              "idcliente" => $idcliente,
              "asunto" => ucfirst($titulo),
              "mensaje" => ucfirst($mensaje),
              "adjuntos" => $file->getClientName(),
              "imagen" => $newName,
              "fecha" => date('Y-m-d H:i:s'),
            ];
            $new_nota = $this->model_clientes->new_nota($data);
            if ($new_nota) {
              $txt_log = "Nota agregada ID: $new_nota";
              $insert_log = $this->model_log->insert_log($idcliente, "documentos & notas", $txt_log, $_SESSION['id_usuario8291']);
            }
            echo $new_nota ? 1 : 2;
          } else {
            echo 2;
          }
        } else {
          echo 3;
          return;
        }
      }
    }
  }
}
