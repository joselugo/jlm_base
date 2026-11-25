<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\Model_servicios;
use App\Libraries\Class_seguridad;
use App\Models\Model_log;

class Servicios extends BaseController
{

  var $model_servicios;
  var $seguridad;

  public function __construct()
  {
    $this->model_log = new Model_log();
    $this->seguridad = new Class_seguridad();
    $this->model_servicios = new Model_servicios();
    date_default_timezone_set('America/Mexico_City');
    session();
  }
  // Internet y Voz (planes ISP) se retiraron en F2-0a1. Queda Personalizado, que se adapta como catálogo genérico en F2-2.
  public function personalizado()
  {
    $permiso = $this->seguridad->Acceso('PERSONALIZADO', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $data['permiso'] = $permiso;
      return view('servicios/personalizado', $data);
    }
  }
  public function get_personalizado()
  {
    $permiso = $this->seguridad->Acceso_full('PERSONALIZADO', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $productos = $this->model_servicios->get_productos_otros();
      if ($productos) {
        foreach ($productos as $value) {
          $id = $value->id;
          $count = $value->activo;
          $eliminar = "";
          if ($permiso == 3) {
            $eliminar = "<a onclick=\"delete_otro('$id','$count')\" data-toggle=\"tooltip\" title=\"\" class=\"btn btn-default btn-icon btn-sm\" data-original-title=\"Eliminar\">
              <i class=\"far fa-trash-alt\" aria-hidden=\"true\"></i>
            </a>";
          }

          $value->costo = 'MX$' . $value->costo;
          $value->tool = "
          <td class=\" text-center\">
            <a onclick=\"getmodal('servicios/modal_edit_personalizado?id=$id','Editar servicio','md');\" data-toggle=\"tooltip\" title=\"\" class=\"btn btn-default btn-icon btn-sm\" data-original-title=\"Editar\">
              <i class=\"far fa-edit\"></i>
            </a>
            $eliminar
          </td>
          ";
        }
        $data['data'] = $productos;
      } else {
        $data['data'] = array();
      }
      return json_encode($data);
    }
  }
  public function modal_new_personalizado()
  {
    if ($this->seguridad->Acceso('PERSONALIZADO', 'LECTURA', $_SESSION['id_usuario8291'])) {
      return view('servicios/utils/modal_new_personalizado');
    }
  }
  public function save_new_personalizado()
  {
    if ($this->seguridad->Acceso('PERSONALIZADO', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $tipo = $this->request->getPost('otro[tipo]');
      $producto = $this->request->getPost('otro[producto]');
      $costo = $this->request->getPost('otro[costo]');
      $ric = $this->request->getPost('new_price');
      $impuesto = $this->request->getPost('otro[impuesto]');
      $clave_invoice = $this->request->getPost('otro[clave_invoice]');
      $descripcion = $this->request->getPost('otro[descripcion]');
      $data_new = [
        'producto' => $producto,
        'descripcion' => $descripcion,
        'costo' => $costo,
        'tipo' => $tipo,
        'impuesto' => $impuesto,
        'clave_invoice' => $clave_invoice,
      ];
      $result_new = $this->model_servicios->new_personalizado($data_new);
      echo $result_new ? 1 : 2;
    }
  }
  public function modal_edit_personalizado()
  {
    $permiso = $this->seguridad->Acceso('PERSONALIZADO', 'LECTURA', $_SESSION['id_usuario8291']);
    if ($permiso) {
      $id = $this->request->getGet('id');
      $personalizado = $this->model_servicios->get_personaliado($id);
      if ($personalizado) {
        $data['personalizado'] = $personalizado;
        $data['permiso'] = $permiso;
        return view('servicios/utils/modal_editar_personalizado', $data);
      } else {
        echo "No se encontro el servicio o fue eliminado";
      }
    }
  }
  public function save_edit_personalizado()
  {
    if ($this->seguridad->Acceso('PERSONALIZADO', 'ESCRITURA', $_SESSION['id_usuario8291'])) {
      $id = $this->request->getPost('id');
      $tipo = $this->request->getPost('otro[tipo]');
      $producto = $this->request->getPost('otro[producto]');
      $costo = $this->request->getPost('otro[costo]');
      $impuesto = $this->request->getPost('otro[impuesto]');
      $clave_invoice = $this->request->getPost('otro[clave_invoice]');
      $descripcion = $this->request->getPost('otro[descripcion]');
      $data_update = [
        'producto' => $producto,
        'descripcion' => $descripcion,
        'costo' => $costo,
        'tipo' => $tipo,
        'impuesto' => $impuesto,
        'clave_invoice' => $clave_invoice,
      ];
      $result_update = $this->model_servicios->update_personalizado($id, $data_update);
      echo $result_update ? 1 : 2;
    }
  }
  public function delete_personalizado()
  {
    if ($this->seguridad->Acceso_full('PERSONALIZADO', 'ELIMINAR', $_SESSION['id_usuario8291'])) {
      $id = $this->request->getPost('id');
      $result_delete = $this->model_servicios->delete_personalizado($id);
      echo $result_delete ? 1 : 2;
    }
  }
}
