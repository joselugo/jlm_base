<?php

namespace App\Models;

use CodeIgniter\Model;

#[\AllowDynamicProperties]
class Model_servicios extends Model
{
  var $db;
  public function __construct()
  {
    $db1 = \Config\Database::connect('default');
    $this->db1 = $db1;
  }
  // Planes de internet y perfiles VoIP retirados en F2-0a1 (tablas perfiles/perfilesvoip/tblsucursalesnodo).
  public function get_productos_otros()
  {
    $builder = $this->db1->table('productos p');
    $builder->select('p.producto,p.costo,p.impuesto,p.id,
    (
      (SELECT COUNT(u.id) FROM tmpfactura u LEFT JOIN usuarios2 us ON us.id=u.userid WHERE u.productoid=p.id AND us.estado="ACTIVO" AND u.state="pendiente")
      +
      (SELECT COUNT(r.id) FROM alquileres r LEFT JOIN usuarios2 us ON us.id=r.userid WHERE r.productoid=p.id AND us.estado="ACTIVO" AND r.state="activo")
    ) activo,
    (
      (SELECT COUNT(u.id) FROM tmpfactura u LEFT JOIN usuarios2 us ON us.id=u.userid WHERE u.productoid=p.id AND us.estado="SUSPENDIDO" AND u.state="pendiente")
      +
      (SELECT COUNT(r.id) FROM alquileres r LEFT JOIN usuarios2 us ON us.id=r.userid WHERE r.productoid=p.id AND us.estado="SUSPENDIDO" AND r.state="activo")
    ) suspendido,
    (
      (SELECT COUNT(u.id) FROM tmpfactura u LEFT JOIN usuarios2 us ON us.id=u.userid WHERE u.productoid=p.id AND us.estado="RETIRADO" AND u.state="pendiente")
      +
      (SELECT COUNT(r.id) FROM alquileres r LEFT JOIN usuarios2 us ON us.id=r.userid WHERE r.productoid=p.id AND us.estado="RETIRADO" AND r.state="activo")
    ) retirado
    ');
    $builder->where('tipo', 'otro');
    $builder->orderBy('id ASC');
    $query = $builder->get();
    return $query ? $query->getResult() : false;
  }
  public function get_personaliado(String $id)
  {
    $builder = $this->db1->table('productos');
    $builder->select('*');
    $builder->where('id', $id);
    $query = $builder->get();
    return $query ? $query->getRow() : false;
  }
  public function update_personalizado($id, $data)
  {
    $builder = $this->db1->table('productos');
    $builder->where('id', $id);
    $builder->update($data);
    $result = $this->db1->affectedRows();
    return $result > 0 ? true : false;
  }
  public function new_personalizado($data)
  {
    $builder = $this->db1->table('productos');
    $builder->insert($data);
    $result = $this->db1->affectedRows();
    $id = $this->db1->insertID();
    return $result ? $id : false;
  }
  public function delete_personalizado($id)
  {
    $builder = $this->db1->table('productos');
    $builder->where('id', $id);
    return $builder->delete() ? true : false;
  }
}
