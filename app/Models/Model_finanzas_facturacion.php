<?php

namespace App\Models;

use CodeIgniter\Model;

#[\AllowDynamicProperties]
class Model_finanzas_facturacion extends Model
{
  function __construct()
  {
    $db1 = \Config\Database::connect('default');
    $this->db1 = $db1;
  }

  public function insert_items_factura($data)
  {
    $builder = $this->db1->table('facturaitems');
    $builder->insertBatch($data);
    $result = $this->db1->affectedRows();
    return $result ? true : false;
  }
  public function update_batch_almacen($data, $string)
  {
    $builder = $this->db1->table('almacen');
    $builder->updateBatch($data, $string);
    $result = $this->db1->affectedRows();
    return $result ? true : false;
  }
  public function get_data_cliente($idcliente)
  {
    $builder = $this->db1->table('usuarios2');
    $builder->select('id idcliente,estado,nombre');
    $builder->where('id', $idcliente);
    $query = $builder->get();
    return $query ? $query->getRow() : false;
  }
}
