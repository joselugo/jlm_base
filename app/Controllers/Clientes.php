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

      if ($tipoacceso > 0) {
        $id_cliente = $this->request->getGet('id');
        $estado = $this->request->getGet('estado');
        $where_permiso_sucursal = $this->permiso_sucursal->get_permiso_sucursal($_SESSION['sucursales']);
        if ($estado) {
          $user_data = $this->model_clientes->get_user_data_retirado($id_cliente);
        } else {
          $user_data = $this->model_clientes->get_user_data($id_cliente, $where_permiso_sucursal);
        }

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
          // F2-1: ficha genérica (tipo de persona, origen, notas, teléfono y fecha de alta).
          $data['telefono']     = $user_data->telefono ?? '';
          $data['tipo_persona'] = $user_data->tipo_persona ?? 'FISICA';
          $data['origen']       = $user_data->origen ?? '';
          $data['notas']        = $user_data->notas ?? '';
          $data['creado_en']    = $user_data->creado_en ?? null;
          // F2-1: se quitaron los datos privados ISP (tbldatauserprivate: Netflix, cámaras, Wisp...); la vista
          // ya no los mostraba y la tabla se borra en LimpiezaClientesBase.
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
        $data['documentos'] = $this->model_clientes->get_documentos_cliente((int) $id);
        $data['id'] = $this->request->getGet('id');
        $data['token'] = $_SESSION['token8291'];
        $data['tipoacceso'] = $tipoacceso;
        echo view('clientes/lista_clientes/taps/documentos', $data);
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
      // F2-1: con ClienteModel y su validación; campos nuevos teléfono, tipo de persona, origen y notas; fecha de alta.
      $post  = (array) $this->request->getPost('usuarios');
      $datos = $this->datosCliente($post) + [
        'estado'    => Cliente::ACTIVO,
        'sucursal'  => (int) ($post['sucursal'] ?? 0),
        'creado_en' => date('Y-m-d H:i:s'),
        'pasarela'  => '',
      ];
      if (! \App\Libraries\FiltroSucursal::permite($datos['sucursal'])) {
        return json_encode(['estado' => 2, 'errores' => ['Sucursal no válida.']]);
      }
      $modelo = new ClienteModel();
      $id_new_cliente = $modelo->insert($datos);
      if (! $id_new_cliente) {
        return json_encode(['estado' => 2, 'errores' => array_values($modelo->errors())]);
      }
      // F2-0a4 (D4): ya no se crea la fila de tblavisouser (configuración de facturación y avisos ISP,
      // y el avatar). El formulario ya no tiene ese paso.
      $txt_log = "Nuevo cliente registrado (" . $datos['nombre'] . ") - Cliente ID: $id_new_cliente";
      $this->model_log->insert_log($id_new_cliente, "clientes", $txt_log, $_SESSION['id_usuario8291']);
      return json_encode(['estado' => 1]);
    }
  }

  /**
   * Campos editables del cliente desde el formulario (alta: usuarios[...], edición: cliente[...]).
   * F2-1: telefono, tipo_persona, origen y notas son nuevos; codigo es el código o referencia del cliente (D3).
   *
   * @param array<string, mixed> $post
   *
   * @return array<string, string>
   */
  private function datosCliente(array $post): array
  {
    $texto = static fn (string $campo): string => trim((string) ($post[$campo] ?? ''));
    $tipo  = strtoupper($texto('tipo_persona'));

    return [
      'nombre'              => $texto('nombre'),
      'correo'              => $texto('correo'),
      'telefono'            => $texto('telefono'),
      'movil'               => $texto('movil'),
      'cedula'              => $texto('cedula'),
      'codigo'              => $texto('codigo'),
      'direccion_principal' => $texto('direccion_principal'),
      'tipo_persona'        => $tipo === '' ? 'FISICA' : $tipo,
      'origen'              => $texto('origen'),
      'notas'               => $texto('notas'),
    ];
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
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      // F2-1: con ClienteModel y su validación (antes ninguna) y los campos nuevos. Si la validación falla
      // responde JSON {estado: 2, errores: [...]}; si guarda, el nombre (igual que antes). Se quitaron los datos
      // privados ISP (tbldatauserprivate y el permiso DATOS_CLIENTES_PRIVADOS).
      $idcliente = (int) $this->request->getGet('idcliente');
      $datos     = $this->datosCliente((array) $this->request->getPost('cliente'));
      $modelo    = new ClienteModel();
      if ($idcliente <= 0 || $modelo->find($idcliente) === null) {
        return json_encode(['estado' => 2, 'errores' => ['Cliente no encontrado.']]);
      }
      if (! $modelo->update($idcliente, $datos)) {
        return json_encode(['estado' => 2, 'errores' => array_values($modelo->errors())]);
      }
      $this->model_log->insert_log($idcliente, "cliente", "Datos editados del cliente", $_SESSION['id_usuario8291']);
      echo $datos['nombre'];
    }
  }

  /** F2-1 (B6): reactivar un cliente retirado (estado ACTIVO). */
  public function reactivar_cliente()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $idcliente = (int) $this->request->getPost('idcliente');
      $cliente   = $idcliente > 0 ? (new ClienteModel())->find($idcliente) : null;
      if ($cliente === null || $cliente->estado !== Cliente::RETIRADO) {
        return json_encode(['estado' => 2, 'mesaje' => '']);
      }
      if ($this->model_clientes->update_cliente($idcliente, ['estado' => Cliente::ACTIVO]) > 0) {
        $this->model_log->insert_log($idcliente, "clientes", "Cliente reactivado (" . $cliente->nombre . ") ID : $idcliente", $_SESSION['id_usuario8291']);
        return json_encode(['estado' => 1]);
      }
      return json_encode(['estado' => 2, 'mesaje' => '']);
    }
  }

  /** F2-1 (B2): pestaña Contactos de la ficha. */
  public function contactos_cliente()
  {
    if ($tipoacceso = $this->seguridad->Acceso('LISTA_CLIENTES', 'LECTURA', $_SESSION['id_usuario8291'])) {
      return view('clientes/lista_clientes/taps/contactos', [
        'id' => (int) $this->request->getGet('id'), 'tipoacceso' => $tipoacceso,
      ]);
    }
  }

  /** F2-1 (B2): contactos del cliente en JSON (DataTable de la pestaña). */
  public function get_contactos_json()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'LECTURA', $_SESSION['id_usuario8291'])) {
      $filas = array_map(static fn (array $c) => [
        'id' => (int) $c['id'], 'nombre' => esc($c['nombre']), 'rol' => esc($c['rol']), 'telefono' => esc($c['telefono']),
        'correo' => esc($c['correo']), 'principal' => (int) $c['principal'],
      ], (new \App\Models\ContactoModel())->deCliente((int) $this->request->getGet('id')));
      return $this->response->setJSON(['data' => $filas]);
    }
  }

  /** F2-1 (B2): alta (id_contacto = 0) o edición de un contacto. */
  public function guardar_contacto()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $idcliente = (int) $this->request->getPost('id_cliente');
      if ($idcliente <= 0 || (new ClienteModel())->find($idcliente) === null) {
        return $this->response->setJSON(['estado' => 2, 'errores' => ['Cliente no encontrado.']]);
      }
      $modelo = new \App\Models\ContactoModel();
      $id     = $modelo->guardar($idcliente, (int) $this->request->getPost('id_contacto'), [
        'nombre'    => trim((string) $this->request->getPost('nombre')),
        'rol'       => trim((string) $this->request->getPost('rol')),
        'telefono'  => trim((string) $this->request->getPost('telefono')),
        'correo'    => trim((string) $this->request->getPost('correo')),
        'principal' => $this->request->getPost('principal'),
      ]);
      if ($id === false) {
        return $this->response->setJSON(['estado' => 2, 'errores' => array_values($modelo->errors()) ?: ['No se pudo guardar el contacto.']]);
      }
      $this->model_log->insert_log($idcliente, "clientes", "Contacto guardado ID: $id", $_SESSION['id_usuario8291']);
      return $this->response->setJSON(['estado' => 1, 'id' => $id]);
    }
  }

  /** F2-1 (B2): borrar un contacto del cliente. */
  public function delete_contacto()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $idcliente = (int) $this->request->getPost('id_cliente');
      $id        = (int) $this->request->getPost('id_contacto');
      if (! (new \App\Models\ContactoModel())->borrar($idcliente, $id)) {
        return $this->response->setJSON(['estado' => 2]);
      }
      $this->model_log->insert_log($idcliente, "clientes", "Contacto eliminado ID: $id", $_SESSION['id_usuario8291']);
      return $this->response->setJSON(['estado' => 1]);
    }
  }

  /** F2-1 (B2): marcar el contacto principal del cliente. */
  public function principal_contacto()
  {
    if ($this->seguridad->Acceso('LISTA_CLIENTES', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $ok = (new \App\Models\ContactoModel())->marcarPrincipal((int) $this->request->getPost('id_cliente'), (int) $this->request->getPost('id_contacto'));
      return $this->response->setJSON(['estado' => $ok ? 1 : 2]);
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
  /**
   * Archivo de un documento del cliente (pestaña Documentos & notas). F2-1: antes recibía el nombre del archivo
   * por GET y lo concatenaba a la ruta (con "../" se podía leer cualquier archivo del servidor, .env incluido) y
   * no revisaba la sucursal. Ahora recibe el id del documento, exige que el cliente sea de una sucursal del
   * usuario y solo sirve archivos de files/documentos_cliente.
   */
  public function render_documento_nota()
  {
    if ($this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291'])) {
      $documento = $this->model_clientes->get_documento((int) $this->request->getGet('id'));
      return $this->servirArchivoCliente($documento ? (int) $documento->idcliente : 0, $documento->adjunto ?? '', 'files/documentos_cliente');
    }
  }

  /** Imagen o adjunto de una nota del cliente. F2-1: igual que render_documento_nota (por id, con sucursal). */
  public function render_img_nota()
  {
    if ($this->seguridad->Acceso('DOCUMENTOS_VIEW_ESPECIAL', 'LECTURA', $_SESSION['id_usuario8291'])) {
      $nota = $this->model_clientes->get_nota((int) $this->request->getGet('id'));
      return $this->servirArchivoCliente($nota ? (int) $nota->idcliente : 0, $nota->imagen ?? '', 'files/notas_cliente');
    }
  }

  /** Sirve $archivo de $carpeta si el cliente existe y es de una sucursal del usuario; nunca fuera de $carpeta. */
  private function servirArchivoCliente(int $idcliente, string $archivo, string $carpeta)
  {
    $base = realpath(ROOTPATH . $carpeta); // raíz del proyecto (donde se guardan con "./files/..."), igual en pruebas
    $ruta = $base && $archivo !== '' ? realpath($base . DIRECTORY_SEPARATOR . basename($archivo)) : false;
    if ($idcliente <= 0 || ! \App\Libraries\FiltroSucursal::permiteCliente($idcliente)
      || $ruta === false || ! str_starts_with($ruta, $base . DIRECTORY_SEPARATOR) || ! is_file($ruta)) {
      return $this->response->setStatusCode(404)->setBody('No se encontro el archivo solicitado.');
    }
    return $this->response->setContentType(mime_content_type($ruta) ?: 'application/octet-stream')->setBody((string) file_get_contents($ruta));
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
